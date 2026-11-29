<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Veuillez remplir tous les champs.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse e-mail invalide.';
    } else {
        // Vérifie si l'e-mail existe déjà avec une requête préparée
        $check = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $check->execute(['email' => $email]);

        if ($check->fetch()) {
            $error = 'Cet e-mail est déjà utilisé.';
        } else {
            // Hache le mot de passe avant de l'enregistrer en base
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $insert = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :hash, :role)'
            );
            $insert->execute([
                'name' => $name,
                'email' => $email,
                'hash' => $hash,
                'role' => 'user',
            ]);

            $success = 'Compte créé avec succès. Vous pouvez maintenant vous connecter.';
        }
    }
}

$theme = getTheme();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inscription - MiniShop</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?= $theme === 'dark' ? 'dark' : '' ?>">
    <h1>Inscription</h1>
    <p><a href="index.php">Catalogue</a> | <a href="login.php">Connexion</a></p>

    <?php if ($error !== ''): ?>
        <p style="color: red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <p style="color: green;"><?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <form method="post">
        <p><label>Nom : <input type="text" name="name" required></label></p>
        <p><label>E-mail : <input type="email" name="email" required></label></p>
        <p><label>Mot de passe : <input type="password" name="password" required></label></p>
        <button type="submit">S'inscrire</button>
    </form>
</body>
</html>
