
<?php
session_start();

/* =========================
   KONEKSI DATABASE
========================= */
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

/* =========================
   KONFIGURASI
========================= */
$uploadDir = __DIR__ . "/../assets/uploads/menu/";
$uploadUrl = "../assets/uploads/menu/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

if (empty($_SESSION['csrf_menu'])) {
    $_SESSION['csrf_menu'] = bin2hex(random_bytes(32));
}

$pesan = "";
$error = "";

function aman($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return "Rp" . number_format((float)$angka, 0, ',', '.');
}

/* =========================
   UPLOAD GAMBAR
========================= */
function uploadGambar($field, $uploadDir, $uploadUrl) {

    if (
        !isset($_FILES[$field]) ||
        $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Upload gambar gagal.");
    }

    if ($_FILES[$field]['size'] > 3 * 1024 * 1024) {
        throw new Exception("Ukuran gambar maksimal 3 MB.");
    }

    $tmp = $_FILES[$field]['tmp_name'];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowed[$mime]) || !getimagesize($tmp)) {
        throw new Exception("Format gambar harus JPG, PNG, atau WEBP.");
    }

    $namaFile = bin2hex(random_bytes(16)) . "." . $allowed[$mime];

    if (!move_uploaded_file($tmp, $uploadDir . $namaFile)) {
        throw new Exception("Gagal menyimpan gambar.");
    }

    return $uploadUrl . $namaFile;
}

/* =========================
   PROSES TAMBAH / EDIT
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (
            !hash_equals(
                $_SESSION['csrf_menu'],
                $_POST['csrf_token'] ?? ''
            )
        ) {
            throw new Exception("Permintaan tidak valid. Silakan muat ulang halaman.");
        }

        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'simpan') {

            $id = (int)($_POST['id_menu'] ?? 0);
            $nama = trim($_POST['nama_menu'] ?? '');
            $kategori = trim($_POST['kategori'] ?? '');
            $harga = $_POST['harga'] ?? '';
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $status = $_POST['status_menu'] ?? 'tersedia';

            if ($nama === '' || $harga === '') {
                throw new Exception("Nama menu dan harga wajib diisi.");
            }

            if (!is_numeric($harga) || (float)$harga < 0) {
                throw new Exception("Harga harus berupa angka yang valid.");
            }

            if (strlen($nama) > 100 || strlen($kategori) > 50) {
                throw new Exception("Nama atau kategori terlalu panjang.");
            }

            if (!in_array($status, ['tersedia', 'habis'], true)) {
                throw new Exception("Status menu tidak valid.");
            }

            $gambarBaru = uploadGambar(
                'gambar',
                $uploadDir,
                $uploadUrl
            );

            if ($id > 0) {

                $stmt = $pdo->prepare(
                    "SELECT gambar FROM menu WHERE id_menu = ?"
                );
                $stmt->execute([$id]);
                $menuLama = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$menuLama) {
                    throw new Exception("Menu tidak ditemukan.");
                }

                $gambar = $gambarBaru ?: $menuLama['gambar'];

                $stmt = $pdo->prepare("
                    UPDATE menu SET
                        nama_menu = ?,
                        kategori = ?,
                        harga = ?,
                        deskripsi = ?,
                        gambar = ?,
                        status_menu = ?
                    WHERE id_menu = ?
                ");

                $stmt->execute([
                    $nama,
                    $kategori ?: null,
                    $harga,
                    $deskripsi ?: null,
                    $gambar,
                    $status,
                    $id
                ]);

                if ($gambarBaru && $menuLama['gambar']) {
                    $fileLama = __DIR__ . "/../" . $menuLama['gambar'];

                    if (is_file($fileLama)) {
                        unlink($fileLama);
                    }
                }

                $pesan = "Menu berhasil diperbarui!";

            } else {

                $gambar = $gambarBaru;

                $stmt = $pdo->prepare("
                    INSERT INTO menu
                    (nama_menu, kategori, harga, deskripsi, gambar, status_menu)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $nama,
                    $kategori ?: null,
                    $harga,
                    $deskripsi ?: null,
                    $gambar,
                    $status
                ]);

                $pesan = "Menu baru berhasil ditambahkan!";
            }

        } elseif ($aksi === 'hapus') {

            $id = (int)($_POST['id_menu'] ?? 0);

            $stmt = $pdo->prepare(
                "SELECT gambar FROM menu WHERE id_menu = ?"
            );
            $stmt->execute([$id]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$data) {
                throw new Exception("Menu tidak ditemukan.");
            }

            // Periksa apakah menu sudah digunakan dalam pesanan.
            $cek = $pdo->prepare("
                SELECT COUNT(*)
                FROM detail_pesanan
                WHERE id_menu = ?
            ");
            $cek->execute([$id]);

            if ($cek->fetchColumn() > 0) {
                throw new Exception(
                    "Menu sudah pernah dipesan. Ubah status menjadi habis agar riwayat pesanan tetap aman."
                );
            }

            $stmt = $pdo->prepare(
                "DELETE FROM menu WHERE id_menu = ?"
            );
            $stmt->execute([$id]);

            if ($data['gambar']) {
                $file = __DIR__ . "/../" . $data['gambar'];

                if (is_file($file)) {
                    unlink($file);
                }
            }

            $pesan = "Menu berhasil dihapus!";

        } else {
            throw new Exception("Aksi tidak dikenal.");
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

/* =========================
   DATA UNTUK FORM EDIT
========================= */
$editMenu = null;

