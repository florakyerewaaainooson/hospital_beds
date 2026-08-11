# 🏥 Hospital Bed Availability & Booking System

A web-based **Hospital Bed Availability and Booking System** designed to help patients quickly find hospitals with available beds, view hospital locations, and request bed bookings—particularly for **private wards and private beds**.

The system also provides hospital administrators with tools to manage bed availability, review booking requests, and automatically update bed counts when patients are admitted or discharged.

---

## 📌 Project Overview

Finding an available hospital bed can be difficult, especially during emergencies when patients and their families may need to contact or visit multiple hospitals before finding one with availability.

This project provides a centralized platform where users can:

* Search for hospitals with available beds.
* Filter hospitals based on **location and bed availability**.
* View hospitals on an interactive **Google Map**.
* View available bed information.
* Request/book available beds.
* Book beds in **private wards or private rooms**.
* Receive decisions on their booking requests.

Hospital administrators can:

* Register and manage hospital information.
* Manage bed availability.
* Review incoming bed-booking requests.
* Accept or reject booking requests.
* Automatically reduce available beds when a booking is approved/occupied.
* Automatically increase available beds when a patient is discharged.

---

## 🎯 Project Objectives

The main objectives of the system are to:

1. **Improve access to hospital bed information** by providing users with a centralized platform for finding available beds.

2. **Reduce the time spent searching for hospital beds**, especially during urgent situations.

3. **Provide location-based hospital information** using an interactive map.

4. **Simplify hospital bed management** by allowing administrators to update and monitor bed availability.

5. **Enable patients to request hospital beds online** instead of having to physically visit multiple hospitals.

6. **Support private ward and private bed bookings** for patients who require private accommodation.

7. **Automate bed availability updates** when beds become occupied or when patients are discharged.

---

## ✨ Key Features

### 👤 Patient/User Features

* Search for hospitals.
* Filter hospitals based on:

  * Location
  * Bed availability
  * Ward/bed type
* View hospital details.
* View available beds.
* View hospital locations on Google Maps.
* Request/book an available hospital bed.
* Request beds in private wards or private rooms.
* View booking information/status.

---

### 🏥 Hospital Management

Hospital administrators can:

* Register hospitals.
* Add hospital information.
* Add and manage available beds.
* Update bed availability.
* Manage different bed/ward categories.
* Monitor booking requests.
* Manage patient admissions and discharges.

---

### 🔐 Admin Features

The administrator has access to a dedicated management interface.

Administrators can:

* Log into the system.
* View incoming bed-booking requests.
* Accept booking requests.
* Reject booking requests.
* Manage hospital bed availability.
* Monitor occupied and available beds.
* Update bed records when patients are discharged.

---

## 🔄 Bed Availability Automation

One of the key features of the system is the **automatic management of bed availability**.

### When a booking is accepted

When an administrator accepts a patient's bed request:

```text
Available Beds
      ↓
Booking Accepted
      ↓
Patient Occupies Bed
      ↓
Available Bed Count − 1
```

For example:

```text
Available beds = 10

Patient booking accepted

Available beds = 9
```

### When a patient is discharged

When a patient is discharged:

```text
Patient Discharged
      ↓
Bed Becomes Available
      ↓
Available Bed Count + 1
```

For example:

```text
Available beds = 9

Patient discharged

Available beds = 10
```

This reduces the need for administrators to manually calculate available beds and helps keep the information presented to users up to date.

---

## 🗺️ Google Maps Integration

The system integrates the **Google Maps API** to provide location-based information about hospitals.

Users can:

* View hospital locations on a map.
* Identify where hospitals are located.
* Use the map alongside hospital availability information when deciding where to request a bed.

This combines **hospital availability information with geographical information** in one platform.

---

## 🛠️ Technologies Used

| Technology          | Purpose                                       |
| ------------------- | --------------------------------------------- |
| **PHP**             | Backend development and server-side logic     |
| **MySQL**           | Database management                           |
| **Google Maps API** | Hospital location and map integration         |
| **HTML/CSS**        | Frontend structure and styling                |
| **JavaScript**      | Client-side functionality and map interaction |

---

## 🏗️ System Architecture

The system follows a web-based client-server architecture.

```text
                ┌─────────────────────┐
                │       User          │
                │      / Patient      │
                └──────────┬──────────┘
                           │
                           ▼
                ┌─────────────────────┐
                │   Web Application   │
                │       (PHP)         │
                └──────────┬──────────┘
                           │
             ┌─────────────┴─────────────┐
             │                           │
             ▼                           ▼
    ┌─────────────────┐       ┌──────────────────┐
    │     MySQL       │       │  Google Maps API │
    │    Database     │       │                  │
    └─────────────────┘       └──────────────────┘
             ▲
             │
             │
    ┌────────┴─────────┐
    │ Hospital Admin   │
    │                  │
    │ • Manage Beds    │
    │ • Bookings       │
    │ • Admissions     │
    │ • Discharges     │
    └──────────────────┘
```

---

## 🔄 System Workflow

### Patient Booking Workflow

