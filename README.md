# Matiao Safety Insights

A community safety survey and analysis system for Purok Matahimik-1, Barangay Matiao, Mati City, Davao Oriental.

## What it does

- Records anonymous survey responses (respondent codes only, no names)
- Calculates frequencies, percentages, weighted means, standard deviations, and rankings
- Shows results as statistics tables and charts
- Generates PDF, Excel, and printable reports
- Displays the approved study-area boundary on a public map

## Built with

PHP, MySQL, Bootstrap 5, Chart.js, Leaflet, OpenStreetMap, Dompdf, PhpSpreadsheet, XAMPP

## Setup

1. Install XAMPP and start Apache and MySQL.
2. Copy this project to `C:\xampp\htdocs\matiao-safety-insights`.
3. Install the libraries: `composer install`
4. Create the database `matiao_safety_insights` and run `database/schema.sql` in phpMyAdmin.
5. Copy `config/database.example.php` to `config/database.php` and enter your database password.
6. Create the admin account (see the setup notes) and open `http://localhost/matiao-safety-insights/admin/login.php`.

## Privacy

Raw questionnaire answers are not stored in this repository. Public pages show aggregated results only.

## Status

Survey encoding, statistics, charts, reports, and the public map are complete. The public homepage is in progress.