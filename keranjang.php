<?php
require 'function.php';
require_once 'graph.php';
wajibRole(['pelanggan']);

[$items, $total] = ambilKeranjang($koneksi);

// Rekomendasi "sering dibeli bersama" (graph). Pesanan yang dibatalkan tidak dihitung.
$saran = [];
if ($items) {
    $pesanan = [];
    $q = mysqli_query($koneksi,
        "SELECT d.idpesanan, d.idproduk FROM detailpesanan d
         JOIN pesanan p ON p.idpesanan = d.idpesanan
         WHERE p.stok_dikembalikan = 0");
    while ($r = mysqli_fetch_assoc($q)) {
        $pesanan[$r['idpesanan']][] = (int)$r['idproduk'];
    }
    $diKeranjang = array_map('intval', array_column($items, 'idproduk'));
    $kandidat = rekomendasi(bangunGraph($pesanan), $diKeranjang, PHP_INT_MAX);

    $stmt = mysqli_prepare($koneksi, "SELECT idproduk, namaproduk, harga FROM produk WHERE idproduk = ? AND stok > 0");
    foreach ($kandidat as $idproduk => $bobot) {
        mysqli_stmt_bind_param($stmt, 'i', $idproduk);
        mysqli_stmt_execute($stmt);
        if ($p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $saran[] = $p + ['bobot' => $bobot];
        }
        if (count($saran) === 3) break;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang - Frid Mart</title>
    <link rel="stylesheet" href="assets/css/frid.css">
</head>
<body>
<?php include 'nav-pelanggan.php'; ?>

<main class="container">
    <h1>Keranjang Belanja</h1>
    <p class="page-sub">Periksa kembali produk pilihan Anda sebelum checkout.</p>

<?php if (empty($items)) { ?>

    <div class="cart-empty">
        <h3>Keranjang masih kosong</h3>
        <p>Silakan pilih produk terlebih dahulu.</p>
        <a href="katalog.php" class="btn-detail">Belanja Sekarang</a>
    </div>

<?php } else { ?>

    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>No.</th><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php $i = 1; foreach ($items as $item) { ?>
            <tr>
                <td><?= $i++; ?></td>
                <td><b><?= htmlspecialchars($item['namaproduk']); ?></b></td>
                <td>Rp<?= number_format($item['harga'], 0, ',', '.'); ?></td>
                <td>
                    <form method="post">
                        <input type="hidden" name="idproduk" value="<?= $item['idproduk']; ?>">
                        <input type="number" name="jumlah" value="<?= $item['jumlah']; ?>"
                               min="1" max="<?= $item['stok']; ?>">
                        <button type="submit" name="ubahkeranjang">Ubah</button>
                    </form>
                </td>
                <td>Rp<?= number_format($item['subtotal'], 0, ',', '.'); ?></td>
                <td>
                    <form method="post">
                        <input type="hidden" name="idproduk" value="<?= $item['idproduk']; ?>">
                        <button type="submit" name="hapuskeranjang">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    </div>

    <div class="cart-total">
        <h2>Total: <span>Rp<?= number_format($total, 0, ',', '.'); ?></span></h2>
        <div class="cart-actions">
            <a href="katalog.php">&laquo; Tambah produk lain</a>
            <a href="checkout.php" class="btn">Lanjut ke Checkout &raquo;</a>
        </div>
    </div>

    <?php if ($saran) { ?>
    <h3>Sering dibeli bersama</h3>
    <div class="product-list">
    <?php foreach ($saran as $p) { ?>
        <div class="product-card">
            <div class="product-info">
                <h3><?= htmlspecialchars($p['namaproduk']); ?></h3>
                <p class="product-price">Rp<?= number_format($p['harga'], 0, ',', '.'); ?></p>
                <form method="post">
                    <input type="hidden" name="idproduk" value="<?= $p['idproduk']; ?>">
                    <input type="hidden" name="jumlah" value="1">
                    <button type="submit" name="tambahkeranjang">Tambah</button>
                </form>
            </div>
        </div>
    <?php } ?>
    </div>
    <?php } ?>

<?php } ?>
</main>
</body>
</html>
