<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$vehicule_id = $_GET['id'] ?? 0;

// Vérification que le véhicule appartient à l'utilisateur
$vehicule_stmt = $pdo->prepare("SELECT marque, modele FROM c_vehicules WHERE id = ? AND user_id = ?");
$vehicule_stmt->execute([$vehicule_id, $_SESSION['user_id']]);
$vehicule = $vehicule_stmt->fetch(PDO::FETCH_ASSOC);

if (!$vehicule) {
    header("Location: dashboard.php");
    exit();
}

// Récupération des entretiens
$entretiens_stmt = $pdo->prepare("
    SELECT e.*, a.nom as adresse_nom
    FROM c_entretiens e
    LEFT JOIN c_adresses a ON e.adresse_id = a.id
    WHERE e.vehicule_id = ?
    ORDER BY e.date DESC
");
$entretiens_stmt->execute([$vehicule_id]);
$entretiens = $entretiens_stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcul des dépenses totales
$depenses_stmt = $pdo->prepare("
    SELECT SUM(montant) as total
    FROM c_entretiens
    WHERE vehicule_id = ?
");
$depenses_stmt->execute([$vehicule_id]);
$depenses_totales = $depenses_stmt->fetchColumn() ?: 0;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique des entretiens - <?= htmlspecialchars($vehicule['marque'] . ' ' . $vehicule['modele']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
	<link rel="stylesheet" href="css/style.css">
    <style>
        .entretien-summary {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }

        .entretien-stats {
            text-align: center;
        }

        .entretien-stats h3 {
            margin-bottom: 5px;
        }

        .notes-cell {
            max-width: 150px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .entretien-details {
            display: none;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 5px;
            margin-top: 10px;
        }

        .entretien-details.active {
            display: block;
        }

        .show-notes, .hide-notes {
            background: none;
            border: none;
            color: #3498db;
            cursor: pointer;
            font-size: 0.9rem;
            text-decoration: underline;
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
        <h1>Historique des entretiens</h1>
<div style="text-align: right; margin-bottom: 20px;">
    <a href="generer-pdf-entretiens.php?id=<?= $vehicule_id ?>" class="btn" target="_blank">
        <i class="fas fa-file-pdf"></i> Exporter en PDF
    </a>
</div>
        <div class="entretien-summary">
            <div>
                <h2><?= htmlspecialchars($vehicule['marque'] . ' ' . $vehicule['modele']) ?></h2>
                <p>Total des entretiens : <?= count($entretiens) ?></p>
            </div>
            <div class="entretien-stats">
                <h3>Dépenses totales</h3>
                <p><?= number_format($depenses_totales, 2) ?> €</p>
            </div>
        </div>

        <div class="actions">
            <a href="ajouter-entretien.php?vehicule_id=<?= $vehicule_id ?>" class="btn">Ajouter un entretien</a>
            <a href="fiche-vehicule.php?id=<?= $vehicule_id ?>" class="btn btn-secondary">Retour à la fiche véhicule</a>
        </div>

        <?php if (empty($entretiens)): ?>
            <div class="no-entretiens">
                <p>Aucun entretien enregistré pour ce véhicule.</p>
            </div>
        <?php else: ?>
            <table class="entretiens-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Objet</th>
                        <th>Adresse</th>
                        <th>Kilométrage</th>
                        <th>Montant</th>
                        <th>Facture</th>
                        <th>Notes</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entretiens as $entretien): ?>
                        <tr>
                            <td><?= (new DateTime($entretien['date']))->format('d/m/Y') ?></td>
                            <td><?= htmlspecialchars($entretien['objet']) ?></td>
                            <td><?= htmlspecialchars($entretien['adresse_nom'] ?? 'Non spécifié') ?></td>
                            <td><?= number_format($entretien['kilometrage'], 0, ',', ' ') ?> km</td>
                            <td><?= number_format($entretien['montant'], 2) ?> €</td>
                            <td>
                                <?php if (!empty($entretien['facture_url'])): ?>
                                    <a href="<?= htmlspecialchars($entretien['facture_url']) ?>" target="_blank" class="btn btn-secondary">Voir</a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="notes-cell">
                                <?php if (!empty($entretien['notes'])): ?>
                                    <span><?= htmlspecialchars(substr($entretien['notes'], 0, 20)) ?>...</span>
                                    <button class="show-notes" data-id="<?= $entretien['id'] ?>">Voir plus</button>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="modifier-entretien.php?id=<?= $entretien['id'] ?>" class="btn btn-secondary">Modifier</a>
                            </td>
                        </tr>
                        <?php if (!empty($entretien['notes'])): ?>
                            <tr>
                                <td colspan="8" class="entretien-details" id="details-<?= $entretien['id'] ?>">
                                    <strong>Notes complètes :</strong>
                                    <div><?= nl2br(htmlspecialchars($entretien['notes'])) ?></div>
                                    <button class="hide-notes" data-id="<?= $entretien['id'] ?>">Masquer</button>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <script>
        document.querySelectorAll('.show-notes').forEach(button => {
            button.addEventListener('click', () => {
                const id = button.getAttribute('data-id');
                document.getElementById(`details-${id}`).classList.add('active');
            });
        });

        document.querySelectorAll('.hide-notes').forEach(button => {
            button.addEventListener('click', () => {
                const id = button.getAttribute('data-id');
                document.getElementById(`details-${id}`).classList.remove('active');
            });
        });
    </script>
</body>
</html>
