<<<<<<< HEAD
# Denzil Media — Pure PHP, HTML, CSS, JavaScript & MySQL Web Application

A full-featured personal multimedia business platform built strictly with:
- **PHP 8.x** (Native sessions, PDO prepared statements, routing)
- **HTML5 & CSS3** (Custom responsive design with Poppins font, 100% solid colors, zero gradient colors)
- **Vanilla JavaScript** (Dynamic booking price recalculation, category filtering)
- **MySQL Database** (Relational tables for bookings, clients, services, portfolio, podcasts, events, registrations, inquiries)
- **Currency**: Ghana Cedis (GH₵)

## Quick Start / Deployment Guide

### 1. Database Setup
1. Open MySQL (phpMyAdmin or CLI):
   ```bash
   mysql -u root -p < database.sql
   ```
2. This creates the database `denzil_media` with all necessary tables and seed records in Ghana Cedis.

### 2. Create the Administrator Account
1. Start Apache and MySQL in XAMPP, then open `http://localhost/denzilmedia/setup_admin.php`.
2. Enter the administrator's details and choose a password with at least 12 characters. The setup page signs the new administrator in and redirects to the admin portal.
3. Setup is disabled automatically after an admin account exists. For extra deployment security, delete `setup_admin.php` after creating the account.

### 3. Configure Database Credentials
Edit `config/db.php`:
```php
$host = '127.0.0.1';
$db   = 'denzil_media';
$user = 'root'; // your mysql username
$pass = '';     // your mysql password
```

### 4. Run Locally
Using the built-in PHP development server:
```bash
cd php-app
php -S localhost:8000
```
Open `http://localhost:8000` in your web browser.

## File Hierarchy
- `index.php` — Homepage with Hero, Services, Featured Work, and Stats
- `services.php` — Photography, Videography, and Video Podcasting with GH₵ rates
- `portfolio.php` — Filterable gallery by discipline
- `podcast.php` — "The Creative Pulse" video podcast episode player
- `events.php` — Upcoming masterclasses with instant RSVP registration
- `booking.php` — Direct booking wizard with dynamic Ghana Cedis price calculations
- `account.php` — Client portal with scheduled bookings, tickets, and notifications
- `admin.php` — Denzil's Operations Center with pipeline revenue in GH₵ and booking management
- `contact.php` — Direct inquiries form with database storage
- `login.php` / `logout.php` — Authentication and role management
- `config/db.php` — PDO MySQL database connection
- `database.sql` — Complete schema & seed dataset
- `assets/css/style.css` — Solid color scheme with Poppins font (no gradients)
- `assets/js/main.js` — Vanilla JavaScript helpers
=======
# Denzil-media
>>>>>>> 1526597a81ab6c1835f609b7aa9dcc90f9559576
# Denzil-media
