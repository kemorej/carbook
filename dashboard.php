<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

try {
    $user_id = $_SESSION['user_id'];

    // Récupération des véhicules avec les nouveaux champs
    $vehicules_stmt = $pdo->prepare("
        SELECT v.*,
               (SELECT COUNT(*) FROM c_entretiens WHERE vehicule_id = v.id) as entretiens_count,
               (SELECT MAX(date) FROM c_entretiens WHERE vehicule_id = v.id) as dernier_entretien_date,
               (SELECT MAX(kilometrage) FROM c_entretiens WHERE vehicule_id = v.id) as dernier_kilometrage
        FROM c_vehicules v
        WHERE v.user_id = ?
        ORDER BY v.marque, v.modele
    ");
    $vehicules_stmt->execute([$user_id]);
    $vehicules = $vehicules_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupération des dépenses par véhicule
    $depenses_par_vehicule = [];
    if (!empty($vehicules)) {
        foreach ($vehicules as $vehicule) {
            $depenses_stmt = $pdo->prepare("
                SELECT SUM(montant) as total, COUNT(*) as nombre
                FROM c_entretiens
                WHERE vehicule_id = ?
            ");
            $depenses_stmt->execute([$vehicule['id']]);
            $depenses = $depenses_stmt->fetch(PDO::FETCH_ASSOC);
            $depenses_par_vehicule[$vehicule['id']] = $depenses ?: ['total' => 0, 'nombre' => 0];
        }
    }

} catch (Exception $e) {
    $_SESSION['error'] = "Erreur lors du chargement des données : " . $e->getMessage();
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Carnet d'Entretien</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .vehicule-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            padding: 25px;
            margin-bottom: 30px;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .vehicule-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
        }

        .vehicule-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
        }

        .vehicule-title {
            font-size: 1.5rem;
            color: #2c3e50;
            margin: 0;
        }

        .vehicule-immatriculation {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        .vehicule-actions {
            display: flex;
            gap: 10px;
        }

        .vehicule-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .detail-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
        }

        .detail-title {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .detail-value {
            font-size: 1.1rem;
            color: #2c3e50;
            font-weight: 500;
        }

        .section-title {
            font-size: 1.1rem;
            color: #2c3e50;
            margin-bottom: 15px;
            border-bottom: 2px solid #3498db;
            padding-bottom: 8px;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 25px 0;
        }

        .stat-card {
            text-align: center;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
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

        .alert-container {
            margin-bottom: 25px;
        }

        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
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

        .entretien-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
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

        .no-entretiens {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 6px;
            margin: 20px 0;
        }

        .contrat-status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .contrat-ok {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .contrat-soon {
            background-color: #fff8e1;
            color: #ff8f00;
        }

        .contrat-expired {
            background-color: #ffebee;
            color: #c62828;
        }

        .controle-status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .controle-ok {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .controle-soon {
            background-color: #fff8e1;
            color: #ff8f00;
        }

        .controle-expired {
            background-color: #ffebee;
            color: #c62828;
        }

        @media (max-width: 768px) {
            .vehicule-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .vehicule-actions {
                margin-top: 15px;
                width: 100%;
                justify-content: center;
            }

            .vehicule-details {
                grid-template-columns: 1fr;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }

            .entretien-table {
                font-size: 0.9rem;
            }

            .entretien-table th,
            .entretien-table td {
                padding: 8px;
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
        <h1>Mes véhicules</h1>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="success">
                <?= htmlspecialchars($_SESSION['success']) ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="error">
                <?= htmlspecialchars($_SESSION['error']) ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div style="text-align: right; margin-bottom: 20px;">
            <a href="ajouter-vehicule.php" class="btn">Ajouter un véhicule</a>
        </div>

        <?php if (empty($vehicules)): ?>
            <div class="vehicule-card" style="text-align: center;">
                <p style="margin-bottom: 20px;">Vous n'avez pas encore enregistré de véhicules.</p>
                <a href="ajouter-vehicule.php" class="btn">Ajouter votre premier véhicule</a>
            </div>
        <?php else: ?>
            <?php foreach ($vehicules as $vehicule):
                $depenses = $depenses_par_vehicule[$vehicule['id']] ?? ['total' => 0, 'nombre' => 0];
                $dernier_kilometrage = $vehicule['dernier_kilometrage'] ?? 0;
                $kilometrage_achat = $vehicule['kilometrage_achat'] ?? 0;
                $kilometrage_actuel = $dernier_kilometrage > 0 ? $dernier_kilometrage : ($kilometrage_achat > 0 ? $kilometrage_achat : 0);

                // Calcul des alertes
                $alertes = [];

                // Contrat d'assurance
                if ($vehicule['contrat_assurance_id']) {
                    $contrat_stmt = $pdo->prepare("SELECT date_fin FROM c_contrats_assurance WHERE id = ?");
                    $contrat_stmt->execute([$vehicule['contrat_assurance_id']]);
                    $contrat = $contrat_stmt->fetch(PDO::FETCH_ASSOC);

                    if ($contrat) {
                        $date_fin = new DateTime($contrat['date_fin']);
                        $now = new DateTime();
                        $diff = $now->diff($date_fin);

                        if ($date_fin < $now) {
                            $alertes[] = [
                                'type' => 'danger',
                                'message' => "Contrat d'assurance expiré depuis le " . $date_fin->format('d/m/Y'),
                                'icone' => '⚠️'
                            ];
                        } elseif ($diff->days <= 30) {
                            $alertes[] = [
                                'type' => 'warning',
                                'message' => "Contrat d'assurance expire dans " . $diff->days . " jours (" . $date_fin->format('d/m/Y') . ")",
                                'icone' => '⏰'
                            ];
                        }
                    }
                }

                // Contrôle technique
                if ($vehicule['controle_technique_prochain_date']) {
                    $prochain_controle = new DateTime($vehicule['controle_technique_prochain_date']);
                    $now = new DateTime();
                    $diff = $now->diff($prochain_controle);

                    if ($prochain_controle < $now) {
                        $alertes[] = [
                            'type' => 'danger',
                            'message' => "Contrôle technique en retard depuis le " . $prochain_controle->format('d/m/Y'),
                            'icone' => '⚠️'
                        ];
                    } elseif ($diff->days <= 30) {
                        $alertes[] = [
                            'type' => 'warning',
                            'message' => "Contrôle technique à faire avant le " . $prochain_controle->format('d/m/Y'),
                            'icone' => '⏰'
                        ];
                    }
                }

                // Kilométrage depuis dernier entretien
                if ($vehicule['dernier_entretien_date'] && $dernier_kilometrage > 0) {
                    $kilometres_depuis = $kilometrage_actuel - $dernier_kilometrage;
                    if ($kilometres_depuis > 10000) {
                        $alertes[] = [
                            'type' => 'info',
                            'message' => "Plus de 10 000 km depuis le dernier entretien (" . number_format($kilometres_depuis, 0, ',', ' ') . " km)",
                            'icone' => '🚗'
                        ];
                    }
                } elseif ($vehicule['entretiens_count'] == 0 && $kilometrage_actuel > 0) {
                    $alertes[] = [
                        'type' => 'info',
                        'message' => "Aucun entretien enregistré pour ce véhicule (" . number_format($kilometrage_actuel, 0, ',', ' ') . " km)",
                        'icone' => 'ℹ️'
                    ];
                }
            ?>
                <div class="vehicule-card">
                    <div class="vehicule-header">
                        <div>
                            <h2 class="vehicule-title"><?= htmlspecialchars($vehicule['marque'] . ' ' . $vehicule['modele']) ?></h2>
                            <p class="vehicule-immatriculation">Immatriculation: <?= htmlspecialchars($vehicule['immatriculation']) ?></p>
                        </div>
                        <div class="vehicule-actions">
                            <a href="fiche-vehicule.php?id=<?= $vehicule['id'] ?>" class="btn btn-secondary">Voir</a>
                            <a href="ajouter-entretien.php?vehicule_id=<?= $vehicule['id'] ?>" class="btn">+ Entretien</a>
                        </div>
                    </div>

                    <?php if (!empty($alertes)): ?>
                        <div class="alert-container">
                            <?php foreach ($alertes as $alerte): ?>
                                <div class="alert alert-<?= $alerte['type'] ?>">
                                    <div>
                                        <span style="margin-right: 10px;"><?= $alerte['icone'] ?></span>
                                        <span><?= $alerte['message'] ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="vehicule-details">
                        <div class="detail-card">
                            <div class="detail-title">Première immatriculation</div>
                            <div class="detail-value">
                                <?= $vehicule['date_premiere_immatriculation'] ? (new DateTime($vehicule['date_premiere_immatriculation']))->format('d/m/Y') : 'Non spécifiée' ?>
                            </div>
                        </div>

                        <div class="detail-card">
                            <div class="detail-title">Date d'achat</div>
                            <div class="detail-value">
                                <?= $vehicule['date_achat'] ? (new DateTime($vehicule['date_achat']))->format('d/m/Y') : 'Non spécifiée' ?>
                            </div>
                        </div>

                        <div class="detail-card">
                            <div class="detail-title">Kilométrage à l'achat</div>
                            <div class="detail-value">
                                <?= $vehicule['kilometrage_achat'] ? number_format($vehicule['kilometrage_achat'], 0, ',', ' ') . ' km' : 'Non spécifié' ?>
                            </div>
                        </div>

                        <div class="detail-card">
                            <div class="detail-title">Kilométrage actuel</div>
                            <div class="detail-value">
                                <?= number_format($kilometrage_actuel, 0, ',', ' ') ?> km
                                <?php if ($dernier_kilometrage > 0): ?>
                                    <div style="font-size: 0.8rem; color: #7f8c8d; margin-top: 5px;">
                                        Dernier entretien: <?= number_format($dernier_kilometrage, 0, ',', ' ') ?> km
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="stats-container">
                        <div class="stat-card">
                            <div class="stat-value"><?= $depenses['nombre'] ?></div>
                            <div class="stat-label">Entretiens</div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-value"><?= number_format($depenses['total'], 2, ',', ' ') ?> €</div>
                            <div class="stat-label">Dépenses totales</div>
                        </div>

                        <?php if ($vehicule['contrat_assurance_id']): ?>
                            <div class="stat-card">
                                <div class="detail-title" style="margin-bottom: 10px;">Assurance</div>
                                <?php
                                $contrat_stmt = $pdo->prepare("SELECT date_fin FROM c_contrats_assurance WHERE id = ?");
                                $contrat_stmt->execute([$vehicule['contrat_assurance_id']]);
                                $contrat = $contrat_stmt->fetch(PDO::FETCH_ASSOC);

                                if ($contrat) {
                                    $date_fin = new DateTime($contrat['date_fin']);
                                    $now = new DateTime();
                                    $diff = $now->diff($date_fin);

                                    $status_class = 'contrat-ok';
                                    $status_text = 'Valide';

                                    if ($date_fin < $now) {
                                        $status_class = 'contrat-expired';
                                        $status_text = 'Expiré';
                                    } elseif ($diff->days <= 30) {
                                        $status_class = 'contrat-soon';
                                        $status_text = 'Bientôt expiré';
                                    }

                                    echo '<div class="contrat-status ' . $status_class . '">' . $status_text . '</div>';
                                    echo '<div style="font-size: 0.9rem; margin-top: 5px;">Expire le ' . $date_fin->format('d/m/Y') . '</div>';
                                }
                                ?>
                            </div>
                        <?php else: ?>
                            <div class="stat-card">
                                <div style="font-size: 0.9rem; color: #7f8c8d;">Aucun contrat</div>
                                <div style="margin-top: 10px;">
                                    <a href="ajouter-contrat-assurance.php?vehicule_id=<?= $vehicule['id'] ?>" class="btn btn-small">Ajouter</a>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($vehicule['controle_technique_prochain_date']): ?>
                            <div class="stat-card">
                                <div class="detail-title" style="margin-bottom: 10px;">Contrôle technique</div>
                                <?php
                                $prochain_controle = new DateTime($vehicule['controle_technique_prochain_date']);
                                $now = new DateTime();
                                $diff = $now->diff($prochain_controle);

                                $status_class = 'controle-ok';
                                $status_text = 'À jour';

                                if ($prochain_controle < $now) {
                                    $status_class = 'controle-expired';
                                    $status_text = 'En retard';
                                } elseif ($diff->days <= 30) {
                                    $status_class = 'controle-soon';
                                    $status_text = 'À faire bientôt';
                                }

                                echo '<div class="controle-status ' . $status_class . '">' . $status_text . '</div>';
                                echo '<div style="font-size: 0.9rem; margin-top: 5px;">Prochain: ' . $prochain_controle->format('d/m/Y') . '</div>';
                                ?>
                            </div>
                        <?php else: ?>
                            <div class="stat-card">
                                <div style="font-size: 0.9rem; color: #7f8c8d;">Non renseigné</div>
                                <div style="margin-top: 10px;">
                                    <a href="modifier-vehicule.php?id=<?= $vehicule['id'] ?>" class="btn btn-small">Ajouter</a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($vehicule['entretiens_count'] > 0): ?>
                        <h3 class="section-title">Derniers entretiens</h3>
                        <table class="entretien-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Objet</th>
                                    <th>Kilométrage</th>
                                    <th>Montant</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $entretiens_stmt = $pdo->prepare("
                                    SELECT e.id, e.date, e.objet, e.kilometrage, e.montant, a.nom as garage
                                    FROM c_entretiens e
                                    LEFT JOIN c_adresses a ON e.adresse_id = a.id
                                    WHERE e.vehicule_id = ?
                                    ORDER BY e.date DESC
                                    LIMIT 3
                                ");
                                $entretiens_stmt->execute([$vehicule['id']]);
                                $derniers_entretiens = $entretiens_stmt->fetchAll(PDO::FETCH_ASSOC);

                                foreach ($derniers_entretiens as $entretien): ?>
                                    <tr>
                                        <td><?= (new DateTime($entretien['date']))->format('d/m/Y') ?></td>
                                        <td><?= htmlspecialchars($entretien['objet']) ?></td>
                                        <td><?= number_format($entretien['kilometrage'], 0, ',', ' ') ?> km</td>
                                        <td><?= number_format($entretien['montant'], 2, ',', ' ') ?> €</td>
                                        <td>
                                            <a href="modifier-entretien.php?id=<?= $entretien['id'] ?>" class="btn btn-small btn-secondary">Modifier</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <?php if ($vehicule['entretiens_count'] > 3): ?>
                            <div style="text-align: center; margin-top: 15px;">
                                <a href="entretiens.php?id=<?= $vehicule['id'] ?>" class="btn btn-secondary">Voir tous les entretiens</a>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="no-entretiens">
                            <p>Aucun entretien enregistré pour ce véhicule</p>
                            <a href="ajouter-entretien.php?vehicule_id=<?= $vehicule['id'] ?>" class="btn btn-small">Ajouter un entretien</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>