
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

if (empty($_SESSION["csrf_pembayaran"])) {
    $_SESSION["csrf_pembayaran"] = bin2hex(random_bytes(32));
}

$pesan = "";
$jenisPesan = "";

// Proses konfirmasi pembayaran
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";
    $idPesanan = (int)($_POST["id_pesanan"] ?? 0);

    if (!hash_equals($_SESSION["csrf_pembayaran"], $token)) {
        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
        $jenisPesan = "error";

    } elseif ($idPesanan <= 0) {
        $pesan = "Nomor pesanan tidak valid.";
        $jenisPesan = "error";

    } else {
        $cek = $pdo->prepare("
            SELECT id_pesanan, metode_pembayaran,
                   status_pembayaran, bukti_transfer
            FROM pesanan
            WHERE id_pesanan = ?
            LIMIT 1
        ");

        $cek->execute([$idPesanan]);
        $data = $cek->fetch(PDO::FETCH_ASSOC);

        if (!$data) {
            $pesan = "Pesanan tidak ditemukan.";
            $jenisPesan = "error";

        } elseif (
            $data["metode_pembayaran"] === "COD" &&
            $data["status_pembayaran"] === "belum_bayar"
        ) {
            // COD dikonfirmasi setelah pelayan menerima uang tunai.
            $update = $pdo->prepare("
                UPDATE pesanan
                SET status_pembayaran = 'lunas',
                    id_admin = ?
                WHERE id_pesanan = ?
                  AND metode_pembayaran = 'COD'
                  AND status_pembayaran = 'belum_bayar'
            ");

            $update->execute([
                $_SESSION["admin_id"],
                $idPesanan
            ]);

            if ($update->rowCount() > 0) {
                $pesan = "Pembayaran COD pesanan #" . $idPesanan . " berhasil dikonfirmasi!";
                $jenisPesan = "success";
            } else {
                $pesan = "Status pembayaran tidak berubah. Silakan periksa kembali.";
                $jenisPesan = "error";
            }

        } elseif (
            $data["metode_pembayaran"] === "Transfer" &&
            $data["status_pembayaran"] === "menunggu_konfirmasi"
        ) {
            // Transfer hanya dapat diverifikasi jika bukti pembayaran tersedia.
            $path = $data["bukti_transfer"] ?? "";

            $validPath = preg_match(
                '#^assets/uploads/bukti_pembayaran/[a-zA-Z0-9._/-]+$#',
                $path
            );

            $lokasiFile = dirname(__DIR__) . "/" . $path;

            if (!$validPath || !is_file($lokasiFile)) {
                $pesan = "Bukti transfer tidak ditemukan. Periksa file upload terlebih dahulu.";
                $jenisPesan = "error";

            } else {
                $update = $pdo->prepare("
                    UPDATE pesanan
                    SET status_pembayaran = 'lunas',
                        id_admin = ?
                    WHERE id_pesanan = ?
                      AND metode_pembayaran = 'Transfer'
                      AND status_pembayaran = 'menunggu_konfirmasi'
                ");

                $update->execute([
                    $_SESSION["admin_id"],
                    $idPesanan
                ]);

                if ($update->rowCount() > 0) {
                    $pesan = "Pembayaran transfer pesanan #" . $idPesanan . " berhasil diverifikasi!";
                    $jenisPesan = "success";
                } else {
                    $pesan = "Pembayaran tidak berubah. Silakan periksa kembali.";
                    $jenisPesan = "error";
                }
            }

        } else {
            $pesan = "Pesanan ini tidak dapat dikonfirmasi. Periksa metode dan status pembayarannya.";
            $jenisPesan = "error";
        }
    }
}

// Filter pencarian
$cari = trim($_GET["cari"] ?? "");
$statusFilter = $_GET["status"] ?? "";

$sql = "
    SELECT
        p.id_pesanan,
        p.tanggal_pesanan,
        p.total_harga,
        p.metode_pembayaran,
        p.status_pembayaran,
        p.bukti_transfer,
        pl.nama_pelanggan
    FROM pesanan p
    LEFT JOIN pelanggan pl
        ON p.id_pelanggan = pl.id_pelanggan
    WHERE 1=1
";

$params = [];

if ($cari !== "") {
    $sql .= "
        AND (
            CAST(p.id_pesanan AS CHAR) LIKE :cari
            OR pl.nama_pelanggan LIKE :cari
        )
    ";
    $params["cari"] = "%$cari%";
}

if (in_array($statusFilter, [
    "belum_bayar",
    "menunggu_konfirmasi",
    "lunas"
], true)) {
    $sql .= " AND p.status_pembayaran = :status";
    $params["status"] = $statusFilter;
}

$sql .= " ORDER BY p.id_pesanan DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pembayaran = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistik pembayaran
$statistik = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(status_pembayaran = 'menunggu_konfirmasi') AS menunggu,
        SUM(status_pembayaran = 'lunas') AS lunas,
        SUM(status_pembayaran = 'belum_bayar') AS belum
    FROM pesanan
")->fetch(PDO::FETCH_ASSOC);

function rupiah($angka) {
    return "Rp" . number_format((float)$angka, 0, ",", ".");
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function buktiUrl($path) {
    if (
        !$path ||
        !preg_match(
            '#^assets/uploads/bukti_pembayaran/[a-zA-Z0-9._/-]+$#',
            $path
        )
    ) {
        return null;
    }

    $bagian = explode("/", $path);
    $bagian = array_map("rawurlencode", $bagian);

    return "../" . implode("/", $bagian);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Pembayaran - GeoOrder</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6f4;
    color: #26352a;
}

.sidebar {
    width: 240px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    background: #244d32;
    padding: 25px 18px;
    color: white;
}

.logo {
    font-size: 23px;
    font-weight: bold;
    margin-bottom: 40px;
}

.sidebar a {
    display: block;
    padding: 14px;
    margin-bottom: 8px;
    color: white;
    text-decoration: none;
    border-radius: 7px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #39734b;
}

.logout {
    background: #a83e3e;
    margin-top: 30px;
}

.main {
    margin-left: 240px;
    padding: 30px;
}

.header {
    margin-bottom: 25px;
}

.header h1 {
    margin-bottom: 8px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 25px;
}

.card {
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 10px #00000008;
}

.card p {
    color: #777;
    margin-top: 0;
}

.card h2 {
    color: #28633b;
    margin-bottom: 0;
}

.panel {
    background: white;
    padding: 22px;
    border-radius: 12px;
}

.alert {
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.success {
    background: #e3f5e7;
    color: #216b36;
}

.error {
    background: #ffe6e6;
    color: #a52b2b;
}

.search {
    display: flex;
    gap: 10px;
    margin: 20px 0;
}

.search input,
.search select {
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 7px;
}

.search input {
    flex: 1;
    min-width: 120px;
}

button {
    padding: 10px 15px;
    background: #347a48;
    color: white;
    border: none;
    border-radius: 7px;
    cursor: pointer;
}

.reset {
    background: #777;
    color: white;
    text-decoration: none;
    padding: 12px;
    border-radius: 7px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 900px;
    border-collapse: collapse;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #eee;
    font-size: 14px;
}

th {
    background: #f4f8f4;
}

.badge {
    display: inline-block;
    padding: 7px 10px;
    border-radius: 20px;
    font-size: 12px;
}

.menunggu {
    background: #fff0d0;
    color: #946200;
}

.lunas {
    background: #e0f5e5;
    color: #26733b;
}

.belum {
    background: #eee;
    color: #555;
}

.bukti {
    color: #28633b;
    font-weight: bold;
    text-decoration: none;
}

.bukti:hover {
    text-decoration: underline;
}

.btn-verifikasi {
    background: #347a48;
    font-weight: bold;
}

.btn-verifikasi:hover {
    background: #245c35;
}

.disabled {
    color: #999;
}

@media(max-width: 1100px) {
    .cards {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 650px) {
    .sidebar {
        position: static;
        width: 100%;
        height: auto;
    }

    .main {
        margin: 0;
        padding: 16px;
    }

    .cards {
        grid-template-columns: 1fr;
    }

    .search {
        flex-wrap: wrap;
    }
}
</style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">☕ GeoOrder</div>

    <a href="index.php">🏠 Dashboard</a>
    <a href="pesanan.php">📦 Pesanan</a>
    <a href="pembayaran.php" class="active">💳 Pembayaran</a>
    <a href="menu.php">🍽️ Kelola Menu</a>
    <a href="laporan.php">📊 Laporan</a>

    <a href="logout.php" class="logout">🚪 Logout</a>

</aside>

<main class="main">

    <div class="header">
        <h1>Manajemen Pembayaran</h1>
        <p>Periksa dan verifikasi pembayaran pelanggan Warkop Ketua.</p>
    </div>

    <?php if ($pesan): ?>
        <div class="alert <?= e($jenisPesan) ?>">
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <div class="cards">

        <div class="card">
            <p>Total Transaksi</p>
            <h2><?= (int)$statistik["total"] ?></h2>
        </div>

        <div class="card">
            <p>Menunggu Konfirmasi</p>
            <h2><?= (int)$statistik["menunggu"] ?></h2>
        </div>

        <div class="card">
            <p>Pembayaran Lunas</p>
            <h2><?= (int)$statistik["lunas"] ?></h2>
        </div>

        <div class="card">
            <p>Belum Dibayar</p>
            <h2><?= (int)$statistik["belum"] ?></h2>
        </div>

    </div>

    <div class="panel">

        <h2>Daftar Pembayaran</h2>

        <form method="GET" class="search">

            <input
                type="text"
                name="cari"
                placeholder="Cari nomor pesanan atau nama pelanggan..."
                value="<?= e($cari) ?>"
            >

            <select name="status">
                <option value="">Semua Status</option>
                <option value="belum_bayar"
                    <?= $statusFilter === "belum_bayar" ? "selected" : "" ?>>
                    Belum Dibayar
                </option>
                <option value="menunggu_konfirmasi"
                    <?= $statusFilter === "menunggu_konfirmasi" ? "selected" : "" ?>>
                    Menunggu Konfirmasi
                </option>
                <option value="lunas"
                    <?= $statusFilter === "lunas" ? "selected" : "" ?>>
                    Lunas
                </option>
            </select>

            <button type="submit">Cari</button>

            <a href="pembayaran.php" class="reset">Reset</a>

        </form>

        <div class="table-wrap">

        <table>

            <thead>
                <tr>
                    <th>No. Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Metode</th>
                    <th>Bukti Transfer</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

            <?php if (empty($pembayaran)): ?>

                <tr>
                    <td colspan="8" style="text-align:center">
                        Tidak ada data pembayaran.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($pembayaran as $p): ?>

                    <?php
                    $status = $p["status_pembayaran"];

                    $kelas = "belum";

                    if ($status === "lunas") {
                        $kelas = "lunas";
                    } elseif ($status === "menunggu_konfirmasi") {
                        $kelas = "menunggu";
                    }

                    $urlBukti = buktiUrl($p["bukti_transfer"]);
                    ?>

                    <tr>

                        <td>#<?= (int)$p["id_pesanan"] ?></td>

                        <td><?= e($p["nama_pelanggan"] ?? "-") ?></td>

                        <td><?= e($p["tanggal_pesanan"]) ?></td>

                        <td><?= rupiah($p["total_harga"]) ?></td>

                        <td><?= e($p["metode_pembayaran"]) ?></td>

                        <td>
                            <?php if ($urlBukti): ?>
                                <a
                                    class="bukti"
                                    href="<?= e($urlBukti) ?>"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    Lihat Bukti
                                </a>
                            <?php else: ?>
                                <span class="disabled">Belum ada</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <span class="badge <?= $kelas ?>">
                                <?= e($status) ?>
                            </span>
                        </td>

                        <td>

                            <?php if ($status === "lunas"): ?>

                                <span style="color:#26733b">
                                    ✓ Terverifikasi
                                </span>

                            <?php elseif (
                                $p["metode_pembayaran"] === "COD" &&
                                $status === "belum_bayar"
                            ): ?>

                                <form method="POST"
                                    onsubmit="return confirm('Pastikan uang COD pesanan #<?= (int)$p["id_pesanan"] ?> sudah diterima dari pelanggan. Konfirmasi pembayaran sekarang?');">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e($_SESSION["csrf_pembayaran"]) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="id_pesanan"
                                        value="<?= (int)$p["id_pesanan"] ?>"
                                    >

                                    <button type="submit" class="btn-verifikasi">
                                        Konfirmasi Pembayaran
                                    </button>

                                </form>

                            <?php elseif (
                                $p["metode_pembayaran"] === "Transfer" &&
                                $status === "menunggu_konfirmasi" &&
                                $urlBukti
                            ): ?>

                                <form method="POST"
                                    onsubmit="return confirm('Yakin bukti transfer pesanan #<?= (int)$p["id_pesanan"] ?> sudah benar dan ingin memverifikasinya?');">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e($_SESSION["csrf_pembayaran"]) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="id_pesanan"
                                        value="<?= (int)$p["id_pesanan"] ?>"
                                    >

                                    <button type="submit" class="btn-verifikasi">
                                        Verifikasi
                                    </button>

                                </form>

                            <?php else: ?>

                                <span class="disabled">Belum tersedia</span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>

        </table>

        </div>

    </div>

</main>

</body>
</html>
