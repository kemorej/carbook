<?php
// Activer l'affichage des erreurs pour le débogage
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Vous devez être connecté pour accéder à cette page.";
    header("Location: index.php");
    exit();
}

// Vérifier que la requête est de type POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error'] = "Méthode de requête invalide.";
    header("Location: ajouter-adresse.php");
    exit();
}

// Initialisation des variables
$errors = [];
$form_data = $_POST;

// Validation des données reçues
$required_fields = ['nom', 'type', 'adresse', 'ville', 'code_postal'];
foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        $errors[] = "Le champ " . htmlspecialchars($field) . " est obligatoire.";
    }
}

// Validation de l'email si fourni
if (!empty($_POST['email']) && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = "L'email n'est pas valide.";
}

// Validation de l'URL du site web si fourni
if (!empty($_POST['site_web'])) {
    if (!filter_var($_POST['site_web'], FILTER_VALIDATE_URL)) {
        $errors[] = "L'URL du site web n'est pas valide (doit commencer par http:// ou https://).";
    } else {
        // Ajouter http:// si absent
        if (!preg_match("~^(?:f|ht)tps?://~i", $_POST['site_web'])) {
            $_POST['site_web'] = 'http://' . $_POST['site_web'];
            $form_data['site_web'] = $_POST['site_web'];
        }
    }
}

// Si des erreurs, retourner au formulaire
if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['form_data'] = $form_data;
    header("Location: ajouter-adresse.php");
    exit();
}

// Nettoyage des données
$user_id = $_SESSION['user_id'];
$nom = trim($_POST['nom']);
$type = in_array($_POST['type'], ['garage', 'assureur', 'autre']) ? $_POST['type'] : 'garage';
$adresse = trim($_POST['adresse']);
$ville = trim($_POST['ville']);
$code_postal = trim($_POST['code_postal']);

$telephone = !empty($_POST['telephone']) ? trim($_POST['telephone']) : null;
$email = !empty($_POST['email']) ? trim($_POST['email']) : null;
$site_web = !empty($_POST['site_web']) ? trim($_POST['site_web']) : null;
$notes = !empty($_POST['notes']) ? trim($_POST['notes']) : null;

// Vérification que les champs obligatoires ne sont pas vides après nettoyage
if (empty($nom) || empty($adresse) || empty($ville) || empty($code_postal)) {
    $errors[] = "Certains champs obligatoires sont vides après nettoyage.";
}

// Si des erreurs après nettoyage, retourner au formulaire
if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['form_data'] = $form_data;
    header("Location: ajouter-adresse.php");
    exit();
}

// Début de la transaction
try {
    // Vérifier la connexion à la base de données
    if (!$pdo) {
        throw new Exception("Connexion à la base de données échouée.");
    }

    // Préparer et exécuter la requête
    $stmt = $pdo->prepare("
        INSERT INTO c_adresses
        (user_id, nom, type, adresse, ville, code_postal, telephone, email, site_web, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if (!$stmt) {
        $errorInfo = $pdo->errorInfo();
        throw new Exception("Erreur de préparation de la requête SQL: " . $errorInfo[2]);
    }

    $result = $stmt->execute([
        $user_id, $nom, $type, $adresse, $ville, $code_postal,
        $telephone, $email, $site_web, $notes
    ]);

    if (!$result) {
        $errorInfo = $stmt->errorInfo();
        throw new Exception("Erreur lors de l'exécution de la requête SQL: " . $errorInfo[2]);
    }

    // Message de succès
    $_SESSION['success'] = "Adresse ajoutée avec succès !";

    // Redirection vers la liste des adresses
    header("Location: adresses.php");
    exit();

} catch (PDOException $e) {
    // Log de l'erreur détaillée
    error_log("Erreur PDO dans traitement-adresse.php: " . $e->getMessage());

    // Message d'erreur spécifique pour l'utilisateur
    if ($e->getCode() == '23000') { // Violation de contrainte d'intégrité
        $_SESSION['errors'] = ["Une erreur est survenue: cette adresse existe peut-être déjà ou les données ne sont pas valides."];
    } else if (strpos($e->getMessage(), 'chk_adresse_telephone') !== false) {
        $_SESSION['errors'] = ["Le format du numéro de téléphone n'est pas valide. Veuillez vérifier le format (ex: 0123456789 ou +33123456789)."];
    } else {
        $_SESSION['errors'] = ["Une erreur est survenue lors de l'ajout de l'adresse. Veuillez réessayer. Détails: " . $e->getMessage()];
    }

    // Retour au formulaire avec les données
    $_SESSION['form_data'] = $form_data;
    header("Location: ajouter-adresse.php");
    exit();

} catch (Exception $e) {
    // Log de l'erreur
    error_log("Erreur générale dans traitement-adresse.php: " . $e->getMessage());

    // Message d'erreur pour l'utilisateur
    $_SESSION['errors'] = [$e->getMessage()];

    // Retour au formulaire
    $_SESSION['form_data'] = $form_data;
    header("Location: ajouter-adresse.php");
    exit();
}
?>