<?php
require_once 'php/config.php';
$pageTitle = 'Accueil';
$activeNav = 'home';
$basePath = '';

if (isLoggedIn()) {
    if ($_SESSION['user_type'] === 'agriculteur') {
        header("Location: pages/dashboard_agriculteur.php"); exit();
    } else {
        header("Location: pages/dashboard_ouvrier.php"); exit();
    }
}

$conn = getConnection();
$stats = [];
$r = $conn->query("SELECT COUNT(*) as c FROM agriculteur");
$stats['agriculteurs'] = $r->fetch_assoc()['c'];
$r = $conn->query("SELECT COUNT(*) as c FROM ouvrier");
$stats['ouvriers'] = $r->fetch_assoc()['c'];
$r = $conn->query("SELECT COUNT(*) as c FROM offre WHERE date_limite >= CURDATE()");
$stats['offres'] = $r->fetch_assoc()['c'];
$conn->close();

include 'php/header.php';
?>

<section class="hero">
    <div class="hero-content fade-in">
        <h1>Connecter <em>agriculteurs</em> et ouvriers pour la récolte</h1>
        <p>Publiez ou trouvez des offres de récolte d'olives, agrumes, tomates et bien plus — rapidement et simplement.</p>
        <div class="hero-btns">
            <a href="pages/inscription_agriculteur.php" class="btn btn-primary">🌾 Je suis agriculteur</a>
            <a href="pages/inscription_ouvrier.php" class="btn btn-secondary">👷 Je suis ouvrier</a>
            <a href="pages/login.php" class="btn btn-secondary">Connexion</a>
        </div>
    </div>
</section>

<section class="page-section">
    <div class="container">
        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1.5rem;margin-bottom:3rem;">
            <div class="card" style="text-align:center;">
                <div class="card-body">
                    <div style="font-size:2.5rem;font-family:'Playfair Display',serif;font-weight:900;color:var(--harvest)"><?php echo $stats['agriculteurs']; ?></div>
                    <div style="color:var(--muted);font-size:0.9rem;margin-top:0.3rem">Agriculteurs inscrits</div>
                </div>
            </div>
            <div class="card" style="text-align:center;">
                <div class="card-body">
                    <div style="font-size:2.5rem;font-family:'Playfair Display',serif;font-weight:900;color:var(--harvest)"><?php echo $stats['ouvriers']; ?></div>
                    <div style="color:var(--muted);font-size:0.9rem;margin-top:0.3rem">Ouvriers inscrits</div>
                </div>
            </div>
            <div class="card" style="text-align:center;">
                <div class="card-body">
                    <div style="font-size:2.5rem;font-family:'Playfair Display',serif;font-weight:900;color:var(--harvest)"><?php echo $stats['offres']; ?></div>
                    <div style="color:var(--muted);font-size:0.9rem;margin-top:0.3rem">Offres actives</div>
                </div>
            </div>
        </div>

        <!-- How it works -->
        <h2 class="section-title">Comment ça marche ?</h2>
        <p class="section-sub">Simple, rapide, efficace</p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1.5rem;">
            <div class="card fade-in">
                <div class="card-body" style="text-align:center;padding:2rem">
                    <div style="font-size:2.5rem;margin-bottom:1rem">📝</div>
                    <h3 style="font-family:'Playfair Display',serif;margin-bottom:0.5rem">1. Inscription</h3>
                    <p style="color:var(--muted);font-size:0.9rem">Créez votre compte en tant qu'agriculteur ou ouvrier en quelques minutes.</p>
                </div>
            </div>
            <div class="card fade-in">
                <div class="card-body" style="text-align:center;padding:2rem">
                    <div style="font-size:2.5rem;margin-bottom:1rem">📋</div>
                    <h3 style="font-family:'Playfair Display',serif;margin-bottom:0.5rem">2. Publication / Recherche</h3>
                    <p style="color:var(--muted);font-size:0.9rem">Publiez vos offres de récolte ou parcourez les opportunités disponibles.</p>
                </div>
            </div>
            <div class="card fade-in">
                <div class="card-body" style="text-align:center;padding:2rem">
                    <div style="font-size:2.5rem;margin-bottom:1rem">🤝</div>
                    <h3 style="font-family:'Playfair Display',serif;margin-bottom:0.5rem">3. Mise en relation</h3>
                    <p style="color:var(--muted);font-size:0.9rem">Postulez en un clic ou acceptez des candidatures. C'est aussi simple que ça.</p>
                </div>
            </div>
            <div class="card fade-in">
                <div class="card-body" style="text-align:center;padding:2rem">
                    <div style="font-size:2.5rem;margin-bottom:1rem">⭐</div>
                    <h3 style="font-family:'Playfair Display',serif;margin-bottom:0.5rem">4. Évaluation</h3>
                    <p style="color:var(--muted);font-size:0.9rem">Après la récolte, notez et commentez pour construire la confiance.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'php/footer.php'; ?>
