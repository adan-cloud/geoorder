
<?php
session_start();
require_once "config/database.php";

if (empty($_SESSION['keranjang'])) {
    header("Location: index.php");
    exit;
}

$total = 0;
$daftar_menu = [];

foreach ($_SESSION['keranjang'] as $id => $jumlah) {
    $stmt = $pdo->prepare("SELECT * FROM menu WHERE id_menu = ?");
    $stmt->execute([(int)$id]);
    $menu = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($menu) {
        $menu['jumlah'] = (int)$jumlah;
        $menu['subtotal'] = (float)$menu['harga'] * (int)$jumlah;
        $total += $menu['subtotal'];
        $daftar_menu[] = $menu;
    }
}

function rupiah($harga) {
    return "Rp " . number_format((float)$harga, 0, ',', '.');
}

$produkUntukWhatsApp = array_map(function ($menu) {
    return [
        'nama' => $menu['nama_menu'],
        'jumlah' => $menu['jumlah'],
        'harga' => (float)$menu['harga'],
        'subtotal' => (float)$menu['subtotal']
    ];
}, $daftar_menu);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Checkout - GeoOrder</title>

<link rel="stylesheet" href="assets/css/style.css">

<!-- Leaflet CSS -->
<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
>

<style>
.checkout-box {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
}

.checkout-box h3 {
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 7px;
    font-size: 14px;
    box-sizing: border-box;
}

.form-group textarea {
    resize: vertical;
    min-height: 85px;
}

.location-status {
    padding: 13px;
    background: #f5f1eb;
    border-radius: 7px;
    margin: 15px 0;
    font-size: 14px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.btn-location {
    background: #416b50;
    color: white;
    border: 0;
    padding: 12px 16px;
    border-radius: 7px;
    cursor: pointer;
    margin-bottom: 10px;
}

.btn-check {
    background: #5a3925;
    color: white;
    border: 0;
    padding: 13px 18px;
    border-radius: 7px;
    cursor: pointer;
    width: 100%;
    font-size: 15px;
}

.btn-check:disabled {
    background: #999;
    cursor: not-allowed;
}

.btn-whatsapp {
    width: 100%;
    padding: 13px;
    margin-top: 12px;
    background: #25D366;
    color: white;
    border: 0;
    border-radius: 8px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
    transition: .2s;
}

.btn-whatsapp:hover {
    background: #1da851;
}

.result {
    margin-top: 15px;
    padding: 15px;
    border-radius: 7px;
    display: none;
    line-height: 1.6;
}

.result.success {
    display: block;
    background: #e7f5e9;
    color: #226b32;
}

.result.error {
    display: block;
    background: #fdeaea;
    color: #a32c2c;
}

/* Peta GeoOrder */
#map {
    width: 100%;
    height: 380px;
    border-radius: 10px;
    margin: 15px 0;
    border: 1px solid #ddd;
    z-index: 1;
}

.route-info {
    padding: 13px 15px;
    margin: 12px 0;
    background: #f5f1eb;
    border-left: 4px solid #5a3925;
    border-radius: 7px;
    line-height: 1.6;
}

.route-info strong {
    display: block;
    color: #5a3925;
    font-size: 18px;
}

.map-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin: 10px 0 15px;
    font-size: 13px;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 7px;
}

.legend-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    display: inline-block;
}

.warkop-dot {
    background: #24834a;
}

.customer-dot {
    background: #2878db;
}

.radius-dot {
    width: 13px;
    height: 13px;
    border: 2px solid #d49b37;
    background: rgba(212,155,55,.2);
    border-radius: 50%;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 12px;
}

.grand-total {
    border-top: 1px solid #ddd;
    padding-top: 15px;
    font-weight: bold;
    font-size: 18px;
}

#qrisInfo {
    display: none;
    margin-top: 15px;
    padding: 18px;
    background: #f5f1ec;
    border-radius: 8px;
    line-height: 1.6;
    text-align: center;
}

.qris-image {
    display: block;
    width: 100%;
    max-width: 430px;
    height: auto;
    margin: 15px auto;
    border-radius: 8px;
    border: 1px solid #ddd;
}

.qris-total {
    font-size: 20px;
    font-weight: bold;
    color: #593a29;
    margin: 12px 0;
}

