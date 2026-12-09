<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RamayanaPaperOcrService
{
    private string $apiKey;
    private string $apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent';

    public function __construct()
    {
        $this->apiKey = (string) env('GEMINI_API_KEY', '');
    }

    /**
     * Ekstrak baris data stok dari 1 lembar foto kertas Laporan Stok Harian Ramayana.
     * Menggunakan Gemini Vision dengan output JSON terstruktur serta cek silang matematika.
     *
     * @param array<int, string> $knownSkus
     * @return array<string, mixed>
     */
    public function extractPage(string $base64Data, string $mimeType = 'image/jpeg', array $knownSkus = [], int $pageNumber = 1): array
    {
        if ($this->apiKey === '') {
            throw new \RuntimeException('GEMINI_API_KEY belum dikonfigurasi di file .env server.');
        }

        // Bersihkan prefix data URL bila masih ada
        if (str_contains($base64Data, ',')) {
            $base64Data = explode(',', $base64Data, 2)[1];
        }

        $knownSkusHint = '';
        if (!empty($knownSkus)) {
            $sample = array_slice($knownSkus, 0, 120);
            $knownSkusHint = "\nDaftar referensi SKU/Model yang pernah ada di toko (gunakan jika tulisan model agak mirip namun tetap utamakan apa yang tertulis di kertas):\n" . implode(', ', $sample) . "\n";
        }

        $prompt = <<<PROMPT
Kamu adalah sistem OCR akuntansi retail untuk membaca foto kertas F4 "LAPORAN STOK HARIAN" counter sepatu Ramayana.
Tugasmu mengekstrak SEMUA baris produk menjadi JSON valid.

ATURAN SANGAT PENTING:
1. Header atas kertas biasanya berisi:
   - "counter": contoh "R35 CILEGON"
   - "spg_name": contoh "IPEH SUFEHAH"
   - "period": contoh "NOVEMBER 2026"
2. Di dalam tabel, setiap kelompok produk punya:
   - Sub-baris header angka ukuran sepatu di kolom SISA STOK NOMER SEPATU (misalnya: 31 | 32 | 33 atau 34 | 35 | 36 | 37 atau 38 | 39 | 40 | 41 | 42 | 43), diikuti 1 atau beberapa baris warna di bawahnya (misalnya warna "Htm/Pth", "Htm/Htm", "Pth/Khaki").
   - ATURAN HEADER UKURAN (SANGAT PENTING): Setiap baris warna WAJIB membaca nomor ukuran HANYA dari sub-baris header ukuran TERDEKAT DI ATASNYA — JANGAN PERNAH mengambil ukuran dari sub-baris header produk di bawahnya! Contoh: di atas BlackHawk (M) 0325 (Htm/Pth & Htm/Htm) tertulis header 34 | 35 | 36 | 37, maka kedua warna itu HANYA boleh memakai ukuran dari 34..37 (jangan sampai terbaca 41..44 dari Blanco di bawahnya).
   - Untuk SETIAP baris warna, kembalikan object terpisah di array "rows" berisi:
     * "model": teks kolom MODEL/TYPE (jika MODEL/TYPE kosong karena masih lanjutan warna dari baris di atasnya, warisi nama MODEL/TYPE dari baris induk di atasnya! Misal Blanco (L) 0726 punya 2 baris warna: Pth/Khaki & Htm/Pth). Catatan: kode 4 digit di belakang nama model (misal 0325, 0725, 0726, 1126, 0624) adalah format MMYY (bulan 01-12 + tahun 21-26), jadi baca teliti angkanya (contoh: 0725 bukan 0705).
     * "warna": teks kolom WARNA (misal "Htm/Pth", "Htm/Htm"). Kosongkan "" jika memang tidak ada warna.
     * "stok_awal": angka integer pada kolom STOK AWAL (atau null jika kosong / '-').
     * "tambah": angka integer pada kolom TAMBAH (atau 0 jika kosong).
     * "jual": angka integer pada kolom JUAL (atau 0 jika kosong / '-').
     * "retur": angka integer pada kolom RETUR (atau 0 jika kosong / '-').
     * "stock_akhir": angka integer pada kolom STOCK AKHIR (atau null jika tidak terbaca).
     * "harga_satuan": angka integer tanpa titik/koma dari kolom HARGA SATUAN (misal "304.900" -> 304900, warisi dari baris induk grup model bila kolom harga di baris warna ke-2 dikosongkan).
     * "sizes": object JSON mapping nomor ukuran (sebagai key string, misal "38": 2, "39": 2) ke JUMLAH SISA AKTIF SAAT INI.
       ATURAN CORETAN MERAH: Jika pada sel kolom ukuran ada angka yang DICORET GARIS MIRING MERAH (misalnya angka "1" dicoret merah "/"), angka yang dicoret merah itu berarti SUDAH TERJUAL! Contoh: CG-Confero (L) 1126 Htm/Htm punya size 38..43 masing-masing 1, jika size 38 dicoret merah "/", maka size 38 sisa 0 (jangan dimasukkan) dan size 39..43 tetap 1, sehingga total sisa = 5 (sama dengan STOCK AKHIR = 5). Selalu pastikan jumlah semua sizes == stock_akhir!
     * "confidence": "high" | "medium" | "low" (tandai "low" atau "medium" bila ada tulisan ditimpa, terpotong, atau ragu).
     * "note": catatan singkat jika ada coretan/keraguan pembacaan (string atau "").
3. Baca kotak rekap paling bawah bila ada: "footer_stock_akhir" (integer|null).
4. Kembalikan HANYA JSON murni sesuai skema berikut tanpa markdown/komentar tambahan:
{
  "counter": "...",
  "spg_name": "...",
  "period": "...",
  "footer_stock_akhir": 1535,
  "rows": [
    {
      "model": "BlackHawk (M) 0325",
      "warna": "Htm/Pth",
      "stok_awal": 3,
      "tambah": 0,
      "jual": 0,
      "retur": 0,
      "stock_akhir": 3,
      "harga_satuan": 304900,
      "sizes": {"34": 2, "35": 1},
      "confidence": "high",
      "note": ""
    }
  ]
}
{$knownSkusHint}
PROMPT;

        @set_time_limit(120);

        $modelsToTry = [
            'gemini-2.5-flash',
            'gemini-2.5-flash',
            'gemini-2.5-flash-lite',
        ];

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                        [
                            'inline_data' => [
                                'mime_type' => $mimeType,
                                'data'      => $base64Data,
                            ],
                        ],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature'      => 0.1,
                'responseMimeType' => 'application/json',
                'thinkingConfig'   => ['thinkingBudget' => 0],
            ],
        ];

        $response = null;
        $lastErrMsg = '';
        foreach ($modelsToTry as $attempt => $modelName) {
            if ($attempt > 0) {
                sleep(2);
            }

            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:generateContent?key={$this->apiKey}";
            $response = Http::connectTimeout(15)
                ->timeout(110)
                ->withoutVerifying()
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($url, $payload);

            if ($response->successful()) {
                break;
            }

            $body = $response->json();
            $lastErrMsg = $body['error']['message'] ?? ('HTTP ' . $response->status());

            if (stripos($lastErrMsg, 'leaked') !== false || stripos($lastErrMsg, 'API key') !== false) {
                throw new \RuntimeException("API Key Gemini di server ditolak/terdeteksi bocor. Silakan buat API Key baru di Google AI Studio lalu perbarui GEMINI_API_KEY di file .env server. (Detail: {$lastErrMsg})");
            }

            // Hanya retry/fallback jika temporary spike (429 / 503 / high demand / overloaded)
            if (!in_array($response->status(), [429, 500, 503], true) && stripos($lastErrMsg, 'high demand') === false) {
                break;
            }
        }

        if (!$response || !$response->successful()) {
            Log::warning('Gemini OCR F4 gagal', ['status' => $response?->status(), 'error' => $lastErrMsg]);
            throw new \RuntimeException("Gagal membaca kertas halaman {$pageNumber} via AI: {$lastErrMsg}");
        }

        $rawText = $response->json('candidates.0.content.parts.0.text');
        if (!$rawText) {
            throw new \RuntimeException("AI tidak mengembalikan data JSON untuk halaman {$pageNumber}.");
        }

        $decoded = json_decode(trim($rawText), true);
        if (!is_array($decoded)) {
            throw new \RuntimeException("Format respons AI pada halaman {$pageNumber} tidak valid.");
        }

        return $this->normalizeAndValidatePage($decoded, $pageNumber);
    }

    /**
     * Validasi rumus cek silang di setiap baris hasil OCR:
     * 1. Jumlah qty seluruh ukuran == STOCK AKHIR
     * 2. STOK AWAL + TAMBAH - JUAL - RETUR == STOCK AKHIR
     * Baris yang tidak cocok ditandai `needs_check = true` agar user fokus mengoreksi baris tersebut.
     *
     * @return array<string, mixed>
     */
    private function normalizeAndValidatePage(array $decoded, int $pageNumber): array
    {
        $rawRows        = is_array($decoded['rows'] ?? null) ? $decoded['rows'] : [];
        $normalizedRows = [];
        $lastModel      = '';
        $lastHarga      = null;

        foreach ($rawRows as $idx => $row) {
            $model = RamayanaStockService::cleanText($row['model'] ?? '');
            if ($model === '' && $lastModel !== '') {
                $model = $lastModel;
            }
            if ($model !== '') {
                $lastModel = $model;
            }

            $warna = RamayanaStockService::cleanText($row['warna'] ?? '');
            $stokAwal   = isset($row['stok_awal']) && is_numeric($row['stok_awal']) ? (int) $row['stok_awal'] : null;
            $tambah     = isset($row['tambah']) && is_numeric($row['tambah']) ? (int) $row['tambah'] : 0;
            $jual       = isset($row['jual']) && is_numeric($row['jual']) ? (int) $row['jual'] : 0;
            $retur      = isset($row['retur']) && is_numeric($row['retur']) ? (int) $row['retur'] : 0;
            $stockAkhir = isset($row['stock_akhir']) && is_numeric($row['stock_akhir']) ? (int) $row['stock_akhir'] : null;

            $harga = isset($row['harga_satuan']) && is_numeric($row['harga_satuan']) ? (int) $row['harga_satuan'] : $lastHarga;
            if ($harga !== null) {
                $lastHarga = $harga;
            }

            $cleanSizes = [];
            if (is_array($row['sizes'] ?? null)) {
                foreach ($row['sizes'] as $sizeKey => $qtyVal) {
                    $sz = RamayanaStockService::cleanText((string) $sizeKey);
                    $q  = is_numeric($qtyVal) ? (int) $qtyVal : 0;
                    if ($sz !== '' && $q > 0) {
                        $cleanSizes[$sz] = $q;
                    }
                }
            }

            $sumSizes   = array_sum($cleanSizes);
            $confidence = strtolower((string) ($row['confidence'] ?? 'medium'));
            $aiNote     = trim((string) ($row['note'] ?? ''));

            $reasons = [];
            if ($model === '') {
                $reasons[] = 'Nama model kosong';
            }
            if ($stockAkhir !== null && !empty($cleanSizes) && $sumSizes !== $stockAkhir) {
                $reasons[] = "Jumlah ukuran ({$sumSizes}) beda dgn Stock Akhir ({$stockAkhir})";
            }
            if ($stokAwal !== null && $stockAkhir !== null) {
                $expected = $stokAwal + $tambah - $jual - $retur;
                if ($expected !== $stockAkhir) {
                    $reasons[] = "Rumus baris ({$stokAwal}+{$tambah}-{$jual}-{$retur}={$expected}) beda dgn Stock Akhir ({$stockAkhir})";
                }
            }
            if ($confidence === 'low') {
                $reasons[] = $aiNote !== '' ? $aiNote : 'Tulisan buram / perlu dicek';
            }

            // Buat item datar per ukuran (atau 1 baris tanpa size jika non-size seperti Kaos/Aksesori)
            if (!empty($cleanSizes)) {
                foreach ($cleanSizes as $size => $qty) {
                    $normalizedRows[] = [
                        'page'        => $pageNumber,
                        'row_in_page' => $idx + 1,
                        'sku'         => $model,
                        'warna'       => $warna,
                        'size'        => (string) $size,
                        'satuan'      => 'PSG',
                        'qty'         => $qty,
                        'stock_akhir' => $stockAkhir,
                        'sum_sizes'   => $sumSizes,
                        'harga_satuan'=> $harga,
                        'needs_check' => !empty($reasons),
                        'check_reason'=> !empty($reasons) ? implode('; ', $reasons) : ($aiNote ?: ''),
                    ];
                }
            } elseif (($stockAkhir ?? 0) > 0) {
                $normalizedRows[] = [
                    'page'        => $pageNumber,
                    'row_in_page' => $idx + 1,
                    'sku'         => $model,
                    'warna'       => $warna,
                    'size'        => '',
                    'satuan'      => 'PSG',
                    'qty'         => $stockAkhir,
                    'stock_akhir' => $stockAkhir,
                    'sum_sizes'   => $stockAkhir,
                    'harga_satuan'=> $harga,
                    'needs_check' => !empty($reasons) || $confidence !== 'high',
                    'check_reason'=> !empty($reasons) ? implode('; ', $reasons) : 'Ukuran tidak terdeteksi, cek kembali',
                ];
            }
        }

        return [
            'page'               => $pageNumber,
            'counter'            => RamayanaStockService::cleanText($decoded['counter'] ?? ''),
            'spg_name'           => RamayanaStockService::cleanText($decoded['spg_name'] ?? ''),
            'period'             => RamayanaStockService::cleanText($decoded['period'] ?? ''),
            'footer_stock_akhir' => isset($decoded['footer_stock_akhir']) && is_numeric($decoded['footer_stock_akhir']) ? (int) $decoded['footer_stock_akhir'] : null,
            'rows'               => $normalizedRows,
        ];
    }
}
