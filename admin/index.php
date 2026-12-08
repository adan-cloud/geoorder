
<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

// Mengambil statistik pesanan
$totalPesanan = $pdo->query(
    "SELECT COUNT(*) FROM pesanan"
)->fetchColumn();

$totalMenunggu = $pdo->query(
    "SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'menunggu'"
)->fetchColumn();

$totalSelesai = $pdo->query(
    "SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'selesai'"
)->fetchColumn();

$totalPendapatan = $pdo->query(
    "SELECT COALESCE(SUM(total_harga), 0)
     FROM pesanan
     WHERE status_pembayaran = 'lunas'"
)->fetchColumn();

// Mengambil pesanan terbaru
$stmt = $pdo->query("
    SELECT p.*, pl.nama_pelanggan
    FROM pesanan p
    LEFT JOIN pelanggan pl
    ON p.id_pelanggan = pl.id_pelanggan
    ORDER BY p.id_pesanan DESC
    LIMIT 10
");

$pesanan = $stmt->fetchAll(PDO::FETCH_ASSOC);

function rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Admin - GeoOrder</title>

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
    background: #244d32;
    color: white;
    position: fixed;
    left: 0;
    top: 0;
    padding: 25px 18px;
}

.logo {
    font-size: 23px;
    font-weight: bold;
    margin-bottom: 40px;
}

.sidebar a {
    display: block;
    padding: 14px;
    color: white;
    text-decoration: none;
    border-radius: 7px;
    margin-bottom: 8px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #39734b;
}

.main {
    margin-left: 240px;
    padding: 30px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 30px;
}

.header h1 {
    margin: 0;
}

.cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 30px;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 12px;
    box-shadow: 0 2px 10px #00000008;
}

.card p {
    color: #777;
    margin: 0 0 12px;
}

.card h2 {
    margin: 0;
    font-size: 25px;
    color: #28633b;
}

.panel {
    background: white;
    padding: 22px;
    border-radius: 12px;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 18px;
    min-width: 650px;
}

th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #eee;
    font-size: 14px;
}

th {
    background: #f5f8f5;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    background: #fff2d5;
    color: #946200;
    font-size: 12px;
}

.logout {
    background: #a83e3e;
    margin-top: 30px;
}

@media(max-width: 1000px) {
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

    .logo {
        margin-bottom: 15px;
    }

    .main {
        margin-left: 0;
        padding: 18px;
    }

    .cards {
        grid-template-columns: 1fr;
    }

    .header {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">☕ GeoOrder</div>

    <a href="index.php" class="active">🏠 Dashboard</a>
    <a href="pesanan.php">📦 Pesanan</a>
    <a href="pembayaran.php">💳 Pembayaran</a>
    <a href="menu.php">🍽️ Kelola Menu</a>
    <a href="laporan.php">📊 Laporan</a>

    <a href="logout.php" class="logout">🚪 Logout</a>

</aside>

<main class="main">

    <div class="header">
        <div>
            <h1>Dashboard</h1>
            <p>Selamat datang, <?= htmlspecialchars($_SESSION["admin_nama"]) ?>!</p>
        </div>

        <strong>Warkop Ketua</strong>
    </div>

    <div class="cards">

        <div class="card">
            <p>Total Pesanan</p>
            <h2><?= $totalPesanan ?></h2>
        </div>

        <div class="card">
            <p>Pesanan Menunggu</p>
            <h2><?= $totalMenunggu ?></h2>
        </div>

        <div class="card">
            <p>Pesanan Selesai</p>
            <h2><?= $totalSelesai ?></h2>
        </div>

        <div class="card">
            <p>Total Pendapatan Lunas</p>
            <h2><?= rupiah($totalPendapatan) ?></h2>
        </div>

    </div>

    <div class="panel">

        <h2>Pesanan Terbaru</h2>

        <table>
            <thead>
                <tr>
                    <th>No. Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

            <?php if (!$pesanan): ?>

                <tr>
                    <td colspan="6">Belum ada pesanan.</td>
                </tr>

            <?php else: ?>

                <?php foreach ($pesanan as $p): ?>

                <tr>
                    <td>#<?= (int)$p["id_pesanan"] ?></td>

                    <td>
                        <?= htmlspecialchars($p["nama_pelanggan"] ?? "-") ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($p["tanggal_pesanan"]) ?>
                    </td>

                    <td>
                        <?= rupiah($p["total_harga"]) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($p["metode_pembayaran"]) ?>
                    </td>

                    <td>
                        <span class="status">
                            <?= htmlspecialchars($p["status_pesanan"]) ?>
                        </span>
                    </td>
                </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</main>

</body>
</html>
