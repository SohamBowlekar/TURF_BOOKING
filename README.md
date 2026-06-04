# Smart Single Turf Booking System

## Requirements
- PHP 8+ with `php_mongodb.dll` enabled
- MongoDB server running
- Project folder at `D:\turf_booking`

## MongoDB collections required
- `users`
- `turfs`
- `time_slots`
- `bookings`
- `payments`
- `blocked_dates`
- `counters`

## What is required to connect MongoDB
1. MongoDB service must be running.
2. PHP MongoDB extension must be enabled.
3. Database name must be `turf_booking`.
4. Collections above must exist.
5. Indexes and counters should be created by running:
   `mongosh "mongodb://127.0.0.1:27017" "D:/turf_booking/database/mongodb_setup.js"`

## Register and login
- Register creates a real user document in the `users` collection.
- Login works only for users that are registered in MongoDB.
- No demo user account is required.

## Direct run without XAMPP Apache/MySQL
Use PowerShell:
`D:\turf_booking\start-server.ps1`

Or use CMD:
`D:\turf_booking\start-server.bat`

Or run manually:
`C:\xampp\php\php.exe -S 127.0.0.1:8000 -t D:\turf_booking`

Then open:
`http://127.0.0.1:8000`

## First use
1. Run MongoDB.
2. Run the setup script to create collections and indexes.
3. Open the register page.
4. Create a manager or player account.
5. Login using that same registered account.
