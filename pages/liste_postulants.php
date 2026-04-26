<?php
require_once '../php/config.php';
requireAgriculteur();
$pageTitle = 'Postulants';
$activeNav = 'offres';
$basePath = '../';

$id_offre = intval($_GET['id'] ?? 0);
if (!$id_offre) { header("Location: mes_offres.php"); exit(); }

$conn = getConnection();
$id_agri = $_SESSION['user_id'];

// Verify ownership
$stmt = $conn->prepare("SELECT o.*, tf.libelle as fruit, g.libelle as gouvernorat FROM offre o JOIN type_fruit tf ON o.id_type_fruit=tf.id_type_fruit JOIN gouvernorat g ON o.id_gouvernorat=g.id_gouvernorat WHERE o.id_offre=? AND o.id_agriculteur=?");
$stmt->bind_param("ii", $id_offre, $id_agri);
$stmt->execute();
$offre = $stmt->get_result()->fetch_assoc();
if (!$offre) { header("Location: mes_offres.php"); exit(); }
$stmt->close();

$msg = '';
// Handle accept/refuse action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $id_cand = intval($_POST['id_candidature']);
    $action = $_POST['action'];

    if (in_array($action, ['accepté','refusé'])) {
        // Count accepted
        $r = $conn->query("SELECT COUNT(*) as c FROM candidature WHERE id_offre=$id_offre AND decision='accepté'");
        $nbAcceptes = $r->fetch_assoc()['c'];

        if ($action === 'accepté' && $nbAcceptes >= $offre['nombre_ouvriers']) {
            $msg = "error:Nombre maximum d'ouvriers atteint. L'offre est complète.";
        } else {
            $stmt = $conn->prepare("UPDATE candidature SET decision=? WHERE id_candidature=? AND id_offre=?");
            $stmt->bind_param("sii", $action, $id_cand, $id_offre);
            $stmt->execute();
            $stmt->close();
            $msg = "success:Décision enregistrée.";
        }
    }
}

