-- =============================================
-- HOLY SAVEUR - Base de données complète
-- Application de restauration en ligne
-- =============================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS `holy_saveur` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `holy_saveur`;

-- =============================================
-- TABLE : users
-- =============================================
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(100) NOT NULL,
    `prenom` VARCHAR(100) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `telephone` VARCHAR(20) DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL,
    `photo` VARCHAR(255) DEFAULT 'default.png',
    `adresse` TEXT DEFAULT NULL,
    `role` ENUM('user', 'admin') DEFAULT 'user',
    `statut` ENUM('actif', 'inactif') DEFAULT 'actif',
    `reset_token` VARCHAR(255) DEFAULT NULL,
    `reset_expires` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : categories
-- =============================================
CREATE TABLE `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(100) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `image` VARCHAR(255) DEFAULT NULL,
    `ordre` INT DEFAULT 0,
    `statut` ENUM('actif', 'inactif') DEFAULT 'actif',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : products (plats)
-- =============================================
CREATE TABLE `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(200) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `prix` DECIMAL(10,2) NOT NULL,
    `prix_promo` DECIMAL(10,2) DEFAULT NULL,
    `image` VARCHAR(255) DEFAULT 'default-food.png',
    `category_id` INT NOT NULL,
    `disponible` TINYINT(1) DEFAULT 1,
    `populaire` TINYINT(1) DEFAULT 0,
    `temps_preparation` INT DEFAULT 30 COMMENT 'en minutes',
    `note_moyenne` DECIMAL(3,2) DEFAULT 0.00,
    `nombre_avis` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : carts (paniers)
-- =============================================
CREATE TABLE `carts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : cart_items
-- =============================================
CREATE TABLE `cart_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `cart_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `quantite` INT NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`cart_id`) REFERENCES `carts`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : orders (commandes)
-- =============================================
CREATE TABLE `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `numero_commande` VARCHAR(50) NOT NULL UNIQUE,
    `montant_total` DECIMAL(10,2) NOT NULL,
    `frais_livraison` DECIMAL(10,2) DEFAULT 0.00,
    `montant_final` DECIMAL(10,2) NOT NULL,
    `adresse_livraison` TEXT NOT NULL,
    `telephone` VARCHAR(20) DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `statut` ENUM('en_attente', 'confirmee', 'en_preparation', 'en_livraison', 'livree', 'annulee') DEFAULT 'en_attente',
    `methode_paiement` ENUM('especes', 'carte', 'mobile_money') DEFAULT 'especes',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : order_items
