CREATE DATABASE IF NOT EXISTS minishop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE minishop;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commandes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_commandes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lignes_commande (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_lignes_commande FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    CONSTRAINT fk_lignes_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO users (name, email, password_hash, role) VALUES
('Admin MiniShop', 'admin@minishop.test', '$2y$10$f1LqcKRng43N6ocBFTS/ou042CCxUTjw.nt1vstxF4tHXrJ450PUK', 'admin'),
('Client Test', 'client@minishop.test', '$2y$10$8aEUwBZxVUsljF/3dw3H0eOaOMlMclhmttYwjhWD90N/EGuEGGR.6', 'user');

INSERT INTO products (name, description, price) VALUES
('Clé USB 64 Go', 'Clé USB haute vitesse idéale pour transférer rapidement documents, cours et fichiers multimédia au quotidien.', 85.00),
('Souris sans fil', 'Souris ergonomique sans fil avec capteur optique précis et autonomie longue durée pour le travail et les études.', 140.00),
('Clavier mécanique', 'Clavier mécanique compact offrant une frappe réactive et confortable pour la programmation et la bureautique.', 420.00),
('Casque audio', 'Casque circum-aural léger avec coussinets doux et son clair pour appels, musique et concentration.', 290.00),
('Webcam HD 1080p', 'Caméra Full HD avec microphone intégré et mise au point automatique pour visioconférences et cours en ligne.', 250.00),
('Support ordinateur portable', 'Support en aluminium réglable en hauteur pour améliorer la posture et favoriser la dissipation thermique.', 195.00),
('Disque SSD externe 500 Go', 'Stockage externe SSD compact et résistant aux chocs pour sauvegardes rapides et projets volumineux.', 680.00),
('Tapis de souris XL', 'Grand tapis de souris antidérapant avec bords cousus offrant un glissement fluide pour clavier et souris.', 75.00);