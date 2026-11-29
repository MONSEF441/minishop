<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$product = $id > 0 ? getProductById($pdo, $id) : null;

if (!$product) {
    die('Produit introuvable.');
}

// Met à jour la liste des 3 derniers produits consultés dans un cookie (encodage JSON)
$recentIds = [];
if (!empty($_COOKIE['minishop_recent_products'])) {
    $decoded = json_decode($_COOKIE['minishop_recent_products'], true);
    if (is_array($decoded)) {
        $recentIds = array_map('intval', $decoded);
    }
}

// Retire l'ID s'il est déjà présent, le place en tête, puis garde 3 éléments max
$recentIds = array_values(array_diff($recentIds, [$id]));
array_unshift($recentIds, $id);
$recentIds = array_slice($recentIds, 0, 3);
setSimpleCookie('minishop_recent_products', json_encode($recentIds), 30);

$theme = getTheme();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($product['name']) ?> - MiniShop</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?= $theme === 'dark' ? 'dark' : '' ?>" >
    <p><a href="index.php">Retour au catalogue</a> | <a href="cart.php">Panier</a></p>

    <h1><?= htmlspecialchars($product['name']) ?></h1>
    <p><strong>Slug :</strong> <?= htmlspecialchars(makeSlug($product['name'])) ?></p>
    <p><strong>Prix :</strong> <?= htmlspecialchars(formatPrice((float) $product['price'])) ?></p>
    <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>

    <form method="post" action="cart.php">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
        <label>Quantité : <input type="number" name="quantity" value="1" min="1" style="width: 60px;"></label>
        <button type="submit">Ajouter au panier</button>
    </form>
</body>
</html>
