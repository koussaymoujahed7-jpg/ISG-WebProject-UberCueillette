<?php
require_once '../php/config.php';
requireOuvrier();
$pageTitle = 'Mes chantiers';
$activeNav = 'chantiers';
$basePath = '../';

$conn = getConnection();
$id = $_SESSION['user_id'];

// Closed worksites where ouvrier was accepted
$chantiers = $conn->query("
    SELECT c.*, o.adresse, o.date_debut, o.date_fin, o.prix_journee, o.nombre_ouvriers,
           tf.libelle as fruit, g.libelle as gouvernorat,
           a.nom as agri_nom, a.prenom as agri_prenom
    FROM candidature c
    JOIN offre o ON c.id_offre = o.id_offre
    JOIN type_fruit tf ON o.id_type_fruit = tf.id_type_fruit
    JOIN gouvernorat g ON o.id_gouvernorat = g.id_gouvernorat
    JOIN agriculteur a ON o.id_agriculteur = a.id_agriculteur
    WHERE c.id_ouvrier = $id
      AND c.decision = 'accepté'
      AND o.date_fin < CURDATE()
    ORDER BY o.date_fin DESC
");

// Total gains
$r = $conn->query("SELECT COALESCE(SUM(c.remuneration),0) as total, COALESCE(AVG(c.note),0) as moy FROM candidature c JOIN offre o ON c.id_offre=o.id_offre WHERE c.id_ouvrier=$id AND c.decision='accepté' AND o.date_fin < CURDATE()");
$totals = $r->fetch_assoc();

include '../php/header.php';
?>

<section class="page-section">
    <div class="container">
        <h1 class="section-title">🏗 Mes chantiers clôturés</h1>
        <p class="section-sub">Historique de vos participations et évaluations reçues</p>

        <!-- Summary cards -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin-bottom:2rem">
            <div class="card" style="text-align:center">
                <div class="card-body" style="padding:1.5rem">
                    <div style="font-size:1.8rem">🏗</div>
                    <div style="font-size:2rem;font-family:'Playfair Display',serif;font-weight:900;color:var(--harvest)"><?php echo $chantiers->num_rows; ?></div>
                    <div style="color:var(--muted);font-size:0.82rem">Chantiers terminés</div>
                </div>
            </div>
            <div class="card" style="text-align:center">
                <div class="card-body" style="padding:1.5rem">
                    <div style="font-size:1.8rem">💰</div>
                    <div style="font-size:1.6rem;font-family:'Playfair Display',serif;font-weight:900;color:var(--leaf)"><?php echo number_format($totals['total'],2); ?> DT</div>
                    <div style="color:var(--muted);font-size:0.82rem">Gains totaux</div>
                </div>
            </div>
            <div class="card" style="text-align:center">
                <div class="card-body" style="padding:1.5rem">
                    <div style="font-size:1.8rem">⭐</div>
                    <div style="font-size:2rem;font-family:'Playfair Display',serif;font-weight:900;color:#e8a94d"><?php echo number_format($totals['moy'],1); ?>/10</div>
                    <div style="color:var(--muted);font-size:0.82rem">Note moyenne</div>
                </div>
            </div>
        </div>

        <?php if ($chantiers->num_rows === 0): ?>
        <div class="empty-state">
            <div class="icon">🌱</div>
            <p>Vous n'avez pas encore participé à des chantiers terminés.</p>
            <a href="offres_disponibles.php" class="btn btn-primary" style="margin-top:1rem">Chercher des offres</a>
        </div>
        <?php else: ?>

        <div style="display:flex;flex-direction:column;gap:1.2rem">
            <?php while ($ch = $chantiers->fetch_assoc()): ?>
            <div class="card fade-in">
                <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem">
                    <span><?php echo htmlspecialchars($ch['fruit']); ?> — <?php echo htmlspecialchars($ch['gouvernorat']); ?></span>
                    <span style="font-size:0.82rem;font-weight:400"><?php echo $ch['date_debut'].' → '.$ch['date_fin']; ?></span>
                </div>
                <div class="card-body">
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem">
                        <div>
                            <div style="font-size:0.8rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.04em">Agriculteur</div>
                            <div style="font-weight:500"><?php echo htmlspecialchars($ch['agri_prenom'].' '.$ch['agri_nom']); ?></div>
                        </div>
                        <div>
                            <div style="font-size:0.8rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.04em">Adresse</div>
                            <div><?php echo htmlspecialchars($ch['adresse']); ?></div>
                        </div>
                        <div>
                            <div style="font-size:0.8rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.04em">Prix à la journée</div>
                            <div style="font-weight:600;color:var(--harvest)"><?php echo number_format($ch['prix_journee'],2); ?> DT</div>
                        </div>
                        <div>
                            <div style="font-size:0.8rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.04em">Rémunération accordée</div>
                            <div style="font-weight:600;color:var(--leaf)"><?php echo $ch['remuneration'] !== null ? number_format($ch['remuneration'],2).' DT' : '<span style="color:var(--muted)">Non renseignée</span>'; ?></div>
                        </div>
                    </div>

                    <!-- Evaluation -->
                    <div style="margin-top:1.2rem;padding-top:1rem;border-top:1px solid rgba(61,43,31,0.08)">
                        <div style="font-size:0.8rem;color:var(--muted);text-transform:uppercase;letter-spacing:0.04em;margin-bottom:0.5rem">Évaluation reçue</div>
                        <?php if ($ch['note'] !== null): ?>
                        <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
                            <div>
                                <span style="font-size:1.5rem;font-weight:900;font-family:'Playfair Display',serif;color:<?php echo $ch['note'] >= 7 ? 'var(--success)' : ($ch['note'] >= 4 ? 'var(--harvest)' : 'var(--danger)'); ?>"><?php echo $ch['note']; ?>/10</span>
                            </div>
                            <div class="stars" style="font-size:1.2rem">
                                <?php
                                $stars = round($ch['note'] / 2);
                                echo str_repeat('★', $stars) . str_repeat('☆', 5 - $stars);
                                ?>
                            </div>
                        </div>
                        <?php if ($ch['commentaire']): ?>
                        <div style="margin-top:0.5rem;background:var(--cream);padding:0.75rem 1rem;border-radius:8px;border-left:3px solid var(--harvest);font-size:0.9rem;font-style:italic">
                            "<?php echo htmlspecialchars($ch['commentaire']); ?>"
                        </div>
                        <?php endif; ?>
                        <?php else: ?>
                        <span style="color:var(--muted);font-size:0.88rem">⏳ Pas encore évalué par l'agriculteur</span>
                        <?php endif; ?>
                    </div>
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
