
<?php
session_start();

require_once "config/database.php";

// Menyiapkan keranjang jika belum ada
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// Menambahkan menu ke keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['id_menu'])) {

        $id_menu = (int) $_POST['id_menu'];

        if ($id_menu > 0) {

            $stmt = $pdo->prepare(
                "SELECT id_menu FROM menu WHERE id_menu = ?"
            );

            $stmt->execute([$id_menu]);

            if ($stmt->fetch()) {

                if (isset($_SESSION['keranjang'][$id_menu])) {
                    $_SESSION['keranjang'][$id_menu]++;
                } else {
                    $_SESSION['keranjang'][$id_menu] = 1;
                }
            }
        }
    }

    // Mengubah jumlah menu
    if (isset($_POST['ubah_jumlah'])) {

        foreach ($_POST['jumlah'] as $id => $jumlah) {

            $id = (int) $id;
            $jumlah = (int) $jumlah;

            if ($jumlah <= 0) {
                unset($_SESSION['keranjang'][$id]);
            } else {
                $_SESSION['keranjang'][$id] = min($jumlah, 99);
            }
        }
    }

    // Menghapus satu menu
    if (isset($_POST['hapus'])) {

        $id = (int) $_POST['hapus'];
        unset($_SESSION['keranjang'][$id]);
    }

    header("Location: keranjang.php");
    exit;
}

// Mengambil detail menu di keranjang
$daftar_menu = [];
$total = 0;

foreach ($_SESSION['keranjang'] as $id => $jumlah) {

    $stmt = $pdo->prepare(
        "SELECT * FROM menu WHERE id_menu = ?"
    );

    $stmt->execute([(int)$id]);

    $menu = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($menu) {

        $subtotal = (float)$menu['harga'] * (int)$jumlah;
        $menu['jumlah'] = (int)$jumlah;
        $menu['subtotal'] = $subtotal;

        $daftar_menu[] = $menu;
        $total += $subtotal;

    } else {
        unset($_SESSION['keranjang'][$id]);
    }
}

function rupiah($harga) {
    return "Rp " . number_format($harga, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Keranjang - GeoOrder</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .cart-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            margin-top: 20px;
        }

        .cart-table th,
        .cart-table td {
            padding: 14px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        .cart-table th {
            background: #eee7df;
        }

        .cart-table input {
            width: 65px;
            padding: 8px;
        }

        .cart-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .total-box {
            background: white;
            padding: 20px;
            margin-top: 20px;
            border-radius: 10px;
        }

        .total-box h3 {
            margin-bottom: 15px;
        }

        .btn-secondary {
            display: inline-block;
            background: #777;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 6px;
        }

        .btn-delete {
            background: #a33;
            color: white;
            border: none;
            padding: 8px 10px;
            cursor: pointer;
            border-radius: 5px;
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <div class="logo">Geo<span>Order</span></div>
        <div>Keranjang Pesanan</div>
    </nav>

    <main class="container">

        <div class="section-title">
            <h2>Keranjang Saya</h2>
            <p>Periksa kembali menu yang ingin kamu pesan.</p>
        </div>

        <?php if (count($daftar_menu) > 0): ?>

            <form method="POST" action="keranjang.php">

                <table class="cart-table">

                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Harga</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($daftar_menu as $menu): ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars($menu['nama_menu']) ?>
                                </td>

                                <td>
                                    <?= rupiah($menu['harga']) ?>
                                </td>

                                <td>
                                    <input
                                        type="number"
                                        name="jumlah[<?= (int)$menu['id_menu'] ?>]"
                                        value="<?= $menu['jumlah'] ?>"
                                        min="0"
                                        max="99"
                                    >
                                </td>

                                <td>
                                    <?= rupiah($menu['subtotal']) ?>
                                </td>

                                <td>
                                    <button
                                        type="submit"
                                        name="hapus"
                                        value="<?= (int)$menu['id_menu'] ?>"
                                        class="btn-delete">
                                        Hapus
                                    </button>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

                <div class="total-box">

                    <h3>Total Pesanan: <?= rupiah($total) ?></h3>

                    <div class="cart-actions">

                        <button
                            type="submit"
                            name="ubah_jumlah"
                            class="btn-order">
                            Perbarui Jumlah
                        </button>

                        <a href="index.php" class="btn-secondary">
                            Tambah Menu
                            <a href="checkout.php" class="btn-order">
                            Lanjut Checkout
                        </a>

                    </div>

                </div>

            </form>

        <?php else: ?>

            <div class="empty-menu">
                Keranjang kamu masih kosong.
                <br><br>

                <a href="index.php" class="btn-order">
                    Lihat Menu
                </a>
            </div>

        <?php endif; ?>

    </main>

    <footer>
        <p>GeoOrder &copy; 2026 - Warkop Ketua Balunijuk</p>
    </footer>

</body>
</html>
