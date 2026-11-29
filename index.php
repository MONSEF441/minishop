<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// 1. Changer le thème (clair ou sombre) pendant 30 jours via un cookie
if (isset($_GET['theme']) && in_array($_GET['theme'], ['light', 'dark'], true)) {
    setSimpleCookie('minishop_theme', $_GET['theme'], 30);
    header('Location: index.php');
    exit;
}

// 2. Rechercher un produit et mémoriser la dernière recherche dans un cookie
if (isset($_GET['q'])) {
    $search = trim($_GET['q']);
    setSimpleCookie('minishop_last_search', $search, 30);
} else {
    $search = $_COOKIE['minishop_last_search'] ?? '';
}

// 3. Récupérer les produits et le thème actuel
$products = getProducts($pdo, $search);
$theme = getTheme();

// 4. Lire les 3 derniers produits consultés depuis le cookie JSON
$recentIds = [];
if (!empty($_COOKIE['minishop_recent_products'])) {
    $decoded = json_decode($_COOKIE['minishop_recent_products'], true);
    if (is_array($decoded)) {
        $recentIds = array_slice(array_map('intval', $decoded), 0, 3);
    }
}

$recentProducts = [];
foreach ($recentIds as $recentId) {
    $found = getProductById($pdo, $recentId);
    if ($found) {
        $recentProducts[] = $found;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Catalogue - MiniShop</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?= $theme === 'dark' ? 'dark' : '' ?>">
    <header>
        <?php if (!empty($_SESSION['user'])): ?>
            Connecté en tant que <strong><?= htmlspecialchars($_SESSION['user']['name']) ?></strong>
            (<?= htmlspecialchars($_SESSION['user']['role']) ?>) |
            <a href="cart.php">Panier</a> |
            <a href="orders.php">Mes commandes</a> |
            <?php if (isAdmin()): ?>
                <a href="admin.php">Admin produits</a> |
            <?php endif; ?>
            <a href="logout.php">Déconnexion</a>
        <?php else: ?>
            <a href="login.php">Connexion</a> |
            <a href="register.php">Inscription</a> |
            <a href="cart.php">Panier</a>
        <?php endif; ?>

        <br><br>
        Thème :
        <a href="index.php?theme=light">Clair</a> |
        <a href="index.php?theme=dark">Sombre</a>
    </header>

    <h1>Catalogue des produits</h1>

    <form method="get" action="index.php">
        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Rechercher un produit...">
        <button type="submit">Rechercher</button>
        <?php if ($search !== ''): ?>
            <a href="index.php?q=">Réinitialiser</a>
        <?php endif; ?>
    </form>

    <?php if (count($products) === 0): ?>
        <p>Aucun produit trouvé.</p>
    <?php else: ?>
        <?php foreach ($products as $product): ?>
            <div class="product-card">
                <h2>
                    <a href="product.php?id=<?= (int) $product['id'] ?>">
                        <?= htmlspecialchars($product['name']) ?>
                    </a>
                </h2>
                <p><small>Slug : <?= htmlspecialchars(makeSlug($product['name'])) ?></small></p>
                <p><?= htmlspecialchars(shortDescription($product['description'])) ?></p>
                <p><strong><?= htmlspecialchars(formatPrice((float) $product['price'])) ?></strong></p>

                <form method="post" action="cart.php">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <input type="number" name="quantity" value="1" min="1" style="width: 60px;">
                    <button type="submit">Ajouter au panier</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($recentProducts)): ?>
        <h2>3 derniers produits consultés</h2>
        <ul>
            <?php foreach ($recentProducts as $recent): ?>
                <li>
                    <a href="product.php?id=<?= (int) $recent['id'] ?>">
                        <?= htmlspecialchars($recent['name']) ?>
                    </a>
                    - <?= htmlspecialchars(formatPrice((float) $recent['price'])) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</body>
</html>