.qris-note {
    font-size: 13px;
    color: #555;
    text-align: left;
    margin-top: 12px;
}

.help-text {
    font-size: 12px;
    color: #777;
    margin-top: 8px;
    line-height: 1.5;
}

@media(max-width:600px) {
    .checkout-box {
        padding: 18px;
    }

    .summary-row {
        font-size: 14px;
    }

    #map {
        height: 320px;
    }
}
</style>
</head>

<body>

<nav class="navbar">
    <div class="logo">Geo<span>Order</span></div>
    <div>Checkout</div>
</nav>

<main class="container">

    <div class="section-title">
        <h2>Checkout Pesanan</h2>
        <p>Lengkapi informasi pengantaran pesanan kamu.</p>
    </div>

    <!-- RINGKASAN PESANAN -->
    <div class="checkout-box">
        <h3>Ringkasan Pesanan</h3>

        <?php foreach ($daftar_menu as $menu): ?>
            <div class="summary-row">
                <span>
                    <?= htmlspecialchars($menu['nama_menu'], ENT_QUOTES, 'UTF-8') ?>
                    × <?= (int)$menu['jumlah'] ?>
                </span>
                <span><?= rupiah($menu['subtotal']) ?></span>
            </div>
        <?php endforeach; ?>

        <div class="summary-row grand-total">
            <span>Total</span>
            <span><?= rupiah($total) ?></span>
        </div>
    </div>

    <form id="checkoutForm" method="POST" action="simpan_pesanan.php" enctype="multipart/form-data">

        <!-- INFORMASI PELANGGAN -->
        <div class="checkout-box">
            <h3>Informasi Pelanggan</h3>

            <div class="form-group">
                <label for="namaPelanggan">Nama Pelanggan</label>
                <input
                    type="text"
                    id="namaPelanggan"
                    name="nama_pelanggan"
                    placeholder="Masukkan nama kamu"
                    required
                >
            </div>

            <div class="form-group">
                <label for="noTelepon">Nomor Telepon</label>
                <input
                    type="tel"
                    id="noTelepon"
                    name="no_telepon"
                    placeholder="Contoh: 08xxxxxxxxxx"
                    required
                >
            </div>

            <div class="form-group">
                <label for="alamatPengantaran">
                    Alamat Pengantaran
                </label>
                <textarea
                    id="alamatPengantaran"
                    name="alamat_pengantaran"
                    placeholder="Masukkan alamat lengkap"
                    required
                ></textarea>
            </div>
        </div>

        <!-- LOKASI DAN PETA -->
        <div class="checkout-box">

            <h3>Lokasi Pengantaran</h3>

            <p>
                Ambil lokasi GPS untuk mengetahui apakah alamat kamu
                masuk dalam jangkauan pengantaran Warkop Ketua.
            </p>

            <br>

            <button
                type="button"
                class="btn-location"
                onclick="ambilLokasi()"
            >
                📍 Ambil Lokasi GPS
            </button>

            <div class="location-status" id="locationStatus">
                Lokasi belum diambil.
            </div>

            <h4>Peta Lokasi Pengantaran</h4>

            <div class="map-legend">
                <div class="legend-item">
                    <span class="legend-dot warkop-dot"></span>
                    Warkop Ketua
                </div>

                <div class="legend-item">
                    <span class="legend-dot customer-dot"></span>
                    Lokasi Pelanggan
                </div>

                <div class="legend-item">
                    <span class="legend-dot radius-dot"></span>
                    Batas 5 km
                </div>
            </div>

            <div id="map"></div>

            <div class="route-info" id="routeInfo">
                <small>Jarak perjalanan melalui jalan raya</small>
                <strong id="routeDistance">Belum tersedia</strong>
                <small id="routeDuration">Ambil lokasi pelanggan untuk melihat rute.</small>
            </div>

            <p class="help-text">
                Garis rute menunjukkan perkiraan jalur jalan raya. Jarak ini berbeda
                dari perhitungan radius 5 km yang digunakan untuk menentukan kelayakan pengantaran.
            </p>

            <p class="help-text">
                Kamu juga bisa mengeklik peta untuk menyesuaikan
                titik lokasi pengantaran.
            </p>

            <input type="hidden" name="latitude" id="latitude">
            <input type="hidden" name="longitude" id="longitude">

            <br>

            <button
                type="button"
                class="btn-check"
                id="checkButton"
                onclick="cekJangkauan()"
                disabled
            >
                Periksa Jangkauan Pengantaran
            </button>

            <div id="hasilCek" class="result"></div>

        </div>

        <!-- METODE PEMBAYARAN -->
        <div class="checkout-box">

            <h3>Metode Pembayaran</h3>

            <div class="form-group">

                <label for="metodePembayaran">
                    Pilih Pembayaran
                </label>

                <select
                    name="metode_pembayaran"
                    id="metodePembayaran"
                    required
                >
                    <option value="">-- Pilih Pembayaran --</option>
                    <option value="COD">COD - Bayar di Tempat</option>
                    <option value="QRIS">QRIS - Scan dan Bayar</option>
                </select>

                <div id="qrisInfo">

                    <strong>Scan QRIS Warkop Ketua</strong>

                    <p>
                        Gunakan aplikasi pembayaran atau mobile banking
                        yang mendukung QRIS untuk memindai kode di bawah ini.
                    </p>

                    <img
                        src="assets/images/qris-warkop-ketua.png"
                        alt="QRIS resmi Warkop Ketua"
                        class="qris-image"
                    >

                    <div>Total yang harus dibayar:</div>

                    <div class="qris-total">
                        <?= rupiah($total) ?>
                    </div>

                    <div class="form-group" id="buktiQrisGroup">
                        <label for="buktiPembayaran">
                            Unggah Screenshot Bukti Pembayaran (Opsional)
                        </label>

                        <input
                            type="file"
                            id="buktiPembayaran"
                            name="bukti_pembayaran"
                            accept="image/*"
                        >

                        <p class="help-text">
                            Jika sudah membayar, kamu boleh mengunggah bukti pembayaran.
                            Jika belum, pesanan tetap bisa dibuat dan pembayaran akan
                            menunggu sampai admin melakukan konfirmasi.
                        </p>
                    </div>

                    <div class="qris-note">

                        <strong>Petunjuk pembayaran:</strong>

                        <ol>
                            <li>
                                Scan QRIS Warkop Ketua menggunakan aplikasi pembayaran.
                            </li>
                            <li>
                                Masukkan nominal sesuai total pesanan jika aplikasi meminta nominal.
                            </li>
                            <li>
                                Selesaikan pembayaran dan simpan bukti transaksi.
                            </li>
                            <li>
                                Tekan tombol WhatsApp untuk mengirim rincian pesanan kepada admin.
                            </li>
                        </ol>

                        <strong>Catatan:</strong>
                        Status QRIS masih menunggu verifikasi admin.
                        Mengirim pesan WhatsApp bukan berarti pembayaran
                        otomatis terverifikasi.

                    </div>

                </div>
            </div>

            <button
                type="submit"
                class="btn-check"
                id="orderButton"
                disabled
            >
                Lanjutkan Pemesanan
            </button>

            <button
                type="button"
                class="btn-whatsapp"
                onclick="hubungiAdmin()"
            >
                ☎ Hubungi Admin via WhatsApp
            </button>

            <p class="help-text">
                Butuh bantuan? Hubungi admin jika mengalami kendala pembayaran atau pemesanan.
            </p>

            <p id="orderInfo" class="help-text">
                Periksa jangkauan lokasi terlebih dahulu.
            </p>

        </div>

    </form>

