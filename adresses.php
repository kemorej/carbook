<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

try {
    $user_id = $_SESSION['user_id'];

    // Récupération des adresses
    $adresses_stmt = $pdo->prepare("
        SELECT a.*, COUNT(e.id) as entretiens_count
        FROM c_adresses a
        LEFT JOIN c_entretiens e ON a.id = e.adresse_id
        WHERE a.user_id = ?
        GROUP BY a.id
        ORDER BY a.type, a.nom
    ");
    $adresses_stmt->execute([$user_id]);
    $adresses = $adresses_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupération des contrats d'assurance pour les assureurs
    $contrats_by_assureur = [];
    if (!empty($adresses)) {
        $assureur_ids = array_filter(array_column($adresses, 'id'), function($id) use ($adresses) {
            return $adresses[array_search($id, array_column($adresses, 'id'))]['type'] === 'assureur';
        });

        if (!empty($assureur_ids)) {
            $placeholders = implode(',', array_fill(0, count($assureur_ids), '?'));
            $contrats_stmt = $pdo->prepare("
                SELECT assureur_id, COUNT(*) as contrats_count
                FROM c_contrats_assurance
                WHERE assureur_id IN ($placeholders)
                GROUP BY assureur_id
            ");
            $contrats_stmt->execute($assureur_ids);
            $contrats = $contrats_stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($contrats as $contrat) {
                $contrats_by_assureur[$contrat['assureur_id']] = $contrat['contrats_count'];
            }
        }
    }

} catch (Exception $e) {
    $_SESSION['error'] = "Erreur lors du chargement des adresses : " . $e->getMessage();
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carnet d'adresses</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .type-filter {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .type-filter button {
            padding: 8px 15px;
            background: none;
            border: 1px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .type-filter button.active {
            background-color: #3498db;
            color: white;
            border-color: #3498db;
        }
        .type-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.8rem;
            margin-left: 10px;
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
        .adresse-card {
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            transition: transform 0.2s;
        }
        .adresse-card:hover {
            transform: translateY(-2px);
        }
        .adresse-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .adresse-stats {
            display: flex;
            gap: 15px;
            margin-top: 10px;
            font-size: 0.9rem;
        }
        .stat-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .stat-badge {
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.8rem;
            background-color: #f0f8ff;
            color: #006064;
        }
        .no-adresses {
            text-align: center;
            padding: 30px;
            background: white;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        @media (max-width: 768px) {
            .adresse-card {
                padding: 15px;
            }
            .adresse-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .adresse-actions {
                margin-top: 10px;
                display: flex;
                gap: 5px;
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
        <h1>Carnet d'adresses</h1>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="success"><?= htmlspecialchars($_SESSION['success']) ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="error"><?= htmlspecialchars($_SESSION['error']) ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div class="type-filter">
            <button class="active" data-type="all">Tous (<?= count($adresses) ?>)</button>
            <button data-type="garage">Garages (<?= count(array_filter($adresses, fn($a) => $a['type'] === 'garage')) ?>)</button>
            <button data-type="assureur">Assureurs (<?= count(array_filter($adresses, fn($a) => $a['type'] === 'assureur')) ?>)</button>
            <button data-type="autre">Autres (<?= count(array_filter($adresses, fn($a) => $a['type'] === 'autre')) ?>)</button>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <a href="ajouter-adresse.php" class="btn">Ajouter une adresse</a>
        </div>

        <?php if (empty($adresses)): ?>
            <div class="no-adresses">
                <p>Aucune adresse enregistrée.</p>
                <a href="ajouter-adresse.php" class="btn">Ajouter votre première adresse</a>
            </div>
        <?php else: ?>
            <div class="adresses-list">
                <?php foreach ($adresses as $adresse): ?>
                    <div class="adresse-card" data-type="<?= $adresse['type'] ?>">
                        <div class="adresse-header">
                            <h3>
                                <?= htmlspecialchars($adresse['nom']) ?>
                                <span class="type-badge type-<?= $adresse['type'] ?>">
                                    <?= ucfirst($adresse['type']) ?>
                                </span>
                            </h3>
                            <div class="adresse-actions">
                                <a href="modifier-adresse.php?id=<?= $adresse['id'] ?>" class="btn btn-secondary">Modifier</a>
                                <?php if ($adresse['entretiens_count'] == 0 && ($adresse['type'] != 'assureur' || !isset($contrats_by_assureur[$adresse['id']]))): ?>
                                    <a href="supprimer-adresse.php?id=<?= $adresse['id'] ?>" class="btn btn-danger"
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette adresse ?')">Supprimer</a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div style="margin-bottom: 10px;">
                            <p><strong>Adresse:</strong> <?= htmlspecialchars($adresse['adresse']) ?></p>
                            <p><?= htmlspecialchars($adresse['code_postal']) ?> <?= htmlspecialchars($adresse['ville']) ?></p>
                        </div>

                        <?php if (!empty($adresse['telephone'])): ?>
                            <p><strong>Téléphone:</strong> <?= htmlspecialchars($adresse['telephone']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($adresse['email'])): ?>
                            <p><strong>Email:</strong> <?= htmlspecialchars($adresse['email']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($adresse['site_web'])): ?>
                            <p><strong>Site web:</strong> <a href="<?= htmlspecialchars($adresse['site_web']) ?>" target="_blank"><?= htmlspecialchars(parse_url($adresse['site_web'], PHP_URL_HOST)) ?></a></p>
                        <?php endif; ?>

                        <?php if (!empty($adresse['notes'])): ?>
                            <p><strong>Notes:</strong> <?= htmlspecialchars($adresse['notes']) ?></p>
                        <?php endif; ?>

                        <div class="adresse-stats">
                            <?php if ($adresse['type'] === 'garage' && $adresse['entretiens_count'] > 0): ?>
                                <div class="stat-item">
                                    <span class="stat-badge"><?= $adresse['entretiens_count'] ?></span>
                                    <span>entretien<?= $adresse['entretiens_count'] > 1 ? 's' : '' ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if ($adresse['type'] === 'assureur' && isset($contrats_by_assureur[$adresse['id']])): ?>
                                <div class="stat-item">
                                    <span class="stat-badge"><?= $contrats_by_assureur[$adresse['id']] ?></span>
                                    <span>contrat<?= $contrats_by_assureur[$adresse['id']] > 1 ? 's' : '' ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        document.querySelectorAll('.type-filter button').forEach(button => {
            button.addEventListener('click', () => {
                document.querySelectorAll('.type-filter button').forEach(btn => btn.classList.remove('active'));
                button.classList.add('active');

                const type = button.getAttribute('data-type');
                document.querySelectorAll('.adresse-card').forEach(card => {
                    if (type === 'all' || card.getAttribute('data-type') === type) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        });
    </script>
</body>
</html>
