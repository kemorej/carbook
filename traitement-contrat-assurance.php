<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Validation des données reçues
$required_fields = ['vehicule_id', 'assureur_id', 'numero_contrat', 'date_debut', 'date_fin', 'montant_cotisation'];
$errors = [];

foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        $errors[] = "Le champ $field est obligatoire.";
    }
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['form_data'] = $_POST;
    header("Location: ajouter-contrat-assurance.php?vehicule_id=" . $_POST['vehicule_id']);
    exit();
}

// Nettoyage des données
$vehicule_id = intval($_POST['vehicule_id']);
$assureur_id = intval($_POST['assureur_id']);
$numero_contrat = trim($_POST['numero_contrat']);
$date_debut = $_POST['date_debut'];
$date_fin = $_POST['date_fin'];
$montant_cotisation = floatval($_POST['montant_cotisation']);
$frequence_paiement = $_POST['frequence_paiement'] ?? 'annuelle';
$mode_paiement = $_POST['mode_paiement'] ?? 'prélèvement';
$bonus_malus = intval($_POST['bonus_malus'] ?? 50);
$notes = !empty($_POST['notes']) ? trim($_POST['notes']) : null;

// Validation supplémentaire
if ($montant_cotisation <= 0) {
    $errors[] = "Le montant de la cotisation doit être supérieur à 0.";
}

if (strtotime($date_debut) > strtotime($date_fin)) {
    $errors[] = "La date de début doit être antérieure à la date de fin.";
}

if (strtotime($date_fin) < strtotime(date('Y-m-d'))) {
    $errors[] = "La date de fin ne peut pas être dans le passé.";
}

if ($bonus_malus < 0 || $bonus_malus > 100) {
    $errors[] = "Le bonus-malus doit être compris entre 0 et 100.";
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['form_data'] = $_POST;
    header("Location: ajouter-contrat-assurance.php?vehicule_id=" . $vehicule_id);
    exit();
}

try {
    // Vérification que le véhicule appartient bien à l'utilisateur
    $stmt = $pdo->prepare("SELECT id FROM c_vehicules WHERE id = ? AND user_id = ?");
    $stmt->execute([$vehicule_id, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        throw new Exception("Véhicule introuvable ou non autorisé.");
    }

    // Vérification que l'assureur existe et est bien un assureur
    $stmt = $pdo->prepare("SELECT id FROM c_adresses WHERE id = ? AND type = 'assureur' AND user_id = ?");
    $stmt->execute([$assureur_id, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        throw new Exception("Assureur introuvable ou non autorisé.");
    }

    // Début de transaction
    $pdo->beginTransaction();

    // Insertion du contrat
    $stmt = $pdo->prepare("
        INSERT INTO c_contrats_assurance
        (vehicule_id, assureur_id, numero_contrat, date_debut, date_fin, montant_cotisation,
         frequence_paiement, mode_paiement, bonus_malus, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $vehicule_id, $assureur_id, $numero_contrat, $date_debut, $date_fin,
        $montant_cotisation, $frequence_paiement, $mode_paiement, $bonus_malus, $notes
    ]);

    $contrat_id = $pdo->lastInsertId();

    // Insertion des garanties
    if (!empty($_POST['garanties'])) {
        foreach ($_POST['garanties'] as $garantie_id => $garantie_data) {
            $inclus = !empty($garantie_data['inclus']);
            $franchise = !empty($garantie_data['franchise']) ? floatval($garantie_data['franchise']) : null;
            $plafond = !empty($garantie_data['plafond']) ? floatval($garantie_data['plafond']) : null;

            $stmt = $pdo->prepare("
                INSERT INTO c_garanties_contrat
                (contrat_id, type_garantie_id, franchise, plafond, inclus)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$contrat_id, $garantie_id, $franchise, $plafond, $inclus]);
        }
    }

    // Mise à jour du véhicule avec le contrat
    $stmt = $pdo->prepare("
        UPDATE c_vehicules
        SET contrat_assurance_id = ?
        WHERE id = ?
    ");
    $stmt->execute([$contrat_id, $vehicule_id]);

    // Validation de la transaction
    $pdo->commit();

    header("Location: fiche-vehicule.php?id=$vehicule_id");
    exit();
} catch (Exception $e) {
    // Annulation en cas d'erreur
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION['error'] = "Une erreur est survenue : " . $e->getMessage();
    header("Location: ajouter-contrat-assurance.php?vehicule_id=" . $vehicule_id);
    exit();
}
?>
