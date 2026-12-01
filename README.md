# Tide & Timber — Coastal Villa Booking

A responsive villa discovery and booking-request site for a fictional Mirissa, Sri Lanka guesthouse. Built with PHP, MySQL, HTML, CSS and vanilla JavaScript for the IT1208 Web Technologies continuous assessment.

## Features

- Villa landing page and accommodation listings, with room capacity, facilities and nightly price.
- Availability search by check-in, check-out and guest count; confirmed reservations are excluded from results.
- Guest registration, sign-in and sign-out using PHP sessions and `password_hash()`.
- Booking requests with server-calculated totals, guest booking history and cancellation of pending requests.
- Admin dashboard to review requests, confirm/cancel bookings, and add, edit, activate or deactivate rooms.
- Date-overlap checks both when a guest submits a request and when an administrator confirms it.
- Prepared SQL statements, CSRF tokens, role checks, ownership checks, response security headers and hashed passwords.
- Responsive layouts, mobile navigation, browser-side date validation and a live price estimate.

## Requirements

- PHP 8.1+ with PDO MySQL enabled.
- MySQL 8.0+ (or a compatible MariaDB release).
- A local PHP server such as XAMPP, WAMP or MAMP.

## Local setup

1. Copy the project folder into your local server's document root (for example `htdocs` in XAMPP).
2. Start Apache and MySQL.
3. Import `db_structure.sql` using phpMyAdmin or the MySQL command line. It creates the `tide_timber` database, tables and sample rooms/accounts.
4. Configure the database connection. By default the app uses host `127.0.0.1`, database `tide_timber`, user `root` and an empty password. Override with environment variables `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASSWORD` if needed.
5. Open the project at `http://localhost/Web-project/` if the folder is named `Web-project`. App links and assets detect this folder prefix automatically.


## Demo accounts

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@tideandtimber.lk` | `password` |
| Guest | `guest@example.com` | `password` |

These are demo-only credentials. Change them immediately for any deployment beyond a local classroom demonstration. Do not expose the sample database on a public server.

## Project structure

```text
admin.php                  Room and reservation management
assets/css/site.css        Responsive visual system
assets/js/site.js          Menu, date checks and price estimate
booking.php                Booking request and server-side validation
config.php                 Sessions, PDO connection and shared helpers
db_structure.sql           Schema, indexes, constraints and seed data
ER_Diagram.pdf             One-page database ER diagram
includes/layout.php        Shared page layout and room cards
login.php, register.php    Guest and admin authentication entry points
my-bookings.php            Guest booking history
Project_Report.pdf         IT1208 project report (five pages)
rooms.php                  Room listings and availability search
```

## Notes and testing

- Booking totals are calculated on the server from the stored room price and number of nights; the JavaScript total is only an estimate.
- Availability follows the assignment rule: confirmed bookings block dates. Admin confirmation checks for overlapping confirmed stays and serializes changes by locking the room row.
- Pending requests do not reserve a room until confirmed.
- For a manual test, register a guest, search dates, submit a request, sign in as admin and confirm it. Search the same dates again to verify the room is excluded. Try confirming an overlapping request and verify it is rejected. Then cancel a pending request as the guest.
- This submission was prepared with assistance from a generative AI tool. The student should review, understand, test and adapt the code and disclose tool use in accordance with the course requirements.
