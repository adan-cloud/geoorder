
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

$cari = trim($_GET["cari"] ?? "");

$sql = "
    SELECT
        p.id_pesanan,
        p.tanggal_pesanan,
        p.total_harga,
        p.metode_pembayaran,
        p.status_pembayaran,
        p.status_pesanan,
        pl.nama_pelanggan,
        pl.no_telepon
    FROM pesanan p
    LEFT JOIN pelanggan pl
        ON p.id_pelanggan = pl.id_pelanggan
";

if ($cari !== "") {
    $sql .= "
        WHERE CAST(p.id_pesanan AS CHAR) LIKE :cari
        OR pl.nama_pelanggan LIKE :cari
        OR p.status_pesanan LIKE :cari
    ";
}

$sql .= " ORDER BY p.id_pesanan DESC";

$stmt = $pdo->prepare($sql);

if ($cari !== "") {
    $stmt->execute(["cari" => "%$cari%"]);
} else {
    $stmt->execute();
}

$pesanan = $stmt->fetchAll(PDO::FETCH_ASSOC);

function rupiah($angka) {
    return "Rp" . number_format((float)$angka, 0, ",", ".");
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pesanan - GeoOrder</title>

<style>
* { box-sizing: border-box; }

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
    border-radius: 7px;
    color: white;
    text-decoration: none;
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

.panel {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 2px 10px #00000008;
}

.search {
    display: flex;
    gap: 10px;
    margin: 20px 0;
}

.search input {
    flex: 1;
    min-width: 0;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 7px;
}

button {
    padding: 12px 20px;
    background: #347a48;
    color: white;
    border: none;
    border-radius: 7px;
    cursor: pointer;
}

.reset {
    background: #777;
    text-decoration: none;
    color: white;
    padding: 12px;
    border-radius: 7px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 850px;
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
    padding: 6px 10px;
    border-radius: 20px;
    background: #fff0d0;
    color: #8b6100;
    font-size: 12px;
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
    <a href="pesanan.php" class="active">📦 Pesanan</a>
    <a href="pembayaran.php">💳 Pembayaran</a>
    <a href="menu.php">🍽️ Kelola Menu</a>
    <a href="laporan.php">📊 Laporan</a>

    <a href="logout.php" class="logout">🚪 Logout</a>
</aside>

<main class="main">

    <div class="header">
        <h1>Manajemen Pesanan</h1>
        <p>Kelola dan pantau semua pesanan Warkop Ketua.</p>
    </div>

    <div class="panel">

        <h2>Daftar Pesanan</h2>

        <form method="GET" class="search">
            <input
                type="text"
                name="cari"
                placeholder="Cari nomor pesanan, nama pelanggan, atau status..."
                value="<?= e($cari) ?>"
            >

            <button type="submit">Cari</button>

            <a href="pesanan.php" class="reset">Reset</a>
        </form>

        <div class="table-wrap">
        <table>

            <thead>
                <tr>
                    <th>No. Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Telepon</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status Bayar</th>
                    <th>Status Pesanan</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($pesanan) === 0): ?>

                <tr>
                    <td colspan="8" style="text-align:center">
                        Pesanan tidak ditemukan.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($pesanan as $p): ?>

                <tr>
                    <td>#<?= (int)$p["id_pesanan"] ?></td>

                    <td><?= e($p["nama_pelanggan"] ?? "-") ?></td>

                    <td><?= e($p["no_telepon"] ?? "-") ?></td>

                    <td><?= e($p["tanggal_pesanan"]) ?></td>

                    <td><?= rupiah($p["total_harga"]) ?></td>

                    <td><?= e($p["metode_pembayaran"]) ?></td>

                    <td>
                        <span class="badge">
                            <?= e($p["status_pembayaran"]) ?>
                        </span>
                    </td>

                    <td>
                        <span class="badge">
                            <?= e($p["status_pesanan"]) ?>
                        </span>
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
