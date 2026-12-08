<?php

namespace App\Http\Controllers\KaryawanRamayana;

use App\Http\Controllers\Controller;
use App\Models\SalesInput;
use App\Models\StockReconciliation;
use App\Services\RamayanaStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $breakdown = RamayanaStockService::getStoreStockBreakdown($user->location_id, $user->id);

        $groupedStocks     = $breakdown['grouped_stocks'];
        $totalDisplayStock = $breakdown['total_display'];
        $totalGudangStock  = $breakdown['total_gudang'];
        $totalRecordStock  = $breakdown['total_record'];
        $totalOverallStock = $breakdown['total_overall'];

        $pendingReconciliations = StockReconciliation::query()
            ->when($user->location_id, fn($q) => $q->where('location_id', $user->location_id), fn($q) => $q->where('user_id', $user->id))
            ->where('status', 'pending')
            ->with('user')
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->get();

        return view('karyawan_ramayana.stocks.index', compact(
            'groupedStocks',
            'totalDisplayStock',
            'totalGudangStock',
            'totalRecordStock',
            'totalOverallStock',
            'pendingReconciliations',
            'user'
        ));
    }

    public function create()
    {
        return view('karyawan_ramayana.stocks.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'sku' => 'required|string|max:255',
            'sizes' => 'required|array',
            'sizes.*' => 'nullable|integer|min:0',
        ]);

        $date = $request->date;
        $userId = Auth::id();
        $sku = ucwords(strtolower(trim($request->sku)));

        $insertData = [];

        foreach ($request->sizes as $size => $qty) {
            if ($qty !== null && $qty !== '') {
                $insertData[] = [
                    'user_id' => $userId,
                    'type' => 'stock_in',
                    'date' => $date,
                    'sku' => $sku,
                    'size' => $size,
                    'warna' => '',
                    'nominal' => null,
                    'qty' => $qty,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        if (count($insertData) > 0) {
            SalesInput::insert($insertData);
        }

        return redirect()->route('karyawan_ramayana.stocks.index')->with('success', 'Stok berhasil ditambahkan.');
    }

    public function destroy(SalesInput $stock)
    {
        if ($stock->user_id !== Auth::id() || $stock->type !== 'stock_in') {
            abort(403);
        }

        $stock->delete();

        return redirect()->route('karyawan_ramayana.stocks.index')->with('success', 'Data stok berhasil dihapus.');
    }

    public function editCatalog(Request $request)
    {
        $user = Auth::user();
        $userIds = $user->location_id 
            ? \App\Models\User::where('location_id', $user->location_id)->pluck('id')->toArray() 
            : [$user->id];
        $sku = ucwords(strtolower(trim($request->query('sku'))));

        if (!$sku) abort(404);

        // Fetch current stock grouped by size
        $rawStocks = SalesInput::select('size',
                DB::raw("SUM(CASE WHEN type = 'stock_in' THEN qty ELSE 0 END) as total_in"),
                DB::raw("SUM(CASE WHEN type = 'sale' THEN qty ELSE 0 END) as total_out"),
                DB::raw("SUM(CASE WHEN type = 'stock_in' THEN qty ELSE -qty END) as current_stock")
            )
            ->whereIn('user_id', $userIds)
            ->where('sku', $sku)
            ->groupBy('size')
            ->get();

        $sizes = [];
        foreach ($rawStocks as $stock) {
            $sizes[$stock->size] = $stock->current_stock;
        }
        ksort($sizes, SORT_NUMERIC);

        return view('karyawan_ramayana.stocks.edit', compact('sku', 'sizes'));
    }

    public function updateCatalog(Request $request)
    {
        $request->validate([
            'sku' => 'required|string',
            'sizes' => 'required|array'
        ]);

        $user = Auth::user();
        $userIds = $user->location_id 
            ? \App\Models\User::where('location_id', $user->location_id)->pluck('id')->toArray() 
            : [$user->id];
        $sku = ucwords(strtolower(trim($request->sku)));

        // Fetch total_out (sales) to know how much stock_in is needed for the new current_stock
        $sales = SalesInput::select('size', DB::raw("SUM(qty) as total_out"))
            ->whereIn('user_id', $userIds)
            ->where('sku', $sku)
            ->where('type', 'sale')
            ->groupBy('size')
            ->get()
            ->keyBy('size');

        // Delete existing stock_in for this SKU/Warna to rebuild it cleanly
        SalesInput::whereIn('user_id', $userIds)
            ->where('sku', $sku)
            ->where('type', 'stock_in')
            ->delete();

        $insertData = [];
        $now = now();

        foreach ($request->sizes as $size => $newCurrentStock) {
            if ($newCurrentStock === null || $newCurrentStock === '') continue;

            $totalOut = isset($sales[$size]) ? $sales[$size]->total_out : 0;
            // new_stock_in = new_current_stock + total_out
            $requiredStockIn = $newCurrentStock + $totalOut;

            if ($requiredStockIn >= 0) {
                $insertData[] = [
                    'user_id' => $user->id,
                    'type' => 'stock_in',
                    'date' => $now->toDateString(),
                    'sku' => $sku,
                    'size' => $size,
                    'warna' => '',
                    'nominal' => null,
                    'qty' => $requiredStockIn,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (!empty($insertData)) {
            SalesInput::insert($insertData);
        }

        return redirect()->route('karyawan_ramayana.stocks.index')->with('success', "Stok untuk $sku berhasil diperbarui.");
    }

    public function deleteCatalog(Request $request)
    {
        $user = Auth::user();
        $userIds = $user->location_id 
            ? \App\Models\User::where('location_id', $user->location_id)->pluck('id')->toArray() 
            : [$user->id];
        $sku = ucwords(strtolower(trim($request->query('sku'))));

        // PENTING: Hanya hapus stock_in dan incoming — data penjualan (sale) TIDAK BOLEH dihapus!
        SalesInput::whereIn('user_id', $userIds)
            ->where('sku', $sku)
            ->whereIn('type', ['stock_in', 'incoming'])
            ->delete();

        return redirect()->route('karyawan_ramayana.stocks.index')->with('success', "Semua stok untuk $sku berhasil dihapus.");
    }
}
