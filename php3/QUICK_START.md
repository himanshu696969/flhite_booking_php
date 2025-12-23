# 🚀 Quick Start Guide - SkyWings Flight Management System

## ⚡ 5-Minute Setup

### Step 1: Start XAMPP
```
1. Open XAMPP Control Panel
2. Start Apache & MySQL
```

### Step 2: Create Database
```
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Click "New" → Create database "my_db"
3. Import DATABASE_SETUP.sql:
   - Click on my_db
   - Go to "Import" tab
   - Select DATABASE_SETUP.sql
   - Click "Go"
```

### Step 3: Access the Application
```
URL: http://localhost/php3/
```

---

## 👤 Testing - USER FLOW

### Register New User
1. Click "Sign Up" on login page
2. Enter details and submit
3. Data saved to database

### Login as User
1. Go to `login.html`
2. Enter your credentials
3. Redirected to home page

### Search for Flights
1. Click "✈️ Flights" in navigation
2. Enter search criteria (optional):
   - From city
   - To city
   - Travel date
3. Click "Search" button
4. See all matching flights from database

---

## 👨‍💼 Testing - ADMIN FLOW

### Login as Admin
1. Go to `http://localhost/php3/admin_login.php`
2. Username: **himanshu**
3. Password: **himanshu**

### Add a New Flight
1. Fill the "Add New Flight" form with:
   ```
   Airline: Air India
   From: Delhi
   To: Mumbai
   Date: 2025-12-20
   Departure Time: 10:00
   Arrival Time: 12:30
   Price: 5000
   Total Seats: 180
   ```
2. Click "Add Flight" button
3. ✅ Flight added to database!

### View All Flights
- Scroll down to see the flights table
- Shows all flights with details
- Check statistics at top (Total, Active, Capacity)

### Delete a Flight
- In the flights table, click "🗑️ Delete" button
- Confirm deletion
- Flight removed from database

### Cancel/Activate Flight
- Click "❌ Cancel" to make flight unavailable
- Click "✅ Activate" to make it available again
- Status changes instantly

### Verify Changes
- Open `flights.php` in another browser/tab
- See real-time changes from admin actions
- Admin adds → Users see immediately
- Admin deletes → Users can't find it

---

## 📊 Database Structure

### Users Table
```
Stores user registration data
Columns: id, full_name, email_address, phone_number, age, gender, password, created_at
```

### Flights Table
```
Stores all flight information
Columns: id, airline, departure_city, arrival_city, departure_date, departure_time, 
         arrival_time, price, available_seats, total_seats, status, created_at, updated_at
```

---

## 🔄 Real-Time Sync Example

### Scenario:
1. **User A** opens `flights.php` → Sees 5 flights
2. **Admin** logs in and deletes 1 flight
3. **User A** refreshes `flights.php` → Now sees 4 flights ✅

---

## 🗑️ What Was Removed
- ❌ script.js - Old client-side logic
- ❌ admin.js - Old admin panel JS
- ✅ Replaced with PHP backend & database

---

## 📝 Important Files

| File | Use |
|------|-----|
| **admin_flights.php** | Admin dashboard - manage flights |
| **flights.php** | User page - search & view flights |
| **admin_login.php** | Admin login |
| **login.php** | User login |
| **index.html** | Home page |
| **DATABASE_SETUP.sql** | Database schema |

---

## 🧪 Test Checklist

- [ ] Can register new user
- [ ] Can login as user
- [ ] Can see flights on flights.php
- [ ] Can search flights by city/date
- [ ] Can login as admin (himanshu/himanshu)
- [ ] Can add new flight from admin panel
- [ ] New flight appears in flights.php
- [ ] Can delete flight from admin panel
- [ ] Deleted flight disappears from flights.php
- [ ] Can toggle flight status (active/cancelled)
- [ ] Status changes reflect in user view

---

## 🆘 Troubleshooting

### "Cannot connect to database"
- Check MySQL is running in XAMPP
- Verify database name is "my_db"
- Run DATABASE_SETUP.sql

### "Flights not appearing"
- Check flights table has data in phpMyAdmin
- Verify status = 'active'
- Refresh the page

### "Admin login not working"
- Username: himanshu (exact)
- Password: himanshu (exact)
- Credentials are case-sensitive

### "Changes not appearing"
- Try hard refresh (Ctrl+F5)
- Wait a moment for database sync
- Check if flight status is 'active'

---

## 🎯 Key Features

✅ **Database Persistence** - All data stored permanently in MySQL
✅ **Multi-User Access** - Users see same data across devices
✅ **Admin Control** - Add, edit, delete flights instantly
✅ **Real-Time Updates** - Changes visible immediately
✅ **Search & Filter** - Find flights by city or date
✅ **Status Management** - Activate/cancel flights
✅ **Statistics** - View flight stats at a glance

---

## 🔒 Default Admin Credentials
```
Username: himanshu
Password: himanshu
```
⚠️ Change these in production!

---

Happy Flight Booking! ✈️
