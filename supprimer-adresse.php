<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$adresse_id = $_GET['id'] ?? 0;

try {
    // Vérification que l'adresse appartient bien à l'utilisateur
    $stmt = $pdo->prepare("SELECT * FROM c_adresses WHERE id = ? AND user_id = ?");
    $stmt->execute([$adresse_id, $_SESSION['user_id']]);
    $adresse = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$adresse) {
        throw new Exception("Adresse introuvable ou non autorisée.");
    }

    // Vérification que l'adresse n'est pas utilisée
    if ($adresse['type'] === 'garage') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM c_entretiens WHERE adresse_id = ?");
        $stmt->execute([$adresse_id]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Cette adresse est utilisée dans des entretiens et ne peut pas être supprimée.");
        }
    }

    if ($adresse['type'] === 'assureur') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM c_contrats_assurance WHERE assureur_id = ?");
        $stmt->execute([$adresse_id]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Cette adresse est utilisée dans des contrats d'assurance et ne peut pas être supprimée.");
        }
    }

    // Suppression de l'adresse
    $stmt = $pdo->prepare("DELETE FROM c_adresses WHERE id = ?");
    $stmt->execute([$adresse_id]);

    $_SESSION['success'] = "Adresse supprimée avec succès !";
    header("Location: adresses.php");
    exit();
} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    header("Location: adresses.php");
    exit();
}
?>
