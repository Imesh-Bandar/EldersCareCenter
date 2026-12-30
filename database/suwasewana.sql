CREATE DATABASE IF NOT EXISTS suwasewana CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE suwasewana;

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(90) NOT NULL,
    email VARCHAR(180) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('family', 'caregiver', 'admin') NOT NULL DEFAULT 'family',
    photo VARCHAR(120),
    specialty VARCHAR(120)
) ENGINE = InnoDB;

CREATE TABLE services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(90) NOT NULL UNIQUE,
    description VARCHAR(350) NOT NULL,
    rate DECIMAL(10, 2) UNSIGNED NOT NULL,
    active BOOLEAN DEFAULT TRUE NOT NULL
) ENGINE = InnoDB;

CREATE TABLE skills (
    caregiver INT NOT NULL,
    service INT NOT NULL,
    PRIMARY KEY (caregiver, service),
    FOREIGN KEY (caregiver) REFERENCES users (id),
    FOREIGN KEY (service) REFERENCES services (id)
) ENGINE = InnoDB;

CREATE TABLE slots (
    id INT PRIMARY KEY AUTO_INCREMENT,
    caregiver INT NOT NULL,
    starts DATETIME NOT NULL,
    UNIQUE (caregiver, starts),
    FOREIGN KEY (caregiver) REFERENCES users (id)
) ENGINE = InnoDB;

CREATE TABLE bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    family INT NOT NULL,
    slot INT NOT NULL,
    service INT NOT NULL,
    patient VARCHAR(90) NOT NULL,
    phone VARCHAR(24) NOT NULL,
    address VARCHAR(255) NOT NULL,
    notes VARCHAR(500) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    status ENUM('Requested', 'Confirmed', 'Completed', 'Cancelled', 'Declined') NOT NULL DEFAULT 'Requested',
    created TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    -- Cancelled and declined visits retain history without claiming a slot.
    reserved INT GENERATED ALWAYS AS (IF(status IN ('Cancelled', 'Declined'), NULL, slot)) STORED,
    UNIQUE (reserved),
    FOREIGN KEY (family) REFERENCES users (id),
    FOREIGN KEY (slot) REFERENCES slots (id),
    FOREIGN KEY (service) REFERENCES services (id)
) ENGINE = InnoDB;

-- Demo only
SET
    @pw = '$2y$10$y9iNYg.aDXfMIp0UOnpAROoazx2BKuhv5g5SMpjt/RN8KhCY8e9Zq';

INSERT INTO
    users
VALUES
    (1, 'Maya Silva', 'family@suwasewana.test', @pw, 'family', NULL, NULL),
    (2, 'Suwasewana Office', 'admin@suwasewana.test', @pw, 'admin', NULL, NULL),
    (
        3,
        'Anika Roy',
        'anika@suwasewana.test',
        @pw,
        'caregiver',
        '1594824476967-48c8b964273f.jpg',
        'Home nurse'
    ),
    (
        4,
        'Dev Kumar',
        'dev@suwasewana.test',
        @pw,
        'caregiver',
        '1612349317150-e413f6a5b16d.jpg',
        'Recovery nurse'
    ),
    (
        5,
        'Sara Lee',
        'sara@suwasewana.test',
        @pw,
        'caregiver',
        '1559839734-2b71ea197ec2.jpg',
        'Elder care specialist'
    );

INSERT INTO
    services
VALUES
    (
        1,
        'Home nursing',
        'A nurse visits for routine checks, dressing changes and support with prescribed care.',
        2500,
        1
    ),
    (
        2,
        'Elderly care',
        'Gentle assistance with washing, dressing, meals and everyday routines.',
        1800,
        1
    ),
    (
        3,
        'Recovery care',
        'Support after a hospital stay, from mobility assistance to follow-up care.',
        2800,
        1
    ),
    (
        4,
        'Companionship',
        'Time for conversation, shared activities or a walk around the neighbourhood.',
        1500,
        1
    );

INSERT INTO
    skills
VALUES
    (3, 1),
    (3, 2),
    (4, 1),
    (4, 3),
    (5, 2),
    (5, 4);

INSERT INTO
    slots (caregiver, starts)
SELECT
    id,
    CURDATE() + INTERVAL d DAY + INTERVAL h HOUR
FROM
    users
    CROSS JOIN (
        SELECT
            1 d
        UNION
        SELECT
            2
        UNION
        SELECT
            3
        UNION
        SELECT
            4
        UNION
        SELECT
            5
        UNION
        SELECT
            6
        UNION
        SELECT
            7
    ) days_list
    CROSS JOIN (
        SELECT
            9 h
        UNION
        SELECT
            13
        UNION
        SELECT
            16
    ) hours_list
WHERE
    role = 'caregiver';

INSERT INTO
    bookings (family, slot, service, patient, phone, address, notes, price)
SELECT
    1,
    MIN(id),
    1,
    'Nila Silva',
    '0000000000',
    '12 Sample Lane, Colombo',
    'Ring the bell.',
    2500
FROM
    slots
WHERE
    caregiver = 3;

USE suwasewana;

ALTER TABLE services
ADD photo VARCHAR(120) NULL;

ALTER TABLE bookings
ADD photo VARCHAR(120) NULL;

