# Voter Registration & Voting System

## Features
- Admin login with roles (`admin` / `super`)
- Voter registration with email OTP verification
- Photo uploads with basic image validation
- Printable voter ID cards
- Dashboard with Chart.js statistics
- Search, filter, pagination
- CSV and Excel exports
- Elections, candidates, voting, and results
- Activity logs and profile password changes
- CSRF protection and prepared statements

## Installation
1. Copy this folder into `htdocs/` for XAMPP or `www/` for WAMP.
2. Start Apache and MySQL.
3. Visit `http://localhost/voter-system/install.php`.
4. Click **Install Database**.
5. Log in at `http://localhost/voter-system/login.php`.
6. Delete `install.php` after setup.
7. Change the default password from **Profile**.

## Default Admin
- Username: `admin`
- Password: `admin123`

## Public URLs
- Register: `/voter-system/index.php`
- Vote: `/voter-system/vote.php?election=1`

## Notes
- The `uploads/` folder is for uploaded images only.
- If XAMPP cannot send email locally, OTP emails are written to `storage/logs/mail_log.txt`.
