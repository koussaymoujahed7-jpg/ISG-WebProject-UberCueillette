<?php
require_once '../php/config.php';
requireOuvrier();
$pageTitle = 'Mes candidatures';
$activeNav = 'cands';
$basePath = '../';

$conn = getConnection();
$id = $_SESSION['user_id'];

$cands = $conn->query("
    SELECT c.*, o.adresse, o.date_debut, o.date_fin, o.prix_journee,
           tf.libelle as fruit, g.libelle as gouvernorat,
           a.nom as agri_nom, a.prenom as agri_prenom
    FROM candidature c
    JOIN offre o ON c.id_offre = o.id_offre
    JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
    JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
    JOIN agriculteur a ON o.id_agriculteur = a.id_agriculteur
    WHERE c.id_ouvrier = $id
    ORDER BY c.date_candidature DESC
");

include '../php/header.php';
?>

<section class="page-section">
    <div class="container">
        <h1 class="section-title">📨 Mes candidatures</h1>
        <p class="section-sub">Suivez l'état de vos candidatures aux offres de récolte</p>

        <?php if ($cands->num_rows === 0): ?>
        <div class="empty-state">
            <div class="icon">📋</div>
            <p>Vous n'avez pas encore postulé à une offre.</p>
            <a href="offres_disponibles.php" class="btn btn-primary" style="margin-top:1rem">Voir les offres</a>
        </div>
        <?php else: ?>

        <!-- Status summary chips -->
        <?php
        $conn2 = getConnection();
        $r = $conn2->query("SELECT decision, COUNT(*) as c FROM candidature WHERE id_ouvrier=$id GROUP BY decision");
        $summary = [];
        while ($row = $r->fetch_assoc()) $summary[$row['decision']] = $row['c'];
        $conn2->close();
        ?>
        <div style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-bottom:2rem">
            <span class="offre-badge" style="background:#fff3e0;color:#e65100;font-size:0.88rem">📨 En cours : <?php echo $summary['en cours'] ?? 0; ?></span>
            <span class="offre-badge" style="background:#e8f5e9;color:#2e7d32;font-size:0.88rem">✅ Accepté : <?php echo $summary['accepté'] ?? 0; ?></span>
            <span class="offre-badge" style="background:#ffebee;color:#c62828;font-size:0.88rem">✗ Refusé : <?php echo $summary['refusé'] ?? 0; ?></span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Fruit</th>
                        <th>Gouvernorat</th>
                        <th>Agriculteur</th>
                        <th>Période</th>
                        <th>Prix/jour</th>
                        <th>Candidaté le</th>
                        <th>Décision</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($c = $cands->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($c['fruit']); ?></strong></td>
                        <td><?php echo htmlspecialchars($c['gouvernorat']); ?></td>
                        <td><?php echo htmlspecialchars($c['agri_prenom'].' '.$c['agri_nom']); ?></td>
                        <td><?php echo $c['date_debut']; ?><br><small style="color:var(--muted)">→ <?php echo $c['date_fin']; ?></small></td>
                        <td><strong><?php echo number_format($c['prix_journee'],2); ?> DT</strong></td>
                        <td><?php echo date('d/m/Y', strtotime($c['date_candidature'])); ?></td>
                        <td>
                            <?php
                            $dec = $c['decision'];
                            if ($dec === 'accepté') echo '<span style="color:var(--success);font-weight:600">✓ Accepté</span>';
                            elseif ($dec === 'refusé') echo '<span style="color:var(--danger);font-weight:600">✗ Refusé</span>';
                            else echo '<span style="color:var(--harvest);font-weight:600">⏳ En cours</span>';
                            ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php
$conn->close();
include '../php/footer.php';
?>
