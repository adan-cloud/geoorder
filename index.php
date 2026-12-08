
<?php
require_once "config/database.php";

// Mengambil data menu dari database
try {
    $query = $pdo->query(
        "SELECT * FROM menu ORDER BY kategori, nama_menu"
    );

    $menus = $query->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Gagal mengambil data menu: " . $e->getMessage());
}

// Format harga rupiah
function rupiah($harga) {
    return "Rp " . number_format((float)$harga, 0, ',', '.');
}

// Mengelompokkan menu berdasarkan kategori
$kategoriMenu = [];

foreach ($menus as $menu) {
    $kategoriMenu[$menu['kategori']][] = $menu;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>GeoOrder - Warkop Ketua</title>

<!-- Leaflet CSS -->
<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f8f7f4;
    color: #302a25;
    line-height: 1.6;
}

/* NAVBAR */
.navbar {
    background: #fff;
    padding: 16px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 12px rgba(0,0,0,.06);
    position: sticky;
    top: 0;
    z-index: 1000;
}

.logo {
    font-size: 23px;
    font-weight: bold;
    color: #593a29;
}

.logo span {
    color: #8b684b;
}

.nav-right {
    display: flex;
    align-items: center;
    gap: 22px;
}

.nav-right a {
    text-decoration: none;
    color: #593a29;
    font-weight: 600;
    font-size: 14px;
}

.nav-right a:hover {
    color: #a67c52;
}

/* HERO */
.hero {
    padding: 65px 7%;
    background: linear-gradient(120deg, #513625, #806044);
    color: white;
}

.hero-content {
    max-width: 850px;
}

.hero-label {
    display: inline-block;
    background: rgba(255,255,255,.15);
    padding: 6px 13px;
    border-radius: 20px;
    font-size: 12px;
    margin-bottom: 17px;
}

.hero h1 {
    font-size: 36px;
    line-height: 1.3;
    margin-bottom: 15px;
}

.hero p {
    max-width: 650px;
    color: #f1e9e1;
    font-size: 15px;
}

.hero-button {
    display: inline-block;
    margin-top: 24px;
    background: #fff;
    color: #593a29;
    padding: 11px 20px;
    border-radius: 7px;
    text-decoration: none;
    font-weight: bold;
    font-size: 14px;
}

/* MAIN */
.container {
    max-width: 1200px;
    margin: auto;
    padding: 35px 20px 55px;
}

.section-title {
    margin-bottom: 22px;
}

.section-title h2 {
    font-size: 25px;
    color: #593a29;
}

.section-title p {
    font-size: 14px;
    color: #777;
    margin-top: 4px;
}

/* INFORMASI LAYANAN */
.info-strip {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    margin-bottom: 38px;
}

.info-item {
    background: white;
    border: 1px solid #eee8e1;
    border-radius: 9px;
    padding: 17px;
}

.info-item strong {
    display: block;
    color: #593a29;
    font-size: 15px;
}

.info-item span {
    color: #777;
    font-size: 12px;
}

/* PETA */
.map-section {
    background: white;
    padding: 22px;
    border-radius: 12px;
    border: 1px solid #eee8e1;
    margin-bottom: 40px;
}

.map-heading {
    margin-bottom: 15px;
}

.map-heading h3 {
    color: #593a29;
    font-size: 19px;
}

.map-heading p {
    font-size: 13px;
    color: #777;
    margin-top: 4px;
}

#homeMap {
    width: 100%;
    height: 350px;
    border-radius: 9px;
    border: 1px solid #ddd;
    z-index: 1;
}

.map-info {
    margin-top: 14px;
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
    font-size: 12px;
    color: #666;
}

.map-legend {
    display: flex;
    align-items: center;
    gap: 7px;
}

.legend-dot {
    width: 11px;
    height: 11px;
    display: inline-block;
    border-radius: 50%;
}

.warkop-dot {
    background: #24834a;
}

.radius-dot {
    background: #e9b957;
    border: 1px solid #d49b37;
}

/* PENCARIAN MENU */
.menu-search {
    position: relative;
    margin: 0 0 25px;
    max-width: 560px;
}

.menu-search input {
    width: 100%;
    padding: 14px 16px 14px 45px;
    border: 1px solid #ded6ce;
    border-radius: 9px;
    background: #fff;
    color: #302a25;
    font-size: 14px;
    outline: none;
    transition: .2s;
}

.menu-search input:focus {
    border-color: #98704e;
    box-shadow: 0 0 0 3px rgba(152,112,78,.12);
}

.menu-search-icon {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: #98704e;
    font-size: 18px;
    pointer-events: none;
}

.search-result-info {
    color: #777;
    font-size: 13px;
    margin: -12px 0 20px;
    min-height: 18px;
}

/* MENU */
.menu-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
    gap: 12px;
}

.menu-heading h2 {
    color: #593a29;
    font-size: 25px;
}

