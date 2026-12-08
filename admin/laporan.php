
<?php
date_default_timezone_set('Asia/Jakarta');

// Koneksi database
$host = "localhost";
$dbname = "geoorder";
$username = "root";
$password = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Filter tanggal
$tanggal_awal = $_GET['awal'] ?? date('Y-m-01');
$tanggal_akhir = $_GET['akhir'] ?? date('Y-m-d');

// Validasi tanggal
if (
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_awal) ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_akhir) ||
    $tanggal_awal > $tanggal_akhir
) {
    $tanggal_awal = date('Y-m-01');
    $tanggal_akhir = date('Y-m-d');
}

// Ringkasan laporan
$sql = "
    SELECT
        COUNT(*) AS total_pesanan,
        COALESCE(SUM(
            CASE WHEN status_pembayaran = 'lunas'
            THEN total_harga ELSE 0 END
        ), 0) AS total_pendapatan,
        SUM(
            CASE WHEN status_pembayaran != 'lunas'
            THEN 1 ELSE 0 END
        ) AS pesanan_menunggu,
        SUM(
            CASE WHEN status_pembayaran = 'lunas'
            THEN 1 ELSE 0 END
        ) AS pesanan_lunas
    FROM pesanan
    WHERE DATE(tanggal_pesanan) BETWEEN ? AND ?
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$tanggal_awal, $tanggal_akhir]);
$ringkasan = $stmt->fetch(PDO::FETCH_ASSOC);

// Data transaksi
$sql = "
    SELECT
        id_pesanan,
        tanggal_pesanan,
        total_harga,
        metode_pembayaran,
        status_pembayaran,
        status_pesanan
    FROM pesanan
    WHERE DATE(tanggal_pesanan) BETWEEN ? AND ?
    ORDER BY tanggal_pesanan DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$tanggal_awal, $tanggal_akhir]);
$transaksi = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Grafik penjualan harian
$sql = "
    SELECT
        DATE(tanggal_pesanan) AS tanggal,
        COUNT(*) AS jumlah_pesanan,
        SUM(
            CASE WHEN status_pembayaran = 'lunas'
            THEN total_harga ELSE 0 END
        ) AS pendapatan
    FROM pesanan
    WHERE DATE(tanggal_pesanan) BETWEEN ? AND ?
    GROUP BY DATE(tanggal_pesanan)
    ORDER BY tanggal ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$tanggal_awal, $tanggal_akhir]);
$grafik = $stmt->fetchAll(PDO::FETCH_ASSOC);

$maksimal = 1;
foreach ($grafik as $g) {
    $maksimal = max($maksimal, (float)$g['pendapatan']);
}

function rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan Penjualan - GeoOrder</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f3f6f4;
    color: #24352b;
}

.sidebar {
    width: 250px;
    background: #204b32;
    color: white;
    position: fixed;
    top: 0;
    bottom: 0;
    left: 0;
    padding: 25px 18px;
}

.logo {
    font-size: 25px;
    font-weight: bold;
    margin-bottom: 40px;
}

.sidebar a {
    display: block;
    padding: 16px;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    margin-bottom: 8px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #39754d;
}

.main {
    margin-left: 250px;
    padding: 35px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.header h1 {
    margin: 0 0 10px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.card {
    background: white;
    padding: 24px;
    border-radius: 13px;
    box-shadow: 0 3px 12px rgba(0,0,0,.04);
}

.card p {
    color: #78847c;
    margin: 0 0 12px;
}

.card h2 {
    color: #23613a;
    margin: 0;
    font-size: 25px;
}

.panel {
    background: white;
    padding: 25px;
    border-radius: 13px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,.04);
}

.filter {
    display: flex;
    flex-wrap: wrap;
    align-items: end;
    gap: 15px;
}

.filter label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
}

input {
    padding: 11px;
    border: 1px solid #ccc;
    border-radius: 7px;
}

button, .btn {
    padding: 12px 18px;
    border: none;
    border-radius: 7px;
    background: #28663e;
    color: white;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}

.btn-print {
    background: #28663e;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    min-width: 700px;
}

th, td {
    padding: 15px;
    border-bottom: 1px solid #eee;
    text-align: left;
}

th {
    background: #f1f5f2;
}

.status {
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    background: #fff0d1;
    color: #996000;
}

.status.lunas {
    background: #d9f4e1;
    color: #176331;
}

.chart-row {
    display: grid;
    grid-template-columns: 110px 1fr 150px;
    align-items: center;
    gap: 12px;
    margin: 18px 0;
}

.bar-bg {
    height: 17px;
    background: #edf1ee;
    border-radius: 20px;
    overflow: hidden;
}

.bar {
    height: 100%;
    background: #398451;
    border-radius: 20px;
    min-width: 2px;
}

