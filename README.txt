RELIEFPLUS - Disaster Relief Management System
================================================

TECHNOLOGY
- PHP with MySQLi; MySQL/MariaDB
- HTML, CSS, JavaScript, responsive interface (existing theme retained)
- Laragon or XAMPP on Windows

INSTALL IN LARAGON / XAMPP
1. Copy the project folder into Laragon's www directory or XAMPP's htdocs.
   Example: C:\laragon\www\ReliefPlus
2. Start Apache and MySQL/MariaDB from the local server control panel.
3. Choose one database setup path:
   - Fresh database: import database.sql. It creates the complete schema; do
     not run either migration file.
   - Existing legacy database with relief_requests.person_name/items_needed:
     BACK IT UP first, then import database_migration.sql once, followed by
     database_advanced_features_migration.sql and
     database_location_detection_migration.sql once each. These additive migrations
     preserve existing rows and legacy columns. They copy old requester/item
     values into requester_name/relief_type; legacy requests remain unassigned
     because their user owner cannot be inferred. Extra admin roles are
     demoted, retaining the earliest admin user ID.
4. Check db.php for local connection details. Defaults are 127.0.0.1, port
   3306, database reliefplus, username root, blank password.
5. Create the first administrator from a Laragon/XAMPP terminal in the project
   directory with: php create_admin.php
   Enter a name, email, and password of at least 12 characters. This script
   only runs in the command line and refuses to create another admin. Do not
   open it through a browser. There is no public admin registration.
6. Open http://localhost/ReliefPlus/ when the project folder is
   C:\laragon\www\ReliefPlus. Otherwise use the folder name under Laragon's www.
   Admins sign in at admin_login.php; users sign in at login.php.
   For a database already migrated with the stock/report/map features, import
   database_location_detection_migration.sql exactly once if its request table
   does not yet have beneficiary_phone, city, district, state, and pin_code.

FEATURES / TESTING
- Create a user account, log in, and submit a relief request. Confirm the
  request appears on that user's dashboard and in the admin dashboard.
- Visit Profile from the navigation. Update name, email, phone and address;
  upload a JPEG, PNG or WebP up to 3 MB; verify the profile photo and details.
  Change the password with the current password and confirm the new password
  can log in.
- Log out and verify a user session cannot open admin.php, resources.php, or
  distribution.php. An admin uses the separate admin_login.php route.
- In the admin page, verify counts, inspect requester details, and change a
  request to Pending, Approved, In Progress, Rejected, or Completed.
- Add inventory items in Food, Clothes, Drinking Water or Other. Edit
  quantities, minimum alert quantities, units and locations. Check available,
  low-stock and out-of-stock colors on the dashboard.
- Approve a request and distribute an item. Verify the quantity is deducted
  and the history contains beneficiary details, request, item, quantity, date,
  location, remarks and administrator. Try a quantity greater than stock and
  verify no stock is deducted. The request tracking stage changes when approved,
  prepared, and distributed.
- Open Reports to test date/search filters, charts, daily summaries and browser
  Print / Save as PDF. Open the map, enter valid latitude/longitude on a request
  from Admin, and verify its marker and popup. Open Admin activity to verify
  logins, stock edits, request changes, distributions and profile changes.
- Log in as a normal user and open Request Relief. Allow browser location
  permission and review the detected address and map point. Edit the address
  to verify manual correction, then submit and verify the contact/address and
  optional coordinates are stored and displayed on the admin map. Deny
  permission or use a browser/device without location support and confirm the
  request can still be submitted with a manually entered address.
- Add an item with quantity 5 and minimum quantity 5 and verify it is Low Stock;
  set its quantity to 0 and verify it is Out of Stock; set quantity above the
  minimum and verify it is Available.
- Create volunteer registrations and confirm they appear on the admin page.

DATABASE DESIGN NOTES
- users.user_id, relief_requests.request_id, volunteers.volunteer_id,
  resources.resource_id and distributions.distribution_id are primary keys.
- relief_requests.user_id references users.user_id. distributions references
  the beneficiary request, inventory resource and administering user.
- A generated unique admin_slot column allows at most one users row with
  role='admin'. Normal registration always assigns role='user'.
- User profile information extends the existing users row (one-to-one); no
  separate duplicate profile table is required.
- 1NF: columns store individual values; each distribution is one item/quantity
  event. 2NF: non-key attributes belong to their full table key. 3NF:
  requester, inventory and administrator details are stored in their owner
  tables and linked by foreign keys rather than copied into each distribution.
  Distributions store only relationship keys, quantity and time.
- See ERD.mmd for the ER diagram. Open it in a Mermaid-compatible Markdown
  viewer to render the entity relationships.

SECURITY
- Passwords use password_hash/password_verify. SQL uses prepared statements.
- POST forms use CSRF tokens; admin endpoints verify the current account role
  in the database. Session cookies are HttpOnly and SameSite=Lax.
- Profile images are MIME-checked, limited to 3 MB and stored under a
  directory that denies PHP execution in Apache.
- Request coordinates are optional, validated server-side and saved only when
  supplied by a valid browser location result; no default/fake coordinates are
  written. When the beneficiary opts in, reverse geocoding uses the free
  OpenStreetMap Nominatim endpoint once per location-detection action, not for
  autocomplete or repeated map movement. The response map and coordinate API
  require the administrator session.
- This project is intended for local coursework demonstration. Use HTTPS,
  secret/configuration management, backups, and a production security review
  before any public deployment.
