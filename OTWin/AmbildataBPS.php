<?php
// ══════════════════════════════════════════════════════════
//  AmbildataBPS.php
// ══════════════════════════════════════════════════════════

// ── mskr api yang dapet dari bps ──
define('BPS_API_KEY', '8a298f03b114b6f2d212a5f3dac5b57e');

// ── KODE VARIABEL BPS ──
define('BPS_DOMAIN', '0000');   // 0000 = nasional
define('BPS_VAR',    '1916');   // kode variabel wisatawan nusantara

// ── CACHE (agar tidak hit API setiap page load) ──
// Data disimpan di file sementara selama 1 hari
define('CACHE_FILE', __DIR__ . '/bps_cache.json');
define('CACHE_TTL',  86400); // 1 hari dalam detik

function ambilDataBPS() {
    // Cek cache dulu
    if (file_exists(CACHE_FILE) && (time() - filemtime(CACHE_FILE)) < CACHE_TTL) {
        $cached = file_get_contents(CACHE_FILE);
        $data   = json_decode($cached, true);
        if ($data) return $data;
    }

    // Bangun URL request ke BPS
    $url = "https://webapi.bps.go.id/v1/api/list"
         . "?model=data"
         . "&domain=" . BPS_DOMAIN
         . "&var="    . BPS_VAR
         . "&key="    . BPS_API_KEY;

    // Kirim request
    $context = stream_context_create([
        'http' => [
            'timeout' => 10,
            'method'  => 'GET',
        ]
    ]);

    $response = @file_get_contents($url, false, $context);

    if (!$response) {
        // Jika API gagal, kembalikan data dummy agar halaman tetap jalan
        return dataDummy();
    }

    $json = json_decode($response, true);

    if (!$json || !isset($json['datacontent'])) {
        return dataDummy();
    }

    // Ambil data dari respons BPS
    $datacontent = $json['datacontent'];

    // BPS mengembalikan data dalam format nested array
    // Kita ambil tahun dan nilai kunjungan
    $hasil = [];

    // Ambil label tahun dari 'tahun'
    $tahun_list = $json['datacontent']['tahun'] ?? [];
    // Ambil data kunjungan
    $data_raw = $json['datacontent']['datacontent'] ?? [];

    // Format ulang agar mudah dipakai
    foreach ($tahun_list as $kode => $nama_tahun) {
        $nilai = $data_raw[$kode][1] ?? 0; // kolom 1 = jumlah kunjungan
        $hasil[] = [
            'tahun'  => $nama_tahun,
            'jumlah' => (int) str_replace([',', '.', ' '], '', $nilai),
        ];
    }

    // Simpan ke cache
    file_put_contents(CACHE_FILE, json_encode($hasil));

    return $hasil;
}

// ── DATA DUMMY (tampil jika API gagal / belum ada key) ──
function dataDummy() {
    return [
        ['tahun' => '2019', 'jumlah' => 722600000],
        ['tahun' => '2020', 'jumlah' => 383000000],
        ['tahun' => '2021', 'jumlah' => 352000000],
        ['tahun' => '2022', 'jumlah' => 703600000],
        ['tahun' => '2023', 'jumlah' => 733700000],
    ];
}

// ── HELPER: Format angka ke juta/miliar ──
function formatJumlah($angka) {
    if ($angka >= 1000000000) {
        return number_format($angka / 1000000000, 1) . ' Miliar';
    } elseif ($angka >= 1000000) {
        return number_format($angka / 1000000, 1) . ' Juta';
    } elseif ($angka >= 1000) {
        return number_format($angka / 1000, 1) . ' Ribu';
    }
    return number_format($angka);
}
?>
