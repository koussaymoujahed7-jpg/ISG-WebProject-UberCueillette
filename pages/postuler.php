<?php
require_once '../php/config.php';
requireOuvrier();

$id_offre = intval($_GET['id'] ?? 0);
if (!$id_offre) { header("Location: offres_disponibles.php"); exit(); }

$conn = getConnection();
$id_ouv = $_SESSION['user_id'];

// Check offer still valid
$stmt = $conn->prepare("SELECT id_offre, nombre_ouvriers FROM offre WHERE id_offre=? AND date_limite >= CURDATE()");
$stmt->bind_param("i", $id_offre);
$stmt->execute();
$offre = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$offre) {
    header("Location: offres_disponibles.php?expired=1");
    exit();
}

// Check already applied
$stmt = $conn->prepare("SELECT id_candidature FROM candidature WHERE id_offre=? AND id_ouvrier=?");
$stmt->bind_param("ii", $id_offre, $id_ouv);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    $stmt->close(); $conn->close();
    header("Location: offres_disponibles.php?exists=1");
    exit();
}
$stmt->close();

// Check not full
$r = $conn->query("SELECT COUNT(*) as c FROM candidature WHERE id_offre=$id_offre AND decision='accepté'");
$nbAcc = $r->fetch_assoc()['c'];
if ($nbAcc >= $offre['nombre_ouvriers']) {
    $conn->close();
    header("Location: offres_disponibles.php?full=1");
    exit();
}

// Insert candidature
$stmt = $conn->prepare("INSERT INTO candidature (id_offre, id_ouvrier, decision, date_candidature) VALUES (?, ?, 'en cours', NOW())");
$stmt->bind_param("ii", $id_offre, $id_ouv);
$stmt->execute();
$stmt->close();
$conn->close();

header("Location: offres_disponibles.php?postule=1");
exit();
?>
