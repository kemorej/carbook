<?php
// install.php - Script d'installation pour Carnet d'Entretien Automobile

// Vérifier si le fichier config.php existe déjà
if (file_exists('config.php')) {
    header("Location: index.php");
    exit();
}

// Variables pour le formulaire
$errors = [];
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$db_config = [
    'host' => 'localhost',
    'name' => 'carnet_entretien',
    'user' => '',
    'pass' => '',
    'prefix' => 'c_'
];

// Traitement du formulaire de configuration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 1) {
    // Validation des champs
    $db_config['host'] = trim($_POST['host']);
    $db_config['name'] = trim($_POST['name']);
    $db_config['user'] = trim($_POST['user']);
    $db_config['pass'] = trim($_POST['pass']);
    $db_config['prefix'] = trim($_POST['prefix']);

    if (empty($db_config['host'])) $errors[] = "Le nom d'hôte est obligatoire.";
    if (empty($db_config['name'])) $errors[] = "Le nom de la base de données est obligatoire.";
    if (empty($db_config['user'])) $errors[] = "Le nom d'utilisateur est obligatoire.";
    if (empty($db_config['prefix'])) $errors[] = "Le préfixe des tables est obligatoire.";

    if (empty($errors)) {
        // Tester la connexion à la base de données
        try {
            $pdo = new PDO(
                "mysql:host={$db_config['host']};charset=utf8mb4",
                $db_config['user'],
                $db_config['pass']
            );
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Créer la base de données si elle n'existe pas
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db_config['name']}`");
            $pdo->exec("USE `{$db_config['name']}`");

            // Passer à l'étape 2
            $step = 2;
        } catch (PDOException $e) {
            $errors[] = "Erreur de connexion à la base de données: " . $e->getMessage();
        }
    }
}

// Traitement de la création des tables
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
    try {
        $pdo = new PDO(
            "mysql:host={$db_config['host']};dbname={$db_config['name']};charset=utf8mb4",
            $db_config['user'],
            $db_config['pass']
        );
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Créer le fichier config.php
        $config_content = <<<PHP
<?php
// Configuration de la base de données
define('DB_HOST', '{$db_config['host']}');
define('DB_NAME', '{$db_config['name']}');
define('DB_USER', '{$db_config['user']}');
define('DB_PASS', '{$db_config['pass']}');
define('DB_PREFIX', '{$db_config['prefix']}');

// Configuration de l'application
define('APP_NAME', 'Carnet d\'Entretien Automobile');
define('APP_VERSION', '1.0');

// Configuration des sessions
ini_set('session.cookie_lifetime', 86400); // 24 heures
ini_set('session.gc_maxlifetime', 86400);

// Démarrage de la session
session_start();

// Connexion à la base de données
try {
    \$pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS
    );
    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    \$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException \$e) {
    die("Erreur de connexion à la base de données: " . \$e->getMessage());
}
?>
PHP;

        file_put_contents('config.php', $config_content);

        // Créer les tables
        $sql = <<<SQL
-- Table des utilisateurs
CREATE TABLE IF NOT EXISTS `{$db_config['prefix']}users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nom` varchar(100) DEFAULT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des véhicules
CREATE TABLE IF NOT EXISTS `{$db_config['prefix']}vehicules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `marque` varchar(100) NOT NULL,
  `modele` varchar(100) NOT NULL,
  `motorisation` varchar(100) NOT NULL,
  `immatriculation` varchar(50) NOT NULL,
  `date_premiere_immatriculation` date DEFAULT NULL,
  `date_achat` date DEFAULT NULL,
  `kilometrage_achat` int(11) DEFAULT NULL,
  `contrat_assurance_id` int(11) DEFAULT NULL,
  `controle_technique_date` date DEFAULT NULL,
  `controle_technique_prochain_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `{$db_config['prefix']}vehicules_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `{$db_config['prefix']}users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des entretiens
CREATE TABLE IF NOT EXISTS `{$db_config['prefix']}entretiens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `vehicule_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `objet` varchar(255) NOT NULL,
  `adresse_id` int(11) DEFAULT NULL,
  `kilometrage` int(11) NOT NULL,
  `montant` decimal(10,2) NOT NULL DEFAULT 0.00,
  `facture_url` varchar(512) DEFAULT NULL,
  `notes` text,
  PRIMARY KEY (`id`),
  KEY `vehicule_id` (`vehicule_id`),
  KEY `adresse_id` (`adresse_id`),
  CONSTRAINT `{$db_config['prefix']}entretiens_ibfk_1` FOREIGN KEY (`vehicule_id`) REFERENCES `{$db_config['prefix']}vehicules` (`id`) ON DELETE CASCADE,
  CONSTRAINT `{$db_config['prefix']}entretiens_ibfk_2` FOREIGN KEY (`adresse_id`) REFERENCES `{$db_config['prefix']}adresses` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des adresses
CREATE TABLE IF NOT EXISTS `{$db_config['prefix']}adresses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `nom` varchar(255) NOT NULL,
  `type` enum('garage','assureur','autre') NOT NULL DEFAULT 'garage',
  `adresse` varchar(255) NOT NULL,
  `ville` varchar(100) NOT NULL,
  `code_postal` varchar(20) NOT NULL,
  `telephone` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `site_web` varchar(512) DEFAULT NULL,
  `notes` text,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `{$db_config['prefix']}adresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `{$db_config['prefix']}users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des contrats d'assurance
CREATE TABLE IF NOT EXISTS `{$db_config['prefix']}contrats_assurance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `vehicule_id` int(11) NOT NULL,
  `assureur_id` int(11) NOT NULL,
  `numero_contrat` varchar(100) NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `montant_cotisation` decimal(10,2) NOT NULL,
  `frequence_paiement` enum('mensuelle','trimestrielle','semestrielle','annuelle') NOT NULL DEFAULT 'annuelle',
  `bonus_malus` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `vehicule_id` (`vehicule_id`),
  KEY `assureur_id` (`assureur_id`),
  CONSTRAINT `{$db_config['prefix']}contrats_assurance_ibfk_1` FOREIGN KEY (`vehicule_id`) REFERENCES `{$db_config['prefix']}vehicules` (`id`) ON DELETE CASCADE,
  CONSTRAINT `{$db_config['prefix']}contrats_assurance_ibfk_2` FOREIGN KEY (`assureur_id`) REFERENCES `{$db_config['prefix']}adresses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des types de garantie
CREATE TABLE IF NOT EXISTS `{$db_config['prefix']}types_garantie` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `description` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des garanties par contrat
CREATE TABLE IF NOT EXISTS `{$db_config['prefix']}garanties_contrat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `contrat_id` int(11) NOT NULL,
  `type_garantie_id` int(11) NOT NULL,
  `franchise` decimal(10,2) DEFAULT NULL,
  `plafond` decimal(10,2) DEFAULT NULL,
  `inclus` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `contrat_id` (`contrat_id`),
  KEY `type_garantie_id` (`type_garantie_id`),
  CONSTRAINT `{$db_config['prefix']}garanties_contrat_ibfk_1` FOREIGN KEY (`contrat_id`) REFERENCES `{$db_config['prefix']}contrats_assurance` (`id`) ON DELETE CASCADE,
  CONSTRAINT `{$db_config['prefix']}garanties_contrat_ibfk_2` FOREIGN KEY (`type_garantie_id`) REFERENCES `{$db_config['prefix']}types_garantie` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Données initiales pour les types de garantie
INSERT IGNORE INTO `{$db_config['prefix']}types_garantie` (`id`, `nom`, `description`) VALUES
(1, 'Responsabilité Civile', 'Garantie obligatoire couvrant les dommages causés à autrui'),
(2, 'Dommages tous accidents', 'Couvre les dommages à votre véhicule, quel que soit le responsable'),
(3, 'Vol et incendie', 'Protection contre le vol et l\'incendie du véhicule'),
(4, 'Bris de glace', 'Remboursement des vitres brisées'),
(5, 'Assistance 0 km', 'Assistance en cas de panne, même à domicile'),
(6, 'Protection juridique', 'Aide juridique en cas de litige'),
(7, 'Défense recours', 'Défense en justice et recours contre les tiers responsables');
SQL;

        $pdo->exec($sql);

        // Créer un utilisateur admin par défaut
        $admin_password = bin2hex(random_bytes(8));
        $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);

        $pdo->prepare("INSERT IGNORE INTO `{$db_config['prefix']}users` (email, password, nom, prenom) VALUES (?, ?, 'Admin', 'Carnet')")
            ->execute(['admin@carnet-entretien.fr', $hashed_password]);

        // Redirection vers la page de connexion avec les identifiants
        header("Location: index.php?install=success&email=admin@carnet-entretien.fr&password=$admin_password");
        exit();

    } catch (PDOException $e) {
        $errors[] = "Erreur lors de la création des tables: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - Carnet d'Entretien Automobile</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 0;
            color: #333;
            background-color: #f5f5f5;
        }

        .container {
            max-width: 800px;
            margin: 30px auto;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }

        h1 {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 30px;
        }

        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }

        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #ddd;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 10px;
            font-weight: bold;
        }

        .step.active {
            background-color: #3498db;
            color: white;
        }

        .step.completed {
            background-color: #27ae60;
            color: white;
        }

        .step-line {
            flex: 1;
            height: 2px;
            background-color: #ddd;
            margin: 0 10px;
            align-self: center;
        }

        .step-line.active {
            background-color: #3498db;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #2c3e50;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            transition: background-color 0.3s;
        }

        .btn:hover {
            background-color: #2980b9;
        }

        .btn-secondary {
            background-color: #95a5a6;
        }

        .btn-secondary:hover {
            background-color: #7f8c8d;
        }

        .error {
            color: #e74c3c;
            background-color: #fdecea;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #fadbd8;
        }

        .success {
            color: #27ae60;
            background-color: #d4edda;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }

        .credentials {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            margin-top: 20px;
        }

        @media (max-width: 600px) {
            .container {
                margin: 10px;
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Installation - Carnet d'Entretien Automobile</h1>

        <div class="step-indicator">
            <div class="step <?php echo $step >= 1 ? 'active' : ''; ?> <?php echo $step > 1 ? 'completed' : ''; ?>">1</div>
            <div class="step-line <?php echo $step >= 2 ? 'active' : ''; ?>"></div>
            <div class="step <?php echo $step >= 2 ? 'active' : ''; ?>">2</div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <h2>Configuration de la base de données</h2>
            <p>Veuillez entrer les informations de connexion à votre base de données MySQL.</p>

            <form method="post" action="install.php?step=1">
                <div class="form-group">
                    <label for="host">Nom d'hôte</label>
                    <input type="text" id="host" name="host" value="<?php echo htmlspecialchars($db_config['host']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="name">Nom de la base de données</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($db_config['name']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="user">Nom d'utilisateur</label>
                    <input type="text" id="user" name="user" value="<?php echo htmlspecialchars($db_config['user']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="pass">Mot de passe</label>
                    <input type="password" id="pass" name="pass" value="<?php echo htmlspecialchars($db_config['pass']); ?>">
                </div>

                <div class="form-group">
                    <label for="prefix">Préfixe des tables (ex: c_)</label>
                    <input type="text" id="prefix" name="prefix" value="<?php echo htmlspecialchars($db_config['prefix']); ?>" required>
                </div>

                <div style="text-align: center; margin-top: 30px;">
                    <button type="submit" class="btn">Continuer</button>
                </div>
            </form>

        <?php elseif ($step === 2): ?>
            <div class="success">
                <p>✅ Connexion à la base de données réussie !</p>
                <p>Le fichier de configuration et les tables vont être créés.</p>
            </div>

            <form method="post" action="install.php?step=2">
                <div style="text-align: center; margin-top: 30px;">
                    <button type="submit" class="btn">Créer la base de données</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>