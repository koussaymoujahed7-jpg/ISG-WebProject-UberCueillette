<?php
require_once '../php/config.php';
requireAgriculteur();
$pageTitle = 'Évaluer les ouvriers';
$activeNav = 'offres';
$basePath = '../';

$id_offre = intval($_GET['id'] ?? 0);
if (!$id_offre) { header("Location: mes_offres.php"); exit(); }

$conn = getConnection();
$id_agri = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT o.*, tf.libelle as fruit FROM offre o JOIN type_fruit tf ON o.id_type_fruit=tf.id_type_fruit WHERE o.id_offre=? AND o.id_agriculteur=?");
$stmt->bind_param("ii", $id_offre, $id_agri);
$stmt->execute();
$offre = $stmt->get_result()->fetch_assoc();
if (!$offre) { header("Location: mes_offres.php"); exit(); }
$stmt->close();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_cand = intval($_POST['id_candidature']);
    $note = intval($_POST['note'] ?? -1);
    $commentaire = sanitize($_POST['commentaire'] ?? '');
    $remuneration = floatval($_POST['remuneration'] ?? 0);

    if ($note < 0 || $note > 10) {
        $msg = 'error:La note doit être entre 0 et 10.';
    } else {
        $stmt = $conn->prepare("UPDATE candidature SET note=?, commentaire=?, remuneration=? WHERE id_candidature=? AND id_offre=?");
        $stmt->bind_param("isdii", $note, $commentaire, $remuneration, $id_cand, $id_offre);
        $stmt->execute();
        $stmt->close();
        $msg = 'success:Évaluation enregistrée.';
    }
}

$ouvriers = $conn->query("
    SELECT c.*, ov.nom, ov.prenom, ov.photo
    FROM candidature c
    JOIN ouvrier ov ON c.id_ouvrier=ov.id_ouvrier
    WHERE c.id_offre=$id_offre AND c.decision='accepté'
    ORDER BY ov.nom
");

include '../php/header.php';
?>

<section class="page-section">
    <div class="container" style="max-width:800px">
        <div style="margin-bottom:2rem">
            <a href="mes_offres.php" style="color:var(--muted);font-size:0.88rem">← Retour aux offres</a>
        </div>

        <h1 class="section-title">⭐ Évaluer les ouvriers</h1>
        <p class="section-sub">Chantier : <?php echo htmlspecialchars($offre['fruit']); ?> — <?php echo $offre['date_debut'].' → '.$offre['date_fin']; ?></p>

        <?php if ($msg):
            $parts = explode(':', $msg, 2); ?>
        <div class="<?php echo $parts[0]; ?>-banner"><?php echo htmlspecialchars($parts[1]); ?></div>
        <?php endif; ?>

        <?php if ($ouvriers->num_rows === 0): ?>
        <div class="empty-state"><div class="icon">👥</div><p>Aucun ouvrier accepté pour ce chantier.</p></div>
        <?php else: ?>

        <?php while ($o = $ouvriers->fetch_assoc()): ?>
        <div class="card fade-in" style="margin-bottom:1.5rem">
            <div class="card-body">
                <div style="display:flex;align-items:center;gap:1rem;margin-bottom:1.2rem">
                    <div class="postulant-avatar">
                        <?php if ($o['photo']): ?>
                        <img src="data:image/jpeg;base64,<?php echo base64_encode($o['photo']); ?>" alt="">
                        <?php else: ?>👷<?php endif; ?>
                    </div>
                    <div>
                        <div style="font-weight:600;font-size:1rem"><?php echo htmlspecialchars($o['prenom'].' '.$o['nom']); ?></div>
                        <?php if ($o['note'] !== null): ?>
                        <div style="color:var(--muted);font-size:0.82rem">Déjà évalué : <?php echo $o['note']; ?>/10</div>
                        <?php endif; ?>
                    </div>
                </div>

                <form method="POST" onsubmit="return validateEvaluation()">
                    <input type="hidden" name="id_candidature" value="<?php echo $o['id_candidature']; ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="note_<?php echo $o['id_candidature']; ?>">Note (0–10) *</label>
                            <input type="number" name="note" id="note_<?php echo $o['id_candidature']; ?>" id="note"
                                   class="form-control" value="<?php echo $o['note'] ?? ''; ?>"
                                   min="0" max="10" step="1" required>
                        </div>
                        <div class="form-group">
                            <label>Rémunération accordée (DT)</label>
                            <input type="number" name="remuneration" class="form-control"
                                   value="<?php echo $o['remuneration'] ?? ''; ?>"
                                   min="0" step="0.01" placeholder="0.00">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Commentaire</label>
                        <textarea name="commentaire" class="form-control" rows="2"
                                  placeholder="Qualité du travail, ponctualité..."><?php echo htmlspecialchars($o['commentaire'] ?? ''); ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">💾 Enregistrer l'évaluation</button>
                </form>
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
