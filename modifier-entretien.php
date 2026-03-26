<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$entretien_id = $_GET['id'] ?? 0;

// Récupération de l'entretien
$stmt = $pdo->prepare("
    SELECT e.*, v.marque, v.modele
    FROM c_entretiens e
    JOIN c_vehicules v ON e.vehicule_id = v.id
    WHERE e.id = ? AND v.user_id = ?
");
$stmt->execute([$entretien_id, $_SESSION['user_id']]);
$entretien = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$entretien) {
    header("Location: dashboard.php");
    exit();
}

// Récupérer les garages
$garages_stmt = $pdo->prepare("SELECT id, nom FROM c_adresses WHERE user_id = ? AND type = 'garage'");
$garages_stmt->execute([$_SESSION['user_id']]);
$garages = $garages_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier un entretien</title>
    <link rel="stylesheet" href="css/style.css">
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
        <h1>Modifier un entretien pour <?= htmlspecialchars($entretien['marque'] . ' ' . $entretien['modele']) ?></h1>

        <form action="update-entretien.php" method="post">
            <input type="hidden" name="id" value="<?= $entretien['id'] ?>">
            <input type="hidden" name="vehicule_id" value="<?= $entretien['vehicule_id'] ?>">

            <div class="form-group">
                <label for="date">Date :</label>
                <input type="date" id="date" name="date" value="<?= $entretien['date'] ?>" required>
            </div>

            <div class="form-group">
                <label for="objet">Objet :</label>
                <input type="text" id="objet" name="objet" value="<?= htmlspecialchars($entretien['objet']) ?>" required>
            </div>

			<div class="form-group">
				<label for="adresse_id">Garage :</label>
				<select id="adresse_id" name="adresse_id">
					<option value="">-- Sélectionnez un garage --</option>
					<?php foreach ($garages as $garage): ?>
						<option value="<?= $garage['id'] ?>" <?= $entretien['adresse_id'] == $garage['id'] ? 'selected' : '' ?>>
							<?= htmlspecialchars($garage['nom']) ?>
						</option>
					<?php endforeach; ?>
				</select>
				<small><a href="ajouter-adresse.php?type=garage">+ Ajouter un nouveau garage</a></small>
			</div>

            <div class="form-group">
                <label for="montant">Montant (€) :</label>
                <input type="number" id="montant" name="montant" step="0.01" min="0" value="<?= $entretien['montant'] ?>" required>
            </div>

            <div class="form-group">
                <label for="kilometrage">Kilométrage (km) :</label>
                <input type="number" id="kilometrage" name="kilometrage" min="0" value="<?= $entretien['kilometrage'] ?>" required>
            </div>

            <div class="form-group">
                <label for="facture_url">URL de la facture (optionnel) :</label>
                <input type="url" id="facture_url" name="facture_url" value="<?= htmlspecialchars($entretien['facture_url'] ?? '') ?>" placeholder="https://exemple.com/facture.pdf">
            </div>

            <div class="form-group">
                <label for="notes">Notes (optionnel) :</label>
                <textarea id="notes" name="notes" rows="4" placeholder="Détails sur les travaux effectués..."><?= htmlspecialchars($entretien['notes'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn">Mettre à jour</button>
                <a href="entretiens.php?id=<?= $entretien['vehicule_id'] ?>" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
</body>
</html>
