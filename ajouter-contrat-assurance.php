<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$vehicule_id = $_GET['vehicule_id'] ?? 0;

// Vérification que le véhicule appartient à l'utilisateur
$vehicule_stmt = $pdo->prepare("SELECT id, marque, modele FROM c_vehicules WHERE id = ? AND user_id = ?");
$vehicule_stmt->execute([$vehicule_id, $_SESSION['user_id']]);
$vehicule = $vehicule_stmt->fetch(PDO::FETCH_ASSOC);

if (!$vehicule) {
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

// Vérifier si un contrat existe déjà
$contrat_existant = null;
$contrat_stmt = $pdo->prepare("SELECT * FROM c_contrats_assurance WHERE vehicule_id = ?");
$contrat_stmt->execute([$vehicule_id]);
$contrat_existant = $contrat_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un contrat d'assurance</title>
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
        .contrat-existant {
            background-color: #fff3cd;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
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
        <h1>Contrat d'assurance pour <?= htmlspecialchars($vehicule['marque'] . ' ' . $vehicule['modele']) ?></h1>

        <?php if ($contrat_existant): ?>
            <div class="contrat-existant">
                <h3>Contrat existant</h3>
                <p><strong>Assureur:</strong>
                    <?php
                    $assureur_stmt = $pdo->prepare("SELECT nom FROM c_adresses WHERE id = ?");
                    $assureur_stmt->execute([$contrat_existant['assureur_id']]);
                    $assureur = $assureur_stmt->fetch(PDO::FETCH_ASSOC);
                    echo htmlspecialchars($assureur['nom']);
                    ?>
                </p>
                <p><strong>Numéro:</strong> <?= htmlspecialchars($contrat_existant['numero_contrat']) ?></p>
                <p><strong>Validité:</strong>
                    <?= (new DateTime($contrat_existant['date_debut']))->format('d/m/Y') ?> -
                    <?= (new DateTime($contrat_existant['date_fin']))->format('d/m/Y') ?>
                </p>
                <p><strong>Cotisation:</strong> <?= number_format($contrat_existant['montant_cotisation'], 2) ?> €
                    (<?= ucfirst($contrat_existant['frequence_paiement']) ?>)
                </p>
                <div style="margin-top: 10px;">
                    <a href="modifier-contrat-assurance.php?id=<?= $contrat_existant['id'] ?>" class="btn">Modifier ce contrat</a>
                    <a href="fiche-vehicule.php?id=<?= $vehicule_id ?>" class="btn btn-secondary">Retour</a>
                </div>
            </div>
        <?php else: ?>
            <form action="traitement-contrat-assurance.php" method="post">
                <input type="hidden" name="vehicule_id" value="<?= $vehicule_id ?>">

                <div class="form-group">
                    <label for="assureur_id">Assureur :</label>
                    <select id="assureur_id" name="assureur_id" required>
                        <option value="">-- Sélectionnez un assureur --</option>
                        <?php foreach ($assureurs as $assureur): ?>
                            <option value="<?= $assureur['id'] ?>"><?= htmlspecialchars($assureur['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small><a href="ajouter-adresse.php?type=assureur">+ Ajouter un nouvel assureur</a></small>
                </div>

                <div class="form-group">
                    <label for="numero_contrat">Numéro de contrat :</label>
                    <input type="text" id="numero_contrat" name="numero_contrat" required>
                </div>

                <div class="form-group">
                    <label for="date_debut">Date de début :</label>
                    <input type="date" id="date_debut" name="date_debut" required>
                </div>

                <div class="form-group">
                    <label for="date_fin">Date de fin :</label>
                    <input type="date" id="date_fin" name="date_fin" required>
                </div>

                <div class="form-group">
                    <label for="montant_cotisation">Montant de la cotisation (€) :</label>
                    <input type="number" id="montant_cotisation" name="montant_cotisation" step="0.01" min="0" required>
                </div>

                <div class="form-group">
                    <label for="frequence_paiement">Fréquence de paiement :</label>
                    <select id="frequence_paiement" name="frequence_paiement" required>
                        <option value="mensuelle">Mensuelle</option>
                        <option value="trimestrielle">Trimestrielle</option>
                        <option value="semestrielle">Semestrielle</option>
                        <option value="annuelle" selected>Annuelle</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="mode_paiement">Mode de paiement :</label>
                    <select id="mode_paiement" name="mode_paiement" required>
                        <option value="prélèvement">Prélèvement automatique</option>
                        <option value="carte">Carte bancaire</option>
                        <option value="chèque">Chèque</option>
                        <option value="virement">Virement</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="bonus_malus">Bonus-Malus (0-100) :</label>
                    <input type="number" id="bonus_malus" name="bonus_malus" min="0" max="100" value="50">
                </div>

                <div class="form-group">
                    <label for="notes">Notes :</label>
                    <textarea id="notes" name="notes" rows="2" placeholder="Informations supplémentaires..."></textarea>
                </div>

                <h3>Garanties incluses</h3>
                <p>Sélectionnez les garanties de votre contrat et indiquez les franchises</p>

                <?php foreach ($types_garantie as $garantie): ?>
                    <div class="garantie-item">
                        <div class="garantie-checkbox">
                            <input type="checkbox" id="garantie_<?= $garantie['id'] ?>" name="garanties[<?= $garantie['id'] ?>][inclus]"
                                   value="1" checked>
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
                                           step="0.01" min="0" value="0" style="width: 100px;">
                                </div>
                                <div>
                                    <label>Plafond (€) :</label>
                                    <input type="number" name="garanties[<?= $garantie['id'] ?>][plafond]"
                                           step="0.01" min="0" style="width: 100px;">
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="btn">Enregistrer le contrat</button>
                    <a href="fiche-vehicule.php?id=<?= $vehicule_id ?>" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
