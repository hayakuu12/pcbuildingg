-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jun 10, 2026 at 01:06 AM
-- Server version: 8.4.7
-- PHP Version: 8.5.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pcbuilding`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `nom`) VALUES
(1, 'GPU'),
(2, 'CPU'),
(3, 'RAM'),
(4, 'Carte mère'),
(5, 'SSD'),
(6, 'Alimentation'),
(7, 'Boîtier'),
(8, 'M.2 NVMe');

-- --------------------------------------------------------

--
-- Table structure for table `commandes`
--

DROP TABLE IF EXISTS `commandes`;
CREATE TABLE IF NOT EXISTS `commandes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `nom_client` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telephone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `adresse` text COLLATE utf8mb4_unicode_ci,
  `ville` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mode_paiement` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL,
  `statut` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_commande` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `recu_virement` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `commandes`
--

INSERT INTO `commandes` (`id`, `reference`, `user_id`, `nom_client`, `telephone`, `adresse`, `ville`, `mode_paiement`, `total`, `statut`, `date_commande`, `recu_virement`) VALUES
(1, 'CMD-1779709907', NULL, 'achraf pasto', '0658585079', '192 حي اكدال', 'MEKNES', 'Paiement à la livraison', 1400.00, 'En cours', '2026-05-25 11:51:47', NULL),
(2, 'CMD-1779746277', 1, 'ghazou youssef', '0617477143', 'Ejkek\r\nDh', 'Mlksjsjdh', 'Paiement en ligne', 62250.00, 'En cours', '2026-05-25 21:57:57', NULL),
(3, 'CMD-1779748281', NULL, 'Test Client Darija', '0661234567', '12 Rue Hassan II, Maarif', 'Casablanca', 'Paiement à la livraison', 3200.00, 'En cours', '2026-05-25 22:31:21', 'VIR-2025-TEST001'),
(4, 'CMD-1779748795', 1, 'ghazou youssef', '0658585079', 'Ejkek\r\nDh', 'Mlksjsjdh', 'Paiement en ligne', 5500.00, 'En cours', '2026-05-25 22:39:55', ''),
(5, 'CMD-1779798507', 2, 'ghazou youssef', '0617477143', '192 حي اكدال\r\n192 agdal meknes', 'MEKNES', 'Paiement à la livraison', 2800.00, 'Livrée', '2026-05-26 12:28:27', 'VIR-2026-\\755'),
(6, 'CMD-1780915836', 4, 'achraf pasto', '0658585079', '192 حي اكدال', 'MEKNES', 'Paiement en ligne', 7800.00, 'En cours', '2026-06-08 10:50:36', '');

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

DROP TABLE IF EXISTS `coupons`;
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` int NOT NULL AUTO_INCREMENT,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('percent','fixed','free_delivery') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'percent',
  `value` decimal(10,2) DEFAULT '0.00',
  `min_order` decimal(10,2) DEFAULT '0.00',
  `usage_limit` int DEFAULT '100',
  `used_count` int DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  `expires_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `coupons`
--

INSERT INTO `coupons` (`id`, `code`, `type`, `value`, `min_order`, `usage_limit`, `used_count`, `is_active`, `expires_at`, `created_at`) VALUES
(1, 'WELCOME10', 'percent', 10.00, 0.00, 500, 0, 1, NULL, '2026-05-26 13:57:35'),
(2, 'GAMER20', 'percent', 20.00, 2000.00, 200, 0, 1, NULL, '2026-05-26 13:57:35'),
(3, 'FREEDELIVERY', 'free_delivery', 0.00, 1000.00, 300, 0, 1, NULL, '2026-05-26 13:57:35'),
(4, 'SPIN7E736631', 'percent', 10.00, 0.00, 1, 0, 1, NULL, '2026-05-26 14:08:41'),
(5, 'SPIN6308E6DD', 'percent', 5.00, 0.00, 1, 0, 1, NULL, '2026-06-02 19:42:44');

-- --------------------------------------------------------

--
-- Table structure for table `daily_rewards`
--

