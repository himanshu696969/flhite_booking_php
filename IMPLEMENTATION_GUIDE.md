# 🎯 IMPLEMENTATION GUIDE - DATABASE-DRIVEN FLIGHT SYSTEM

## 📊 Complete System Overview

```
┌─────────────────────────────────────────────────────────────┐
│              SkyWings Flight Management System              │
│                (PHP + MySQL Backend)                        │
└─────────────────────────────────────────────────────────────┘

LAYER 1: USER INTERFACE (Frontend)
┌─────────────────────────────────────────────────────────────┐
│ index.html          │  flights.php      │  login.html       │
│ (Home Page)         │ (Flight Search)   │ (User Login)      │
│ - No JS             │ - Reads Database  │ - Via login.php   │
│ - Linked to flights │ - Displays Data   │ - Create Session  │
│ - Clean & Simple    │ - Filter Search   │ - Redirect Home   │
└─────────────────────────────────────────────────────────────┘

LAYER 2: BUSINESS LOGIC (Backend PHP)
┌─────────────────────────────────────────────────────────────┐
│ admin_flights.php   │  flights.php    │  login.php         │
│ (Admin Panel)       │ (User View)     │ (Auth Handler)     │
│ - Add Flights       │ - Query Flights │ - Verify Creds     │
│ - Delete Flights    │ - Filter Data   │ - Set Session      │
│ - Update Status     │ - Display List  │ - DB Query         │
│ - View Stats        │                 │                    │
└─────────────────────────────────────────────────────────────┘

LAYER 3: DATA STORAGE (Backend Database)
┌─────────────────────────────────────────────────────────────┐
│              MySQL Database: my_db                           │
│                                                               │
│  ┌──────────────────┐          ┌──────────────────┐        │
│  │  users TABLE     │          │  flights TABLE   │        │
│  │ ──────────────── │          │ ──────────────── │        │
│  │ id               │          │ id               │        │
│  │ full_name        │          │ airline          │        │
│  │ email_address    │          │ departure_city   │        │
│  │ phone_number     │          │ arrival_city     │        │
│  │ age              │          │ departure_date   │        │
│  │ gender           │          │ departure_time   │        │
│  │ password         │          │ arrival_time     │        │
│  │ created_at       │          │ price            │        │
│  └──────────────────┘          │ available_seats  │        │
│                                │ total_seats      │        │
│                                │ status (active/  │        │
│                                │  cancelled)      │        │
│                                │ created_at       │        │
│                                │ updated_at       │        │
│                                └──────────────────┘        │
└─────────────────────────────────────────────────────────────┘
```

---

## 🔄 REQUEST & RESPONSE FLOW

### USER SEARCHES FOR FLIGHTS
```
User Action: Opens flights.php
         │
         ▼
flights.php executes:
  SELECT * FROM flights WHERE status='active' 
              AND departure_city LIKE '$from'
              AND arrival_city LIKE '$to'
              AND departure_date = '$date'
         │
         ▼
MySQL Database:
  Executes query
  Returns matching rows
         │
         ▼
PHP processes results
  Loop through flights
  Build HTML output
         │
         ▼
Browser displays:
  List of available flights
  All details from database
```

### ADMIN ADDS FLIGHT
```
Admin Action: Fills form + clicks "Add Flight"
         │
         ▼
admin_flights.php receives POST with:
  ✓ airline
  ✓ departure_city
  ✓ arrival_city
  ✓ departure_date
  ✓ departure_time
  ✓ arrival_time
  ✓ price
  ✓ total_seats
         │
         ▼
PHP executes:
  INSERT INTO flights 
    (airline, departure_city, arrival_city, ...)
  VALUES ('Air India', 'Delhi', 'Mumbai', ...)
         │
         ▼
Database inserts row
  Returns success/error
         │
         ▼
PHP:
  ✅ Display success message
  ✅ Refresh flights table
  ✅ Show updated statistics
         │
         ▼
User IMMEDIATELY sees:
  ✅ New flight in admin table
  ✅ Users see it in flights.php (if page refreshed)
```