</main>

<footer>
    <p>GeoOrder &copy; 2026 - Warkop Ketua Balunijuk</p>
</footer>

<!-- Leaflet JavaScript -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

// ======================================
// KONFIGURASI GEOORDER
// ======================================

// Koordinat Warkop Ketua
const koordinatWarkop = [
    -2.0601194161089653,
    106.08501029500367
];

// Batas pengantaran dalam meter
const batasPengantaran = 5000;

// ======================================
// STATUS DAN DATA
// ======================================

let lokasiValid = false;
let markerPelanggan = null;
let routeLayer = null;
let routeRequestId = 0;

const daftarProduk = <?= json_encode(
    $produkUntukWhatsApp,
    JSON_UNESCAPED_UNICODE |
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP
) ?>;

const totalPesanan = <?= json_encode((float)$total) ?>;

// ======================================
// MEMBUAT PETA LEAFLET
// ======================================

const map = L.map("map").setView(koordinatWarkop, 14);

// OpenStreetMap
L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
}).addTo(map);

// Marker Warkop Ketua
const markerWarkop = L.marker(koordinatWarkop)
    .addTo(map)
    .bindPopup("<strong>Warkop Ketua</strong><br>Lokasi pusat pengantaran");

// Lingkaran radius pengantaran 5 km
const lingkaranRadius = L.circle(koordinatWarkop, {
    radius: batasPengantaran,
    color: "#d49b37",
    weight: 2,
    fillColor: "#e9b957",
    fillOpacity: 0.12
}).addTo(map);

