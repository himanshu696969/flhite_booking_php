# SkyWings - Flight Management System (PHP Backend)

## 📋 Project Overview
This is a complete flight management system built with PHP and MySQL. All data is now stored and managed through the PHP backend with a database, replacing client-side JavaScript storage.

## 🗂️ Project Structure

### Core Files
- **index.html** - Home page with service cards (updated - removed JS dependencies)
- **login.html/login.php** - User login system
- **sign.html/sign.php** - User registration system
- **admin_login.php** - Admin panel login
- **logout.php** - User logout
- **admin_logout.php** - Admin logout

### New Flight Management System
- **flights.php** - Main page to view and search available flights (users)
- **admin_flights.php** - Admin panel to manage flights (add, delete, update status)
- **db.php** - Database connection file

### Database
- **DATABASE_SETUP.sql** - Complete database schema with new flights table
- **my_db.sql** - Alternative database setup file

### Removed Files
- ❌ **script.js** - Deleted (client-side flight logic)
- ❌ **admin.js** - Deleted (admin panel logic)

## 🛠️ Installation & Setup

### 1. Create Database
Run the SQL setup file in phpMyAdmin:
```sql
-- Run DATABASE_SETUP.sql or my_db.sql to create tables
```

### 2. Database Tables Created
```
- user: Stores user registration data
- flights: Stores all flight information
```

### 3. File Placement
All files should be in: `C:\xampp\htdocs\php3\`

## 👤 Admin Access
- **Username**: himanshu
- **Password**: himanshu
- **Access URL**: `admin_login.php`

## ✈️ Features

### User Features (flights.php)
✅ View all available flights
✅ Search flights by:
  - Departure city
  - Arrival city
  - Travel date
✅ See flight details:
  - Airline name
  - Departure & arrival times
  - Price
  - Available seats
  - Flight date

### Admin Features (admin_flights.php)
✅ View all flights in a table
✅ Add new flights with:
  - Airline name
  - Cities (departure & arrival)
  - Date & time
  - Price
  - Total seats
✅ Delete flights
✅ Update flight status (active/cancelled)
✅ View statistics:
  - Total flights
  - Active flights
  - Total capacity

## 🗄️ Flights Table Schema

```sql
CREATE TABLE flights (
  id INT PRIMARY KEY AUTO_INCREMENT,
  airline VARCHAR(100) NOT NULL,
  departure_city VARCHAR(100) NOT NULL,
  arrival_city VARCHAR(100) NOT NULL,
  departure_date DATE NOT NULL,
  departure_time TIME NOT NULL,
  arrival_time TIME NOT NULL,
  price INT NOT NULL,
  available_seats INT NOT NULL,
  total_seats INT NOT NULL,
  status ENUM('active', 'cancelled') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

## 📊 How It Works

### Adding Flights (Admin)
1. Login as admin at `admin_login.php`
2. Redirected to `admin_flights.php`
3. Fill the form with flight details
4. Click "Add Flight" button
5. Flight is saved to database
6. Changes visible immediately in the flights list

### Viewing Flights (Users)
1. Click "Flights" on home page
2. Redirected to `flights.php`
3. Flights loaded from database
4. Can search by city or date
5. All changes by admin appear instantly

### Deleting Flights (Admin)
1. In admin panel, click "Delete" button on any flight
2. Flight removed from database
3. Automatically removed from user view

### Changing Flight Status (Admin)
1. In admin panel, click "Cancel" or "Activate" button
2. Flight status updated in database
3. Cancelled flights won't appear in user searches

## 🔄 Data Flow

```
User Search Request
        ↓
flights.php (reads from database)
        ↓
SQL Query: SELECT * FROM flights WHERE status='active'
        ↓
MySQL Database
        ↓
Results displayed to user

Admin Action (Add/Delete/Update)
        ↓
admin_flights.php (processes form)
        ↓
SQL Query: INSERT/UPDATE/DELETE
        ↓
MySQL Database
        ↓
Changes reflected in user view immediately
```

## 🚀 Key Changes from Previous Version

| Feature | Before (JavaScript) | Now (PHP) |
|---------|-------------------|----------|
| Data Storage | localStorage (browser) | MySQL Database |
| Admin Panel | admin.html + admin.js | admin_flights.php |
| Flight Display | script.js manipulation | flights.php backend |
| Data Persistence | Lost on browser clear | Permanent in database |
| Multi-user Access | Individual per browser | Shared across users |
| Admin Changes | Only in local storage | Synced to database |

## 🔐 Security Notes
- Passwords use mysqli_real_escape_string for SQL injection prevention
- Admin credentials hardcoded (for demo - use hashing in production)
- Session management for authenticated access

## 📝 Admin Example Usage

### Add a Flight
```
Airline: Air India
From: Delhi
To: Mumbai
Date: 2025-12-20
Departure: 10:00
Arrival: 12:30
Price: 5000
Seats: 180
```

### View Live Updates
- Admin adds flight → Instantly visible in flights.php
- Admin deletes flight → Removed from all user searches
- Admin cancels flight → Hidden from available options

## 🔗 Navigation
- Home: `index.html`
- Search Flights: `flights.php` (linked from home)
- Admin Panel: `admin_login.php`
- User Login: `login.html`
- User Signup: `sign.html`

## ✨ Files Summary

| File | Purpose | Type |
|------|---------|------|
| flights.php | User flight search & view | PHP Backend |
| admin_flights.php | Admin flight management | PHP Backend |
| admin_login.php | Admin authentication | PHP Backend |
| admin_logout.php | Admin session destroy | PHP Backend |
| logout.php | User session destroy | PHP Backend |
| index.html | Home page (updated) | Frontend |
| db.php | Database connection | PHP Backend |
| DATABASE_SETUP.sql | Schema creation | SQL |

## 📞 Support
For database issues, ensure:
- XAMPP MySQL is running
- Database name is: `my_db`
- All tables created from DATABASE_SETUP.sql
