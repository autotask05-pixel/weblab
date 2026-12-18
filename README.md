# Course Enrollment Portal

A responsive web application for Programming Assignment 2. Students can register for a course, view recent enrollments, and filter the roster by course. PHP saves enrollment data in a MySQL database and returns the latest information to the page.

## Technology Stack

| Technology | Purpose |
|---|---|
| HTML and CSS | Enrollment form, responsive layout and roster |
| JavaScript and jQuery | AJAX requests and page updates |
| PHP | Server-side validation and request handling |
| MySQL | Persistent enrollment storage, filtering and statistics |

## Features

- Course enrollment form with required-field, email, phone and date validation.
- Duplicate email protection using a unique database constraint.
- Recent enrollment roster with a course filter.
- Accurate total enrollment count and counts for Online, In-Person and Hybrid delivery modes.
- Prepared SQL statements for inserting and filtering records.

## Project Files

```text
weblab/
├── index.html           # Enrollment form and dashboard
├── api.php              # PHP backend and MySQL queries
├── schema.sql           # Database table structure
├── config.example.php   # Sample database connection settings
├── .gitignore           # Excludes private database configuration
└── README.md            # Project overview and setup instructions
```

## Run Locally (PHP and MySQL)

1. Install PHP 8.x and MySQL Community Server. If using XAMPP for PHP and Apache, start Apache and your MySQL Community Server. The PHP `pdo_mysql` and `mbstring` extensions must be enabled.
2. Place the project folder inside `C:\xampp\htdocs\weblab`.
3. Connect to your MySQL server using MySQL Workbench or [phpMyAdmin](http://localhost/phpmyadmin/) and create a database named `course_enrollment`.
4. Select that database and run `schema.sql` in Workbench, or import it using phpMyAdmin.
5. Copy `config.example.php` to `config.php`. The example uses host `localhost`, port `3306`, user `root`, and an empty password. Change these values to match your MySQL installation.
6. Open [http://localhost/weblab/](http://localhost/weblab/) and submit a test enrollment.

The frontend loads jQuery from a CDN, so an internet connection is needed to load it.

If PHP and MySQL are already installed, the project can also be served from its folder with the PHP development server after importing the schema and configuring the database:

```bash
php -S 127.0.0.1:8000
```

Open [http://127.0.0.1:8000/](http://127.0.0.1:8000/).

### Shared Hosting (e.g. InfinityFree)

Create a database using the hosting control panel. Select that database in phpMyAdmin and import `schema.sql`. The schema creates the `enrollments` table in the selected database.

Upload the project files to the hosting document root (usually `htdocs`), create `config.php` using `config.example.php`, and enter the assigned MySQL host, database name, username and password. Keep `config.php` private and do not upload it to GitHub.

## How It Works

1. The browser sends the form to `api.php` using an AJAX POST request.
2. PHP checks the submitted values and uses a prepared `INSERT` statement to save a valid enrollment in MySQL.
3. The browser sends a GET request to refresh the roster and statistics. A selected course is passed as a query parameter.
4. PHP uses `SELECT`, `WHERE`, `COUNT(*)` and `GROUP BY` queries to retrieve matching records and calculate totals. The screen displays up to 20 recent rows while the counts include all relevant records.

| API request | Purpose |
|---|---|
| `GET api.php` | Load recent enrollments and overall counts |
| `GET api.php?course=Full-Stack%20Web%20Development` | Filter the roster by one course |
| `POST api.php` | Validate and save a new enrollment |

## Test the Application

Perform these checks using test student details.

| Test | Expected result |
|---|---|
| Submit valid enrollment details | Success message, database record and updated totals |
| Submit an empty required field or invalid email | Validation message, no new record |
| Enter an invalid phone number | Validation message, no new record |
| Enroll again using an existing email | Duplicate email message |
| Select a course in the roster filter | Only enrollments for that course are displayed |
| Clear the course filter | Recent enrollments from all courses are shown |
| Store more than 20 enrollments | Roster shows up to 20 rows, total count stays accurate |

## Recent Improvements

- Separated database connection settings from application code.
- Added stricter server-side checks for course, date, phone number and field lengths.
- Implemented course filtering and enrollment counts using MySQL queries.
- Removed email addresses from the public roster response.
- Added setup instructions and a manual test checklist.
