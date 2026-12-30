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
