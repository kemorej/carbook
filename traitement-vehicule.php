<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Validation des données
$required_fields = ['marque', 'modele', 'motorisation', 'immatriculation'];
$errors = [];

foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        $errors[] = "Le champ $field est obligatoire.";
    }
}

// Validation supplémentaire
if (!preg_match('/^[A-Z0-9 -]{1,50}$/', $_POST['immatriculation'])) {
    $errors[] = "Format d'immatriculation invalide.";
}

if (!empty($_POST['date_premiere_immatriculation']) && strtotime($_POST['date_premiere_immatriculation']) > time()) {
    $errors[] = "La date de première immatriculation ne peut pas être dans le futur.";
}

if (!empty($_POST['date_achat']) && strtotime($_POST['date_achat']) > time()) {
    $errors[] = "La date d'achat ne peut pas être dans le futur.";
}

if (!empty($_POST['kilometrage_achat']) && $_POST['kilometrage_achat'] < 0) {
    $errors[] = "Le kilométrage à l'achat ne peut pas être négatif.";
}

if (!empty($_POST['controle_technique_date']) && !empty($_POST['controle_technique_prochain_date']) &&
    strtotime($_POST['controle_technique_date']) > strtotime($_POST['controle_technique_prochain_date'])) {
    $errors[] = "La date du prochain contrôle technique doit être postérieure à la date du dernier contrôle.";
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['form_data'] = $_POST;
    header("Location: ajouter-vehicule.php");
    exit();
}

// Nettoyage des données
$marque = trim($_POST['marque']);
$modele = trim($_POST['modele']);
$motorisation = trim($_POST['motorisation']);
$immatriculation = strtoupper(trim($_POST['immatriculation']));
$date_premiere_immatriculation = !empty($_POST['date_premiere_immatriculation']) ? $_POST['date_premiere_immatriculation'] : null;
$date_achat = !empty($_POST['date_achat']) ? $_POST['date_achat'] : null;
$kilometrage_achat = !empty($_POST['kilometrage_achat']) ? intval($_POST['kilometrage_achat']) : null;
$controle_technique_date = !empty($_POST['controle_technique_date']) ? $_POST['controle_technique_date'] : null;
$controle_technique_prochain_date = !empty($_POST['controle_technique_prochain_date']) ? $_POST['controle_technique_prochain_date'] : null;

try {
    // Vérification que l'immatriculation n'existe pas déjà pour cet utilisateur
    $stmt = $pdo->prepare("SELECT id FROM c_vehicules WHERE immatriculation = ? AND user_id = ?");
    $stmt->execute([$immatriculation, $_SESSION['user_id']]);
    if ($stmt->fetch()) {
        $_SESSION['errors'] = ["Un véhicule avec cette immatriculation existe déjà."];
        $_SESSION['form_data'] = $_POST;
        header("Location: ajouter-vehicule.php");
        exit();
    }

    // Insertion du véhicule (sans les champs année et kilometrage)
    $stmt = $pdo->prepare("
        INSERT INTO c_vehicules
        (user_id, marque, modele, motorisation, immatriculation,
         date_premiere_immatriculation, date_achat, kilometrage_achat,
         controle_technique_date, controle_technique_prochain_date)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $_SESSION['user_id'], $marque, $modele, $motorisation, $immatriculation,
        $date_premiere_immatriculation, $date_achat, $kilometrage_achat,
        $controle_technique_date, $controle_technique_prochain_date
    ]);

    $_SESSION['success'] = "Véhicule ajouté avec succès !";
    header("Location: dashboard.php");
    exit();
} catch (Exception $e) {
    $_SESSION['error'] = "Erreur lors de l'ajout du véhicule : " . $e->getMessage();
    header("Location: ajouter-vehicule.php");
    exit();
}
?>