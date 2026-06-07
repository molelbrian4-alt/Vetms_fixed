-- ============================================================
-- VetMS - Veterinary System Database Schema
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS vet_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vet_db;

-- ============================================================
-- Table: users
-- Stores staff/admin accounts for the system
-- ============================================================
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(150)          NOT NULL,
    email       VARCHAR(191)          NOT NULL UNIQUE,
    password    VARCHAR(255)          NOT NULL,
    role        ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    created_at  TIMESTAMP             NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- Table: appointments
-- ============================================================
CREATE TABLE appointments (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    patient_name VARCHAR(150)                           NOT NULL,
    appt_date    DATE                                   NOT NULL,
    status       ENUM('pending','finished','cancelled') NOT NULL DEFAULT 'pending',
    notes        TEXT                                   NULL,
    created_by   INT                                    NOT NULL,
    created_at   TIMESTAMP                              NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP                              NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_appt_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_appt_date       ON appointments(appt_date);
CREATE INDEX idx_appt_status     ON appointments(status);
CREATE INDEX idx_appt_created_by ON appointments(created_by);

-- ============================================================
-- Sample Users  (password for ALL = "password123")
-- Hash: bcrypt cost 12
-- ============================================================
INSERT INTO users (id, full_name, email, password, role) VALUES
(1, 'Dr. Admin Smith', 'admin@vetms.com', '$2y$12$A6sPHwCPDTJPHSQzJfCQYO5Ge3o2YZGu6Ll0AOnK4mxMFU/TF3bZ6', 'admin'),
(2, 'Nurse Jane Doe',  'jane@vetms.com',  '$2y$12$A6sPHwCPDTJPHSQzJfCQYO5Ge3o2YZGu6Ll0AOnK4mxMFU/TF3bZ6', 'staff'),
(3, 'Staff Bob Lee',   'bob@vetms.com',   '$2y$12$A6sPHwCPDTJPHSQzJfCQYO5Ge3o2YZGu6Ll0AOnK4mxMFU/TF3bZ6', 'staff');

-- ============================================================
-- Sample Appointments (spread across months for chart data)
-- ============================================================
INSERT INTO appointments (patient_name, appt_date, status, notes, created_by) VALUES
('Max (Golden Retriever)',   '2025-01-05', 'finished',   'Annual checkup completed. Vaccines updated.',         1),
('Bella (Labrador)',         '2025-01-12', 'finished',   'Follow-up for skin allergy. Stable.',                 2),
('Charlie (Persian Cat)',    '2025-01-18', 'cancelled',  'Owner rescheduled to February.',                      1),
('Luna (Poodle)',            '2025-01-25', 'finished',   'Routine vaccination administered.',                   3),
('Cooper (Beagle)',          '2025-02-03', 'finished',   'Dental cleaning done.',                               1),
('Daisy (Siamese Cat)',      '2025-02-14', 'cancelled',  'No-show. Called to reschedule.',                      2),
('Rocky (German Shepherd)',  '2025-02-20', 'finished',   'Post-surgery follow-up, healing well.',               1),
('Milo (Bulldog)',           '2025-03-07', 'finished',   'Prescribed new medication for ear infection.',        3),
('Zoe (Maine Coon)',         '2025-03-15', 'finished',   'Eye examination, drops prescribed.',                  1),
('Buddy (Husky)',            '2025-03-22', 'cancelled',  'Owner requested cancellation.',                       2),
('Lola (Shih Tzu)',          '2025-04-02', 'finished',   'Physiotherapy session 1 of 4.',                       1),
('Teddy (Ragdoll Cat)',      '2025-04-10', 'finished',   'Blood work results reviewed. Normal.',                3),
('Sadie (Dachshund)',        '2025-04-19', 'pending',    'First visit, general consultation.',                  2),
('Jack (Rottweiler)',        '2025-05-05', 'finished',   'Diabetes monitoring review.',                         1),
('Chloe (Tabby Cat)',        '2025-05-13', 'finished',   'Spay procedure completed successfully.',              2),
('Oliver (Border Collie)',   '2025-05-21', 'cancelled',  'Emergency prevented attendance.',                     1),
('Leo (Bengal Cat)',         '2025-06-04', 'finished',   'Injury assessment completed.',                        3),
('Nala (Maltese)',           '2025-06-18', 'finished',   'Grooming and health check done.',                     1),
('Bear (Akita)',             '2025-07-09', 'pending',    'Awaiting specialist referral outcome.',               2),
('Lily (Domestic Cat)',      '2025-07-16', 'finished',   'Routine deworming administered.',                     1),
('Duke (Great Dane)',        '2025-08-06', 'finished',   'Booster shots given.',                               3),
('Stella (Cavalier King)',   '2025-08-20', 'cancelled',  'Owner travel issue, rebooked.',                       1),
('Rex (Doberman)',           '2025-09-03', 'finished',   'Hip dysplasia management session.',                   2),
('Molly (Cocker Spaniel)',   '2025-09-17', 'pending',    'New patient intake forms pending.',                   1),
('Simba (Abyssinian Cat)',   '2025-10-08', 'finished',   'Annual flu vaccination administered.',                1),
('Rosie (Pomeranian)',       '2025-10-22', 'pending',    'Lab results not yet received.',                       3),
('Zeus (Labrador)',          '2025-11-05', 'finished',   'Heart check-up, stable.',                             1),
('Penny (Sphynx Cat)',       '2025-11-19', 'cancelled',  'Vet unavailable, rescheduled.',                       2),
('Thor (Bernese Mountain)',  '2025-12-10', 'finished',   'End-of-year comprehensive checkup.',                  1),
('Koda (Alaskan Malamute)',  '2025-12-17', 'pending',    'Awaiting owner confirmation.',                        3),
('Shadow (Black Labrador)',  '2026-01-08', 'pending',    'New year consultation booked.',                       1),
('Biscuit (Beagle)',         '2026-02-05', 'pending',    'Scheduled for full blood panel.',                     2),
('Maple (Golden Retriever)', '2026-02-12', 'pending',    'Follow-up for respiratory issues.',                   1),
('Ace (German Shepherd)',    '2026-02-17', 'pending',    'Today appointment - weight and BP check.',            3);

SET FOREIGN_KEY_CHECKS = 1;