.menu-heading p {
    color: #777;
    font-size: 13px;
}

.category-section {
    margin-bottom: 28px;
}

.category-title {
    font-size: 17px;
    color: #593a29;
    margin-bottom: 13px;
    padding-left: 10px;
    border-left: 4px solid #98704e;
}

.menu-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 13px;
}

.menu-card {
    background: white;
    border: 1px solid #eee8e1;
    border-radius: 9px;
    padding: 15px;
    transition: .2s;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-width: 0;
}

.menu-card:hover {
    border-color: #b99a7d;
    box-shadow: 0 5px 15px rgba(60,40,25,.07);
    transform: translateY(-2px);
}

.menu-category {
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: #98704e;
    font-weight: bold;
    margin-bottom: 5px;
}

.menu-card h3 {
    font-size: 15px;
    line-height: 1.4;
    color: #302a25;
    margin-bottom: 5px;
}

.menu-description {
    font-size: 11px;
    color: #888;
    margin-bottom: 13px;
}

.menu-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-top: auto;
}

.price {
    font-size: 14px;
    color: #593a29;
    font-weight: bold;
}

.btn-order {
    background: #593a29;
    color: white;
    border: none;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: bold;
    cursor: pointer;
    white-space: nowrap;
}

.btn-order:hover {
    background: #806044;
}

.empty-menu {
    padding: 35px;
    background: white;
    text-align: center;
    border-radius: 10px;
    color: #777;
}

/* FOOTER */
footer {
    background: #3e2b20;
    color: white;
    text-align: center;
    padding: 23px 15px;
    font-size: 13px;
}

@media(max-width:800px) {
    .menu-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .hero h1 {
        font-size: 29px;
    }

    .info-strip {
        grid-template-columns: 1fr;
    }
}

@media(max-width:500px) {
    .navbar {
        padding: 14px 5%;
    }

    .nav-right {
        gap: 12px;
    }

    .nav-right a {
        font-size: 12px;
    }

    .hero {
        padding: 45px 6%;
    }

    .hero h1 {
        font-size: 25px;
    }

    .container {
        padding: 28px 13px 40px;
    }

    .menu-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 9px;
    }

    .menu-card {
        padding: 11px;
    }

    .menu-card h3 {
        font-size: 13px;
    }

    .price {
        font-size: 12px;
    }

    .btn-order {
        padding: 7px 9px;
        font-size: 11px;
    }

    #homeMap {
        height: 290px;
    }

    .map-section {
        padding: 14px;
    }
}
</style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar">

    <div class="logo">
        Geo<span>Order</span>
    </div>

    <div class="nav-right">
        <a href="#peta">Lokasi</a>
        <a href="#menu">Menu</a>
        <a href="keranjang.php">Keranjang</a>
    </div>

</nav>

<!-- HERO -->
<section class="hero">

    <div class="hero-content">

        <span class="hero-label">
            WARKOP KETUA BALUNIJUK
        </span>

        <h1>
            Nikmati Menu Favoritmu,<br>
            Kami Antar ke Lokasimu
        </h1>

        <p>
            Temukan berbagai pilihan makanan dan minuman favorit.
            Pesan dengan mudah melalui GeoOrder dan nikmati
            layanan pengantaran langsung ke lokasi kamu.
        </p>

        <a href="#menu" class="hero-button">
            Lihat Menu Kami
        </a>

    </div>

</section>

