<?php
require_once '../php/config.php';
requireAgriculteur();
$pageTitle = 'Tableau de bord';
$activeNav = 'dash';
$basePath = '../';

$conn = getConnection();
$id = $_SESSION['user_id'];

$r = $conn->query("SELECT * FROM agriculteur WHERE id_agriculteur = $id");
$agri = $r->fetch_assoc();

$r = $conn->query("SELECT COUNT(*) as c FROM offre WHERE id_agriculteur = $id");
$nbOffres = $r->fetch_assoc()['c'];

$r = $conn->query("SELECT COUNT(*) as c FROM offre o JOIN candidature c ON o.id_offre=c.id_offre WHERE o.id_agriculteur=$id");
$nbCandidatures = $r->fetch_assoc()['c'];

$r = $conn->query("SELECT COUNT(*) as c FROM offre WHERE id_agriculteur=$id AND date_limite >= CURDATE()");
$nbActives = $r->fetch_assoc()['c'];

// Recent offers
$offres = $conn->query("
    SELECT o.*, tf.libelle as fruit, g.libelle as gouvernorat,
           (SELECT COUNT(*) FROM candidature WHERE id_offre=o.id_offre) as nb_postulants,
           (SELECT COUNT(*) FROM candidature WHERE id_offre=o.id_offre AND decision='accepté') as nb_acceptes
    FROM offre o
    JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
    JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
    WHERE o.id_agriculteur = $id
    ORDER BY o.date_debut DESC LIMIT 5
");

$conn->close();
include '../php/header.php';
?>

<section class="page-section">
    <div class="container">
        <!-- Profile header -->
        <div class="profile-header fade-in">
            <div class="profile-avatar">🌾</div>
            <div>
                <div class="profile-name"><?php echo htmlspecialchars($agri['prenom'].' '.$agri['nom']); ?></div>
                <div class="profile-meta">📧 <?php echo htmlspecialchars($agri['email']); ?> &nbsp;|&nbsp; 📍 <?php echo htmlspecialchars($agri['adresse']); ?></div>
                <div style="margin-top:0.8rem;display:flex;gap:0.5rem;flex-wrap:wrap">
                    <a href="ajouter_offre.php" class="btn btn-primary btn-sm">+ Nouvelle offre</a>
                    <a href="profil_agriculteur.php" class="btn btn-outline btn-sm">Modifier profil</a>
                </div>
            </div>
        </div>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;margin-bottom:2.5rem">
            <?php
            $stats = [
                ['label'=>'Offres publiées','val'=>$nbOffres,'icon'=>'📋'],
                ['label'=>'Offres actives','val'=>$nbActives,'icon'=>'✅'],
                ['label'=>'Total candidatures','val'=>$nbCandidatures,'icon'=>'👥'],
            ];
            foreach ($stats as $s): ?>
            <div class="card" style="text-align:center">
                <div class="card-body" style="padding:1.5rem">
                    <div style="font-size:1.8rem;margin-bottom:0.3rem"><?php echo $s['icon']; ?></div>
                    <div style="font-size:2rem;font-family:'Playfair Display',serif;font-weight:900;color:var(--harvest)"><?php echo $s['val']; ?></div>
                    <div style="color:var(--muted);font-size:0.82rem"><?php echo $s['label']; ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Recent offers -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
            <h2 class="section-title" style="margin:0">Offres récentes</h2>
            <a href="mes_offres.php" class="btn btn-outline btn-sm">Voir tout →</a>
        </div>

        <?php if ($offres->num_rows === 0): ?>
        <div class="empty-state">
            <div class="icon">🌱</div>
            <p>Vous n'avez pas encore publié d'offres.<br><a href="ajouter_offre.php" class="btn btn-primary" style="margin-top:1rem">Publier une offre</a></p>
        </div>
        <?php else: ?>
        <div class="offre-grid">
            <?php while ($o = $offres->fetch_assoc()): ?>
            <div class="card offre-card fade-in">
                <div class="card-header">
                    <?php echo htmlspecialchars($o['fruit']); ?>
                    <span style="margin-left:auto;font-size:0.78rem;font-weight:400;opacity:0.8">
                        <?php echo $o['date_limite'] >= date('Y-m-d') ? '🟢 Active' : '🔴 Clôturée'; ?>
                    </span>
                </div>
                <div class="card-body">
                    <div class="offre-info-row"><span class="label">📍 Lieu</span><span class="value"><?php echo htmlspecialchars($o['gouvernorat']); ?></span></div>
                    <div class="offre-info-row"><span class="label">📅 Période</span><span class="value"><?php echo $o['date_debut'].' → '.$o['date_fin']; ?></span></div>
                    <div class="offre-info-row"><span class="label">💰 Prix/jour</span><span class="value"><?php echo number_format($o['prix_journee'],2); ?> DT</span></div>
                    <div class="offre-info-row"><span class="label">👥 Postulants</span><span class="value"><?php echo $o['nb_postulants']; ?> / <?php echo $o['nombre_ouvriers']; ?> acceptés: <?php echo $o['nb_acceptes']; ?></span></div>
                </div>
                <div class="card-footer">
                    <a href="liste_postulants.php?id=<?php echo $o['id_offre']; ?>" class="btn btn-primary btn-sm">Voir postulants</a>
                    <?php if ($o['nb_postulants'] == 0): ?>
                    <a href="supprimer_offre.php?id=<?php echo $o['id_offre']; ?>" class="btn btn-danger btn-sm" onclick="return confirmDelete('Supprimer cette offre ?')">Supprimer</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include '../php/footer.php'; ?>