@media(max-width: 1000px) {
    .cards {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 700px) {
    .sidebar {
        position: static;
        width: 100%;
    }

    .main {
        margin-left: 0;
        padding: 18px;
    }

    .cards {
        grid-template-columns: 1fr;
    }

    .header {
        display: block;
    }

    .chart-row {
        grid-template-columns: 85px 1fr;
    }

    .chart-row strong {
        grid-column: 2;
    }
}

@media print {
    .sidebar, .filter, .no-print {
        display: none !important;
    }

    .main {
        margin: 0;
        padding: 0;
    }

    body {
        background: white;
    }

    .panel, .card {
        box-shadow: none;
        border: 1px solid #ddd;
        break-inside: avoid;
    }
}
</style>
</head>

<body>

<div class="sidebar">
    <div class="logo">🍲 GeoOrder</div>

    <a href="index.php">🏠 Dashboard</a>
    <a href="pesanan.php">📦 Pesanan</a>
    <a href="pembayaran.php">💳 Pembayaran</a>
    <a href="menu.php">🍽️ Kelola Menu</a>
    <a href="laporan.php" class="active">📊 Laporan</a>
    <a href="logout.php" style="background:#ae4141;margin-top:35px">
        🚪 Logout
    </a>
</div>

<div class="main">

    <div class="header">
        <div>
            <h1>Laporan Penjualan</h1>
            <p>Ringkasan transaksi dan pendapatan GeoOrder</p>
        </div>
        <strong>Warung Ketua</strong>
    </div>

    <div class="panel no-print">
        <h3>Filter Periode Laporan</h3>

        <form method="GET" class="filter">

            <div>
                <label>Tanggal Awal</label>
                <input type="date" name="awal"
                       value="<?= e($tanggal_awal) ?>" required>
            </div>

            <div>
                <label>Tanggal Akhir</label>
                <input type="date" name="akhir"
                       value="<?= e($tanggal_akhir) ?>" required>
            </div>

            <button type="submit">Tampilkan Laporan</button>

            <button type="button" class="btn-print"
                    onclick="window.print()">
                🖨️ Cetak Laporan
            </button>
        </form>
    </div>

    <div class="cards">

        <div class="card">
            <p>Total Pendapatan Lunas</p>
            <h2><?= rupiah($ringkasan['total_pendapatan']) ?></h2>
        </div>

        <div class="card">
            <p>Total Pesanan</p>
            <h2><?= (int)$ringkasan['total_pesanan'] ?></h2>
        </div>

        <div class="card">
            <p>Pesanan Menunggu Pembayaran</p>
            <h2><?= (int)$ringkasan['pesanan_menunggu'] ?></h2>
        </div>

        <div class="card">
            <p>Pesanan Lunas</p>
            <h2><?= (int)$ringkasan['pesanan_lunas'] ?></h2>
        </div>

    </div>

    <div class="panel">
        <h3>📈 Grafik Pendapatan Harian</h3>

        <p>
            Periode:
            <?= e($tanggal_awal) ?> sampai <?= e($tanggal_akhir) ?>
        </p>

        <?php if (count($grafik) > 0): ?>

            <?php foreach ($grafik as $g):
                $persen = ((float)$g['pendapatan'] / $maksimal) * 100;
            ?>

            <div class="chart-row">
                <span><?= date('d/m/Y', strtotime($g['tanggal'])) ?></span>

                <div class="bar-bg">
                    <div class="bar"
                         style="width:<?= $persen ?>%">
                    </div>
                </div>

                <strong><?= rupiah($g['pendapatan']) ?></strong>
            </div>

            <?php endforeach; ?>

        <?php else: ?>
            <p>Belum ada data penjualan pada periode ini.</p>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h3>📋 Detail Transaksi</h3>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>ID Pesanan</th>
                        <th>Tanggal</th>
                        <th>Metode Pembayaran</th>
                        <th>Total</th>
                        <th>Status Pembayaran</th>
                        <th>Status Pesanan</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($transaksi) > 0): ?>

                    <?php $no = 1; ?>

                    <?php foreach ($transaksi as $row): ?>

                    <tr>
                        <td><?= $no++ ?></td>

                        <td>#<?= (int)$row['id_pesanan'] ?></td>

                        <td>
                            <?= date(
                                'd-m-Y H:i',
                                strtotime($row['tanggal_pesanan'])
                            ) ?>
                        </td>

                        <td><?= e($row['metode_pembayaran']) ?></td>

                        <td><?= rupiah($row['total_harga']) ?></td>

                        <td>
                            <span class="status <?= $row['status_pembayaran'] === 'lunas' ? 'lunas' : '' ?>">
                                <?= e($row['status_pembayaran']) ?>
                            </span>
                        </td>

                        <td><?= e($row['status_pesanan']) ?></td>
                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" style="text-align:center">
                            Belum ada transaksi pada periode ini.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>
    </div>

    <p style="text-align:center;color:#888">
        GeoOrder &copy; <?= date('Y') ?> - Laporan Penjualan
    </p>

</div>

</body>
</html>
