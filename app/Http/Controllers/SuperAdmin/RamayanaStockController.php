<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SalesInput;
use App\Models\Location;
use App\Models\User;
use App\Models\IncomingStock;
use App\Models\IncomingStockItem;
use App\Models\Setting;
use App\Models\StockReconciliation;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Services\ExcelImportReader;
use App\Services\RamayanaStockService;

class RamayanaStockController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search', '');
        $filterDate = $request->query('date', Carbon::today()->toDateString());

        $summary = RamayanaStockService::getAllCounterSummaries($search, $filterDate);
        $counterStats      = $summary['counterStats'];
        $totalDisplay      = $summary['totalDisplay'];
        $totalGudang       = $summary['totalGudang'];
        $totalRecord       = $summary['totalRecord'];
        $totalOverallStock = $summary['totalOverallStock'];

        $locations = Location::all();

        // Ambil timestamp import terakhir untuk setiap lokasi
        $importTimestamps = Setting::where('key', 'like', 'stock_last_import_%')
            ->get()
            ->mapWithKeys(function ($s) {
                $locId = str_replace('stock_last_import_', '', $s->key);
                return [$locId => $s->value];
            })
            ->toArray();

        $pendingReconciliations = StockReconciliation::where('status', 'pending')
            ->with(['location', 'user'])
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->get();

        return view('super-admin.ramayana-stocks.index', compact(
            'counterStats', 'search', 'totalDisplay', 'totalGudang', 'totalRecord', 'totalOverallStock',
            'locations', 'filterDate', 'importTimestamps', 'pendingReconciliations'
        ));
    }

    public function show($id, Request $request)
    {
        $user = User::findOrFail($id);
        $search = $request->query('search', '');
        $filterDate = $request->query('date', Carbon::today()->toDateString());

        $breakdown = RamayanaStockService::getStoreStockBreakdown($user->location_id, $user->id, $filterDate, $search);
        $flatStocks        = $breakdown['flat_stocks'];
        $totalDisplay      = $breakdown['total_display'];
        $totalGudang       = $breakdown['total_gudang'];
        $totalRecord       = $breakdown['total_record'];
        $totalOverallStock = $breakdown['total_overall'];
        $uniqueSkuCount    = $breakdown['unique_sku_count'];
        $allProducts       = $breakdown['all_products'];

        $pendingReconciliations = StockReconciliation::query()
            ->when($user->location_id, fn($q) => $q->where('location_id', $user->location_id), fn($q) => $q->where('user_id', $user->id))
            ->where('status', 'pending')
            ->with(['location', 'user'])
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->get();

        return view('super-admin.ramayana-stocks.show', compact(
            'user', 'flatStocks', 'search', 'totalDisplay', 'totalGudang', 'totalRecord',
            'uniqueSkuCount', 'totalOverallStock', 'allProducts', 'filterDate', 'pendingReconciliations'
        ));
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="Template_Stok_Counter_F4.csv"',
        ];

        $callback = function() {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Model', 'Warna', 'Size', 'Qty', 'Satuan']);
            fputcsv($file, ['BlackHawk (M) 0325', 'Htm/Pth', '34', '2', 'PSG']);
            fputcsv($file, ['CG-Confero (L) 1126', 'Htm/Htm', '39', '1', 'PSG']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file',
            'import_location_id' => 'required|exists:locations,id'
        ]);

        $allowedExtensions = ['xlsx', 'xls', 'ods', 'csv'];
        $ext = strtolower($request->file('file')->getClientOriginalExtension());
        if ($ext === 'xlsb') {
            return redirect()->back()->with('error', 'File berformat Excel Binary Workbook (.xlsb) belum didukung. Silakan buka file tersebut di Excel, lalu "Save As" → pilih "Excel Workbook (*.xlsx)", kemudian upload ulang file .xlsx tersebut.');
        }
        if (!in_array($ext, $allowedExtensions)) {
            return redirect()->back()->with('error', 'Format file tidak didukung. Gunakan file Excel (xlsx, xls, ods) atau CSV.');
        }

        $debugLog = [];
        $debugLog[] = "=== IMPORT START: " . now()->toDateTimeString() . " ===";
        $debugLog[] = "Location ID: " . $request->import_location_id;

        try {
            $ext  = strtolower($request->file('file')->getClientOriginalExtension());
            $rows = ExcelImportReader::readRows($request->file('file')->path(), $ext);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal membaca file Excel. ' . $e->getMessage());
        }

        if (true) {
            $debugLog[] = "Total rows in Excel: " . count($rows);

            if (empty($rows)) {
                return redirect()->back()->with('error', 'File Excel sama sekali kosong atau gagal terbaca.');
            }

            // Log first 10 rows for debugging
            foreach (array_slice($rows, 0, 10) as $i => $r) {
                $debugLog[] = "Row[$i]: " . json_encode($r);
            }

            // Temukan User (Karyawan Ramayana) yang bertugas di lokasi tersebut
            $userId = \App\Models\User::where('location_id', $request->import_location_id)
                ->whereHas('role', function($q) {
                    $q->where('slug', 'karyawan_ramayana');
                })->value('id');

            if (!$userId) {
                return redirect()->back()->with('error', 'Lokasi ini belum memiliki akun Karyawan Ramayana. Silakan tugaskan/edit akun Karyawan ke lokasi ini terlebih dahulu.');
            }
            $debugLog[] = "User ID found: $userId";

            $successCount = 0;
            $skippedCount = 0;
            $insertData = [];
            $now = now();

            $importMode = $request->input('import_mode', 'add'); // 'add' or 'replace'
            $importArea = in_array($request->input('import_stock_area'), ['display', 'gudang', 'record'], true)
                ? $request->input('import_stock_area')
                : 'record';
            $debugLog[] = "Import Mode: {$importMode} | Area: {$importArea}";

            if ($importMode === 'replace') {
                // Hapus stock_in/incoming/adjustment lama pada area yang dipilih untuk toko ini
                SalesInput::where('user_id', $userId)
                    ->whereIn('type', ['stock_in', 'incoming', 'adjustment_in', 'adjustment_out'])
                    ->where(function ($q) use ($importArea) {
                        $q->where('stock_area', $importArea);
                        if ($importArea === 'display') {
                            $q->orWhereNull('stock_area');
                        }
                    })
                    ->delete();
                $debugLog[] = "Deleted old {$importArea} stock for user $userId (Replace Mode)";

                $existingSales = $importArea === 'display'
                    ? SalesInput::select(
                        'kode_barang',
                        'size',
                        DB::raw('SUM(qty) as total_out')
                    )
                    ->where('user_id', $userId)
                    ->where('type', 'sale')
                    ->whereNotNull('kode_barang')
                    ->where('kode_barang', '!=', '')
                    ->groupBy('kode_barang', 'size')
                    ->get()
                    ->keyBy(fn($row) => $row->kode_barang . '|' . ($row->size ?? ''))
                    : collect();
            } else {
                $existingSales = collect();
            }

            // ── Parsing baris data ──────────────────────────────────────────────────────
            // Deteksi kolom PER BARIS berdasarkan pola isinya, bukan posisi kolom header.
            // Laporan JAYA MANDIRI/Ramayana memakai merged-cell yang membuat posisi kolom
            // data bergeser dari posisi kolom header (mis. header "Nama Barang" ada di
            // kolom 10, tapi isi nama barangnya sendiri ada di kolom 11; qty demikian juga).
            // Jadi tiap baris dipindai ulang: kolom "kode" = sel berisi angka murni (>=4
            // digit), kolom "qty" = sel pertama berpola "angka + satuan" setelah kolom kode,
            // kolom "nama" = sel teks pertama yang berada di antara kolom kode dan kolom qty.
            $simpleItems = RamayanaStockService::tryParseSimpleCounterSheet($rows);
            if ($simpleItems !== null) {
                $now = now();
                foreach ($simpleItems as $item) {
                    $insertData[] = [
                        'user_id'     => $userId,
                        'location_id' => $request->import_location_id,
                        'type'        => ($importMode === 'replace') ? 'stock_in' : 'incoming',
                        'stock_area'  => $importArea,
                        'date'        => $now->toDateString(),
                        'sku'         => $item['sku'],
                        'kode_barang' => '',
                        'size'        => $item['size'],
                        'warna'       => $item['warna'],
                        'satuan'      => $item['satuan'],
                        'nominal'     => null,
                        'qty'         => $item['qty'],
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ];
                    $successCount++;
                }
            } else {
            foreach ($rows as $i => $row) {
                $colKode = null;
                foreach ($row as $ci => $cell) {
                    if (preg_match('/^\d{4,}$/', trim((string)$cell))) {
                        $colKode = $ci;
                        break;
                    }
                }
                if ($colKode === null) {
                    continue; // baris tanpa kode barang numerik (header/separator/footer/subtotal)
                }
                $kodeBarang = trim((string)$row[$colKode]);

                $colQty = null;
                $qtyCell = null;
                foreach ($row as $ci => $cell) {
                    if ($ci <= $colKode) continue;
                    $val = trim((string)$cell);
                    if ($val === '' || $val[0] === '(') continue; // lewati sel "Keterangan" berformat "( ... )"
                    if (is_numeric($cell) || preg_match('/^-?\d+(\.\d+)?\s*[A-Za-z]+/', $val)) {
                        $colQty = $ci;
                        $qtyCell = $cell;
                        break;
                    }
                }
                if ($colQty === null) {
                    $skippedCount++;
                    $debugLog[] = "SKIP[$i] qty tidak ditemukan: kode=$kodeBarang";
                    continue;
                }
                $qtyRaw = trim((string)$qtyCell);

                $colNama = null;
                foreach ($row as $ci => $cell) {
                    if ($ci <= $colKode || $ci >= $colQty) continue;
                    if (trim((string)$cell) !== '') { $colNama = $ci; break; }
                }
                $namaBarang = $colNama !== null ? trim((string)$row[$colNama]) : '';
                $warnaExcel = '';
                $sizeExcel  = '';

                // ── Filter baris tidak valid ──────────────────────────────────────────
                // 1. Baris kosong — nama barang wajib ada (kode boleh '-' atau kosong)
                if ($namaBarang === '') {
                    continue;
                }
                // 2. Baris footer / subtotal / total Excel Ramayana
                $lowerNama = strtolower($namaBarang);
                $lowerKode = strtolower($kodeBarang);
                if (
                    stripos($namaBarang, 'ACCOS') !== false ||
                    in_array(trim($lowerNama), ['total', 'grand total', 'subtotal', 'jumlah', 'total :', 'total:']) ||
                    in_array(trim($lowerKode), ['total', 'grand total', 'subtotal', 'jumlah'])
                ) {
                    $skippedCount++;
                    $debugLog[] = "SKIP[$i] footer/accos: kode=$kodeBarang nama=$namaBarang";
                    continue;
                }
                // 3. Nama barang terlalu pendek (< 3 karakter) = baris invalid
                if (mb_strlen($namaBarang) < 3) {
                    $skippedCount++;
                    continue;
                }

                // ── Normalisasi kode barang ───────────────────────────────────────────
                // Format Ramayana POS: kode barang seringkali '-' (tidak ada kode artikel)
                // Dalam kasus itu, gunakan nama barang sebagai identifier (kode dikosongkan)
                $isDashKode = ($kodeBarang === '-' || $kodeBarang === '' || $kodeBarang === '0');
                if ($isDashKode) {
                    $kodeBarang = ''; // simpan kosong, sku = nama barang
                } else {
                    // Tolak kode yang terlalu pendek (< 3 char tanpa separator)
                    $kodeClean = preg_replace('/[\s\-_\.]+/', '', $kodeBarang);
                    if (strlen($kodeClean) < 3) {
                        $skippedCount++;
                        $debugLog[] = "SKIP[$i] kode tidak valid: '$kodeBarang'";
                        continue;
                    }
                }

                // ── Ekstrak qty ───────────────────────────────────────────────────────
                // Format Ramayana POS: qty bisa negatif (saldo defisit) → PERTAHANKAN tanda
                // minusnya persis seperti di Excel (jangan di-abs()), supaya stok yang
                // ditampilkan sama persis dengan sumber datanya.
                $qty = 0;
                if (is_numeric($qtyCell) && $qtyCell !== null && $qtyCell !== '') {
                    // PhpSpreadsheet mengembalikan angka langsung
                    $qty = (int)round((float)$qtyCell);
                } elseif (preg_match('/(-?\d+(\.\d+)?)/', $qtyRaw, $matches)) {
                    $qty = (int)round((float)$matches[1]);
                }

                $satuan = 'PSG';
                if (preg_match('/[-\d]+\.?\d*\s+([A-Za-z]+)/', $qtyRaw, $unitMatches)) {
                    $unitUp = strtoupper($unitMatches[1]);
                    // Hanya ambil unit yang masuk akal
                    if (in_array($unitUp, ['PSG', 'PCS', 'BJ', 'LSN', 'LUSIN', 'KODI', 'SET', 'BOX', 'DOS'])) {
                        $satuan = $unitUp;
                    }
                }

                // ── Ekstrak size dari nama barang atau kolom size ─────────────────────
                $size = '';
                $sku  = $namaBarang;
                if (!empty($sizeExcel)) {
                    $size = $sizeExcel;
                } else {
                    // Pola: nama diakhiri spasi + 2-3 digit (ukuran sepatu)
                    if (preg_match('/\s(\d{2,3})$/', $namaBarang, $matches)) {
                        $size = $matches[1];
                        $sku  = trim(substr($namaBarang, 0, -strlen($matches[0])));
                    }
                }

                $warna = $warnaExcel;

                if ($importMode === 'replace') {
                    // Kunci pencarian: gunakan kode jika ada, fallback ke sku
                    $lookupKey = ($kodeBarang !== '') ? $kodeBarang : $sku;
                    $saleKey  = $lookupKey . '|' . $size;
                    $totalOut = isset($existingSales[$saleKey]) ? (int)$existingSales[$saleKey]->total_out : 0;
                    $finalQty = $qty + $totalOut;
                    $insertType = 'stock_in';
                    if ($successCount <= 5) {
                        $debugLog[] = "REPLACE[$i]: kode=$kodeBarang size=$size excelQty=$qty sales=$totalOut finalQty=$finalQty";
                    }
                } else {
                    $finalQty   = $qty;
                    $insertType = 'incoming';
                }

                $insertData[] = [
                    'user_id'     => $userId,
                    'location_id' => $request->import_location_id,
                    'type'        => $insertType,
                    'stock_area'  => $importArea,
                    'date'        => $now->toDateString(),
                    'sku'         => $sku,
                    'kode_barang' => $kodeBarang,
                    'size'        => $size,
                    'warna'       => $warna,
                    'satuan'      => $satuan,
                    'nominal'     => null,
                    'qty'         => $finalQty,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];

                $successCount++;
                if ($successCount <= 5) {
                    $debugLog[] = "OK[$i]: kode=$kodeBarang | sku=$sku | size=$size | qty=$qty | finalQty=$finalQty";
                }
            }
            }
            $debugLog[] = "Parsed OK: $successCount | Skipped: $skippedCount";


            $debugLog[] = "Total rows parsed: $successCount";
            $debugLog[] = "Total records to insert: " . count($insertData);

            // Insert semua ke tabel sekaligus
            $actualInserted = 0;
            if (!empty($insertData)) {
                $chunks = array_chunk($insertData, 500);
                foreach ($chunks as $chunk) {
                    SalesInput::insert($chunk);
                    $actualInserted += count($chunk);
                }
            }

            $debugLog[] = "Actually inserted: $actualInserted";
            $debugLog[] = "=== IMPORT END ===";

            // Simpan debug log ke file
            file_put_contents(storage_path('logs/import_debug.log'), implode("\n", $debugLog) . "\n\n", FILE_APPEND);

            // Simpan timestamp import terakhir untuk lokasi ini
            $locationId = $request->import_location_id;
            Setting::updateOrCreate(
                ['key' => "stock_last_import_{$locationId}"],
                ['value' => now()->toDateTimeString()]
            );

            $autoResolved = 0;
            if ($importArea === 'display') {
                $autoResolved = RamayanaStockService::reconcilePendingDisplayForLocation((int) $locationId, auth()->id());
            }

            $modeText = ($importMode === 'replace') ? 'Ganti Total Stok' : 'Tambah Stok (Barang Datang)';
            $message = "Berhasil ($modeText)! $successCount baris Excel dibaca, $actualInserted produk stok berhasil diproses.";
            if ($autoResolved > 0) {
                $message .= " $autoResolved penjualan tertunda otomatis memotong stok Display.";
            }
            return redirect()->route('super-admin.ramayana-stocks.index')->with('success', $message);
        }
    }

    // ========================================================================
    // BARANG MASUK (INCOMING STOCK)
    // ========================================================================

    /**
     * Form tambah barang masuk untuk counter tertentu
     */
    public function createIncoming($userId)
    {
        $user = User::findOrFail($userId);

        // Ambil daftar SKU yang sudah ada di stok counter ini
        $existingSkus = SalesInput::where('user_id', $user->id)
            ->where('type', 'stock_in')
            ->select('sku', 'kode_barang', 'size', 'warna', 'satuan')
            ->distinct()
            ->orderBy('sku')
            ->get();

        return view('super-admin.ramayana-stocks.incoming.create', compact('user', 'existingSkus'));
    }

    /**
     * Simpan barang masuk
     */
    public function storeIncoming(Request $request, $userId)
    {
        $user = User::findOrFail($userId);

        $request->validate([
            'date'         => 'required|date',
            'stock_area'   => 'nullable|in:display,gudang',
            'note'         => 'nullable|string|max:255',
            'items'        => 'required|array|min:1',
            'items.*.sku'  => 'required|string',
            'items.*.qty'  => 'required|integer|min:1',
        ]);

        $targetArea = in_array($request->input('stock_area'), ['display', 'gudang'], true)
            ? $request->input('stock_area')
            : 'gudang';

        DB::beginTransaction();
        try {
            $totalItems = count($request->items);
            $totalQty = 0;

            // Buat record riwayat
            $incoming = IncomingStock::create([
                'user_id'     => $user->id,
                'location_id' => $user->location_id,
                'stock_area'  => $targetArea,
                'date'        => $request->date,
                'note'        => $request->note,
                'total_items' => $totalItems,
                'total_qty'   => 0, // akan diupdate setelah loop
                'created_by'  => auth()->id(),
            ]);

            $now = now();

            foreach ($request->items as $item) {
                $qty = (int) $item['qty'];
                $totalQty += $qty;

                // Simpan detail item ke incoming_stock_items
                IncomingStockItem::create([
                    'incoming_stock_id' => $incoming->id,
                    'sku'               => $item['sku'],
                    'kode_barang'       => $item['kode_barang'] ?? null,
                    'size'              => $item['size'] ?? null,
                    'warna'             => $item['warna'] ?? '',
                    'satuan'            => $item['satuan'] ?? 'PSG',
                    'qty'               => $qty,
                ]);

                // Tambahkan ke sales_inputs sebagai type 'incoming' sesuai target area
                SalesInput::create([
                    'user_id'     => $user->id,
                    'location_id' => $user->location_id,
                    'type'        => 'incoming',
                    'stock_area'  => $targetArea,
                    'date'        => $request->date,
                    'sku'         => $item['sku'],
                    'kode_barang' => $item['kode_barang'] ?? null,
                    'size'        => $item['size'] ?? null,
                    'warna'       => $item['warna'] ?? '',
                    'satuan'      => $item['satuan'] ?? 'PSG',
                    'nominal'     => null,
                    'qty'         => $qty,
                ]);
            }

            $incoming->update(['total_qty' => $totalQty]);

            DB::commit();

            return redirect()
                ->route('super-admin.ramayana-stocks.show', $user->id)
                ->with('success', "Berhasil menambahkan $totalItems barang masuk dengan total $totalQty qty.");

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menyimpan barang masuk: ' . $e->getMessage());
        }
    }

    /**
     * Riwayat barang masuk per counter
     */
    public function incomingHistory($userId)
    {
        $user = User::findOrFail($userId);

        $incomingStocks = IncomingStock::where('user_id', $user->id)
            ->with('createdBy')
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->get();

        // Grup berdasarkan bulan
        $groupedByMonth = $incomingStocks->groupBy(function ($item) {
            return Carbon::parse($item->date)->translatedFormat('F Y');
        });

        $totalRecords = $incomingStocks->count();
        $grandTotalQty = $incomingStocks->sum('total_qty');
        $grandTotalItems = $incomingStocks->sum('total_items');

        return view('super-admin.ramayana-stocks.incoming.history', compact(
            'user', 'groupedByMonth', 'totalRecords', 'grandTotalQty', 'grandTotalItems'
        ));
    }

    /**
     * Detail barang masuk spesifik (format laporan stok)
     */
    public function incomingDetail($userId, $incomingStockId)
    {
        $user = User::findOrFail($userId);
        $incomingStock = IncomingStock::where('user_id', $user->id)
            ->with(['items', 'createdBy'])
            ->findOrFail($incomingStockId);

        return view('super-admin.ramayana-stocks.incoming.show', compact('user', 'incomingStock'));
    }

    /**
     * Hapus riwayat barang masuk beserta data stoknya
     */
    public function destroyIncoming($userId, $incomingStockId)
    {
        $user = User::findOrFail($userId);
        $incomingStock = IncomingStock::where('user_id', $user->id)->findOrFail($incomingStockId);

        DB::beginTransaction();
        try {
            // Hapus data incoming di sales_inputs yang sesuai tanggal dan item
            foreach ($incomingStock->items as $item) {
                SalesInput::where('user_id', $user->id)
                    ->where('type', 'incoming')
                    ->where('date', $incomingStock->date->toDateString())
                    ->where('sku', $item->sku)
                    ->where('qty', $item->qty)
                    ->limit(1)
                    ->delete();
            }

            // Hapus incoming_stock (items auto cascade)
            $incomingStock->delete();

            DB::commit();

            return redirect()
                ->route('super-admin.ramayana-stocks.incoming.history', $user->id)
                ->with('success', 'Riwayat barang masuk berhasil dihapus.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menghapus: ' . $e->getMessage());
        }
    }
}