### ADMIN DELETES FLIGHT
```
Admin Action: Clicks "Delete" on flight #5
         │
         ▼
Confirmation prompt appears
         │
         ▼
If confirmed:
  admin_flights.php executes:
    DELETE FROM flights WHERE id = 5
         │
         ▼
Database:
  Removes row
  Returns success
         │
         ▼
PHP:
  ✅ Shows "Flight deleted!"
  ✅ Reloads flights table
         │
         ▼
Result:
  ❌ Flight gone from admin panel
  ❌ Flight hidden from users (not in query)
```

---

## 📱 USER JOURNEY

```
START
  │
  ├─→ index.html (Home Page)
  │   │ "Click Flights"
  │   └─→ flights.php (Search Interface)
  │       │ Optional: Enter search criteria
  │       │ Click: Search
  │       │ Results loaded from DATABASE
  │       └─→ View Flights (Refreshable, Real-time)
  │
  └─→ login.html → login.php
      Authenticate User
      Set Session
      Redirect to home
```

---

## 👨‍💼 ADMIN JOURNEY

```
START
  │
  ├─→ admin_login.php
  │   Username: himanshu
  │   Password: himanshu
  │   Verify in code
  │   Set Session
  │   Redirect
  │
  └─→ admin_flights.php
      Dashboard with:
      │
      ├─ Add Flight Form
      │  │ Fill details
      │  │ Submit
      │  └─ INSERT to flights table
      │
      ├─ Flights Table (View All)
      │  │ Shows every flight
      │  │ Real database query
      │  └─ Refresh for live updates
      │
      └─ Actions (Per Flight)
         ├─ Delete
         │  └─ DELETE from database
         │
         ├─ Cancel/Activate
         │  └─ UPDATE status column
         │
         └─ View Details
            └─ Display all flight info
```

---

## 🗄️ SQL OPERATIONS

### Query 1: Get All Active Flights
```sql
SELECT * FROM flights 
WHERE status='active' 
ORDER BY departure_date ASC, departure_time ASC;
```
**Used in**: flights.php (user view)

### Query 2: Add New Flight
```sql
INSERT INTO flights 
(airline, departure_city, arrival_city, departure_date, 
 departure_time, arrival_time, price, available_seats, total_seats)
VALUES ('Air India', 'Delhi', 'Mumbai', '2025-12-20', 
        '10:00', '12:30', 5000, 180, 180);
```
**Used in**: admin_flights.php (add flight)

### Query 3: Delete Flight
```sql
DELETE FROM flights WHERE id = 1;
```
**Used in**: admin_flights.php (delete action)

### Query 4: Update Status
```sql
UPDATE flights SET status = 'cancelled' WHERE id = 1;
```
**Used in**: admin_flights.php (toggle active/cancelled)

### Query 5: Search Flights
```sql
SELECT * FROM flights 
WHERE status='active'
AND departure_city LIKE '%Delhi%'
AND arrival_city LIKE '%Mumbai%'
AND departure_date = '2025-12-20';
```
**Used in**: flights.php (search functionality)

---

## 📊 DATA EXAMPLES

### Sample Flight Data in Database
```
ID | Airline    | From    | To      | Date       | Depart | Price | Seats
1  | Air India  | Delhi   | Mumbai  | 2025-12-20 | 10:00  | 5000  | 180
2  | Indigo     | Delhi   | Goa     | 2025-12-20 | 14:30  | 4500  | 150
3  | SpiceJet   | Mumbai  | Delhi   | 2025-12-21 | 06:00  | 4800  | 160
4  | GoAir      | Delhi   | Mumbai  | 2025-12-21 | 16:45  | 5200  | 175
```

### Admin adds new flight:
```
INSERT INTO flights VALUES (
  NULL,                    // auto-increment
  'Air Asia',              // airline
  'Bangalore',             // departure_city
  'Hyderabad',            // arrival_city
  '2025-12-22',          // departure_date
  '08:00',               // departure_time
  '09:30',               // arrival_time
  4200,                  // price
  180,                   // available_seats
  180,                   // total_seats
  'active',              // status
  NOW(),                 // created_at
  NOW()                  // updated_at
);
```

