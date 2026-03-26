<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carnet d'Entretien - Connexion</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h1>Connexion</h1>
        <p>Entrez votre email pour recevoir un code de connexion à 6 chiffres.</p>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="error"><?= htmlspecialchars($_SESSION['error']) ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <form action="send_code.php" method="post">
            <label for="email">Email :</label>
            <input type="email" id="email" name="email" required>
            <button type="submit" class="btn">Envoyer le code</button>
        </form>
        <p>Pas encore inscrit ? <a href="inscription.php">Créer un compte</a>.</p>
    </div>
</body>
</html>
