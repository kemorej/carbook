<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Récupérer les assureurs pour la sélection
$assureurs_stmt = $pdo->prepare("SELECT id, nom FROM c_adresses WHERE user_id = ? AND type = 'assureur'");
$assureurs_stmt->execute([$_SESSION['user_id']]);
$assureurs = $assureurs_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un véhicule</title>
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
            <h1>Ajouter un véhicule</h1>

            <?php if (isset($_SESSION['errors'])): ?>
                <div class="error">
                    <?php foreach ($_SESSION['errors'] as $error): ?>
                        <p><?= htmlspecialchars($error) ?></p>
                    <?php endforeach; ?>
                </div>
                <?php unset($_SESSION['errors']); ?>
            <?php endif; ?>

            <form action="traitement-vehicule.php" method="post">
                <div class="form-group">
                    <label for="marque">Marque :</label>
                    <input type="text" id="marque" name="marque" required value="<?= isset($_SESSION['form_data']['marque']) ? htmlspecialchars($_SESSION['form_data']['marque']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="modele">Modèle :</label>
                    <input type="text" id="modele" name="modele" required value="<?= isset($_SESSION['form_data']['modele']) ? htmlspecialchars($_SESSION['form_data']['modele']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="motorisation">Motorisation :</label>
                    <input type="text" id="motorisation" name="motorisation" required value="<?= isset($_SESSION['form_data']['motorisation']) ? htmlspecialchars($_SESSION['form_data']['motorisation']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="immatriculation">Immatriculation :</label>
                    <input type="text" id="immatriculation" name="immatriculation" required value="<?= isset($_SESSION['form_data']['immatriculation']) ? htmlspecialchars($_SESSION['form_data']['immatriculation']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="date_premiere_immatriculation">Date de première immatriculation :</label>
                    <input type="date" id="date_premiere_immatriculation" name="date_premiere_immatriculation" value="<?= isset($_SESSION['form_data']['date_premiere_immatriculation']) ? $_SESSION['form_data']['date_premiere_immatriculation'] : '' ?>">
                </div>

                <div class="form-group">
                    <label for="date_achat">Date d'achat :</label>
                    <input type="date" id="date_achat" name="date_achat" value="<?= isset($_SESSION['form_data']['date_achat']) ? $_SESSION['form_data']['date_achat'] : '' ?>">
                </div>

                <div class="form-group">
                    <label for="kilometrage_achat">Kilométrage à l'achat :</label>
                    <input type="number" id="kilometrage_achat" name="kilometrage_achat" min="0" value="<?= isset($_SESSION['form_data']['kilometrage_achat']) ? $_SESSION['form_data']['kilometrage_achat'] : '' ?>">
                </div>

                <div class="form-group">
                    <label for="controle_technique_date">Date du dernier contrôle technique (optionnel) :</label>
                    <input type="date" id="controle_technique_date" name="controle_technique_date" value="<?= isset($_SESSION['form_data']['controle_technique_date']) ? $_SESSION['form_data']['controle_technique_date'] : '' ?>">
                </div>

                <div class="form-group">
                    <label for="controle_technique_prochain_date">Date du prochain contrôle technique (optionnel) :</label>
                    <input type="date" id="controle_technique_prochain_date" name="controle_technique_prochain_date" value="<?= isset($_SESSION['form_data']['controle_technique_prochain_date']) ? $_SESSION['form_data']['controle_technique_prochain_date'] : '' ?>">
                </div>

                <?php unset($_SESSION['form_data']); ?>

                <div class="form-actions" style="margin-top: 20px; display: flex; gap: 10px;">
                    <button type="submit" class="btn">Enregistrer le véhicule</button>
                    <a href="dashboard.php" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>