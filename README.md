AnimeRush
AnimeRush is a full-stack anime review web app built as a PHP and MySQL portfolio project. It lets users sign up, log in, create reviews, upload images, and manage their own posts through a simple CMS-style interface.

Features
User registration, login, and logout

Create, read, update, and delete anime reviews

Image upload and display for reviews and profiles

Session-based authentication and authorization

Responsive UI with light and dark mode

User-friendly success and error messages

Tech Stack
PHP

MySQL

HTML5

CSS3

Apache (WAMP/MAMP/XAMPP)

phpMyAdmin

FileZilla / cPanel for deployment

Project Structure
bash
.
├── includes/
│   ├── connect.inc.php
│   ├── register.inc.php
│   ├── login.inc.php
│   ├── createreview.inc.php
│   ├── editreview.inc.php
│   └── deletereview.inc.php
├── uploads/
├── index.php
├── reviews.php
├── createreview.php
├── editreview.php
├── register.php
├── login.php
└── ...
Database
The app uses at least two related tables:

users – stores account details and profile image path

reviews – stores review content, rating, image path, review date, and the linked user ID

Core operations include:

INSERT for registration and creating reviews

SELECT for login and displaying posts

UPDATE for editing reviews

DELETE for removing reviews

Security
Password hashing before storing credentials

Prepared statements with parameter binding

Input validation and sanitization

Restricted write actions for logged-in users only

Session handling for login state management

Run Locally
Install WAMP, MAMP, or XAMPP.

Place the project folder inside your local server directory.

Import the database using phpMyAdmin.

Update the database connection in includes/connect.inc.php.

Start Apache and MySQL.

Open the app in your browser.

Purpose
This project was developed as a dynamic web development portfolio piece for Certificate IV studies. It demonstrates server-side scripting, database integration, authentication, CRUD operations, file uploads, and deployment workflow.