// Tampilkan area jangkauan secara utuh
map.fitBounds(lingkaranRadius.getBounds());

// ======================================
// MENAMPILKAN LOKASI PELANGGAN
// ======================================

function tampilkanLokasiPelanggan(latitude, longitude) {

    const koordinat = [latitude, longitude];

    if (markerPelanggan) {
        markerPelanggan.setLatLng(koordinat);
    } else {
        markerPelanggan = L.marker(koordinat, {
            draggable: true
        }).addTo(map);

        markerPelanggan.bindPopup(
            "<strong>Lokasi Pengantaran Pelanggan</strong>"
        );

        // Pelanggan dapat menggeser marker
        markerPelanggan.on("dragend", function(event) {
            const posisi = event.target.getLatLng();

            aturLokasiPelanggan(
                posisi.lat,
                posisi.lng
            );
        });
    }

    markerPelanggan.openPopup();

    // Tampilkan lokasi pelanggan dan Warkop Ketua
    const group = L.featureGroup([
        markerWarkop,
        markerPelanggan
    ]);

    map.fitBounds(group.getBounds(), {
        padding: [40, 40],
        maxZoom: 16
    });

    map.invalidateSize();
}

// ======================================
// MENAMPILKAN RUTE JALAN RAYA (OSRM)
// ======================================

async function tampilkanRute(latitude, longitude) {
    const routeDistance = document.getElementById("routeDistance");
    const routeDuration = document.getElementById("routeDuration");
    const requestId = ++routeRequestId;

    routeDistance.innerText = "Menghitung rute...";
    routeDuration.innerText = "Mohon tunggu sebentar.";

    if (routeLayer) {
        map.removeLayer(routeLayer);
        routeLayer = null;
    }

    try {
        // OSRM menggunakan urutan longitude,latitude.
        const url = "https://router.project-osrm.org/route/v1/driving/" +
            koordinatWarkop[1] + "," + koordinatWarkop[0] + ";" +
            longitude + "," + latitude +
            "?overview=full&geometries=geojson";

        const response = await fetch(url);
        if (!response.ok) throw new Error("Layanan rute tidak merespons.");

        const data = await response.json();
        if (requestId !== routeRequestId) return;
        if (data.code !== "Ok" || !data.routes || !data.routes.length) {
            throw new Error("Rute tidak ditemukan.");
        }

        const route = data.routes[0];
        const jarakKm = route.distance / 1000;
        const menit = Math.round(route.duration / 60);

        routeLayer = L.geoJSON(route.geometry, {
            style: {
                color: "#2878db",
                weight: 5,
                opacity: 0.85
            }
        }).addTo(map);

        routeDistance.innerText = jarakKm.toFixed(2) + " km";
        routeDuration.innerText = "Perkiraan waktu berkendara: " + menit + " menit (tanpa data lalu lintas langsung).";

        const bounds = L.featureGroup([markerWarkop, markerPelanggan, routeLayer]).getBounds();
        map.fitBounds(bounds, { padding: [35, 35], maxZoom: 16 });
    } catch (error) {
        if (requestId !== routeRequestId) return;
        routeDistance.innerText = "Rute belum dapat ditampilkan";
        routeDuration.innerText = "Periksa koneksi internet atau coba beberapa saat lagi. Pemeriksaan batas 5 km tetap dapat digunakan.";
    }
}

// ======================================
// MENGATUR LOKASI PELANGGAN
// ======================================

