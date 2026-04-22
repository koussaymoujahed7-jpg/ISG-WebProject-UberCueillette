<?php
require_once '../php/config.php';
requireOuvrier();
$pageTitle = 'Tableau de bord Ouvrier';
$activeNav = 'dash';
$basePath = '../';

$conn = getConnection();
$id = $_SESSION['user_id'];

$r = $conn->prepare("SELECT * FROM ouvrier WHERE id_ouvrier=?");
$r->bind_param("i",$id); $r->execute();
$ouv = $r->get_result()->fetch_assoc(); $r->close();

// Stats
$r = $conn->query("SELECT COUNT(*) as c FROM candidature WHERE id_ouvrier=$id");
$nbCands = $r->fetch_assoc()['c'];
$r = $conn->query("SELECT COUNT(*) as c FROM candidature WHERE id_ouvrier=$id AND decision='accepté'");
$nbAcceptes = $r->fetch_assoc()['c'];
$r = $conn->query("SELECT COALESCE(AVG(note),0) as m FROM candidature WHERE id_ouvrier=$id AND note IS NOT NULL");
$moyenne = round($r->fetch_assoc()['m'], 1);
$r = $conn->query("SELECT COALESCE(SUM(remuneration),0) as s FROM candidature WHERE id_ouvrier=$id AND remuneration IS NOT NULL");
$totalGains = $r->fetch_assoc()['s'];

// Recent available offers
$offres = $conn->query("
    SELECT o.*, tf.libelle as fruit, g.libelle as gouvernorat,
           (SELECT COUNT(*) FROM candidature WHERE id_offre=o.id_offre AND decision='accepté') as nb_acc
    FROM offre o
    JOIN type_fruit tf ON o.id_type_fruit=tf.id_type_fruit
    JOIN gouvernorat g ON o.id_gouvernorat=g.id_gouvernorat
    WHERE o.date_limite >= CURDATE()
      AND NOT EXISTS (SELECT 1 FROM candidature WHERE id_offre=o.id_offre AND id_ouvrier=$id)
    ORDER BY o.date_debut ASC LIMIT 4
");

include '../php/header.php';
?>

<section class="page-section">
    <div class="container">
        <!-- Profile header -->
        <div class="profile-header fade-in">
            <div class="profile-avatar">
                <?php if ($ouv['photo']): ?>
                <img src="data:image/jpeg;base64,<?php echo base64_encode($ouv['photo']); ?>" alt="photo">
                <?php else: ?>👷<?php endif; ?>
            </div>
            <div>
                <div class="profile-name"><?php echo htmlspecialchars($ouv['prenom'].' '.$ouv['nom']); ?></div>
                <div class="profile-meta">@<?php echo htmlspecialchars($ouv['pseudo']); ?> &nbsp;|&nbsp; <?php echo htmlspecialchars($ouv['email']); ?></div>
                <?php if ($ouv['description']): ?>
                <div style="font-size:0.85rem;opacity:0.75;margin-top:0.3rem"><?php echo htmlspecialchars(substr($ouv['description'],0,100)); ?>...</div>
                <?php endif; ?>
                <div style="margin-top:0.8rem;display:flex;gap:0.5rem;flex-wrap:wrap">
                    <a href="offres_disponibles.php" class="btn btn-primary btn-sm">🔍 Trouver des offres</a>
                    <a href="profil_ouvrier.php" class="btn btn-outline btn-sm">Modifier profil</a>
                </div>
            </div>
        </div>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;margin-bottom:2.5rem">
            <?php
            $stats = [
                ['label'=>'Candidatures','val'=>$nbCands,'icon'=>'📨','color'=>'var(--harvest)'],
                ['label'=>'Chantiers acceptés','val'=>$nbAcceptes,'icon'=>'✅','color'=>'var(--success)'],
                ['label'=>'Note moyenne','val'=>$moyenne.'/10','icon'=>'⭐','color'=>'#e8a94d'],
                ['label'=>'Gains totaux','val'=>number_format($totalGains,2).' DT','icon'=>'💰','color'=>'var(--leaf)'],
            ];
            foreach ($stats as $s): ?>
            <div class="card" style="text-align:center">
                <div class="card-body" style="padding:1.5rem">
                    <div style="font-size:1.8rem;margin-bottom:0.3rem"><?php echo $s['icon']; ?></div>
                    <div style="font-size:1.6rem;font-family:'Playfair Display',serif;font-weight:900;color:<?php echo $s['color']; ?>"><?php echo $s['val']; ?></div>
                    <div style="color:var(--muted);font-size:0.78rem"><?php echo $s['label']; ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Available offers preview -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
            <h2 class="section-title" style="margin:0">Offres disponibles</h2>
            <a href="offres_disponibles.php" class="btn btn-outline btn-sm">Voir tout →</a>
        </div>

        <?php if ($offres->num_rows === 0): ?>
        <div class="card"><div class="card-body" style="text-align:center;padding:2rem;color:var(--muted)">Aucune nouvelle offre disponible pour le moment.</div></div>
        <?php else: ?>
        <div class="offre-grid">
            <?php while ($o = $offres->fetch_assoc()): ?>
            <div class="card offre-card fade-in">
                <div class="card-header"><?php echo htmlspecialchars($o['fruit']); ?></div>
                <div class="card-body">
                    <div class="offre-info-row"><span class="label">📍 Gouvernorat</span><span class="value"><?php echo htmlspecialchars($o['gouvernorat']); ?></span></div>
                    <div class="offre-info-row"><span class="label">📅 Période</span><span class="value"><?php echo $o['date_debut'].' → '.$o['date_fin']; ?></span></div>
                    <div class="offre-info-row"><span class="label">💰 Prix/jour</span><span class="value"><?php echo number_format($o['prix_journee'],2); ?> DT</span></div>
                    <div class="offre-info-row"><span class="label">👥 Places</span><span class="value"><?php echo max(0,$o['nombre_ouvriers']-$o['nb_acc']); ?> restantes</span></div>
                </div>
                <div class="card-footer">
                    <a href="postuler.php?id=<?php echo $o['id_offre']; ?>" class="btn btn-primary btn-sm">Postuler en 1 clic</a>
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
