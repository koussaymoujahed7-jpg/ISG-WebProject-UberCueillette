<?php
require_once '../php/config.php';
requireAgriculteur();
$pageTitle = 'Mes offres';
$activeNav = 'offres';
$basePath = '../';

$conn = getConnection();
$id = $_SESSION['user_id'];

$offres = $conn->query("
    SELECT o.*, tf.libelle as fruit, g.libelle as gouvernorat,
           (SELECT COUNT(*) FROM candidature WHERE id_offre=o.id_offre) as nb_postulants,
           (SELECT COUNT(*) FROM candidature WHERE id_offre=o.id_offre AND decision='accepté') as nb_acceptes
    FROM offre o
    JOIN type_fruit tf ON o.id_type_fruit=tf.id_type_fruit
    JOIN gouvernorat g ON o.id_gouvernorat=g.id_gouvernorat
    WHERE o.id_agriculteur=$id
    ORDER BY o.date_debut DESC
");

include '../php/header.php';
?>

<section class="page-section">
    <div class="container">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;flex-wrap:wrap;gap:1rem">
            <div>
                <h1 class="section-title">Mes offres de récolte</h1>
                <p class="section-sub" style="margin:0">Gérez vos offres publiées</p>
            </div>
            <a href="ajouter_offre.php" class="btn btn-primary">+ Nouvelle offre</a>
        </div>

        <?php if ($offres->num_rows === 0): ?>
        <div class="empty-state">
            <div class="icon">📋</div>
            <p>Vous n'avez pas encore publié d'offres.</p>
            <a href="ajouter_offre.php" class="btn btn-primary" style="margin-top:1rem">Publier ma première offre</a>
        </div>
        <?php else: ?>
        <div class="offre-grid">
            <?php while ($o = $offres->fetch_assoc()):
                $active = $o['date_limite'] >= date('Y-m-d');
                $full = $o['nb_acceptes'] >= $o['nombre_ouvriers'];
                $passed = $o['date_fin'] < date('Y-m-d');
            ?>
            <div class="card offre-card fade-in">
                <div class="card-header">
                    <?php echo htmlspecialchars($o['fruit']); ?>
                    <span style="margin-left:auto;font-size:0.78rem;font-weight:400">
                        <?php if ($passed): ?>⚫ Terminé
                        <?php elseif ($full): ?>🔵 Complet
                        <?php elseif (!$active): ?>🔴 Clôturée
                        <?php else: ?>🟢 Active<?php endif; ?>
                    </span>
                </div>
                <div class="card-body">
                    <div class="offre-info-row"><span class="label">📍 Gouvernorat</span><span class="value"><?php echo htmlspecialchars($o['gouvernorat']); ?></span></div>
                    <div class="offre-info-row"><span class="label">🏠 Adresse</span><span class="value"><?php echo htmlspecialchars($o['adresse']); ?></span></div>
                    <div class="offre-info-row"><span class="label">📅 Début</span><span class="value"><?php echo $o['date_debut']; ?></span></div>
                    <div class="offre-info-row"><span class="label">📅 Fin</span><span class="value"><?php echo $o['date_fin']; ?></span></div>
                    <div class="offre-info-row"><span class="label">⏰ Limite</span><span class="value"><?php echo $o['date_limite']; ?></span></div>
                    <div class="offre-info-row"><span class="label">💰 Prix/jour</span><span class="value"><?php echo number_format($o['prix_journee'],2); ?> DT</span></div>
                    <div class="offre-info-row"><span class="label">👥 Ouvriers</span>
                        <span class="value"><?php echo $o['nb_acceptes']; ?> / <?php echo $o['nombre_ouvriers']; ?></span>
                    </div>
                    <div class="offre-info-row"><span class="label">📨 Postulants</span><span class="value"><?php echo $o['nb_postulants']; ?></span></div>
                </div>
                <div class="card-footer">
                    <a href="liste_postulants.php?id=<?php echo $o['id_offre']; ?>" class="btn btn-primary btn-sm">👥 Postulants</a>
                    <?php if ($passed && $o['nb_acceptes'] > 0): ?>
                    <a href="evaluer_ouvriers.php?id=<?php echo $o['id_offre']; ?>" class="btn btn-outline btn-sm">⭐ Évaluer</a>
                    <?php endif; ?>
                    <?php if ($o['nb_postulants'] == 0): ?>
                    <a href="supprimer_offre.php?id=<?php echo $o['id_offre']; ?>" class="btn btn-danger btn-sm" onclick="return confirmDelete('Supprimer cette offre ?')">🗑</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php
$conn->close();
include '../php/footer.php';
?>