function aturLokasiPelanggan(latitude, longitude) {

    document.getElementById("latitude").value = latitude;
    document.getElementById("longitude").value = longitude;

    document.getElementById("locationStatus").innerHTML =
        "Lokasi pengantaran berhasil ditentukan.<br>" +
        "Latitude: " + latitude.toFixed(7) + "<br>" +
        "Longitude: " + longitude.toFixed(7);

    document.getElementById("checkButton").disabled = false;

    // Setiap perubahan lokasi mengharuskan pemeriksaan ulang
    lokasiValid = false;

    document.getElementById("orderButton").disabled = true;

    document.getElementById("hasilCek").style.display = "none";

    document.getElementById("orderInfo").innerText =
        "Silakan periksa kembali jangkauan lokasi.";

    tampilkanLokasiPelanggan(latitude, longitude);
    tampilkanRute(latitude, longitude);
}

// ======================================
// KLIK PETA UNTUK MEMILIH LOKASI
// ======================================

map.on("click", function(event) {

    const latitude = event.latlng.lat;
    const longitude = event.latlng.lng;

    aturLokasiPelanggan(latitude, longitude);

});

// ======================================
// MENGAMBIL GPS PELANGGAN
// ======================================

function ambilLokasi() {

    const status = document.getElementById("locationStatus");

    if (!navigator.geolocation) {
        status.innerText = "Browser tidak mendukung fitur GPS.";
        return;
    }

    status.innerText = "Sedang mengambil lokasi GPS...";

    navigator.geolocation.getCurrentPosition(

        function(position) {

            const latitude = position.coords.latitude;
            const longitude = position.coords.longitude;

            aturLokasiPelanggan(latitude, longitude);

        },

        function(error) {

            if (error.code === 1) {
                status.innerText =
                    "Izin lokasi ditolak. Izinkan akses lokasi pada browser.";
            }

            else if (error.code === 2) {
                status.innerText =
                    "Lokasi tidak tersedia. Coba aktifkan GPS.";
            }

            else {
                status.innerText =
                    "Pengambilan lokasi melewati batas waktu. Coba lagi.";
            }

        },

        {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 0
        }

    );
}

// ======================================
// MEMERIKSA JANGKAUAN PENGANTARAN
// ======================================

async function cekJangkauan() {

    const latitude = document.getElementById("latitude").value;
    const longitude = document.getElementById("longitude").value;

    const hasil = document.getElementById("hasilCek");
    const button = document.getElementById("checkButton");

    if (!latitude || !longitude) {
        alert("Ambil lokasi GPS atau tentukan lokasi pada peta terlebih dahulu.");
        return;
    }

    button.disabled = true;
    button.innerText = "Memeriksa lokasi...";

    try {

        const response = await fetch("cek_jangkauan.php", {

            method: "POST",

            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },

            body: new URLSearchParams({
                latitude: latitude,
                longitude: longitude
            })

        });

        if (!response.ok) {
            throw new Error("Respons server tidak berhasil.");
        }

        const data = await response.json();

        hasil.style.display = "block";

        if (data.success) {

            hasil.className = "result success";

            hasil.innerHTML =
                "<strong>✓ Lokasi dapat dijangkau!</strong><br>" +
                "Jarak dari Warkop Ketua: " + data.jarak + " km<br>" +
                "Batas pengantaran: " + data.batas + " km";

            lokasiValid = true;

            document.getElementById("orderButton").disabled = false;

            document.getElementById("orderInfo").innerText =
                "Lokasi memenuhi jangkauan pengantaran.";

        } else {

            hasil.className = "result error";

            hasil.innerHTML =
                "<strong>✕ Lokasi di luar jangkauan.</strong><br>" +
                (data.message || "Maaf, lokasi kamu belum dapat dilayani.");

            lokasiValid = false;

            document.getElementById("orderButton").disabled = true;

            document.getElementById("orderInfo").innerText =
                "Pesanan belum bisa dilanjutkan karena lokasi di luar jangkauan.";

        }

    } catch (error) {

        hasil.style.display = "block";
        hasil.className = "result error";

        hasil.innerText =
            "Gagal memeriksa lokasi. Periksa koneksi dan coba lagi.";

        lokasiValid = false;

        document.getElementById("orderButton").disabled = true;

    } finally {

        button.disabled = false;
        button.innerText = "Periksa Jangkauan Pengantaran";

    }
}

// ======================================
// FORMAT RUPIAH
// ======================================

function formatRupiah(angka) {

    return "Rp " + Number(angka).toLocaleString("id-ID");

}

