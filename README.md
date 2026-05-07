# Installation Guide

## Pharmacy System

### PHARMASYS: Pharmacy Management System

---

## System Requirements

Before installing the system, make sure your computer meets the following requirements:

### Software Requirements

* Windows 10/11
* XAMPP Control Panel
* PHP 8.0 or higher
* MySQL / MariaDB
* Modern Web Browser (Google Chrome, Microsoft Edge, Firefox)

### Recommended Hardware

* Intel Core i3 or higher
* 4GB RAM or higher
* 500MB free storage

---

# Installation Steps

## Step 1 — Download the Project

1. Open the GitHub repository.
2. Click the **Code** button.
3. Select **Download ZIP**.
4. Extract the ZIP file to your desired folder.

---

## Step 2 — Install XAMPP

1. Download XAMPP from:
   [Apache Friends XAMPP](https://www.apachefriends.org/index.html?utm_source=chatgpt.com)

2. Install XAMPP on your computer.

3. Open the **XAMPP Control Panel**.

---

## Step 3 — Move the Project Folder

1. Copy the extracted project folder.
2. Paste it inside the `htdocs` folder located in the XAMPP installation directory.

Example:

```bash
C:\xampp\htdocs\yvette-farmacia
```

---

## Step 4 — Start Apache and MySQL

1. Open XAMPP Control Panel.
2. Click **Start** for:

* Apache
* MySQL

Both services should turn green after starting.

---

## Step 5 — Import the Database

1. Open your browser.
2. Go to:

```bash
http://localhost/phpmyadmin
```

3. Click **New** to create a database.
4. Enter the database name:

```bash
yvette_farmacia
```

5. Click **Create**.
6. Open the newly created database.
7. Click the **Import** tab.
8. Select the provided `.sql` file from the project folder.
9. Click **Go** to import the database successfully.

---

## Step 6 — Configure Database Connection

Open the database configuration file and update the following settings if needed:

```php
$host = "localhost";
$user = "root";
$password = "";
$database = "yvette_farmacia";
```

Save the file after editing.

---

## Step 7 — Run the System

Open your browser and enter:

```bash
http://localhost/yvette-farmacia
```

The Yvette Farmacia system should now run successfully.

---

# Default User Roles

## Customer

* Pre-order medicines
* Upload prescriptions
* View stock availability
* Submit feedback

## Pharmacist

* Manage POS transactions
* Approve pre-orders
* Verify prescriptions

## Branch Manager

* Manage inventory
* Assign and manage pharmacists

## Owner

* Monitor sales reports
* View inventory lists
* Manage branches and users

---

# Troubleshooting

## Apache or MySQL Won’t Start

* Close applications using port 80 or 3306.
* Restart XAMPP as Administrator.

## Database Connection Error

* Check database name and credentials.
* Ensure MySQL service is running.

## Page Not Found

* Verify the project folder is inside `htdocs`.
* Check the URL spelling.

---

# Developers

**Sobelino, James Carl A.**

Developer of **Yvette Farmacia: Web-Based Inventory Management, Point of Sale, and Pre-Order System**.

---

# License

This project is for academic purposes only.
