<?php
session_start();
require_once "config/database.php";

function halamanGagal($pesan) {
    http_response_code(400);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Pesanan Gagal - GeoOrder</title><link rel="stylesheet" href="assets/css/style.css"></head><body><main class="container" style="max-width:650px;margin:60px auto;background:#fff;padding:28px;border-radius:12px"><h2>Pesanan belum dapat diproses</h2><p>' . htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') . '</p><a href="checkout.php">Kembali ke Checkout</a></main></body></html>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

if (empty($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    halamanGagal("Keranjang kamu kosong. Silakan pilih menu terlebih dahulu.");
}

$nama = trim($_POST['nama_pelanggan'] ?? '');
$telepon = trim($_POST['no_telepon'] ?? '');
$alamat = trim($_POST['alamat_pengantaran'] ?? '');
$latitude = filter_var($_POST['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
$longitude = filter_var($_POST['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
$metodeInput = $_POST['metode_pembayaran'] ?? '';

if ($nama === '' || mb_strlen($nama) > 100) halamanGagal("Nama pelanggan wajib diisi dan maksimal 100 karakter.");
if ($telepon === '' || mb_strlen($telepon) > 20) halamanGagal("Nomor telepon wajib diisi dan maksimal 20 karakter.");
if ($alamat === '') halamanGagal("Alamat pengantaran wajib diisi.");
if ($latitude === false || $longitude === false || $latitude === null || $longitude === null ||
    $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
    halamanGagal("Koordinat lokasi tidak valid. Silakan ambil GPS atau pilih titik pada peta.");
}
if (!in_array($metodeInput, ['COD', 'QRIS'], true)) halamanGagal("Metode pembayaran tidak valid.");

$metodeDb = ($metodeInput === 'QRIS') ? 'Transfer' : 'COD';
$statusPembayaran = 'belum_bayar';
$statusPesanan = 'menunggu';

$daftarMenu = [];
$total = 0;
foreach ($_SESSION['keranjang'] as $idMenu => $jumlah) {
    $idMenu = (int)$idMenu;
    $jumlah = (int)$jumlah;
    if ($idMenu <= 0 || $jumlah <= 0) continue;

    $stmt = $pdo->prepare("SELECT id_menu, nama_menu, harga FROM menu WHERE id_menu = ?");
    $stmt->execute([$idMenu]);
    $menu = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$menu) halamanGagal("Ada menu dalam keranjang yang sudah tidak tersedia. Silakan periksa kembali keranjang.");

    $menu['jumlah'] = $jumlah;
    $menu['subtotal'] = (float)$menu['harga'] * $jumlah;
    $total += $menu['subtotal'];
    $daftarMenu[] = $menu;
}
if (!$daftarMenu) halamanGagal("Tidak ada menu valid di dalam keranjang.");

$buktiPath = null;
$fileYangDipindah = null;

if ($metodeInput === 'QRIS' && isset($_FILES['bukti_pembayaran']) &&
    $_FILES['bukti_pembayaran']['error'] !== UPLOAD_ERR_NO_FILE) {

    $file = $_FILES['bukti_pembayaran'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        halamanGagal("Bukti pembayaran gagal dibaca. Silakan coba lagi atau lanjutkan tanpa bukti.");
    }
    if ($file['size'] > 3 * 1024 * 1024) halamanGagal("Ukuran bukti pembayaran maksimal 3 MB.");

    $infoGambar = @getimagesize($file['tmp_name']);
    $mime = $infoGambar['mime'] ?? '';
    $ekstensiMap = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];
    if (!isset($ekstensiMap[$mime])) halamanGagal("Bukti pembayaran harus berupa gambar JPG, PNG, atau WEBP.");

    $folderUpload = __DIR__ . '/assets/uploads/bukti_pembayaran';
    if (!is_dir($folderUpload) && !mkdir($folderUpload, 0775, true)) {
        halamanGagal("Folder penyimpanan bukti pembayaran tidak dapat dibuat.");
    }

    $namaFile = 'bukti_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ekstensiMap[$mime];
    $tujuanFile = $folderUpload . '/' . $namaFile;
    if (!move_uploaded_file($file['tmp_name'], $tujuanFile)) {
        halamanGagal("Bukti pembayaran gagal diunggah. Coba kembali atau lanjutkan tanpa bukti.");
    }
    $fileYangDipindah = $tujuanFile;
    $buktiPath = 'assets/uploads/bukti_pembayaran/' . $namaFile;
    $statusPembayaran = 'menunggu_konfirmasi';
}

try {
    // Ambil titik pusat dan batas pengantaran dari database, bukan dari browser.
    $stmtWarkop = $pdo->query("
        SELECT id_warkop, batas_pengantaran,
               ST_Y(lokasi) AS latitude_warkop,
               ST_X(lokasi) AS longitude_warkop
        FROM warkop
        WHERE id_warkop = 1
        LIMIT 1
    ");
    $warkop = $stmtWarkop->fetch(PDO::FETCH_ASSOC);
    if (!$warkop || $warkop['latitude_warkop'] === null || $warkop['longitude_warkop'] === null) {
        throw new Exception("Data lokasi Warkop Ketua belum tersedia di database.");
    }

    // Validasi ulang radius di server agar tidak hanya mengandalkan pemeriksaan JavaScript.
    $lat1 = deg2rad((float)$warkop['latitude_warkop']);
    $lat2 = deg2rad((float)$latitude);
    $deltaLat = deg2rad((float)$latitude - (float)$warkop['latitude_warkop']);
    $deltaLon = deg2rad((float)$longitude - (float)$warkop['longitude_warkop']);
    $a = sin($deltaLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($deltaLon / 2) ** 2;
    $jarakKm = 6371000 * (2 * atan2(sqrt($a), sqrt(1 - $a))) / 1000;
    $batasKm = (float)$warkop['batas_pengantaran'];

    if ($jarakKm > $batasKm) {
        throw new Exception("Lokasi berada di luar jangkauan pengantaran " . $batasKm . " km.");
    }

    $pdo->beginTransaction();

    $stmtPelanggan = $pdo->prepare("
        INSERT INTO pelanggan (nama_pelanggan, no_telepon)
        VALUES (?, ?)
    ");
    $stmtPelanggan->execute([$nama, $telepon]);
    $idPelanggan = (int)$pdo->lastInsertId();

    $stmtPesanan = $pdo->prepare("
        INSERT INTO pesanan
            (id_warkop, id_pelanggan, id_admin, total_harga,
             metode_pembayaran, status_pembayaran, bukti_transfer, status_pesanan)
        VALUES (?, ?, NULL, ?, ?, ?, ?, ?)
    ");
    $stmtPesanan->execute([
        (int)$warkop['id_warkop'],
        $idPelanggan,
        $total,
        $metodeDb,
        $statusPembayaran,
        $buktiPath,
        $statusPesanan
    ]);
    $idPesanan = (int)$pdo->lastInsertId();

    $stmtDetail = $pdo->prepare("
        INSERT INTO detail_pesanan
            (id_pesanan, id_menu, jumlah, harga, subtotal)
        VALUES (?, ?, ?, ?, ?)
    ");
    foreach ($daftarMenu as $item) {
        $stmtDetail->execute([
            $idPesanan,
            (int)$item['id_menu'],
            (int)$item['jumlah'],
            (float)$item['harga'],
            (float)$item['subtotal']
        ]);
    }

    $stmtLokasi = $pdo->prepare("
        INSERT INTO lokasi_pesanan
            (id_pesanan, alamat_pengantaran, latitude, longitude, lokasi)
        VALUES (?, ?, ?, ?, ST_GeomFromText(?))
    ");
    $wkt = 'POINT(' . (float)$longitude . ' ' . (float)$latitude . ')';
    $stmtLokasi->execute([
        $idPesanan,
        $alamat,
        $latitude,
        $longitude,
        $wkt
    ]);

    $pdo->commit();

    // Pesanan berhasil disimpan; keranjang dikosongkan agar tidak terpesan ulang.
    $_SESSION['keranjang'] = [];

    $nomorAdmin = '6283189181260';
    $rincian = '';
    foreach ($daftarMenu as $i => $item) {
        $rincian .= ($i + 1) . '. ' . $item['nama_menu'] .
            ' x ' . $item['jumlah'] .
            ' = Rp ' . number_format($item['subtotal'], 0, ',', '.') . "\n";
    }

    $pesanWA = "PESANAN BARU - GEOORDER\n\n" .
        "Nomor Pesanan: #" . $idPesanan . "\n" .
        "Nama: " . $nama . "\n" .
        "Telepon: " . $telepon . "\n\n" .
        "RINCIAN PESANAN\n" . $rincian . "\n" .
        "Total: Rp " . number_format($total, 0, ',', '.') . "\n" .
        "Pembayaran: " . $metodeInput . "\n" .
        "Status pembayaran: " . $statusPembayaran . "\n" .
        "Bukti pembayaran: " . ($buktiPath ? "Sudah diunggah" : "Belum diunggah") . "\n\n" .
        "Alamat: " . $alamat . "\n" .
        "Jarak lurus dari Warkop: " . number_format($jarakKm, 2, ',', '.') . " km\n" .
        "Lokasi: https://www.google.com/maps?q=" . $latitude . "," . $longitude . "\n\n" .
        "Mohon konfirmasi pesanan ini.";
    $urlWA = 'https://wa.me/' . $nomorAdmin . '?text=' . rawurlencode($pesanWA);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($fileYangDipindah && is_file($fileYangDipindah)) @unlink($fileYangDipindah);
    halamanGagal("Penyimpanan gagal: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pesanan Berhasil - GeoOrder</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
.success-card{max-width:680px;margin:55px auto;background:#fff;padding:30px;border-radius:14px;box-shadow:0 4px 18px rgba(0,0,0,.07);text-align:center}
.success-icon{font-size:48px;color:#24834a}
.success-card p{line-height:1.7}
.success-actions{display:flex;flex-wrap:wrap;gap:12px;justify-content:center;margin-top:24px}
.success-actions a{display:inline-block;padding:13px 18px;border-radius:8px;text-decoration:none;color:#fff;background:#5a3925}
.success-actions a.whatsapp{background:#25D366}
</style>
</head>
<body>
<nav class="navbar"><div class="logo">Geo<span>Order</span></div><div>Pesanan Berhasil</div></nav>
<main class="container">
    <section class="success-card">
        <div class="success-icon">✓</div>
        <h2>Pesanan Berhasil Disimpan!</h2>
        <p>Terima kasih, <?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>. Pesanan kamu sudah tercatat di sistem GeoOrder.</p>
        <p><strong>Nomor Pesanan: #<?= $idPesanan ?></strong></p>
        <p>Total pembayaran: <strong>Rp <?= number_format($total, 0, ',', '.') ?></strong></p>
        <p>Status pesanan: <strong>Menunggu konfirmasi</strong></p>
        <?php if ($metodeInput === 'COD'): ?>
            <p>Pembayaran dilakukan saat pesanan diterima (COD).</p>
        <?php elseif ($buktiPath !== null): ?>
            <p>Bukti pembayaran berhasil disimpan dan sedang menunggu verifikasi admin.</p>
        <?php else: ?>
            <p>Pesanan QRIS berhasil dibuat. Bukti pembayaran belum diunggah, sehingga pembayaran masih berstatus belum dibayar. Kamu dapat menghubungi admin untuk konfirmasi selanjutnya.</p>
        <?php endif; ?>
        <div class="success-actions">
            <a class="whatsapp" href="<?= htmlspecialchars($urlWA, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Kirim Rincian ke Admin WhatsApp</a>
            <a href="index.php">Kembali ke Beranda</a>
        </div>
    </section>
</main>
<footer><p>GeoOrder &copy; 2026 - Warkop Ketua Balunijuk</p></footer>
</body>
</html>
