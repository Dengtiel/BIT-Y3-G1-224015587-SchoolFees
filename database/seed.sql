-- =====================================================================
--  FeeTrack — seed.sql  (run AFTER schema.sql)
--  Demo accounts (plain-text passwords shown ONLY for marking/demo):
--    admin  / Admin@123   (role: admin)
--    bursar / Bursar@123  (role: bursar)
--    viewer / Viewer@123  (role: viewer — read only)
-- =====================================================================
USE school_fees_db;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE payments;
TRUNCATE TABLE fees;
TRUNCATE TABLE students;
TRUNCATE TABLE users;
SET FOREIGN_KEY_CHECKS = 1;

-- Hashes generated with PHP password_hash(..., PASSWORD_DEFAULT)
INSERT INTO users (user_id, username, email, password_hash, role, created_at) VALUES
(1, 'admin',  'admin@feetrack.local',  '$2y$10$Vugp81aEDRe4.Dm5b2E/EurHMBaxlaYrH7W2DSDV0K4nfHGztYVLu', 'admin',  '2026-01-02 08:00:00'),
(2, 'bursar', 'bursar@feetrack.local', '$2y$10$kZVVmA3qTRKaUXmf6VQM0uo4H3HTglOHTiR8zl5Z9h44fxXdQPrzq', 'bursar', '2026-01-02 08:05:00'),
(3, 'viewer', 'viewer@feetrack.local', '$2y$10$eyOaTIdlDdTvzUdsEqUIMu1HNLjpWN4ljCghQH/NKX2RSj58XkUDe', 'viewer', '2026-01-02 08:10:00');

INSERT INTO students (student_id, reg_number, full_name, class_level) VALUES
(1,  'STU-2026-0001', 'Achol Deng Garang',   'S3'),
(2,  'STU-2026-0002', 'Mugisha Eric',        'P5'),
(3,  'STU-2026-0003', 'Uwase Aline',         'S1'),
(4,  'STU-2026-0004', 'Malual Chol Akec',    'S6'),
(5,  'STU-2026-0005', 'Ishimwe Kevin',       'P2'),
(6,  'STU-2026-0006', 'Nyibol Ayen Kuol',    'P6'),
(7,  'STU-2026-0007', 'Habimana Jean Paul',  'S4'),
(8,  'STU-2026-0008', 'Keza Diane',          'P1'),
(9,  'STU-2026-0009', 'Garang Mabior Atem',  'S2'),
(10, 'STU-2026-0010', 'Ingabire Sandrine',   'S5');

-- amount_paid starts at 0 and is recalculated from payments below
INSERT INTO fees (fee_id, student_id, term, amount_due, amount_paid) VALUES
(1,  1,  '2026 Term 1', 250000.00, 0),
(2,  1,  '2026 Term 2', 250000.00, 0),
(3,  2,  '2026 Term 1', 150000.00, 0),
(4,  3,  '2026 Term 1', 250000.00, 0),
(5,  4,  '2026 Term 1', 250000.00, 0),
(6,  5,  '2026 Term 1', 150000.00, 0),
(7,  6,  '2026 Term 1', 150000.00, 0),
(8,  7,  '2026 Term 1', 250000.00, 0),
(9,  8,  '2026 Term 1', 150000.00, 0),
(10, 9,  '2026 Term 1', 250000.00, 0),
(11, 10, '2026 Term 1', 250000.00, 0),
(12, 2,  '2026 Term 2', 150000.00, 0);

INSERT INTO payments (payment_id, fee_id, amount, payment_date, method, receipt_no) VALUES
(1,  1,  150000.00, '2026-01-12', 'Mobile Money',  'RCT-20260112-A1B2C3'),
(2,  1,  100000.00, '2026-02-03', 'Bank Transfer', 'RCT-20260203-D4E5F6'),
(3,  2,  100000.00, '2026-05-06', 'Cash',          'RCT-20260506-0A1B2C'),
(4,  3,  150000.00, '2026-01-15', 'Cash',          'RCT-20260115-3D4E5F'),
(5,  5,  200000.00, '2026-01-20', 'Bank Transfer', 'RCT-20260120-6A7B8C'),
(6,  6,   75000.00, '2026-01-22', 'Mobile Money',  'RCT-20260122-9D0E1F'),
(7,  7,  150000.00, '2026-01-10', 'Card',          'RCT-20260110-2A3B4C'),
(8,  9,   50000.00, '2026-02-14', 'Cash',          'RCT-20260214-5D6E7F'),
(9,  10, 250000.00, '2026-01-09', 'Bank Transfer', 'RCT-20260109-8A9B0C'),
(10, 11, 125000.00, '2026-03-01', 'Mobile Money',  'RCT-20260301-1D2E3F');

-- Keep fees.amount_paid consistent with the payments table
UPDATE fees f
SET f.amount_paid = (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.fee_id = f.fee_id);