// ======================================
// MENGIRIM PESANAN KE WHATSAPP
// ======================================

function hubungiAdmin() {

    const nomorAdmin = "6283189181260";

    const nama = document
        .querySelector('[name="nama_pelanggan"]')
        .value.trim();

    const telepon = document
        .querySelector('[name="no_telepon"]')
        .value.trim();

    const alamat = document
        .querySelector('[name="alamat_pengantaran"]')
        .value.trim();

    const pembayaran = document
        .querySelector('[name="metode_pembayaran"]')
        .value;

    const latitude = document.getElementById("latitude").value;
    const longitude = document.getElementById("longitude").value;

    if (!nama || !telepon || !alamat) {
        alert("Lengkapi nama, nomor telepon, dan alamat terlebih dahulu.");
        return;
    }

    if (!pembayaran) {
        alert("Silakan pilih metode pembayaran terlebih dahulu.");
        return;
    }

    if (!latitude || !longitude) {
        alert("Ambil lokasi GPS atau tentukan lokasi pada peta terlebih dahulu.");
        return;
    }

    if (!lokasiValid) {
        alert("Periksa jangkauan pengantaran terlebih dahulu.");
        return;
    }

    let rincianProduk = "";

    daftarProduk.forEach(function(produk, index) {

        rincianProduk +=
            (index + 1) + ". " + produk.nama + "\n" +
            "   Jumlah: " + produk.jumlah + "\n" +
            "   Harga satuan: " + formatRupiah(produk.harga) + "\n" +
            "   Subtotal: " + formatRupiah(produk.subtotal) + "\n\n";

    });

    const teksHasilJarak =
        document.getElementById("hasilCek").innerText;

    const cocokJarak = teksHasilJarak.match(
        /Jarak dari Warkop Ketua:\s*([\d.,]+)\s*km/i
    );

    const jarak = cocokJarak
        ? cocokJarak[1] + " km"
        : "Tidak tersedia";

    const linkMaps =
        "https://www.google.com/maps?q=" +
        encodeURIComponent(latitude + "," + longitude);

    const adaBukti = document.getElementById("buktiPembayaran").files.length > 0;
    const statusPembayaran = pembayaran === "COD"
        ? "Belum dibayar - pembayaran dilakukan saat pesanan diterima (COD)"
        : (adaBukti
            ? "Bukti QRIS sudah dikirim, menunggu verifikasi admin"
            : "Belum dibayar - bukti QRIS belum diunggah");

    const pesan = `PESANAN BARU - GEOORDER

Halo Admin Warkop Ketua!

Saya ingin memesan produk dari Warkop Ketua. Berikut rincian pesanan saya:

DATA PELANGGAN
Nama: ${nama}
Nomor Telepon: ${telepon}

RINCIAN PRODUK
${rincianProduk}TOTAL PEMBAYARAN
${formatRupiah(totalPesanan)}

METODE DAN STATUS PEMBAYARAN
Metode: ${pembayaran}
Status: ${statusPembayaran}

INFORMASI PENGANTARAN
Alamat: ${alamat}
Latitude: ${latitude}
Longitude: ${longitude}
Lokasi Google Maps: ${linkMaps}
Jarak ke Warkop Ketua: ${jarak}

Terima kasih telah memesan di Warkop Ketua.
Mohon konfirmasi pesanan dan pengantaran saya.

Salam,
Pelanggan GeoOrder`;

    const url =
        "https://wa.me/" + nomorAdmin +
        "?text=" + encodeURIComponent(pesan);

    window.open(url, "_blank", "noopener,noreferrer");

}

// ======================================
// PILIHAN PEMBAYARAN
// ======================================

document
    .getElementById("metodePembayaran")
    .addEventListener("change", function() {

        document.getElementById("qrisInfo").style.display =
            this.value === "QRIS" ? "block" : "none";

    });

// ======================================
// TOMBOL LANJUTKAN PEMESANAN
// ======================================

document
    .getElementById("checkoutForm")
    .addEventListener("submit", function(event) {

        if (!lokasiValid) {
            event.preventDefault();
            alert("Periksa jangkauan lokasi terlebih dahulu.");
            return;
        }

        const tombol = document.getElementById("orderButton");
        tombol.disabled = true;
        tombol.innerText = "Menyimpan Pesanan...";
    });

</script>

</body>
</html>
