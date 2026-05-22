<?php

/**
 * identify-bike.php
 *
 * Sends an uploaded bike image to an external recognition API (Visua)
 * and returns a normalized JSON response containing brand/model/type info.
 * This script resizes images server-side as a fallback before uploading.
 */

header("Content-Type: application/json");

// Your Visua API key
$apiKey = "YOUR_VISUA_API_KEY";

// Visua endpoint
$endpoint = "https://api.visua.com/v2/recognition";

if (!isset($_FILES['bikeImage'])) {
    echo json_encode(["error" => "No image uploaded"]);
    exit;
}


// Temporary uploaded file
$tmpFile = $_FILES['bikeImage']['tmp_name'];

// Server-side compression fallback
$imgData = file_get_contents($tmpFile);
$src = imagecreatefromstring($imgData);

if ($src) {
    $width = imagesx($src);
    $height = imagesy($src);

    $newWidth = 1200;
    $newHeight = intval(($height / $width) * 1200);

    $tmp = imagecreatetruecolor($newWidth, $newHeight);
    imagecopyresampled($tmp, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

    $compressedPath = sys_get_temp_dir() . "/compressed_" . uniqid() . ".jpg";
    imagejpeg($tmp, $compressedPath, 70);

    $tmpFile = $compressedPath; // override with compressed version
}

// Prepare cURL request
$curl = curl_init();

curl_setopt_array($curl, [
    CURLOPT_URL => $endpoint,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "x-api-key: $apiKey"
    ],
    CURLOPT_POSTFIELDS => [
        "image" => new CURLFILE($tmpFile),
        "mode" => "fast" // ⚡ Use Visua's faster model
    ],
    CURLOPT_TIMEOUT => 12,          // Prevent long stalls
    CURLOPT_CONNECTTIMEOUT => 5,    // Faster failover
]);

$response = curl_exec($curl);
$error = curl_error($curl);
curl_close($curl);

// Handle cURL failure
if ($error || !$response) {
    echo json_encode(["error" => "API request failed"]);
    exit;
}

$result = json_decode($response, true);

// Handle missing data
if (!isset($result["data"])) {
    echo json_encode(["error" => "No bike detected"]);
    exit;
}

$data = $result["data"];

// Return clean JSON for the review panel
echo json_encode([
    "brand" => $data["brand"] ?? "",
    "model" => $data["model"] ?? "",
    "type" => $data["type"] ?? "",
    "colour" => $data["colour"] ?? "",
    "wheel_size" => $data["wheel_size"] ?? "",
    "gears" => $data["gears"] ?? "",
    "brake_type" => $data["brake_type"] ?? "",
    "suspension" => $data["suspension"] ?? "",
    "confidence" => $data["confidence"] ?? 0
]);
