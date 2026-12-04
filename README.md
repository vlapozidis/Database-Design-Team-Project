<p align="center">
  <img src="assets/img/logo.png" alt="HospiTech logo" width="110">
</p>

<h1 align="center">HospiTech</h1>

<p align="center">
  Hospital database design and a web app for managing it, built for the<br>
  <em>Special Topics in Databases</em> course (DUTH).
</p>

<p align="center">
  <img src="https://img.shields.io/badge/MariaDB%20%2F%20MySQL-Database-003545?logo=mariadb&logoColor=white" alt="MariaDB / MySQL">
  <img src="https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white" alt="PHP 8.2">
  <img src="https://img.shields.io/badge/Server-XAMPP-FB7A24?logo=apachefriends&logoColor=white" alt="XAMPP">
  <img src="https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?logo=javascript&logoColor=black" alt="Vanilla JavaScript">
  <img src="https://img.shields.io/badge/License-MIT-green" alt="MIT License">
</p>

---

## Overview

The project models a hospital database (`nosokomeio`) that keeps track of clinics, staff, patients and daily
operations. On top of it, **HospiTech** is a web app for viewing and managing every table from the browser.

- **Database:** 11 related tables with primary keys, foreign keys, unique constraints and `CHECK` validations,
  plus views, stored procedures and triggers.
- **Web app:** pure PHP, HTML, CSS and JavaScript. It uses no frameworks or libraries and needs no internet
  connection, so it runs as-is on a default XAMPP install.

## Screenshots

| Dashboard | Patient register |
| :---: | :---: |
| ![Dashboard with stats and charts](docs/screenshots/dashboard.png) | ![Patients table with search, filter and actions](docs/screenshots/patients.png) |

## Features

### Database

- Clinics with contact details, area, year built and supervisor.
- Medical specialties, with each doctor assigned to one clinic and one specialty.
- Patients, each linked to a clinic, and one medical record per patient (AMKA, creation date, blood type).
- Medications, their suppliers (many-to-many), and stock per clinic.
- Rooms per clinic, with floor and number of beds.
- Appointments between patients and doctors. A `UNIQUE (DoctorAM, AppointmentDate)` constraint stops a doctor
  from having two appointments at the same time.

### Web app

- **Dashboard:**
  - stat cards with sparklines
  - appointments per day, over 7, 30 or 90 days
  - blood-type doughnut
  - stock and patients per clinic
  - low-stock warnings and upcoming appointments
- **Full CRUD for all 11 tables:** create, edit and delete, with delete confirmation in a styled dialog.
- **Tables:** instant search, sortable columns, and a filter popover (by clinic, or low stock only).
- **Automatic codes:** new patient codes (`AS00016`, …) and doctor numbers (AM) are generated and locked in the
  form, so an existing record can't be overwritten.
- **Safe by design:**
  - PDO prepared statements
  - CSRF tokens on every form
  - Post/Redirect/Get after saving
  - escaped output everywhere
  - readable messages for database errors, such as a duplicate key or a record that is still in use
- **UI:**
  - light and dark theme
  - collapsible sidebar
  - mobile layout with a slide-out menu
  - success messages that close themselves
  - the Inter font, served locally

## Database schema

| Table | Primary key | Relations |
| --- | --- | --- |
| `Clinic` | `Name` | none |
| `Specialty` | `SpecialtyName` | none |
| `Patient` | `Id` (e.g. `AS00001`) | → `Clinic` |
| `Doctor` | `AM` (10000–99999) | → `Clinic`, → `Specialty` |
| `MedicalRecord` | `RecordId` | → `Patient` (one per patient), unique `AMKA` |
| `Medication` | `MedicationId` | none |
| `Supplier` | `SupplierId` | none |
| `MedicationSupplier` | (`MedicationId`, `SupplierId`) | → `Medication`, → `Supplier` |
| `ClinicMedication` | (`ClinicName`, `MedicationId`) | → `Clinic`, → `Medication`, `Quantity ≥ 0` |
| `Room` | (`ClinicName`, `RoomNumber`) | → `Clinic` |
| `Appointment` | `AppointmentId` | → `Patient`, → `Doctor`, unique (`DoctorAM`, `AppointmentDate`) |