CREATE TABLE images (
    filename VARCHAR(120) PRIMARY KEY,
    mime VARCHAR(30) NOT NULL,
    content MEDIUMBLOB NOT NULL,
    is_public BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE = InnoDB;

USE suwasewana;

ALTER TABLE slots
ADD published BOOLEAN NOT NULL DEFAULT TRUE;

ALTER TABLE users
ADD phone VARCHAR(24) NULL,
ADD address VARCHAR(255) NULL;

-- Apply once to an existing Suwasewana database. The full installer includes this migration.
CREATE TABLE site_pages (
    slug VARCHAR(30) PRIMARY KEY,
    heading VARCHAR(90) NOT NULL,
    intro VARCHAR(500) NOT NULL
) ENGINE=InnoDB;

INSERT INTO site_pages (slug, heading, intro) VALUES
('about', 'Care on familiar ground.', 'Suwasewana connects families in Colombo with nurses and caregivers for one-hour home visits. We help you plan support around the routines that make home feel like home.'),
('services', 'Find the right care.', 'Compare hourly rates and see who can visit. Choose a service to pick a time that fits your day.'),
('caregivers', 'Meet your care team.', 'Explore each caregiver’s specialties and next available hour. All times are shown in Colombo time.'),
('contact', 'Let’s talk.', 'Have a question about a service, a visit or your account? Leave a message for the Suwasewana team.'),
('faq', 'How can we help?', 'Find answers about choosing care, booking a visit and managing your account.');

CREATE TABLE faqs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(48) NOT NULL,
    question VARCHAR(180) NOT NULL,
    answer TEXT NOT NULL,
    published BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

INSERT INTO faqs (category, question, answer) VALUES
('Getting started', 'Can I arrange care for someone else?', 'Yes. Sign in with your family account and enter the name of the person receiving care, a contact number and the visit address.'),
('Getting started', 'Where are visits available?', 'Suwasewana offers scheduled visits in Colombo. If you are unsure whether we cover your neighbourhood, ask us through Contact Us before booking.'),
('Visits', 'Can I choose my caregiver?', 'Yes. Choose a service on the Caregivers page to see the next available visit with that person. You can also compare all available hours on the booking form.'),
('Visits', 'When is my booking confirmed?', 'A new request appears under My visits. It becomes a scheduled visit when an administrator approves it and the status reads Confirmed.'),
('Visits', 'How do I reschedule or cancel?', 'Before the start time, open My visits and select Visit details to request another hour. Your original hour is released and the new time needs approval. You can also choose Cancel visit.'),
('Visits', 'What if there are no available hours?', 'Try another caregiver or check back when the team publishes more hours. You can also ask about availability through Contact Us.'),
('Rates', 'How much does a visit cost?', 'Every visit lasts one hour. Services lists current rates in Sri Lankan rupees. Your booking keeps the rate recorded when you requested that service.'),
('Rates', 'Do I pay online?', 'No payment details are collected on this website. Ask the team about payment arrangements before your visit.'),
('Account', 'How do I change my contact details?', 'Open My profile from your dashboard. You can update your phone number, address, email and profile photo. Changing your email or password requires your current password.');

CREATE TABLE enquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(90) NOT NULL,
    email VARCHAR(180) NOT NULL,
    topic VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed BOOLEAN NOT NULL DEFAULT FALSE,
    INDEX inbox_order (reviewed, created_at)
) ENGINE=InnoDB;


-- Run once after public.sql. Existing page URLs and FAQ IDs remain valid.
CREATE TABLE cms_media (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(120) NOT NULL,
    alt_text VARCHAR(255) NOT NULL,
    filename VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

INSERT INTO cms_media (title, alt_text, filename) VALUES
('Home visit', 'A nurse sharing a laugh with an older woman at home', 'home.png'),
('Family album', 'A caregiver looking through a photo album with an older man', 'about.png');

ALTER TABLE site_pages
    ADD id INT NOT NULL AUTO_INCREMENT UNIQUE FIRST,
    ADD label VARCHAR(70) NOT NULL DEFAULT '',
    ADD highlight VARCHAR(90) NOT NULL DEFAULT '',
    ADD body TEXT NULL,
    ADD position INT NOT NULL DEFAULT 100,
    ADD published BOOLEAN NOT NULL DEFAULT TRUE,
    ADD listed BOOLEAN NOT NULL DEFAULT TRUE,
    ADD media_id INT NULL,
    ADD copy_fields TEXT NULL,
    ADD FOREIGN KEY (media_id) REFERENCES cms_media(id);

UPDATE site_pages SET
    label = CASE slug WHEN 'about' THEN 'About Us' WHEN 'services' THEN 'Services'
        WHEN 'caregivers' THEN 'Caregivers' WHEN 'contact' THEN 'Contact Us' WHEN 'faq' THEN 'FAQ' ELSE slug END,
    position = FIELD(slug,'home','about','services','caregivers','faq','contact') * 10,
    media_id = IF(slug IN ('about','contact','faq'),2,1);

INSERT INTO site_pages (slug,label,heading,highlight,intro,position,media_id) VALUES
('home','Home','Care that feels','like home.','Find a nurse or a helping hand for someone you love, right where they feel most comfortable.',10,1);

ALTER TABLE faqs ADD position INT NOT NULL DEFAULT 100;
CREATE TABLE cms_blocks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_id INT NOT NULL,
    heading VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    media_id INT NULL,
    link_label VARCHAR(80) NOT NULL DEFAULT '',
    destination VARCHAR(180) NOT NULL DEFAULT '',
    position INT NOT NULL DEFAULT 100,
    published BOOLEAN NOT NULL DEFAULT TRUE,
    FOREIGN KEY (page_id) REFERENCES site_pages(id) ON DELETE CASCADE,
    FOREIGN KEY (media_id) REFERENCES cms_media(id)
) ENGINE=InnoDB;

CREATE TABLE contact_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(70) NOT NULL,
    kind ENUM('Text','Email','Phone','Website') NOT NULL,
    detail VARCHAR(255) NOT NULL,
    position INT NOT NULL DEFAULT 100,
    published BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

INSERT INTO contact_details (label,kind,detail) VALUES
('Service area','Text','Colombo · Scheduled visits only');

