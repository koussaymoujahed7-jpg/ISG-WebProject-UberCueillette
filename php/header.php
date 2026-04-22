<?php
// php/header.php - called from any page, pass $pageTitle and $activeNav
$pageTitle = $pageTitle ?? 'Uber-Cueillette';
$activeNav = $activeNav ?? '';
$basePath = $basePath ?? '../';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> – Uber-Cueillette</title>
    <link rel="stylesheet" href="<?php echo $basePath; ?>css/style.css">
</head>
<body>

<nav class="navbar">
    <a href="<?php echo $basePath; ?>index.php" class="navbar-brand">🌿 Uber-<span>Cueillette</span></a>
    <ul class="navbar-nav">
        <?php if (!isLoggedIn()): ?>
            <li><a href="<?php echo $basePath; ?>index.php" class="<?php echo $activeNav==='home'?'active':''; ?>">Accueil</a></li>
            <li><a href="<?php echo $basePath; ?>pages/inscription_agriculteur.php" class="<?php echo $activeNav==='reg_agri'?'active':''; ?>">S'inscrire Agriculteur</a></li>
            <li><a href="<?php echo $basePath; ?>pages/inscription_ouvrier.php" class="<?php echo $activeNav==='reg_ouv'?'active':''; ?>">S'inscrire Ouvrier</a></li>
            <li><a href="<?php echo $basePath; ?>pages/login.php" class="<?php echo $activeNav==='login'?'active':''; ?>">Connexion</a></li>
        <?php elseif ($_SESSION['user_type'] === 'agriculteur'): ?>
            <li><a href="<?php echo $basePath; ?>pages/dashboard_agriculteur.php" class="<?php echo $activeNav==='dash'?'active':''; ?>">Tableau de bord</a></li>
            <li><a href="<?php echo $basePath; ?>pages/mes_offres.php" class="<?php echo $activeNav==='offres'?'active':''; ?>">Mes offres</a></li>
            <li><a href="<?php echo $basePath; ?>pages/ajouter_offre.php" class="<?php echo $activeNav==='add_offre'?'active':''; ?>">+ Offre</a></li>
            <li><a href="<?php echo $basePath; ?>pages/profil_agriculteur.php" class="<?php echo $activeNav==='profil'?'active':''; ?>">Mon profil</a></li>
            <li><a href="<?php echo $basePath; ?>php/logout.php" class="btn-logout">Déconnexion</a></li>
        <?php elseif ($_SESSION['user_type'] === 'ouvrier'): ?>
            <li><a href="<?php echo $basePath; ?>pages/dashboard_ouvrier.php" class="<?php echo $activeNav==='dash'?'active':''; ?>">Tableau de bord</a></li>
            <li><a href="<?php echo $basePath; ?>pages/offres_disponibles.php" class="<?php echo $activeNav==='offres'?'active':''; ?>">Offres</a></li>
            <li><a href="<?php echo $basePath; ?>pages/mes_candidatures.php" class="<?php echo $activeNav==='cands'?'active':''; ?>">Mes candidatures</a></li>
            <li><a href="<?php echo $basePath; ?>pages/mes_chantiers.php" class="<?php echo $activeNav==='chantiers'?'active':''; ?>">Mes chantiers</a></li>
            <li><a href="<?php echo $basePath; ?>pages/profil_ouvrier.php" class="<?php echo $activeNav==='profil'?'active':''; ?>">Mon profil</a></li>
            <li><a href="<?php echo $basePath; ?>php/logout.php" class="btn-logout">Déconnexion</a></li>
        <?php endif; ?>
    </ul>
</nav>
