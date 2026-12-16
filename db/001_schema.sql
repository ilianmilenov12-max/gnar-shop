-- Gnar Shop — начална схема
-- Всички суми са в евроцентове, с включено ДДС (виж configs/app/config.json → shop).

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    slug        VARCHAR(120) NOT NULL UNIQUE,
    name        VARCHAR(160) NOT NULL,
    intro       TEXT NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    category_id    INT NOT NULL,
    sku            VARCHAR(60) NOT NULL UNIQUE,
    slug           VARCHAR(160) NOT NULL UNIQUE,
    name           VARCHAR(200) NOT NULL,
    summary        VARCHAR(300) NULL,
    description    TEXT NULL,
    price_cents    INT NOT NULL,
    old_price_cents INT NULL,
    stock          INT NOT NULL DEFAULT 0,
    lead_time_days INT NOT NULL DEFAULT 0,
    material       VARCHAR(120) NULL,
    weight_g       INT NULL,
    image_kind     VARCHAR(30) NOT NULL DEFAULT 'generic',
    is_active      TINYINT(1) NOT NULL DEFAULT 1,
    is_featured    TINYINT(1) NOT NULL DEFAULT 0,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id),
    INDEX idx_products_category (category_id),
    INDEX idx_products_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Кръстосани каталожни номера: Pilo D19 = Marwi GH-021 = Giant RE78
CREATE TABLE IF NOT EXISTS product_crossrefs (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    brand      VARCHAR(60) NOT NULL,
    code       VARCHAR(60) NOT NULL,
    CONSTRAINT fk_crossrefs_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_crossrefs_product (product_id),
    INDEX idx_crossrefs_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bike_brands (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    slug         VARCHAR(80) NOT NULL UNIQUE,
    name         VARCHAR(80) NOT NULL,
    is_bulgarian TINYINT(1) NOT NULL DEFAULT 0,
    sort_order   INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bike_models (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    brand_id   INT NOT NULL,
    slug       VARCHAR(120) NOT NULL,
    name       VARCHAR(120) NOT NULL,
    discipline VARCHAR(20) NOT NULL DEFAULT 'trail',
    CONSTRAINT fk_models_brand FOREIGN KEY (brand_id) REFERENCES bike_brands(id) ON DELETE CASCADE,
    UNIQUE KEY uq_models_brand_slug (brand_id, slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Кое ухо на кое колело пасва. Сърцето на магазина.
CREATE TABLE IF NOT EXISTS fitments (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    product_id    INT NOT NULL,
    bike_model_id INT NOT NULL,
    year_from     SMALLINT NOT NULL,
    year_to       SMALLINT NOT NULL,
    note          VARCHAR(200) NULL,
    CONSTRAINT fk_fitments_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_fitments_model FOREIGN KEY (bike_model_id) REFERENCES bike_models(id) ON DELETE CASCADE,
    INDEX idx_fitments_model_year (bike_model_id, year_from, year_to)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    code           VARCHAR(20) NOT NULL UNIQUE,
    status         VARCHAR(20) NOT NULL DEFAULT 'new',
    customer_name  VARCHAR(160) NOT NULL,
    phone          VARCHAR(40) NOT NULL,
    email          VARCHAR(160) NULL,
    city           VARCHAR(120) NOT NULL,
    courier        VARCHAR(20) NOT NULL DEFAULT 'econt',
    delivery_type  VARCHAR(20) NOT NULL DEFAULT 'office',
    address        VARCHAR(255) NOT NULL,
    payment_method VARCHAR(20) NOT NULL DEFAULT 'cod',
    items_cents    INT NOT NULL,
    shipping_cents INT NOT NULL DEFAULT 0,
    cod_fee_cents  INT NOT NULL DEFAULT 0,
    total_cents    INT NOT NULL,
    vat_cents      INT NOT NULL DEFAULT 0,
    note           TEXT NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_orders_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    order_id         INT NOT NULL,
    product_id       INT NULL,
    sku              VARCHAR(60) NOT NULL,
    name             VARCHAR(200) NOT NULL,
    unit_price_cents INT NOT NULL,
    qty              INT NOT NULL,
    total_cents      INT NOT NULL,
    CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    INDEX idx_items_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- „Прати снимка на счупеното ухо" — заявките от finder-а.
CREATE TABLE IF NOT EXISTS inquiries (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(160) NOT NULL,
    phone      VARCHAR(40) NOT NULL,
    bike       VARCHAR(200) NULL,
    note       TEXT NULL,
    photo      VARCHAR(255) NULL,
    status     VARCHAR(20) NOT NULL DEFAULT 'new',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_inquiries_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(160) NOT NULL UNIQUE,
    name          VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    last_login_at DATETIME NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS migrations (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    filename   VARCHAR(160) NOT NULL UNIQUE,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
