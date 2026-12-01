# HireSwipe — Phase 1

Responsive swipe-style recruitment platform for employers and job seekers.

## Stack
- PHP 8+
- MySQL/MariaDB
- HTML5
- CSS3
- Vanilla JavaScript
- XAMPP/Apache

## Phase 1 implementation order
1. Database + authentication + role selection
2. Employer/job-seeker setup
3. Jobs/candidates + accept/reject
4. Applications/invitations/search
5. Interviews/notifications/profile/role switching
6. Plans, polish, testing and documentation

## Setup
1. Copy the project into `xampp/htdocs/HireSwipe`.
2. Start Apache and MySQL in XAMPP.
3. Create a MySQL database named `hireswipe`.
4. Import `database/schema.sql`, then `database/reference_data.sql`, then `database/sample_data.sql`.
5. Configure `config/database.php`.
6. Open `http://localhost/HireSwipe/public/`.

## Security
Passwords use `password_hash()`/`password_verify()`. Database access uses PDO prepared statements. Secrets must be kept outside version control.

## Phase 1 boundaries
No online payments, chat, built-in video calling, native mobile app, admin panel, analytics dashboard, Facebook login, or multilingual support.

## Step 3 — Job Seeker Setup Wizard

Implemented in `public/job-seeker-setup.php` based on the client requirements.

Required steps, in order:
1. Name
2. Age
3. Location (address + map pin + latitude/longitude)
4. Nationality
5. Qualification
6. Tickets (1–5, optional PDF per ticket)
7. Experience (whole years; must be less than age)
8. Expected salary
9. Employment type (Full time / Half time / Casual)
10. Industries (one or more)
11. Profile picture (JPG/PNG, square processed, max 1 MB)
12. CV (PDF, max 5 MB)

The final step stores the profile, selected industries and tickets using prepared PDO statements and sends the user to Job Seeker Home. The CV's original filename and stored path are retained.

## Step 4 — Job Management + Job/Candidate Cards

Implemented:
- Employer Post Job form with company name read-only from employer profile.
- Job title, employment type, experience, expected salary, job location, map coordinates, job type, workplace type and description.
- Job creation success message: `Job created successfully!`
- Employer job list with Edit and Delete actions.
- Edit page heading: `Edit Job Details` and update action.
- Update success message: `Job updated successfully!`
- Delete confirmation: `Are you sure you want to delete this job?`
- Soft deletion using `is_deleted` + `deleted_at`; job history remains in the database.
- Job seeker Home showing one active job at a time.
- Job seeker Interested / Not Interested actions.
- Rejected jobs are stored in `job_rejections` and excluded from future cards.
- Applied jobs are also excluded from Home cards.
- Employer Home showing one candidate at a time.
- Candidate Reject is persisted in `candidate_rejections` and excluded from future cards.
- Employer Accept records employer interest for the selected active job in `interests`.

The employer Home includes a small active-job selector because the database interest record is job-specific while one employer can post multiple jobs. This keeps the implementation aligned with the Phase 1 data model without introducing a larger matching system prematurely.


## Step 5 — Apply, Invitations and Employer Search

Implemented the Phase 1 Step 5 requirements from the client document:
- Job seeker Apply page with Invited / Applied / More jobs for you tabs.
- Invitation accept/decline with the required client messages.
- Job applications with duplicate protection.
- Paginated job/application/invitation lists (10 per page).
- Debounced keyword search for jobs and employer applicants/people.
- Employer Search page with People / Job / Invited / Applied sections.
- Employer candidate invitation with job selection and duplicate protection.
- Employer Applied section with Show interest action.
- Invitation notification record for the job seeker.
- Updated role navigation to expose Apply and Search.

Run this step after importing the existing database schema. No framework or additional package is required.

## Step 6 — Interviews and Automatic Matching

