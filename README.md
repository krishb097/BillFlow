# BillFlow — POS & Billing Management System

A lightweight, secure Point of Sale (POS) and billing system built with PHP (PDO), MySQL, Tailwind CSS, and Vanilla JS.

## Features
- **Accounter Authentication:** Bcrypt password hashing, session regeneration, and route guards.
- **Products CRUD:** Add, edit, and safely delete products with GST/tax rates and live stock tracking.
- **Fast POS Billing:** Real-time GST & subtotal calculation, dynamic UPI QR generation, Card terminal reference capture, and atomic database transactions (`FOR UPDATE` stock locking).
- **Invoices History & Receipts:** Instant printable receipt modal and invoice deletion with automatic stock restoration.

## Local Setup
1. Import `database/schema.sql` into your MySQL server (`billing_db`).
2. Copy `config/db.example.php` to `config/db.php` and set your MySQL credentials.
3. Start Apache/PHP server and open `/auth/login.php`.

## [This are the Screenshots, You can check it out.]
![alt text](image.png)
![alt text](image-1.png)
![alt text](image-2.png)
![alt text](image-3.png)
![alt text](image-4.png)