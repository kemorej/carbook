<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$adresse_id = $_GET['id'] ?? 0;

// Récupération de l'adresse
$stmt = $pdo->prepare("SELECT * FROM c_adresses WHERE id = ? AND user_id = ?");
$stmt->execute([$adresse_id, $_SESSION['user_id']]);
$adresse = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$adresse) {
    header("Location: adresses.php");
    exit();
}

// Vérification si l'adresse est utilisée
$utilisation = [
    'entretiens' => 0,
    'contrats' => 0
];

// Vérification des entretiens
if ($adresse['type'] === 'garage') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM c_entretiens WHERE adresse_id = ?");
    $stmt->execute([$adresse_id]);
    $utilisation['entretiens'] = $stmt->fetchColumn();
}

// Vérification des contrats
if ($adresse['type'] === 'assureur') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM c_contrats_assurance WHERE assureur_id = ?");
    $stmt->execute([$adresse_id]);
    $utilisation['contrats'] = $stmt->fetchColumn();
}

// Récupérer les erreurs éventuelles
$errors = isset($_SESSION['errors']) ? $_SESSION['errors'] : [];
unset($_SESSION['errors']);

// Récupérer le message de succès éventuel
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
unset($_SESSION['success']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier une adresse</title>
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

        .form-group.full-width {
            flex: 1 0 100%;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }

        .form-input, .form-select, .form-textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .form-input:focus, .form-select:focus, .form-textarea:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }

        .form-input.error, .form-select.error, .form-textarea.error {
            border-color: #e74c3c;
        }

        .form-textarea {
            min-height: 120px;
            resize: vertical;
        }

        .form-actions {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
        }

        .error-message {
            color: #e74c3c;
            background-color: rgba(231, 76, 60, 0.1);
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #e74c3c;
        }

        .success-message {
            color: #27ae60;
            background-color: rgba(46, 204, 113, 0.1);
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #27ae60;
        }

        .error-list {
            list-style: none;
            padding-left: 0;
            margin-top: 10px;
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

        .field-error {
            color: #e74c3c;
            font-size: 0.85rem;
            margin-top: 5px;
            display: block;
        }

        .type-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 10px;
            font-size: 0.8rem;
            margin-left: 10px;
            text-transform: capitalize;
        }

        .type-garage {
            background-color: #3498db;
            color: white;
        }

        .type-assureur {
            background-color: #e74c3c;
            color: white;
        }

        .type-autre {
            background-color: #95a5a6;
            color: white;
        }

        .form-help {
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-top: 5px;
            display: block;
        }

        .utilisation-info {
            background-color: #fff3cd;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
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
                    <li><a href="types-garantie.php">Types de garanties</a></li>
                    <li><a href="logout.php">Déconnexion</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="form-container">
            <?php if (!empty($success)): ?>
                <div class="success-message">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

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

            <h1 class="form-title">
                Modifier une adresse
                <span class="type-badge type-<?= $adresse['type'] ?>">
                    <?= ucfirst($adresse['type']) ?>
                </span>
            </h1>

            <?php if ($utilisation['entretiens'] > 0 || $utilisation['contrats'] > 0): ?>
                <div class="utilisation-info">
                    <p><strong>Attention :</strong> Cette adresse est utilisée dans le système :</p>
                    <ul>
                        <?php if ($utilisation['entretiens'] > 0): ?>
                            <li><?= $utilisation['entretiens'] ?> entretien<?= $utilisation['entretiens'] > 1 ? 's' : '' ?></li>
                        <?php endif; ?>
                        <?php if ($utilisation['contrats'] > 0): ?>
                            <li><?= $utilisation['contrats'] ?> contrat<?= $utilisation['contrats'] > 1 ? 's' : '' ?> d'assurance</li>
                        <?php endif; ?>
                    </ul>
                    <p>Vous ne pourrez pas la supprimer tant qu'elle est utilisée.</p>
                </div>
            <?php endif; ?>

            <form action="update-adresse.php" method="post">
                <input type="hidden" name="id" value="<?= $adresse['id'] ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="nom" class="form-label">Nom <span style="color: #e74c3c;">*</span></label>
                        <input type="text" id="nom" name="nom" class="form-input <?= isset($errors['nom']) ? 'error' : '' ?>" required value="<?= htmlspecialchars($adresse['nom']) ?>">
                        <?php if (isset($errors['nom'])): ?>
                            <span class="field-error"><?= htmlspecialchars($errors['nom']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="type" class="form-label">Type <span style="color: #e74c3c;">*</span></label>
                        <select id="type" name="type" class="form-select <?= isset($errors['type']) ? 'error' : '' ?>" required>
                            <option value="garage" <?= $adresse['type'] === 'garage' ? 'selected' : '' ?>>Garage</option>
                            <option value="assureur" <?= $adresse['type'] === 'assureur' ? 'selected' : '' ?>>Assureur</option>
                            <option value="autre" <?= $adresse['type'] === 'autre' ? 'selected' : '' ?>>Autre</option>
                        </select>
                        <?php if (isset($errors['type'])): ?>
                            <span class="field-error"><?= htmlspecialchars($errors['type']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="adresse" class="form-label">Adresse <span style="color: #e74c3c;">*</span></label>
                        <input type="text" id="adresse" name="adresse" class="form-input <?= isset($errors['adresse']) ? 'error' : '' ?>" required value="<?= htmlspecialchars($adresse['adresse']) ?>">
                        <?php if (isset($errors['adresse'])): ?>
                            <span class="field-error"><?= htmlspecialchars($errors['adresse']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="ville" class="form-label">Ville <span style="color: #e74c3c;">*</span></label>
                        <input type="text" id="ville" name="ville" class="form-input <?= isset($errors['ville']) ? 'error' : '' ?>" required value="<?= htmlspecialchars($adresse['ville']) ?>">
                        <?php if (isset($errors['ville'])): ?>
                            <span class="field-error"><?= htmlspecialchars($errors['ville']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="code_postal" class="form-label">Code postal <span style="color: #e74c3c;">*</span></label>
                        <input type="text" id="code_postal" name="code_postal" class="form-input <?= isset($errors['code_postal']) ? 'error' : '' ?>" required value="<?= htmlspecialchars($adresse['code_postal']) ?>">
                        <?php if (isset($errors['code_postal'])): ?>
                            <span class="field-error"><?= htmlspecialchars($errors['code_postal']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="telephone" class="form-label">Téléphone</label>
                        <input type="tel" id="telephone" name="telephone" class="form-input <?= isset($errors['telephone']) ? 'error' : '' ?>"
                               value="<?= htmlspecialchars($adresse['telephone'] ?? '') ?>">
                        <?php if (isset($errors['telephone'])): ?>
                            <span class="field-error"><?= htmlspecialchars($errors['telephone']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" class="form-input <?= isset($errors['email']) ? 'error' : '' ?>"
                               value="<?= htmlspecialchars($adresse['email'] ?? '') ?>">
                        <?php if (isset($errors['email'])): ?>
                            <span class="field-error"><?= htmlspecialchars($errors['email']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="site_web" class="form-label">Site web</label>
                        <input type="url" id="site_web" name="site_web" class="form-input <?= isset($errors['site_web']) ? 'error' : '' ?>" placeholder="https://"
                               value="<?= htmlspecialchars($adresse['site_web'] ?? '') ?>">
                        <?php if (isset($errors['site_web'])): ?>
                            <span class="field-error"><?= htmlspecialchars($errors['site_web']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group full-width">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea id="notes" name="notes" class="form-textarea <?= isset($errors['notes']) ? 'error' : '' ?>" rows="3"><?= htmlspecialchars($adresse['notes'] ?? '') ?></textarea>
                    <?php if (isset($errors['notes'])): ?>
                        <span class="field-error"><?= htmlspecialchars($errors['notes']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn">Mettre à jour</button>
                    <a href="adresses.php" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>