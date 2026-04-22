<?php
require_once '../php/config.php';
requireOuvrier();
$pageTitle = 'Mon profil';
$activeNav = 'profil';
$basePath = '../';

$conn = getConnection();
$id = $_SESSION['user_id'];

$r = $conn->prepare("SELECT * FROM ouvrier WHERE id_ouvrier=?");
$r->bind_param("i",$id); $r->execute();
$ouv = $r->get_result()->fetch_assoc(); $r->close();

// Stats
$r = $conn->query("SELECT COALESCE(AVG(note),0) as moy, COUNT(note) as nb FROM candidature WHERE id_ouvrier=$id AND note IS NOT NULL");
$stats = $r->fetch_assoc();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom         = sanitize($_POST['nom'] ?? '');
    $prenom      = sanitize($_POST['prenom'] ?? '');
    $email       = sanitize($_POST['email'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $newpwd      = $_POST['password'] ?? '';

    $photoData = null;
    $updatePhoto = false;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg','image/png','image/gif'];
        if (!in_array($_FILES['photo']['type'], $allowed)) {
            $msg = 'error:Format de photo invalide.';
        } elseif ($_FILES['photo']['size'] > 2*1024*1024) {
            $msg = 'error:Photo trop grande (max 2 Mo).';
        } else {
            $photoData = file_get_contents($_FILES['photo']['tmp_name']);
            $updatePhoto = true;
        }
    }

    if (!$msg) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg = 'error:Email invalide.';
        } elseif ($newpwd !== '' && !preg_match('/^[a-zA-Z0-9]{7,}[$#]$/', $newpwd)) {
            $msg = 'error:Mot de passe invalide (min 8 chars lettres/chiffres + $ ou #).';
        } else {
            if ($updatePhoto) {
                if ($newpwd !== '') {
                    $stmt = $conn->prepare("UPDATE ouvrier SET nom=?,prenom=?,email=?,description=?,photo=?,password=? WHERE id_ouvrier=?");
                    $stmt->bind_param("ssssbsi", $nom,$prenom,$email,$description,$photoData,$newpwd,$id);
                } else {
                    $stmt = $conn->prepare("UPDATE ouvrier SET nom=?,prenom=?,email=?,description=?,photo=? WHERE id_ouvrier=?");
                    $stmt->bind_param("ssssbi", $nom,$prenom,$email,$description,$photoData,$id);
                }
            } else {
                if ($newpwd !== '') {
                    $stmt = $conn->prepare("UPDATE ouvrier SET nom=?,prenom=?,email=?,description=?,password=? WHERE id_ouvrier=?");
                    $stmt->bind_param("sssssi", $nom,$prenom,$email,$description,$newpwd,$id);
                } else {
                    $stmt = $conn->prepare("UPDATE ouvrier SET nom=?,prenom=?,email=?,description=? WHERE id_ouvrier=?");
                    $stmt->bind_param("ssssi", $nom,$prenom,$email,$description,$id);
                }
            }
            $stmt->execute(); $stmt->close();
            $msg = 'success:Profil mis à jour avec succès.';

            // Refresh
            $r = $conn->prepare("SELECT * FROM ouvrier WHERE id_ouvrier=?");
            $r->bind_param("i",$id); $r->execute();
            $ouv = $r->get_result()->fetch_assoc(); $r->close();
        }
    }
}

$conn->close();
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
                <div class="profile-meta">@<?php echo htmlspecialchars($ouv['pseudo']); ?> &nbsp;|&nbsp; 📧 <?php echo htmlspecialchars($ouv['email']); ?></div>
                <div style="margin-top:0.5rem;display:flex;gap:1.5rem">
                    <span style="font-size:0.88rem;color:rgba(250,246,239,0.8)">⭐ Moyenne : <strong><?php echo number_format($stats['moy'],1); ?>/10</strong></span>
                    <span style="font-size:0.88rem;color:rgba(250,246,239,0.8)">🏗 Évaluations : <strong><?php echo $stats['nb']; ?></strong></span>
                </div>
            </div>
        </div>

        <div class="form-card fade-in" style="max-width:640px;margin-top:2rem">
            <h2>Modifier mon profil</h2>
            <p class="subtitle">Laissez le mot de passe vide pour ne pas le changer</p>

            <?php if ($msg): $p=explode(':',$msg,2); ?>
            <div class="<?php echo $p[0]; ?>-banner"><?php echo htmlspecialchars($p[1]); ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label>Nom</label>
                        <input type="text" name="nom" class="form-control" value="<?php echo htmlspecialchars($ouv['nom']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Prénom</label>
                        <input type="text" name="prenom" class="form-control" value="<?php echo htmlspecialchars($ouv['prenom']); ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($ouv['email']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Photo d'identité</label>
                    <?php if ($ouv['photo']): ?>
                    <div style="margin-bottom:0.5rem">
                        <img src="data:image/jpeg;base64,<?php echo base64_encode($ouv['photo']); ?>"
                             style="width:60px;height:60px;border-radius:50%;object-fit:cover;border:2px solid var(--harvest)">
                        <small style="color:var(--muted);margin-left:0.5rem">Photo actuelle</small>
                    </div>
                    <?php endif; ?>
                    <input type="file" name="photo" class="form-control" accept="image/*">
                    <small style="color:var(--muted);font-size:0.78rem">JPG/PNG/GIF, max 2 Mo. Laisser vide pour conserver la photo actuelle.</small>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Niveau éducatif, expérience..."><?php echo htmlspecialchars($ouv['description'] ?? ''); ?></textarea>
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
