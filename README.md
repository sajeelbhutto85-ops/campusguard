# CampusGuard — Campus Lost and Found Item Management System

**Course:** Web Engineering (Semester Project)  
**Instructor:** Mr. Amjad Soomro  

## Overview
CampusGuard is a centralized Laravel web application designed for university students and staff to report lost or found items with photos, search and filter listings, and verify ownership through structured proof questions before item handover.

## Tech Stack & Architecture
- **Backend:** PHP 8.x, Laravel Framework
- **Architecture:** MVC + Service Layer (`ClaimService`) + Form Requests + Policies (`ItemPolicy`)
- **Frontend:** Blade Templates, Tailwind CSS, JavaScript
- **Database:** MySQL (Eloquent ORM & Migrations: `users`, `categories`, `items`, `claims`, `activity_logs`)
- **Testing:** PHPUnit / Pest (45 passing automated feature tests)

## Key Features
- **Authentication & Roles:** Student/Staff (`user`) and Moderator (`admin`) roles with `student_id` and `phone` profile fields.
- **Lost & Found Listings:** Create, edit, and delete item posts with image uploads (`storage/app/public/items`) and authorization policies.
- **Search & Filters:** Filter items by keyword, report type (`lost`/`found`), category, and status (`open`/`claimed`/`resolved`).
- **Ownership Verification Workflow:** Finders set a verification question; claimants submit proof answers; owners or admins approve, reject, or mark claims as disputed via `ClaimService`.
- **Admin Moderation & Audit Trail:** Admin dashboard with system metrics, post moderation, disputed claim resolution, and `activity_logs`.

## Local Setup Instructions
1. Clone the repository and install dependencies:
   ```bash
   git clone <your-repo-url>
   cd campusguard
   composer install
   npm install && npm run build
   ```
2. Configure environment and database:
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```
   Update `.env` with your MySQL credentials (`DB_DATABASE=campusguard`), create the database, and run:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
3. Run the application:
   ```bash
   php artisan serve
   ```

## Default Test Accounts (Password: `password123`)
- **Admin:** `admin@campusguard.edu.pk`
- **Student:** `student@campusguard.edu.pk`
