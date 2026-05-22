<?php
/**
 * owner_bike_image.php
 *
 * Serves a bike image blob by ImageID for authenticated owners.
 * Query: ?image_id=NN
 */

require __DIR__ . '/auth.php';
require_role(['owner','admin','officer']);

require __DIR__ . '/db_config.php';

$image_id = isset($_GET['image_id']) ? intval($_GET['image_id']) : 0;
if ($image_id <= 0) {
    http_response_code(400);
    echo 'Bad request';
    exit;
}

// Ensure the requesting user has access to the bike (owner or admin/officer allowed)
$stmt = $pdo->prepare("SELECT bi.Image, b.OwnerID FROM tblbikeimages bi JOIN tblbike b ON bi.BikeID = b.BikeID WHERE bi.ImageID = ? LIMIT 1");
$stmt->execute([$image_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

// If owner role, ensure they own this bike
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'owner') {
    if (intval($row['OwnerID']) !== intval($_SESSION['user_id'])) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
}

$imgData = $row['Image'];
if ($imgData === null) {
    http_response_code(404);
    echo 'No image';
    exit;
}

// Try to detect mime type
$info = @getimagesizefromstring($imgData);
$mime = $info['mime'] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Cache-Control: public, max-age=86400');

echo $imgData;
exit;
