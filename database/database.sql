
-- =============================================
-- USERS TABLE
-- =============================================
CREATE TABLE users (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid            CHAR(36) NOT NULL UNIQUE DEFAULT (UUID()),
    name            VARCHAR(150) NOT NULL,
    email           VARCHAR(190) NOT NULL UNIQUE,
    phone           VARCHAR(20) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    role            ENUM('customer','admin','warehouse','finance','superadmin')
                    NOT NULL DEFAULT 'customer',
    avatar          VARCHAR(500) NULL,
    ktp_number      VARCHAR(20) NULL,
    ktp_image       VARCHAR(500) NULL,
    address         TEXT NULL,
    city            VARCHAR(100) NULL,
    postal_code     VARCHAR(10) NULL,
    is_verified     TINYINT(1) NOT NULL DEFAULT 0,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    email_verified_at DATETIME NULL,
    last_login_at   DATETIME NULL,
    last_login_ip   VARCHAR(45) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME NULL,

    INDEX idx_users_email (email),
    INDEX idx_users_phone (phone),
    INDEX idx_users_role (role),
    INDEX idx_users_active (is_active, deleted_at)
) ENGINE=InnoDB;

-- =============================================
-- REFRESH TOKENS
-- =============================================
CREATE TABLE refresh_tokens (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     BIGINT UNSIGNED NOT NULL,
    token       VARCHAR(500) NOT NULL UNIQUE,
    expires_at  DATETIME NOT NULL,
    revoked     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_rt_user (user_id),
    INDEX idx_rt_token (token),
    INDEX idx_rt_expires (expires_at),

    CONSTRAINT fk_rt_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- ACTIVITY LOG
-- =============================================
CREATE TABLE activity_logs (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     BIGINT UNSIGNED NULL,
    action      VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50) NULL,
    entity_id   BIGINT UNSIGNED NULL,
    description TEXT NULL,
    ip_address  VARCHAR(45) NULL,
    user_agent  VARCHAR(500) NULL,
    meta_data   JSON NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_al_user (user_id),
    INDEX idx_al_action (action),
    INDEX idx_al_entity (entity_type, entity_id),
    INDEX idx_al_created (created_at)
) ENGINE=InnoDB;

-- =============================================
-- PASSWORD RESETS
-- =============================================
CREATE TABLE password_resets (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(190) NOT NULL,
    token       VARCHAR(255) NOT NULL,
    expires_at  DATETIME NOT NULL,
    used        TINYINT(1) NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_pr_email (email),
    INDEX idx_pr_token (token)
) ENGINE=InnoDB;

-- =============================================
-- CATEGORIES
-- =============================================
CREATE TABLE categories (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug        VARCHAR(80) NOT NULL UNIQUE,
    name        VARCHAR(120) NOT NULL,
    description TEXT NULL,
    icon        VARCHAR(50) NULL,
    image       VARCHAR(500) NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_cat_active (is_active, sort_order)
) ENGINE=InnoDB;

