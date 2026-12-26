# Campus Eats Web

## Table of Contents

1. [Project Description](#project-description)
2. [Project Features](#project-features)
3. [Technology Stack](#technology-stack)
4. [System Requirements](#system-requirements)
5. [Software and Tools to Install](#software-and-tools-to-install)
6. [Installation Guide](#installation-guide)
7. [Configuration](#configuration)
8. [How to Run the Project](#how-to-run-the-project)
9. [How to Use the Project](#how-to-use-the-project)
10. [Project Structure](#project-structure)
11. [Testing](#testing)
12. [Troubleshooting](#troubleshooting)
13. [Contributing](#contributing)
14. [Credits and Acknowledgements](#credits-and-acknowledgements)
15. [Use of Artificial Intelligence](#use-of-artificial-intelligence)
16. [License](#license)
17. [Disclaimer](#disclaimer)
18. [Notice](#notice)

## Project Description

Campus Eats Web is a web application for ordering
food ahead and picking it up on a campus. It lets a
student or standard user browse campus vendors,
place an order, and track the order status until it
is ready for pickup. It also gives vendors a way to
see incoming orders and change their status, and
gives administrators a dashboard.

The project solves the problem of waiting in line at
campus food stalls. Instead of queueing, a user
places an order from a phone or computer and walks
to the stall when the order is ready.

The application was built as a student project. It
uses PHP for the server, MySQL or MariaDB for the
database, and plain JavaScript and CSS for the
browser. No framework is used on either side. The
code is small and direct, which makes it suitable for
study and for small campus deployments.

Intended users:

- Students and standard users who order food.
- Vendors who prepare and hand over orders.
- Administrators who manage the system.

## Project Features

The following features are present in the supplied
source files.

- User registration. A new user can create an
  account with a name, username, email, and password.
  The account type can be student, standard, or
  vendor. The first account created could previously
  choose the admin role. That path is removed in the
  current `logic.php`.
- Login by email, username, or User ID. A failed
  login is counted. After five failures within
  fifteen minutes for the same IP address and the
  same identifier, further attempts are refused.
- Session management. A secure PHP session is
  started, a CSRF token is generated, and a user who
  is already logged in is redirected to the correct
  dashboard.
- Vendor listing on the public page. The landing
  page shows approved and active vendors.
- Menu browsing. A user can open a vendor menu and
  see available items with price and stock.
- Cart in the browser. The cart is stored in the
  browser `localStorage` under the key
  `campus_eats_cart`. It is not stored on the server
  until checkout.
- Order placement. The server loads prices, vendor,
  availability, and stock from the database, checks
  the vendor is approved and open, and runs the order
  in one transaction.
- Order tracking. A user can open an order and see
  its status. The tracking page reloads every thirty
  seconds while the order is still active.
- Vendor order status updates. A vendor can move an
  order along the allowed states: pending, accepted,
  preparing, ready, completed, cancelled. Completed
  and cancelled are final.
- Administrator dashboard and an all-orders list.
- Feedback submission. A logged-in user can send a
  complaint or a compliment.
- Toast notifications. The browser shows success,
  error, warning, and info messages.

Planned or not implemented, based on the audit
report and the supplied files:

- Password reset. The `password_reset_attempts` table
  exists, but no code uses it.
- Firebase sync. The `firebase_sync_state` table
  exists, but no code uses it. There is no Firebase
  code in this project.
- Offline mode.
- Notifications outside the browser toast.
- Language selection.
- Vendor menu management pages.
- Administrator pages for approving vendors or
  verifying users.

I CANNOT CONFIRM whether any of the not-implemented
items above is intended for this project.

## Technology Stack

The following technologies are present in the
supplied files.

- PHP. The server language. Used in `index.php`,
  `main.php`, and `logic.php`.
- PHP Data Objects (PDO). The database access
  layer in `logic.php`. PDO is a PHP extension that
  lets the code talk to a database safely using
  prepared statements.
- MySQL or MariaDB. The database. The schema is in
  `db_main.sql`. The audit report states that tests
  were run on MariaDB 10.11.14 and that some schema
  syntax in the original file was MariaDB-specific.
  I CANNOT CONFIRM which engine is the official
  target.
- HTML and CSS. The pages and the stylesheet in
  `main.css`.
- JavaScript. `main.js` for cart and page behavior,
  and `error.js` for toast notifications.
- Font Awesome 6.4.0. Loaded from cdnjs for icons.
  This is the only external resource the pages load.
- NetBeans project files. The `nbproject` folder
  contains `project.properties` and `project.xml`.
  The audit report states the project targets
  PHP 8.5. I CANNOT CONFIRM that target.

There is no `composer.json`, no `package.json`, no
build tool, and no CSS preprocessor in the supplied
files.

## System Requirements

The following are recommendations based on the
supplied files and the audit report. The project
does not ship a requirements document, so these are
not authoritative.

- Operating system. Any operating system that runs
  PHP and MySQL or MariaDB. The audit report ran
  tests on Linux. I CANNOT CONFIRM a supported
  operating system list.
- Processor. No specific processor is required by
  the code. I CANNOT CONFIRM a recommended
  processor.
- Memory. No specific memory is required by the
  code. I CANNOT CONFIRM a recommended amount of
  RAM.
- Storage. Enough space for PHP, the database
  server, and the project files. I CANNOT CONFIRM a
  recommended amount.
- Runtime. PHP 8.3 was used in the audit report.
  The NetBeans project targets PHP 8.5. I CANNOT
  CONFIRM the supported PHP versions. The audit
  report notes that one PDO option used in the
  original code is deprecated in PHP 8.5.
- Database. MySQL 8.0 or MariaDB 10.11. See the
  Technology Stack section for the engine
  uncertainty.
- Web server. Apache or Nginx, or the PHP built-in
  server for local development.
- Browser. A modern browser with JavaScript
  enabled. The application uses `localStorage` and
  `backdrop-filter`, so an older browser may not
  render or behave correctly.

## Software and Tools to Install

You need the following before you can run the
project.

1. PHP

   - What it is. The server language that runs the
     PHP files.
   - Why it is needed. Every `.php` file in the
     project is executed by PHP.
   - Recommended version. PHP 8.3 or later. I
     CANNOT CONFIRM the officially supported range.
   - Where to get it.
     https://www.php.net/downloads
   - Required extensions. `pdo_mysql`, `mbstring`,
     and `session`. These are usually included with
     PHP builds. I CANNOT CONFIRM the exact list.

2. MySQL or MariaDB

   - What it is. The database server that stores
     users, vendors, menus, orders, and payments.
   - Why it is needed. The schema in `db_main.sql`
     must be loaded into it.
   - Recommended version. MariaDB 10.11 or
     MySQL 8.0.
   - Where to get it.
     https://mariadb.org/download/
     https://dev.mysql.com/downloads/

3. A web server

   - What it is. A program that serves the PHP pages
     to a browser.
   - Why it is needed. The browser requests pages
     from it.
   - Options. Apache, Nginx, or the PHP built-in
     server for local use. The built-in server is
     the simplest for local testing.
   - Where to get it. The PHP download above
     includes the built-in server. Apache is at
     https://httpd.apache.org/download.cgi
     Nginx is at https://nginx.org/en/download.html

4. A code editor or IDE (optional)

   - What it is. A program for viewing and editing
     the source files.
   - Why it is needed. Only for reading or changing
     the code.
   - The project has NetBeans project files. NetBeans
     is at https://netbeans.apache.org/

5. A web browser

   - What it is. The program that displays the
     application.
   - Recommended. A current version of Chrome,
     Firefox, Safari, or Edge.

## Installation Guide

The project has no dependency manager. There is no
`composer install` step and no `npm install` step.
The steps below are therefore short.

1. Obtain the project source code.

   If you have the project as an archive, extract it.
   If it is a Git repository, clone it. Example:

   ```bash
   git clone <repository-url> campus-eats-web
   cd campus-eats-web
   ```

   Replace `<repository-url>` with the address of the
   repository. I CANNOT CONFIRM a repository address
   because one was not supplied.

2. Open the project directory.

   ```bash
   cd campus-eats-web
   ```

3. Install PHP and a database server as described in
   the Software and Tools to Install section.

4. Create the database.

   Connect to your database server as an
   administrator and create a database named
   `campus_eats`. For example, in the MySQL or
   MariaDB client:

   ```sql
   CREATE DATABASE campus_eats
     CHARACTER SET utf8mb4
     COLLATE utf8mb4_unicode_ci;
   ```

   The supplied `db_main.sql` begins with a
   commented-out `CREATE DATABASE` line. The audit
   report notes that the script does not create the
   database itself. You must create it first.

5. Load the schema.

   From the project directory:

   ```bash
   mysql -u root -p campus_eats < db_main.sql
   ```

   This reads the schema file and creates the
   tables. The audit report notes that the original
   schema used MariaDB-only syntax for some
   `ALTER TABLE` statements. If you use Oracle
   MySQL and the load fails on those statements,
   this is the cause.

6. Set the database connection values in
   `logic.php`. See the Configuration section.

7. Point your web server at the project directory.
   For local testing, the PHP built-in server is the
   simplest option. See How to Run the Project.

## Configuration

Configuration is done by editing constants at the
top of `logic.php`. There is no `.env` file and no
separate configuration file in the supplied
structure.

Open `logic.php` and look for this block:

```php
if (!defined("DB_HOST"))
{
    define("DB_HOST", "localhost");
    define("DB_NAME", "campus_eats");
    define("DB_USER", "root");
    define("DB_PASS", "");
    define("ROOT_URL", "/campus-eats-refactored");
}
```

Change the values to match your environment.

- `DB_HOST`. The database server address. Use
  `localhost` if the database is on the same
  machine.
- `DB_NAME`. The database name. The schema uses
  `campus_eats`.
- `DB_USER`. The database user name. The default
  `root` with an empty password is not safe for
  anything except a local test machine. Use a
  dedicated database user.
- `DB_PASS`. The database password. Never commit a
  real password to a repository.
- `ROOT_URL`. The URL path the application is served
  from. If you serve the project from
  `http://localhost:8000/`, set `ROOT_URL` to `""`.
  If you serve it from a subfolder, set it to that
  subfolder, for example `"/campus-eats-web"`.
  The supplied value `"/campus-eats-refactored"` is
  the path the original author used.

Other constants in the same block control the
business rules: `TAX_RATE`, `STUDENT_DISCOUNT_RATE`,
`SERVICE_FEE_RATE_HIGH`, `SERVICE_FEE_RATE_LOW`,
`SERVICE_FEE_THRESHOLD`, `LOGIN_MAX_ATTEMPTS`, and
`LOGIN_LOCKOUT_MINUTES`. The audit report labels the
tax rate and the discount rules as needing
confirmation against a process document that was
not supplied. I CANNOT CONFIRM the correct values.
Do not change these unless you have the confirmed
business rules.

Security notes:

- The audit report recommends a least-privilege
  database user instead of `root`, and recommends
  reading secrets from the environment.
- The audit report recommends denying web access to
  `.sql` files and the `nbproject` folder. If your
  web server serves the project root, add rules to
  block those paths.

## How to Run the Project

The project needs a web server that can run PHP.
The simplest local option is the PHP built-in
server.

1. Open a terminal.

2. Change to the project directory.

   ```bash
   cd campus-eats-web
   ```

3. Start the built-in server.

   ```bash
   php -S localhost:8000
   ```

   This starts a small web server on port 8000 that
   serves the current directory.

4. Open a browser and go to:

   ```
   http://localhost:8000/index.php
   ```

   The public landing page should appear.

5. If you use a different URL path, update
   `ROOT_URL` in `logic.php` to match. See the
   Configuration section.

6. To stop the server, press `Ctrl+C` in the
   terminal where it is running.

Expected results:

- The landing page shows the header, hero, how it
  works, features, and the vendor list.
- If the database is empty, the vendor list shows
  the empty state message.
- The Sign In and Order now links go to
  `main.php?page=login` and
  `main.php?page=register`.

Known issues recorded in the audit report, which
affect whether the full workflow works:

- The audit report states that the login query in
  the original `logic.php` failed for every user.
  The current `logic.php` uses distinct named
  placeholders, which addresses the cause. I have
  not executed a login to confirm the fix.
- The audit report states that the checkout page's
  inline script was blocked by the
  Content-Security-Policy. The current `main.js`
  moves that listener into the external file, but
  the checkout markup is in the truncated portion of
  `main.php` and could not be verified.
- The audit report states that the server trusted
  prices sent by the browser. The current
  `logic.php` loads prices, vendor, availability,
  and stock from the database.

I CANNOT CONFIRM that these fixes make the full
workflow work end to end until they are tested.

## How to Use the Project

The following steps describe the intended use.

1. Open the landing page.

   Go to `http://localhost:8000/index.php`. The page
   shows what the application does and lists
   approved vendors.

2. Create an account.

   Click Order now or Sign In, then follow the
   Create Account link. Enter a full name, username,
   email, password, and account type. The account
   type can be student, standard, or vendor.

   - Student accounts are marked verified on
     registration.
   - Standard and vendor accounts are created
     unverified. The audit report notes that no page
     exists in the supplied files to verify them, so
     a standard or vendor account cannot log in
     through normal use. I CANNOT CONFIRM whether a
     verification page exists in the truncated
     portion of `main.php`.
   - The first account can no longer choose the
     admin role. The audit report recommended
     removing that path, and the current `logic.php`
     does not include it.

3. Log in.

   Go to `http://localhost:8000/main.php?page=login`.
   Enter your email, username, or User ID, and your
   password. After a successful login you are sent
   to the dashboard for your role.

4. Browse a vendor menu.

   From the student dashboard, open a vendor. The
   menu shows available items, their price, and
   their remaining stock.

5. Add items to the cart.

   Click Add to cart on a menu item. The cart is
   stored in the browser. The badge in the sidebar
   shows the number of items.

   The cart accepts items from one vendor at a
   time. If you add an item from a different vendor,
   you are asked to clear the cart first.

6. Open the cart.

   Go to `main.php?page=cart`. The cart page lists
   the items, lets you change quantities, remove an
   item, and clear the cart. The subtotal is shown.

7. Check out.

   Go to `main.php?page=checkout`. Enter a pickup
   time, any special requests, and a payment
   method. The payment method can be `cash` or
   `card`. The server calculates the total.

8. Track the order.

   After the order is placed, you are sent to the
   tracking page. The page shows the current status
   and reloads every thirty seconds while the order
   is still active. Completed and cancelled orders
   do not reload.

9. Vendor: update an order.

   A vendor opens `main.php?page=vendor_orders`.
   Each order shows a status control. The vendor can
   move an order along the allowed states: pending
   to accepted or cancelled, accepted to preparing
   or cancelled, preparing to ready or cancelled, and
   ready to completed. Completed and cancelled are
   final. A vendor can only update their own orders.

10. Administrator: view the dashboard and orders.

    An administrator opens `main.php?page=admin_dash`
    for counts of users, orders, and approved
    vendors, and `main.php?page=admin_orders` for the
    full order list.

11. Send feedback.

    A logged-in user opens `main.php?page=feedback`
    and submits a complaint or a compliment.

Authentication notes:

- Sessions are native PHP sessions. The session name
  is `CAMPUS_EATS_SESS`.
- A CSRF token is generated per session and checked
  on every form submission. If the check fails, the
  request is rejected with an error message.
- Passwords are hashed with bcrypt at cost 12.
- A failed login is counted. After five failures
  within fifteen minutes for the same IP address and
  identifier, further attempts are refused.

## Project Structure

The project root contains the following files and
folders.

```text
campus-eats-web/
├── db_main.sql
├── error.js
├── index.php
├── logic.php
├── main.css
├── main.js
├── main.php
└── nbproject/
    ├── project.properties
    └── project.xml
```

File and folder purposes:

- `index.php`. The public landing page. It redirects
  logged-in users to their dashboard and shows the
  landing content to everyone else.
- `main.php`. The router and the views for the
  authenticated pages. It handles the `page`
  parameter and the `action` parameter, checks the
  CSRF token on POST, calls `logic.php`, and renders
  the page.
- `logic.php`. The application logic. It contains
  the configuration constants, the PDO database
  layer, the session and CSRF helpers, the
  authentication functions, the order total
  calculation, the order placement, the data
  retrieval helpers, and the feedback functions.
- `main.js`. The browser behavior. It contains the
  cart model, the cart page rendering, the checkout
  submission, the add-to-cart buttons, the sidebar
  toggle, and the tracking refresh.
- `error.js`. The toast notification system. It
  shows success, error, warning, and info messages.
- `main.css`. The complete stylesheet.
- `db_main.sql`. The database schema. It defines
  the tables, indexes, constraints, and the
  supporting statements.
- `nbproject/project.properties` and
  `nbproject/project.xml`. NetBeans project files.
  They are not required to run the application
  outside NetBeans.

The `Issues` folder is referenced by `logic.php`
for logging. The code creates it at
`../Issues` relative to the project folder if it
does not exist. The folder is not part of the
supplied project tree. The audit report recommends
moving the log outside the web root.

## Testing

The supplied project contains no test files, no
test directory, no test runner, and no continuous
integration configuration. I CANNOT CONFIRM any
automated test command.

The audit report describes manual checks that were
performed during the review:

- The login query was executed against MariaDB
  10.11.14 and failed with the error
  `SQLSTATE[HY093]: Invalid parameter number`. The
  current `logic.php` uses distinct named
  placeholders, which addresses the cause.
- The lockout query was executed and worked.
- The order total formula was executed and showed
  floating point rounding errors on 33 of 200,000
  subtotals. The current `logic.php` uses integer
  cents, which addresses the cause.
- `trim()` was executed with an array argument and
  raised a `TypeError`. The current `logic.php`
  validates input types before use.

I have not executed these checks against the
current files. I am not claiming they pass.

Manual checks you can run after installation:

1. Open the landing page and confirm it loads.
2. Register a student account and log in.
3. Add a menu item to the cart, open the cart,
   change the quantity, and remove the item.
4. Place an order and confirm the tracking page
   shows the status.
5. Log in as a vendor and move the order through
   the allowed states.
6. Submit feedback and confirm the success message.

## Troubleshooting

The following problems are described in the audit
report or are visible in the supplied files.

Problem: The login form always says invalid
credentials.

- Possible cause. In an earlier version of
  `logic.php`, the login query used the same named
  parameter three times while emulated prepares were
  disabled. PDO rejects a repeated named marker.
- How to identify it. The audit report observed
  `SQLSTATE[HY093]: Invalid parameter number` when
  the query was executed.
- Recommended solution. The current `logic.php`
  uses `:email`, `:username`, and `:uid`, each bound
  to the identifier. If you still see this error,
  confirm that the file in use is the current
  version.

Problem: Checkout says "Cart is empty" even though
the cart has items.

- Possible cause. The checkout page's inline
  script was blocked by the
  Content-Security-Policy, so `cart_json` was sent
  as `[]`. The audit report describes this.
- How to identify it. Open the browser developer
  console and look for a Content-Security-Policy
  error on the checkout page.
- Recommended solution. The current `main.js`
  attaches the submit listener to
  `form[data-checkout-form]` and writes the cart
  into the hidden field before submitting. If you
  still see the problem, confirm that the checkout
  markup in `main.php` uses that attribute. The
  audit report states the markup was in a portion
  of `main.php` that was not supplied, so I CANNOT
  CONFIRM the attribute is present.

Problem: The cart table is cut off on a phone.

- Possible cause. The main content area used
  `overflow-x: hidden`, which hid the excess. The
  audit report measured a cart table wider than a
  320px viewport.
- How to identify it. Open the cart on a narrow
  screen and try to reach the Remove button.
- Recommended solution. The current `main.css`
  uses `overflow-x: auto` on `.main-content`, so
  the table can be scrolled.

Problem: The closed mobile menu receives keyboard
focus.

- Possible cause. The sidebar was moved off screen
  with `left` but was still visible to the
  keyboard. The audit report observed the first Tab
  press focusing an off-screen link.
- How to identify it. On a narrow screen with the
  menu closed, press Tab and watch where focus goes.
- Recommended solution. The current `main.css` sets
  `visibility: hidden` on `.sidebar` at 768px and
  below, and `visibility: visible` on
  `.sidebar.open`.

Problem: Focus disappears in high contrast mode.

- Possible cause. Rules that used `outline: none`
  relied on a box shadow, and high contrast mode
  forces box shadow to none.
- How to identify it. Enable high contrast mode in
  your operating system and move through the page
  with the Tab key.
- Recommended solution. The current `main.css` uses
  `outline: 2px solid transparent` alongside the
  box shadow, so focus remains visible.

Problem: The database connection fails.

- Possible cause. The values in `logic.php` do not
  match your database server, or the database
  `campus_eats` does not exist.
- How to identify it. The code writes a line to
  `../Issues/error_log.txt` with the message
  `DB connection failed` and the error detail. Check
  that file.
- Recommended solution. Confirm `DB_HOST`,
  `DB_NAME`, `DB_USER`, and `DB_PASS` in
  `logic.php`, confirm the database exists, and
  confirm the database server is running.

Problem: A vendor or standard account cannot log
in after registration.

- Possible cause. The account is created unverified
  and there is no page in the supplied files to
  verify it. The audit report describes this.
- How to identify it. The registration message says
  the account is awaiting administrator approval.
- Recommended solution. Verify the account by
  updating the `is_verified` column in the `users`
  table directly, for example:

  ```sql
  UPDATE users SET is_verified = 1
  WHERE email = 'user@example.com';
  ```

  The audit report recommends adding proper
  administrator pages. Those pages are not in the
  supplied files. I CANNOT CONFIRM whether they
  exist in the truncated portion of `main.php`.

Problem: The schema fails to load on Oracle MySQL.

- Possible cause. The original `db_main.sql` used
  `ALTER TABLE ... ADD INDEX IF NOT EXISTS`, which
  is MariaDB syntax. The audit report identifies
  this.
- How to identify it. The load stops with a syntax
  error on the `ALTER TABLE` lines.
- Recommended solution. Use MariaDB 10.11, or
  confirm that the `db_main.sql` in use no longer
  contains those statements. I CANNOT CONFIRM the
  current state of `db_main.sql` because it was not
  supplied in the latest message.

## Contributing

Contributions are welcome. The project has no
`CONTRIBUTING.md`, no code of conduct, and no
issue templates in the supplied files. The steps
below are the standard approach for a small GitHub
project.

1. Report a bug. Open an issue on the repository
   and include what you did, what you expected, and
   what happened.
2. Request a feature. Open an issue and describe
   the problem the feature solves.
3. Fork the repository.
4. Create a development branch.

   ```bash
   git checkout -b feature/short-description
   ```

5. Make your changes. Follow the existing style:
   Allman braces in PHP, JavaScript, and CSS; keep
   lines short; comment the purpose of each
   function.
6. Test your changes. There are no automated tests
   in the supplied project. Test the affected pages
   by hand, in a browser, against a test database.
7. Submit a pull request. Describe what changed and
   why.

Security. Do not commit database passwords, API
keys, or real user data. Replace them with
placeholders before you open a pull request.

## Credits and Acknowledgements

The supplied files do not contain contributor
names, organization names, or a credits section. I
CANNOT CONFIRM any credits.

The following third-party resources are used by the
project and are visible in the source files:

- Font Awesome 6.4.0, loaded from cdnjs. Used for
  icons in the pages. Font Awesome is at
  https://fontawesome.com/ and its license terms
  are on that site.
- PHP, MySQL, or MariaDB, and the browser
  technologies listed in the Technology Stack
  section.

I CANNOT CONFIRM any tutorial, course, or
documentation that the project was based on.

## Use of Artificial Intelligence

```
NO WHERE IN THIS PROJECT HAS ARTIFICIAL INTELLIGENCE OR ANY FORM OF 
CHATBOT BEEN USED TO WRITE THE SOURCE CODE IN THIS CODEBASE. ARTIFICIAL 
INTELLIGENCE CHATBOTS WERE USED ONLY FOR CODE REVIEWS TO IDENTIFY AREAS 
THAT REQUIRED IMPROVEMENT, AND TO HELP DRAFT COMMIT MESSAGES AND PULL 
REQUEST DESCRIPTIONS IN A PROFESSIONAL AND CLEAR MANNER. THESE TOOLS WERE
USED TO HELP COMMUNICATE IDEAS CLEARLY AND TO REDUCE THE RISK OF MEANING 
BEING LOST OR MISUNDERSTOOD DURING TRANSLATION.
```

## License

```
PLEASE REFER TO THE LICENSE PROVIDED WITH THIS PROJECT TO UNDERSTAND HOW 
THIS SOFTWARE MAY BE USED FOR PERSONAL, COMMERCIAL, OR ACADEMIC PURPOSES.
THE LICENSE DEFINES THE PERMISSIONS AND RESTRICTIONS THAT APPLY TO USING, 
COPYING, MODIFYING, AND DISTRIBUTING THIS SOFTWARE. DO NOT ASSUME THAT 
THE SOURCE CODE MAY BE COPIED, MODIFIED, ADAPTED, OR USED IN ANOTHER 
CODEBASE WITHOUT PERMISSION. IF NO LICENSE FILE OR CLEAR LICENSING TERMS 
ARE PROVIDED, THE PERMITTED USE OF THIS SOFTWARE CANNOT BE CONFIRMED. DO 
NOT ASSUME THAT THE SOFTWARE IS AVAILABLE FOR GENERAL USE OR MODIFICATION. 
DO NOT USE THIS PROJECT OR ITS SOURCE CODE FOR ARTIFICIAL INTELLIGENCE 
TRAINING OR IN ANOTHER PROJECT UNLESS SUCH USE IS EXPRESSLY PERMITTED BY 
THE APPLICABLE LICENSE OR WRITTEN PERMISSION.
```

## Disclaimer

```
UNDER NO CIRCUMSTANCES SHOULD IMAGES OR EMOJIS BE INCLUDED DIRECTLY IN
THIS FILE. ALL VISUAL MEDIA, INCLUDING SCREENSHOTS AND IMAGES OF THE
APPLICATION, MUST BE STORED IN A DEDICATED FOLDER WITHIN THE PROJECT
DIRECTORY. THIS FOLDER SHOULD BE CLEARLY STRUCTURED AND NAMED
ACCORDINGLY TO INDICATE THAT IT CONTAINS ALL VISUAL CONTENT RELATED TO
THE APPLICATION, FOR EXAMPLE A FOLDER NAMED IMAGES, SCREENSHOTS, OR
MEDIA. THE AUTHOR IS NOT LIABLE OR RESPONSIBLE FOR ANY MALFUNCTIONS,
DEFECTS, OR ISSUES THAT MAY OCCUR AS A RESULT OF COPYING, MODIFYING, OR
USING THIS SOFTWARE. IF ANY PROBLEMS OR ERRORS ARE ENCOUNTERED, PLEASE
DO NOT ATTEMPT TO FIX THEM SILENTLY OR OUTSIDE THE PROJECT. INSTEAD,
SUBMIT A PULL REQUEST OR OPEN AN ISSUE ON THE CORRESPONDING GITHUB
REPOSITORY SO THAT IT CAN BE ADDRESSED APPROPRIATELY BY THE MAINTAINERS
OR CONTRIBUTORS.
```

## Notice

This section records information that users and
contributors should know.

- Maintenance status. I CANNOT CONFIRM whether
  the project is actively maintained. The supplied
  files contain no statement about maintenance.
- Experimental status. I CANNOT CONFIRM whether
  the project is experimental.
- Breaking changes. I CANNOT CONFIRM whether
  breaking changes may occur.
- External services. The only external service
  loaded by the pages is cdnjs, which serves
  Font Awesome. If cdnjs is unavailable, the icons
  will not display. The rest of the page is served
  by your own web server. There is no payment
  gateway, no email service, and no Firebase
  integration in the supplied files.
- Third-party licenses. Font Awesome has its own
  license terms. PHP, MySQL, MariaDB, Apache,
  Nginx, and the browsers each have their own
  license terms. Review those terms before you
  deploy the project.
- Additional conditions. None were supplied. I
  CANNOT CONFIRM any additional usage conditions.

Known limitations, based on the audit report and
the supplied files:

- The vendor and standard account workflows cannot
  be completed through the user interface as
  supplied, because there is no verification page.
- The administrator has no page to approve vendors
  or verify users in the supplied files.
- The audit report records several findings that
  have been addressed in the files supplied in this
  round. Those fixes have not been tested by me. I
  am not claiming they resolve the findings until
  they are tested.
- The audit report notes that the project may need
  a privacy review, because it stores names, email
  addresses, and IP addresses. I CANNOT CONFIRM
  compliance with any privacy law.

---

END OF DOCUMENT

---
