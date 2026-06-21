-- ============================================================
--  MEMBERSHIP SYSTEM + PROFILE ENHANCEMENTS
--  Run once against the pcbuilding database
-- ============================================================

-- Add columns (ignore "Duplicate column" error if already run)
ALTER TABLE utilisateurs ADD COLUMN profile_picture VARCHAR(255) DEFAULT NULL;
ALTER TABLE utilisateurs ADD COLUMN phone           VARCHAR(20)  DEFAULT NULL;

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
    id            INT        NOT NULL AUTO_INCREMENT,
    user_id       INT        NOT NULL UNIQUE,
    membership_id INT        NOT NULL DEFAULT 1,
    status        ENUM('active','expired','suspended','cancelled') NOT NULL DEFAULT 'active',
    started_at    TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at    TIMESTAMP           DEFAULT NULL,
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

-- ── Default plans ─────────────────────────────────────────────
INSERT INTO memberships (id, name, slug, price_monthly, price_yearly, discount_pct, free_delivery, max_builds, priority_support, early_access, badge_label, badge_color, color)
VALUES
  (1, 'Free',      'free',      0,   0,    0,  0,  3, 0, 0, NULL,        NULL,      '#8892a4'),
  (2, 'Premium',   'premium',   99,  999,  5,  0, -1, 1, 0, 'PREMIUM',   '#a855f7', '#a855f7'),
  (3, 'Pro Gamer', 'pro_gamer', 199, 1999, 10, 1, -1, 1, 1, 'PRO GAMER', '#f59e0b', '#f59e0b')
ON DUPLICATE KEY UPDATE
  name=VALUES(name), price_monthly=VALUES(price_monthly), price_yearly=VALUES(price_yearly),
  discount_pct=VALUES(discount_pct), free_delivery=VALUES(free_delivery),
  max_builds=VALUES(max_builds), badge_label=VALUES(badge_label),
  badge_color=VALUES(badge_color), color=VALUES(color);

-- ── Give every existing user a Free membership ────────────────
INSERT IGNORE INTO user_memberships (user_id, membership_id, status)
SELECT id, 1, 'active' FROM utilisateurs;
