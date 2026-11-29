<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// Page protégée : oblige l'utilisateur à être connecté
requireLogin();

// Initialise le panier dans la session sous forme id_produit => quantité
if (!isset($_SESSION['panier']) || !is_array($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;

    if ($action === 'add' && $productId > 0) {
        $qty = max(1, (int) ($_POST['quantity'] ?? 1));
        if (getProductById($pdo, $productId)) {
            $_SESSION['panier'][$productId] = ($_SESSION['panier'][$productId] ?? 0) + $qty;
            $message = 'Produit ajouté au panier.';
        }
    } elseif ($action === 'update' && $productId > 0) {
        $qty = (int) ($_POST['quantity'] ?? 1);
        if ($qty <= 0) {
            unset($_SESSION['panier'][$productId]);
        } else {
            $_SESSION['panier'][$productId] = $qty;
        }
        $message = 'Quantité mise à jour.';
    } elseif ($action === 'remove' && $productId > 0) {
        unset($_SESSION['panier'][$productId]);
        $message = 'Produit retiré du panier.';
    } elseif ($action === 'clear') {
        $_SESSION['panier'] = [];
        $message = 'Panier vidé.';
    } elseif ($action === 'checkout') {
        $items = getCartItems($pdo, $_SESSION['panier']);

        if (empty($items)) {
            $error = 'Votre panier est vide.';
        } else {
            $total = array_sum(array_column($items, 'subtotal'));

            try {
                // Démarre une transaction PDO pour enregistrer commande + lignes ensemble
                $pdo->beginTransaction();

                $insertOrder = $pdo->prepare(
                    'INSERT INTO commandes (user_id, total) VALUES (:user_id, :total)'
                );
                $insertOrder->execute([
                    'user_id' => (int) $_SESSION['user']['id'],
                    'total' => $total,
                ]);

                $orderId = (int) $pdo->lastInsertId();

                $insertLine = $pdo->prepare(
                    'INSERT INTO lignes_commande (commande_id, product_id, quantity, unit_price)
                     VALUES (:commande_id, :product_id, :quantity, :unit_price)'
                );

                foreach ($items as $item) {
                    $insertLine->execute([
                        'commande_id' => $orderId,
                        'product_id' => (int) $item['product']['id'],
                        'quantity' => (int) $item['quantity'],
                        'unit_price' => (float) $item['product']['price'],
                    ]);
                }

                // Valide la transaction et vide le panier
                $pdo->commit();
                $_SESSION['panier'] = [];
                $message = "Commande #$orderId validée avec succès !";
            } catch (Exception $e) {
                // Annule tout en cas d'erreur
                $pdo->rollBack();
                $error = 'Erreur lors de la validation de la commande : ' . $e->getMessage();
            }
        }
    }
}

$items = getCartItems($pdo, $_SESSION['panier']);
$total = array_sum(array_column($items, 'subtotal'));
$theme = getTheme();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Panier - MiniShop</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?= $theme === 'dark' ? 'dark' : '' ?>">
    <p>
        <a href="index.php">Catalogue</a> |
        <a href="orders.php">Mes commandes</a> |
        <a href="logout.php">Déconnexion</a>
    </p>

    <h1>Mon panier</h1>

    <?php if ($message !== ''): ?>
        <p style="color: green;"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p style="color: red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if (empty($items)): ?>
        <p>Votre panier est vide.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Prix unitaire</th>
                    <th>Quantité</th>
                    <th>Sous-total</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['product']['name']) ?></td>
                        <td><?= htmlspecialchars(formatPrice((float) $item['product']['price'])) ?></td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="product_id" value="<?= (int) $item['product']['id'] ?>">
                                <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>" min="0" style="width: 60px;">
                                <button type="submit">Modifier</button>
                            </form>
                        </td>
                        <td><?= htmlspecialchars(formatPrice((float) $item['subtotal'])) ?></td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="product_id" value="<?= (int) $item['product']['id'] ?>">
                                <button type="submit">Retirer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h3>Total général : <?= htmlspecialchars(formatPrice((float) $total)) ?></h3>

        <form method="post" style="display:inline;">
            <input type="hidden" name="action" value="checkout">
            <button type="submit">Valider la commande</button>
        </form>

        <form method="post" style="display:inline;">
            <input type="hidden" name="action" value="clear">
            <button type="submit">Vider le panier</button>
        </form>
    <?php endif; ?>
</body>
</html>
