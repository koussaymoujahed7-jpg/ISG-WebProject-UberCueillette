<?php
require_once '../php/config.php';
requireAgriculteur();
$pageTitle = 'Ajouter une offre';
$activeNav = 'add_offre';
$basePath = '../';

$conn = getConnection();
$fruits = $conn->query("SELECT * FROM type_fruit ORDER BY libelle");
$gouvernorats = $conn->query("SELECT * FROM gouvernorat ORDER BY libelle");

$error = '';
$success = '';
$data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'id_type_fruit'   => intval($_POST['id_type_fruit'] ?? 0),
        'id_gouvernorat'  => intval($_POST['id_gouvernorat'] ?? 0),
        'adresse'         => sanitize($_POST['adresse'] ?? ''),
        'date_debut'      => $_POST['date_debut'] ?? '',
        'date_fin'        => $_POST['date_fin'] ?? '',
        'nombre_ouvriers' => intval($_POST['nombre_ouvriers'] ?? 0),
        'prix_journee'    => floatval($_POST['prix_journee'] ?? 0),
        'date_limite'     => $_POST['date_limite'] ?? '',
    ];

    if (!$data['id_type_fruit'] || !$data['id_gouvernorat']) {
        $error = 'Veuillez sélectionner le type de fruit et le gouvernorat.';
    } elseif (empty($data['adresse'])) {
        $error = "L'adresse du site est obligatoire.";
    } elseif ($data['date_fin'] < $data['date_debut']) {
        $error = 'La date de fin doit être après la date de début.';
    } elseif ($data['date_limite'] > $data['date_debut']) {
        $error = 'La date limite de candidature doit être avant ou égale à la date de début.';
    } elseif ($data['nombre_ouvriers'] < 1) {
        $error = 'Le nombre d\'ouvriers doit être au moins 1.';
    } elseif ($data['prix_journee'] <= 0) {
        $error = 'Le prix à la journée doit être positif.';
    } else {
        $id_agri = $_SESSION['user_id'];
        $stmt = $conn->prepare("INSERT INTO offre (id_type_fruit, id_gouvernorat, adresse, date_debut, date_fin, nombre_ouvriers, prix_journee, date_limite, id_agriculteur) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("iisssidsi", $data['id_type_fruit'], $data['id_gouvernorat'], $data['adresse'], $data['date_debut'], $data['date_fin'], $data['nombre_ouvriers'], $data['prix_journee'], $data['date_limite'], $id_agri);
        if ($stmt->execute()) {
            $success = 'Offre publiée avec succès !';
            $data = [];
        } else {
            $error = 'Erreur : ' . $conn->error;
        }
        $stmt->close();
    }
}

include '../php/header.php';
?>

<section class="page-section">
    <div class="container">
        <div class="form-card fade-in" style="max-width:680px">
            <h2>📋 Publier une offre de récolte</h2>
            <p class="subtitle">Remplissez les détails de votre chantier</p>

            <?php if ($error): ?><div class="error-banner"><?php echo $error; ?></div><?php endif; ?>
            <?php if ($success): ?><div class="success-banner"><?php echo $success; ?> <a href="mes_offres.php">Voir mes offres →</a></div><?php endif; ?>

            <form method="POST" action="" onsubmit="return validateOffre()">
                <div class="form-row">
                    <div class="form-group">
                        <label for="id_type_fruit">Type de fruit *</label>
                        <select name="id_type_fruit" id="id_type_fruit" class="form-control" required>
                            <option value="">-- Choisir --</option>
                            <?php $fruits->data_seek(0); while ($f = $fruits->fetch_assoc()): ?>
                            <option value="<?php echo $f['id_type_fruit']; ?>" <?php echo ($data['id_type_fruit']??0)==$f['id_type_fruit']?'selected':''; ?>>
                                <?php echo htmlspecialchars($f['libelle']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="id_gouvernorat">Gouvernorat *</label>
                        <select name="id_gouvernorat" id="id_gouvernorat" class="form-control" required>
                            <option value="">-- Choisir --</option>
                            <?php $gouvernorats->data_seek(0); while ($g = $gouvernorats->fetch_assoc()): ?>
                            <option value="<?php echo $g['id_gouvernorat']; ?>" <?php echo ($data['id_gouvernorat']??0)==$g['id_gouvernorat']?'selected':''; ?>>
                                <?php echo htmlspecialchars($g['libelle']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="adresse">Adresse du site de récolte *</label>
                    <input type="text" name="adresse" id="adresse" class="form-control" value="<?php echo htmlspecialchars($data['adresse']??''); ?>" placeholder="Ex: Route de Sfax Km 12, Nabeul" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="date_debut">Date de début *</label>
                        <input type="date" name="date_debut" id="date_debut" class="form-control" value="<?php echo $data['date_debut']??''; ?>" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="date_fin">Date de fin *</label>
                        <input type="date" name="date_fin" id="date_fin" class="form-control" value="<?php echo $data['date_fin']??''; ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="nombre_ouvriers">Nombre d'ouvriers *</label>
                        <input type="number" name="nombre_ouvriers" id="nombre_ouvriers" class="form-control" value="<?php echo $data['nombre_ouvriers']??''; ?>" min="1" placeholder="Ex: 5" required>
                    </div>
                    <div class="form-group">
                        <label for="prix_journee">Prix à la journée (DT) *</label>
                        <input type="number" name="prix_journee" id="prix_journee" class="form-control" value="<?php echo $data['prix_journee']??''; ?>" min="0.01" step="0.01" placeholder="Ex: 25.00" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="date_limite">Date limite de candidature *</label>
                    <input type="date" name="date_limite" id="date_limite" class="form-control" value="<?php echo $data['date_limite']??''; ?>" required>
                    <small style="color:var(--muted);font-size:0.78rem">Après cette date, l'offre sera automatiquement clôturée</small>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:0.5rem">
                    🌾 Publier l'offre
                </button>
            </form>
        </div>
    </div>
</section>

<?php
$conn->close();
include '../php/footer.php';
?>
