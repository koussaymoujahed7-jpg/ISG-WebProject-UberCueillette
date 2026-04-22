<?php
require_once '../php/config.php';
$pageTitle = 'Connexion';
$activeNav = 'login';
$basePath = '../';

if (isLoggedIn()) {
    header("Location: " . ($_SESSION['user_type'] === 'agriculteur' ? 'dashboard_agriculteur.php' : 'dashboard_ouvrier.php'));
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pseudo = sanitize($_POST['pseudo'] ?? '');
    $password = $_POST['password'] ?? '';
    $type = $_POST['type'] ?? '';

    if ($pseudo && $password && in_array($type, ['agriculteur', 'ouvrier'])) {
        $conn = getConnection();
        $table = $type;
        $id_col = "id_$type";
        $stmt = $conn->prepare("SELECT $id_col, nom, prenom, password FROM $table WHERE pseudo = ?");
        $stmt->bind_param("s", $pseudo);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if ($row['password'] === $password) {
                $_SESSION['user_id'] = $row[$id_col];
                $_SESSION['user_type'] = $type;
                $_SESSION['user_name'] = $row['nom'] . ' ' . $row['prenom'];
                $_SESSION['pseudo'] = $pseudo;
                header("Location: dashboard_{$type}.php");
                exit();
            } else {
                $error = 'Mot de passe incorrect.';
            }
        } else {
            $error = 'Pseudo introuvable pour ce type de compte.';
        }
        $stmt->close();
        $conn->close();
    } else {
        $error = 'Veuillez remplir tous les champs.';
    }
}

include '../php/header.php';
?>

<section class="page-section">
    <div class="container">
        <div class="form-card fade-in">
            <h2>🔐 Connexion</h2>
            <p class="subtitle">Accédez à votre espace personnel</p>

            <?php if ($error): ?>
                <div class="error-banner"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="type">Type de compte</label>
                    <select name="type" id="type" class="form-control" required>
                        <option value="">-- Choisir --</option>
                        <option value="agriculteur" <?php echo (($_POST['type']??'') === 'agriculteur') ? 'selected' : ''; ?>>🌾 Agriculteur</option>
                        <option value="ouvrier" <?php echo (($_POST['type']??'') === 'ouvrier') ? 'selected' : ''; ?>>👷 Ouvrier de récolte</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="pseudo">Pseudo</label>
                    <input type="text" name="pseudo" id="pseudo" class="form-control"
                           value="<?php echo htmlspecialchars($_POST['pseudo'] ?? ''); ?>"
                           placeholder="Votre pseudo" required>
                </div>
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <div style="display:flex;gap:0.4rem;align-items:center">
                        <input type="password" name="password" id="password" class="form-control"
                               placeholder="Votre mot de passe" required>
                        <button type="button" class="toggle-pwd" style="border:none;background:none;cursor:pointer;font-size:1.2rem;padding:0 0.4rem">👁</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:0.5rem">
                    Se connecter
                </button>
            </form>

            <div style="margin-top:1.5rem;text-align:center;color:var(--muted);font-size:0.88rem">
                Pas encore inscrit ?
                <a href="inscription_agriculteur.php" style="color:var(--harvest)">Agriculteur</a> ou
                <a href="inscription_ouvrier.php" style="color:var(--harvest)">Ouvrier</a>
            </div>
        </div>
    </div>
</section>

<?php include '../php/footer.php'; ?>
