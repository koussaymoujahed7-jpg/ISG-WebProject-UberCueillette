<?php
// Serve ouvrier photo from DB as image
require_once 'config.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { http_response_code(404); exit(); }

$conn = getConnection();
$stmt = $conn->prepare("SELECT photo FROM ouvrier WHERE id_ouvrier=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

if (!$row || !$row['photo']) {
    http_response_code(404); exit();
}

header("Content-Type: image/jpeg");
header("Cache-Control: max-age=3600");
echo $row['photo'];
exit();
?>
