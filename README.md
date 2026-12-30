# Suwasewana Home Care

Local prototype for scheduled one-hour home visits. The demo assumes Colombo time and Sri Lankan rupees. No payment gateway or payment collection.

## Run with MAMP

1. Enable PHP 8.1+ with PDO MySQL and start Apache and MySQL 8. Use a fresh database environment. Import [database/suwasewana.sql](database/suwasewana.sql) once via phpMyAdmin. It creates suwasewana, tables and seven days of future availability. Use the caregiver dashboard to publish more hours.
2. [Database.php](app/Core/Database.php) reads DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASS from the PHP process environment. Local defaults are 127.0.0.1, 8889, suwasewana, root and root. Match your MAMP settings. For deployment use a dedicated database account and remove development defaults.
3. Open [Suwasewana](http://localhost:8888/suwasewana/public/) with your Apache port. Prefer setting the virtual host document root to suwasewana/public. For a development server from the suwasewana directory run `php -S 127.0.0.1:8080 -t public` and open [the local site](http://127.0.0.1:8080/).

## Users and requirements

All demo passwords are `12345678`. Use fictional data only.

| User | Demo email | Capabilities |
| --- | --- | --- |
| Guest | None | Browse services, hourly rates, staff and booking steps. Register a family account or sign in. |
| Family or self-booking adult | family@suwasewana.test | Choose service, caregiver and available hour. Enter recipient, phone, address and optional directions. Track own visits and cancel future requests or confirmations. |
| Caregiver | anika@suwasewana.test, dev@suwasewana.test, sara@suwasewana.test | Publish future hours, view open hours and assigned confirmed visits, mark visits complete after the start time. |
| Administrator | admin@suwasewana.test | Review all requests, confirm or decline, cancel confirmed visits, change rates and hide or restore services. |

## Design and booking rules

- users holds account hashes and optional caregiver profiles. skills links caregivers to qualified services. slots belongs to a caregiver and enforces unique start times. The portal publishes whole hours only.
- bookings references a family, a slot and a service. It snapshots the quoted price and recipient details. The unique generated reserved column prevents duplicate reservations even for concurrent requests. A cancellation or decline releases the hour. To reschedule, open Visit details and select another available hour. The original hour is released and the new request needs approval.
- Requests require administrator confirmation. Dashboard status is the notification channel. Administrators manage family and staff accounts, qualifications, availability, services and visits in the dashboard.
- public/index.php starts the session and dispatches requests. app/Services/Portal.php handles authentication and booking rules. views contains PHP templates. public/assets contains CSS, local jQuery 3.7.1, transitions and photos. The hero is AI generated. Staff portraits are illustrative Unsplash images identified by photo ID in the filenames.
- Run `php tests/workflow.php` with SUWASEWANA_TEST=1 and DB variables pointing at a disposable seeded database. This test writes and deletes sample visits.

## Before a real launch

Remove demo accounts and records, verify staff qualifications and photo permissions, confirm rates and service coverage, and protect all non-public files. Configure HTTPS, secure cookies, login throttling, account recovery, audit logging, backups, privacy controls and data retention. Review local care and privacy obligations before collecting personal information. This prototype does not provide emergency dispatch.



## Administration

Sign in at http://localhost:8888/suwasewana/public/?page=login with the administrator account. The overview shows separate counts for caregivers and other users, active services and all bookings. Select a status to open a filtered list.

- Users manages family and administrator logins. An administrator cannot delete or demote their current account. Leave the password blank on edit to preserve it.
- Caregivers manages staff logins, public profiles, qualified services and additional one-hour availability. Publish an hour on the hour in Colombo time.
- Services controls public listings and rates. Existing bookings retain the saved price unless the service changes.
- Bookings links a family account to a qualified caregiver and time. Cancellation releases the hour. Permanent deletion removes the booking and its image. Linked accounts, services and caregivers are protected against deletion.
- Images are stored in MySQL. Only service and caregiver photos are public. Use demo images with no identifying metadata. Upload JPEG, PNG or WebP up to 2 MB and 16 megapixels.

Fresh installations use database/suwasewana.sql only. Existing installations from before the admin dashboard need database/admin.sql once. For installations with the admin update, apply database/members.sql once. Both updates are already applied on this MAMP instance.

Run node tests/admin.cjs with playwright-core installed and Chrome available against a local demo installation. It creates fictional records, checks image handling and permissions, and deletes the records on success. tests/browser.cjs exercises booking workflows and leaves test visits, so use a disposable setup.



## Suwasewana member dashboards

Family members can manage bookings, review history, and save a default contact number and address. Caregivers can publish and withdraw future hours, see reserved hours and mark started visits complete. Withdrawing a free hour preserves earlier booking records. Publish it again to reopen it.

My profile supports photos, contact details and password changes. Email and password changes require the current password. Family photos are accessible to the owner and administrators. Caregiver photos are public. Staff qualifications remain administrator-managed.


## Browser verification

Run tests only against a disposable installation seeded from database/suwasewana.sql. Use Chrome and Node.js with playwright-core available. The browser suites target http://localhost:8888/suwasewana/public/ and create demo data.

1. Run node tests/admin.cjs for administrator CRUD and image permissions.
2. Run node tests/browser.cjs for registration, approval, cancellation and mobile layouts.
3. Import tests/members.sql into the test database once, then run node tests/members.cjs for profiles, passwords, uploads, rescheduling and history. This suite changes the two fixture passwords.

The PHP workflow test can target a separate schema using DB_NAME. Browser tests use the database configured for Apache.


## MVC architecture

The Apache document root for a standalone installation is public/. On MAMP the existing /suwasewana/ redirect and query-string links continue to work. No schema migration is needed for this refactor.

| Location | Responsibility |
| --- | --- |
| public/index.php and app/bootstrap.php | Session, security headers, error handling and class loading |
| app/Controllers/SiteController.php | Public pages, authentication, member actions and image responses |
| app/Controllers/MemberController.php | Family and caregiver dashboard data, schedule and history |
| app/Controllers/AdminController.php | Admin routing, form options and status messages |
| app/Services | Validation, account changes, upload checks and booking workflows |
| app/Models | SQL for users, service listings, slots, visits, images and admin records |
| app/Core/Database.php | PDO connection, prepared statements and transaction boundaries |
| app/Core/View.php and views/ | Render the controller's selected data and escape user content |
| public/assets | Shared palette, locally hosted Manrope and Fraunces with licenses, illustrations and jQuery interactions |

For example, a family booking reaches SiteController, which verifies the form token. Portal validates the request and calls PortalModel to reserve the hour. The database enforces one active reservation per slot. Successful writes redirect to a fresh GET so refreshing the browser does not submit the same booking twice.

Keep application SQL in the models, apart from connection setup in Database. Do not fetch records inside templates. Add new business rules to the services and send only the values needed by each view through View::render.

## Public website

The public navigation uses ?page=about, ?page=services, ?page=caregivers, ?page=contact and ?page=faq. PublicController selects the template data. PublicModel reads page introductions, published questions and caregiver availability. The directory only shows staff qualified for at least one active service. A preferred caregiver is carried through family sign-in and the booking page checks available hours again.

The complete database/suwasewana.sql installer includes all public tables. For an existing installation without site_pages, faqs and enquiries, import database/public.sql into the selected suwasewana database once using UTF-8. The current MAMP installation already has these tables. Edit site_pages for introductory text and faqs for the question list. Services, qualifications and portraits come from the dashboard records.

The contact form saves non-urgent messages to the administrator Inbox. No automatic email is sent. Reply by email opens the administrator’s local mail client. The extra photo in public/assets/about.png is AI generated. Replace illustrative photos and review contact privacy, retention and spam controls before a public deployment.

Run node tests/public.cjs with Chrome and playwright-core on a seeded demo installation. It verifies five screen widths, menu navigation, search, FAQ keyboard activation, caregiver filtering, sign-in, enquiry validation and inbox review. It inserts a test enquiry named PublicQA followed by a timestamp.

## Website studio

Open the Website studio tab in the admin dashboard. Existing installations with the public tables need database/cms.sql once. This MAMP installation already has it. New local installs use database/suwasewana.sql.

- Pages controls publication, menu visibility, order, hero text and image. The six built-in slugs map to fixed layouts. Other addresses use the custom page layout. Expand Page sections and button text on a built-in page to edit its template copy. The home page also controls footer text.
- Content blocks add ordered text, images and optional links to a page. Removing a page also removes its blocks. A draft returns HTTP 404. Hiding a published menu link keeps the URL available.
- Media accepts JPEG, PNG and WebP uploads. Replacing an image changes all references. Referenced images cannot be deleted. Staff and service photos stay under their existing management screens.
- FAQs and Contact details support display order, drafts and publishing. Enquiries remain in Inbox. The studio treats content as plain text.
- Run node tests/cms.cjs on a seeded local test installation with playwright-core and Chrome. The test removes its temporary content on success.

## InfinityFree build

Run php tests/build-hosting.php with a fresh absolute output directory outside the web root. The builder writes a separate first-login file that must remain private and a Suwasewana-InfinityFree directory. Only the contents of its htdocs directory belong on the web server. The SQL is for a new empty database and contains fresh defaults rather than a live database export. Never import local demo credentials into production.