-- =============================================
-- EQUIPMENT
-- =============================================
CREATE TABLE equipment (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid                CHAR(36) NOT NULL UNIQUE DEFAULT (UUID()),
    category_id         BIGINT UNSIGNED NOT NULL,
    sku                 VARCHAR(50) NOT NULL UNIQUE,
    barcode             VARCHAR(100) NOT NULL UNIQUE,
    name                VARCHAR(200) NOT NULL,
    brand               VARCHAR(100) NULL,
    description         TEXT NULL,
    specifications      JSON NULL,
    -- {"weight":"3.2 kg","capacity":"4 orang","dimensions":"210x140x120 cm","material":"Polyester 75D"}
    price_per_day       DECIMAL(12,2) NOT NULL,
    replacement_value   DECIMAL(12,2) NOT NULL,
    deposit_amount      DECIMAL(12,2) NOT NULL,
    stock_total         INT UNSIGNED NOT NULL DEFAULT 0,
    stock_available     INT UNSIGNED NOT NULL DEFAULT 0,
    stock_reserved      INT UNSIGNED NOT NULL DEFAULT 0,
    stock_damaged       INT UNSIGNED NOT NULL DEFAULT 0,
    reorder_point       INT UNSIGNED NOT NULL DEFAULT 2,
    condition_status    ENUM('excellent','good','fair','poor','damaged')
                        NOT NULL DEFAULT 'excellent',
    image_primary       VARCHAR(500) NULL,
    images              JSON NULL,
    -- ["img1.jpg","img2.jpg","img3.jpg"]
    avg_rating          DECIMAL(3,2) NOT NULL DEFAULT 0.00,
    total_rentals       INT UNSIGNED NOT NULL DEFAULT 0,
    total_revenue       DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    is_active           TINYINT(1) NOT NULL DEFAULT 1,
    is_rentable         TINYINT(1) NOT NULL DEFAULT 1,
    notes               TEXT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at          DATETIME NULL,

    INDEX idx_eq_category (category_id),
    INDEX idx_eq_barcode (barcode),
    INDEX idx_eq_sku (sku),
    INDEX idx_eq_active (is_active, is_rentable),
    INDEX idx_eq_stock (stock_available),
    INDEX idx_eq_price (price_per_day),
    INDEX idx_eq_rating (avg_rating DESC),
    FULLTEXT idx_eq_search (name, brand, description),

    CONSTRAINT fk_eq_category FOREIGN KEY (category_id)
        REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =============================================
-- EQUIPMENT AVAILABILITY CALENDAR
-- =============================================
CREATE TABLE equipment_availability (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    equipment_id    BIGINT UNSIGNED NOT NULL,
    date            DATE NOT NULL,
    stock_total     INT UNSIGNED NOT NULL,
    stock_booked    INT UNSIGNED NOT NULL DEFAULT 0,
    stock_available INT UNSIGNED NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE INDEX idx_eqa_unique (equipment_id, date),
    INDEX idx_eqa_date (date),
    INDEX idx_eqa_available (equipment_id, stock_available),

    CONSTRAINT fk_eqa_equipment FOREIGN KEY (equipment_id)
        REFERENCES equipment(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- EQUIPMENT IMAGES
-- =============================================
CREATE TABLE equipment_images (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    equipment_id    BIGINT UNSIGNED NOT NULL,
    image_path      VARCHAR(500) NOT NULL,
    caption         VARCHAR(200) NULL,
    is_primary      TINYINT(1) NOT NULL DEFAULT 0,
    sort_order      INT NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_ei_equipment (equipment_id),

    CONSTRAINT fk_ei_equipment FOREIGN KEY (equipment_id)
        REFERENCES equipment(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- REVIEWS
-- =============================================
CREATE TABLE reviews (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         BIGINT UNSIGNED NOT NULL,
    equipment_id    BIGINT UNSIGNED NOT NULL,
    booking_id      BIGINT UNSIGNED NOT NULL,
    rating          TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    title           VARCHAR(200) NULL,
    comment         TEXT NULL,
    is_verified     TINYINT(1) NOT NULL DEFAULT 0,
    is_visible      TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_rev_equipment (equipment_id, rating),
    INDEX idx_rev_user (user_id),
    UNIQUE INDEX idx_rev_booking (booking_id)
) ENGINE=InnoDB;

-- =============================================
-- EQUIPMENT MAINTENANCE LOG
-- =============================================
CREATE TABLE maintenance_logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    equipment_id    BIGINT UNSIGNED NOT NULL,
    type            ENUM('routine','repair','inspection') NOT NULL,
    description     TEXT NOT NULL,
    cost            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    performed_by    BIGINT UNSIGNED NULL,
    started_at      DATETIME NOT NULL,
    completed_at    DATETIME NULL,
    status          ENUM('scheduled','in_progress','completed','cancelled')
                    NOT NULL DEFAULT 'scheduled',
    notes           TEXT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_ml_equipment (equipment_id),
    INDEX idx_ml_status (status),

    CONSTRAINT fk_ml_equipment FOREIGN KEY (equipment_id)
        REFERENCES equipment(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =============================================
-- BOOKINGS
-- =============================================
CREATE TABLE bookings (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_code        VARCHAR(20) NOT NULL UNIQUE,
    -- Format: ORD-YYYY-NNNN
    user_id             BIGINT UNSIGNED NOT NULL,
    equipment_id        BIGINT UNSIGNED NOT NULL,
    quantity            INT UNSIGNED NOT NULL DEFAULT 1,
    start_date          DATE NOT NULL,
    end_date            DATE NOT NULL,
    duration_days       INT UNSIGNED NOT NULL,
    price_per_day       DECIMAL(12,2) NOT NULL,
    rental_cost         DECIMAL(12,2) NOT NULL,
    deposit_amount      DECIMAL(12,2) NOT NULL,
    insurance_amount    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    insurance_opted     TINYINT(1) NOT NULL DEFAULT 0,
    subtotal            DECIMAL(12,2) NOT NULL,
    -- rental_cost + deposit + insurance
    late_fee            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    damage_charge       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_amount        DECIMAL(12,2) NOT NULL,
    -- subtotal - discount + late_fee + damage_charge
    deposit_refund      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    final_balance       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    -- total_amount - deposit_refund (positive = customer owes, negative = refund)

    status              ENUM(
                            'pending',
                            'verified',
                            'payment_pending',
                            'paid',
                            'active',
                            'return_reminder',
                            'overdue',
                            'returned',
                            'completed',
                            'cancelled',
                            'disputed'
                        ) NOT NULL DEFAULT 'pending',

    cancellation_reason TEXT NULL,
    admin_notes         TEXT NULL,
    customer_notes      TEXT NULL,

    verified_by         BIGINT UNSIGNED NULL,
    verified_at         DATETIME NULL,
    paid_at             DATETIME NULL,
    checked_out_at      DATETIME NULL,
    checked_in_at       DATETIME NULL,
    completed_at        DATETIME NULL,
    cancelled_at        DATETIME NULL,

    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_bk_user (user_id),
    INDEX idx_bk_equipment (equipment_id),
    INDEX idx_bk_status (status),
    INDEX idx_bk_dates (start_date, end_date),
    INDEX idx_bk_code (booking_code),
    INDEX idx_bk_active (status, end_date),
    INDEX idx_bk_created (created_at)
) ENGINE=InnoDB;

-- =============================================
-- BOOKING STATUS HISTORY (Audit Trail)
-- =============================================
CREATE TABLE booking_status_history (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id  BIGINT UNSIGNED NOT NULL,
    from_status VARCHAR(30) NULL,
    to_status   VARCHAR(30) NOT NULL,
    changed_by  BIGINT UNSIGNED NULL,
    reason      TEXT NULL,
    meta_data   JSON NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_bsh_booking (booking_id),
    INDEX idx_bsh_created (created_at),

    CONSTRAINT fk_bsh_booking FOREIGN KEY (booking_id)
        REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- BOOKING EQUIPMENT ITEMS (for multi-item bookings)
-- =============================================
CREATE TABLE booking_items (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id      BIGINT UNSIGNED NOT NULL,
    equipment_id    BIGINT UNSIGNED NOT NULL,
    quantity        INT UNSIGNED NOT NULL DEFAULT 1,
    price_per_day   DECIMAL(12,2) NOT NULL,
    line_total      DECIMAL(12,2) NOT NULL,
    condition_out   ENUM('excellent','good','fair') NULL,
    condition_in    ENUM('excellent','good','fair','poor','damaged','lost') NULL,
    notes           TEXT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_bi_booking (booking_id),
    INDEX idx_bi_equipment (equipment_id),

    CONSTRAINT fk_bi_booking FOREIGN KEY (booking_id)
        REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- BOOKING DOCUMENTS (KTP/SIM uploads)
-- =============================================
CREATE TABLE booking_documents (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id      BIGINT UNSIGNED NOT NULL,
    user_id         BIGINT UNSIGNED NOT NULL,
    doc_type        ENUM('ktp','sim','passport','selfie') NOT NULL,
    file_path       VARCHAR(500) NOT NULL,
    file_name       VARCHAR(200) NULL,
    file_size       INT UNSIGNED NULL,
    mime_type       VARCHAR(50) NULL,
    is_verified     TINYINT(1) NOT NULL DEFAULT 0,
    verified_by     BIGINT UNSIGNED NULL,
    verified_at     DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_bd_booking (booking_id),
    INDEX idx_bd_user (user_id),

    CONSTRAINT fk_bd_booking FOREIGN KEY (booking_id)
        REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- BOOKING CANCELLATION POLICIES
-- =============================================
CREATE TABLE cancellation_policies (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name                VARCHAR(100) NOT NULL,
    hours_before_start  INT NOT NULL,
    refund_percentage   DECIMAL(5,2) NOT NULL,
    description         TEXT NULL,
    is_active           TINYINT(1) NOT NULL DEFAULT 1,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_cp_active (is_active, hours_before_start DESC)
) ENGINE=InnoDB;

-- =============================================
-- WAREHOUSE LOGS (Check-in / Check-out)
-- =============================================
CREATE TABLE warehouse_logs (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    log_code            VARCHAR(30) NOT NULL UNIQUE,
    -- Format: WH-YYYYMMDD-NNNN
    booking_id          BIGINT UNSIGNED NOT NULL,
    equipment_id        BIGINT UNSIGNED NOT NULL,
    staff_id            BIGINT UNSIGNED NOT NULL,
    log_type            ENUM('checkout','checkin','maintenance_in','maintenance_out',
                             'damaged_report','lost_report','stock_adjustment')
                        NOT NULL,
    condition_before    ENUM('excellent','good','fair','poor','damaged') NULL,
    condition_after     ENUM('excellent','good','fair','poor','damaged','lost') NULL,
    condition_notes     TEXT NULL,
    barcode_scanned     VARCHAR(100) NULL,
    scan_method         ENUM('camera','manual','rfid') NOT NULL DEFAULT 'camera',
    photos              JSON NULL,
    -- {"front":"path1.jpg","back":"path2.jpg","left":"path3.jpg","right":"path4.jpg","damage":"path5.jpg"}
    damage_description  TEXT NULL,
    damage_charge       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    location_from       VARCHAR(100) NULL,
    location_to         VARCHAR(100) NULL,
    scanned_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_wl_booking (booking_id),
    INDEX idx_wl_equipment (equipment_id),
    INDEX idx_wl_staff (staff_id),
    INDEX idx_wl_type (log_type),
    INDEX idx_wl_scanned (scanned_at),
    INDEX idx_wl_barcode (barcode_scanned)
) ENGINE=InnoDB;

-- =============================================
-- EQUIPMENT STOCK TRACKING
-- =============================================
CREATE TABLE equipment_stock (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    equipment_id    BIGINT UNSIGNED NOT NULL UNIQUE,
    stock_total     INT UNSIGNED NOT NULL DEFAULT 0,
    stock_available INT UNSIGNED NOT NULL DEFAULT 0,
    stock_reserved  INT UNSIGNED NOT NULL DEFAULT 0,
    stock_rented    INT UNSIGNED NOT NULL DEFAULT 0,
    stock_maintenance INT UNSIGNED NOT NULL DEFAULT 0,
    stock_damaged   INT UNSIGNED NOT NULL DEFAULT 0,
    stock_lost      INT UNSIGNED NOT NULL DEFAULT 0,
    reorder_point   INT UNSIGNED NOT NULL DEFAULT 2,
    last_counted_at DATETIME NULL,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_es_available (stock_available),
    INDEX idx_es_reorder (stock_available, reorder_point)
) ENGINE=InnoDB;

-- =============================================
-- EQUIPMENT UNITS (Individual items with barcode)
-- =============================================
CREATE TABLE equipment_units (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    equipment_id    BIGINT UNSIGNED NOT NULL,
    unit_barcode    VARCHAR(100) NOT NULL UNIQUE,
    serial_number   VARCHAR(100) NULL,
    condition_status ENUM('excellent','good','fair','poor','damaged','lost')
                    NOT NULL DEFAULT 'excellent',
    status          ENUM('available','reserved','rented','maintenance','damaged','lost','retired')
                    NOT NULL DEFAULT 'available',
    current_booking_id BIGINT UNSIGNED NULL,
    location        VARCHAR(100) NULL DEFAULT 'warehouse',
    last_checkout   DATETIME NULL,
    last_checkin    DATETIME NULL,
    purchase_date   DATE NULL,
    purchase_price  DECIMAL(12,2) NULL,
    notes           TEXT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_eu_equipment (equipment_id),
    INDEX idx_eu_barcode (unit_barcode),
    INDEX idx_eu_status (status),
    INDEX idx_eu_booking (current_booking_id)
) ENGINE=InnoDB;

-- =============================================
-- DAMAGE REPORTS
-- =============================================
CREATE TABLE damage_reports (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    warehouse_log_id    BIGINT UNSIGNED NOT NULL,
    equipment_id        BIGINT UNSIGNED NOT NULL,
    unit_id             BIGINT UNSIGNED NULL,
    booking_id          BIGINT UNSIGNED NOT NULL,
    reported_by         BIGINT UNSIGNED NOT NULL,
    damage_level        ENUM('minor','moderate','severe','total_loss') NOT NULL,
    damage_type         VARCHAR(100) NOT NULL,
    description         TEXT NOT NULL,
    photos              JSON NULL,
    estimated_repair_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    charge_amount       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    is_customer_fault   TINYINT(1) NOT NULL DEFAULT 1,
    status              ENUM('reported','assessed','charged','repaired','resolved')
                        NOT NULL DEFAULT 'reported',
    resolved_at         DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_dr_equipment (equipment_id),
    INDEX idx_dr_booking (booking_id),
    INDEX idx_dr_status (status),

    CONSTRAINT fk_dr_wl FOREIGN KEY (warehouse_log_id)
        REFERENCES warehouse_logs(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =============================================
-- WAREHOUSE LOCATIONS
-- =============================================
CREATE TABLE warehouse_locations (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(20) NOT NULL UNIQUE,
    name        VARCHAR(100) NOT NULL,
    zone        VARCHAR(50) NULL,
    shelf       VARCHAR(20) NULL,
    bin         VARCHAR(20) NULL,
    capacity    INT UNSIGNED NULL,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_wl_code (code)
) ENGINE=InnoDB;

-- =============================================
-- INVOICES
-- =============================================
CREATE TABLE invoices (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_number      VARCHAR(30) NOT NULL UNIQUE,
    -- Format: INV-YYYY-NNNN
    booking_id          BIGINT UNSIGNED NOT NULL,
    user_id             BIGINT UNSIGNED NOT NULL,
    invoice_type        ENUM('rental','deposit','penalty','refund','damage_charge')
                        NOT NULL DEFAULT 'rental',

    rental_subtotal     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    deposit_amount      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    insurance_amount    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    late_fee            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    damage_charge       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount            DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    tax_amount          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_amount        DECIMAL(12,2) NOT NULL,
    amount_paid         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    amount_due          DECIMAL(12,2) NOT NULL,

    currency            VARCHAR(3) NOT NULL DEFAULT 'IDR',
    status              ENUM('draft','sent','partial','paid','overdue',
                             'refunded','cancelled','void')
                        NOT NULL DEFAULT 'draft',
    due_date            DATE NULL,
    paid_at             DATETIME NULL,
    notes               TEXT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_inv_booking (booking_id),
    INDEX idx_inv_user (user_id),
    INDEX idx_inv_status (status),
    INDEX idx_inv_number (invoice_number),
    INDEX idx_inv_due (due_date, status),
    INDEX idx_inv_created (created_at)
) ENGINE=InnoDB;

-- =============================================
-- TRANSACTIONS (Payments)
-- =============================================
CREATE TABLE transactions (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_code    VARCHAR(30) NOT NULL UNIQUE,
    -- Format: TRX-YYYYMMDD-NNNN
    invoice_id          BIGINT UNSIGNED NOT NULL,
    booking_id          BIGINT UNSIGNED NOT NULL,
    user_id             BIGINT UNSIGNED NOT NULL,
    type                ENUM('payment','refund','deposit_hold','deposit_release',
                             'penalty_charge','damage_charge','adjustment')
                        NOT NULL,
    amount              DECIMAL(12,2) NOT NULL,
    direction           ENUM('in','out') NOT NULL,
    -- in = money coming in, out = money going out
    payment_method      ENUM('bank_transfer','e_wallet','cash','credit_card',
                             'system','deposit_deduction')
                        NULL,
    payment_reference   VARCHAR(200) NULL,
    -- bank ref number, e-wallet transaction ID, etc.
    bank_name           VARCHAR(100) NULL,
    account_number      VARCHAR(50) NULL,
    status              ENUM('pending','processing','completed','failed',
                             'refunded','cancelled')
                        NOT NULL DEFAULT 'pending',
    notes               TEXT NULL,
    processed_by        BIGINT UNSIGNED NULL,
    paid_at             DATETIME NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_trx_invoice (invoice_id),
    INDEX idx_trx_booking (booking_id),
    INDEX idx_trx_user (user_id),
    INDEX idx_trx_type (type),
    INDEX idx_trx_status (status),
    INDEX idx_trx_date (created_at),
    INDEX idx_trx_method (payment_method)
) ENGINE=InnoDB;

-- =============================================
-- PENALTY CALCULATIONS (Audit)
-- =============================================
CREATE TABLE penalty_calculations (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id          BIGINT UNSIGNED NOT NULL,
    penalty_type        ENUM('late_return','damage','lost_item') NOT NULL,
    days_late           INT UNSIGNED NOT NULL DEFAULT 0,
    fee_per_day         DECIMAL(12,2) NOT NULL,
    total_fee           DECIMAL(12,2) NOT NULL,
    damage_level        VARCHAR(20) NULL,
    replacement_value   DECIMAL(12,2) NULL,
    charge_percentage   DECIMAL(5,2) NULL,
    charge_amount       DECIMAL(12,2) NULL,
    deposit_deducted    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    additional_charge   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    -- amount beyond deposit
    calculated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    calculated_by       BIGINT UNSIGNED NULL,
    notes               TEXT NULL,

    INDEX idx_pc_booking (booking_id),
    INDEX idx_pc_type (penalty_type)
) ENGINE=InnoDB;

-- =============================================
-- DEPOSIT TRACKING
-- =============================================
CREATE TABLE deposits (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id      BIGINT UNSIGNED NOT NULL,
    user_id         BIGINT UNSIGNED NOT NULL,
    amount_held     DECIMAL(12,2) NOT NULL,
    amount_returned DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    amount_deducted DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status          ENUM('held','partial_return','fully_returned','forfeited')
                    NOT NULL DEFAULT 'held',
    held_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    released_at     DATETIME NULL,
    notes           TEXT NULL,

    INDEX idx_dep_booking (booking_id),
    INDEX idx_dep_user (user_id),
    INDEX idx_dep_status (status)
) ENGINE=InnoDB;

-- =============================================
-- REVENUE DAILY SUMMARY (for fast reporting)
-- =============================================
CREATE TABLE revenue_daily (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_date         DATE NOT NULL UNIQUE,
    total_bookings      INT UNSIGNED NOT NULL DEFAULT 0,
    total_revenue       DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    total_deposits      DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    total_refunds       DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    total_penalties     DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    total_damage_charges DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    net_revenue         DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    new_customers       INT UNSIGNED NOT NULL DEFAULT 0,
    active_rentals      INT UNSIGNED NOT NULL DEFAULT 0,
    late_returns        INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_rd_date (report_date)
) ENGINE=InnoDB;

-- =============================================
-- FINANCIAL PERIODS
-- =============================================
CREATE TABLE financial_periods (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    period_name VARCHAR(50) NOT NULL,
    period_type ENUM('daily','weekly','monthly','quarterly','yearly') NOT NULL,
    start_date  DATE NOT NULL,
    end_date    DATE NOT NULL,
    is_closed   TINYINT(1) NOT NULL DEFAULT 0,
    closed_at   DATETIME NULL,
    closed_by   BIGINT UNSIGNED NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_fp_dates (start_date, end_date),
    INDEX idx_fp_type (period_type)
) ENGINE=InnoDB;

-- =============================================
-- NOTIFICATIONS
-- =============================================
CREATE TABLE notifications (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid            CHAR(36) NOT NULL UNIQUE DEFAULT (UUID()),
    user_id         BIGINT UNSIGNED NOT NULL,
    booking_id      BIGINT UNSIGNED NULL,
    type            ENUM('booking_confirmed','booking_rejected','payment_received',
                         'checkout_reminder','return_reminder_h3','return_reminder_h1',
                         'late_return_warning','penalty_charged','deposit_refunded',
                         'damage_reported','booking_cancelled','general')
                    NOT NULL,
    channel         ENUM('sms','email','push','in_app') NOT NULL DEFAULT 'sms',
    title           VARCHAR(200) NOT NULL,
    message         TEXT NOT NULL,
    recipient       VARCHAR(50) NOT NULL,
    -- phone number or email
    status          ENUM('queued','sending','sent','delivered','failed','bounced')
                    NOT NULL DEFAULT 'queued',
    provider        VARCHAR(50) NULL,
    provider_ref    VARCHAR(200) NULL,
    -- Twilio SID, etc.
    retry_count     INT UNSIGNED NOT NULL DEFAULT 0,
    max_retries     INT UNSIGNED NOT NULL DEFAULT 3,
    sent_at         DATETIME NULL,
    delivered_at    DATETIME NULL,
    failed_at       DATETIME NULL,
    error_message   TEXT NULL,
    scheduled_at    DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_notif_user (user_id),
    INDEX idx_notif_booking (booking_id),
    INDEX idx_notif_type (type),
    INDEX idx_notif_status (status),
    INDEX idx_notif_scheduled (scheduled_at, status),
    INDEX idx_notif_created (created_at)
) ENGINE=InnoDB;

-- =============================================
-- NOTIFICATION TEMPLATES
-- =============================================
CREATE TABLE notification_templates (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(50) NOT NULL UNIQUE,
    name        VARCHAR(120) NOT NULL,
    channel     ENUM('sms','email','push','in_app') NOT NULL,
    subject     VARCHAR(200) NULL,
    body        TEXT NOT NULL,
    -- Supports placeholders: {{name}}, {{booking_code}}, {{date}}, {{amount}}
    variables   JSON NULL,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_ntpl_code (code),
    INDEX idx_ntpl_channel (channel)
) ENGINE=InnoDB;

-- =============================================
-- SMS PROVIDER LOG
-- =============================================
CREATE TABLE sms_provider_logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    notification_id BIGINT UNSIGNED NOT NULL,
    provider        VARCHAR(50) NOT NULL,
    provider_sid    VARCHAR(200) NULL,
    recipient       VARCHAR(50) NOT NULL,
    message         TEXT NOT NULL,
    status          VARCHAR(30) NOT NULL,
    error_code      VARCHAR(20) NULL,
    error_message   TEXT NULL,
    cost            DECIMAL(8,4) NULL,
    currency        VARCHAR(3) NULL,
    attempted_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_spl_notif (notification_id),
    INDEX idx_spl_provider (provider),
    INDEX idx_spl_status (status)
) ENGINE=InnoDB;

-- =============================================
-- USER NOTIFICATION PREFERENCES
-- =============================================
CREATE TABLE notification_preferences (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id             BIGINT UNSIGNED NOT NULL UNIQUE,
    sms_enabled         TINYINT(1) NOT NULL DEFAULT 1,
    email_enabled       TINYINT(1) NOT NULL DEFAULT 1,
    push_enabled        TINYINT(1) NOT NULL DEFAULT 1,
    booking_updates     TINYINT(1) NOT NULL DEFAULT 1,
    payment_updates     TINYINT(1) NOT NULL DEFAULT 1,
    reminder_enabled    TINYINT(1) NOT NULL DEFAULT 1,
    marketing_enabled   TINYINT(1) NOT NULL DEFAULT 0,
    quiet_hours_start   TIME NULL,
    quiet_hours_end     TIME NULL,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_np_user (user_id)
) ENGINE=InnoDB;
-- =============================================
-- AUTH: Default Users
-- =============================================

INSERT INTO users (name, email, phone, password_hash, role, is_verified, is_active) VALUES
('Super Admin',     'admin@camprent.id',      '081111111111', '$2y$12$LJ3m4ys3GzvX5E7n8qZ5e.8VhKw9QzGx0dRfGnHpYjKlMnOpQrSt', 'superadmin', 1, 1),
('Budi Santoso',    'budi@camprent.id',       '081222222222', '$2y$12$LJ3m4ys3GzvX5E7n8qZ5e.8VhKw9QzGx0dRfGnHpYjKlMnOpQrSt', 'admin',      1, 1),
('Andi Warehouse',  'andi.warehouse@camprent.id', '081333333333', '$2y$12$LJ3m4ys3GzvX5E7n8qZ5e.8VhKw9QzGx0dRfGnHpYjKlMnOpQrSt', 'warehouse',  1, 1),
('Dewi Finance',    'dewi.finance@camprent.id',   '081444444444', '$2y$12$LJ3m4ys3GzvX5E7n8qZ5e.8VhKw9QzGx0dRfGnHpYjKlMnOpQrSt', 'finance',    1, 1),
('Ahmad Rizki',     'ahmad@email.com',        '085678901234', '$2y$12$LJ3m4ys3GzvX5E7n8qZ5e.8VhKw9QzGx0dRfGnHpYjKlMnOpQrSt', 'customer',   1, 1),
('Siti Nurhaliza',  'siti@email.com',         '087812345678', '$2y$12$LJ3m4ys3GzvX5E7n8qZ5e.8VhKw9QzGx0dRfGnHpYjKlMnOpQrSt', 'customer',   1, 1),
('Dimas Prasetyo',  'dimas@email.com',        '082145678901', '$2y$12$LJ3m4ys3GzvX5E7n8qZ5e.8VhKw9QzGx0dRfGnHpYjKlMnOpQrSt', 'customer',   1, 1),
('Maya Indah',      'maya@email.com',         '081398765432', '$2y$12$LJ3m4ys3GzvX5E7n8qZ5e.8VhKw9QzGx0dRfGnHpYjKlMnOpQrSt', 'customer',   1, 1),
('Rina Wati',       'rina@email.com',         '081234567890', '$2y$12$LJ3m4ys3GzvX5E7n8qZ5e.8VhKw9QzGx0dRfGnHpYjKlMnOpQrSt', 'customer',   0, 1),
('Budi Hartono',    'budi.h@email.com',       '081987654321', '$2y$12$LJ3m4ys3GzvX5E7n8qZ5e.8VhKw9QzGx0dRfGnHpYjKlMnOpQrSt', 'customer',   1, 1);

-- =============================================
-- EQUIPMENT: Categories
-- =============================================

INSERT INTO categories (slug, name, description, icon, sort_order) VALUES
('tenda',        'Tenda',           'Tenda camping untuk 1-8 orang',          'fa-campground',   1),
('sleeping-bag', 'Sleeping Bag',    'Sleeping bag berbagai suhu rating',      'fa-bed',          2),
('kompor',       'Kompor & Dapur',  'Kompor portable dan cookset',            'fa-fire-burner',  3),
('carrier',      'Carrier & Tas',   'Carrier, daypack, dan tas hiking',       'fa-hiking',       4),
('matras',       'Matras & Hammock','Matras tidur dan hammock',              'fa-mattress-pillow', 5),
('aksesoris',    'Aksesoris',       'Headlamp, trekking pole, rain cover',   'fa-toolbox',      6);

-- =============================================
-- EQUIPMENT: Items
-- =============================================
INSERT INTO equipment (category_id, sku, barcode, name, brand, description, specifications, price_per_day, replacement_value, deposit_amount, stock_total, stock_available, image_primary, avg_rating, total_rentals, is_active) VALUES
(1, 'TND-001', 'EQP-TND-0001', 'Tenda Eiger Alfa 4P',           'Eiger',    'Tenda dome 4 orang, double layer, waterproof 3000mm',
    '{"weight":"3.2 kg","capacity":"4 orang","dimensions":"210x140x120 cm","material":"Polyester 75D","waterproof":"3000mm"}',
    150000.00, 2500000.00, 750000.00, 12, 8, '/uploads/tenda-eiger-alfa-4p.jpg', 4.65, 142, 1),

(1, 'TND-002', 'EQP-TND-0002', 'Tenda Consina Magnum 2P',       'Consina',  'Tenda dome 2 orang, ultralight, ideal untuk solo/duo hiking',
    '{"weight":"2.1 kg","capacity":"2 orang","dimensions":"210x130x100 cm","material":"Nylon Ripstop","waterproof":"4000mm"}',
    100000.00, 1800000.00, 540000.00, 6, 0, '/uploads/tenda-consina-magnum-2p.jpg', 4.40, 72, 1),

(1, 'TND-003', 'EQP-TND-0003', 'Tenda Naturehike Cloud Up 3P',  'Naturehike','Tenda ultralight 3 orang, freestanding',
    '{"weight":"1.8 kg","capacity":"3 orang","dimensions":"210x150x110 cm","material":"20D Silnylon","waterproof":"4000mm"}',
    175000.00, 3200000.00, 960000.00, 8, 5, '/uploads/tenda-naturehike-cloud-up.jpg', 4.80, 56, 1),

(2, 'SB-001',  'EQP-SB-0001',  'Sleeping Bag Eiger -10°C',      'Eiger',    'Sleeping bag untuk suhu -10°C, mummy shape',
    '{"weight":"1.8 kg","temp_rating":"-10°C","shape":"mummy","fill":"Hollow fiber 400gsm","size":"220x80 cm"}',
    50000.00, 800000.00, 240000.00, 20, 15, '/uploads/sb-eiger-minus10.jpg', 4.50, 118, 1),

(2, 'SB-002',  'EQP-SB-0002',  'Sleeping Bag Rei 300',          'Rei',      'Sleeping bag untuk suhu 0°C, rectangular',
    '{"weight":"1.5 kg","temp_rating":"0°C","shape":"rectangular","fill":"Hollow fiber 300gsm","size":"210x85 cm"}',
    40000.00, 600000.00, 180000.00, 15, 12, '/uploads/sb-rei-300.jpg', 4.30, 88, 1),

(3, 'KMP-001', 'EQP-KMP-0001', 'Kompor MSR PocketRocket 2',     'MSR',      'Kompor gas ultralight, wind-resistant',
    '{"weight":"85 gram","boil_time":"3.5 menit (1L)","fuel":"Isobutane canister","output":"8200 BTU"}',
    35000.00, 450000.00, 135000.00, 8, 2, '/uploads/kompormsr-pocketrocket.jpg', 4.70, 84, 1),

(3, 'KMP-002', 'EQP-KMP-0002', 'Cookset GSI Pinnacle Soloist II','GSI',      'Cookset 1 orang: pot 1.1L + pan + mug + spork',
    '{"weight":"340 gram","material":"Hard-anodized aluminum","includes":"pot, pan, mug, spork, sink"}',
    40000.00, 550000.00, 165000.00, 5, 5, '/uploads/gsi-pinnacle-soloist.jpg', 4.55, 62, 1),

(4, 'CAR-001', 'EQP-CAR-0001', 'Carrier Deuter Aircontact 60+10','Deuter',  'Carrier 60L dengan rain cover, Aircomfort system',
    '{"weight":"2.3 kg","volume":"60+10L","max_load":"25 kg","back_system":"Aircontact","rain_cover":true}',
    75000.00, 2200000.00, 660000.00, 10, 6, '/uploads/deuter-aircontact-60.jpg', 4.60, 96, 1),

(4, 'CAR-002', 'EQP-CAR-0002', 'Daypack Osprey Talon 22',        'Osprey',   'Daypack 22L untuk day hike, ventilated backpanel',
    '{"weight":"0.7 kg","volume":"22L","hydration_compatible":true,"rain_cover":false}',
    35000.00, 1200000.00, 360000.00, 8, 7, '/uploads/osprey-talon-22.jpg', 4.45, 54, 1),

(5, 'MAT-001', 'EQP-MAT-0001', 'Matras Thermarest Z Lite Sol',  'Thermarest','Matras foam reflektif, R-value 2.0',
    '{"weight":"410 gram","r_value":"2.0","type":"closed-cell foam","dimensions":"183x51x2 cm"}',
    25000.00, 650000.00, 195000.00, 15, 13, '/uploads/thermarest-zlite.jpg', 4.35, 76, 1),

(5, 'HAM-001', 'EQP-HAM-0001', 'Hammock Ticket To The Moon',    'TTTM',     'Hammock nylon parachute, max 200kg',
    '{"weight":"500 gram","max_load":"200 kg","dimensions":"320x200 cm","material":"Parachute nylon"}',
    30000.00, 500000.00, 150000.00, 10, 9, '/uploads/tttm-hammock.jpg', 4.50, 48, 1),

(6, 'ACC-001', 'EQP-ACC-0001', 'Headlamp Petzl Actik Core',     'Petzl',    'Headlamp rechargeable 450 lumens, red light mode',
    '{"weight":"82 gram","lumens":"450","battery":"rechargeable Li-ion","runtime":"2-60 jam","waterproof":"IPX4"}',
    20000.00, 650000.00, 195000.00, 20, 18, '/uploads/petzl-actik-core.jpg', 4.65, 92, 1),

(6, 'ACC-002', 'EQP-ACC-0002', 'Trekking Pole Black Diamond Trail','Black Diamond','Trekking pole aluminium, adjustable 100-140cm',
    '{"weight":"270 gram/piece","material":"Aluminum 7075","length":"100-140cm adjustable","grip":"Cork + EVA"}',
    25000.00, 750000.00, 225000.00, 12, 11, '/uploads/bd-trekking-pole.jpg', 4.40, 68, 1);

-- =============================================
-- EQUIPMENT: Availability Calendar (next 90 days)
-- =============================================
DELIMITER //
CREATE PROCEDURE generate_availability()
BEGIN
    DECLARE eq_id BIGINT UNSIGNED;
    DECLARE eq_stock INT;
    DECLARE eq_total INT;
    DECLARE d DATE;
    DECLARE done INT DEFAULT 0;
    DECLARE cur CURSOR FOR SELECT id, stock_available, stock_total FROM equipment WHERE is_active = 1;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

    OPEN cur;
    read_loop: LOOP
        FETCH cur INTO eq_id, eq_stock, eq_total;
        IF done THEN LEAVE read_loop; END IF;

        SET d = CURDATE();
        WHILE d <= DATE_ADD(CURDATE(), INTERVAL 90 DAY) DO
            INSERT INTO equipment_availability (equipment_id, date, stock_total, stock_booked, stock_available)
            VALUES (eq_id, d, eq_total, 0, eq_stock)
            ON DUPLICATE KEY UPDATE stock_total = eq_total, stock_available = eq_stock;
            SET d = DATE_ADD(d, INTERVAL 1 DAY);
        END WHILE;
    END LOOP;
    CLOSE cur;
END //
DELIMITER ;

CALL generate_availability();
DROP PROCEDURE generate_availability;

-- =============================================
-- BOOKING: Cancellation Policies
-- =============================================

INSERT INTO cancellation_policies (name, hours_before_start, refund_percentage, description) VALUES
('Full Refund',   48, 100.00, 'Pembatalan > 48 jam sebelum tanggal sewa: refund 100%'),
('Partial Refund', 24,  50.00, 'Pembatalan 24-48 jam sebelum tanggal sewa: refund 50%'),
('No Refund',      0,   0.00, 'Pembatalan < 24 jam sebelum tanggal sewa: tidak ada refund');

-- =============================================
-- NOTIFICATION: Templates
-- =============================================

INSERT INTO notification_templates (code, name, channel, subject, body, variables) VALUES
('booking_confirmed', 'Booking Dikonfirmasi', 'sms', NULL,
    'Hai {{name}}, booking {{booking_code}} untuk {{equipment_name}} ({{start_date}} - {{end_date}}) telah dikonfirmasi. Total: Rp {{total_amount}}. Terima kasih! - CampRent Pro',
    '["name","booking_code","equipment_name","start_date","end_date","total_amount"]'),

('payment_received', 'Pembayaran Diterima', 'sms', NULL,
    'Hai {{name}}, pembayaran sebesar Rp {{amount}} untuk booking {{booking_code}} telah kami terima. Peralatan siap diambil. - CampRent Pro',
    '["name","amount","booking_code"]'),

('return_reminder_h3', 'Pengingat Pengembalian H-3', 'sms', NULL,
    'Hai {{name}}, pengingat: peralatan untuk booking {{booking_code}} harus dikembalikan pada {{return_date}}. Jangan lupa! - CampRent Pro',
    '["name","booking_code","return_date"]'),

('return_reminder_h1', 'Pengingat Pengembalian H-1', 'sms', NULL,
    'Hai {{name}}, BESOK adalah batas pengembalian peralatan booking {{booking_code}} ({{return_date}}). Segera kembalikan untuk menghindari denda Rp 25.000/hari. - CampRent Pro',
    '["name","booking_code","return_date"]'),

('late_warning', 'Peringatan Keterlambatan', 'sms', NULL,
    'Hai {{name}}, peralatan booking {{booking_code}} TERLAMBAT {{days_late}} hari. Denda: Rp {{late_fee}}. Segera kembalikan! - CampRent Pro',
    '["name","booking_code","days_late","late_fee"]'),

('deposit_refunded', 'Deposit Dikembalikan', 'sms', NULL,
    'Hai {{name}}, deposit sebesar Rp {{amount}} untuk booking {{booking_code}} telah dikembalikan. Terima kasih! - CampRent Pro',
    '["name","amount","booking_code"]'),

('booking_rejected', 'Booking Ditolak', 'sms', NULL,
    'Hai {{name}}, mohon maaf booking {{booking_code}} tidak dapat diproses. Alasan: {{reason}}. Silakan hubungi kami. - CampRent Pro',
    '["name","booking_code","reason"]');
