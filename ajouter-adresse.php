<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Déterminer le type par défaut si spécifié dans l'URL
$default_type = isset($_GET['type']) && in_array($_GET['type'], ['garage', 'assureur', 'autre']) ? $_GET['type'] : 'garage';

// Récupérer les données du formulaire en cas d'erreur
$form_data = isset($_SESSION['form_data']) ? $_SESSION['form_data'] : [];
unset($_SESSION['form_data']);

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
    <title>Ajouter une adresse - Carnet d'Entretien</title>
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

        .form-input.error {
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

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
        }

        .alert-success {
            color: #155724;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
        }

        .error-message {
            color: #721c24;
            margin-bottom: 10px;
        }

        .form-help {
            font-size: 0.85rem;
            color: #7f8c8d;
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
                <div class="alert alert-success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <div class="error-message">
                        <strong>Erreur(s) dans le formulaire :</strong>
                    </div>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= is_array($error) ? implode('<br>', array_map('htmlspecialchars', $error)) : htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <h1 class="form-title">
                Ajouter une adresse
                <span class="type-badge type-<?= $default_type ?>">
                    <?= ucfirst($default_type) ?>
                </span>
            </h1>

            <form action="traitement-adresse.php" method="post">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nom" class="form-label">Nom <span style="color: #e74c3c;">*</span></label>
                        <input type="text" id="nom" name="nom" class="form-input" required
                               value="<?= isset($form_data['nom']) ? htmlspecialchars($form_data['nom']) : '' ?>">
                        <span class="form-help">Nom de l'entreprise ou du contact (ex: "Garage Dupont", "AXA Assurances")</span>
                    </div>

                    <div class="form-group">
                        <label for="type" class="form-label">Type <span style="color: #e74c3c;">*</span></label>
                        <select id="type" name="type" class="form-select" required>
                            <option value="garage" <?= $default_type === 'garage' ? 'selected' : '' ?>>Garage</option>
                            <option value="assureur" <?= $default_type === 'assureur' ? 'selected' : '' ?>>Assureur</option>
                            <option value="autre" <?= $default_type === 'autre' ? 'selected' : '' ?>>Autre</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="adresse" class="form-label">Adresse <span style="color: #e74c3c;">*</span></label>
                        <input type="text" id="adresse" name="adresse" class="form-input" required
                               value="<?= isset($form_data['adresse']) ? htmlspecialchars($form_data['adresse']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label for="ville" class="form-label">Ville <span style="color: #e74c3c;">*</span></label>
                        <input type="text" id="ville" name="ville" class="form-input" required
                               value="<?= isset($form_data['ville']) ? htmlspecialchars($form_data['ville']) : '' ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="code_postal" class="form-label">Code postal <span style="color: #e74c3c;">*</span></label>
                        <input type="text" id="code_postal" name="code_postal" class="form-input" required
                               value="<?= isset($form_data['code_postal']) ? htmlspecialchars($form_data['code_postal']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label for="telephone" class="form-label">Téléphone</label>
                        <input type="tel" id="telephone" name="telephone" class="form-input"
                               value="<?= isset($form_data['telephone']) ? htmlspecialchars($form_data['telephone']) : '' ?>">
                        <span class="form-help">Format: 0123456789 ou +33123456789 (sans espaces ni caractères spéciaux)</span>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" class="form-input"
                               value="<?= isset($form_data['email']) ? htmlspecialchars($form_data['email']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label for="site_web" class="form-label">Site web</label>
                        <input type="url" id="site_web" name="site_web" class="form-input" placeholder="https://"
                               value="<?= isset($form_data['site_web']) ? htmlspecialchars($form_data['site_web']) : '' ?>">
                    </div>
                </div>

                <div class="form-group full-width">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea id="notes" name="notes" class="form-textarea" rows="4" placeholder="Informations supplémentaires..."><?= isset($form_data['notes']) ? htmlspecialchars($form_data['notes']) : '' ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn">Enregistrer l'adresse</button>
                    <a href="adresses.php" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Gestion dynamique du badge de type
        document.getElementById('type').addEventListener('change', function() {
            const type = this.value;
            const badge = document.querySelector('.type-badge');
            badge.className = 'type-badge type-' + type;
            badge.textContent = type.charAt(0).toUpperCase() + type.slice(1);
        });
    </script>
</body>
</html>