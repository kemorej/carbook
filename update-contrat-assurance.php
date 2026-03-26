<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Validation des données reçues
$required_fields = ['contrat_id', 'vehicule_id', 'assureur_id', 'numero_contrat', 'date_debut', 'date_fin', 'montant_cotisation'];
$errors = [];

foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        $errors[] = "Le champ $field est obligatoire.";
    }
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header("Location: modifier-contrat-assurance.php?id=" . $_POST['contrat_id']);
    exit();
}

// Nettoyage des données
$contrat_id = intval($_POST['contrat_id']);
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
    header("Location: modifier-contrat-assurance.php?id=" . $contrat_id);
    exit();
}

try {
    // Vérification que le contrat appartient bien à l'utilisateur
    $stmt = $pdo->prepare("
        SELECT c.id
        FROM c_contrats_assurance c
        JOIN c_vehicules v ON c.vehicule_id = v.id
        WHERE c.id = ? AND v.user_id = ?
    ");
    $stmt->execute([$contrat_id, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        throw new Exception("Contrat introuvable ou non autorisé.");
    }

    // Vérification que l'assureur existe et est bien un assureur
    $stmt = $pdo->prepare("SELECT id FROM c_adresses WHERE id = ? AND type = 'assureur' AND user_id = ?");
    $stmt->execute([$assureur_id, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        throw new Exception("Assureur introuvable ou non autorisé.");
    }

    // Début de transaction
    $pdo->beginTransaction();

    // Mise à jour du contrat
    $stmt = $pdo->prepare("
        UPDATE c_contrats_assurance
        SET assureur_id = ?, numero_contrat = ?, date_debut = ?, date_fin = ?,
            montant_cotisation = ?, frequence_paiement = ?, mode_paiement = ?,
            bonus_malus = ?, notes = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $assureur_id, $numero_contrat, $date_debut, $date_fin,
        $montant_cotisation, $frequence_paiement, $mode_paiement,
        $bonus_malus, $notes, $contrat_id
    ]);

    // Suppression des garanties existantes
    $stmt = $pdo->prepare("DELETE FROM c_garanties_contrat WHERE contrat_id = ?");
    $stmt->execute([$contrat_id]);

    // Insertion des nouvelles garanties
    if (!empty($_POST['garanties'])) {
        foreach ($_POST['garanties'] as $garantie_id => $garantie_data) {
            $inclus = !empty($garantie_data['inclus']);
            $franchise = !empty($garantie_data['franchise']) ? floatval($garantie_data['franchise']) : null;
            $plafond = !empty($garantie_data['plafond']) ? floatval($garantie_data['plafond']) : null;

            if ($inclus) {
                $stmt = $pdo->prepare("
                    INSERT INTO c_garanties_contrat
                    (contrat_id, type_garantie_id, franchise, plafond, inclus)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$contrat_id, $garantie_id, $franchise, $plafond, $inclus]);
            }
        }
    }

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
    header("Location: modifier-contrat-assurance.php?id=" . $contrat_id);
    exit();
}
?>
