<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$vehicule_id = $_GET['id'] ?? 0;

// Récupération du véhicule
$vehicule_stmt = $pdo->prepare("
    SELECT *, DATE_FORMAT(date_premiere_immatriculation, '%Y-%m-%d') as date_premiere_immatriculation_format,
           DATE_FORMAT(date_achat, '%Y-%m-%d') as date_achat_format
    FROM c_vehicules
    WHERE id = ? AND user_id = ?
");
$vehicule_stmt->execute([$vehicule_id, $_SESSION['user_id']]);
$vehicule = $vehicule_stmt->fetch(PDO::FETCH_ASSOC);

if (!$vehicule) {
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier un véhicule</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .form-container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 25px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <nav class="nav">
                <div class="logo">Carnet Entretien</div>
                <ul class="nav-links">
                    <li><a href="dashboard.php">Véhicules</a></li>
                    <li><a href="adresses.php">Carnet d'adresses</a></li>
                    <li><a href="logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="form-container">
            <h1>Modifier un véhicule</h1>

            <?php if (isset($_SESSION['errors'])): ?>
                <div class="error">
                    <?php foreach ($_SESSION['errors'] as $error): ?>
                        <p><?= htmlspecialchars($error) ?></p>
                    <?php endforeach; ?>
                </div>
                <?php unset($_SESSION['errors']); ?>
            <?php endif; ?>

            <form action="update-vehicule.php" method="post">
                <input type="hidden" name="id" value="<?= $vehicule['id'] ?>">

                <div class="form-group">
                    <label for="marque">Marque :</label>
                    <input type="text" id="marque" name="marque" required value="<?= htmlspecialchars($vehicule['marque']) ?>">
                </div>

                <div class="form-group">
                    <label for="modele">Modèle :</label>
                    <input type="text" id="modele" name="modele" required value="<?= htmlspecialchars($vehicule['modele']) ?>">
                </div>

                <div class="form-group">
                    <label for="motorisation">Motorisation :</label>
                    <input type="text" id="motorisation" name="motorisation" required value="<?= htmlspecialchars($vehicule['motorisation']) ?>">
                </div>

                <div class="form-group">
                    <label for="immatriculation">Immatriculation :</label>
                    <input type="text" id="immatriculation" name="immatriculation" required value="<?= htmlspecialchars($vehicule['immatriculation']) ?>">
                </div>

                <div class="form-group">
                    <label for="date_premiere_immatriculation">Date de première immatriculation :</label>
                    <input type="date" id="date_premiere_immatriculation" name="date_premiere_immatriculation"
                           value="<?= $vehicule['date_premiere_immatriculation_format'] ?? '' ?>">
                </div>

                <div class="form-group">
                    <label for="date_achat">Date d'achat :</label>
                    <input type="date" id="date_achat" name="date_achat"
                           value="<?= $vehicule['date_achat_format'] ?? '' ?>">
                </div>

                <div class="form-group">
                    <label for="kilometrage_achat">Kilométrage à l'achat :</label>
                    <input type="number" id="kilometrage_achat" name="kilometrage_achat" min="0"
                           value="<?= $vehicule['kilometrage_achat'] ?? '' ?>">
                </div>

                <div class="form-group">
                    <label for="controle_technique_date">Date du dernier contrôle technique (optionnel) :</label>
                    <input type="date" id="controle_technique_date" name="controle_technique_date"
                           value="<?= $vehicule['controle_technique_date'] ? (new DateTime($vehicule['controle_technique_date']))->format('Y-m-d') : '' ?>">
                </div>

                <div class="form-group">
                    <label for="controle_technique_prochain_date">Date du prochain contrôle technique (optionnel) :</label>
                    <input type="date" id="controle_technique_prochain_date" name="controle_technique_prochain_date"
                           value="<?= $vehicule['controle_technique_prochain_date'] ? (new DateTime($vehicule['controle_technique_prochain_date']))->format('Y-m-d') : '' ?>">
                </div>

                <div class="form-actions" style="margin-top: 20px; display: flex; gap: 10px;">
                    <button type="submit" class="btn">Mettre à jour</button>
                    <a href="fiche-vehicule.php?id=<?= $vehicule['id'] ?>" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>