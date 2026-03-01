# Gym QR Attendance System

## Overview

This is a web-based gym attendance tracker built on PHP and MySQL. Members check in using their phone number through a QR-enabled entry point (`scan.php`), or register if they are new. Administrators sign in via a separate login page and access a dashboard with attendance statistics, inactive member reports, peak-hour analytics and export functionality.

## Problem Statement

Many small gyms rely on manual paper logs or basic spreadsheets to track member attendance. These approaches are error-prone, difficult to analyze, and do not provide real-time insights. This system automates check‑ins, prevents duplicate entries, and offers managers actionable data.

## Key Features

- QR entry point with phone-based check-in flow
- New member registration with automatic attendance insertion
- Post-Redirect-Get (PRG) pattern to avoid form resubmission
- Duplicate check-in and duplicate member prevention
- Admin dashboard with:
  - Today's attendance list
  - Inactive members (no check-in within 7 days)
  - Peak hour charts (day/week/month) using Chart.js
  - CSV export of attendance records
- Responsive dark theme with modular CSS files per page
- Simple success and error messaging UI

## Architecture

**Scan Flow**
1. User visits `scan.php`.
2. If phone exists and hasn't checked in today, attendance is recorded and user redirected to `success.php`.
3. If already checked in, user redirected back with an informational message.
4. New numbers are forwarded to `register.php` with the phone prefilled.

**Register Flow**
1. `register.php` displays a form. If phone parameter is present it is readonly.
2. On POST, the system checks for existing member.
3. New members are inserted and immediately checked in.
4. Redirection to `success.php` confirms registration and check-in.

**Admin Flow**
1. Admins log in via `admin_login.php`.
2. Upon authentication, `dashboard.php` shows stats and controls.
3. Attendance can be analyzed and exported via `export_attendance.php`.

## Database Structure

- **members** : stores `id`, `name`, `phone`, `created_at`.
- **attendance** : stores `id`, `member_id`, `created_at` (timestamp, defaults to now). Unique constraint on `(member_id, DATE(created_at))` prevents duplicates.

## Tech Stack

- PHP 8.x
- MySQL / MariaDB
- Chart.js for visualizations
- HTML5/CSS3 (responsive, dark theme)

## Installation

1. Install XAMPP (or equivalent LAMP/WAMP stack).
2. Copy project folder to `htdocs` (or web root).
3. Import `sql/add_attendance_index.sql` into MySQL to create necessary indexes.
4. Adjust `includes/db.php` with database credentials.

## Running Locally

1. Start Apache and MySQL via XAMPP control panel.
2. Navigate to `http://localhost/gym/scan.php` in a browser.
3. Use the admin credentials seeded in the `admins` table to access the dashboard.

## Future Improvements

- Add member photo upload and profile pages.
- Implement QR code generation for each member.
- Enhance security with password hashing and session hardening.
- Add export filters and date range selection.
- Integrate email/SMS notifications for inactive members.

## Security Considerations

- Prepared statements are used for all database interactions.
- Passwords are hashed with `password_hash` on admin accounts.
- PRG pattern prevents duplicate form submissions.
- Read‑only parameters and server-side validation enforced.

## Screenshots

> *Include relevant screenshots here once available (scan, register, dashboard with charts, etc.).*

## Badges

![PHP](https://img.shields.io/badge/PHP-8.0-blue)
![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-green)
![Chart.js](https://img.shields.io/badge/Chart.js-3.x-orange)
![Responsive](https://img.shields.io/badge/Responsive-Design-purple)

---

This README provides a structured guide to set up, understand, and extend the Gym QR Attendance System.

