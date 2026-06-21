-- ════════════════════════════════════════════════════════════
--  PC BUILDING — NEW FEATURES MIGRATION
-- ════════════════════════════════════════════════════════════
USE pcbuilding;

-- ── SAVED BUILDS ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS saved_builds (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    name         VARCHAR(100) NOT NULL DEFAULT 'Mon Build',
    cpu_id       INT,
    motherboard_id INT,
    gpu_id       INT,
    ram_id       INT,
    nvme_id      INT,
    psu_id       INT,
    total_price  DECIMAL(10,2) DEFAULT 0,
    gaming_score INT DEFAULT 0,
    streaming_score INT DEFAULT 0,
    productivity_score INT DEFAULT 0,
    fps_1080     INT DEFAULT 0,
    is_favorite  TINYINT(1) DEFAULT 0,
    created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- ── WISHLIST ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS wishlist (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    product_id   INT NOT NULL,
    created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_product (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- ── PRODUCT REVIEWS ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS product_reviews (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    product_id   INT NOT NULL,
    rating       TINYINT NOT NULL DEFAULT 5,
    review       TEXT,
    created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_review (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES produits(id) ON DELETE CASCADE
);

-- ── RECENTLY VIEWED ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS recently_viewed (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT,
    session_id   VARCHAR(100),
    product_id   INT NOT NULL,
    viewed_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user  (user_id),
    INDEX idx_sess  (session_id),
    FOREIGN KEY (product_id) REFERENCES produits(id) ON DELETE CASCADE
);

-- ── COUPONS ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS coupons (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    code          VARCHAR(50) UNIQUE NOT NULL,
    type          ENUM('percent','fixed','free_delivery') NOT NULL DEFAULT 'percent',
    value         DECIMAL(10,2) DEFAULT 0,
    min_order     DECIMAL(10,2) DEFAULT 0,
    usage_limit   INT DEFAULT 100,
    used_count    INT DEFAULT 0,
    is_active     TINYINT(1) DEFAULT 1,
    expires_at    DATETIME,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Seed default coupons
INSERT IGNORE INTO coupons (code, type, value, min_order, usage_limit) VALUES
('WELCOME10',    'percent',        10,  0,    500),
('GAMER20',      'percent',        20,  2000, 200),
('FREEDELIVERY', 'free_delivery',   0,  1000, 300);

-- ── OFFERS / FLASH SALES ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS offers (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(150) NOT NULL,
    description     VARCHAR(300),
    type            ENUM('flash_sale','free_shipping','weekend','limited_stock','hot_deal') NOT NULL DEFAULT 'flash_sale',
    discount_percent INT DEFAULT 0,
    product_id      INT,
    starts_at       DATETIME,
    ends_at         DATETIME,
    badge_label     VARCHAR(50),
    is_active       TINYINT(1) DEFAULT 1,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES produits(id) ON DELETE SET NULL
);

-- ── SPIN WHEEL REWARDS ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS spin_rewards (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    label       VARCHAR(100) NOT NULL,
    type        ENUM('free_delivery','percent_discount','fixed_coupon','gift') NOT NULL,
    value       DECIMAL(10,2) DEFAULT 0,
    probability DECIMAL(5,2) DEFAULT 10.00,
    color       VARCHAR(30) DEFAULT '#38bdf8',
    emoji       VARCHAR(10) DEFAULT '🎁',
    is_active   TINYINT(1) DEFAULT 1
);

-- Seed spin rewards
INSERT IGNORE INTO spin_rewards (id, label, type, value, probability, color, emoji) VALUES
(1, 'Livraison gratuite',  'free_delivery',    0,   20.00, '#10b981', '🚚'),
(2, 'Remise 5%',           'percent_discount', 5,   30.00, '#38bdf8', '🏷️'),
(3, 'Remise 10%',          'percent_discount', 10,  20.00, '#a855f7', '💥'),
(4, 'Coupon 100 DH',       'fixed_coupon',     100, 20.00, '#f59e0b', '💰'),
(5, 'Cadeau mystère',      'gift',             0,   10.00, '#e040fb', '🎁');

-- ── USER SPINS (1 per day) ────────────────────────────────────
CREATE TABLE IF NOT EXISTS user_spins (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NOT NULL,
    reward_id        INT,
    coupon_generated VARCHAR(50),
    spun_at          DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (reward_id) REFERENCES spin_rewards(id) ON DELETE SET NULL
);

-- ── LOYALTY POINTS ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS loyalty_points (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL UNIQUE,
    points     INT DEFAULT 0,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS loyalty_transactions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    points      INT NOT NULL,
    type        ENUM('earn','redeem','bonus') NOT NULL DEFAULT 'earn',
    description VARCHAR(200),
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- ── DAILY REWARDS ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS daily_rewards (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    reward_type  VARCHAR(50),
    reward_value VARCHAR(100),
    claimed_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- ── DYNAMIC NOTIFICATIONS ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    type       ENUM('purchase','low_stock','viewing','promo') NOT NULL DEFAULT 'purchase',
    product_id INT,
    message    VARCHAR(300),
    is_active  TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES produits(id) ON DELETE SET NULL
);

-- ── MARKETING BANNERS ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS marketing_banners (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    title         VARCHAR(200),
    subtitle      VARCHAR(300),
    cta_text      VARCHAR(50) DEFAULT 'Voir maintenant',
    cta_url       VARCHAR(300),
    bg_gradient   VARCHAR(100) DEFAULT 'linear-gradient(135deg,#7c3aed,#e040fb)',
    display_order INT DEFAULT 0,
    is_active     TINYINT(1) DEFAULT 1,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── FEATURED / TRENDING PRODUCTS ─────────────────────────────
CREATE TABLE IF NOT EXISTS featured_products (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    product_id    INT NOT NULL,
    type          ENUM('trending','featured','bestseller','hot_deal') NOT NULL DEFAULT 'featured',
    display_order INT DEFAULT 0,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_prod_type (product_id, type),
    FOREIGN KEY (product_id) REFERENCES produits(id) ON DELETE CASCADE
);