DROP TABLE IF EXISTS `daily_rewards`;
CREATE TABLE IF NOT EXISTS `daily_rewards` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `reward_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reward_value` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `claimed_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `details_commandes`
--

DROP TABLE IF EXISTS `details_commandes`;
CREATE TABLE IF NOT EXISTS `details_commandes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `commande_id` int DEFAULT NULL,
  `produit_id` int DEFAULT NULL,
  `quantite` int DEFAULT NULL,
  `prix_unitaire` decimal(10,2) DEFAULT NULL,
  `sous_total` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `commande_id` (`commande_id`),
  KEY `produit_id` (`produit_id`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `details_commandes`
--

INSERT INTO `details_commandes` (`id`, `commande_id`, `produit_id`, `quantite`, `prix_unitaire`, `sous_total`) VALUES
(1, 3, 1, 1, 3200.00, 3200.00),
(2, 4, 8, 1, 5500.00, 5500.00),
(3, 5, 12, 1, 2800.00, 2800.00),
(4, 6, 14, 1, 7800.00, 7800.00);

-- --------------------------------------------------------

--
-- Table structure for table `featured_products`
--

DROP TABLE IF EXISTS `featured_products`;
CREATE TABLE IF NOT EXISTS `featured_products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `product_id` int NOT NULL,
  `type` enum('trending','featured','bestseller','hot_deal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'featured',
  `display_order` int DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_prod_type` (`product_id`,`type`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loyalty_points`
--

DROP TABLE IF EXISTS `loyalty_points`;
CREATE TABLE IF NOT EXISTS `loyalty_points` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `points` int DEFAULT '0',
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loyalty_points`
--

INSERT INTO `loyalty_points` (`id`, `user_id`, `points`, `updated_at`) VALUES
(1, 2, 10, '2026-05-26 14:04:14'),
(2, 1, 30, '2026-06-02 19:42:44');

-- --------------------------------------------------------

--
-- Table structure for table `loyalty_transactions`
--

DROP TABLE IF EXISTS `loyalty_transactions`;
CREATE TABLE IF NOT EXISTS `loyalty_transactions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `points` int NOT NULL,
  `type` enum('earn','redeem','bonus') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'earn',
  `description` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `marketing_banners`
--

DROP TABLE IF EXISTS `marketing_banners`;
CREATE TABLE IF NOT EXISTS `marketing_banners` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtitle` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cta_text` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Voir maintenant',
  `cta_url` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bg_gradient` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT 'linear-gradient(135deg,#7c3aed,#e040fb)',
  `display_order` int DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `memberships`
--

DROP TABLE IF EXISTS `memberships`;
CREATE TABLE IF NOT EXISTS `memberships` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `slug` varchar(20) NOT NULL,
  `price_monthly` decimal(10,2) NOT NULL DEFAULT '0.00',
  `price_yearly` decimal(10,2) NOT NULL DEFAULT '0.00',
  `discount_pct` int NOT NULL DEFAULT '0',
  `free_delivery` tinyint(1) NOT NULL DEFAULT '0',
  `max_builds` int NOT NULL DEFAULT '3',
  `priority_support` tinyint(1) NOT NULL DEFAULT '0',
  `early_access` tinyint(1) NOT NULL DEFAULT '0',
  `badge_label` varchar(30) DEFAULT NULL,
  `badge_color` varchar(20) DEFAULT NULL,
  `color` varchar(20) NOT NULL DEFAULT '#8892a4',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `memberships`
--

INSERT INTO `memberships` (`id`, `name`, `slug`, `price_monthly`, `price_yearly`, `discount_pct`, `free_delivery`, `max_builds`, `priority_support`, `early_access`, `badge_label`, `badge_color`, `color`, `is_active`, `created_at`) VALUES
(1, 'Free', 'free', 0.00, 0.00, 0, 0, 3, 0, 0, NULL, NULL, '#8892a4', 1, '2026-06-10 00:46:48'),
(2, 'Premium', 'premium', 99.00, 999.00, 5, 0, -1, 1, 0, 'PREMIUM', '#a855f7', '#a855f7', 1, '2026-06-10 00:46:48'),
(3, 'Pro Gamer', 'pro_gamer', 199.00, 1999.00, 10, 1, -1, 1, 1, 'PRO GAMER', '#f59e0b', '#f59e0b', 1, '2026-06-10 00:46:48');

-- --------------------------------------------------------

--
-- Table structure for table `membership_history`
--

DROP TABLE IF EXISTS `membership_history`;
CREATE TABLE IF NOT EXISTS `membership_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `membership_id` int NOT NULL,
  `action` enum('subscribe','upgrade','downgrade','cancel','suspend','expire','renew') NOT NULL,
  `notes` text,
  `performed_by` int DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `type` enum('purchase','low_stock','viewing','promo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'purchase',
  `product_id` int DEFAULT NULL,
  `message` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `offers`
--

DROP TABLE IF EXISTS `offers`;
CREATE TABLE IF NOT EXISTS `offers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` enum('flash_sale','free_shipping','weekend','limited_stock','hot_deal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'flash_sale',
  `discount_percent` int DEFAULT '0',
  `product_id` int DEFAULT NULL,
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `badge_label` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(6) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_email` (`email`(250))
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `code`, `expires_at`) VALUES
(3, 'ghazou.ana.hana@gmail.com', '432190', '2026-06-08 10:54:16');

-- --------------------------------------------------------

--
-- Table structure for table `product_reviews`
--

DROP TABLE IF EXISTS `product_reviews`;
CREATE TABLE IF NOT EXISTS `product_reviews` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `product_id` int NOT NULL,
  `rating` tinyint NOT NULL DEFAULT '5',
  `review` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_review` (`user_id`,`product_id`),
  KEY `product_id` (`product_id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_reviews`
--

INSERT INTO `product_reviews` (`id`, `user_id`, `product_id`, `rating`, `review`, `created_at`) VALUES
(1, 1, 5, 5, 'ahsan website', '2026-05-26 14:17:27');

-- --------------------------------------------------------

--
-- Table structure for table `produits`
--

DROP TABLE IF EXISTS `produits`;
CREATE TABLE IF NOT EXISTS `produits` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `prix` decimal(10,2) NOT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stock` int DEFAULT '0',
  `categorie_id` int DEFAULT NULL,
  `type_composant` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `socket_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `categorie_id` (`categorie_id`)
) ENGINE=MyISAM AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `produits`
--

INSERT INTO `produits` (`id`, `nom`, `description`, `prix`, `image`, `stock`, `categorie_id`, `type_composant`, `socket_type`) VALUES
(1, 'Nvidia RTX 3060 12GB', 'Carte graphique Nvidia Ampere 12 Go GDDR6, idéale pour le gaming 1080p/1440p.', 3200.00, 'GPU/rtx3060.png', 12, 1, 'GPU', NULL),
(2, 'Nvidia RTX 4060 Ti 16GB', 'Architecture Ada Lovelace, 16 Go GDDR6, DLSS 3, ray tracing temps réel.', 5800.00, 'GPU/4060ti.png', 10, 1, 'GPU', NULL),
(3, 'Nvidia RTX 4070 Super 12GB', '12 Go GDDR6X, excellent rapport performance/prix pour le 1440p.', 8500.00, 'GPU/4070super.png', 8, 1, 'GPU', NULL),
(4, 'Nvidia RTX 4080 Super 16GB', '16 Go GDDR6X, performance 4K fluide avec DLSS 3 et Frame Generation.', 14000.00, 'GPU/4080super.png', 5, 1, 'GPU', NULL),
(5, 'Nvidia RTX 4090 24GB', 'Le monstre absolu : 24 Go GDDR6X, 16384 CUDA cores, performance IA et 4K incomparable.', 22500.00, 'GPU/4090.png', 4, 1, 'GPU', NULL),
(6, 'Nvidia RTX 5070 Ti 16GB', 'Génération Blackwell, 16 Go GDDR7, DLSS 4 Multi-Frame Generation, 4K@144Hz natif.', 16000.00, 'GPU/5070ti.png', 6, 1, 'GPU', NULL),
(7, 'AMD RX 6700 XT 12GB', '12 Go GDDR6, architecture RDNA2, excellent pour le 1440p gaming sans compromis.', 4200.00, 'GPU/rx6700xt.png', 14, 1, 'GPU', NULL),
(8, 'AMD RX 7800 XT 16GB', '16 Go GDDR6, RDNA3, FSR 3, grande mémoire pour les textures ultra-haute résolution.', 5500.00, 'GPU/rx7800xt.png', 9, 1, 'GPU', NULL),
(9, 'AMD RX 7900 XTX 24GB', 'Haut de gamme AMD : 24 Go GDDR6, 96 unités de calcul RDNA3, 4K fluide à max.', 15500.00, 'GPU/rx7900xtx.png', 3, 1, 'GPU', NULL),
(10, 'AMD Ryzen 5 5600', '6 cœurs / 12 threads, 3.5 GHz boost 4.4 GHz, socket AM4. Excellent rapport qualité/prix.', 1800.00, 'CPU/ryzen5_5600.png', 15, 2, 'CPU', 'AM4'),
(11, 'AMD Ryzen 5 7600X', '6 cœurs / 12 threads, socket AM5, boost 5.3 GHz, architecture Zen 4 avec DDR5.', 2200.00, 'CPU/ryzen5_7600.png', 12, 2, 'CPU', 'AM5'),
(12, 'AMD Ryzen 7 5800X3D', '8 cœurs 3D V-Cache, socket AM4, meilleur CPU gaming de la génération AM4.', 2800.00, 'CPU/ryzen7_5800.png', 8, 2, 'CPU', 'AM4'),
(13, 'AMD Ryzen 7 7700X', '8 cœurs / 16 threads, AM5, boost 5.4 GHz, idéal création contenu + gaming.', 3200.00, 'CPU/ryzen7_7700.png', 10, 2, 'CPU', 'AM5'),
(14, 'AMD Ryzen 9 7950X', '16 cœurs / 32 threads, AM5, boost 5.7 GHz, workstation et rendering professionnel.', 7800.00, 'CPU/ryzen9_7950.png', 5, 2, 'CPU', 'AM5'),
(15, 'Intel Core i5-12400F', '6P cœurs, 12 threads, LGA1700, boost 4.4 GHz, sans iGPU. Budget gaming imbattable.', 1500.00, 'CPU/i5_12th.png', 18, 2, 'CPU', 'LGA1700'),
(16, 'Intel Core i5-13600K', '6P+8E cœurs, 20 threads, LGA1700, boost 5.1 GHz, déverrouillé pour overclocking.', 2800.00, 'CPU/i5_13th.png', 11, 2, 'CPU', 'LGA1700'),
(17, 'Intel Core i7-13700K', '8P+8E cœurs, 24 threads, LGA1700, boost 5.4 GHz, streaming + gaming haut de gamme.', 4200.00, 'CPU/i7_13th.png', 7, 2, 'CPU', 'LGA1700'),
(18, 'Intel Core i9-14900KF', '8P+16E cœurs, 32 threads, LGA1700, boost 6.0 GHz, le plus puissant chez Intel.', 8200.00, 'CPU/i9.png', 4, 2, 'CPU', 'LGA1700'),
(19, 'Corsair Vengeance 16GB DDR4 3200MHz', '2x8 Go DDR4, CL16, dissipateurs aluminium, compatible XMP 2.0.', 650.00, 'RAM/Corsair_Vengeance.png', 20, 3, 'RAM', NULL),
(20, 'Kingston 8GB DDR4 3200MHz', '1x8 Go DDR4 3200MHz, plug-and-play, compatible avec la majorité des plateformes.', 350.00, 'RAM/kingston.png', 25, 3, 'RAM', NULL),
(21, 'G.Skill Ripjaws V 32GB DDR4 3600MHz', '2x16 Go DDR4 3600MHz, CL18, profil bas pour compatibilité ventirad.', 1100.00, 'RAM/Gskill.png', 15, 3, 'RAM', NULL),
(22, 'HyperX Fury 16GB DDR4 3200MHz', '2x8 Go DDR4 3200MHz, dissipateur bas profil, RGB optionnel.', 600.00, 'RAM/hyperx-fury.png', 18, 3, 'RAM', NULL),
(23, 'G.Skill Trident Z5 32GB DDR5 6000MHz', '2x16 Go DDR5 6000MHz, RGB, CL36, optimisé pour plateformes Intel 12e/13e gen.', 1900.00, 'RAM/gskill-trident.png', 10, 3, 'RAM', NULL),
(24, 'Kingston Fury Beast 32GB DDR5 5600MHz', '2x16 Go DDR5 5600MHz, haute fréquence pour AM5 et LGA1700.', 1600.00, 'RAM/Kingston_Fury_Beast.png', 12, 3, 'RAM', NULL),
(25, 'Corsair Dominator Platinum 64GB DDR5', '2x32 Go DDR5 5600MHz, RGB, pour workstations et créateurs exigeants.', 3500.00, 'RAM/Dominator.png', 5, 3, 'RAM', NULL),
(26, 'ASUS TUF Gaming B550M-Plus AM4', 'Micro-ATX, PCIe 4.0, 2x M.2, Dual LAN, compatible Ryzen 5000.', 1100.00, 'MOTHER_BOARD/asus-tuf-gaming-b550-plus-Photoroom.png', 10, 4, 'Motherboard', 'AM4'),
(27, 'MSI MAG B550 Tomahawk AM4', 'ATX, PCIe 4.0, 2x M.2, USB 3.2 Gen2, excellent pour Ryzen 5000.', 1400.00, 'MOTHER_BOARD/msi-mag-b550-tomahawk-Photoroom.png', 12, 4, 'Motherboard', 'AM4'),
(28, 'Gigabyte B550 AORUS Pro AM4', 'ATX, Dual M.2, NVMe PCIe 4.0, RGB Fusion 2.0, VRM solide 12+2 phases.', 1600.00, 'MOTHER_BOARD/gigabyte-b550-aorus-pro-Photoroom.png', 8, 4, 'Motherboard', 'AM4'),
(29, 'ASUS ROG Strix X670E-F AM5', 'ATX, DDR5, PCIe 5.0, 4x M.2, WiFi 6E, Bluetooth 5.3, prêt Ryzen 7000.', 3500.00, 'MOTHER_BOARD/asus-rog-strix-x670e-f-gaming-wifi-Photoroom.png', 6, 4, 'Motherboard', 'AM5'),
(30, 'MSI MPG X670E Carbon AM5', 'ATX haut de gamme, DDR5, PCIe 5.0 x16, 5x M.2, 20+2 phases VRM.', 4200.00, 'MOTHER_BOARD/mpg_x670e_carbon_wifi-Photoroom.png', 4, 4, 'Motherboard', 'AM5'),
(31, 'Gigabyte B760M DS3H LGA1700', 'Micro-ATX budget, DDR4/DDR5, PCIe 4.0, M.2, parfait pour i5/i7 13e gen.', 900.00, 'MOTHER_BOARD/gigabyte-b760m-ds3h-ddr4-Photoroom.png', 14, 4, 'Motherboard', 'LGA1700'),
(32, 'MSI Z790 Gaming Edge WiFi LGA1700', 'ATX, DDR5, 4x M.2, WiFi 6E, USB4 Type-C, pour i7/i9 13e/14e gen.', 2800.00, 'MOTHER_BOARD/msi-z790-gaming-plus-wifi-Photoroom.png', 8, 4, 'Motherboard', 'LGA1700'),
(33, 'ASUS ROG Maximus Z790 Hero LGA1700', 'ATX extreme, DDR5, PCIe 5.0, 5x M.2, 20 phases, overclocking extrême.', 6800.00, 'MOTHER_BOARD/asus-rog-maximus-z790-hero-Photoroom.png', 3, 4, 'Motherboard', 'LGA1700'),
(34, 'Samsung 870 EVO 1TB SATA', '560 MB/s lecture, 530 MB/s écriture, 2.5\" SATA, fiabilité éprouvée.', 800.00, 'SSD/samsung-ssd-870-qvo-1tb-Photoroom.png', 15, 5, 'SSD', NULL),
(35, 'WD Blue 2TB SATA', '560 MB/s lecture, 2.5\" SATA, grande capacité pour OS + jeux.', 1100.00, 'SSD/western-digital-wd-blue-2tb-Photoroom.png', 10, 5, 'SSD', NULL),
(36, 'Kingston A400 480GB SATA', '500 MB/s lecture, 2.5\" SATA, idéal comme SSD système budget.', 350.00, 'SSD/kingston-ssd-a400-480gb-Photoroom.png', 20, 5, 'SSD', NULL),
(37, 'Crucial MX500 1TB SATA', '560 MB/s lecture, 510 MB/s écriture, chiffrement AES 256 bits.', 750.00, 'SSD/crucial-Photoroom.png', 12, 5, 'SSD', NULL),
(38, 'Samsung 870 QVO 4TB SATA', '560 MB/s lecture, 4 To pour archivage et stockage multimédia massif.', 2200.00, 'SSD/samsung-870-qvo-4tb-Photoroom.png', 6, 5, 'SSD', NULL),
(39, 'Corsair RM750x 750W Gold', '750W 80+ Gold, modulaire, ventilateur ZeroRPM, câbles Premium Sleeved.', 1200.00, 'PSU/corsair-rm750x-white-80plus-gold-750w-Photoroom.png', 12, 6, 'PSU', NULL),
(40, 'be quiet! Pure Power 11 650W Gold', '650W 80+ Gold, semi-modulaire, silencieux, 5 ans garantie.', 950.00, 'PSU/be_quiet-Photoroom.png', 10, 6, 'PSU', NULL),
(41, 'EVGA SuperNOVA 850W Gold', '850W 80+ Gold, entièrement modulaire, ECO mode, 10 ans garantie.', 1400.00, 'PSU/EVGA-Photoroom.png', 8, 6, 'PSU', NULL),
(42, 'Seasonic Focus GX-1000W Platinum', '1000W 80+ Platinum, entièrement modulaire, Hybrid Fan Control, silencieux.', 1900.00, 'PSU/seasonic-Photoroom.png', 5, 6, 'PSU', NULL),
(43, 'MSI MAG A650BN 650W Bronze', '650W 80+ Bronze, semi-modulaire, rapport qualité/prix optimal.', 750.00, 'PSU/msi-mag-a650bn-80plus-bronze-650w-Photoroom.png', 15, 6, 'PSU', NULL),
(44, 'Thermaltake Toughpower GX2 800W Gold', '800W 80+ Gold, modulaire, ActivePFC, protections multiples.', 1350.00, 'PSU/thermaltake-Photoroom.png', 7, 6, 'PSU', NULL),
(45, 'NZXT H510 Mid Tower', 'Mid-Tower ATX, 2 ventilateurs AER F120mm, panneau verre trempé, cable management.', 750.00, 'CASE/nzxt-Photoroom.png', 10, 7, 'Case', NULL),
(46, 'Fractal Design Meshify C', 'Mid-Tower ATX, mesh haute densité, airflow optimisé, 2x Dynamic X2 GP-14.', 900.00, 'CASE/fractal-design-meshify-c-noir-Photoroom.png', 8, 7, 'Case', NULL),
(47, 'Lian Li PC-O11 Dynamic', 'Mid-Tower ATX, double chambre, support 3 radiateurs, verre trempé 3 faces.', 1250.00, 'CASE/lian-li-o11-dynamic-evo-rgb-white-Photoroom.png', 6, 7, 'Case', NULL),
(48, 'Corsair 4000D Airflow', 'Mid-Tower ATX, mesh front, 3x LL120 RGB inclus, gestion câbles optimale.', 850.00, 'CASE/corsair-4000d-airflow-tempered-glass-noir-Photoroom.png', 11, 7, 'Case', NULL),
(49, 'Phanteks Eclipse P400A RGB', 'Mid-Tower ATX, D-RGB, 3 ventilateurs 140mm, panneau mesh avant, silencieux.', 680.00, 'CASE/phanteks-Photoroom.png', 9, 7, 'Case', NULL),
(50, 'Samsung 980 Pro 1TB NVMe PCIe 4.0', '7000 MB/s lecture, 5000 MB/s écriture, M.2 2280, PCIe 4.0 x4, NVMe 1.3c.', 900.00, 'M.2/samsung-ssd-980-pro-m2-pcie-nvme-1tb-Photoroom.png', 15, 8, 'NVMe', NULL),
(51, 'WD Black SN850X 1TB NVMe PCIe 4.0', '7300 MB/s lecture, 6300 MB/s écriture, idéal PS5 et PC gaming haut de gamme.', 950.00, 'M.2/western-digital-ssd-wd-black-sn850x-4-to-Photoroom.png', 12, 8, 'NVMe', NULL),
(52, 'Seagate FireCuda 530 2TB NVMe PCIe 4.0', '7300 MB/s lecture, 6900 MB/s écriture, 2 To, TLC NAND, write endurance élevé.', 1800.00, 'M.2/firecruda-Photoroom.png', 7, 8, 'NVMe', NULL),
(53, 'Kingston KC3000 1TB NVMe PCIe 4.0', '7000 MB/s lecture, 6000 MB/s écriture, NVMe PCIe 4.0 x4, TBW 800.', 800.00, 'M.2/kingston-kc3000-2tb-m2-nvme-Photoroom.png', 10, 8, 'NVMe', NULL),
(54, 'Crucial P5 Plus 1TB NVMe PCIe 4.0', '6600 MB/s lecture, 5000 MB/s écriture, chiffrement AES 256 bits.', 750.00, 'M.2/crucial-Photoroom.png', 14, 8, 'NVMe', NULL),
(55, 'Sabrent Rocket 4.0 Plus 2TB NVMe', '7100 MB/s lecture, 6600 MB/s écriture, 2 To, cache SLC dynamique.', 1400.00, 'M.2/sabrent-Photoroom.png', 6, 8, 'NVMe', NULL),
(56, 'Samsung 990 Pro 2TB NVMe PCIe 4.0', '7450 MB/s lecture, 6900 MB/s écriture, flagship Samsung, TBW 1200.', 1700.00, 'M.2/samsung-ssd-990-pro-m2-pcie-nvme-2tb-Photoroom.png', 8, 8, 'NVMe', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `recently_viewed`
--

DROP TABLE IF EXISTS `recently_viewed`;
CREATE TABLE IF NOT EXISTS `recently_viewed` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `session_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_id` int NOT NULL,
  `viewed_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_sess` (`session_id`),
  KEY `product_id` (`product_id`)
) ENGINE=MyISAM AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `recently_viewed`
--

INSERT INTO `recently_viewed` (`id`, `user_id`, `session_id`, `product_id`, `viewed_at`) VALUES
(1, 2, NULL, 5, '2026-05-26 14:04:46'),
(8, NULL, '87fb448149fcbf2ddb4577b93d437ff0', 7, '2026-05-26 15:36:21'),
(5, 1, NULL, 5, '2026-05-26 14:19:51'),
(6, 1, NULL, 3, '2026-05-26 14:34:30'),
(9, 1, NULL, 36, '2026-05-26 15:37:07'),
(10, 1, NULL, 7, '2026-05-26 15:37:31'),
(11, 4, NULL, 14, '2026-06-08 11:49:55');

-- --------------------------------------------------------

--
-- Table structure for table `saved_builds`
--

DROP TABLE IF EXISTS `saved_builds`;
CREATE TABLE IF NOT EXISTS `saved_builds` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Mon Build',
  `cpu_id` int DEFAULT NULL,
  `motherboard_id` int DEFAULT NULL,
  `gpu_id` int DEFAULT NULL,
  `ram_id` int DEFAULT NULL,
  `nvme_id` int DEFAULT NULL,
  `psu_id` int DEFAULT NULL,
  `total_price` decimal(10,2) DEFAULT '0.00',
  `gaming_score` int DEFAULT '0',
  `streaming_score` int DEFAULT '0',
  `productivity_score` int DEFAULT '0',
  `fps_1080` int DEFAULT '0',
  `is_favorite` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `spin_rewards`
--

DROP TABLE IF EXISTS `spin_rewards`;
CREATE TABLE IF NOT EXISTS `spin_rewards` (
  `id` int NOT NULL AUTO_INCREMENT,
  `label` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('free_delivery','percent_discount','fixed_coupon','gift') COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` decimal(10,2) DEFAULT '0.00',
  `probability` decimal(5,2) DEFAULT '10.00',
  `color` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT '#38bdf8',
  `emoji` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT '­ƒÄü',
  `is_active` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `spin_rewards`
--

INSERT INTO `spin_rewards` (`id`, `label`, `type`, `value`, `probability`, `color`, `emoji`, `is_active`) VALUES
(1, 'Livraison gratuite', 'free_delivery', 0.00, 20.00, '#10b981', '­ƒÜÜ', 1),
(2, 'Remise 5%', 'percent_discount', 5.00, 30.00, '#38bdf8', '­ƒÅÀ´©Å', 1),
(3, 'Remise 10%', 'percent_discount', 10.00, 20.00, '#a855f7', '­ƒÆÑ', 1),
(4, 'Coupon 100 DH', 'fixed_coupon', 100.00, 20.00, '#f59e0b', '­ƒÆ░', 1),
(5, 'Cadeau myst├¿re', 'gift', 0.00, 10.00, '#e040fb', '­ƒÄü', 1);

-- --------------------------------------------------------

--
-- Table structure for table `user_memberships`
--

DROP TABLE IF EXISTS `user_memberships`;
CREATE TABLE IF NOT EXISTS `user_memberships` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `membership_id` int NOT NULL DEFAULT '1',
  `status` enum('active','expired','suspended','cancelled') NOT NULL DEFAULT 'active',
  `started_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` timestamp NULL DEFAULT NULL,
  `auto_renew` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_plan` (`membership_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `user_memberships`
--

INSERT INTO `user_memberships` (`id`, `user_id`, `membership_id`, `status`, `started_at`, `expires_at`, `auto_renew`) VALUES
(1, 1, 1, 'active', '2026-06-10 00:47:25', NULL, 0),
(2, 2, 1, 'active', '2026-06-10 00:47:25', NULL, 0),
(3, 3, 1, 'active', '2026-06-10 00:47:25', NULL, 0),
(4, 4, 1, 'active', '2026-06-10 00:47:25', NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `user_spins`
--

DROP TABLE IF EXISTS `user_spins`;
CREATE TABLE IF NOT EXISTS `user_spins` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `reward_id` int DEFAULT NULL,
  `coupon_generated` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `spun_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `reward_id` (`reward_id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_spins`
--

INSERT INTO `user_spins` (`id`, `user_id`, `reward_id`, `coupon_generated`, `spun_at`) VALUES
(1, 2, 5, NULL, '2026-05-26 14:04:14'),
(2, 1, 3, 'SPIN7E736631', '2026-05-26 14:08:41'),
(3, 1, 2, 'SPIN6308E6DD', '2026-06-02 19:42:44');

-- --------------------------------------------------------

--
-- Table structure for table `utilisateurs`
--

DROP TABLE IF EXISTS `utilisateurs`;
CREATE TABLE IF NOT EXISTS `utilisateurs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `prenom` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mot_de_passe` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'user',
  `actif` tinyint(1) DEFAULT '1',
  `date_creation` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `profile_picture` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`, `actif`, `date_creation`, `profile_picture`, `phone`) VALUES
(1, '12', 'hayakuu', 'ghazou.ana.hana@gmail.com', '', 'admin', 1, '2026-05-25 08:54:19', NULL, NULL),
(2, 'ghazou', 'hamza', 'ghazoujj@gmail.com', '$2y$12$3Ub1MuQ5pEi8JPIdTrI/Ne66oFwRLpVy/l5N4L4S6IKRJIPfF4.Rm', 'user', 1, '2026-05-25 22:44:26', NULL, NULL),
(3, 'youssef', 'ghazou', 'ghazou22@gmail.com', '$2y$12$5.4RjJBGa1V8gk9iqNPoue/HcTGfeGwP.FKjh0xsLd5IqD57RKrde', 'user', 1, '2026-06-08 10:47:14', NULL, NULL),
(4, 'pasto', 'achraf', 'achrafwa@gmail.com', '$2y$12$IjSNTY4aO1ymUm7.4Mm55.XdB./xXRI.mN6xe6Axmq6A4B7/BoLcm', 'user', 1, '2026-06-08 10:49:29', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

DROP TABLE IF EXISTS `wishlist`;
CREATE TABLE IF NOT EXISTS `wishlist` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `product_id` int NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_product` (`user_id`,`product_id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `wishlist`
--

INSERT INTO `wishlist` (`id`, `user_id`, `product_id`, `created_at`) VALUES
(1, 1, 36, '2026-05-26 15:37:20');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
