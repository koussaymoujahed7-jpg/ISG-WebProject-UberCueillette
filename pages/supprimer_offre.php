<?php
require_once '../php/config.php';
requireAgriculteur();

$id_offre = intval($_GET['id'] ?? 0);
if (!$id_offre) { header("Location: mes_offres.php"); exit(); }

$conn = getConnection();
$id_agri = $_SESSION['user_id'];

// Check ownership and no applicants
$stmt = $conn->prepare("SELECT o.id_offre FROM offre o LEFT JOIN candidature c ON o.id_offre=c.id_offre WHERE o.id_offre=? AND o.id_agriculteur=? GROUP BY o.id_offre HAVING COUNT(c.id_candidature)=0");
$stmt->bind_param("ii", $id_offre, $id_agri);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $stmt2 = $conn->prepare("DELETE FROM offre WHERE id_offre=?");
    $stmt2->bind_param("i", $id_offre);
    $stmt2->execute();
    $stmt2->close();
}
$stmt->close();
$conn->close();

header("Location: mes_offres.php");
exit();
?>
