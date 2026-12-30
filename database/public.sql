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
