CREATE DATABASE IF NOT EXISTS brygo
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE brygo;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('resident', 'staff', 'admin') NOT NULL DEFAULT 'resident',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS residents (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    first_name VARCHAR(80) NOT NULL,
    middle_name VARCHAR(80) NULL,
    last_name VARCHAR(80) NOT NULL,
    birth_date DATE NULL,
    contact_number VARCHAR(30) NULL,
    address VARCHAR(255) NOT NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_residents_user_id (user_id),
    KEY idx_residents_name (last_name, first_name),
    CONSTRAINT fk_residents_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_residents_created_by
        FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS document_types (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    requirements TEXT NULL,
    fee DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    fee_label VARCHAR(120) NOT NULL DEFAULT 'Confirm with barangay office',
    processing_days SMALLINT UNSIGNED NOT NULL DEFAULT 5,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_document_types_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS document_requests (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_code VARCHAR(30) NOT NULL,
    resident_user_id INT UNSIGNED NOT NULL,
    document_type_id INT UNSIGNED NOT NULL,
    purpose VARCHAR(500) NOT NULL,
    status ENUM(
        'submitted',
        'under_review',
        'approved',
        'rejected',
        'ready_for_release',
        'released'
    ) NOT NULL DEFAULT 'submitted',
    review_note TEXT NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_document_requests_code (request_code),
    KEY idx_document_requests_resident (resident_user_id, created_at),
    KEY idx_document_requests_status (status),
    CONSTRAINT fk_document_requests_resident
        FOREIGN KEY (resident_user_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_document_requests_type
        FOREIGN KEY (document_type_id) REFERENCES document_types (id) ON DELETE RESTRICT,
    CONSTRAINT fk_document_requests_reviewer
        FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS resident_questions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    resident_user_id INT UNSIGNED NOT NULL,
    subject VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    priority ENUM('routine', 'semi_urgent', 'urgent') NOT NULL DEFAULT 'routine',
    status ENUM('open', 'answered', 'closed') NOT NULL DEFAULT 'open',
    staff_reply TEXT NULL,
    replied_by INT UNSIGNED NULL,
    replied_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_resident_questions_resident (resident_user_id, created_at),
    KEY idx_resident_questions_status (status),
    KEY idx_resident_questions_priority (priority, created_at),
    CONSTRAINT fk_resident_questions_resident
        FOREIGN KEY (resident_user_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_resident_questions_reply_user
        FOREIGN KEY (replied_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS announcements (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    author_id INT UNSIGNED NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    published_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_announcements_published (is_published, published_at),
    CONSTRAINT fk_announcements_author
        FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

SET @schema_name = DATABASE();

SET @migration_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'document_types' AND COLUMN_NAME = 'requirements') = 0,
    'ALTER TABLE document_types ADD COLUMN requirements TEXT NULL AFTER description',
    'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @migration_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'document_types' AND COLUMN_NAME = 'fee_label') = 0,
    'ALTER TABLE document_types ADD COLUMN fee_label VARCHAR(120) NOT NULL DEFAULT ''Confirm with barangay office'' AFTER fee',
    'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @migration_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'resident_questions' AND COLUMN_NAME = 'priority') = 0,
    'ALTER TABLE resident_questions ADD COLUMN priority ENUM(''routine'', ''semi_urgent'', ''urgent'') NOT NULL DEFAULT ''routine'' AFTER message',
    'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @migration_sql = IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS
     WHERE TABLE_SCHEMA = @schema_name AND TABLE_NAME = 'resident_questions' AND INDEX_NAME = 'idx_resident_questions_priority') = 0,
    'ALTER TABLE resident_questions ADD KEY idx_resident_questions_priority (priority, created_at)',
    'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

INSERT INTO document_types (name, description, requirements, fee, fee_label, processing_days)
VALUES
    (
        'Barangay Clearance',
        'For employment, police or NBI clearance, banking, ID applications, and other official transactions.',
        'Valid government-issued ID (original and photocopy)\nProof of residency: utility bill, lease, or voter''s record\nCurrent-year Cedula\nCompleted request form',
        20.00,
        '₱20–₱100 (personal); ₱50–₱100 (loan or legal use)',
        3
    ),
    (
        'Certificate of Residency',
        'For school and scholarship applications, utility connections, and proof of local residence.',
        'Valid government-issued ID (students may use a School ID)\nProof of local address: utility bill, lease, or purok endorsement\nCurrent-year Cedula, if required by the barangay',
        20.00,
        '₱20–₱100',
        3
    ),
    (
        'Certificate of Indigency',
        'For eligible medical or burial assistance, PAO legal aid, hospital charity care, and financial aid.',
        'Valid government-issued ID\nProof of residency or certification from the Purok leader\nSupporting document for the request (hospital bill, medical abstract, school assessment, or death certificate)',
        0.00,
        'Free (₱0), subject to eligibility and local rules',
        5
    ),
    (
        'First-Time Jobseeker Certification',
        'For eligible first-time jobseekers seeking government-fee waivers under RA 11261.',
        'Valid government-issued ID or School ID\nProof of at least six months'' residence in the barangay\nSigned Oath of Undertaking, available from the barangay hall',
        0.00,
        'Free (₱0); once per lifetime under RA 11261',
        3
    ),
    (
        'Barangay Business Clearance',
        'For new or renewing business permit applications with the City or Municipality.',
        'DTI registration (sole proprietorship) or SEC registration (corporation)\nLease agreement or proof of ownership (land title or tax declaration)\nValid ID of the business owner\nCurrent-year Cedula\nSketch or map of the business location',
        100.00,
        '₱100–₱1,000+; varies by business type, capitalization, and floor area',
        5
    )
ON DUPLICATE KEY UPDATE
    name = VALUES(name);
