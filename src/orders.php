<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// Page protégée : oblige l'utilisateur à être connecté
requireLogin();

$stmt = $pdo->prepare(
    'SELECT * FROM commandes WHERE user_id = :user_id ORDER BY created_at DESC'
);
$stmt->execute(['user_id' => (int) $_SESSION['user']['id']]);
$orders = $stmt->fetchAll();

$theme = getTheme();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes commandes - MiniShop</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?= $theme === 'dark' ? 'dark' : '' ?>">
    <p>
        <a href="index.php">Catalogue</a> |
        <a href="cart.php">Panier</a> |
        <a href="logout.php">Déconnexion</a>
    </p>

    <h1>Mes commandes</h1>

    <?php if (empty($orders)): ?>
        <p>Vous n'avez pas encore passé de commande.</p>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <div style="border: 1px solid #999; padding: 10px; margin-bottom: 12px;">
                <strong>Commande #<?= (int) $order['id'] ?></strong> —
                Total : <strong><?= htmlspecialchars(formatPrice((float) $order['total'])) ?></strong> —
                Date : <?= htmlspecialchars($order['created_at']) ?>

                <?php
                $linesStmt = $pdo->prepare(
                    'SELECT lc.quantity, lc.unit_price, p.name
                     FROM lignes_commande lc
                     JOIN products p ON p.id = lc.product_id
                     WHERE lc.commande_id = :cid'
                );
                $linesStmt->execute(['cid' => (int) $order['id']]);
                $lines = $linesStmt->fetchAll();
                ?>
                <ul>
                    <?php foreach ($lines as $line): ?>
                        <li>
                            <?= htmlspecialchars($line['name']) ?> × <?= (int) $line['quantity'] ?>
                            (<?= htmlspecialchars(formatPrice((float) $line['unit_price'])) ?>)
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