Implemented the Phase 1 interview requirements:
- Interview page for both employer and job seeker roles.
- Mutual-interest matching: when the employer and job seeker have both shown interest for the same job, an interview is created automatically.
- Accepted-invitation matching: accepting an employer invitation creates an interview automatically.
- External Jitsi Meet room URL generated and stored for every interview.
- Interview records are unique per employer + job seeker + job.
- Interview page shows the other party, job title, interview source, status and `Join / Open video call`.
- Interview notifications are created for both sides when an interview is scheduled.
- Existing duplicate interview records are reused instead of creating another room.
- Employer Home and Job Seeker Home now expose the Interview navigation item.

The client requirements explicitly keep built-in video calling out of Phase 1; HireSwipe therefore stores and opens an external video-call URL.

## Step 7 — Profile, Notifications, Role Switching and Plans
- `profile.php` — role-aware profile summary and account actions.
- `edit-profile.php` — edit employer/job seeker setup fields, industries, tickets, picture and CV.
- `notifications.php` — role-aware in-app notification list.
- `notification-settings.php` — persistent notification preferences.
- `switch-role.php` — switch between employer and job seeker or start the missing profile setup.
- `plans.php` — Monthly, Quarterly and Yearly plan selection; no payment gateway in Phase 1.

The implementation keeps the Phase 1 scope non-overengineered: PHP sessions, PDO/MySQL, vanilla HTML/CSS/JS and existing database tables are used.


## Step 8 — Final QA, Polish and Demo Readiness

Completed final integration hardening for the Phase 1 demo:
- Fixed profile/CV update upload configuration so CV replacement uses the configured 5 MB limit.
- Fixed uploaded profile pictures, company logos, CVs and ticket PDFs to be stored under `public/uploads`, matching the paths rendered by the web application.
- Added working demo users, employer profile, job seeker profile, industries, tickets, two sample jobs, notification settings and free-trial subscriptions to `database/sample_data.sql`.
- Added `docs/USER_GUIDE.md` with setup, demo credentials and the employer/job-seeker acceptance flows.
- Hardened plan date calculation by computing the subscription end date in PHP before inserting it.
- Re-ran PHP syntax validation across the application after the final changes.

### Demo credentials
- Employer: `employer.demo@hireswipe.test` / `Password@123`
- Job seeker: `seeker.demo@hireswipe.test` / `Password@123`

### Final run order
1. Import `database/schema.sql`.
2. Import `database/reference_data.sql`.
3. Import `database/sample_data.sql`.
4. Configure `config/database.php` for the local MySQL instance.
5. Start Apache and MySQL.
6. Open `http://localhost/HireSwipe/public/`.
7. Follow `docs/USER_GUIDE.md` for the two demo journeys.


## Phase 1 Compliance Completion

This build includes the Phase 1 phone OTP verification flow. Because the client has not selected an SMS provider yet, local/test mode displays the generated OTP on the verification screen. The production integration point is `public/verify-otp.php`.

Company preferences are stored in normalized `company_preferences` and `job_seeker_company_preferences` tables and can be selected from Edit Profile.

### Final acceptance walkthrough
1. Register a new account.
2. Verify the displayed test OTP.
3. Choose Employer or Job Seeker.
4. Complete the corresponding wizard.
5. Employer: create a job, open Search → People, select a job, invite a candidate.
6. Job seeker: Apply → Invited → Accept; verify the interview appears.
7. Job seeker: Home → Interested; employer: Home → Accept for the same job; verify mutual-match interview.
8. Verify notifications, profile editing, notification settings persistence, role switching and plans.
9. Confirm rejected jobs/candidates do not return and duplicate applications/invitations are blocked.

### Phase 1 boundaries
No real payment gateway, built-in video engine, chat, Facebook login, email/SMS reminder service, calendar scheduling, admin panel, analytics dashboard, AI recommendation, distance ranking, or multilingual layer is included because these are outside Phase 1 or explicitly excluded by the client requirements.
