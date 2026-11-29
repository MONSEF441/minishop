<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$error = '';
$rememberedEmail = $_COOKIE['minishop_email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $rememberEmail = isset($_POST['remember_email']);

    // Met à jour ou supprime le cookie « Se souvenir de mon e-mail »
    if ($rememberEmail) {
        setSimpleCookie('minishop_email', $email, 30);
        $rememberedEmail = $email;
    } else {
        deleteSimpleCookie('minishop_email');
        $rememberedEmail = '';
    }

    $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        // Régénère l'ID de session lors de la connexion
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        header('Location: index.php');
        exit;
    }

    $error = 'E-mail ou mot de passe incorrect.';
}

$theme = getTheme();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - MiniShop</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?= $theme === 'dark' ? 'dark' : '' ?>">
    <h1>Connexion</h1>
    <p><a href="index.php">Catalogue</a> | <a href="register.php">Inscription</a></p>

    <?php if ($error !== ''): ?>
        <p style="color: red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post">
        <p>
            <label>E-mail :
                <input type="email" name="email" value="<?= htmlspecialchars($rememberedEmail) ?>" required>
            </label>
        </p>
        <p>
            <label>Mot de passe :
                <input type="password" name="password" required>
            </label>
        </p>
        <p>
            <label>
                <input type="checkbox" name="remember_email" <?= $rememberedEmail !== '' ? 'checked' : '' ?>>
                Se souvenir de mon e-mail
            </label>
        </p>
        <button type="submit">Se connecter</button>
    </form>
</body>
</html>