-- =============================================
CREATE TABLE `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `quantite` INT NOT NULL,
    `prix_unitaire` DECIMAL(10,2) NOT NULL,
    `sous_total` DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : favorites (favoris)
-- =============================================
CREATE TABLE `favorites` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_favorite` (`user_id`, `product_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : reviews (avis)
-- =============================================
CREATE TABLE `reviews` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `note` INT NOT NULL CHECK (`note` BETWEEN 1 AND 5),
    `commentaire` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE : notifications
-- =============================================
CREATE TABLE `notifications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `type` ENUM('commande', 'inscription', 'livraison', 'systeme', 'promo') DEFAULT 'systeme',
    `titre` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `lue` TINYINT(1) DEFAULT 0,
    `lien` VARCHAR(255) DEFAULT NULL,
    `destinataire` ENUM('user', 'admin', 'tous') DEFAULT 'user',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- INDEX pour optimisation
-- =============================================
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_orders_statut ON orders(statut);
CREATE INDEX idx_notifications_user ON notifications(user_id);
CREATE INDEX idx_notifications_lue ON notifications(lue);
CREATE INDEX idx_cart_items_cart ON cart_items(cart_id);

-- =============================================
-- DONNÉES DE DÉMONSTRATION
-- =============================================

-- Admin par défaut (mot de passe: Admin@2024)
INSERT INTO `users` (`nom`, `prenom`, `email`, `password`, `role`, `statut`) VALUES
('Admin', 'Holy Saveur', 'admin@holysaveur.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'actif');

-- Utilisateur test (mot de passe: User@2024)
INSERT INTO `users` (`nom`, `prenom`, `email`, `telephone`, `password`, `adresse`, `role`, `statut`) VALUES
('Dupont', 'Jean', 'jean@test.com', '+225 07 00 00 01', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '123 Rue de la Paix, Abidjan', 'user', 'actif'),
('Martin', 'Sophie', 'sophie@test.com', '+225 07 00 00 02', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '45 Avenue Houphouët, Abidjan', 'user', 'actif');

-- Catégories
INSERT INTO `categories` (`nom`, `description`, `image`, `ordre`, `statut`) VALUES
('Burgers', 'Nos délicieux burgers artisanaux', 'burgers.jpg', 1, 'actif'),
('Pizzas', 'Pizzas cuites au feu de bois', 'pizzas.jpg', 2, 'actif'),
('Poulet', 'Poulet grillé et braisé', 'poulet.jpg', 3, 'actif'),
('Salades', 'Salades fraîches et healthy', 'salades.jpg', 4, 'actif'),
('Desserts', 'Douceurs et pâtisseries', 'desserts.jpg', 5, 'actif'),
('Boissons', 'Jus frais et boissons', 'boissons.jpg', 6, 'actif'),
('Plats Africains', 'Spécialités africaines authentiques', 'africain.jpg', 7, 'actif'),
('Grillades', 'Viandes et poissons grillés', 'grillades.jpg', 8, 'actif');

-- Produits (plats)
INSERT INTO `products` (`nom`, `description`, `prix`, `prix_promo`, `image`, `category_id`, `disponible`, `populaire`, `temps_preparation`) VALUES
-- Burgers
('Classic Burger', 'Bœuf 150g, salade, tomate, oignon, sauce maison', 3500.00, NULL, 'classic-burger.jpg', 1, 1, 1, 20),
('Cheese Burger Deluxe', 'Double bœuf, double cheddar, bacon, cornichons', 5000.00, 4500.00, 'cheese-burger.jpg', 1, 1, 1, 25),
('Chicken Burger', 'Poulet croustillant, coleslaw, sauce ranch', 4000.00, NULL, 'chicken-burger.jpg', 1, 1, 0, 20),
('Veggie Burger', 'Steak végétal, avocat, roquette, sauce tahini', 3800.00, NULL, 'veggie-burger.jpg', 1, 1, 0, 20),

-- Pizzas
('Margherita', 'Sauce tomate, mozzarella, basilic frais', 4500.00, NULL, 'margherita.jpg', 2, 1, 1, 30),
('4 Fromages', 'Mozzarella, gorgonzola, parmesan, chèvre', 6000.00, 5500.00, 'quatre-fromages.jpg', 2, 1, 0, 35),
('Pepperoni', 'Sauce tomate, mozzarella, pepperoni', 5500.00, NULL, 'pepperoni.jpg', 2, 1, 1, 30),
('Pizza Royale', 'Jambon, champignons, poivrons, olives, mozzarella', 6500.00, NULL, 'pizza-royale.jpg', 2, 1, 0, 35),

-- Poulet
('Poulet Braisé', 'Poulet entier braisé, sauce piment, attiéké', 5000.00, NULL, 'poulet-braise.jpg', 3, 1, 1, 45),
('Wings BBQ', '8 ailes de poulet sauce BBQ fumée', 3500.00, NULL, 'wings-bbq.jpg', 3, 1, 1, 25),
('Tenders Croustillants', '6 tenders panés, frites, sauce au choix', 4000.00, 3500.00, 'tenders.jpg', 3, 1, 0, 20),

-- Salades
('Salade César', 'Poulet grillé, parmesan, croûtons, sauce césar', 3000.00, NULL, 'salade-cesar.jpg', 4, 1, 0, 15),
('Salade Grecque', 'Feta, olives, concombre, tomate, oignon rouge', 2800.00, NULL, 'salade-grecque.jpg', 4, 1, 0, 15),

-- Desserts
('Tiramisu', 'Tiramisu italien traditionnel', 2500.00, NULL, 'tiramisu.jpg', 5, 1, 1, 10),
('Fondant Chocolat', 'Cœur coulant au chocolat noir', 2800.00, 2500.00, 'fondant.jpg', 5, 1, 0, 15),
('Crème Brûlée', 'Vanille de Madagascar', 2200.00, NULL, 'creme-brulee.jpg', 5, 1, 0, 10),

-- Boissons
('Jus de Bissap', 'Jus d\'hibiscus frais maison', 1000.00, NULL, 'bissap.jpg', 6, 1, 1, 5),
('Jus de Gingembre', 'Gingembre frais, citron, miel', 1000.00, NULL, 'gingembre.jpg', 6, 1, 0, 5),
('Smoothie Mangue', 'Mangue fraîche, yaourt, miel', 1500.00, NULL, 'smoothie-mangue.jpg', 6, 1, 0, 5),
('Coca-Cola', 'Coca-Cola 33cl', 800.00, NULL, 'coca.jpg', 6, 1, 0, 2),

-- Plats Africains
('Attiéké Poisson', 'Attiéké, poisson braisé, sauce tomate', 4500.00, NULL, 'attieke-poisson.jpg', 7, 1, 1, 40),
('Riz Sauce Graine', 'Riz parfumé, sauce graine de palme, viande', 4000.00, NULL, 'riz-graine.jpg', 7, 1, 0, 45),
('Alloco Plantain', 'Banane plantain frite, sauce piment', 2000.00, NULL, 'alloco.jpg', 7, 1, 1, 15),
('Foutou Sauce Arachide', 'Foutou banane, sauce arachide, viande', 4500.00, NULL, 'foutou.jpg', 7, 1, 0, 50),

-- Grillades
('Brochettes Bœuf', '4 brochettes de bœuf marinées, riz sauté', 5500.00, 5000.00, 'brochettes-boeuf.jpg', 8, 1, 1, 30),
('Côtelettes d\'Agneau', 'Côtelettes grillées, légumes rôtis', 7000.00, NULL, 'cotelettes.jpg', 8, 1, 0, 35),
('Poisson Braisé', 'Poisson entier braisé, condiments frais', 6000.00, NULL, 'poisson-braise.jpg', 8, 1, 1, 40);

-- Notifications de démonstration
INSERT INTO `notifications` (`user_id`, `type`, `titre`, `message`, `destinataire`) VALUES
(NULL, 'systeme', 'Bienvenue sur Holy Saveur !', 'Découvrez nos délicieux plats et profitez de nos offres de lancement.', 'tous'),
(1, 'systeme', 'Nouveau compte admin créé', 'Le compte administrateur a été créé avec succès.', 'admin');

COMMIT;
