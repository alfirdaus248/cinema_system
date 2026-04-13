# Cinema Management and Ticket Booking System

## Overview

This project is a web-based cinema management and ticket booking system developed as part of learning in distributed systems and system security. The system follows a client-server architecture where the frontend communicates with backend APIs using HTTP requests and JSON data.

Originally, this project was designed to run on a Debian server inside a VirtualBox environment and accessed via a local network IP address. In this updated version, the system has been improved to run fully on a local development environment using `localhost` with MySQL configured on port `3308`.

The system allows administrators to manage cinema operations while customers can browse movies, select seats, and book tickets.

## Features

User and Authentication System

* User registration and login
* Password hashing using bcrypt
* Role-based access: Admin and Customer

Movie Management

* Add, view, and delete movies
* Store movie details such as title, genre, duration, and rating

Studio Management

* Add and manage studios
* Set studio capacity, screen type, and floor level
* Enable or disable studios for maintenance

Showtime Scheduling

* Create showtimes for movies
* Assign studios and ticket prices
* Detect and prevent schedule conflicts in the same studio

Booking System

* Select showtime and seats
* Real-time seat availability validation
* Prevent duplicate seat booking
* Transaction-based booking process
* Calculate total price automatically
* Store booking data with payment status

Ticket System

* Display ticket details after booking
* Show movie, studio, schedule, seat numbers, and total price
* Generate QR code for ticket identification

Admin Dashboard

* View total revenue and ticket sales
* Monitor all bookings
* Update payment status
* Cancel or manage bookings

## Tech Stack

Frontend: HTML, CSS, Bootstrap, JavaScript (Fetch API)
Backend: PHP (Native, REST-like API)
Database: MySQL
Environment: XAMPP / Laragon (Localhost)
Database Port: 3308

## Project Structure

* client/ → frontend single-page application
* server/api/ → backend API endpoints
* server/config/ → database configuration
* cinema_db.sql → database schema

## Database Setup

This project requires a database import before it can run.

Steps:

1. Open phpMyAdmin or any MySQL client

2. Create a database named:
   cinema_db

3. Import the SQL file:
   cinema_db.sql

4. Ensure database configuration in:
   server/config/database.php matches your setup

Example configuration:
$host = "localhost";
$port = "3308";
$user = "root";
$password = "";
$database = "cinema_db";

## How to Run (Localhost Version)

1. Move the project folder into:
   XAMPP → htdocs
   Laragon → www

2. Start Apache and MySQL

3. Import the database using phpMyAdmin

4. Ensure API URL in:
   client/index.html is set to:
   [http://localhost/cinema_system/server/api/](http://localhost/cinema_system/server/api/)

5. Open in browser:
   [http://localhost/cinema_system/client/](http://localhost/cinema_system/client/)

## Running on Debian VirtualBox (Original Setup)

This project was originally developed to run in a distributed environment using a Debian server inside VirtualBox.

To run using Debian:

1. Place the project inside the web server directory on Debian (e.g., `/var/www/html/`)

2. Import the database into MySQL on the Debian server

3. Ensure MySQL is running on port 3308 or adjust the configuration accordingly

4. Update database configuration in:
   server/config/database.php

Change from:
$host = "localhost";

To:
$host = "192.168.56.2";

Ensure port remains:
$port = "3308";

5. Update API URL in:
   client/index.html

Change from:
[http://localhost/cinema_system/server/api/](http://localhost/cinema_system/server/api/)

To:
[http://192.168.56.2/cinema_system/server/api/](http://192.168.56.2/cinema_system/server/api/)

6. Access the application via browser:
   [http://192.168.56.2/cinema_system/client/](http://192.168.56.2/cinema_system/client/)

## System Workflow

Customer Flow

1. Register account
2. Login
3. Browse movies and showtimes
4. Select available seats
5. Book tickets
6. View booking history and ticket details

Admin Flow

1. Login
2. Manage movies, studios, and showtimes
3. Monitor bookings
4. Update payment status
5. Track revenue and ticket statistics

## Improvements in This Version

* Default environment changed to localhost
* MySQL configured to use port 3308
* Fixed booking system error related to parameter binding
* Improved stability of booking transactions
* Easier setup without requiring VirtualBox or Debian server

## Notes

* Ensure API URL matches your environment (localhost or Debian server IP)
* Seat layout is currently fixed and does not dynamically follow studio capacity
* Backend authorization can be improved for stricter role enforcement
* CORS is open for development purposes

## Author

M. Hisyam Al Firdaus