<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Validation des données reçues
$required_fields = ['vehicule_id', 'date', 'objet', 'montant', 'kilometrage'];
$errors = [];

foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        $errors[] = "Le champ $field est obligatoire.";
    }
}

// Validation supplémentaire
if (!empty($_POST['montant']) && $_POST['montant'] <= 0) {
    $errors[] = "Le montant doit être supérieur à 0.";
}

if (!empty($_POST['kilometrage']) && $_POST['kilometrage'] < 0) {
    $errors[] = "Le kilométrage ne peut pas être négatif.";
}

if (!empty($_POST['facture_url']) && !filter_var($_POST['facture_url'], FILTER_VALIDATE_URL)) {
    $errors[] = "L'URL de la facture n'est pas valide.";
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['form_data'] = $_POST;
    header("Location: ajouter-entretien.php?vehicule_id=" . $_POST['vehicule_id']);
    exit();
}

// Nettoyage des données
$vehicule_id = intval($_POST['vehicule_id']);
$date = $_POST['date'];
$objet = trim($_POST['objet']);
$adresse_id = !empty($_POST['adresse_id']) ? intval($_POST['adresse_id']) : null;
$montant = floatval($_POST['montant']);
$kilometrage = intval($_POST['kilometrage']);
$facture_url = !empty($_POST['facture_url']) ? trim($_POST['facture_url']) : null;
$notes = !empty($_POST['notes']) ? trim($_POST['notes']) : null;

// Vérification que le véhicule appartient bien à l'utilisateur
try {
    $stmt = $pdo->prepare("SELECT id FROM c_vehicules WHERE id = ? AND user_id = ?");
    $stmt->execute([$vehicule_id, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        throw new Exception("Véhicule introuvable ou non autorisé.");
    }

    // Début de transaction
    $pdo->beginTransaction();

    // Insertion dans la base de données
    $stmt = $pdo->prepare("
        INSERT INTO c_entretiens
        (vehicule_id, date, objet, adresse_id, montant, kilometrage, facture_url, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$vehicule_id, $date, $objet, $adresse_id, $montant, $kilometrage, $facture_url, $notes]);

    // Mise à jour du kilométrage du véhicule SI le nouveau kilométrage est supérieur
    if ($kilometrage > $vehicule['kilometrage']) {
        $stmt = $pdo->prepare("
            UPDATE c_vehicules
            SET kilometrage = ?
            WHERE id = ?
        ");
        $stmt->execute([$kilometrage, $vehicule_id]);
    }

    // Validation de la transaction
    $pdo->commit();

    header("Location: entretiens.php?id=$vehicule_id");
    exit();

} catch (PDOException $e) {
    // Annulation en cas d'erreur
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // En production, vous pourriez vouloir logger cette erreur
    error_log("Erreur PDO: " . $e->getMessage());
    $_SESSION['error'] = "Une erreur est survenue. Veuillez réessayer plus tard.";
    header("Location: ajouter-entretien.php?vehicule_id=" . $vehicule_id);
    exit();

} catch (Exception $e) {
    // Annulation en cas d'erreur
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION['error'] = $e->getMessage();
    header("Location: ajouter-entretien.php?vehicule_id=" . $vehicule_id);
    exit();
}
?>