// Get postulants
$postulants = $conn->query("
    SELECT c.*, ov.nom, ov.prenom, ov.photo, ov.description,
           COALESCE((SELECT AVG(note) FROM candidature WHERE id_ouvrier=ov.id_ouvrier AND note IS NOT NULL),0) as moyenne,
           (SELECT COUNT(*) FROM candidature WHERE id_ouvrier=ov.id_ouvrier AND decision='accepté') as nb_chantiers
    FROM candidature c
    JOIN ouvrier ov ON c.id_ouvrier=ov.id_ouvrier
    WHERE c.id_offre=$id_offre
    ORDER BY c.date_candidature DESC
");

$nbAcceptes = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM candidature WHERE id_offre=$id_offre AND decision='accepté'");
$nbAcceptes = $r->fetch_assoc()['c'];

include '../php/header.php';
?>

<section class="page-section">
    <div class="container">
        <!-- Offer summary -->
        <div class="card fade-in" style="margin-bottom:2rem">
            <div class="card-header">
                📋 <?php echo htmlspecialchars($offre['fruit']); ?> — <?php echo htmlspecialchars($offre['gouvernorat']); ?>
                <span style="margin-left:auto;font-size:0.82rem;font-weight:400"><?php echo $offre['date_debut'].' → '.$offre['date_fin']; ?></span>
            </div>
            <div class="card-body" style="display:flex;gap:2rem;flex-wrap:wrap">
                <div><span style="color:var(--muted);font-size:0.82rem">Prix/jour</span><br><strong><?php echo number_format($offre['prix_journee'],2); ?> DT</strong></div>
                <div><span style="color:var(--muted);font-size:0.82rem">Ouvriers demandés</span><br><strong><?php echo $offre['nombre_ouvriers']; ?></strong></div>
                <div><span style="color:var(--muted);font-size:0.82rem">Acceptés</span><br><strong style="color:var(--success)"><?php echo $nbAcceptes; ?></strong></div>
                <div><span style="color:var(--muted);font-size:0.82rem">Places restantes</span><br><strong style="color:var(--harvest)"><?php echo max(0, $offre['nombre_ouvriers'] - $nbAcceptes); ?></strong></div>
            </div>
        </div>

        <?php if ($msg):
            $parts = explode(':', $msg, 2);
            $type = $parts[0]; $text = $parts[1];
        ?>
        <div class="<?php echo $type; ?>-banner"><?php echo htmlspecialchars($text); ?></div>
        <?php endif; ?>

        <h2 class="section-title">Candidats (<?php echo $postulants->num_rows; ?>)</h2>

        <?php if ($postulants->num_rows === 0): ?>
        <div class="empty-state"><div class="icon">👥</div><p>Aucun candidat pour cette offre.</p></div>
        <?php else: ?>
        <?php while ($p = $postulants->fetch_assoc()): ?>
        <div class="postulant-card fade-in">
            <div class="postulant-avatar">
                <?php if ($p['photo']): ?>
                <img src="data:image/jpeg;base64,<?php echo base64_encode($p['photo']); ?>" alt="photo">
                <?php else: ?>👷<?php endif; ?>
            </div>
            <div class="postulant-info">
                <div class="postulant-name"><?php echo htmlspecialchars($p['prenom'].' '.$p['nom']); ?></div>
                <div class="postulant-meta">
                    ⭐ Moyenne: <?php echo number_format($p['moyenne'],1); ?>/10 &nbsp;|&nbsp;
                    🏗 <?php echo $p['nb_chantiers']; ?> chantier(s) &nbsp;|&nbsp;
                    📅 Candidaté le <?php echo date('d/m/Y', strtotime($p['date_candidature'])); ?>
                </div>
                <?php if ($p['description']): ?>
                <div style="font-size:0.82rem;color:var(--muted);margin-top:0.2rem"><?php echo htmlspecialchars(substr($p['description'],0,120)); ?>...</div>
                <?php endif; ?>
                <!-- Comments from past chantiers -->
                <?php
                $conn2 = getConnection();
                $comments = $conn2->query("SELECT c.commentaire, c.note, a.nom as agri_nom FROM candidature c JOIN offre o ON c.id_offre=o.id_offre JOIN agriculteur a ON o.id_agriculteur=a.id_agriculteur WHERE c.id_ouvrier={$p['id_ouvrier']} AND c.commentaire IS NOT NULL ORDER BY c.date_candidature DESC LIMIT 3");
                if ($comments->num_rows > 0): ?>
                <div style="margin-top:0.5rem;font-size:0.8rem">
                    <?php while ($cm = $comments->fetch_assoc()): ?>
                    <span style="background:#fff3e0;padding:0.15rem 0.5rem;border-radius:4px;margin-right:0.4rem">"<?php echo htmlspecialchars($cm['commentaire']); ?>" — <?php echo htmlspecialchars($cm['agri_nom']); ?> (<?php echo $cm['note']; ?>/10)</span>
                    <?php endwhile; ?>
                </div>
                <?php endif;
                $conn2->close(); ?>
            </div>
            <div class="postulant-actions">
                <?php
                $dec = $p['decision'] ?: 'en cours';
                if ($dec === 'en cours'): ?>
                <form method="POST" style="display:flex;gap:0.4rem">
                    <input type="hidden" name="id_candidature" value="<?php echo $p['id_candidature']; ?>">
                    <button type="submit" name="action" value="accepté" class="btn btn-success btn-sm">✓ Accepter</button>
                    <button type="submit" name="action" value="refusé" class="btn btn-danger btn-sm">✗ Refuser</button>
                </form>
                <?php elseif ($dec === 'accepté'): ?>
                <span style="color:var(--success);font-weight:600;font-size:0.85rem">✓ Accepté</span>
                <form method="POST">
                    <input type="hidden" name="id_candidature" value="<?php echo $p['id_candidature']; ?>">
                    <button type="submit" name="action" value="refusé" class="btn btn-danger btn-sm">Annuler</button>
                </form>
                <?php else: ?>
                <span style="color:var(--danger);font-weight:600;font-size:0.85rem">✗ Refusé</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
        <?php endif; ?>
    </div>
</section>

<?php
$conn->close();
include '../php/footer.php';
?>
