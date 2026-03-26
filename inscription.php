<?php
require_once 'config.php';

$email = '';
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    if (empty($email)) {
        $error = "L'email est obligatoire.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "L'email n'est pas valide.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM c_users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Un compte existe déjà avec cet email.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO c_users (email) VALUES (?)");
                $stmt->execute([$email]);
                $success = true;
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de l'inscription : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Carnet d'Entretien</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h1>Inscription</h1>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success">
                Votre compte a été créé avec succès !
                <a href="index.php">Connectez-vous maintenant</a>.
            </div>
        <?php else: ?>
            <p>Entrez votre email pour créer un compte.</p>
            <form action="inscription.php" method="post">
                <label for="email">Email :</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
                <button type="submit" class="btn">S'inscrire</button>
            </form>
            <p>Déjà inscrit ? <a href="index.php">Connectez-vous</a>.</p>
        <?php endif; ?>
    </div>
</body>
</html>
