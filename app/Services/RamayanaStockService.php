<?php

namespace App\Services;

use App\Models\IncomingStock;
use App\Models\Location;
use App\Models\SalesInput;
use App\Models\StockReconciliation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RamayanaStockService
{
    public const AREA_DISPLAY = 'display';
    public const AREA_GUDANG  = 'gudang';
    public const AREA_RECORD  = 'record';

    public const IN_TYPES  = ['stock_in', 'incoming', 'transfer_in', 'adjustment_in'];
    public const OUT_TYPES = ['sale', 'transfer_out', 'adjustment_out'];

    public static function cleanText(?string $value): string
    {
        return trim((string) preg_replace('/\s+/', ' ', (string) $value));
    }

    /**
     * Deteksi & parse Excel format sederhana hasil konversi kertas F4:
     * Header minimal mengandung kolom Model/Nama/SKU dan Qty/Stok/Jumlah.
     * Mengembalikan null jika bukan format sederhana (lanjut ke parser Jaya Mandiri).
     *
     * @return array<int, array<string, mixed>>|null
     */
    public static function tryParseSimpleCounterSheet(array $rows): ?array
    {
        $headerIdx = null;
        $colModel = $colKode = $colWarna = $colSize = $colQty = $colSatuan = null;
        $sizeCols = [];

        foreach (array_slice($rows, 0, 6, true) as $idx => $row) {
            $m = $k = $w = $s = $q = $u = null;
            $sc = [];
            foreach ($row as $ci => $cell) {
                $h = strtolower(trim((string) $cell));
                if ($h === '') continue;
                if ($m === null && preg_match('/^(model|model\/type|nama barang|nama|sku|artikel)$/', $h)) $m = $ci;
                elseif ($k === null && preg_match('/^(kode|kode model)$/', $h)) $k = $ci;
                elseif ($w === null && preg_match('/^(warna|color)$/', $h)) $w = $ci;
                elseif ($s === null && preg_match('/^(size|ukuran|nomor|no\.? sepatu)$/', $h)) $s = $ci;
                elseif ($q === null && preg_match('/^(qty|stok|stock|stock akhir|stok akhir|jumlah|total)$/', $h)) $q = $ci;
                elseif ($u === null && preg_match('/^(satuan|unit)$/', $h)) $u = $ci;
                elseif (preg_match('/^\d{2}$/', $h) && (int) $h >= 18 && (int) $h <= 50) $sc[$ci] = $h;
            }
            if ($m !== null && ($q !== null || !empty($sc))) {
                $headerIdx = $idx;
                $colModel = $m; $colKode = $k; $colWarna = $w; $colSize = $s; $colQty = $q; $colSatuan = $u;
                $sizeCols = $sc;
                break;
            }
        }

        if ($headerIdx === null) {
            return null;
        }

        $items = [];
        foreach ($rows as $idx => $row) {
            if ($idx <= $headerIdx) continue;
            $sku = self::cleanText((string) ($row[$colModel] ?? ''));
            if ($sku === '' || in_array(strtolower($sku), ['total', 'grand total', 'subtotal', 'jumlah'], true)) {
                continue;
            }
            if ($colKode !== null) {
                $kodeVal = self::cleanText((string) ($row[$colKode] ?? ''));
                if ($kodeVal !== '' && !str_contains(strtolower($sku), strtolower($kodeVal))) {
                    $sku .= ' ' . $kodeVal;
                }
            }
            $warna = $colWarna !== null ? self::cleanText((string) ($row[$colWarna] ?? '')) : '';
            $satuan = ($colSatuan !== null && trim((string) ($row[$colSatuan] ?? '')) !== '')
                ? strtoupper(trim((string) $row[$colSatuan]))
                : 'PSG';

            if (!empty($sizeCols)) {
                $hasSizeQty = false;
                foreach ($sizeCols as $ci => $sz) {
                    $raw = $row[$ci] ?? null;
                    $qVal = is_numeric($raw) ? (int) round((float) $raw) : 0;
                    if ($qVal > 0) {
                        $hasSizeQty = true;
                        $items[] = [
                            'kode_barang' => '',
                            'sku'         => $sku,
                            'warna'       => $warna,
                            'size'        => $sz,
                            'satuan'      => $satuan,
                            'qty'         => $qVal,
                        ];
                    }
                }
                if ($hasSizeQty) continue;
            }

            if ($colQty !== null) {
                $qtyRaw = $row[$colQty] ?? 0;
                $qty = is_numeric($qtyRaw) ? (int) round((float) $qtyRaw) : (int) preg_replace('/[^0-9\-]/', '', (string) $qtyRaw);
                if ($qty > 0) {
                    $items[] = [
                        'kode_barang' => '',
                        'sku'         => $sku,
                        'warna'       => $warna,
                        'size'        => $colSize !== null ? self::cleanText((string) ($row[$colSize] ?? '')) : '',
                        'satuan'      => $satuan,
                        'qty'         => $qty,
                    ];
                }
            }
        }

        return $items;
    }

    /**
     * Tentukan scope toko (location_id + daftar user SPG di lokasi tersebut).
     *
     * @return array{location_id: ?int, user_ids: array<int, int>}
     */
    public static function getStoreScope(?int $locationId, ?int $fallbackUserId = null): array
    {
        if ($locationId) {
            $userIds = User::where('location_id', $locationId)->pluck('id')->all();
            if ($fallbackUserId && !in_array($fallbackUserId, $userIds, true)) {
                $userIds[] = $fallbackUserId;
            }
            return [
                'location_id' => $locationId,
                'user_ids'    => $userIds,
            ];
        }

        return [
            'location_id' => null,
            'user_ids'    => $fallbackUserId ? [$fallbackUserId] : [],
        ];
    }

    /**
     * Terapkan filter scope toko ke query `sales_inputs`, tetap kompatibel dengan
     * data lama yang mungkin belum memiliki `location_id`.
     */
    public static function scopeToStore($query, ?int $locationId, ?int $fallbackUserId = null)
    {
        $scope = self::getStoreScope($locationId, $fallbackUserId);

        if ($scope['location_id']) {
            return $query->where(function ($q) use ($scope) {
                $q->where('location_id', $scope['location_id']);
                if (!empty($scope['user_ids'])) {
                    $q->orWhere(function ($sub) use ($scope) {
                        $sub->whereNull('location_id')
                            ->whereIn('user_id', $scope['user_ids']);
                    });
                }
            });
        }

        return $query->whereIn('user_id', $scope['user_ids']);
    }

    /**
     * Hitung saldo stok saat ini pada area tertentu (`display` / `gudang`)
     * untuk satu kombinasi SKU + Warna + Size pada toko terkait.
     */
    public static function getAreaItemQty(
        ?int $locationId,
        ?int $fallbackUserId,
        string $area,
        string $sku,
        string $warna = '',
        string $size = ''
    ): int {
        $skuClean   = self::cleanText($sku);
        $warnaClean = self::cleanText($warna);
        $sizeClean  = self::cleanText($size);

        $inTypesSql  = "'" . implode("','", self::IN_TYPES) . "'";
        $outTypesSql = "'" . implode("','", self::OUT_TYPES) . "'";

        $query = SalesInput::query()
            ->where(function ($q) use ($area) {
                $q->where('stock_area', $area);
                if ($area === self::AREA_DISPLAY) {
                    $q->orWhereNull('stock_area');
                }
            })
            ->where('sku', $skuClean);

        self::scopeToStore($query, $locationId, $fallbackUserId);

        if ($warnaClean !== '') {
            $query->where('warna', $warnaClean);
        } else {
            $query->where(fn($q) => $q->whereNull('warna')->orWhere('warna', ''));
        }

        if ($sizeClean !== '') {
            $query->where('size', $sizeClean);
        } else {
            $query->where(fn($q) => $q->whereNull('size')->orWhere('size', ''));
        }

        $total = $query->selectRaw("SUM(CASE WHEN type IN ({$inTypesSql}) THEN qty WHEN type IN ({$outTypesSql}) THEN -qty ELSE 0 END) as qty")
            ->value('qty');

        return (int) ($total ?? 0);
    }

    /**
     * Ambil rincian stok Display & Gudang suatu toko per item (Model/SKU + Warna + Size).
     *
     * @return array<string, mixed>
     */
    public static function getStoreStockBreakdown(
        ?int $locationId,
        ?int $fallbackUserId = null,
        ?string $filterDate = null,
        string $search = ''
    ): array {
        $inTypesSql  = "'" . implode("','", self::IN_TYPES) . "'";
        $outTypesSql = "'" . implode("','", self::OUT_TYPES) . "'";

        $query = SalesInput::query();
        self::scopeToStore($query, $locationId, $fallbackUserId);

        if ($filterDate) {
            $query->whereDate('date', '<=', $filterDate);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('sku', 'like', "%{$search}%")
                    ->orWhere('warna', 'like', "%{$search}%")
                    ->orWhere('kode_barang', 'like', "%{$search}%");
            });
        }

        $rows = $query->selectRaw("
                sku,
                IFNULL(NULLIF(TRIM(warna), ''), '') as clean_warna,
                IFNULL(NULLIF(TRIM(size), ''), '') as clean_size,
                MAX(kode_barang) as kode_barang,
                MAX(IFNULL(NULLIF(TRIM(satuan), ''), 'PSG')) as satuan,
                SUM(CASE WHEN IFNULL(stock_area, 'display') = 'display' THEN (CASE WHEN type IN ({$inTypesSql}) THEN qty WHEN type IN ({$outTypesSql}) THEN -qty ELSE 0 END) ELSE 0 END) as display_qty,
                SUM(CASE WHEN stock_area = 'gudang' THEN (CASE WHEN type IN ({$inTypesSql}) THEN qty WHEN type IN ({$outTypesSql}) THEN -qty ELSE 0 END) ELSE 0 END) as gudang_qty,
                SUM(CASE WHEN stock_area = 'record' THEN (CASE WHEN type IN ({$inTypesSql}) THEN qty WHEN type IN ({$outTypesSql}) THEN -qty ELSE 0 END) ELSE 0 END) as record_qty
            ")
            ->groupByRaw('sku, clean_warna, clean_size')
            ->orderBy('sku')
            ->get();

        $flatStocks        = [];
        $groupedCards      = [];
        $totalDisplay      = 0;
        $totalGudang       = 0;
        $totalRecord       = 0;
        $uniqueSkus        = [];

        foreach ($rows as $r) {
            $disp = (int) $r->display_qty;
            $gud  = (int) $r->gudang_qty;
            $rec  = (int) ($r->record_qty ?? 0);
            $tot  = $disp + $gud;
            if ($disp === 0 && $gud === 0 && $rec === 0) {
                continue;
            }

            $sku    = self::cleanText($r->sku);
            $warna  = self::cleanText($r->clean_warna);
            $size   = self::cleanText($r->clean_size);
            $satuan = $r->satuan ?: 'PSG';

            $flatStocks[] = [
                'kode_barang' => $r->kode_barang,
                'sku'         => $sku,
                'warna'       => $warna,
                'size'        => $size,
                'satuan'      => $satuan,
                'display_qty' => $disp,
                'gudang_qty'  => $gud,
                'record_qty'  => $rec,
                'qty'         => $tot,
            ];

            $cardKey = strtolower($sku . '|' . $warna . '|' . $satuan);
            if (!isset($groupedCards[$cardKey])) {
                $groupedCards[$cardKey] = [
                    'sku'           => $sku,
                    'warna'         => $warna,
                    'kode_barang'   => $r->kode_barang,
                    'satuan'        => $satuan,
                    'total_display' => 0,
                    'total_gudang'  => 0,
                    'total_record'  => 0,
                    'total_stock'   => 0,
                    'sizes'         => [],
                ];
            }

            $groupedCards[$cardKey]['sizes'][$size] = [
                'display_qty' => $disp,
                'gudang_qty'  => $gud,
                'record_qty'  => $rec,
                'qty'         => $tot,
                'satuan'      => $satuan,
                'kode'        => $r->kode_barang,
            ];
            $groupedCards[$cardKey]['total_display'] += $disp;
            $groupedCards[$cardKey]['total_gudang']  += $gud;
            $groupedCards[$cardKey]['total_record']  += $rec;
            $groupedCards[$cardKey]['total_stock']   += $tot;

            $totalDisplay += $disp;
            $totalGudang  += $gud;
            $totalRecord  += $rec;
            if ($disp !== 0 || $gud !== 0) {
                $uniqueSkus[strtolower($sku . '|' . $warna)] = true;
            }
        }

        foreach ($groupedCards as &$group) {
            ksort($group['sizes'], SORT_NATURAL);
        }
        unset($group);

        return [
            'flat_stocks'       => $flatStocks,
            'grouped_stocks'    => array_values($groupedCards),
            'total_display'     => $totalDisplay,
            'total_gudang'      => $totalGudang,
            'total_record'      => $totalRecord,
            'total_overall'     => $totalDisplay + $totalGudang,
            'unique_sku_count'  => count($uniqueSkus),
            'all_products'      => collect($flatStocks)->filter(fn($s) => ($s['display_qty'] ?? 0) !== 0 || ($s['gudang_qty'] ?? 0) !== 0)->map(fn($s) => $s['sku'] . ($s['warna'] !== '' ? " ({$s['warna']})" : ''))->unique()->sort()->values()->all(),
        ];
    }

    /**
     * Daftar stok Display yang bisa dipilih langsung pada form Input Penjualan SPG.
     */
    public static function getAvailableDisplayStocksForSale(User $user): Collection
    {
        $breakdown = self::getStoreStockBreakdown($user->location_id, $user->id);

        return collect($breakdown['flat_stocks'])
            ->filter(fn($item) => ($item['display_qty'] ?? 0) > 0 || ($item['gudang_qty'] ?? 0) > 0)
            ->map(fn($item) => (object) [
                'sku'         => $item['sku'],
                'warna'       => $item['warna'],
                'size'        => $item['size'],
                'satuan'      => $item['satuan'],
                'display_qty' => $item['display_qty'],
                'gudang_qty'  => $item['gudang_qty'],
                'total_qty'   => $item['display_qty'],
            ])
            ->sortBy(fn($i) => strtolower($i->sku . ' ' . $i->warna . ' ' . $i->size))
            ->values();
    }

    /**
     * Ringkasan per toko (Display, Gudang, Total, SKU, Penyesuaian Pending)
     * untuk halaman indeks Super Admin & PIC Ramayana.
     *
     * @return array{counterStats: array<int, array<string, mixed>>, totalDisplay: int, totalGudang: int, totalOverallStock: int, pendingByLocation: Collection}
     */
    public static function getAllCounterSummaries(string $search = '', ?string $filterDate = null): array
    {
        $filterDate = $filterDate ?: Carbon::today()->toDateString();
        $inTypesSql  = "'" . implode("','", self::IN_TYPES) . "'";
        $outTypesSql = "'" . implode("','", self::OUT_TYPES) . "'";

        $query = User::whereHas('role', fn($q) => $q->where('slug', 'karyawan_ramayana'))
            ->where('is_active', true)
            ->with('location');

        if ($search !== '') {
            $matchingLocationIds = Location::query()
                ->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                    $words = array_filter(explode(' ', $search));
                    if (count($words) > 1) {
                        $q->orWhere(function ($subQ) use ($words) {
                            foreach ($words as $w) {
                                $subQ->where('name', 'like', "%{$w}%");
                            }
                        });
                    }
                })
                ->pluck('id')
                ->all();

            $query->where(function ($q) use ($search, $matchingLocationIds) {
                $q->where('name', 'like', "%{$search}%");
                if (!empty($matchingLocationIds)) {
                    $q->orWhereIn('location_id', $matchingLocationIds);
                }
            });
        }

        $users = $query->get();

        $inner = DB::table('sales_inputs as si')
            ->leftJoin('users as u', 'u.id', '=', 'si.user_id')
            ->selectRaw("
                COALESCE(si.location_id, u.location_id, si.user_id) as loc_key,
                si.sku,
                IFNULL(NULLIF(TRIM(si.warna), ''), '') as clean_warna,
                IFNULL(NULLIF(TRIM(si.size), ''), '') as clean_size,
                SUM(CASE WHEN IFNULL(si.stock_area, 'display') = 'display' THEN (CASE WHEN si.type IN ({$inTypesSql}) THEN si.qty WHEN si.type IN ({$outTypesSql}) THEN -si.qty ELSE 0 END) ELSE 0 END) as display_qty,
                SUM(CASE WHEN si.stock_area = 'gudang' THEN (CASE WHEN si.type IN ({$inTypesSql}) THEN si.qty WHEN si.type IN ({$outTypesSql}) THEN -si.qty ELSE 0 END) ELSE 0 END) as gudang_qty,
                SUM(CASE WHEN si.stock_area = 'record' THEN (CASE WHEN si.type IN ({$inTypesSql}) THEN si.qty WHEN si.type IN ({$outTypesSql}) THEN -si.qty ELSE 0 END) ELSE 0 END) as record_qty
            ")
            ->where('si.date', '<=', $filterDate)
            ->groupByRaw('loc_key, si.sku, clean_warna, clean_size');

        $aggByLocKey = DB::query()->fromSub($inner, 't')
            ->selectRaw('loc_key, SUM(display_qty) as display_stock, SUM(gudang_qty) as gudang_stock, SUM(record_qty) as record_stock, SUM(display_qty + gudang_qty) as total_stock, SUM(CASE WHEN display_qty != 0 OR gudang_qty != 0 THEN 1 ELSE 0 END) as total_sku')
            ->whereRaw('(display_qty != 0 OR gudang_qty != 0 OR record_qty != 0)')
            ->groupBy('loc_key')
            ->get()
            ->keyBy('loc_key');

        $pendingCountsByLoc = StockReconciliation::where('status', 'pending')
            ->selectRaw('location_id, COUNT(*) as cnt')
            ->groupBy('location_id')
            ->pluck('cnt', 'location_id');

        $counterStats      = [];
        $totalDisplay      = 0;
        $totalGudang       = 0;
        $totalRecord       = 0;
        $totalOverallStock = 0;
        $seenLocations     = [];

        foreach ($users as $u) {
            $locKey = $u->location_id ?: $u->id;
            $agg    = $aggByLocKey->get($locKey);

            $disp = (int) ($agg->display_stock ?? 0);
            $gud  = (int) ($agg->gudang_stock ?? 0);
            $rec  = (int) ($agg->record_stock ?? 0);
            $tot  = (int) ($agg->total_stock ?? 0);

            $counterStats[] = [
                'user_id'       => $u->id,
                'location_id'   => $u->location_id,
                'spg_name'      => $u->name,
                'location'      => $u->location->name ?? 'Belum Ada Lokasi',
                'display_stock' => $disp,
                'gudang_stock'  => $gud,
                'record_stock'  => $rec,
                'total_stock'   => $tot,
                'total_sku'     => (int) ($agg->total_sku ?? 0),
                'pending_count' => $u->location_id ? (int) ($pendingCountsByLoc[$u->location_id] ?? 0) : 0,
            ];

            $uniqueLocKey = $u->location_id ? 'loc_' . $u->location_id : 'user_' . $u->id;
            if (!isset($seenLocations[$uniqueLocKey])) {
                $seenLocations[$uniqueLocKey] = true;
                $totalDisplay      += $disp;
                $totalGudang       += $gud;
                $totalRecord       += $rec;
                $totalOverallStock += $tot;
            }
        }

        usort($counterStats, fn($a, $b) => $b['total_stock'] <=> $a['total_stock']);

        return [
            'counterStats'      => $counterStats,
            'totalDisplay'      => $totalDisplay,
            'totalGudang'       => $totalGudang,
            'totalRecord'       => $totalRecord,
            'totalOverallStock' => $totalOverallStock,
        ];
    }

    /**
     * Catat penjualan SPG: selalu memotong `display`, menahan Display agar tidak pernah
     * minus, dan mencatat selisih penjualan ke `stock_reconciliations` bila Display kurang.
     *
     * @param array<int, array<string, mixed>> $items
     * @return array{saved_count: int, warnings: array<int, string>}
     */
    public static function recordSaleWithAntiMinus(User $spg, string $date, array $items): array
    {
        $warnings   = [];
        $savedCount = 0;
        $locationId = $spg->location_id;

        DB::transaction(function () use ($spg, $date, $items, $locationId, &$warnings, &$savedCount) {
            foreach ($items as $item) {
                $sku     = self::cleanText($item['sku'] ?? '');
                $warna   = self::cleanText($item['warna'] ?? '');
                $size    = self::cleanText($item['size'] ?? '');
                $satuan  = self::cleanText($item['satuan'] ?? '') ?: 'PSG';
                $qty     = max(1, (int) ($item['qty'] ?? 1));
                $nominal = (int) preg_replace('/[^0-9]/', '', (string) ($item['nominal'] ?? 0));

                if ($sku === '') {
                    continue;
                }

                $availableDisplay = self::getAreaItemQty(
                    $locationId,
                    $spg->id,
                    self::AREA_DISPLAY,
                    $sku,
                    $warna,
                    $size
                );

                $saleRow = SalesInput::create([
                    'user_id'    => $spg->id,
                    'location_id'=> $locationId,
                    'type'       => 'sale',
                    'stock_area' => self::AREA_DISPLAY,
                    'date'       => $date,
                    'sku'        => $sku,
                    'size'       => $size,
                    'warna'      => $warna,
                    'satuan'     => $satuan,
                    'nominal'    => $nominal,
                    'qty'        => $qty,
                ]);
                $savedCount++;

                if ($availableDisplay < $qty) {
                    $shortfall = $qty - max(0, $availableDisplay);

                    // Tahan Display di 0 (anti-minus) sambil menandai butuh penyesuaian stok
                    SalesInput::create([
                        'user_id'    => $spg->id,
                        'location_id'=> $locationId,
                        'type'       => 'adjustment_in',
                        'stock_area' => self::AREA_DISPLAY,
                        'date'       => $date,
                        'sku'        => $sku,
                        'size'       => $size,
                        'warna'      => $warna,
                        'satuan'     => $satuan,
                        'nominal'    => null,
                        'qty'        => $shortfall,
                    ]);

                    StockReconciliation::create([
                        'location_id'    => $locationId,
                        'user_id'        => $spg->id,
                        'sales_input_id' => $saleRow->id,
                        'sale_date'      => $date,
                        'sku'            => $sku,
                        'warna'          => $warna,
                        'size'           => $size,
                        'satuan'         => $satuan,
                        'sold_qty'       => $qty,
                        'shortfall_qty'  => $shortfall,
                        'nominal'        => $nominal,
                        'status'         => 'pending',
                    ]);

                    $label = trim($sku . ($warna !== '' ? " ({$warna})" : '') . ($size !== '' ? " Size {$size}" : ''));
                    $warnings[] = "Penjualan '{$label}' ({$qty} {$satuan}) tersimpan ke omset. Stok Display dipertahankan di 0 dan {$shortfall} {$satuan} masuk daftar Penyesuaian Stok (SPG & PIC/Admin).";
                } elseif ($availableDisplay - $qty === 0) {
                    $label = trim($sku . ($warna !== '' ? " ({$warna})" : '') . ($size !== '' ? " Size {$size}" : ''));
                    $warnings[] = "Info: Stok Display '{$label}' sekarang tepat 0 {$satuan}.";
                }
            }
        });

        return [
            'saved_count' => $savedCount,
            'warnings'    => $warnings,
        ];
    }

    /**
     * Pindahkan stok antar area (`gudang` -> `display` atau sebaliknya) dalam 1 toko.
     */
    public static function transferBetweenAreas(
        ?int $locationId,
        int $storeUserId,
        string $sku,
        string $warna,
        string $size,
        string $satuan,
        int $qty,
        string $fromArea = self::AREA_GUDANG,
        string $toArea = self::AREA_DISPLAY
    ): void {
        if ($qty <= 0 || $fromArea === $toArea) {
            throw new \InvalidArgumentException('Jumlah transfer harus > 0 dan area asal/tujuan harus berbeda.');
        }

        $skuClean   = self::cleanText($sku);
        $warnaClean = self::cleanText($warna);
        $sizeClean  = self::cleanText($size);
        $satuanClean = self::cleanText($satuan) ?: 'PSG';
        $today      = Carbon::today()->toDateString();

        DB::transaction(function () use ($locationId, $storeUserId, $skuClean, $warnaClean, $sizeClean, $satuanClean, $qty, $fromArea, $toArea, $today) {
            $sourceQty = self::getAreaItemQty($locationId, $storeUserId, $fromArea, $skuClean, $warnaClean, $sizeClean);
            if ($sourceQty < $qty) {
                $fromLabel = $fromArea === self::AREA_GUDANG ? 'Gudang' : 'Display';
                throw new \RuntimeException("Stok {$fromLabel} tidak mencukupi (tersedia {$sourceQty} {$satuanClean}, diminta {$qty} {$satuanClean}).");
            }

            SalesInput::create([
                'user_id'     => $storeUserId,
                'location_id' => $locationId,
                'type'        => 'transfer_out',
                'stock_area'  => $fromArea,
                'date'        => $today,
                'sku'         => $skuClean,
                'warna'       => $warnaClean,
                'size'        => $sizeClean,
                'satuan'      => $satuanClean,
                'qty'         => $qty,
            ]);

            SalesInput::create([
                'user_id'     => $storeUserId,
                'location_id' => $locationId,
                'type'        => 'transfer_in',
                'stock_area'  => $toArea,
                'date'        => $today,
                'sku'         => $skuClean,
                'warna'       => $warnaClean,
                'size'        => $sizeClean,
                'satuan'      => $satuanClean,
                'qty'         => $qty,
            ]);
        });
    }

    /**
     * Terapkan batch item stok (misalnya hasil Scan Kertas F4) ke area `display` atau `gudang`
     * dengan mode `add` (tambah stok) atau `opname` (set stok riil persis sesuai kertas).
     *
     * @param array<int, array<string, mixed>> $items
     * @return array{processed: int, resolved_reconciliations: int}
     */
    public static function applyStockItems(
        ?int $locationId,
        int $storeUserId,
        int $actorId,
        string $targetArea,
        string $mode,
        array $items,
        ?string $date = null
    ): array {
        $area  = in_array($targetArea, [self::AREA_DISPLAY, self::AREA_GUDANG], true) ? $targetArea : self::AREA_DISPLAY;
        $date  = $date ?: Carbon::today()->toDateString();
        $processed = 0;
        $resolved  = 0;

        DB::transaction(function () use ($locationId, $storeUserId, $actorId, $area, $mode, $items, $date, &$processed, &$resolved) {
            foreach ($items as $item) {
                $sku    = self::cleanText($item['sku'] ?? '');
                $warna  = self::cleanText($item['warna'] ?? '');
                $size   = self::cleanText((string) ($item['size'] ?? ''));
                $satuan = self::cleanText($item['satuan'] ?? '') ?: 'PSG';
                $qty    = (int) ($item['qty'] ?? 0);

                if ($sku === '' || $qty < 0) {
                    continue;
                }

                if ($mode === 'opname') {
                    $currentQty = self::getAreaItemQty($locationId, $storeUserId, $area, $sku, $warna, $size);
                    $diff = $qty - $currentQty;

                    if ($diff > 0) {
                        SalesInput::create([
                            'user_id'     => $storeUserId,
                            'location_id' => $locationId,
                            'type'        => 'adjustment_in',
                            'stock_area'  => $area,
                            'date'        => $date,
                            'sku'         => $sku,
                            'warna'       => $warna,
                            'size'        => $size,
                            'satuan'      => $satuan,
                            'qty'         => $diff,
                        ]);
                    } elseif ($diff < 0) {
                        SalesInput::create([
                            'user_id'     => $storeUserId,
                            'location_id' => $locationId,
                            'type'        => 'adjustment_out',
                            'stock_area'  => $area,
                            'date'        => $date,
                            'sku'         => $sku,
                            'warna'       => $warna,
                            'size'        => $size,
                            'satuan'      => $satuan,
                            'qty'         => abs($diff),
                        ]);
                    }
                    $processed++;
                } elseif ($qty > 0) {
                    SalesInput::create([
                        'user_id'     => $storeUserId,
                        'location_id' => $locationId,
                        'type'        => 'stock_in',
                        'stock_area'  => $area,
                        'date'        => $date,
                        'sku'         => $sku,
                        'warna'       => $warna,
                        'size'        => $size,
                        'satuan'      => $satuan,
                        'qty'         => $qty,
                    ]);
                    $processed++;
                }

                // Jika Display disinkronkan/di-opname, tutup pending reconciliation item ini
                if ($area === self::AREA_DISPLAY && $locationId) {
                    $affected = StockReconciliation::where('location_id', $locationId)
                        ->where('status', 'pending')
                        ->where('sku', $sku)
                        ->where('warna', $warna)
                        ->where('size', $size)
                        ->update([
                            'status'          => 'resolved_opname',
                            'resolution_note' => 'Disinkronkan otomatis lewat scan/opname stok Display.',
                            'resolved_by'     => $actorId,
                            'resolved_at'     => now(),
                        ]);
                    $resolved += $affected;
                }
            }
        });

        return [
            'processed'                => $processed,
            'resolved_reconciliations' => $resolved,
        ];
    }

    /**
     * Selesaikan 1 item rekonsiliasi stok penjualan tanpa catatan stok:
     * - `warehouse`: potong stok Gudang (Display sudah netral di 0 lewat anti-minus offset)
     * - `opname`: set stok Display riil ke `$realStockQty`
     * - `dismiss`: tandai selesai (sudah dibereskan manual)
     */
    public static function resolveReconciliation(
        StockReconciliation $rec,
        User $actor,
        string $method,
        ?int $realStockQty = null,
        ?string $note = null,
        ?string $targetDisplayKey = null
    ): void {
        if ($rec->status !== 'pending') {
            throw new \RuntimeException('Item penyesuaian stok ini sudah diselesaikan sebelumnya.');
        }

        $today = Carbon::today()->toDateString();

        DB::transaction(function () use ($rec, $actor, $method, $realStockQty, $note, $targetDisplayKey, $today) {
            if ($method === 'warehouse') {
                $gudangQty = self::getAreaItemQty(
                    $rec->location_id,
                    $rec->user_id,
                    self::AREA_GUDANG,
                    $rec->sku,
                    $rec->warna,
                    $rec->size
                );

                if ($gudangQty < $rec->shortfall_qty) {
                    throw new \RuntimeException("Stok Gudang '{$rec->sku}' tidak mencukupi ({$gudangQty} {$rec->satuan}, butuh {$rec->shortfall_qty} {$rec->satuan}). Gunakan opsi Input Stok Riil jika barang berasal dari stok Display yang lupa diinput.");
                }

                SalesInput::create([
                    'user_id'     => $rec->user_id,
                    'location_id' => $rec->location_id,
                    'type'        => 'transfer_out',
                    'stock_area'  => self::AREA_GUDANG,
                    'date'        => $today,
                    'sku'         => $rec->sku,
                    'warna'       => $rec->warna,
                    'size'        => $rec->size,
                    'satuan'      => $rec->satuan ?: 'PSG',
                    'qty'         => $rec->shortfall_qty,
                ]);

                $rec->update([
                    'status'          => 'resolved_warehouse',
                    'resolution_note' => $note ?: "Dipotong {$rec->shortfall_qty} {$rec->satuan} dari Gudang.",
                    'resolved_by'     => $actor->id,
                    'resolved_at'     => now(),
                ]);
                return;
            }

            if ($method === 'display_target') {
                $parts = explode('|', (string) $targetDisplayKey);
                if (count($parts) < 4) {
                    throw new \InvalidArgumentException('Silakan pilih barang Display tujuan yang akan dipotong.');
                }
                $tSku    = self::cleanText($parts[0]);
                $tWarna  = self::cleanText($parts[1]);
                $tSize   = self::cleanText($parts[2]);
                $tSatuan = self::cleanText($parts[3]) ?: 'PSG';

                $avail = self::getAreaItemQty(
                    $rec->location_id,
                    $rec->user_id,
                    self::AREA_DISPLAY,
                    $tSku,
                    $tWarna,
                    $tSize
                );

                if ($avail < $rec->shortfall_qty) {
                    throw new \RuntimeException("Stok Display '{$tSku}' tidak mencukupi ({$avail} {$tSatuan}, butuh {$rec->shortfall_qty} {$tSatuan}).");
                }

                SalesInput::create([
                    'user_id'     => $rec->user_id,
                    'location_id' => $rec->location_id,
                    'type'        => 'adjustment_out',
                    'stock_area'  => self::AREA_DISPLAY,
                    'date'        => $today,
                    'sku'         => $tSku,
                    'warna'       => $tWarna,
                    'size'        => $tSize,
                    'satuan'      => $tSatuan,
                    'qty'         => $rec->shortfall_qty,
                ]);

                $targetLabel = trim($tSku . ($tWarna !== '' ? " [{$tWarna}]" : '') . ($tSize !== '' ? " Size {$tSize}" : ''));
                $rec->update([
                    'status'          => 'resolved_opname',
                    'resolution_note' => $note ?: "Dipotong {$rec->shortfall_qty} {$tSatuan} dari Display: {$targetLabel}.",
                    'resolved_by'     => $actor->id,
                    'resolved_at'     => now(),
                ]);
                return;
            }

            if ($method === 'opname') {
                $targetQty = max(0, (int) ($realStockQty ?? 0));
                $currentDisplay = self::getAreaItemQty(
                    $rec->location_id,
                    $rec->user_id,
                    self::AREA_DISPLAY,
                    $rec->sku,
                    $rec->warna,
                    $rec->size
                );
                $diff = $targetQty - $currentDisplay;

                if ($diff > 0) {
                    SalesInput::create([
                        'user_id'     => $rec->user_id,
                        'location_id' => $rec->location_id,
                        'type'        => 'adjustment_in',
                        'stock_area'  => self::AREA_DISPLAY,
                        'date'        => $today,
                        'sku'         => $rec->sku,
                        'warna'       => $rec->warna,
                        'size'        => $rec->size,
                        'satuan'      => $rec->satuan ?: 'PSG',
                        'qty'         => $diff,
                    ]);
                } elseif ($diff < 0) {
                    SalesInput::create([
                        'user_id'     => $rec->user_id,
                        'location_id' => $rec->location_id,
                        'type'        => 'adjustment_out',
                        'stock_area'  => self::AREA_DISPLAY,
                        'date'        => $today,
                        'sku'         => $rec->sku,
                        'warna'       => $rec->warna,
                        'size'        => $rec->size,
                        'satuan'      => $rec->satuan ?: 'PSG',
                        'qty'         => abs($diff),
                    ]);
                }

                $rec->update([
                    'status'          => 'resolved_opname',
                    'resolution_note' => $note ?: "Stok Display disetel sesuai fisik menjadi {$targetQty} {$rec->satuan}.",
                    'resolved_by'     => $actor->id,
                    'resolved_at'     => now(),
                ]);
                return;
            }

            $rec->update([
                'status'          => 'resolved_dismissed',
                'resolution_note' => $note ?: 'Ditandai selesai oleh petugas.',
                'resolved_by'     => $actor->id,
                'resolved_at'     => now(),
            ]);
        });
    }

    /**
     * Potong otomatis stok Display yang baru diinput/diimport untuk menutup
     * item penjualan pending (`stock_reconciliations`) pada toko terkait.
     */
    public static function reconcilePendingDisplayForLocation(int $locationId, ?int $actorId = null): int
    {
        $pending = StockReconciliation::where('location_id', $locationId)
            ->where('status', 'pending')
            ->orderBy('id')
            ->get();

        if ($pending->isEmpty()) {
            return 0;
        }

        $breakdown = self::getStoreStockBreakdown($locationId);
        $displayItems = collect($breakdown['flat_stocks'])
            ->filter(fn($s) => ($s['display_qty'] ?? 0) > 0)
            ->values()
            ->all();

        if (empty($displayItems)) {
            return 0;
        }

        $resolvedCount = 0;
        $today = Carbon::today()->toDateString();

        DB::transaction(function () use ($pending, &$displayItems, $locationId, $actorId, $today, &$resolvedCount) {
            foreach ($pending as $rec) {
                $need = (int) $rec->shortfall_qty;
                if ($need <= 0) {
                    continue;
                }

                $recSku   = strtolower(self::cleanText($rec->sku));
                $recWarna = strtolower(self::cleanText($rec->warna));
                $recSize  = strtolower(self::cleanText($rec->size));

                // Cari item Display yang cocok:
                // 1) exact SKU+Warna+Size, 2) prefix SKU + Size, 3) prefix SKU pada Display tanpa size (size='')
                $matchIdx = null;
                $fallbackNoSizeIdx = null;
                foreach ($displayItems as $idx => $item) {
                    if ($item['display_qty'] <= 0) continue;
                    $iSku   = strtolower($item['sku']);
                    $iWarna = strtolower($item['warna']);
                    $iSize  = strtolower($item['size']);
                    $skuMatch = ($iSku === $recSku) || str_starts_with($iSku, $recSku) || str_starts_with($recSku, $iSku);
                    if (!$skuMatch) continue;

                    if ($iSize === $recSize) {
                        if ($iSku === $recSku && ($recWarna === '' || $iWarna === $recWarna)) {
                            $matchIdx = $idx;
                            break;
                        }
                        if ($matchIdx === null) {
                            $matchIdx = $idx;
                        }
                    } elseif ($iSize === '' && $fallbackNoSizeIdx === null) {
                        $fallbackNoSizeIdx = $idx;
                    }
                }
                if ($matchIdx === null) {
                    $matchIdx = $fallbackNoSizeIdx;
                }

                if ($matchIdx === null) {
                    continue;
                }

                $matched = &$displayItems[$matchIdx];
                $deduct = min($need, (int) $matched['display_qty']);
                if ($deduct <= 0) {
                    continue;
                }

                SalesInput::create([
                    'user_id'     => $rec->user_id,
                    'location_id' => $locationId,
                    'type'        => 'adjustment_out',
                    'stock_area'  => self::AREA_DISPLAY,
                    'date'        => $today,
                    'sku'         => $matched['sku'],
                    'warna'       => $matched['warna'],
                    'size'        => $matched['size'],
                    'satuan'      => $matched['satuan'] ?: 'PSG',
                    'qty'         => $deduct,
                ]);
                $matched['display_qty'] -= $deduct;

                if ($deduct >= $need) {
                    $rec->update([
                        'status'          => 'resolved_opname',
                        'resolution_note' => 'Otomatis memotong stok Display yang diinput.',
                        'resolved_by'     => $actorId,
                        'resolved_at'     => now(),
                    ]);
                    $resolvedCount++;
                } else {
                    $rec->update([
                        'shortfall_qty' => $need - $deduct,
                    ]);
                }
            }
        });

        return $resolvedCount;
    }

    /**
     * Ambil daftar item Display bersaldo > 0 per location_id untuk dropdown Potong Stok Display.
     *
     * @param array<int, int> $locationIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public static function getDisplayTargetsForLocations(array $locationIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $locationIds))));
        if (empty($ids)) {
            return [];
        }

        $inTypesSql  = "'" . implode("','", self::IN_TYPES) . "'";
        $outTypesSql = "'" . implode("','", self::OUT_TYPES) . "'";

        $rows = SalesInput::query()
            ->whereIn('location_id', $ids)
            ->where(fn($q) => $q->where('stock_area', self::AREA_DISPLAY)->orWhereNull('stock_area'))
            ->selectRaw("
                location_id,
                sku,
                IFNULL(NULLIF(TRIM(warna), ''), '') as clean_warna,
                IFNULL(NULLIF(TRIM(size), ''), '') as clean_size,
                MAX(IFNULL(NULLIF(TRIM(satuan), ''), 'PSG')) as satuan,
                SUM(CASE WHEN type IN ({$inTypesSql}) THEN qty WHEN type IN ({$outTypesSql}) THEN -qty ELSE 0 END) as qty
            ")
            ->groupByRaw('location_id, sku, clean_warna, clean_size')
            ->orderBy('sku')
            ->get();

        $grouped = [];
        foreach ($rows as $r) {
            $qty = (int) $r->qty;
            if ($qty <= 0) continue;
            $sku    = self::cleanText($r->sku);
            $warna  = self::cleanText($r->clean_warna);
            $size   = self::cleanText($r->clean_size);
            $satuan = $r->satuan ?: 'PSG';
            $label  = $sku
                . ($warna !== '' ? " [{$warna}]" : '')
                . ($size !== '' ? " Size {$size}" : ' (Tanpa Rincian Size)')
                . " — Sisa: {$qty} {$satuan}";

            $grouped[(int) $r->location_id][] = [
                'key'   => "{$sku}|{$warna}|{$size}|{$satuan}",
                'label' => $label,
                'qty'   => $qty,
            ];
        }

        return $grouped;
    }
}
