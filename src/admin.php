<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// Vérifie que l'utilisateur est connecté et a bien le rôle admin
requireLogin();
if (!isAdmin()) {
    die('Accès réservé aux administrateurs.');
}

$message = '';
$error = '';
$editProduct = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float) ($_POST['price'] ?? 0);
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

    if ($action === 'create') {
        if ($name === '' || $price <= 0) {
            $error = 'Veuillez saisir un nom valide et un prix supérieur à 0.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO products (name, description, price) VALUES (:name, :description, :price)'
            );
            $stmt->execute([
                'name' => $name,
                'description' => $description,
                'price' => $price,
            ]);
            $message = 'Produit ajouté avec succès.';
        }
    } elseif ($action === 'update' && $id > 0) {
        if ($name === '' || $price <= 0) {
            $error = 'Veuillez saisir un nom valide et un prix supérieur à 0.';
        } else {
            $stmt = $pdo->prepare(
                'UPDATE products SET name = :name, description = :description, price = :price WHERE id = :id'
            );
            $stmt->execute([
                'id' => $id,
                'name' => $name,
                'description' => $description,
                'price' => $price,
            ]);
            $message = 'Produit modifié avec succès.';
        }
    } elseif ($action === 'delete' && $id > 0) {
        $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $message = 'Produit supprimé avec succès.';
    }
}

// Charge le produit à modifier si le lien « Modifier » (?edit=ID) est cliqué
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    if ($editId > 0) {
        $editProduct = getProductById($pdo, $editId);
    }
}

$products = getProducts($pdo);
$theme = getTheme();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des produits (Admin) - MiniShop</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?= $theme === 'dark' ? 'dark' : '' ?>">
    <p>
        <a href="index.php">Catalogue</a> |
        <a href="cart.php">Panier</a> |
        <a href="orders.php">Mes commandes</a> |
        <a href="logout.php">Déconnexion</a>
    </p>

    <h1>Gestion des produits (Admin)</h1>

    <?php if ($message !== ''): ?>
        <p style="color: green;"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p style="color: red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <h2><?= $editProduct ? 'Modifier un produit' : 'Ajouter un produit' ?></h2>
    <form method="post">
        <input type="hidden" name="action" value="<?= $editProduct ? 'update' : 'create' ?>">
        <?php if ($editProduct): ?>
            <input type="hidden" name="id" value="<?= (int) $editProduct['id'] ?>">
        <?php endif; ?>

        <p>
            <label>Nom :
                <input type="text" name="name" value="<?= htmlspecialchars($editProduct['name'] ?? '') ?>" required>
            </label>
        </p>
        <p>
            <label>Prix (MAD) :
                <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($editProduct['price'] ?? '') ?>" required>
            </label>
        </p>
        <p>
            <label>Description :<br>
                <textarea name="description" rows="3" cols="40"><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea>
            </label>
        </p>

        <button type="submit"><?= $editProduct ? 'Enregistrer les modifications' : 'Ajouter' ?></button>
        <?php if ($editProduct): ?>
            <a href="admin.php">Annuler</a>
        <?php endif; ?>
    </form>

    <h2>Liste des produits</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nom</th>
                <th>Prix</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><?= (int) $p['id'] ?></td>
                    <td><?= htmlspecialchars($p['name']) ?></td>
                    <td><?= htmlspecialchars(formatPrice((float) $p['price'])) ?></td>
                    <td>
                        <a href="admin.php?edit=<?= (int) $p['id'] ?>">Modifier</a>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
