<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\SalesInput;
use App\Models\StockReconciliation;
use App\Models\User;
use App\Services\RamayanaPaperOcrService;
use App\Services\RamayanaStockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RamayanaStockOperationController extends Controller
{
    private function resolveContext(Request $request): array
    {
        $user = Auth::user();
        $slug = $user?->role?->slug ?? '';

        if (!in_array($slug, ['super-admin', 'pic_ramayana', 'karyawan_ramayana'], true)) {
            abort(403, 'Anda tidak memiliki akses ke operasi stok Ramayana.');
        }

        $routeName = $request->route()?->getName() ?? '';
        $prefix = match (true) {
            str_starts_with($routeName, 'pic_ramayana.') || $slug === 'pic_ramayana' => 'pic_ramayana.ramayana-stocks',
            str_starts_with($routeName, 'karyawan_ramayana.') || $slug === 'karyawan_ramayana' => 'karyawan_ramayana.stocks',
            default => 'super-admin.ramayana-stocks',
        };

        return [
            'user'        => $user,
            'role_slug'   => $slug,
            'is_spg'      => $slug === 'karyawan_ramayana',
            'route_prefix'=> $prefix,
        ];
    }

    /**
     * Halaman Scan Kertas Stok F4 Multi-Lembar (AI OCR + Cek Silang Matematika + Preview).
     */
    public function showScanForm(Request $request): View
    {
        $ctx = $this->resolveContext($request);
        $user = $ctx['user'];

        if ($ctx['is_spg']) {
            $locations = $user->location ? collect([$user->location]) : collect();
            $selectedLocationId = $user->location_id;
        } else {
            $locations = Location::orderBy('name')->get();
            $selectedLocationId = $request->query('location_id');
        }

        $defaultArea = in_array($request->query('area'), ['display', 'gudang'], true)
            ? $request->query('area')
            : 'display';

        return view('shared.ramayana-stocks.scan', [
            'locations'          => $locations,
            'selectedLocationId' => $selectedLocationId,
            'defaultArea'        => $defaultArea,
            'routePrefix'        => $ctx['route_prefix'],
            'isSpg'              => $ctx['is_spg'],
        ]);
    }

    /**
     * Proses 1 lembar foto F4 lewat Gemini Vision OCR dan kembalikan baris terstruktur.
     */
    public function extractPage(Request $request, RamayanaPaperOcrService $ocrService): JsonResponse
    {
        $ctx = $this->resolveContext($request);

        $validated = $request->validate([
            'image_base64' => 'required|string',
            'mime_type'    => 'nullable|string|max:60',
            'location_id'  => 'nullable|integer',
            'page_number'  => 'nullable|integer|min:1|max:50',
        ]);

        $locationId = $ctx['is_spg'] ? $ctx['user']->location_id : ($validated['location_id'] ?? null);
        $knownSkus  = [];
        if ($locationId) {
            $knownSkus = SalesInput::where('location_id', $locationId)
                ->select('sku')
                ->distinct()
                ->limit(120)
                ->pluck('sku')
                ->all();
        }

        try {
            $result = $ocrService->extractPage(
                $validated['image_base64'],
                $validated['mime_type'] ?? 'image/jpeg',
                $knownSkus,
                (int) ($validated['page_number'] ?? 1)
            );

            return response()->json([
                'success' => true,
                'data'    => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Simpan baris hasil koreksi preview Scan F4 ke Display atau Gudang toko target.
     */
    public function commitScan(Request $request): JsonResponse
    {
        $ctx  = $this->resolveContext($request);
        $user = $ctx['user'];

        $validated = $request->validate([
            'location_id'  => 'required|exists:locations,id',
            'stock_area'   => 'required|in:display,gudang',
            'mode'         => 'required|in:opname,add',
            'date'         => 'nullable|date',
            'items'        => 'required|array|min:1',
            'items.*.sku'  => 'required|string|max:255',
            'items.*.warna'=> 'nullable|string|max:120',
            'items.*.size' => 'nullable|string|max:40',
            'items.*.satuan'=> 'nullable|string|max:20',
            'items.*.qty'  => 'required|integer|min:0',
        ]);

        $locationId = $ctx['is_spg'] ? (int) $user->location_id : (int) $validated['location_id'];
        if (!$locationId) {
            return response()->json(['success' => false, 'message' => 'Lokasi counter belum ditentukan.'], 422);
        }

        $storeUserId = User::where('location_id', $locationId)
            ->whereHas('role', fn($q) => $q->where('slug', 'karyawan_ramayana'))
            ->value('id') ?: $user->id;

        $summary = RamayanaStockService::applyStockItems(
            $locationId,
            $storeUserId,
            $user->id,
            $validated['stock_area'],
            $validated['mode'],
            $validated['items'],
            $validated['date'] ?? null
        );

        $areaLabel = $validated['stock_area'] === 'gudang' ? 'Gudang' : 'Display';
        $modeLabel = $validated['mode'] === 'opname' ? 'Set Stok Riil (Opname)' : 'Tambah Stok';
        $msg = "Berhasil menyimpan {$summary['processed']} baris ke stok {$areaLabel} ({$modeLabel}).";
        if ($summary['resolved_reconciliations'] > 0) {
            $msg .= " {$summary['resolved_reconciliations']} catatan selisih penjualan otomatis terselesaikan.";
        }

        return response()->json([
            'success'      => true,
            'message'      => $msg,
            'redirect_url' => $ctx['is_spg']
                ? route('karyawan_ramayana.stocks.index')
                : route($ctx['route_prefix'] . '.show', $storeUserId),
        ]);
    }

    /**
     * Transfer stok antar area (`gudang` -> `display` atau `display` -> `gudang`).
     */
    public function transferArea(Request $request): RedirectResponse
    {
        $ctx  = $this->resolveContext($request);
        $user = $ctx['user'];

        $validated = $request->validate([
            'location_id' => 'nullable|exists:locations,id',
            'store_user_id'=> 'nullable|exists:users,id',
            'sku'         => 'required|string|max:255',
            'warna'       => 'nullable|string|max:120',
            'size'        => 'nullable|string|max:40',
            'satuan'      => 'nullable|string|max:20',
            'qty'         => 'required|integer|min:1',
            'from_area'   => 'required|in:display,gudang',
            'to_area'     => 'required|in:display,gudang|different:from_area',
        ]);

        $locationId = $ctx['is_spg'] ? $user->location_id : ($validated['location_id'] ?? null);
        $storeUserId = $validated['store_user_id'] ?? $user->id;

        try {
            RamayanaStockService::transferBetweenAreas(
                $locationId ? (int) $locationId : null,
                (int) $storeUserId,
                $validated['sku'],
                (string) ($validated['warna'] ?? ''),
                (string) ($validated['size'] ?? ''),
                (string) ($validated['satuan'] ?? 'PSG'),
                (int) $validated['qty'],
                $validated['from_area'],
                $validated['to_area']
            );

            $fromLabel = $validated['from_area'] === 'gudang' ? 'Gudang' : 'Display';
            $toLabel   = $validated['to_area'] === 'gudang' ? 'Gudang' : 'Display';
            return back()->with('success', "Berhasil memindahkan {$validated['qty']} {$validated['sku']} dari {$fromLabel} ke {$toLabel}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Selesaikan item penjualan yang terjadi sebelum stok tercatat (`stock_reconciliations`).
     */
    public function resolveReconciliation(Request $request, StockReconciliation $reconciliation): RedirectResponse
    {
        $ctx  = $this->resolveContext($request);
        $user = $ctx['user'];

        if ($ctx['is_spg'] && $user->location_id && (int) $reconciliation->location_id !== (int) $user->location_id) {
            abort(403, 'Anda hanya dapat menyesuaikan stok toko Anda sendiri.');
        }

        $validated = $request->validate([
            'method'             => 'required|in:warehouse,display_target,opname,dismiss',
            'real_stock_qty'     => 'nullable|integer|min:0',
            'target_display_key' => 'nullable|string|max:400',
            'resolution_note'    => 'nullable|string|max:255',
        ]);

        try {
            RamayanaStockService::resolveReconciliation(
                $reconciliation,
                $user,
                $validated['method'],
                isset($validated['real_stock_qty']) ? (int) $validated['real_stock_qty'] : null,
                $validated['resolution_note'] ?? null,
                $validated['target_display_key'] ?? null
            );

            return back()->with('success', "Penyesuaian stok '{$reconciliation->sku}' berhasil disimpan.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
