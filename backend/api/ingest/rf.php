<?php

# Author: Simon Gawar
# Date: 2026-10-30
require_once dirname(__DIR__, 2) . '/autoload.php';

$conn = (new Database())->connect();

$data = json_decode(
    file_get_contents("php://input"),
    true
);

try {

    $sql = "
    INSERT INTO rf_measurements
    (
        import_id,
        latitude,
        longitude,
        rsrp,
        sinr,
        recorded_at
    )
    VALUES
    (
        :import_id,
        :latitude,
        :longitude,
        :rsrp,
        :sinr,
        NOW()
    )
    ";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':import_id' => $data['import_id'],
        ':latitude' => $data['latitude'],
        ':longitude' => $data['longitude'],
        ':rsrp' => $data['rsrp'],
        ':sinr' => $data['sinr']
    ]);

    Response::success(
        'RF measurement stored successfully'
    );

} catch (Exception $e) {

    Response::error(
        $e->getMessage(),
        500
    );
}
