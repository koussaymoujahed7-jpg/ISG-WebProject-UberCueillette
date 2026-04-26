<?php
require_once '../php/config.php';
$pageTitle = 'Inscription Ouvrier';
$activeNav = 'reg_ouv';
$basePath = '../';

if (isLoggedIn()) { header("Location: dashboard_ouvrier.php"); exit(); }

$error = '';
$success = '';
$data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nom'         => sanitize($_POST['nom'] ?? ''),
        'prenom'      => sanitize($_POST['prenom'] ?? ''),
        'CIN'         => sanitize($_POST['CIN'] ?? ''),
        'email'       => sanitize($_POST['email'] ?? ''),
        'description' => sanitize($_POST['description'] ?? ''),
        'pseudo'      => sanitize($_POST['pseudo'] ?? ''),
        'password'    => $_POST['password'] ?? '',
    ];

    $photoData = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg','image/png','image/gif'];
        if (!in_array($_FILES['photo']['type'], $allowed)) {
            $error = 'Format de photo invalide (JPG/PNG/GIF uniquement).';
        } elseif ($_FILES['photo']['size'] > 2*1024*1024) {
            $error = 'La photo ne doit pas dépasser 2 Mo.';
        } else {
            $photoData = file_get_contents($_FILES['photo']['tmp_name']);
        }
    }

    if (!$error) {
        if (!preg_match('/^[a-zA-Z]+$/', $data['pseudo'])) {
            $error = 'Le pseudo doit contenir uniquement des lettres.';
        } elseif (!preg_match('/^[a-zA-Z0-9]{7,}[$#]$/', $data['password'])) {
            $error = 'Le mot de passe doit avoir au moins 8 caractères (lettres/chiffres) et finir par $ ou #.';
        } elseif (!preg_match('/^\d{8}$/', $data['CIN'])) {
            $error = 'Le CIN doit être composé exactement de 8 chiffres.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Adresse email invalide.';
        } else {
            $conn = getConnection();
            $stmt = $conn->prepare("SELECT id_ouvrier FROM ouvrier WHERE pseudo = ?");
            $stmt->bind_param("s", $data['pseudo']);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $error = 'Ce pseudo est déjà utilisé.';
            } else {
                $stmt->close();
                $stmt = $conn->prepare("SELECT id_ouvrier FROM ouvrier WHERE CIN = ?");
                $stmt->bind_param("s", $data['CIN']);
                $stmt->execute();
                $stmt->store_result();
                if ($stmt->num_rows > 0) {
                    $error = 'Ce CIN est déjà utilisé.';
                } else {
                    $stmt->close();
                    $stmt = $conn->prepare("INSERT INTO ouvrier (nom, prenom, CIN, email, photo, description, pseudo, password) VALUES (?,?,?,?,?,?,?,?)");
                    $stmt->bind_param("ssssssss", $data['nom'], $data['prenom'], $data['CIN'], $data['email'], $photoData, $data['description'], $data['pseudo'], $data['password']);
                    if ($stmt->execute()) {
                        $success = 'Inscription réussie ! Vous pouvez maintenant vous connecter.';
                        $data = [];
                    } else {
                        $error = 'Erreur lors de l\'inscription : ' . $conn->error;
                    }
                }
            }
            $stmt->close();
            $conn->close();
        }
    }
}

include '../php/header.php';
?>

<section class="page-section">
    <div class="container">
        <div class="form-card fade-in" style="max-width:640px">
            <h2>👷 Inscription Ouvrier de récolte</h2>
            <p class="subtitle">Créez votre profil et trouvez des opportunités de récolte</p>

            <?php if ($error): ?><div class="error-banner"><?php echo $error; ?></div><?php endif; ?>
            <?php if ($success): ?><div class="success-banner"><?php echo $success; ?> <a href="login.php">Se connecter →</a></div><?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data" onsubmit="return validateRegister('ouvrier')">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nom">Nom *</label>
                        <input type="text" name="nom" id="nom" class="form-control" value="<?php echo htmlspecialchars($data['nom']??''); ?>" placeholder="Votre nom" required>
                    </div>
                    <div class="form-group">
                        <label for="prenom">Prénom *</label>
                        <input type="text" name="prenom" id="prenom" class="form-control" value="<?php echo htmlspecialchars($data['prenom']??''); ?>" placeholder="Votre prénom" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="CIN">CIN (8 chiffres) *</label>
                        <input type="text" name="CIN" id="CIN" class="form-control" value="<?php echo htmlspecialchars($data['CIN']??''); ?>" placeholder="12345678" maxlength="8" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($data['email']??''); ?>" placeholder="vous@email.com" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="photo">Photo d'identité (optionnel)</label>
                    <input type="file" name="photo" id="photo" class="form-control" accept="image/*">
                    <small style="color:var(--muted);font-size:0.78rem">JPG/PNG/GIF, max 2 Mo</small>
                </div>
                <div class="form-group">
                    <label for="description">Description (niveau éducatif, expérience…) *</label>
                    <textarea name="description" id="description" class="form-control" rows="3" placeholder="Décrivez votre expérience, vos compétences..." required><?php echo htmlspecialchars($data['description']??''); ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="pseudo">Pseudo (lettres uniquement) *</label>
                        <input type="text" name="pseudo" id="pseudo" class="form-control" value="<?php echo htmlspecialchars($data['pseudo']??''); ?>" placeholder="MonPseudo" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Mot de passe *</label>
                        <div style="display:flex;gap:0.4rem;align-items:center">
                            <input type="password" name="password" id="password" class="form-control" placeholder="min 8 chars + $ ou #" required>
                            <button type="button" class="toggle-pwd" style="border:none;background:none;cursor:pointer;font-size:1.2rem;padding:0 0.4rem">👁</button>
                        </div>
                        <small style="color:var(--muted);font-size:0.78rem">Au moins 8 lettres/chiffres, finit par $ ou #</small>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:0.5rem">
                    Créer mon compte ouvrier
                </button>
            </form>

            <div style="margin-top:1.5rem;text-align:center;color:var(--muted);font-size:0.88rem">
                Déjà inscrit ? <a href="login.php" style="color:var(--harvest)">Se connecter</a>
            </div>
        </div>
    </div>
</section>

<?php include '../php/footer.php'; ?>
