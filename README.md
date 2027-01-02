# TanaCarRental – Online Car Rental Management System

About the Project

TanaCarRental is a web-based car rental management system developed to simplify vehicle rental services. It allows customers to browse available vehicles, view car details, make bookings, and manage their reservations online.

The system also provides an administrative dashboard for managing vehicles, customers, bookings, and customer messages.
Administrator Login Credentials

Use the following demo administrator account to access the administrative dashboard:

| Information | Details |
|---|---|
| Email | admin@gmail.com |
| Password | admin123 |
| Role | Administrator |

Note: The administrator account must exist in the imported database and be active.
 Features

 Customer Features
- User registration and login.
- Browse available rental cars.
- Search and filter vehicles.
- View detailed car information.
- Book vehicles online.
- Automatic booking cost calculation.
- Booking confirmation.
- View personal bookings.
- Save favorite vehicles to a wishlist.
- Send messages to administrators.

 Administrator Features
- Secure administrator login.
- Admin dashboard.
- Add, view, edit, and delete vehicles.
- Manage customer bookings.
- Manage registered customers.
- View and manage customer messages.
- View detailed vehicle and booking information.
- Manage booking statuses.

 Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Web page structure |
| CSS3 | Website styling and responsive design |
| JavaScript | Interactive functionality |
| PHP | Backend development |
| MySQL | Database management |
| Apache | Web server |
| WampServer | Local development environment |
| phpMyAdmin | Database administration |
| Git and GitHub | Version control |



## Installation and Setup

### 1. Clone the Repository


git clone https://github.com/biniyam847/tana-car-rental-system.git
 2. Move the Project

Move the project folder into the WampServer `www` directory:

C:\wamp64\www\TANA-CAR-RENTAL

 3. Start WampServer

- Start WampServer.
- Make sure the server icon is green.
- Ensure Apache and MySQL are running.

 4. Create and Import the Database

- Open `http://localhost/phpmyadmin`.
- Create the required MySQL database.
- Import the SQL file provided in the project's database folder.

 5. Configure Database Connection

Open:


config/database.php


Update the database credentials according to your local MySQL configuration.

 6. Run the Application

Open your browser and visit:


http://localhost/TANA-CAR-RENTAL/application/public/


 Security

- Session-based authentication.
- Protected administrator pages.
- Server-side input validation.
- Secure password hashing.
- Database queries using PHP.
- Protection of sensitive configuration information.

## Project Purpose

TanaCarRental is developed as an academic software engineering project to demonstrate practical skills in web development, PHP programming, database management, and the development of a complete car rental management system.
