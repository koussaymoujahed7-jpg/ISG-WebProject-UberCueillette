<?php
require_once '../php/config.php';
requireOuvrier();
$pageTitle = 'Offres disponibles';
$activeNav = 'offres';
$basePath = '../';

$conn = getConnection();
$id = $_SESSION['user_id'];

$fruits = $conn->query("SELECT * FROM type_fruit ORDER BY libelle");
$gouvernorats = $conn->query("SELECT * FROM gouvernorat ORDER BY libelle");

// Filters
$f_fruit = intval($_GET['fruit'] ?? 0);
$f_gouv  = intval($_GET['gouv'] ?? 0);
$f_sort  = $_GET['sort'] ?? 'date';

$where = "(o.date_limite >= CURDATE() OR o.date_limite = '0000-00-00' OR o.date_limite IS NULL)";
$params = [];
$types  = "";

if ($f_fruit) {
    $where .= " AND o.id_type_fruit = ?";
    $params[] = $f_fruit; $types .= "i";
}
if ($f_gouv) {
    $where .= " AND o.id_gouvernorat = ?";
    $params[] = $f_gouv; $types .= "i";
}

$order = match($f_sort) {
    'prix_asc'  => 'o.prix_journee ASC',
    'prix_desc' => 'o.prix_journee DESC',
    default     => 'o.date_debut ASC',
};

$sql = "
    SELECT o.*, tf.libelle as fruit, g.libelle as gouvernorat, a.nom as agri_nom, a.prenom as agri_prenom,
           (SELECT COUNT(*) FROM candidature WHERE id_offre=o.id_offre AND decision='accepté') as nb_acc,
           (SELECT 1 FROM candidature WHERE id_offre=o.id_offre AND id_ouvrier=$id LIMIT 1) as deja_postule
    FROM offre o
    JOIN type_fruit tf ON o.id_type_fruit=tf.id_type_fruit
    JOIN gouvernorat g ON o.id_gouvernorat=g.id_gouvernorat
    JOIN agriculteur a ON o.id_agriculteur=a.id_agriculteur
    WHERE $where
    ORDER BY $order
";

if ($params) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $offres = $stmt->get_result();
} else {
    $offres = $conn->query($sql);
}

$msg = '';
if (isset($_GET['postule'])) $msg = 'success:Candidature envoyée avec succès !';
if (isset($_GET['exists']))  $msg = 'error:Vous avez déjà postulé à cette offre.';

include '../php/header.php';
?>

<section class="page-section">
    <div class="container">
        <h1 class="section-title">🌾 Offres de récolte disponibles</h1>
        <p class="section-sub">Trouvez et postulez aux offres qui vous correspondent</p>

        <?php if ($msg): $p=explode(':',$msg,2); ?>
        <div class="<?php echo $p[0]; ?>-banner"><?php echo htmlspecialchars($p[1]); ?></div>
        <?php endif; ?>

        <!-- Filters -->
        <form method="GET" action="">
            <div class="filter-bar">
                <div class="form-group">
                    <label>Type de fruit</label>
                    <select name="fruit" class="form-control">
                        <option value="">Tous les fruits</option>
                        <?php $fruits->data_seek(0); while ($f = $fruits->fetch_assoc()): ?>
                        <option value="<?php echo $f['id_type_fruit']; ?>" <?php echo $f_fruit==$f['id_type_fruit']?'selected':''; ?>>
                            <?php echo htmlspecialchars($f['libelle']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Gouvernorat</label>
                    <select name="gouv" class="form-control">
                        <option value="">Tous</option>
                        <?php $gouvernorats->data_seek(0); while ($g = $gouvernorats->fetch_assoc()): ?>
                        <option value="<?php echo $g['id_gouvernorat']; ?>" <?php echo $f_gouv==$g['id_gouvernorat']?'selected':''; ?>>
                            <?php echo htmlspecialchars($g['libelle']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Trier par</label>
                    <select name="sort" class="form-control">
                        <option value="date" <?php echo $f_sort==='date'?'selected':''; ?>>Date de début</option>
                        <option value="prix_asc" <?php echo $f_sort==='prix_asc'?'selected':''; ?>>Prix croissant</option>
                        <option value="prix_desc" <?php echo $f_sort==='prix_desc'?'selected':''; ?>>Prix décroissant</option>
                    </select>
                </div>
                <div class="form-group" style="display:flex;align-items:flex-end;gap:0.5rem">
                    <button type="submit" class="btn btn-primary">Filtrer</button>
                    <a href="offres_disponibles.php" class="btn btn-outline">Reset</a>
                </div>
            </div>
        </form>

        <?php if ($offres->num_rows === 0): ?>
        <div class="empty-state">
            <div class="icon">🌱</div>
            <p>Aucune offre disponible avec ces critères.</p>
        </div>
        <?php else: ?>
        <div class="offre-grid">
            <?php while ($o = $offres->fetch_assoc()):
                $full = $o['nb_acc'] >= $o['nombre_ouvriers'];
                $places = max(0, $o['nombre_ouvriers'] - $o['nb_acc']);
            ?>
            <div class="card offre-card fade-in">
                <div class="card-header">
                    <?php echo htmlspecialchars($o['fruit']); ?>
                    <span style="margin-left:auto;font-size:0.78rem;font-weight:400">
                        <?php echo $full ? '🔵 Complet' : '🟢 Ouvert'; ?>
                    </span>
                </div>
                <div class="card-body">
                    <div class="offre-info-row"><span class="label">👨‍🌾 Agriculteur</span><span class="value"><?php echo htmlspecialchars($o['agri_prenom'].' '.$o['agri_nom']); ?></span></div>
                    <div class="offre-info-row"><span class="label">📍 Gouvernorat</span><span class="value"><?php echo htmlspecialchars($o['gouvernorat']); ?></span></div>
                    <div class="offre-info-row"><span class="label">🏠 Adresse</span><span class="value"><?php echo htmlspecialchars(substr($o['adresse'],0,40)); ?></span></div>
                    <div class="offre-info-row"><span class="label">📅 Début</span><span class="value"><?php echo $o['date_debut']; ?></span></div>
                    <div class="offre-info-row"><span class="label">📅 Fin</span><span class="value"><?php echo $o['date_fin']; ?></span></div>
                    <div class="offre-info-row"><span class="label">⏰ Limite</span><span class="value"><?php echo $o['date_limite']; ?></span></div>
                    <div class="offre-info-row"><span class="label">💰 Prix/jour</span><span class="value" style="color:var(--harvest);font-weight:700"><?php echo number_format($o['prix_journee'],2); ?> DT</span></div>
                    <div class="offre-info-row"><span class="label">👥 Places</span><span class="value"><?php echo $places; ?> / <?php echo $o['nombre_ouvriers']; ?></span></div>
                </div>
                <div class="card-footer">
                    <?php if ($o['deja_postule']): ?>
                    <span style="color:var(--muted);font-size:0.85rem;padding:0.35rem 0">✓ Déjà postulé</span>
                    <?php elseif ($full): ?>
                    <span style="color:var(--muted);font-size:0.85rem;padding:0.35rem 0">Offre complète</span>
                    <?php else: ?>
                    <a href="postuler.php?id=<?php echo $o['id_offre']; ?>" class="btn btn-primary btn-sm">⚡ Postuler en 1 clic</a>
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
