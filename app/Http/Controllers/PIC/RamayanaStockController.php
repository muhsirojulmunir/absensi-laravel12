<?php

namespace App\Http\Controllers\PIC;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SalesInput;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Setting;
use App\Models\IncomingStock;
use App\Models\StockReconciliation;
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

        return view('pic.ramayana-stocks.index', compact(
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

        return view('pic.ramayana-stocks.show', compact(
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
        $debugLog[] = "=== IMPORT START (PIC): " . now()->toDateTimeString() . " ===";
        $debugLog[] = "Location ID: " . $request->import_location_id;

        try {
            $ext  = strtolower($request->file('file')->getClientOriginalExtension());
            $rows = ExcelImportReader::readRows($request->file('file')->path(), $ext);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal membaca file Excel. ' . $e->getMessage());
        }

        if (true) {
            if (empty($rows)) {
                return redirect()->back()->with('error', 'File Excel sama sekali kosong atau gagal terbaca.');
            }

            $userId = User::where('location_id', $request->import_location_id)
                ->whereHas('role', function($q) {
                    $q->where('slug', 'karyawan_ramayana');
                })->value('id');

            if (!$userId) {
                return redirect()->back()->with('error', 'Lokasi ini belum memiliki akun Karyawan Ramayana.');
            }
            $successCount = 0;
            $skippedCount = 0;
            $insertData = [];
            $now = now();

            $importMode = $request->input('import_mode', 'add'); // 'add' or 'replace'
            $importArea = in_array($request->input('import_stock_area'), ['display', 'gudang', 'record'], true)
                ? $request->input('import_stock_area')
                : 'record';

            if ($importMode === 'replace') {
                SalesInput::where('user_id', $userId)
                    ->whereIn('type', ['stock_in', 'incoming', 'adjustment_in', 'adjustment_out'])
                    ->where('stock_area', $importArea)
                    ->delete();

                IncomingStock::where('user_id', $userId)
                    ->where('stock_area', $importArea)
                    ->delete();

                // PENTING: Data penjualan (sale) TIDAK dihapus — itu data krusial!
                // Kompensasi per kode_barang + size hanya bila mengganti area display.
                $existingSales = $importArea === 'display'
                    ? SalesInput::select(
                        'kode_barang',
                        'size',
                        DB::raw('SUM(qty) as total_out')
                    )
                    ->where('user_id', $userId)
                    ->where('type', 'sale')
                    ->where('stock_area', 'display')
                    ->whereNotNull('kode_barang')
                    ->where('kode_barang', '!=', '')
                    ->groupBy('kode_barang', 'size')
                    ->get()
                    ->keyBy(function ($row) {
                        return $row->kode_barang . '|' . ($row->size ?? '');
                    })
                    : collect();
            } else {
                $existingSales = collect();
            }

            // Deteksi kolom PER BARIS berdasarkan pola isinya, bukan posisi kolom header.
            // Laporan JAYA MANDIRI/Ramayana memakai merged-cell yang membuat posisi kolom
            // data bergeser dari posisi kolom header. Jadi tiap baris dipindai ulang: kolom
            // "kode" = sel berisi angka murni (>=4 digit), kolom "qty" = sel pertama berpola
            // "angka + satuan" setelah kolom kode, kolom "nama" = sel teks pertama di antaranya.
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

                // 1. Baris kosong — nama wajib ada (kode boleh '-')
                if ($namaBarang === '') continue;

                // 2. Baris footer / subtotal / total
                $lowerNama = strtolower($namaBarang);
                $lowerKode = strtolower($kodeBarang);
                if (
                    stripos($namaBarang, 'ACCOS') !== false ||
                    in_array(trim($lowerNama), ['total', 'grand total', 'subtotal', 'jumlah', 'total :', 'total:']) ||
                    in_array(trim($lowerKode), ['total', 'grand total', 'subtotal', 'jumlah'])
                ) {
                    $skippedCount++;
                    continue;
                }

                // 3. Nama barang terlalu pendek
                if (mb_strlen($namaBarang) < 3) {
                    $skippedCount++;
                    continue;
                }

                // Normalisasi kode barang
                // Format Ramayana POS: kode '-' = tidak ada kode, gunakan nama sebagai identifier
                $isDashKode = ($kodeBarang === '-' || $kodeBarang === '' || $kodeBarang === '0');
                if ($isDashKode) {
                    $kodeBarang = '';
                } else {
                    $kodeClean = preg_replace('/[\s\-_\.]+/', '', $kodeBarang);
                    if (strlen($kodeClean) < 3) {
                        $skippedCount++;
                        continue;
                    }
                }

                // Ekstrak qty — Ramayana POS bisa negatif (deficit) → PERTAHANKAN tanda
                // minusnya persis seperti di Excel (jangan di-abs()).
                $qty = 0;
                if (is_numeric($qtyCell) && $qtyCell !== null && $qtyCell !== '') {
                    $qty = (int)round((float)$qtyCell);
                } elseif (preg_match('/(-?\d+(\.\d+)?)/', $qtyRaw, $matches)) {
                    $qty = (int)round((float)$matches[1]);
                }
                
                $satuan = 'PSG';
                if (preg_match('/[-\d]+\.?\d*\s+([A-Za-z]+)/', $qtyRaw, $unitMatches)) {
                    $unitUp = strtoupper($unitMatches[1]);
                    if (in_array($unitUp, ['PSG', 'PCS', 'BJ', 'LSN', 'LUSIN', 'KODI', 'SET', 'BOX', 'DOS'])) {
                        $satuan = $unitUp;
                    }
                }

                $size = '';
                $sku = $namaBarang;
                
                if (!empty($sizeExcel)) {
                    $size = $sizeExcel;
                } else {
                    if (preg_match('/\s(\d{2,3})$/', $namaBarang, $matches)) {
                        $size = $matches[1];
                        $sku = trim(substr($namaBarang, 0, -strlen($matches[0])));
                    }
                }

                $warna = $warnaExcel;

                if ($importMode === 'replace') {
                    // Kompensasi per kode_barang + size agar net stock = angka Excel
                    $lookupKey = ($kodeBarang !== '') ? $kodeBarang : $sku;
                    $saleKey = $lookupKey . '|' . $size;
                    $totalOut = isset($existingSales[$saleKey]) ? (int)$existingSales[$saleKey]->total_out : 0;
                    $finalQty = $qty + $totalOut;
                    $insertType = 'stock_in';
                } else {
                    $finalQty = $qty;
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
            }
            }

            $actualInserted = 0;
            if (!empty($insertData)) {
                $chunks = array_chunk($insertData, 500);
                foreach ($chunks as $chunk) {
                    SalesInput::insert($chunk);
                    $actualInserted += count($chunk);
                }
            }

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
            return redirect()->route('pic_ramayana.ramayana-stocks.index')->with('success', $message);
        }
    }
}
