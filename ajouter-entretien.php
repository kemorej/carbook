<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$vehicule_id = $_GET['vehicule_id'] ?? 0;

// Vérification que le véhicule appartient à l'utilisateur
$vehicule_stmt = $pdo->prepare("SELECT id, marque, modele, kilometrage FROM c_vehicules WHERE id = ? AND user_id = ?");
$vehicule_stmt->execute([$vehicule_id, $_SESSION['user_id']]);
$vehicule = $vehicule_stmt->fetch(PDO::FETCH_ASSOC);

if (!$vehicule) {
    header("Location: dashboard.php");
    exit();
}

// Récupérer les garages
$garages_stmt = $pdo->prepare("SELECT id, nom FROM c_adresses WHERE user_id = ? AND type = 'garage'");
$garages_stmt->execute([$_SESSION['user_id']]);
$garages = $garages_stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer le dernier kilométrage enregistré
$dernier_entretien_stmt = $pdo->prepare("
    SELECT kilometrage, date
    FROM c_entretiens
    WHERE vehicule_id = ?
    ORDER BY date DESC
    LIMIT 1
");
$dernier_entretien_stmt->execute([$vehicule_id]);
$dernier_entretien = $dernier_entretien_stmt->fetch(PDO::FETCH_ASSOC);

// Calculer le kilométrage suggéré (dernier kilométrage + 1 si disponible, sinon kilométrage actuel du véhicule)
$suggested_kilometrage = $dernier_entretien ? $dernier_entretien['kilometrage'] + 1 : $vehicule['kilometrage'];

// Récupérer les données du formulaire en cas de retour après erreur
$form_data = isset($_SESSION['form_data']) ? $_SESSION['form_data'] : [];
unset($_SESSION['form_data']);

// Récupérer les erreurs éventuelles
$errors = isset($_SESSION['errors']) ? $_SESSION['errors'] : [];
unset($_SESSION['errors']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un entretien</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .form-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .form-title {
            text-align: center;
            margin-bottom: 30px;
            color: #2c3e50;
        }

        .form-row {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 15px;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }

        .form-input, .form-select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .form-input:focus, .form-select:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }

        .form-help {
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-top: 5px;
            display: block;
        }

        .error-message {
            color: #e74c3c;
            background-color: rgba(231, 76, 60, 0.1);
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #e74c3c;
        }

        .error-list {
            list-style: none;
            padding-left: 0;
        }

        .error-list li {
            margin-bottom: 5px;
            padding-left: 20px;
            position: relative;
        }

        .error-list li:before {
            content: "•";
            color: #e74c3c;
            position: absolute;
            left: 0;
        }

        .form-actions {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
        }

        .vehicule-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .kilometrage-info {
            margin-top: 20px;
            padding: 15px;
            background: #f0f8ff;
            border-radius: 5px;
            border-left: 4px solid #3498db;
        }

        @media (max-width: 768px) {
            .form-container {
                padding: 20px;
            }

            .form-row {
                flex-direction: column;
                gap: 0;
            }

            .form-group {
                margin-bottom: 15px;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                margin-bottom: 10px;
            }

            .vehicule-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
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
            <h1 class="form-title">Ajouter un entretien pour <?= htmlspecialchars($vehicule['marque'] . ' ' . $vehicule['modele']) ?></h1>

            <div class="vehicule-info">
                <div>
                    <strong>Immatriculation:</strong> <?= htmlspecialchars($vehicule['immatriculation'] ?? '') ?><br>
                    <strong>Kilométrage actuel:</strong> <?= number_format($vehicule['kilometrage'], 0, ',', ' ') ?> km
                </div>
                <?php if ($dernier_entretien): ?>
                    <div>
                        <strong>Dernier entretien:</strong> <?= number_format($dernier_entretien['kilometrage'], 0, ',', ' ') ?> km
                        le <?= (new DateTime($dernier_entretien['date']))->format('d/m/Y') ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="error-message">
                    <p><strong>Erreur(s) dans le formulaire :</strong></p>
                    <ul class="error-list">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="traitement-entretien.php" method="post">
                <input type="hidden" name="vehicule_id" value="<?= $vehicule_id ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="date" class="form-label">Date <span style="color: #e74c3c;">*</span></label>
                        <input type="date" id="date" name="date" class="form-input" required
                               value="<?= isset($form_data['date']) ? $form_data['date'] : date('Y-m-d') ?>">
                    </div>

                    <div class="form-group">
                        <label for="objet" class="form-label">Objet <span style="color: #e74c3c;">*</span></label>
                        <input type="text" id="objet" name="objet" class="form-input" required
                               value="<?= isset($form_data['objet']) ? htmlspecialchars($form_data['objet']) : '' ?>">
                        <span class="form-help">Ex: Vidange, Freins, Contrôle technique, Révision</span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="adresse_id" class="form-label">Garage</label>
                    <select id="adresse_id" name="adresse_id" class="form-select">
                        <option value="">-- Sélectionnez un garage --</option>
                        <?php foreach ($garages as $garage): ?>
                            <option value="<?= $garage['id'] ?>" <?= (isset($form_data['adresse_id']) && $form_data['adresse_id'] == $garage['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($garage['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-help">
                        <a href="ajouter-adresse.php?type=garage" style="color: #3498db;">+ Ajouter un nouveau garage</a>
                    </span>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="montant" class="form-label">Montant (€) <span style="color: #e74c3c;">*</span></label>
                        <input type="number" id="montant" name="montant" class="form-input" step="0.01" min="0" required
                               value="<?= isset($form_data['montant']) ? $form_data['montant'] : '' ?>">
                    </div>

                    <div class="form-group">
                        <label for="kilometrage" class="form-label">Kilométrage (km) <span style="color: #e74c3c;">*</span></label>
                        <input type="number" id="kilometrage" name="kilometrage" class="form-input" min="0" required
                               value="<?= isset($form_data['kilometrage']) ? $form_data['kilometrage'] : $suggested_kilometrage ?>">
                        <span class="form-help">
                            Kilométrage actuel du véhicule: <?= number_format($vehicule['kilometrage'], 0, ',', ' ') ?> km<br>
                            <?php if ($dernier_entretien): ?>
                                Dernier kilométrage enregistré: <?= number_format($dernier_entretien['kilometrage'], 0, ',', ' ') ?> km
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="facture_url" class="form-label">URL de la facture (optionnel)</label>
                    <input type="url" id="facture_url" name="facture_url" class="form-input" placeholder="https://exemple.com/facture.pdf"
                           value="<?= isset($form_data['facture_url']) ? htmlspecialchars($form_data['facture_url']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="notes" class="form-label">Notes (optionnel)</label>
                    <textarea id="notes" name="notes" class="form-input" rows="4" placeholder="Détails sur les travaux effectués, pièces changées, observations..."><?= isset($form_data['notes']) ? htmlspecialchars($form_data['notes']) : '' ?></textarea>
                </div>

                <div class="kilometrage-info">
                    <p><strong>Information:</strong> Le kilométrage saisi peut être différent du kilométrage actuel du véhicule.
                    Cela permet de saisir des entretiens passés ou de corriger des erreurs de saisie.</p>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn">Enregistrer l'entretien</button>
                    <a href="entretiens.php?id=<?= $vehicule_id ?>" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Validation en temps réel du kilométrage
        document.getElementById('kilometrage').addEventListener('input', function() {
            const currentKm = <?= $vehicule['kilometrage'] ?>;
            const inputKm = parseInt(this.value);

            if (isNaN(inputKm)) {
                this.style.borderColor = '#ddd';
                return;
            }

            // On ne fait pas de contrôle strict, mais on donne un feedback visuel
            if (inputKm > currentKm) {
                this.style.borderColor = '#f39c12'; // Orange pour avertissement
            } else {
                this.style.borderColor = '#2ecc71'; // Vert si inférieur ou égal
            }
        });

        // Validation en temps réel de l'URL
        document.getElementById('facture_url').addEventListener('input', function() {
            if (this.value === '') {
                this.style.borderColor = '#ddd';
                return;
            }

            try {
                new URL(this.value);
                this.style.borderColor = '#2ecc71';
            } catch (_) {
                this.style.borderColor = '#e74c3c';
            }
        });
    </script>
</body>
</html>