if (isset($_GET['edit'])) {
    $idEdit = (int)$_GET['edit'];

    $stmt = $pdo->prepare(
        "SELECT * FROM menu WHERE id_menu = ?"
    );
    $stmt->execute([$idEdit]);
    $editMenu = $stmt->fetch(PDO::FETCH_ASSOC);
}

/* =========================
   PENCARIAN DAN FILTER
========================= */
$cari = trim($_GET['cari'] ?? '');
$kategoriFilter = trim($_GET['kategori'] ?? '');

$sql = "SELECT * FROM menu WHERE 1=1";
$params = [];

if ($cari !== '') {
    $sql .= " AND (nama_menu LIKE ? OR kategori LIKE ?)";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
}

if ($kategoriFilter !== '') {
    $sql .= " AND kategori = ?";
    $params[] = $kategoriFilter;
}

$sql .= " ORDER BY id_menu DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftarMenu = $stmt->fetchAll(PDO::FETCH_ASSOC);

$kategoriList = $pdo->query("
    SELECT DISTINCT kategori
    FROM menu
    WHERE kategori IS NOT NULL AND kategori <> ''
    ORDER BY kategori ASC
")->fetchAll(PDO::FETCH_COLUMN);

$totalMenu = $pdo->query(
    "SELECT COUNT(*) FROM menu"
)->fetchColumn();

$totalTersedia = $pdo->query(
    "SELECT COUNT(*) FROM menu WHERE status_menu = 'tersedia'"
)->fetchColumn();

$totalHabis = $pdo->query(
    "SELECT COUNT(*) FROM menu WHERE status_menu = 'habis'"
)->fetchColumn();

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kelola Menu - GeoOrder</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f3f6f3;
    color: #25372c;
}

.layout {
    display: flex;
    min-height: 100vh;
}

.sidebar {
    width: 250px;
    background: #204d32;
    color: white;
    padding: 25px 20px;
    flex-shrink: 0;
}

.sidebar h2 {
    margin-bottom: 35px;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 10px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #397950;
}

