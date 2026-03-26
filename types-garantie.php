<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Récupération des types de garanties
$garanties_stmt = $pdo->prepare("SELECT * FROM c_types_garantie ORDER BY nom");
$garanties_stmt->execute();
$garanties = $garanties_stmt->fetchAll(PDO::FETCH_ASSOC);

// Traitement de l'ajout d'un nouveau type
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_garantie'])) {
    $nom = trim($_POST['nom']);
    $description = trim($_POST['description']);

    if (empty($nom)) {
        $_SESSION['error'] = "Le nom est obligatoire.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO c_types_garantie (nom, description) VALUES (?, ?)");
            $stmt->execute([$nom, $description]);
            $_SESSION['success'] = "Type de garantie ajouté avec succès !";
        } catch (PDOException $e) {
            if ($e->getCode() == '23000') { // Code pour violation de contrainte unique
                $_SESSION['error'] = "Un type de garantie avec ce nom existe déjà.";
            } else {
                $_SESSION['error'] = "Erreur lors de l'ajout : " . $e->getMessage();
            }
        }
    }
    header("Location: types-garantie.php");
    exit();
}

// Traitement de la suppression
if (isset($_GET['action']) && $_GET['action'] == 'supprimer' && isset($_GET['id'])) {
    $id = intval($_GET['id']);

    try {
        // Vérifier que le type n'est pas utilisé
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM c_garanties_contrat WHERE type_garantie_id = ?");
        $stmt->execute([$id]);
        $count = $stmt->fetchColumn();

        if ($count > 0) {
            $_SESSION['error'] = "Ce type de garantie est utilisé dans des contrats et ne peut pas être supprimé.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM c_types_garantie WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success'] = "Type de garantie supprimé avec succès !";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Erreur lors de la suppression : " . $e->getMessage();
    }
    header("Location: types-garantie.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Types de garanties</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .form-container {
            max-width: 600px;
            margin: 0 auto 30px;
            background: white;
            padding: 25px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .garantie-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .garantie-table th, .garantie-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .garantie-table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        .garantie-table tr:hover {
            background-color: #f5f5f5;
        }
        .no-garanties {
            text-align: center;
            padding: 30px;
            background: white;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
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
        <h1>Types de garanties</h1>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="success"><?= htmlspecialchars($_SESSION['success']) ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="error"><?= htmlspecialchars($_SESSION['error']) ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div class="form-container">
            <h2>Ajouter un nouveau type de garantie</h2>
            <form method="post">
                <div class="form-group">
                    <label for="nom">Nom :</label>
                    <input type="text" id="nom" name="nom" required>
                </div>
                <div class="form-group">
                    <label for="description">Description (optionnelle) :</label>
                    <textarea id="description" name="description" rows="2"></textarea>
                </div>
                <button type="submit" name="ajouter_garantie" class="btn">Ajouter</button>
            </form>
        </div>

        <h2>Liste des types de garanties</h2>

        <?php if (empty($garanties)): ?>
            <div class="no-garanties">
                <p>Aucun type de garantie enregistré.</p>
            </div>
        <?php else: ?>
            <table class="garantie-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($garanties as $garantie): ?>
                        <tr>
                            <td><?= htmlspecialchars($garantie['nom']) ?></td>
                            <td><?= htmlspecialchars($garantie['description'] ?? '') ?></td>
                            <td>
                                <a href="?action=supprimer&id=<?= $garantie['id'] ?>" class="btn btn-danger"
                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce type de garantie ?')">Supprimer</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
