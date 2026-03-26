<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$contrat_id = $_GET['id'] ?? 0;

// Récupération du contrat
$stmt = $pdo->prepare("
    SELECT c.*, v.id as vehicule_id, v.marque, v.modele
    FROM c_contrats_assurance c
    JOIN c_vehicules v ON c.vehicule_id = v.id
    WHERE c.id = ? AND v.user_id = ?
");
$stmt->execute([$contrat_id, $_SESSION['user_id']]);
$contrat = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$contrat) {
    header("Location: dashboard.php");
    exit();
}

// Récupérer les assureurs
$assureurs_stmt = $pdo->prepare("SELECT id, nom FROM c_adresses WHERE user_id = ? AND type = 'assureur'");
$assureurs_stmt->execute([$_SESSION['user_id']]);
$assureurs = $assureurs_stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les types de garanties
$garanties_stmt = $pdo->prepare("SELECT id, nom, description FROM c_types_garantie ORDER BY nom");
$garanties_stmt->execute();
$types_garantie = $garanties_stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les garanties du contrat
$garanties_contrat_stmt = $pdo->prepare("
    SELECT type_garantie_id, franchise, plafond, inclus
    FROM c_garanties_contrat
    WHERE contrat_id = ?
");
$garanties_contrat_stmt->execute([$contrat_id]);
$garanties_contrat = $garanties_contrat_stmt->fetchAll(PDO::FETCH_ASSOC);

// Organiser les garanties par type
$contrat_garanties = [];
foreach ($garanties_contrat as $g) {
    $contrat_garanties[$g['type_garantie_id']] = $g;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier le contrat d'assurance</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .garantie-item {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: #f9f9f9;
        }
        .garantie-checkbox {
            margin-right: 15px;
        }
        .garantie-details {
            flex: 1;
        }
        .franchise-plafond {
            display: flex;
            gap: 15px;
            margin-top: 5px;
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
        <h1>Modifier le contrat d'assurance pour <?= htmlspecialchars($contrat['marque'] . ' ' . $contrat['modele']) ?></h1>

        <form action="update-contrat-assurance.php" method="post">
            <input type="hidden" name="contrat_id" value="<?= $contrat_id ?>">
            <input type="hidden" name="vehicule_id" value="<?= $contrat['vehicule_id'] ?>">

            <div class="form-group">
                <label for="assureur_id">Assureur :</label>
                <select id="assureur_id" name="assureur_id" required>
                    <option value="">-- Sélectionnez un assureur --</option>
                    <?php foreach ($assureurs as $assureur): ?>
                        <option value="<?= $assureur['id'] ?>" <?= $contrat['assureur_id'] == $assureur['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($assureur['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="numero_contrat">Numéro de contrat :</label>
                <input type="text" id="numero_contrat" name="numero_contrat"
                       value="<?= htmlspecialchars($contrat['numero_contrat']) ?>" required>
            </div>

            <div class="form-group">
                <label for="date_debut">Date de début :</label>
                <input type="date" id="date_debut" name="date_debut"
                       value="<?= $contrat['date_debut'] ?>" required>
            </div>

            <div class="form-group">
                <label for="date_fin">Date de fin :</label>
                <input type="date" id="date_fin" name="date_fin"
                       value="<?= $contrat['date_fin'] ?>" required>
            </div>

            <div class="form-group">
                <label for="montant_cotisation">Montant de la cotisation (€) :</label>
                <input type="number" id="montant_cotisation" name="montant_cotisation"
                       step="0.01" min="0" value="<?= $contrat['montant_cotisation'] ?>" required>
            </div>

            <div class="form-group">
                <label for="frequence_paiement">Fréquence de paiement :</label>
                <select id="frequence_paiement" name="frequence_paiement" required>
                    <option value="mensuelle" <?= $contrat['frequence_paiement'] == 'mensuelle' ? 'selected' : '' ?>>Mensuelle</option>
                    <option value="trimestrielle" <?= $contrat['frequence_paiement'] == 'trimestrielle' ? 'selected' : '' ?>>Trimestrielle</option>
                    <option value="semestrielle" <?= $contrat['frequence_paiement'] == 'semestrielle' ? 'selected' : '' ?>>Semestrielle</option>
                    <option value="annuelle" <?= $contrat['frequence_paiement'] == 'annuelle' ? 'selected' : '' ?>>Annuelle</option>
                </select>
            </div>

            <div class="form-group">
                <label for="mode_paiement">Mode de paiement :</label>
                <select id="mode_paiement" name="mode_paiement" required>
                    <option value="prélèvement" <?= $contrat['mode_paiement'] == 'prélèvement' ? 'selected' : '' ?>>Prélèvement automatique</option>
                    <option value="carte" <?= $contrat['mode_paiement'] == 'carte' ? 'selected' : '' ?>>Carte bancaire</option>
                    <option value="chèque" <?= $contrat['mode_paiement'] == 'chèque' ? 'selected' : '' ?>>Chèque</option>
                    <option value="virement" <?= $contrat['mode_paiement'] == 'virement' ? 'selected' : '' ?>>Virement</option>
                </select>
            </div>

            <div class="form-group">
                <label for="bonus_malus">Bonus-Malus (0-100) :</label>
                <input type="number" id="bonus_malus" name="bonus_malus"
                       min="0" max="100" value="<?= $contrat['bonus_malus'] ?>">
            </div>

            <div class="form-group">
                <label for="notes">Notes :</label>
                <textarea id="notes" name="notes" rows="2" placeholder="Informations supplémentaires..."><?= htmlspecialchars($contrat['notes'] ?? '') ?></textarea>
            </div>

            <h3>Garanties incluses</h3>
            <p>Sélectionnez les garanties de votre contrat et indiquez les franchises</p>

            <?php foreach ($types_garantie as $garantie): ?>
                <div class="garantie-item">
                    <div class="garantie-checkbox">
                        <input type="checkbox" id="garantie_<?= $garantie['id'] ?>" name="garanties[<?= $garantie['id'] ?>][inclus]"
                               value="1" <?= !empty($contrat_garanties[$garantie['id']]) ? 'checked' : '' ?>>
                    </div>
                    <div class="garantie-details">
                        <label for="garantie_<?= $garantie['id'] ?>">
                            <strong><?= htmlspecialchars($garantie['nom']) ?></strong>
                            <?php if (!empty($garantie['description'])): ?>
                                <small><?= htmlspecialchars($garantie['description']) ?></small>
                            <?php endif; ?>
                        </label>
                        <div class="franchise-plafond">
                            <div>
                                <label>Franchise (€) :</label>
                                <input type="number" name="garanties[<?= $garantie['id'] ?>][franchise]"
                                       step="0.01" min="0"
                                       value="<?= !empty($contrat_garanties[$garantie['id']]['franchise']) ? $contrat_garanties[$garantie['id']]['franchise'] : '0' ?>"
                                       style="width: 100px;">
                            </div>
                            <div>
                                <label>Plafond (€) :</label>
                                <input type="number" name="garanties[<?= $garantie['id'] ?>][plafond]"
                                       step="0.01" min="0"
                                       value="<?= !empty($contrat_garanties[$garantie['id']]['plafond']) ? $contrat_garanties[$garantie['id']]['plafond'] : '' ?>"
                                       style="width: 100px;">
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="form-actions" style="margin-top: 20px;">
                <button type="submit" class="btn">Mettre à jour le contrat</button>
                <a href="fiche-vehicule.php?id=<?= $contrat['vehicule_id'] ?>" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
</body>
</html>
