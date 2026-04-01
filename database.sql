-- Alumni Information System Database
-- Run this script to set up the database

CREATE DATABASE IF NOT EXISTS alumni_db CHARACTER SET utf8 COLLATE utf8_general_ci;
USE alumni_db;

-- =============================================
-- Table: Alumni
-- =============================================
CREATE TABLE IF NOT EXISTS alumni (
    alumni_id      INT AUTO_INCREMENT PRIMARY KEY,
    student_id     VARCHAR(20) NOT NULL UNIQUE,
    first_name     VARCHAR(50) NOT NULL,
    last_name      VARCHAR(50) NOT NULL,
    middle_name    VARCHAR(50),
    email          VARCHAR(100) NOT NULL UNIQUE,
    phone          VARCHAR(20),
    address        TEXT,
    gender         ENUM('Male','Female','Other') NOT NULL,
    date_of_birth  DATE,
    degree         VARCHAR(100) NOT NULL,
    major          VARCHAR(100),
    graduation_year YEAR NOT NULL,
    gpa            DECIMAL(3,2),
    photo          VARCHAR(255),
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- Table: Employment
-- =============================================
CREATE TABLE IF NOT EXISTS employment (
    employment_id  INT AUTO_INCREMENT PRIMARY KEY,
    alumni_id      INT NOT NULL,
    company_name   VARCHAR(150) NOT NULL,
    job_title      VARCHAR(100) NOT NULL,
    industry       VARCHAR(100),
    employment_type ENUM('Full-time','Part-time','Contract','Freelance','Self-employed','Unemployed') NOT NULL,
    start_date     DATE NOT NULL,
    end_date       DATE,
    is_current     TINYINT(1) DEFAULT 0,
    salary_range   VARCHAR(50),
    location       VARCHAR(150),
    description    TEXT,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (alumni_id) REFERENCES alumni(alumni_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- Table: Event
-- =============================================
CREATE TABLE IF NOT EXISTS event (
    event_id       INT AUTO_INCREMENT PRIMARY KEY,
    event_name     VARCHAR(150) NOT NULL,
    event_type     ENUM('Reunion','Seminar','Workshop','Career Fair','Networking','Webinar','Other') NOT NULL,
    description    TEXT,
    event_date     DATE NOT NULL,
    event_time     TIME,
    end_date       DATE,
    venue          VARCHAR(200),
    address        TEXT,
    is_online      TINYINT(1) DEFAULT 0,
    meeting_link   VARCHAR(255),
    max_capacity   INT,
    registration_fee DECIMAL(10,2) DEFAULT 0.00,
    organizer      VARCHAR(100),
    status         ENUM('Upcoming','Ongoing','Completed','Cancelled') DEFAULT 'Upcoming',
    banner         VARCHAR(255),
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- Table: Event Participation
-- =============================================
CREATE TABLE IF NOT EXISTS event_participation (
    participation_id INT AUTO_INCREMENT PRIMARY KEY,
    event_id         INT NOT NULL,
    alumni_id        INT NOT NULL,
    registered_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    attendance_status ENUM('Registered','Attended','No-show','Cancelled') DEFAULT 'Registered',
    payment_status   ENUM('Paid','Unpaid','Waived','N/A') DEFAULT 'N/A',
    feedback         TEXT,
    rating           TINYINT CHECK (rating BETWEEN 1 AND 5),
    UNIQUE KEY unique_participation (event_id, alumni_id),
    FOREIGN KEY (event_id) REFERENCES event(event_id) ON DELETE CASCADE,
    FOREIGN KEY (alumni_id) REFERENCES alumni(alumni_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- Sample Data
-- =============================================
INSERT INTO alumni (student_id, first_name, last_name, middle_name, email, phone, address, gender, date_of_birth, degree, major, graduation_year, gpa) VALUES
('2018-00001', 'Maria', 'Santos', 'Cruz', 'maria.santos@email.com', '09171234567', 'Quezon City, Metro Manila', 'Female', '1997-03-15', 'Bachelor of Science', 'Computer Science', 2021, 1.75),
('2018-00002', 'Juan', 'Dela Cruz', 'Reyes', 'juan.delacruz@email.com', '09281234567', 'Makati City, Metro Manila', 'Male', '1997-07-22', 'Bachelor of Science', 'Information Technology', 2021, 1.50),
('2019-00003', 'Ana', 'Reyes', 'Bautista', 'ana.reyes@email.com', '09391234567', 'Pasig City, Metro Manila', 'Female', '1998-11-10', 'Bachelor of Arts', 'Communication', 2022, 2.00),
('2017-00004', 'Carlos', 'Garcia', 'Lim', 'carlos.garcia@email.com', '09501234567', 'Mandaluyong City', 'Male', '1996-05-30', 'Bachelor of Science', 'Business Administration', 2020, 1.25);

INSERT INTO employment (alumni_id, company_name, job_title, industry, employment_type, start_date, is_current, location) VALUES
(1, 'Globe Telecom', 'Software Engineer', 'Telecommunications', 'Full-time', '2021-08-01', 1, 'Taguig City'),
(2, 'Accenture Philippines', 'IT Consultant', 'IT Services', 'Full-time', '2022-01-15', 1, 'Mandaluyong City'),
(3, 'ABS-CBN Corporation', 'Content Writer', 'Media', 'Full-time', '2022-06-01', 1, 'Quezon City'),
(4, 'BDO Unibank', 'Business Analyst', 'Banking', 'Full-time', '2020-09-01', 1, 'Makati City');

INSERT INTO event (event_name, event_type, description, event_date, event_time, venue, is_online, max_capacity, organizer, status) VALUES
('Alumni Homecoming 2024', 'Reunion', 'Annual alumni homecoming celebration for all batches.', '2024-12-15', '14:00:00', 'University Gymnasium', 0, 500, 'Alumni Affairs Office', 'Completed'),
('Career Fair 2025', 'Career Fair', 'Connect with top companies and explore career opportunities.', '2025-03-20', '08:00:00', 'University Covered Courts', 0, 300, 'Career Development Center', 'Completed'),
('Tech Talk: AI in the Modern Workplace', 'Seminar', 'A seminar on artificial intelligence trends and applications.', '2025-06-10', '10:00:00', 'Online via Zoom', 1, 200, 'IT Alumni Chapter', 'Completed'),
('Alumni Networking Night 2025', 'Networking', 'Exclusive networking event for alumni professionals.', '2025-09-05', '18:00:00', 'Marriott Hotel Manila', 0, 150, 'Alumni Affairs Office', 'Upcoming');

INSERT INTO event_participation (event_id, alumni_id, attendance_status, payment_status) VALUES
(1, 1, 'Attended', 'N/A'),
(1, 2, 'Attended', 'N/A'),
(1, 3, 'No-show', 'N/A'),
(2, 1, 'Attended', 'N/A'),
(2, 4, 'Attended', 'N/A'),
(3, 2, 'Attended', 'N/A'),
(3, 3, 'Attended', 'N/A'),
(4, 1, 'Registered', 'Unpaid'),
(4, 4, 'Registered', 'Unpaid');
