<?php

// Formate un prix en MAD (ex: 1 250,00 MAD)
function formatPrice(float $price): string
{
    return number_format($price, 2, ',', ' ') . ' MAD';
}

// Coupe une description à 100 caractères maximum suivis de "..."
function shortDescription(string $text, int $maxLength = 100): string
{
    $text = trim($text);
    if (mb_strlen($text, 'UTF-8') <= $maxLength) {
        return $text;
    }
    return mb_substr($text, 0, $maxLength, 'UTF-8') . '...';
}

// Génère un slug simple (ex: "Clé USB 64 Go" -> "cle-usb-64-go")
function makeSlug(string $name): string
{
    $text = mb_strtolower($name, 'UTF-8');
    $replacements = [
        'à' => 'a', 'â' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i',
        'ô' => 'o', 'ö' => 'o',
        'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c',
    ];
    $text = strtr($text, $replacements);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

// Crée un cookie avec expiration, chemin, httponly et samesite
function setSimpleCookie(string $name, string $value, int $days = 30): void
{
    setcookie($name, $value, [
        'expires' => time() + ($days * 86400),
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// Supprime un cookie en mettant une date d'expiration passée
function deleteSimpleCookie(string $name): void
{
    setcookie($name, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// Lit le thème enregistré dans le cookie ("light" ou "dark")
function getTheme(): string
{
    if (isset($_COOKIE['minishop_theme']) && in_array($_COOKIE['minishop_theme'], ['light', 'dark'], true)) {
        return $_COOKIE['minishop_theme'];
    }
    return 'light';
}

// Redirige vers login.php si l'utilisateur n'est pas connecté
function requireLogin(): void
{
    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}

// Vérifie si l'utilisateur connecté a le rôle admin
function isAdmin(): bool
{
    return !empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin';
}

// Récupère tous les produits ou filtre par mot-clé (insensible à la casse)
function getProducts(PDO $pdo, string $keyword = ''): array
{
    if ($keyword !== '') {
    $kw = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
    $sql = 'SELECT * FROM products WHERE LOWER(name) LIKE :kw1 OR LOWER(description) LIKE :kw2 ORDER BY id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'kw1' => $kw,
        'kw2' => $kw,
    ]);
    return $stmt->fetchAll();
}

    $stmt = $pdo->query('SELECT * FROM products ORDER BY id ASC');
    return $stmt->fetchAll();
}

// Récupère un seul produit par son identifiant
function getProductById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $product = $stmt->fetch();
    return $product ?: null;
}

// Transforme $_SESSION['panier'] (id => quantité) en lignes détaillées avec sous-totaux
function getCartItems(PDO $pdo, array $cart): array
{
    if (empty($cart)) {
        return [];
    }

    $ids = array_map('intval', array_keys($cart));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    $items = [];
    foreach ($products as $product) {
        $id = (int) $product['id'];
        $qty = (int) ($cart[$id] ?? 0);
        if ($qty > 0) {
            $subtotal = (float) $product['price'] * $qty;
            $items[] = [
                'product' => $product,
                'quantity' => $qty,
                'subtotal' => $subtotal,
            ];
        }
    }

    return $items;
}