.main {
    flex: 1;
    min-width: 0;
    padding: 30px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.header h1 {
    margin: 0 0 8px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat, .panel {
    background: white;
    padding: 22px;
    border-radius: 13px;
    box-shadow: 0 3px 12px rgba(0,0,0,.04);
}

.stat strong {
    display: block;
    font-size: 26px;
    color: #24633c;
    margin-top: 10px;
}

.panel {
    margin-bottom: 25px;
}

.panel h2 {
    margin-top: 0;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 17px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group.full {
    grid-column: 1 / -1;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 7px;
}

input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #d1d9d2;
    border-radius: 7px;
    font-size: 14px;
}

textarea {
    resize: vertical;
    min-height: 85px;
}

button, .btn {
    border: none;
    padding: 11px 17px;
    border-radius: 7px;
    cursor: pointer;
    font-weight: bold;
    text-decoration: none;
    display: inline-block;
    font-size: 13px;
}

.btn-green {
    background: #287444;
    color: white;
}

.btn-blue {
    background: #2773b9;
    color: white;
}

.btn-red {
    background: #b53d3d;
    color: white;
}

.btn-gray {
    background: #e6ebe7;
    color: #333;
}

.alert {
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 18px;
}

.success {
    background: #dff3e4;
    color: #216438;
}

.danger {
    background: #ffe3e3;
    color: #a12c2c;
}

.search-row {
    display: flex;
    gap: 10px;
    margin-bottom: 18px;
}

.search-row input {
    flex: 1;
}

.search-row select {
    max-width: 190px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #e8ede9;
}

th {
    background: #f1f6f2;
}

.foto {
    width: 65px;
    height: 55px;
    object-fit: cover;
    border-radius: 7px;
}

.no-image {
    width: 65px;
    height: 55px;
    background: #e8eee9;
    border-radius: 7px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    color: #657568;
}

.badge {
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
}

.tersedia {
    background: #dff3e4;
    color: #24633c;
}

.habis {
    background: #ffe3e3;
    color: #a12c2c;
}

.aksi {
    display: flex;
    gap: 6px;
}

.aksi form {
    display: inline;
}

.empty {
    text-align: center;
    padding: 35px;
    color: #777;
}

@media(max-width: 900px) {
    .sidebar {
        width: 190px;
    }

    .stats {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 650px) {
    .layout {
        display: block;
    }

    .sidebar {
        width: 100%;
    }

    .main {
        padding: 16px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .search-row {
        flex-direction: column;
    }

    .search-row select {
        max-width: none;
    }
}
</style>
</head>

<body>

<div class="layout">

<aside class="sidebar">
    <h2>🍲 GeoOrder</h2>

    <a href="index.php">🏠 Dashboard</a>
    <a href="pesanan.php">📦 Pesanan</a>
    <a href="pembayaran.php">💳 Pembayaran</a>
    <a href="menu.php" class="active">🍽️ Kelola Menu</a>
    <a href="laporan.php">📊 Laporan</a>
    <a href="../logout.php">🚪 Logout</a>
</aside>

<main class="main">

<div class="header">
    <div>
        <h1>Kelola Menu</h1>
        <p>Kelola makanan dan minuman GeoOrder.</p>
    </div>
    <strong>Admin GeoOrder</strong>
</div>

<?php if ($pesan): ?>
    <div class="alert success"><?= aman($pesan) ?></div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert danger"><?= aman($error) ?></div>
<?php endif; ?>

<div class="stats">

    <div class="stat">
        Total Menu
        <strong><?= $totalMenu ?></strong>
    </div>

    <div class="stat">
        Menu Tersedia
        <strong><?= $totalTersedia ?></strong>
    </div>

    <div class="stat">
        Menu Habis
        <strong><?= $totalHabis ?></strong>
    </div>

</div>

<!-- FORM TAMBAH DAN EDIT -->

<div class="panel">

<h2>
    <?= $editMenu ? "✏️ Edit Menu" : "➕ Tambah Menu Baru" ?>
</h2>

<form method="POST" enctype="multipart/form-data">

<input type="hidden" name="csrf_token"
value="<?= aman($_SESSION['csrf_menu']) ?>">

<input type="hidden" name="aksi" value="simpan">

<input type="hidden" name="id_menu"
value="<?= aman($editMenu['id_menu'] ?? '') ?>">

<div class="form-grid">

    <div class="form-group">
        <label>Nama Menu *</label>
        <input type="text" name="nama_menu"
        maxlength="100" required
        placeholder="Contoh: Nasi Goreng"
        value="<?= aman($editMenu['nama_menu'] ?? '') ?>">
    </div>

    <div class="form-group">
        <label>Kategori</label>
        <input type="text" name="kategori"
        maxlength="50"
        placeholder="Contoh: Makanan"
        value="<?= aman($editMenu['kategori'] ?? '') ?>">
    </div>

    <div class="form-group">
        <label>Harga (Rp) *</label>
        <input type="number" name="harga"
        min="0" step="0.01" required
        placeholder="Contoh: 15000"
        value="<?= aman($editMenu['harga'] ?? '') ?>">
    </div>

    <div class="form-group">
        <label>Status Menu</label>
        <select name="status_menu">
            <option value="tersedia"
            <?= ($editMenu['status_menu'] ?? 'tersedia') === 'tersedia' ? 'selected' : '' ?>>
                Tersedia
            </option>

            <option value="habis"
            <?= ($editMenu['status_menu'] ?? '') === 'habis' ? 'selected' : '' ?>>
                Habis
            </option>
        </select>
    </div>

    <div class="form-group full">
        <label>Deskripsi Menu</label>
        <textarea name="deskripsi"
        placeholder="Tuliskan deskripsi makanan atau minuman..."><?= aman($editMenu['deskripsi'] ?? '') ?></textarea>
    </div>

    <div class="form-group full">
        <label>Foto Menu (JPG, PNG, WEBP - Maksimal 3 MB)</label>

        <input type="file" name="gambar"
        accept=".jpg,.jpeg,.png,.webp">

        <?php if (!empty($editMenu['gambar'])): ?>
            <p>Foto saat ini:</p>
            <img src="<?= aman($uploadUrl . basename($editMenu['gambar'])) ?>"
            class="foto" alt="Foto menu">
        <?php endif; ?>
    </div>

</div>

<button type="submit" class="btn-green">
    <?= $editMenu ? "Simpan Perubahan" : "Tambah Menu" ?>
</button>

<?php if ($editMenu): ?>
    <a href="menu.php" class="btn btn-gray">Batal</a>
<?php endif; ?>

</form>
</div>

<!-- DAFTAR MENU -->

<div class="panel">

<h2>📋 Daftar Menu</h2>

<form method="GET" class="search-row">

    <input type="text" name="cari"
    placeholder="Cari nama makanan atau kategori..."
    value="<?= aman($cari) ?>">

    <select name="kategori">
        <option value="">Semua Kategori</option>

        <?php foreach ($kategoriList as $kat): ?>
            <option value="<?= aman($kat) ?>"
            <?= $kategoriFilter === $kat ? 'selected' : '' ?>>
                <?= aman($kat) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="btn-blue">Cari</button>

    <a href="menu.php" class="btn btn-gray">Reset</a>

</form>

<div class="table-wrap">

<table>

<thead>
<tr>
    <th>No</th>
    <th>Foto</th>
    <th>Nama Menu</th>
    <th>Kategori</th>
    <th>Harga</th>
    <th>Status</th>
    <th>Aksi</th>
</tr>
</thead>

<tbody>

<?php if (count($daftarMenu) > 0): ?>

<?php foreach ($daftarMenu as $i => $menu): ?>

<tr>

    <td><?= $i + 1 ?></td>

    <td>
        <?php if (!empty($menu['gambar'])): ?>
            <img
            src="<?= aman($uploadUrl . basename($menu['gambar'])) ?>"
            class="foto"
            alt="<?= aman($menu['nama_menu']) ?>">
        <?php else: ?>
            <div class="no-image">No Foto</div>
        <?php endif; ?>
    </td>

    <td>
        <strong><?= aman($menu['nama_menu']) ?></strong>
        <br>
        <small><?= aman($menu['deskripsi'] ?? '') ?></small>
    </td>

    <td><?= aman($menu['kategori'] ?? '-') ?></td>

    <td><?= rupiah($menu['harga']) ?></td>

    <td>
        <span class="badge <?= $menu['status_menu'] ?>">
            <?= ucfirst(aman($menu['status_menu'])) ?>
        </span>
    </td>

    <td>
        <div class="aksi">

            <a href="menu.php?edit=<?= $menu['id_menu'] ?>"
            class="btn btn-blue">Edit</a>

            <form method="POST"
            onsubmit="return confirm('Yakin ingin menghapus menu ini?')">

                <input type="hidden" name="csrf_token"
                value="<?= aman($_SESSION['csrf_menu']) ?>">

                <input type="hidden" name="aksi" value="hapus">

                <input type="hidden" name="id_menu"
                value="<?= $menu['id_menu'] ?>">

                <button type="submit" class="btn-red">
                    Hapus
                </button>

            </form>

        </div>
    </td>

</tr>

<?php endforeach; ?>

<?php else: ?>

<tr>
    <td colspan="7" class="empty">
        Menu belum tersedia atau tidak ditemukan.
    </td>
</tr>

<?php endif; ?>

</tbody>
</table>

</div>
</div>

</main>
</div>

</body>
</html>
