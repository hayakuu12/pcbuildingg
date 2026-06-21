-- ════════════════════════════════════════════════════════════
--  PC BUILDING — COMPLETE DATABASE SCHEMA + SEED DATA
--  Single file: drop & recreate everything for a fresh install.
-- ════════════════════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS pcbuilding CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pcbuilding;

SET FOREIGN_KEY_CHECKS = 0;

-- ════════════════════════════════════════════════════════════
--  CORE TABLES
-- ════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS categories (
    id  INT          NOT NULL AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS produits (
    id             INT            NOT NULL AUTO_INCREMENT,
    nom            VARCHAR(150)   NOT NULL,
    description    TEXT,
    prix           DECIMAL(10,2)  NOT NULL,
    image          VARCHAR(255),
    stock          INT            DEFAULT 0,
    categorie_id   INT,
    type_composant VARCHAR(50),
    socket_type    VARCHAR(50),
    PRIMARY KEY (id),
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS utilisateurs (
    id              INT           NOT NULL AUTO_INCREMENT,
    nom             VARCHAR(100),
    prenom          VARCHAR(100),
    email           VARCHAR(150)  UNIQUE,
    mot_de_passe    VARCHAR(255),
    role            VARCHAR(50)   DEFAULT 'user',
    actif           TINYINT(1)    DEFAULT 1,
    profile_picture VARCHAR(255)  DEFAULT NULL,
    phone           VARCHAR(20)   DEFAULT NULL,
    date_creation   TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS commandes (
    id              INT           NOT NULL AUTO_INCREMENT,
    reference       VARCHAR(100),
    user_id         INT,
    nom_client      VARCHAR(100),
    telephone       VARCHAR(30),
    adresse         TEXT,
    ville           VARCHAR(100),
    mode_paiement   VARCHAR(100),
    total           DECIMAL(10,2),
    statut          VARCHAR(50),
    recu_virement   VARCHAR(255)  DEFAULT NULL,
    date_commande   TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS details_commandes (
    id             INT           NOT NULL AUTO_INCREMENT,
    commande_id    INT,
    produit_id     INT,
    quantite       INT,
    prix_unitaire  DECIMAL(10,2),
    sous_total     DECIMAL(10,2),
    PRIMARY KEY (id),
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id)  REFERENCES produits(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ════════════════════════════════════════════════════════════
--  FEATURE TABLES
-- ════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS saved_builds (
    id                  INT           NOT NULL AUTO_INCREMENT,
    user_id             INT           NOT NULL,
    name                VARCHAR(100)  NOT NULL DEFAULT 'Mon Build',
    cpu_id              INT,
    motherboard_id      INT,
    gpu_id              INT,
    ram_id              INT,
    nvme_id             INT,
    psu_id              INT,
    total_price         DECIMAL(10,2) DEFAULT 0,
    gaming_score        INT           DEFAULT 0,
    streaming_score     INT           DEFAULT 0,
    productivity_score  INT           DEFAULT 0,
    fps_1080            INT           DEFAULT 0,
    is_favorite         TINYINT(1)    DEFAULT 0,
    created_at          DATETIME      DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS wishlist (
    id         INT      NOT NULL AUTO_INCREMENT,
    user_id    INT      NOT NULL,
    product_id INT      NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_product (user_id, product_id),
    FOREIGN KEY (user_id)    REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES produits(id)     ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_reviews (
    id         INT       NOT NULL AUTO_INCREMENT,
    user_id    INT       NOT NULL,
    product_id INT       NOT NULL,
    rating     TINYINT   NOT NULL DEFAULT 5,
    review     TEXT,
    created_at DATETIME  DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_review (user_id, product_id),
    FOREIGN KEY (user_id)    REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES produits(id)     ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS recently_viewed (
    id         INT          NOT NULL AUTO_INCREMENT,
    user_id    INT,
    session_id VARCHAR(100),
    product_id INT          NOT NULL,
    viewed_at  DATETIME     DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_user (user_id),
    INDEX idx_sess (session_id),
    FOREIGN KEY (product_id) REFERENCES produits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS coupons (
    id          INT           NOT NULL AUTO_INCREMENT,
    code        VARCHAR(50)   NOT NULL UNIQUE,
    type        ENUM('percent','fixed','free_delivery') NOT NULL DEFAULT 'percent',
    value       DECIMAL(10,2) DEFAULT 0,
    min_order   DECIMAL(10,2) DEFAULT 0,
    usage_limit INT           DEFAULT 100,
    used_count  INT           DEFAULT 0,
    is_active   TINYINT(1)    DEFAULT 1,
    expires_at  DATETIME,
    created_at  DATETIME      DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS offers (
    id               INT          NOT NULL AUTO_INCREMENT,
    title            VARCHAR(150) NOT NULL,
    description      VARCHAR(300),
    type             ENUM('flash_sale','free_shipping','weekend','limited_stock','hot_deal') NOT NULL DEFAULT 'flash_sale',
    discount_percent INT          DEFAULT 0,
    product_id       INT,
    starts_at        DATETIME,
    ends_at          DATETIME,
    badge_label      VARCHAR(50),
    is_active        TINYINT(1)   DEFAULT 1,
    created_at       DATETIME     DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (product_id) REFERENCES produits(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS spin_rewards (
    id          INT           NOT NULL AUTO_INCREMENT,
    label       VARCHAR(100)  NOT NULL,
    type        ENUM('free_delivery','percent_discount','fixed_coupon','gift') NOT NULL,
    value       DECIMAL(10,2) DEFAULT 0,
    probability DECIMAL(5,2)  DEFAULT 10.00,
    color       VARCHAR(30)   DEFAULT '#38bdf8',
    emoji       VARCHAR(10)   DEFAULT '🎁',
    is_active   TINYINT(1)    DEFAULT 1,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_spins (
    id               INT          NOT NULL AUTO_INCREMENT,
    user_id          INT          NOT NULL,
    reward_id        INT,
    coupon_generated VARCHAR(50),
    spun_at          DATETIME     DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (user_id)   REFERENCES utilisateurs(id)  ON DELETE CASCADE,
    FOREIGN KEY (reward_id) REFERENCES spin_rewards(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS loyalty_points (
    id         INT      NOT NULL AUTO_INCREMENT,
    user_id    INT      NOT NULL UNIQUE,
    points     INT      DEFAULT 0,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS loyalty_transactions (
    id          INT          NOT NULL AUTO_INCREMENT,
    user_id     INT          NOT NULL,
    points      INT          NOT NULL,
    type        ENUM('earn','redeem','bonus') NOT NULL DEFAULT 'earn',
    description VARCHAR(200),
    created_at  DATETIME     DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS daily_rewards (
    id           INT          NOT NULL AUTO_INCREMENT,
    user_id      INT          NOT NULL,
    reward_type  VARCHAR(50),
    reward_value VARCHAR(100),
    claimed_at   DATETIME     DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications (
    id         INT          NOT NULL AUTO_INCREMENT,
    type       ENUM('purchase','low_stock','viewing','promo') NOT NULL DEFAULT 'purchase',
    product_id INT,
    message    VARCHAR(300),
    is_active  TINYINT(1)   DEFAULT 1,
    created_at DATETIME     DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    FOREIGN KEY (product_id) REFERENCES produits(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS marketing_banners (
    id            INT          NOT NULL AUTO_INCREMENT,
    title         VARCHAR(200),
    subtitle      VARCHAR(300),
    cta_text      VARCHAR(50)  DEFAULT 'Voir maintenant',
    cta_url       VARCHAR(300),
    bg_gradient   VARCHAR(100) DEFAULT 'linear-gradient(135deg,#7c3aed,#e040fb)',
    display_order INT          DEFAULT 0,
    is_active     TINYINT(1)   DEFAULT 1,
    created_at    DATETIME     DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS featured_products (
    id            INT      NOT NULL AUTO_INCREMENT,
    product_id    INT      NOT NULL,
    type          ENUM('trending','featured','bestseller','hot_deal') NOT NULL DEFAULT 'featured',
    display_order INT      DEFAULT 0,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_prod_type (product_id, type),
    FOREIGN KEY (product_id) REFERENCES produits(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ════════════════════════════════════════════════════════════
--  MEMBERSHIP TABLES
-- ════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS memberships (
    id               INT           NOT NULL AUTO_INCREMENT,
    name             VARCHAR(50)   NOT NULL,
    slug             VARCHAR(20)   NOT NULL UNIQUE,
    price_monthly    DECIMAL(10,2) NOT NULL DEFAULT 0,
    price_yearly     DECIMAL(10,2) NOT NULL DEFAULT 0,
    discount_pct     INT           NOT NULL DEFAULT 0,
    free_delivery    TINYINT(1)    NOT NULL DEFAULT 0,
    max_builds       INT           NOT NULL DEFAULT 3,
    priority_support TINYINT(1)    NOT NULL DEFAULT 0,
    early_access     TINYINT(1)    NOT NULL DEFAULT 0,
    badge_label      VARCHAR(30)            DEFAULT NULL,
    badge_color      VARCHAR(20)            DEFAULT NULL,
    color            VARCHAR(20)   NOT NULL DEFAULT '#8892a4',
    is_active        TINYINT(1)    NOT NULL DEFAULT 1,
    created_at       TIMESTAMP              DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_memberships (
    id            INT       NOT NULL AUTO_INCREMENT,
    user_id       INT       NOT NULL UNIQUE,
    membership_id INT       NOT NULL DEFAULT 1,
    status        ENUM('active','expired','suspended','cancelled') NOT NULL DEFAULT 'active',
    started_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at    TIMESTAMP          DEFAULT NULL,
    auto_renew    TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    INDEX idx_user (user_id),
    INDEX idx_plan (membership_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS membership_history (
    id            INT       NOT NULL AUTO_INCREMENT,
    user_id       INT       NOT NULL,
    membership_id INT       NOT NULL,
    action        ENUM('subscribe','upgrade','downgrade','cancel','suspend','expire','renew') NOT NULL,
    notes         TEXT,
    performed_by  INT                DEFAULT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ════════════════════════════════════════════════════════════
--  RESET DATA (safe for dev re-import)
-- ════════════════════════════════════════════════════════════
SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE membership_history;
TRUNCATE TABLE user_memberships;
TRUNCATE TABLE memberships;
TRUNCATE TABLE featured_products;
TRUNCATE TABLE marketing_banners;
TRUNCATE TABLE notifications;
TRUNCATE TABLE daily_rewards;
TRUNCATE TABLE loyalty_transactions;
TRUNCATE TABLE loyalty_points;
TRUNCATE TABLE user_spins;
TRUNCATE TABLE spin_rewards;
TRUNCATE TABLE offers;
TRUNCATE TABLE coupons;
TRUNCATE TABLE recently_viewed;
TRUNCATE TABLE product_reviews;
TRUNCATE TABLE wishlist;
TRUNCATE TABLE saved_builds;
TRUNCATE TABLE details_commandes;
TRUNCATE TABLE commandes;
TRUNCATE TABLE produits;
TRUNCATE TABLE categories;

SET FOREIGN_KEY_CHECKS = 1;

-- ════════════════════════════════════════════════════════════
--  SEED — CATEGORIES
-- ════════════════════════════════════════════════════════════
INSERT INTO categories (id, nom) VALUES
(1, 'GPU'),
(2, 'CPU'),
(3, 'RAM'),
(4, 'Carte mère'),
(5, 'SSD'),
(6, 'Alimentation'),
(7, 'Boîtier'),
(8, 'M.2 NVMe');

-- ════════════════════════════════════════════════════════════
--  SEED — PRODUITS (correct image paths)
-- ════════════════════════════════════════════════════════════

-- ── GPU ──────────────────────────────────────────────────────
INSERT INTO produits (nom, description, prix, image, stock, categorie_id, type_composant, socket_type) VALUES
('Nvidia RTX 3060 12GB',
 'Carte graphique Nvidia Ampere 12 Go GDDR6, idéale pour le gaming 1080p/1440p.',
 3200.00, 'GPU/rtx3060.png', 12, 1, 'GPU', NULL),

('Nvidia RTX 4060 Ti 16GB',
 'Architecture Ada Lovelace, 16 Go GDDR6, DLSS 3, ray tracing temps réel.',
 5800.00, 'GPU/4060ti.png', 10, 1, 'GPU', NULL),

('Nvidia RTX 4070 Super 12GB',
 '12 Go GDDR6X, excellent rapport performance/prix pour le 1440p.',
 8500.00, 'GPU/4070super.png', 8, 1, 'GPU', NULL),

('Nvidia RTX 4080 Super 16GB',
 '16 Go GDDR6X, performance 4K fluide avec DLSS 3 et Frame Generation.',
 14000.00, 'GPU/4080super.png', 5, 1, 'GPU', NULL),

('Nvidia RTX 4090 24GB',
 'Le monstre absolu : 24 Go GDDR6X, 16384 CUDA cores, performance IA et 4K incomparable.',
 22500.00, 'GPU/4090.png', 4, 1, 'GPU', NULL),

('Nvidia RTX 5070 Ti 16GB',
 'Génération Blackwell, 16 Go GDDR7, DLSS 4 Multi-Frame Generation, 4K@144Hz natif.',
 16000.00, 'GPU/5070ti.png', 6, 1, 'GPU', NULL),

('AMD RX 6700 XT 12GB',
 '12 Go GDDR6, architecture RDNA2, excellent pour le 1440p gaming sans compromis.',
 4200.00, 'GPU/rx6700xt.png', 14, 1, 'GPU', NULL),

('AMD RX 7800 XT 16GB',
 '16 Go GDDR6, RDNA3, FSR 3, grande mémoire pour les textures ultra-haute résolution.',
 5500.00, 'GPU/rx7800xt.png', 9, 1, 'GPU', NULL),

('AMD RX 7900 XTX 24GB',
 'Haut de gamme AMD : 24 Go GDDR6, 96 unités de calcul RDNA3, 4K fluide à max.',
 15500.00, 'GPU/rx7900xtx.png', 3, 1, 'GPU', NULL);

-- ── CPU ──────────────────────────────────────────────────────
INSERT INTO produits (nom, description, prix, image, stock, categorie_id, type_composant, socket_type) VALUES
('AMD Ryzen 5 5600',
 '6 cœurs / 12 threads, 3.5 GHz boost 4.4 GHz, socket AM4. Excellent rapport qualité/prix.',
 1800.00, 'CPU/ryzen5_5600.png', 15, 2, 'CPU', 'AM4'),

('AMD Ryzen 5 7600X',
 '6 cœurs / 12 threads, socket AM5, boost 5.3 GHz, architecture Zen 4 avec DDR5.',
 2200.00, 'CPU/ryzen5_7600.png', 12, 2, 'CPU', 'AM5'),

('AMD Ryzen 7 5800X3D',
 '8 cœurs 3D V-Cache, socket AM4, meilleur CPU gaming de la génération AM4.',
 2800.00, 'CPU/ryzen7_5800.png', 8, 2, 'CPU', 'AM4'),

('AMD Ryzen 7 7700X',
 '8 cœurs / 16 threads, AM5, boost 5.4 GHz, idéal création contenu + gaming.',
 3200.00, 'CPU/ryzen7_7700.png', 10, 2, 'CPU', 'AM5'),

('AMD Ryzen 9 7950X',
 '16 cœurs / 32 threads, AM5, boost 5.7 GHz, workstation et rendering professionnel.',
 7800.00, 'CPU/ryzen9_7950.png', 5, 2, 'CPU', 'AM5'),

('Intel Core i5-12400F',
 '6P cœurs, 12 threads, LGA1700, boost 4.4 GHz, sans iGPU. Budget gaming imbattable.',
 1500.00, 'CPU/i5_12th.png', 18, 2, 'CPU', 'LGA1700'),

('Intel Core i5-13600K',
 '6P+8E cœurs, 20 threads, LGA1700, boost 5.1 GHz, déverrouillé pour overclocking.',
 2800.00, 'CPU/i5_13th.png', 11, 2, 'CPU', 'LGA1700'),

('Intel Core i7-13700K',
 '8P+8E cœurs, 24 threads, LGA1700, boost 5.4 GHz, streaming + gaming haut de gamme.',
 4200.00, 'CPU/i7_13th.png', 7, 2, 'CPU', 'LGA1700'),

('Intel Core i9-14900KF',
 '8P+16E cœurs, 32 threads, LGA1700, boost 6.0 GHz, le plus puissant chez Intel.',
 8200.00, 'CPU/i9.png', 4, 2, 'CPU', 'LGA1700');

-- ── RAM ──────────────────────────────────────────────────────
INSERT INTO produits (nom, description, prix, image, stock, categorie_id, type_composant, socket_type) VALUES
('Corsair Vengeance 16GB DDR4 3200MHz',
 '2x8 Go DDR4, CL16, dissipateurs aluminium, compatible XMP 2.0.',
 650.00, 'RAM/Corsair_Vengeance.png', 20, 3, 'RAM', NULL),

('Kingston 8GB DDR4 3200MHz',
 '1x8 Go DDR4 3200MHz, plug-and-play, compatible avec la majorité des plateformes.',
 350.00, 'RAM/kingston.png', 25, 3, 'RAM', NULL),

('G.Skill Ripjaws V 32GB DDR4 3600MHz',
 '2x16 Go DDR4 3600MHz, CL18, profil bas pour compatibilité ventirad.',
 1100.00, 'RAM/Gskill.png', 15, 3, 'RAM', NULL),

('HyperX Fury 16GB DDR4 3200MHz',
 '2x8 Go DDR4 3200MHz, dissipateur bas profil, RGB optionnel.',
 600.00, 'RAM/hyperx-fury.png', 18, 3, 'RAM', NULL),

('G.Skill Trident Z5 32GB DDR5 6000MHz',
 '2x16 Go DDR5 6000MHz, RGB, CL36, optimisé pour plateformes Intel 12e/13e gen.',
 1900.00, 'RAM/gskill-trident.png', 10, 3, 'RAM', NULL),

('Kingston Fury Beast 32GB DDR5 5600MHz',
 '2x16 Go DDR5 5600MHz, haute fréquence pour AM5 et LGA1700.',
 1600.00, 'RAM/Kingston_Fury_Beast.png', 12, 3, 'RAM', NULL),

('Corsair Dominator Platinum 64GB DDR5',
 '2x32 Go DDR5 5600MHz, RGB, pour workstations et créateurs exigeants.',
 3500.00, 'RAM/Dominator.png', 5, 3, 'RAM', NULL);

-- ── CARTE MÈRE ───────────────────────────────────────────────
INSERT INTO produits (nom, description, prix, image, stock, categorie_id, type_composant, socket_type) VALUES
('ASUS TUF Gaming B550M-Plus AM4',
 'Micro-ATX, PCIe 4.0, 2x M.2, Dual LAN, compatible Ryzen 5000.',
 1100.00, 'MOTHER_BOARD/asus-tuf-gaming-b550-plus-Photoroom.png', 10, 4, 'Motherboard', 'AM4'),

('MSI MAG B550 Tomahawk AM4',
 'ATX, PCIe 4.0, 2x M.2, USB 3.2 Gen2, excellent pour Ryzen 5000.',
 1400.00, 'MOTHER_BOARD/msi-mag-b550-tomahawk-Photoroom.png', 12, 4, 'Motherboard', 'AM4'),

('Gigabyte B550 AORUS Pro AM4',
 'ATX, Dual M.2, NVMe PCIe 4.0, RGB Fusion 2.0, VRM solide 12+2 phases.',
 1600.00, 'MOTHER_BOARD/gigabyte-b550-aorus-pro-Photoroom.png', 8, 4, 'Motherboard', 'AM4'),

('ASUS ROG Strix X670E-F AM5',
 'ATX, DDR5, PCIe 5.0, 4x M.2, WiFi 6E, Bluetooth 5.3, prêt Ryzen 7000.',
 3500.00, 'MOTHER_BOARD/asus-rog-strix-x670e-f-gaming-wifi-Photoroom.png', 6, 4, 'Motherboard', 'AM5'),

('MSI MPG X670E Carbon AM5',
 'ATX haut de gamme, DDR5, PCIe 5.0 x16, 5x M.2, 20+2 phases VRM.',
 4200.00, 'MOTHER_BOARD/mpg_x670e_carbon_wifi-Photoroom.png', 4, 4, 'Motherboard', 'AM5'),

('Gigabyte B760M DS3H LGA1700',
 'Micro-ATX budget, DDR4/DDR5, PCIe 4.0, M.2, parfait pour i5/i7 13e gen.',
 900.00, 'MOTHER_BOARD/gigabyte-b760m-ds3h-ddr4-Photoroom.png', 14, 4, 'Motherboard', 'LGA1700'),

('MSI Z790 Gaming Edge WiFi LGA1700',
 'ATX, DDR5, 4x M.2, WiFi 6E, USB4 Type-C, pour i7/i9 13e/14e gen.',
 2800.00, 'MOTHER_BOARD/msi-z790-gaming-plus-wifi-Photoroom.png', 8, 4, 'Motherboard', 'LGA1700'),

('ASUS ROG Maximus Z790 Hero LGA1700',
 'ATX extreme, DDR5, PCIe 5.0, 5x M.2, 20 phases, overclocking extrême.',
 6800.00, 'MOTHER_BOARD/asus-rog-maximus-z790-hero-Photoroom.png', 3, 4, 'Motherboard', 'LGA1700');

-- ── SSD SATA ─────────────────────────────────────────────────
INSERT INTO produits (nom, description, prix, image, stock, categorie_id, type_composant, socket_type) VALUES
('Samsung 870 EVO 1TB SATA',
 '560 MB/s lecture, 530 MB/s écriture, 2.5" SATA, fiabilité éprouvée.',
 800.00, 'SSD/samsung-ssd-870-qvo-1tb-Photoroom.png', 15, 5, 'SSD', NULL),

('WD Blue 2TB SATA',
 '560 MB/s lecture, 2.5" SATA, grande capacité pour OS + jeux.',
 1100.00, 'SSD/western-digital-wd-blue-2tb-Photoroom.png', 10, 5, 'SSD', NULL),

('Kingston A400 480GB SATA',
 '500 MB/s lecture, 2.5" SATA, idéal comme SSD système budget.',
 350.00, 'SSD/kingston-ssd-a400-480gb-Photoroom.png', 20, 5, 'SSD', NULL),

('Crucial MX500 1TB SATA',
 '560 MB/s lecture, 510 MB/s écriture, chiffrement AES 256 bits.',
 750.00, 'SSD/crucial-Photoroom.png', 12, 5, 'SSD', NULL),

('Samsung 870 QVO 4TB SATA',
 '560 MB/s lecture, 4 To pour archivage et stockage multimédia massif.',
 2200.00, 'SSD/samsung-870-qvo-4tb-Photoroom.png', 6, 5, 'SSD', NULL);

-- ── ALIMENTATION (PSU) ───────────────────────────────────────
INSERT INTO produits (nom, description, prix, image, stock, categorie_id, type_composant, socket_type) VALUES
('Corsair RM750x 750W Gold',
 '750W 80+ Gold, modulaire, ventilateur ZeroRPM, câbles Premium Sleeved.',
 1200.00, 'PSU/corsair-rm750x-white-80plus-gold-750w-Photoroom.png', 12, 6, 'PSU', NULL),

('be quiet! Pure Power 11 650W Gold',
 '650W 80+ Gold, semi-modulaire, silencieux, 5 ans garantie.',
 950.00, 'PSU/be_quiet-Photoroom.png', 10, 6, 'PSU', NULL),

('EVGA SuperNOVA 850W Gold',
 '850W 80+ Gold, entièrement modulaire, ECO mode, 10 ans garantie.',
 1400.00, 'PSU/EVGA-Photoroom.png', 8, 6, 'PSU', NULL),

('Seasonic Focus GX-1000W Platinum',
 '1000W 80+ Platinum, entièrement modulaire, Hybrid Fan Control, silencieux.',
 1900.00, 'PSU/seasonic-Photoroom.png', 5, 6, 'PSU', NULL),

('MSI MAG A650BN 650W Bronze',
 '650W 80+ Bronze, semi-modulaire, rapport qualité/prix optimal.',
 750.00, 'PSU/msi-mag-a650bn-80plus-bronze-650w-Photoroom.png', 15, 6, 'PSU', NULL),

('Thermaltake Toughpower GX2 800W Gold',
 '800W 80+ Gold, modulaire, ActivePFC, protections multiples.',
 1350.00, 'PSU/thermaltake-Photoroom.png', 7, 6, 'PSU', NULL);

-- ── BOÎTIER ──────────────────────────────────────────────────
INSERT INTO produits (nom, description, prix, image, stock, categorie_id, type_composant, socket_type) VALUES
('NZXT H510 Mid Tower',
 'Mid-Tower ATX, 2 ventilateurs AER F120mm, panneau verre trempé, cable management.',
 750.00, 'CASE/nzxt-Photoroom.png', 10, 7, 'Case', NULL),

('Fractal Design Meshify C',
 'Mid-Tower ATX, mesh haute densité, airflow optimisé, 2x Dynamic X2 GP-14.',
 900.00, 'CASE/fractal-design-meshify-c-noir-Photoroom.png', 8, 7, 'Case', NULL),

('Lian Li PC-O11 Dynamic',
 'Mid-Tower ATX, double chambre, support 3 radiateurs, verre trempé 3 faces.',
 1250.00, 'CASE/lian-li-o11-dynamic-evo-rgb-white-Photoroom.png', 6, 7, 'Case', NULL),

('Corsair 4000D Airflow',
 'Mid-Tower ATX, mesh front, 3x LL120 RGB inclus, gestion câbles optimale.',
 850.00, 'CASE/corsair-4000d-airflow-tempered-glass-noir-Photoroom.png', 11, 7, 'Case', NULL),

('Phanteks Eclipse P400A RGB',
 'Mid-Tower ATX, D-RGB, 3 ventilateurs 140mm, panneau mesh avant, silencieux.',
 680.00, 'CASE/phanteks-Photoroom.png', 9, 7, 'Case', NULL);

-- ── M.2 NVMe ─────────────────────────────────────────────────
INSERT INTO produits (nom, description, prix, image, stock, categorie_id, type_composant, socket_type) VALUES
('Samsung 980 Pro 1TB NVMe PCIe 4.0',
 '7000 MB/s lecture, 5000 MB/s écriture, M.2 2280, PCIe 4.0 x4, NVMe 1.3c.',
 900.00, 'M.2/samsung-ssd-980-pro-m2-pcie-nvme-1tb-Photoroom.png', 15, 8, 'NVMe', NULL),

('WD Black SN850X 1TB NVMe PCIe 4.0',
 '7300 MB/s lecture, 6300 MB/s écriture, idéal PS5 et PC gaming haut de gamme.',
 950.00, 'M.2/western-digital-ssd-wd-black-sn850x-4-to-Photoroom.png', 12, 8, 'NVMe', NULL),

('Seagate FireCuda 530 2TB NVMe PCIe 4.0',
 '7300 MB/s lecture, 6900 MB/s écriture, 2 To, TLC NAND, write endurance élevé.',
 1800.00, 'M.2/firecruda-Photoroom.png', 7, 8, 'NVMe', NULL),

('Kingston KC3000 1TB NVMe PCIe 4.0',
 '7000 MB/s lecture, 6000 MB/s écriture, NVMe PCIe 4.0 x4, TBW 800.',
 800.00, 'M.2/kingston-kc3000-2tb-m2-nvme-Photoroom.png', 10, 8, 'NVMe', NULL),

('Crucial P5 Plus 1TB NVMe PCIe 4.0',
 '6600 MB/s lecture, 5000 MB/s écriture, chiffrement AES 256 bits.',
 750.00, 'M.2/crucial-Photoroom.png', 14, 8, 'NVMe', NULL),

('Sabrent Rocket 4.0 Plus 2TB NVMe',
 '7100 MB/s lecture, 6600 MB/s écriture, 2 To, cache SLC dynamique.',
 1400.00, 'M.2/sabrent-Photoroom.png', 6, 8, 'NVMe', NULL),

('Samsung 990 Pro 2TB NVMe PCIe 4.0',
 '7450 MB/s lecture, 6900 MB/s écriture, flagship Samsung, TBW 1200.',
 1700.00, 'M.2/samsung-ssd-990-pro-m2-pcie-nvme-2tb-Photoroom.png', 8, 8, 'NVMe', NULL);

-- ════════════════════════════════════════════════════════════
--  SEED — COUPONS
-- ════════════════════════════════════════════════════════════
INSERT INTO coupons (code, type, value, min_order, usage_limit) VALUES
('WELCOME10',    'percent',       10,    0, 500),
('GAMER20',      'percent',       20, 2000, 200),
('FREEDELIVERY', 'free_delivery',  0, 1000, 300);

-- ════════════════════════════════════════════════════════════
--  SEED — SPIN WHEEL REWARDS
-- ════════════════════════════════════════════════════════════
INSERT INTO spin_rewards (id, label, type, value, probability, color, emoji) VALUES
(1, 'Livraison gratuite', 'free_delivery',    0,   20.00, '#10b981', '🚚'),
(2, 'Remise 5%',          'percent_discount', 5,   30.00, '#38bdf8', '🏷️'),
(3, 'Remise 10%',         'percent_discount', 10,  20.00, '#a855f7', '💥'),
(4, 'Coupon 100 DH',      'fixed_coupon',     100, 20.00, '#f59e0b', '💰'),
(5, 'Cadeau mystère',     'gift',             0,   10.00, '#e040fb', '🎁');

-- ════════════════════════════════════════════════════════════
--  SEED — MEMBERSHIP PLANS
-- ════════════════════════════════════════════════════════════
INSERT INTO memberships (id, name, slug, price_monthly, price_yearly, discount_pct, free_delivery, max_builds, priority_support, early_access, badge_label, badge_color, color)
VALUES
(1, 'Free',      'free',      0,   0,    0,  0,  3, 0, 0, NULL,        NULL,      '#8892a4'),
(2, 'Premium',   'premium',   99,  999,  5,  0, -1, 1, 0, 'PREMIUM',   '#a855f7', '#a855f7'),
(3, 'Pro Gamer', 'pro_gamer', 199, 1999, 10, 1, -1, 1, 1, 'PRO GAMER', '#f59e0b', '#f59e0b');
