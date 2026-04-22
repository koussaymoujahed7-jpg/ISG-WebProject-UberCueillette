<?php
require_once '../php/config.php';
requireAgriculteur();
$pageTitle = 'Mon profil';
$activeNav = 'profil';
$basePath = '../';

$conn = getConnection();
$id = $_SESSION['user_id'];

$r = $conn->prepare("SELECT * FROM agriculteur WHERE id_agriculteur=?");
$r->bind_param("i", $id);
$r->execute();
$agri = $r->get_result()->fetch_assoc();
$r->close();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom     = sanitize($_POST['nom'] ?? '');
    $prenom  = sanitize($_POST['prenom'] ?? '');
    $email   = sanitize($_POST['email'] ?? '');
    $adresse = sanitize($_POST['adresse'] ?? '');
    $newpwd  = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = 'error:Email invalide.';
    } else {
        if ($newpwd !== '') {
            if (!preg_match('/^[a-zA-Z0-9]{7,}[$#]$/', $newpwd)) {
                $msg = 'error:Mot de passe invalide (min 8 chars lettres/chiffres + $ ou #).';
            } else {
                $stmt = $conn->prepare("UPDATE agriculteur SET nom=?,prenom=?,email=?,adresse=?,password=? WHERE id_agriculteur=?");
                $stmt->bind_param("sssssi", $nom,$prenom,$email,$adresse,$newpwd,$id);
                $stmt->execute(); $stmt->close();
                $msg = 'success:Profil mis à jour.';
            }
        } else {
            $stmt = $conn->prepare("UPDATE agriculteur SET nom=?,prenom=?,email=?,adresse=? WHERE id_agriculteur=?");
            $stmt->bind_param("ssssi", $nom,$prenom,$email,$adresse,$id);
            $stmt->execute(); $stmt->close();
            $msg = 'success:Profil mis à jour.';
        }
        // Refresh
        $r = $conn->prepare("SELECT * FROM agriculteur WHERE id_agriculteur=?");
        $r->bind_param("i",$id); $r->execute();
        $agri = $r->get_result()->fetch_assoc(); $r->close();
    }
}
$conn->close();
include '../php/header.php';
?>

<section class="page-section">
    <div class="container">
        <div class="profile-header fade-in">
            <div class="profile-avatar">🌾</div>
            <div>
                <div class="profile-name"><?php echo htmlspecialchars($agri['prenom'].' '.$agri['nom']); ?></div>
                <div class="profile-meta">@<?php echo htmlspecialchars($agri['pseudo']); ?> &nbsp;|&nbsp; <?php echo htmlspecialchars($agri['email']); ?></div>
            </div>
        </div>

        <div class="form-card fade-in" style="max-width:640px;margin-top:2rem">
            <h2>Modifier mon profil</h2>
            <p class="subtitle">Laissez le mot de passe vide pour ne pas le changer</p>

            <?php if ($msg): $p=explode(':',$msg,2); ?>
            <div class="<?php echo $p[0]; ?>-banner"><?php echo htmlspecialchars($p[1]); ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Nom</label>
                        <input type="text" name="nom" class="form-control" value="<?php echo htmlspecialchars($agri['nom']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Prénom</label>
                        <input type="text" name="prenom" class="form-control" value="<?php echo htmlspecialchars($agri['prenom']); ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($agri['email']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Adresse personnelle</label>
                    <input type="text" name="adresse" class="form-control" value="<?php echo htmlspecialchars($agri['adresse']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Nouveau mot de passe (optionnel)</label>
                    <div style="display:flex;gap:0.4rem;align-items:center">
                        <input type="password" name="password" id="password" class="form-control" placeholder="Laisser vide = inchangé">
                        <button type="button" class="toggle-pwd" style="border:none;background:none;cursor:pointer;font-size:1.2rem;padding:0 0.4rem">👁</button>
                    </div>
                    <small style="color:var(--muted);font-size:0.78rem">Au moins 8 lettres/chiffres, finit par $ ou #</small>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">💾 Sauvegarder</button>
            </form>
        </div>
    </div>
</section>

<?php include '../php/footer.php'; ?>
