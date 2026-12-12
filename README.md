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
---
## [These are the Screenshots, You can check it out.]

<img width="1486" height="814" alt="image" src="https://github.com/user-attachments/assets/16771b93-be88-4bf4-b374-6d18bb6604a1" />
<img width="1480" height="816" alt="image" src="https://github.com/user-attachments/assets/0f126e34-19e7-4eac-ad41-add5d629cc89" />
<img width="1482" height="812" alt="image" src="https://github.com/user-attachments/assets/698a5824-a4b6-4b3b-bbfe-536613186073" />
<img width="1484" height="816" alt="image" src="https://github.com/user-attachments/assets/176c65b5-c49b-4419-bad6-6cb37d80c258" />
<img width="637" height="816" alt="image" src="https://github.com/user-attachments/assets/3a55ff0e-e7d6-4c09-acda-d0959fdd1c5c" />