<main class="container">

    <!-- INFORMASI LAYANAN -->
    <div class="info-strip">

        <div class="info-item">
            <strong>Pesan Online</strong>
            <span>Pemesanan lebih mudah dan praktis.</span>
        </div>

        <div class="info-item">
            <strong>Antar ke Lokasi</strong>
            <span>Pesanan diantar langsung ke pelanggan.</span>
        </div>

        <div class="info-item">
            <strong>Jangkauan 5 KM</strong>
            <span>Layanan pengantaran sekitar Warkop Ketua.</span>
        </div>

    </div>

    <!-- PETA LOKASI WARKOP -->
    <section class="map-section" id="peta">

        <div class="map-heading">

            <h3>Lokasi Warkop Ketua</h3>

            <p>
                Lihat lokasi kami dan area jangkauan
                pengantaran hingga 5 kilometer.
            </p>

        </div>

        <div id="homeMap"></div>

        <div class="map-info">

            <div class="map-legend">
                <span class="legend-dot warkop-dot"></span>
                Lokasi Warkop Ketua
            </div>

            <div class="map-legend">
                <span class="legend-dot radius-dot"></span>
                Area jangkauan 5 km
            </div>

        </div>

    </section>

    <!-- DAFTAR MENU -->
    <section id="menu">

        <div class="menu-heading">

            <div>
                <h2>Menu Kami</h2>
                <p>Pilih makanan dan minuman favoritmu.</p>
            </div>

        </div>

        <div class="menu-search">
            <span class="menu-search-icon">⌕</span>
            <input
                type="search"
                id="menuSearch"
                placeholder="Cari menu, misalnya nasi goreng..."
                autocomplete="off"
                aria-label="Cari menu"
            >
        </div>
        <p class="search-result-info" id="searchResultInfo" aria-live="polite"></p>

        <?php if (count($menus) > 0): ?>

            <?php foreach ($kategoriMenu as $kategori => $daftarMenu): ?>

                <div class="category-section">

                    <h3 class="category-title">
                        <?= htmlspecialchars($kategori, ENT_QUOTES, 'UTF-8') ?>
                    </h3>

                    <div class="menu-grid">

                        <?php foreach ($daftarMenu as $menu): ?>

                            <div
                                class="menu-card"
                                data-menu-search="<?= htmlspecialchars(mb_strtolower($menu['nama_menu'] . ' ' . $menu['kategori'] . ' ' . ($menu['deskripsi'] ?? ''), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>"
                            >

                                <div>

                                    <div class="menu-category">
                                        <?= htmlspecialchars($menu['kategori'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>

                                    <h3>
                                        <?= htmlspecialchars($menu['nama_menu'], ENT_QUOTES, 'UTF-8') ?>
                                    </h3>

                                    <?php if (!empty($menu['deskripsi'])): ?>

                                        <p class="menu-description">
                                            <?= htmlspecialchars($menu['deskripsi'], ENT_QUOTES, 'UTF-8') ?>
                                        </p>

                                    <?php endif; ?>

                                </div>

                                <div class="menu-bottom">

                                    <span class="price">
                                        <?= rupiah($menu['harga']) ?>
                                    </span>

                                    <form action="keranjang.php" method="POST">

                                        <input
                                            type="hidden"
                                            name="id_menu"
                                            value="<?= (int)$menu['id_menu'] ?>"
                                        >

                                        <button type="submit" class="btn-order">
                                            + Pilih
                                        </button>

                                    </form>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty-menu">
                Belum ada menu yang tersedia.
            </div>

        <?php endif; ?>

    </section>

</main>

<!-- FOOTER -->
<footer>
    <p>GeoOrder &copy; 2026 - Warkop Ketua Balunijuk</p>
</footer>

<!-- Leaflet JavaScript -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

// Koordinat Warkop Ketua
const koordinatWarkop = [
    -2.0601194161089653,
    106.08501029500367
];

// Batas pengantaran 5 km
const batasPengantaran = 5000;

// Membuat peta
const homeMap = L.map("homeMap").setView(
    koordinatWarkop,
    14
);

// OpenStreetMap
L.tileLayer(
    "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
    {
        maxZoom: 19,
        attribution:
            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }
).addTo(homeMap);

// Marker Warkop Ketua
const markerWarkop = L.marker(koordinatWarkop)
    .addTo(homeMap)
    .bindPopup(
        "<strong>Warkop Ketua</strong><br>Balunijuk"
    );

// Lingkaran jangkauan pengantaran
const radiusPengantaran = L.circle(
    koordinatWarkop,
    {
        radius: batasPengantaran,
        color: "#d49b37",
        weight: 2,
        fillColor: "#e9b957",
        fillOpacity: 0.15
    }
).addTo(homeMap);

// Tampilkan seluruh area jangkauan
homeMap.fitBounds(radiusPengantaran.getBounds());

// Pencarian menu secara langsung saat pelanggan mengetik
const menuSearch = document.getElementById("menuSearch");
const searchResultInfo = document.getElementById("searchResultInfo");
const menuCards = Array.from(document.querySelectorAll(".menu-card"));
const categorySections = Array.from(document.querySelectorAll(".category-section"));

if (menuSearch) {
    menuSearch.addEventListener("input", function () {
        const keyword = this.value.trim().toLocaleLowerCase("id-ID");
        let jumlahDitemukan = 0;

        menuCards.forEach(function (card) {
            const dataMenu = (card.dataset.menuSearch || "").toLocaleLowerCase("id-ID");
            const cocok = dataMenu.includes(keyword);
            card.style.display = cocok ? "" : "none";
            if (cocok) jumlahDitemukan++;
        });

        categorySections.forEach(function (section) {
            const adaMenuTampil = Array.from(section.querySelectorAll(".menu-card"))
                .some(function (card) { return card.style.display !== "none"; });
            section.style.display = adaMenuTampil ? "" : "none";
        });

        if (keyword === "") {
            searchResultInfo.textContent = "";
        } else if (jumlahDitemukan > 0) {
            searchResultInfo.textContent = jumlahDitemukan + " menu ditemukan.";
        } else {
            searchResultInfo.textContent = "Menu tidak ditemukan. Coba kata kunci lain.";
        }
    });
}

</script>

</body>
</html>
