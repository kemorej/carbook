<?php
session_start();
require_once 'config.php';

$email = $_GET['email'] ?? '';
$error = '';

if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false && isset($_SESSION['dev_code'])) {
    $code = $_SESSION['dev_code'];
    $email = $_SESSION['dev_email'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $code = $_POST['code'];

    try {
        $stmt = $pdo->prepare("
            SELECT id, login_code, login_code_expires
            FROM c_users
            WHERE email = ?
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user &&
            $user['login_code'] === $code &&
            strtotime($user['login_code_expires']) > time()) {

            $_SESSION['user_id'] = $user['id'];

            // Réinitialisation du code
            $stmt = $pdo->prepare("
                UPDATE c_users
                SET login_code = NULL, login_code_expires = NULL
                WHERE id = ?
            ");
            $stmt->execute([$user['id']]);

            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Code invalide ou expiré.";
        }
    } catch (Exception $e) {
        $error = "Erreur lors de la vérification : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification du code</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <h1>Vérification du code</h1>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false && isset($_SESSION['dev_code'])): ?>
            <div class="success">
                <strong>Mode développement :</strong>
                Votre code est <strong><?= $_SESSION['dev_code'] ?></strong>
            </div>
        <?php endif; ?>

        <p>Un code à 6 chiffres a été envoyé à <?= htmlspecialchars($email) ?>.</p>

        <form action="verify_code.php" method="post">
            <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
            <label for="code">Code :</label>
            <input type="text" id="code" name="code" pattern="\d{6}" maxlength="6" required>
            <button type="submit" class="btn">Se connecter</button>
        </form>

        <p style="margin-top: 20px;">
            <a href="index.php">Retour à la page de connexion</a>
        </p>
    </div>
</body>
</html>
