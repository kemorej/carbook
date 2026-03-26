<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Validation des données reçues
$required_fields = ['id', 'vehicule_id', 'date', 'objet', 'montant', 'kilometrage'];
$errors = [];

foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        $errors[] = "Le champ $field est obligatoire.";
    }
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header("Location: modifier-entretien.php?id=" . $_POST['id']);
    exit();
}

// Nettoyage des données
$id = intval($_POST['id']);
$vehicule_id = intval($_POST['vehicule_id']);
$date = $_POST['date'];
$objet = trim($_POST['objet']);
$adresse_id = !empty($_POST['adresse_id']) ? intval($_POST['adresse_id']) : null;
$montant = floatval($_POST['montant']);
$kilometrage = intval($_POST['kilometrage']);
$facture_url = !empty($_POST['facture_url']) ? trim($_POST['facture_url']) : null;
$notes = !empty($_POST['notes']) ? trim($_POST['notes']) : null;

// Vérifications supplémentaires
if ($montant <= 0) {
    $errors[] = "Le montant doit être supérieur à 0.";
}

if ($kilometrage < 0) {
    $errors[] = "Le kilométrage ne peut pas être négatif.";
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header("Location: modifier-entretien.php?id=" . $id);
    exit();
}

try {
    // Vérification que l'entretien appartient bien à l'utilisateur
    $stmt = $pdo->prepare("
        SELECT e.id
        FROM c_entretiens e
        JOIN c_vehicules v ON e.vehicule_id = v.id
        WHERE e.id = ? AND v.user_id = ?
    ");
    $stmt->execute([$id, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        throw new Exception("Entretien introuvable ou non autorisé.");
    }

    // Mise à jour de l'entretien
    $stmt = $pdo->prepare("
        UPDATE c_entretiens
        SET date = ?, objet = ?, adresse_id = ?, montant = ?, kilometrage = ?, facture_url = ?, notes = ?
        WHERE id = ?
    ");
    $stmt->execute([$date, $objet, $adresse_id, $montant, $kilometrage, $facture_url, $notes, $id]);

    // Mise à jour du kilométrage du véhicule si nécessaire
    $stmt = $pdo->prepare("
        UPDATE c_vehicules
        SET kilometrage = GREATEST(kilometrage, ?)
        WHERE id = ?
    ");
    $stmt->execute([$kilometrage, $vehicule_id]);

    // Redirection vers la liste des entretiens
    header("Location: entretiens.php?id=$vehicule_id");
    exit();
} catch (Exception $e) {
    $_SESSION['error'] = "Une erreur est survenue : " . $e->getMessage();
    header("Location: modifier-entretien.php?id=" . $id);
    exit();
}
?>
