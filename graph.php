<?php
// Graph "sering dibeli bersama": node = produk, bobot edge = jumlah pesanan yang memuat keduanya.

// $pesanan: [idpesanan => [produk, produk, ...]]. Hasil: adjacency list.
function bangunGraph(array $pesanan): array
{
    $graph = [];
    foreach ($pesanan as $barang) {
        $barang = array_values(array_unique($barang));
        for ($i = 0; $i < count($barang); $i++) {
            for ($j = $i + 1; $j < count($barang); $j++) {
                [$a, $b] = [$barang[$i], $barang[$j]];
                $graph[$a][$b] = ($graph[$a][$b] ?? 0) + 1;
                $graph[$b][$a] = ($graph[$b][$a] ?? 0) + 1;   // tidak berarah
            }
        }
    }
    return $graph;
}

// Tetangga semua produk di keranjang, dijumlahkan bobotnya, ambil yang terbesar.
function rekomendasi(array $graph, array $keranjang, int $maks = 3): array
{
    $skor = [];
    foreach ($keranjang as $produk) {
        foreach ($graph[$produk] ?? [] as $tetangga => $bobot) {
            if (in_array($tetangga, $keranjang)) continue;
            $skor[$tetangga] = ($skor[$tetangga] ?? 0) + $bobot;
        }
    }
    arsort($skor);
    return array_slice($skor, 0, $maks, true);
}

// Contoh: php graph.php
if (PHP_SAPI === 'cli' && realpath($argv[0]) === __FILE__) {
    $graph = bangunGraph([
        1 => ['Beras', 'Minyak', 'Telur'],
        2 => ['Beras', 'Minyak'],
        3 => ['Beras', 'Telur', 'Gula'],
        4 => ['Minyak', 'Telur'],
        5 => ['Beras', 'Minyak', 'Gula'],
    ]);
    print_r($graph['Beras']);
    print_r(rekomendasi($graph, ['Beras']));
    print_r(rekomendasi($graph, ['Beras', 'Minyak']));
}