### User searches - flights.php queries:
```
Search: From='Delhi' To='Mumbai' Date='2025-12-20'

SELECT * FROM flights 
WHERE status='active'
AND departure_city LIKE '%Delhi%'
AND arrival_city LIKE '%Mumbai%'
AND departure_date = '2025-12-20';

Results:
ID 1: Air India  10:00-12:30  ₹5000
```

---

## 🔐 SECURITY FLOW

```
User Input
    ↓
Escaping: mysqli_real_escape_string()
    ↓
SQL Injection Protection ✅
    ↓
Query Execution
    ↓
Database Response
    ↓
Output: htmlspecialchars()
    ↓
XSS Protection ✅
    ↓
Browser Display (Safe)
```

---

## 📁 FILE DEPENDENCY TREE

```
index.html (Home)
├── styles.css (Styling)
├── flights.php (Link)
├── login.html (Link)
└── logout.php (Link)

flights.php (User Flight View)
├── db.php (Database connection)
├── styles.css (Styling)
├── DATABASE (Query: SELECT flights WHERE status='active')
└── Optional: Search filters

admin_flights.php (Admin Dashboard)
├── Session check (admin_logged_in)
├── db.php (Database connection)
├── POST processing:
│   ├── action='add' → INSERT
│   ├── action='delete' → DELETE
│   └── action='update_status' → UPDATE
├── styles.css (Styling)
└── DATABASE (Query: SELECT all flights)

admin_login.php
├── POST verification
├── Session creation
└── Redirect to admin_flights.php

login.php
├── POST verification
├── Database query (SELECT from users)
├── Session creation
└── Redirect to index.html

logout.php
├── Session destroy
└── Redirect to login.html

admin_logout.php
├── Session destroy
└── Redirect to admin_login.php
```

---

## 🧪 TESTING ENDPOINTS

### User Functions
- [ ] `index.html` - Loads home page (no JS errors)
- [ ] `flights.php` - Shows all flights from DB
- [ ] `flights.php?from=Delhi` - Filters correctly
- [ ] `login.html` → `login.php` - Authenticates user
- [ ] `logout.php` - Destroys session

### Admin Functions
- [ ] `admin_login.php` - Authenticates admin
- [ ] `admin_flights.php` - Shows dashboard (if logged in)
- [ ] `admin_flights.php` (POST with action=add) - Adds flight
- [ ] `admin_flights.php` (POST with action=delete) - Deletes flight
- [ ] `admin_flights.php` (POST with action=update_status) - Updates status
- [ ] `admin_logout.php` - Destroys admin session

### Database Functions
- [ ] `flights` table exists with all columns
- [ ] Can insert flight without errors
- [ ] Can select flights by status
- [ ] Can delete flight by ID
- [ ] Can update flight status

### Integration Tests
- [ ] Admin adds flight → Visible in flights.php
- [ ] Admin deletes flight → Hidden from flights.php
- [ ] Admin cancels flight → Not in search results
- [ ] User searches → Gets filtered results from DB
- [ ] User refreshes → Same results (persistent data)

---

## 📈 SCALABILITY

### Current Capacity
- Unlimited flights (limited by disk space)
- Unlimited users
- Real-time queries
- Multi-user support

### Optimization Tips
- Add indexes on: `status`, `departure_date`, `departure_city`
- Cache flight searches (Redis)
- Pagination for large result sets
- Use prepared statements (production)

---

## 🎯 NEXT STEPS (Optional Enhancements)

1. **Booking System**
   - Create `bookings` table
   - Link to flights & users
   - Manage seat availability

2. **Payment Integration**
   - Add payment gateway
   - Process transactions
   - Store booking details

3. **Email Notifications**
   - Send confirmation emails
   - Booking updates
   - Admin alerts

4. **Advanced Search**
   - Date range
   - Price filters
   - Airline filters
   - Layover options

5. **Security Enhancements**
   - Use prepared statements
   - Hash passwords (bcrypt)
   - CSRF tokens
   - Rate limiting

---

**Status**: ✅ Complete & Functional
**Date**: November 18, 2025
