-- =====================================================================
--  Online School Fees Management (FeeTrack)
--  Student : DENG MAYEN DENG AKOL  (224015587)
--  File    : schema.sql  — creates the database and the 4 core tables
--  Engine  : MySQL 8 / MariaDB 10.4+ (InnoDB, utf8mb4)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS school_fees_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE school_fees_db;

-- Drop in child -> parent order so foreign keys never block a re-run
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS fees;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS users;

-- ---------------------------------------------------------------------
-- 1. users — system accounts (registration / login with password_hash)
--    role: admin  = everything incl. user management
--          bursar = manage students, fees and payments
--          viewer = read-only (default for self-registered accounts)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    user_id       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    username      VARCHAR(30)   NOT NULL,
    email         VARCHAR(120)  NOT NULL,
    password_hash VARCHAR(255)  NOT NULL,
    role          ENUM('admin','bursar','viewer') NOT NULL DEFAULT 'viewer',
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_users          PRIMARY KEY (user_id),
    CONSTRAINT uq_users_username UNIQUE (username),
    CONSTRAINT uq_users_email    UNIQUE (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. students — one row per learner
-- ---------------------------------------------------------------------
CREATE TABLE students (
    student_id  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    reg_number  VARCHAR(30)  NOT NULL,
    full_name   VARCHAR(100) NOT NULL,
    class_level VARCHAR(10)  NOT NULL,
    CONSTRAINT pk_students     PRIMARY KEY (student_id),
    CONSTRAINT uq_students_reg UNIQUE (reg_number),
    INDEX idx_students_name  (full_name),
    INDEX idx_students_class (class_level)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. fees — what a student owes for one term
--    * one fee record per student per term (composite UNIQUE)
--    * amount_paid is kept equal to SUM(payments.amount) inside the same
--      DB transaction as every payment insert/update/delete
--    * balance is a STORED GENERATED column, computed by the DBMS, so it
--      can never disagree with amount_due - amount_paid
-- ---------------------------------------------------------------------
CREATE TABLE fees (
    fee_id      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    student_id  INT UNSIGNED  NOT NULL,
    term        VARCHAR(20)   NOT NULL,            -- e.g. "2026 Term 1"
    amount_due  DECIMAL(12,2) NOT NULL,
    amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    balance     DECIMAL(12,2) AS (amount_due - amount_paid) STORED,
    CONSTRAINT pk_fees              PRIMARY KEY (fee_id),
    CONSTRAINT uq_fees_student_term UNIQUE (student_id, term),
    CONSTRAINT fk_fees_student      FOREIGN KEY (student_id)
        REFERENCES students (student_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT chk_fees_due  CHECK (amount_due > 0),
    CONSTRAINT chk_fees_paid CHECK (amount_paid >= 0 AND amount_paid <= amount_due),
    INDEX idx_fees_term (term)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. payments — each money receipt against a fee record
-- ---------------------------------------------------------------------
CREATE TABLE payments (
    payment_id   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    fee_id       INT UNSIGNED  NOT NULL,
    amount       DECIMAL(12,2) NOT NULL,
    payment_date DATE          NOT NULL,
    method       ENUM('Cash','Mobile Money','Bank Transfer','Card') NOT NULL,
    receipt_no   VARCHAR(30)   NOT NULL,
    CONSTRAINT pk_payments         PRIMARY KEY (payment_id),
    CONSTRAINT uq_payments_receipt UNIQUE (receipt_no),
    CONSTRAINT fk_payments_fee     FOREIGN KEY (fee_id)
        REFERENCES fees (fee_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT chk_payments_amount CHECK (amount > 0),
    INDEX idx_payments_date (payment_date)
) ENGINE=InnoDB;
