# MiniShop — Prototype de boutique en ligne (PHP 8 & MySQL / PDO)

Prototype d'application e-commerce développé en PHP 8 natif avec base de données MySQL via PDO, réalisé dans le cadre du module **Travaux pratiques PHP – Licence IDAI**.

---

## 1. Prérequis

- **PHP 8.x**
- **MySQL / MariaDB**
- Serveur local type **XAMPP**, **WAMP** ou **Laragon**

---

## 2. Installation

1. Copier le dossier `minishop` dans le répertoire racine du serveur web local :
   - XAMPP : `C:\xampp\htdocs\minishop`
   - WAMP : `C:\wamp64\www\minishop`
   - Laragon : `C:\laragon\www\minishop`
2. Démarrer **Apache** et **MySQL** depuis le panneau de contrôle.
3. Ouvrir **phpMyAdmin** (`http://localhost/phpmyadmin`) et importer le fichier `minishop.sql` pour créer la base `minishop`, les tables (`users`, `products`, `commandes`, `lignes_commande`) et les données de test.
4. Vérifier les paramètres de connexion dans `config/db.php` (`$host`, `$dbname`, `$username`, `$password`).
5. Ouvrir l'application dans le navigateur :
   ```
   http://localhost/minishop/index.php
   ```

---

## 3. Comptes de test

| Rôle | E-mail | Mot de passe |
| :--- | :--- | :--- |
| **Administrateur** | `admin@minishop.test` | `123456` |
| **Client** | `client@minishop.test` | `123456` |

*(Vous pouvez également créer un nouveau compte via la page `register.php`.)*

---

## 4. Structure du projet

```text
minishop/
├── database/
│   └── minishop.sql       # Script SQL de création des tables et données de test
├── src/
│   ├── assets/
│   │   └── style.css      # Feuille de style (thèmes clair et sombre)
│   ├── config/
│   │   └── db.php         # Connexion centralisée PDO avec gestion des exceptions
│   ├── includes/
│   │   └── functions.php  # Fonctions métier, accès PDO, formatage, cookies et sécurité
│   ├── index.php          # Catalogue, recherche, thème et derniers produits consultés
│   ├── product.php        # Détail d'un produit et mise à jour de l'historique récent
│   ├── cart.php           # Gestion du panier en session et validation de commande (transaction)
│   ├── orders.php         # Historique des commandes de l'utilisateur connecté
│   ├── admin.php          # CRUD des produits réservé aux administrateurs
│   ├── login.php          # Connexion utilisateur + option « Se souvenir de mon e-mail »
│   ├── register.php       # Inscription utilisateur avec hachage de mot de passe
│   └── logout.php         # Déconnexion et destruction complète de la session
└── README.md              # Documentation du projet
```

---

## 5. Fonctionnalités réalisées

- **Authentification & Sessions** : inscription (`password_hash`), connexion (`password_verify`), régénération de l'identifiant de session (`session_regenerate_id`), protection des pages sensibles (`cart.php`, `orders.php`, `admin.php`) et destruction complète de la session à la déconnexion.
- **Catalogue de produits** : affichage depuis MySQL via PDO, recherche par mot-clé insensible à la casse, résumé limité à 100 caractères (`...`), génération automatique d'un slug et formatage des prix en `MAD`.
- **Administration (CRUD)** : ajout, modification et suppression de produits pour le rôle `admin`.
- **Panier & Commandes** : stockage dans `$_SESSION['panier']` (`id_produit => quantité`), mise à jour des quantités, suppression d'articles, calcul du total général et enregistrement des commandes dans `commandes` et `lignes_commande` via une **transaction PDO**.
- **Préférences utilisateur (Cookies)** : mémorisation du thème (`clair` / `sombre`) pendant 30 jours, sauvegarde de la dernière recherche, affichage des 3 derniers produits consultés (encodés en JSON) et mémorisation de l'e-mail de connexion.
- **Sécurité** : requêtes préparées PDO contre les injections SQL, échappement HTML (`htmlspecialchars`) contre les failles XSS et options sécurisées sur les cookies (`httponly`, `samesite`).
