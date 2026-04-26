<?php
require_once '../php/config.php';
$pageTitle = 'Inscription Agriculteur';
$activeNav = 'reg_agri';
$basePath = '../';

if (isLoggedIn()) { header("Location: dashboard_agriculteur.php"); exit(); }

$error = '';
$success = '';
$data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nom'     => sanitize($_POST['nom'] ?? ''),
        'prenom'  => sanitize($_POST['prenom'] ?? ''),
        'CIN'     => sanitize($_POST['CIN'] ?? ''),
        'email'   => sanitize($_POST['email'] ?? ''),
        'adresse' => sanitize($_POST['adresse'] ?? ''),
        'pseudo'  => sanitize($_POST['pseudo'] ?? ''),
        'password'=> $_POST['password'] ?? '',
    ];

    // Server-side validation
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
        // Check pseudo unique
        $stmt = $conn->prepare("SELECT id_agriculteur FROM agriculteur WHERE pseudo = ?");
        $stmt->bind_param("s", $data['pseudo']);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = 'Ce pseudo est déjà utilisé.';
        } else {
            $stmt->close();
            $stmt = $conn->prepare("SELECT id_agriculteur FROM agriculteur WHERE CIN = ?");
            $stmt->bind_param("s", $data['CIN']);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $error = 'Ce CIN est déjà utilisé.';
            } else {
                $stmt->close();
                $stmt = $conn->prepare("INSERT INTO agriculteur (nom, prenom, CIN, email, adresse, pseudo, password) VALUES (?,?,?,?,?,?,?)");
                $stmt->bind_param("sssssss", $data['nom'], $data['prenom'], $data['CIN'], $data['email'], $data['adresse'], $data['pseudo'], $data['password']);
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

include '../php/header.php';
?>

<section class="page-section">
    <div class="container">
        <div class="form-card fade-in" style="max-width:640px">
            <h2>🌾 Inscription Agriculteur</h2>
            <p class="subtitle">Créez votre compte et publiez vos offres de récolte</p>

            <?php if ($error): ?><div class="error-banner"><?php echo $error; ?></div><?php endif; ?>
            <?php if ($success): ?><div class="success-banner"><?php echo $success; ?> <a href="login.php">Se connecter →</a></div><?php endif; ?>

            <form method="POST" action="" onsubmit="return validateRegister('agriculteur')">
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
                    <label for="adresse">Adresse personnelle *</label>
                    <input type="text" name="adresse" id="adresse" class="form-control" value="<?php echo htmlspecialchars($data['adresse']??''); ?>" placeholder="Votre adresse complète" required>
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
                    Créer mon compte agriculteur
                </button>
            </form>

            <div style="margin-top:1.5rem;text-align:center;color:var(--muted);font-size:0.88rem">
                Déjà inscrit ? <a href="login.php" style="color:var(--harvest)">Se connecter</a>
            </div>
        </div>
    </div>
</section>

<?php include '../php/footer.php'; ?>
