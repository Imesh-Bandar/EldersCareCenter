-- Run once on a disposable demo database before members.cjs.
-- Both accounts inherit the demo password. The browser test changes it.
START TRANSACTION;

INSERT INTO users (name, email, password_hash, role)
SELECT 'Suwasewana Test', 'member729@suwasewana.test', password_hash, 'family'
FROM users WHERE email = 'family@suwasewana.test';

SET @family = LAST_INSERT_ID();

INSERT INTO users (name, email, password_hash, role, specialty)
SELECT 'Care Test', 'staff729@suwasewana.test', password_hash, 'caregiver', 'Home visits'
FROM users WHERE email = 'anika@suwasewana.test';

SET @staff = LAST_INSERT_ID();
INSERT INTO skills (caregiver, service) VALUES (@staff, 1);
INSERT INTO slots (caregiver, starts) VALUES (@staff, NOW() - INTERVAL 2 DAY);

INSERT INTO bookings (family, slot, service, patient, phone, address, notes, price, status)
VALUES (@family, LAST_INSERT_ID(), 1, 'Past Test', '0000000000', 'Test St', '', 2500, 'Confirmed');

COMMIT;
