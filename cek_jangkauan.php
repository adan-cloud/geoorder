
<?php

header("Content-Type: application/json");

require_once "config/database.php";

try {

    $latitude = filter_var(
        $_POST['latitude'] ?? null,
        FILTER_VALIDATE_FLOAT
    );

    $longitude = filter_var(
        $_POST['longitude'] ?? null,
        FILTER_VALIDATE_FLOAT
    );

    if ($latitude === false || $longitude === false ||
        $latitude === null || $longitude === null ||
        $latitude < -90 || $latitude > 90 ||
        $longitude < -180 || $longitude > 180) {

        throw new Exception("Koordinat lokasi tidak valid.");
    }

    // Mengambil lokasi dan batas pengantaran Warkop Ketua
    $stmt = $pdo->query("
        SELECT
            ST_X(lokasi) AS longitude_warkop,
            ST_Y(lokasi) AS latitude_warkop,
            batas_pengantaran
        FROM warkop
        LIMIT 1
    ");

    $warkop = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$warkop) {
        throw new Exception("Data lokasi warkop belum tersedia.");
    }

    // Menghitung jarak dalam meter
    $sql = "
        SELECT ST_Distance_Sphere(
            ST_GeomFromText(
                CONCAT(
                    'POINT(',
                    :longitude, ' ',
                    :latitude,
                    ')'
                )
            ),
            ST_GeomFromText(
                CONCAT(
                    'POINT(',
                    :longitude_warkop, ' ',
                    :latitude_warkop,
                    ')'
                )
            )
        ) AS jarak_meter
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':longitude' => $longitude,
        ':latitude' => $latitude,
        ':longitude_warkop' => $warkop['longitude_warkop'],
        ':latitude_warkop' => $warkop['latitude_warkop']
    ]);

    $hasil = $stmt->fetch(PDO::FETCH_ASSOC);

    $jarak = (float)$hasil['jarak_meter'] / 1000;
    $batas = (float)$warkop['batas_pengantaran'];

    if ($jarak <= $batas) {

        echo json_encode([
            "success" => true,
            "jarak" => round($jarak, 2),
            "batas" => $batas
        ]);

    } else {

        echo json_encode([
            "success" => false,
            "jarak" => round($jarak, 2),
            "batas" => $batas,
            "message" => "Jarak kamu melebihi batas pengantaran Warkop Ketua."
        ]);
    }

} catch (Exception $e) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