The full ER diagram is in [Tasks/Task_01/Full_ER_Diagram.png](Tasks/Task_01/Full_ER_Diagram.png).

## Project structure

```text
Tasks/
├── Task_01/                       # Part 1: requirements and ER design
│   ├── Requirments_v1.pdf
│   ├── ER_Diagram_v1.jpg
│   ├── Full_ER_Diagram.png
│   ├── Prodiagrafes_Epektasis.md  # extension specification
│   └── Create_and_insert_v1.sql
└── Task_02/                       # Part 2: full database and queries
    ├── Requirments_v2.pdf
    ├── Create_and_insert_full.sql # creates the database, all tables and sample data
    ├── Queries_v2.sql             # queries, views, procedures, triggers
    └── Tables_Map.html            # visual map of the tables
config/db.php                      # database connection (PDO)
includes/                          # shared header, footer, helper functions
assets/                            # css, js, fonts, images
docs/screenshots/                  # screenshots used in this README
index.php                          # dashboard
*.php                              # one page per table (the HospiTech web app)
```

## Getting started

### Requirements

- [XAMPP](https://www.apachefriends.org/) with Apache and MySQL/MariaDB (PHP 8.1 or newer)

### 1. Create the database

Start **Apache** and **MySQL** from the XAMPP Control Panel. Then do one of the following:

- **phpMyAdmin:** open <http://localhost/phpmyadmin> and use **Import** to load
  `Tasks/Task_02/Create_and_insert_full.sql`.
- **Command line:**

  ```bash
  C:\xampp\mysql\bin\mysql -u root < Tasks/Task_02/Create_and_insert_full.sql
  ```

The script drops and recreates the `nosokomeio` database, so it can be run again at any time to reset the data.

Optionally, run `Tasks/Task_02/Queries_v2.sql` afterwards to create the views, procedures and triggers. It also
runs the course's test statements, which change some sample rows (for example, it raises a salary and adds a
medication).

### 2. Serve the web app

Make the project folder available as `htdocs/nosokomeio`. You can copy the folder, or link it so that edits show up
straight away. To link it, run this in **Command Prompt as administrator**:

```bat
mklink /J C:\xampp\htdocs\nosokomeio "C:\path\to\Database-Design-Team-Project"
```

### 3. Open it

Go to **<http://localhost/nosokomeio/>**.

The connection settings are in [config/db.php](config/db.php). They use XAMPP's
defaults: user `root` with no password. If you use different credentials, put them in `config/db.local.php` (it overrides the values in `db.php` and is git-ignored), so they never get committed.

## SQL tasks

[`Queries_v2.sql`](Tasks/Task_02/Queries_v2.sql) covers every SQL task in the course brief:

| Task | Content |
| --- | --- |
| 4 | Queries with `LIKE`, filtering and sorting, and logical operators (`AND` / `OR` / `NOT`) |
| 5 | Aggregate queries with `GROUP BY`, `HAVING` and subqueries |
| 6 | `INNER JOIN` and `LEFT JOIN` queries |
| 7 | Views: patient card and doctor card |
| 8 | Stored procedures: salary raise for a doctor, and adding stock to a clinic |
| 9 | Triggers: reject a medication priced at zero or less, and reject a salary decrease |

## Team

- Team Member 1: Dimitra Dernektsi
- Team Member 2: Vladimiros Pozidis
- Team Member 3: Vasilis Pasxalidis

## License

Released under the [MIT License](LICENSE). The bundled [Inter](https://rsms.me/inter/) font is under the
SIL Open Font License ([assets/fonts/Inter-LICENSE.txt](assets/fonts/Inter-LICENSE.txt)).
