<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Validation des données reçues
$required_fields = ['id', 'nom', 'type', 'adresse', 'ville', 'code_postal'];
$errors = [];

foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        $errors[$field] = "Le champ $field est obligatoire.";
    }
}

// Validation de l'email si fourni
if (!empty($_POST['email']) && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = "L'email n'est pas valide.";
}

// Validation de l'URL du site web si fourni
if (!empty($_POST['site_web'])) {
    if (!filter_var($_POST['site_web'], FILTER_VALIDATE_URL)) {
        $errors['site_web'] = "L'URL du site web n'est pas valide (doit commencer par http:// ou https://).";
    } else {
        // Ajouter http:// si absent
        if (!preg_match("~^(?:f|ht)tps?://~i", $_POST['site_web'])) {
            $_POST['site_web'] = 'http://' . $_POST['site_web'];
        }
    }
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header("Location: modifier-adresse.php?id=" . $_POST['id']);
    exit();
}

// Nettoyage des données (sans restriction de longueur)
$id = intval($_POST['id']);
$nom = trim($_POST['nom']);
$type = in_array($_POST['type'], ['garage', 'assureur', 'autre']) ? $_POST['type'] : 'garage';
$adresse = trim($_POST['adresse']);
$ville = trim($_POST['ville']);
$code_postal = trim($_POST['code_postal']);

$telephone = !empty($_POST['telephone']) ? trim($_POST['telephone']) : null;
$email = !empty($_POST['email']) ? trim($_POST['email']) : null;
$site_web = !empty($_POST['site_web']) ? trim($_POST['site_web']) : null;
$notes = !empty($_POST['notes']) ? trim($_POST['notes']) : null;

try {
    // Vérification que l'adresse appartient bien à l'utilisateur
    $stmt = $pdo->prepare("SELECT id FROM c_adresses WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        throw new Exception("Adresse introuvable ou non autorisée.");
    }

    // Mise à jour de l'adresse
    $stmt = $pdo->prepare("
        UPDATE c_adresses
        SET nom = ?, type = ?, adresse = ?, ville = ?, code_postal = ?,
            telephone = ?, email = ?, site_web = ?, notes = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $nom, $type, $adresse, $ville, $code_postal,
        $telephone, $email, $site_web, $notes, $id
    ]);

    $_SESSION['success'] = "Adresse mise à jour avec succès !";
    header("Location: adresses.php");
    exit();
} catch (PDOException $e) {
    // Annulation en cas d'erreur PDO
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Log de l'erreur détaillée
    error_log("Erreur PDO dans update-adresse.php: " . $e->getMessage());

    // Message d'erreur spécifique pour l'utilisateur
    if ($e->getCode() == '23000') { // Violation de contrainte d'intégrité
        $_SESSION['errors']['database'] = "Une erreur est survenue: cette adresse existe peut-être déjà.";
    } else {
        $_SESSION['errors']['database'] = "Une erreur est survenue lors de la mise à jour de l'adresse. Veuillez réessayer.";
    }

    // Retour au formulaire avec les données
    $_SESSION['form_data'] = $_POST;
    header("Location: modifier-adresse.php?id=" . $id);
    exit();

} catch (Exception $e) {
    // Annulation en cas d'erreur générale
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Log de l'erreur
    error_log("Erreur générale dans update-adresse.php: " . $e->getMessage());

    // Message d'erreur pour l'utilisateur
    $_SESSION['errors']['database'] = $e->getMessage();

    // Retour au formulaire
    $_SESSION['form_data'] = $_POST;
    header("Location: modifier-adresse.php?id=" . $id);
    exit();
}
?>