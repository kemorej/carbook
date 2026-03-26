<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$vehicule_id = $_GET['id'] ?? 0;

// Récupération du véhicule avec les nouveaux champs
$vehicule_stmt = $pdo->prepare("
    SELECT *,
           DATE_FORMAT(date_premiere_immatriculation, '%d/%m/%Y') as date_premiere_immatriculation_format,
           DATE_FORMAT(date_achat, '%d/%m/%Y') as date_achat_format
    FROM c_vehicules
    WHERE id = ? AND user_id = ?
");
$vehicule_stmt->execute([$vehicule_id, $_SESSION['user_id']]);
$vehicule = $vehicule_stmt->fetch(PDO::FETCH_ASSOC);

if (!$vehicule) {
    header("Location: dashboard.php");
    exit();
}

// Récupération du dernier entretien
$dernier_entretien_stmt = $pdo->prepare("
    SELECT kilometrage, date
    FROM c_entretiens
    WHERE vehicule_id = ?
    ORDER BY date DESC
    LIMIT 1
");
$dernier_entretien_stmt->execute([$vehicule_id]);
$dernier_entretien = $dernier_entretien_stmt->fetch(PDO::FETCH_ASSOC);

// Calcul du kilométrage actuel (dernier entretien ou kilométrage à l'achat)
$kilometrage_actuel = $dernier_entretien ? $dernier_entretien['kilometrage'] : ($vehicule['kilometrage_achat'] ?? 0);

// Récupération des 5 derniers entretiens
$entretiens_stmt = $pdo->prepare("
    SELECT e.*, a.nom as adresse_nom
    FROM c_entretiens e
    LEFT JOIN c_adresses a ON e.adresse_id = a.id
    WHERE e.vehicule_id = ?
    ORDER BY e.date DESC
    LIMIT 5
");
$entretiens_stmt->execute([$vehicule_id]);
$entretiens = $entretiens_stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcul des dépenses
$depenses_stmt = $pdo->prepare("
    SELECT SUM(montant) as total, COUNT(*) as nombre
    FROM c_entretiens
    WHERE vehicule_id = ?
");
$depenses_stmt->execute([$vehicule_id]);
$depenses = $depenses_stmt->fetch(PDO::FETCH_ASSOC);

// Récupération des dépenses par année
$depenses_par_annee = [];
$annee_courante = date('Y');
for ($i = $annee_courante; $i >= $annee_courante - 4; $i--) {
    $stmt = $pdo->prepare("
        SELECT SUM(montant) as total
        FROM c_entretiens
        WHERE vehicule_id = ? AND YEAR(date) = ?
    ");
    $stmt->execute([$vehicule_id, $i]);
    $depenses_par_annee[$i] = $stmt->fetchColumn() ?: 0;
}

// Récupération du contrat d'assurance
$contrat = null;
if ($vehicule['contrat_assurance_id']) {
    $contrat_stmt = $pdo->prepare("
        SELECT c.*, a.nom as assureur_nom
        FROM c_contrats_assurance c
        JOIN c_adresses a ON c.assureur_id = a.id
        WHERE c.id = ?
    ");
    $contrat_stmt->execute([$vehicule['contrat_assurance_id']]);
    $contrat = $contrat_stmt->fetch(PDO::FETCH_ASSOC);

    if ($contrat) {
        // Récupération des garanties du contrat
        $garanties_stmt = $pdo->prepare("
            SELECT g.nom, g.description, gc.franchise, gc.plafond, gc.inclus
            FROM c_garanties_contrat gc
            JOIN c_types_garantie g ON gc.type_garantie_id = g.id
            WHERE gc.contrat_id = ? AND gc.inclus = TRUE
        ");
        $garanties_stmt->execute([$contrat['id']]);
        $contrat['garanties'] = $garanties_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Calcul des alertes
$alertes = [];

// Alerte pour assurance expirée
if ($contrat) {
    $date_fin = new DateTime($contrat['date_fin']);
    $now = new DateTime();
    $diff = $now->diff($date_fin);

    if ($date_fin < $now) {
        $alertes[] = [
            'type' => 'danger',
            'message' => "Votre contrat d'assurance a expiré le " . $date_fin->format('d/m/Y'),
            'icone' => '⚠️',
            'lien' => 'modifier-contrat-assurance.php?id=' . $contrat['id']
        ];
    } elseif ($diff->days <= 30) {
        $alertes[] = [
            'type' => 'warning',
            'message' => "Votre contrat d'assurance expire dans " . $diff->days . " jours (" . $date_fin->format('d/m/Y') . ")",
            'icone' => '⏰',
            'lien' => 'modifier-contrat-assurance.php?id=' . $contrat['id']
        ];
    }
}

// Alerte pour contrôle technique en retard
if ($vehicule['controle_technique_prochain_date']) {
    $prochain_controle = new DateTime($vehicule['controle_technique_prochain_date']);
    $now = new DateTime();
    $diff = $now->diff($prochain_controle);

    if ($prochain_controle < $now) {
        $alertes[] = [
            'type' => 'danger',
            'message' => "Votre contrôle technique est en retard depuis le " . $prochain_controle->format('d/m/Y'),
            'icone' => '⚠️',
            'lien' => 'modifier-vehicule.php?id=' . $vehicule_id
        ];
    } elseif ($diff->days <= 30) {
        $alertes[] = [
            'type' => 'warning',
            'message' => "Votre contrôle technique doit être fait avant le " . $prochain_controle->format('d/m/Y'),
            'icone' => '⏰',
            'lien' => 'modifier-vehicule.php?id=' . $vehicule_id
        ];
    }
}

// Alerte pour kilométrage élevé depuis le dernier entretien
if ($dernier_entretien && $kilometrage_actuel > 0) {
    $kilometres_depuis = $kilometrage_actuel - $dernier_entretien['kilometrage'];
    if ($kilometres_depuis > 10000) {
        $alertes[] = [
            'type' => 'info',
            'message' => "Vous avez parcouru " . number_format($kilometres_depuis, 0, ',', ' ') . " km depuis votre dernier entretien",
            'icone' => '🚗',
            'lien' => 'ajouter-entretien.php?vehicule_id=' . $vehicule_id
        ];
    }
}

// Alerte pour aucun entretien enregistré
if (!$dernier_entretien && $vehicule['date_achat']) {
    $alertes[] = [
        'type' => 'info',
        'message' => "Aucun entretien n'a encore été enregistré pour ce véhicule",
        'icone' => 'ℹ️',
        'lien' => 'ajouter-entretien.php?vehicule_id=' . $vehicule_id
    ];
}

// Calcul de l'ancienneté du véhicule
$anciennete = null;
if ($vehicule['date_premiere_immatriculation']) {
    $date_immat = DateTime::createFromFormat('d/m/Y', $vehicule['date_premiere_immatriculation_format']);
    if ($date_immat) {
        $anciennete = $date_immat->diff(new DateTime());
    }
}

// Calcul de la durée de possession
$duree_possession = null;
if ($vehicule['date_achat']) {
    $date_achat = DateTime::createFromFormat('d/m/Y', $vehicule['date_achat_format']);
    if ($date_achat) {
        $duree_possession = $date_achat->diff(new DateTime());
    }
}

// Calcul du kilométrage moyen annuel
$kilometrage_moyen = null;
if ($vehicule['date_achat'] && $vehicule['kilometrage_achat'] && $duree_possession) {
    $annees_possession = $duree_possession->y + ($duree_possession->m / 12);
    if ($annees_possession > 0 && $kilometrage_actuel > $vehicule['kilometrage_achat']) {
        $kilometrage_moyen = ($kilometrage_actuel - $vehicule['kilometrage_achat']) / $annees_possession;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fiche véhicule - <?= htmlspecialchars($vehicule['marque'] . ' ' . $vehicule['modele']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
	<link rel="stylesheet" href="css/style.css">
    <style>
        /* Styles spécifiques à la fiche véhicule */
        .vehicule-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 30px;
        }

        .vehicule-title {
            flex: 1;
        }

        .vehicule-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .alert-container {
            margin-bottom: 30px;
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .alert-danger {
            background-color: #fdecea;
            border-left: 4px solid #e74c3c;
        }

        .alert-warning {
            background-color: #fef5e7;
            border-left: 4px solid #f39c12;
        }

        .alert-info {
            background-color: #e8f5f9;
            border-left: 4px solid #3498db;
        }

        .alert-icon {
            font-size: 1.5rem;
            margin-right: 15px;
        }

        .alert-message {
            flex: 1;
        }

        .alert-link {
            margin-left: 15px;
        }

        .vehicule-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .detail-card {
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .detail-title {
            font-size: 1.1rem;
            margin-bottom: 15px;
            color: #2c3e50;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }

        .detail-item {
            display: flex;
            margin-bottom: 10px;
        }

        .detail-label {
            font-weight: 600;
            min-width: 150px;
            color: #555;
        }

        .detail-value {
            color: #2c3e50;
        }

        .section-title {
            font-size: 1.3rem;
            margin-bottom: 20px;
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }

        .garanties-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .garantie-card {
            background: white;
            padding: 15px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #3498db;
        }

        .garantie-title {
            font-weight: 600;
            margin-bottom: 5px;
            color: #2c3e50;
        }

        .garantie-details {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 10px;
        }

        .garantie-meta {
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
        }

        .garantie-franchise, .garantie-plafond {
            color: #e74c3c;
            font-weight: 600;
        }

        .entretiens-container {
            margin-top: 20px;
        }

        .entretien-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .entretien-table th {
            background-color: #3498db;
            color: white;
            padding: 12px;
            text-align: left;
        }

        .entretien-table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }

        .entretien-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .entretien-table tr:hover {
            background-color: #f1f1f1;
        }

        .chart-container {
            margin: 30px 0;
            padding: 20px;
            background: white;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .chart-title {
            text-align: center;
            margin-bottom: 20px;
            font-size: 1.2rem;
            color: #2c3e50;
        }

        .chart-canvas {
            height: 300px;
            width: 100%;
        }

        .depenses-resume {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .depense-card {
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .depense-value {
            font-size: 2rem;
            font-weight: 600;
            color: #27ae60;
            margin: 10px 0;
        }

        .depense-label {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .prochain-entretien {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin: 30px 0;
            text-align: center;
        }

        .prochain-entretien h3 {
            margin-bottom: 10px;
            color: #2c3e50;
        }

        .prochain-entretien p {
            margin-bottom: 15px;
            color: #7f8c8d;
        }

        .prochain-entretien .btn {
            margin-right: 10px;
        }

        .historique-complet {
            text-align: center;
            margin: 30px 0;
        }

        .contrat-details {
            margin-top: 20px;
        }

        .contrat-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .contrat-meta-item {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
        }

        .contrat-meta-label {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 5px;
        }

        .contrat-meta-value {
            font-weight: 600;
            color: #2c3e50;
        }

        .contrat-expiration {
            font-weight: 600;
        }

        .contrat-expiration.expired {
            color: #e74c3c;
        }

        .contrat-expiration.soon {
            color: #f39c12;
        }

        .contrat-actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
        }

        .garanties-title {
            margin: 20px 0 10px;
            font-size: 1.1rem;
            color: #2c3e50;
        }

        .no-contrat {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 5px;
            margin: 20px 0;
        }

        .controle-technique-section {
            margin: 30px 0;
        }

        .controle-technique-card {
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .controle-technique-title {
            font-size: 1.2rem;
            margin-bottom: 15px;
            color: #2c3e50;
        }

        .controle-technique-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .controle-technique-meta-item {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
        }

        .controle-technique-date {
            font-weight: 600;
        }

        .controle-technique-date.expired {
            color: #e74c3c;
        }

        .controle-technique-date.soon {
            color: #f39c12;
        }

        .controle-technique-actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
        }

        .no-controle-technique {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 5px;
            margin: 20px 0;
        }

        .vehicule-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 600;
            color: #3498db;
            margin: 10px 0;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .stat-icon {
            font-size: 1.5rem;
            color: #3498db;
        }

        .historique-section {
            margin: 30px 0;
        }

        .historique-title {
            font-size: 1.3rem;
            margin-bottom: 20px;
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }

        .info-section {
            margin: 30px 0;
        }

        .info-card {
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .info-title {
            font-size: 1.2rem;
            margin-bottom: 15px;
            color: #2c3e50;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .info-item {
            display: flex;
            margin-bottom: 10px;
        }

        .info-label {
            font-weight: 600;
            min-width: 150px;
            color: #555;
        }

        .info-value {
            color: #2c3e50;
        }

        @media (max-width: 768px) {
            .vehicule-header {
                flex-direction: column;
                gap: 15px;
            }

            .vehicule-actions {
                width: 100%;
                justify-content: center;
            }

            .vehicule-details {
                grid-template-columns: 1fr;
            }

            .garanties-container {
                grid-template-columns: 1fr;
            }

            .depenses-resume {
                grid-template-columns: 1fr;
            }

            .vehicule-stats {
                grid-template-columns: 1fr;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <!-- Intégration de Chart.js pour les graphiques -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        <div class="vehicule-header">
            <div class="vehicule-title">
                <h1><?= htmlspecialchars($vehicule['marque'] . ' ' . $vehicule['modele']) ?></h1>
                <p class="vehicule-immatriculation">Immatriculation: <strong><?= htmlspecialchars($vehicule['immatriculation']) ?></strong></p>
            </div>
            <div class="vehicule-actions">
                <a href="modifier-vehicule.php?id=<?= $vehicule['id'] ?>" class="btn">Modifier le véhicule</a>
                <a href="ajouter-entretien.php?vehicule_id=<?= $vehicule['id'] ?>" class="btn btn-success">+ Entretien</a>
            </div>
        </div>

        <?php if (!empty($alertes)): ?>
            <div class="alert-container">
                <h2 style="margin-bottom: 15px; color: #2c3e50;">Alertes</h2>
                <?php foreach ($alertes as $alerte): ?>
                    <div class="alert alert-<?= $alerte['type'] ?>">
                        <div>
                            <span class="alert-icon"><?= $alerte['icone'] ?></span>
                            <span class="alert-message"><?= $alerte['message'] ?></span>
                        </div>
                        <a href="<?= $alerte['lien'] ?>" class="btn btn-small btn-<?= $alerte['type'] == 'danger' ? 'danger' : ($alerte['type'] == 'warning' ? 'warning' : 'info') ?>">Voir</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="info-section">
            <div class="info-card">
                <h3 class="info-title">Informations générales</h3>
                <div class="info-grid">
                    <div>
                        <div class="info-item">
                            <span class="info-label">Marque/Modèle:</span>
                            <span class="info-value"><?= htmlspecialchars($vehicule['marque'] . ' ' . $vehicule['modele']) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Motorisation:</span>
                            <span class="info-value"><?= htmlspecialchars($vehicule['motorisation']) ?></span>
                        </div>
                    </div>
                    <div>
                        <div class="info-item">
                            <span class="info-label">Première immatriculation:</span>
                            <span class="info-value">
                                <?= $vehicule['date_premiere_immatriculation_format'] ? $vehicule['date_premiere_immatriculation_format'] : 'Non spécifiée' ?>
                                <?php if ($anciennete): ?>
                                    <br><small style="color: #7f8c8d;">(<?= $anciennete->y ?> ans et <?= $anciennete->m ?> mois)</small>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Date d'achat:</span>
                            <span class="info-value">
                                <?= $vehicule['date_achat_format'] ? $vehicule['date_achat_format'] : 'Non spécifiée' ?>
                                <?php if ($duree_possession): ?>
                                    <br><small style="color: #7f8c8d;">(Possédé depuis <?= $duree_possession->y ?> ans et <?= $duree_possession->m ?> mois)</small>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                    <div>
                        <div class="info-item">
                            <span class="info-label">Kilométrage à l'achat:</span>
                            <span class="info-value">
                                <?= $vehicule['kilometrage_achat'] ? number_format($vehicule['kilometrage_achat'], 0, ',', ' ') . ' km' : 'Non spécifié' ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Kilométrage actuel:</span>
                            <span class="info-value">
                                <?= number_format($kilometrage_actuel, 0, ',', ' ') ?> km
                                <?php if ($dernier_entretien): ?>
                                    <br><small style="color: #7f8c8d;">
                                        Dernier entretien: <?= number_format($dernier_entretien['kilometrage'], 0, ',', ' ') ?> km
                                        le <?= (new DateTime($dernier_entretien['date']))->format('d/m/Y') ?>
                                    </small>
                                <?php endif; ?>
                                <?php if ($kilometrage_moyen !== null): ?>
                                    <br><small style="color: #7f8c8d;">
                                        Moyenne annuelle: <?= number_format($kilometrage_moyen, 0, ',', ' ') ?> km/an
                                    </small>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="vehicule-stats">
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-value"><?= $depenses['nombre'] ?: 0 ?></div>
                <div class="stat-label">Entretiens réalisés</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-value"><?= number_format($depenses['total'] ?: 0, 2, ',', ' ') ?></div>
                <div class="stat-label">Dépenses totales</div>
            </div>
            <?php if ($dernier_entretien): ?>
                <div class="stat-card">
                    <div class="stat-icon">🔧</div>
                    <div class="stat-value"><?= number_format($kilometrage_actuel - $dernier_entretien['kilometrage'], 0, ',', ' ') ?></div>
                    <div class="stat-label">Km depuis dernier entretien</div>
                </div>
            <?php endif; ?>
            <?php if ($kilometrage_moyen !== null): ?>
                <div class="stat-card">
                    <div class="stat-icon">📊</div>
                    <div class="stat-value"><?= number_format($kilometrage_moyen, 0, ',', ' ') ?></div>
                    <div class="stat-label">Km/an moyens</div>
                </div>
            <?php endif; ?>
        </div>

        <section class="assurance-section">
            <h2 class="section-title">Assurance</h2>

            <?php if ($contrat): ?>
                <div class="contrat-details">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <div>
                            <h3 style="color: #2c3e50; margin-bottom: 5px;">Contrat n°<?= htmlspecialchars($contrat['numero_contrat']) ?></h3>
                            <p style="color: #7f8c8d;">Assureur: <strong><?= htmlspecialchars($contrat['assureur_nom']) ?></strong></p>
                        </div>
                        <div class="contrat-actions">
                            <a href="modifier-contrat-assurance.php?id=<?= $contrat['id'] ?>" class="btn">Modifier</a>
                        </div>
                    </div>

                    <div class="contrat-meta">
                        <div class="contrat-meta-item">
                            <div class="contrat-meta-label">Date de début</div>
                            <div class="contrat-meta-value"><?= (new DateTime($contrat['date_debut']))->format('d/m/Y') ?></div>
                        </div>
                        <div class="contrat-meta-item">
                            <div class="contrat-meta-label">Date de fin</div>
                            <div class="contrat-meta-value contrat-expiration <?= strtotime($contrat['date_fin']) < time() ? 'expired' : (strtotime($contrat['date_fin']) < strtotime('+30 days') ? 'soon' : '') ?>">
                                <?= (new DateTime($contrat['date_fin']))->format('d/m/Y') ?>
                            </div>
                        </div>
                        <div class="contrat-meta-item">
                            <div class="contrat-meta-label">Montant</div>
                            <div class="contrat-meta-value"><?= number_format($contrat['montant_cotisation'], 2, ',', ' ') ?> €</div>
                        </div>
                        <div class="contrat-meta-item">
                            <div class="contrat-meta-label">Fréquence</div>
                            <div class="contrat-meta-value"><?= ucfirst($contrat['frequence_paiement']) ?></div>
                        </div>
                        <div class="contrat-meta-item">
                            <div class="contrat-meta-label">Bonus-Malus</div>
                            <div class="contrat-meta-value"><?= $contrat['bonus_malus'] ?>%</div>
                        </div>
                    </div>

                    <?php if (!empty($contrat['garanties'])): ?>
                        <h4 class="garanties-title">Garanties incluses</h4>
                        <div class="garanties-container">
                            <?php foreach ($contrat['garanties'] as $garantie): ?>
                                <div class="garantie-card">
                                    <div class="garantie-title"><?= htmlspecialchars($garantie['nom']) ?></div>
                                    <?php if (!empty($garantie['description'])): ?>
                                        <div class="garantie-details"><?= htmlspecialchars($garantie['description']) ?></div>
                                    <?php endif; ?>
                                    <div class="garantie-meta">
                                        <?php if ($garantie['franchise'] > 0): ?>
                                            <span class="garantie-franchise">Franchise: <?= number_format($garantie['franchise'], 2, ',', ' ') ?> €</span>
                                        <?php endif; ?>
                                        <?php if ($garantie['plafond'] > 0): ?>
                                            <span class="garantie-plafond">Plafond: <?= number_format($garantie['plafond'], 2, ',', ' ') ?> €</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="no-contrat">
                    <p style="color: #7f8c8d; margin-bottom: 15px;">Aucun contrat d'assurance enregistré pour ce véhicule</p>
                    <a href="ajouter-contrat-assurance.php?vehicule_id=<?= $vehicule['id'] ?>" class="btn">Ajouter un contrat d'assurance</a>
                </div>
            <?php endif; ?>
        </section>

        <section class="controle-technique-section">
            <h2 class="section-title">Contrôle Technique</h2>

            <?php if ($vehicule['controle_technique_date'] || $vehicule['controle_technique_prochain_date']): ?>
                <div class="controle-technique-card">
                    <?php if ($vehicule['controle_technique_date']): ?>
                        <div style="margin-bottom: 15px;">
                            <h4 style="color: #2c3e50; margin-bottom: 10px;">Dernier contrôle technique</h4>
                            <div class="info-item">
                                <span class="info-label">Date:</span>
                                <span class="info-value"><?= (new DateTime($vehicule['controle_technique_date']))->format('d/m/Y') ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($vehicule['controle_technique_prochain_date']): ?>
                        <div>
                            <h4 style="color: #2c3e50; margin-bottom: 10px;">Prochain contrôle technique</h4>
                            <div class="info-item">
                                <span class="info-label">Date:</span>
                                <span class="info-value controle-technique-date <?= strtotime($vehicule['controle_technique_prochain_date']) < time() ? 'expired' : (strtotime($vehicule['controle_technique_prochain_date']) < strtotime('+30 days') ? 'soon' : '') ?>">
                                    <?= (new DateTime($vehicule['controle_technique_prochain_date']))->format('d/m/Y') ?>
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="controle-technique-actions">
                        <a href="modifier-vehicule.php?id=<?= $vehicule['id'] ?>" class="btn">Modifier</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="no-controle-technique">
                    <p style="color: #7f8c8d; margin-bottom: 15px;">Aucune information de contrôle technique enregistrée</p>
                    <a href="modifier-vehicule.php?id=<?= $vehicule['id'] ?>" class="btn">Ajouter les informations</a>
                </div>
            <?php endif; ?>
        </section>

        <section class="historique-section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 class="historique-title">Derniers entretiens</h2>
                <a href="entretiens.php?id=<?= $vehicule['id'] ?>" class="btn">Voir tous les entretiens</a>
            </div>
<div style="text-align: right; margin-bottom: 20px;">
    <a href="generer-pdf-entretiens.php?id=<?= $vehicule['id'] ?>" class="btn" target="_blank">
        <i class="fas fa-file-pdf"></i> Générer PDF des entretiens
    </a>
</div>
            <?php if (empty($entretiens)): ?>
                <div class="no-entretiens">
                    <p style="color: #7f8c8d; margin-bottom: 15px;">Aucun entretien enregistré pour ce véhicule</p>
                    <a href="ajouter-entretien.php?vehicule_id=<?= $vehicule['id'] ?>" class="btn btn-small">Ajouter un entretien</a>
                </div>
            <?php else: ?>
                <table class="entretien-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Objet</th>
                            <th>Garage</th>
                            <th>Kilométrage</th>
                            <th>Montant</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($entretiens as $entretien): ?>
                            <tr>
                                <td><?= (new DateTime($entretien['date']))->format('d/m/Y') ?></td>
                                <td><?= htmlspecialchars($entretien['objet']) ?></td>
                                <td>
                                    <?php if (!empty($entretien['adresse_nom'])): ?>
                                        <?= htmlspecialchars($entretien['adresse_nom']) ?>
                                    <?php else: ?>
                                        Non spécifié
                                    <?php endif; ?>
                                </td>
                                <td><?= number_format($entretien['kilometrage'], 0, ',', ' ') ?> km</td>
                                <td><?= number_format($entretien['montant'], 2, ',', ' ') ?> €</td>
                                <td>
                                    <a href="modifier-entretien.php?id=<?= $entretien['id'] ?>" class="btn btn-small btn-secondary">Modifier</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <div class="chart-container">
            <h3 class="chart-title">Dépenses d'entretien par année</h3>
            <canvas id="depensesChart" class="chart-canvas"></canvas>
        </div>

        <div class="prochain-entretien">
            <h3>Prochain entretien</h3>
            <p>Il est recommandé de faire un entretien tous les 10 000 km ou une fois par an.</p>
            <?php if ($dernier_entretien): ?>
                <p>Dernier entretien il y a <?= number_format($kilometrage_actuel - $dernier_entretien['kilometrage'], 0, ',', ' ') ?> km
                (le <?= (new DateTime($dernier_entretien['date']))->format('d/m/Y') ?>).</p>
            <?php endif; ?>
            <a href="ajouter-entretien.php?vehicule_id=<?= $vehicule['id'] ?>" class="btn">Planifier un entretien</a>
            <?php if ($dernier_entretien): ?>
                <a href="entretiens.php?id=<?= $vehicule['id'] ?>" class="btn btn-secondary">Voir l'historique</a>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Initialisation du graphique des dépenses
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('depensesChart').getContext('2d');

            // Données pour le graphique
            const annees = <?= json_encode(array_keys($depenses_par_annee)) ?>;
            const depenses = <?= json_encode(array_values($depenses_par_annee)) ?>;

            const chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: annees,
                    datasets: [{
                        label: 'Dépenses en €',
                        data: depenses,
                        backgroundColor: 'rgba(52, 152, 219, 0.7)',
                        borderColor: 'rgba(52, 152, 219, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return value + ' €';
                                }
                            }
                        }
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.parsed.y + ' €';
                                }
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>