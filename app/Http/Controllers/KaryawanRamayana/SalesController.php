<?php

namespace App\Http\Controllers\KaryawanRamayana;

use App\Http\Controllers\Controller;
use App\Models\SalesInput;
use App\Services\RamayanaStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class SalesController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        
        $month = $request->query('month', now()->format('Y-m'));
        $start = Carbon::parse($month . '-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $sales = $user->salesInputs()
            ->sale()
            ->whereDate('date', '>=', $start)
            ->whereDate('date', '<=', $end)
            ->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        $totalNominal = $sales->sum('nominal');
        $totalQty = $sales->sum('qty');

        return view('karyawan_ramayana.sales.index', compact('sales', 'month', 'totalNominal', 'totalQty'));
    }

    public function create()
    {
        $user = Auth::user();
        $availableStocks = RamayanaStockService::getAvailableDisplayStocksForSale($user);

        return view('karyawan_ramayana.sales.create', compact('availableStocks'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date'                  => 'required|date',
            'items'                 => 'required|array|min:1',
            'items.*.is_manual'     => 'nullable|in:0,1',
            'items.*.product_key'   => 'nullable|string',
            'items.*.manual_sku'    => 'nullable|string|max:255',
            'items.*.manual_warna'  => 'nullable|string|max:120',
            'items.*.manual_size'   => 'nullable|string|max:40',
            'items.*.manual_satuan' => 'nullable|string|max:20',
            'items.*.nominal'       => 'required',
            'items.*.qty'           => 'required|integer|min:1',
        ]);

        $date = $request->date;
        $user = Auth::user();
        $normalizedItems = [];

        foreach ($request->items as $idx => $item) {
            $isManual = ($item['is_manual'] ?? '0') === '1';

            if ($isManual) {
                $sku    = RamayanaStockService::cleanText($item['manual_sku'] ?? '');
                $warna  = RamayanaStockService::cleanText($item['manual_warna'] ?? '');
                $size   = RamayanaStockService::cleanText($item['manual_size'] ?? '');
                $satuan = RamayanaStockService::cleanText($item['manual_satuan'] ?? '') ?: 'PSG';
            } else {
                $productParts = explode('|', (string) ($item['product_key'] ?? ''));
                // Format baru: sku|warna|size|satuan (tetap dukung format lama 3 bagian sku|size|satuan)
                if (count($productParts) >= 4) {
                    $sku    = RamayanaStockService::cleanText($productParts[0] ?? '');
                    $warna  = RamayanaStockService::cleanText($productParts[1] ?? '');
                    $size   = RamayanaStockService::cleanText($productParts[2] ?? '');
                    $satuan = RamayanaStockService::cleanText($productParts[3] ?? '') ?: 'PSG';
                } else {
                    $sku    = RamayanaStockService::cleanText($productParts[0] ?? '');
                    $warna  = '';
                    $size   = RamayanaStockService::cleanText($productParts[1] ?? '');
                    $satuan = RamayanaStockService::cleanText($productParts[2] ?? '') ?: 'PSG';
                }
            }

            if ($sku === '') {
                return back()->withInput()->withErrors(["items.{$idx}.product_key" => 'Nama produk/SKU pada baris ke-' . ($idx + 1) . ' wajib diisi.']);
            }

            $normalizedItems[] = [
                'sku'     => $sku,
                'warna'   => $warna,
                'size'    => $size,
                'satuan'  => $satuan,
                'qty'     => (int) $item['qty'],
                'nominal' => $item['nominal'],
            ];
        }

        $result = RamayanaStockService::recordSaleWithAntiMinus($user, $date, $normalizedItems);

        if (!empty($result['warnings'])) {
            $warningMessage = implode('<br>', $result['warnings']);
            return redirect()->route('karyawan_ramayana.sales.index')
                ->with('success', 'Data penjualan berhasil disimpan.')
                ->with('warning', $warningMessage);
        }

        return redirect()->route('karyawan_ramayana.sales.index')->with('success', 'Data penjualan berhasil disimpan.');
    }

    public function destroy(SalesInput $sale)
    {
        if ($sale->user_id !== Auth::id() || $sale->type !== 'sale') {
            abort(403);
        }

        SalesInput::destroy($sale->id);

        return redirect()->route('karyawan_ramayana.sales.index')->with('success', 'Data penjualan berhasil dihapus.');
    }
}