```text
Patient
   │
   ▼
Search Hospitals
   │
   ▼
Filter by Location / Availability
   │
   ▼
View Hospital Details
   │
   ▼
View Available Beds
   │
   ▼
Request Bed
   │
   ▼
Administrator Reviews Request
   │
   ├───────────────┐
   │               │
   ▼               ▼
 ACCEPT          REJECT
   │
   ▼
Bed Occupied
   │
   ▼
Available Beds Automatically Reduced
```

### Patient Discharge Workflow

```text
Patient Occupies Bed
        │
        ▼
   Patient Discharged
        │
        ▼
Bed Becomes Available
        │
        ▼
Available Beds Automatically Increased
```

---

## 🗄️ Database

The system uses **MySQL** as its relational database management system.

The database stores information required for:

* Hospitals
* Hospital locations
* Bed availability
* Bed/ward types
* Patient booking requests
* Booking status
* Patient admissions
* Patient discharges
* Administrator accounts

The database allows the system to keep hospital and bed availability information centralized and accessible to the application.

---

## 🔑 User Roles

The system primarily involves two categories of users:

### 👨‍⚕️ Administrator

The administrator is responsible for managing the hospital's information and bed availability.

**Responsibilities:**

* Manage hospital information.
* Manage beds.
* Review booking requests.
* Accept/reject requests.
* Monitor admissions.
* Process discharges.
* Maintain accurate bed availability.

### 👤 Patient/User

Patients or members of the public can use the platform to:

* Search for hospitals.
* Check bed availability.
* Locate hospitals.
* Request available beds.
* Request private beds/private wards.

---

## 🚀 Getting Started

### Prerequisites

Before running the project, install:

* PHP
* MySQL
* Apache Server
* XAMPP or another PHP development environment
* A web browser
* Google Maps API key

---

### Installation

#### 1. Clone the repository

```bash
git clone https://github.com/your-username/hospital-bed-system.git
```

#### 2. Move the project into your web server directory

For XAMPP:

```text
C:\xampp\htdocs\
```

Place the project folder inside the `htdocs` directory.

---

#### 3. Start XAMPP

Open XAMPP and start:

* Apache
* MySQL

---

#### 4. Create the database

Open:

```text
http://localhost/phpmyadmin
```

Create a new MySQL database and import the project's SQL database file.

For example:

```text
hospital_beds.sql
```

---

#### 5. Configure the database connection

Update the database configuration in the project's PHP configuration file.

Example:

```php
$host = "localhost";
$username = "root";
$password = "";
$database = "hospital_beds";
```

Make sure the database name matches the database you created.

---

#### 6. Configure Google Maps API

Add your Google Maps API key to the appropriate JavaScript/PHP file.

Example:

```javascript
const API_KEY = "YOUR_GOOGLE_MAPS_API_KEY";
```

**Do not commit your actual API key to GitHub.**

For production, use environment variables or another secure configuration method.

---

#### 7. Run the application

Open your browser and navigate to:

```text
http://localhost/hospital-bed-system/
```

---

## 📂 Suggested Project Structure

```text
hospital-bed-system/
│
├── admin/
│   ├── dashboard.php
│   ├── login.php
│   ├── bookings.php
│   ├── beds.php
│   └── hospitals.php
│
├── user/
│   ├── search.php
│   ├── hospital.php
│   ├── booking.php
│   └── bookings.php
│
├── config/
│   └── database.php
│
├── css/
│   └── style.css
│
├── js/
│   └── script.js
│
├── images/
│
├── database/
│   └── hospital_beds.sql
│
├── index.php
└── README.md
```

*Adjust the structure above to match the actual folders and files in your repository.*

---

## 🔒 Security Considerations

The system should implement appropriate security practices, including:

* Secure administrator authentication.
* Password hashing.
* Input validation.
* SQL injection prevention using prepared statements.
* Session management.
* API key protection.
* Access control for administrative functions.

---

## 📈 Future Improvements

Possible future improvements include:

* 📱 Mobile application.
* 🔔 SMS/email notifications for booking decisions.
* 📍 Distance-based hospital recommendations.
* 🏥 More detailed hospital profiles.
* 📊 Hospital availability dashboards.
* 👨‍⚕️ Separate hospital staff accounts.
* 💳 Online payment integration for private wards.
* 📄 Digital admission documentation.
* 🔐 Two-factor authentication for administrators.
* 📡 Real-time bed availability updates.
* 🧭 Route/directions integration.
* 📊 Analytics and reporting for hospital administrators.

---

## 🎓 Project Purpose

This project was developed as an academic/software development project to demonstrate the application of:

* Web development
* Database management
* Backend programming
* API integration
* CRUD operations
* Authentication and authorization
* Location-based services
* Automated database updates
* Real-world problem solving

The project focuses on applying software engineering concepts to a real-world healthcare accessibility problem.

---

## 👩‍💻 Author

**Flora Kyerewaa Ainooson**

BSc Information Technology
University of Cape Coast, Ghana

---

## 📄 License

This project is intended primarily for educational and demonstration purposes.

If you intend to use or modify this project for production healthcare applications, additional security, privacy, compliance, testing, and regulatory considerations should be addressed.
