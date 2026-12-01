# 💼 HireSwipe

### Efficient Recruitment Processes

> **HireSwipe** is a swipe-style job matching platform that connects **employers** and **job seekers** through a simple, fast, and intuitive recruitment experience.

Instead of scrolling through endless job listings or reviewing large numbers of CVs, HireSwipe lets users browse **one job or candidate at a time**, express interest or reject, and move toward an interview when both sides are interested.

---

## 🌟 Overview

HireSwipe is a **Phase 1 responsive web application** designed to simplify the recruitment process for both sides of the hiring journey.

### 👨‍💼 Employers can

- Create and manage a company profile
- Post, edit, and delete jobs
- Browse candidates one at a time
- Accept or reject candidates
- Search candidates
- Invite candidates to specific jobs
- View job applicants
- Show interest in applicants
- Manage interviews
- Open external video-call links
- Manage notifications and profile settings

### 👨‍🎓 Job Seekers can

- Create a professional job-seeker profile
- Upload a profile picture and CV
- Add qualifications, experience, salary expectations, and preferences
- Browse jobs one at a time
- Show interest or reject jobs
- Apply for jobs
- Accept or decline employer invitations
- View interviews
- Open external video-call links
- Manage notifications and profile settings

### 🔄 One Account — Two Roles

A single account can have both an **Employer** and **Job Seeker** profile.

Users can switch between their roles without creating separate accounts or signing out.

---

## 🎯 Project Goals

HireSwipe aims to:

- Make recruitment faster and simpler
- Reduce unnecessary back-and-forth between employers and candidates
- Provide an intuitive card-based matching experience
- Help employers discover suitable candidates quickly
- Help job seekers discover relevant opportunities
- Create interviews when mutual interest is established
- Provide a responsive experience across mobile and desktop devices

The product tagline defined in the client requirements is:

> **“Efficient recruitment processes”.**

---

# ✨ Key Features

## 🔐 Authentication & Account Management

- User registration
- Email and password login
- Password confirmation
- Secure password hashing
- Session-based authentication
- Sign out
- Role selection
- Role switching
- Test OTP / phone verification flow
- Clear validation and error messages

---

## 👤 Job Seeker Profile

Job seekers can create a profile containing:

- Name
- Age
- Location
- Nationality
- Qualification
- Tickets / certificates
- Experience
- Expected salary
- Employment type
- Industries
- Company preferences
- Profile picture
- CV

### Profile Validation

The system validates important profile information, including:

- Valid email format
- Valid phone number
- Matching passwords
- Valid age
- Experience must be **less than age**
- Required ticket information
- Image file limits
- PDF CV validation

---

## 🏢 Employer Profile

Employers can configure their company profile through a step-by-step setup process.

### Employer Setup

1. Company Name
2. Location
3. Industry
4. Position
5. Employment Type
6. Salary
7. Job Detail
8. Company Logo

Employer location stores:

- Address
- Latitude
- Longitude

---

# 💼 Job Management

Employers can create and manage multiple job postings.

### Job Information

Each job can contain:

- Job Title
- Employment Type
- Experience Required
- Expected Salary
- Job Location
- Map Location
- Job Type
- Workplace Type
- Job Description

### Job Actions

- ➕ Create Job
- ✏️ Edit Job
- 🗑️ Delete Job
- 👀 View Job Details

Deleted jobs use **soft deletion**, meaning the job is hidden from active listings while its historical information can remain available for existing records.

---

# 🔥 Swipe-Style Matching

HireSwipe provides a simplified matching experience.

### Job Seeker Flow

```text
View Job
   │
   ├── Interested → Continue
   │
   └── Reject → Job will not return
```

### Employer Flow

```text
View Candidate
   │
   ├── Accept → Interest recorded
   │
   └── Reject → Candidate will not return
```

The web implementation provides clearly labelled **Accept** and **Reject** actions. Drag-to-swipe animation is considered an optional enhancement in the requirements.

---

# 🤝 Mutual Interest → Interview

One of the core HireSwipe workflows is mutual matching.

```text
Employer Interested
        │
        ▼
Candidate Interested
        │
        ▼
   Mutual Interest
        │
        ▼
 Interview Created
        │
        ▼
 External Video Call
```

An interview can also be created when an employer invites a candidate and the candidate accepts the invitation.

The system generates an external meeting link, such as a Jitsi Meet room URL.

> HireSwipe Phase 1 does **not** provide built-in video calling.

---

# 📩 Applications & Invitations

## Job Seeker — Apply

Job seekers have three main categories:

- **Invited**
- **Applied**
- **More Jobs for You**

Users can:

- Apply to jobs
- Search jobs
- Accept invitations
- Decline invitations
- View previously applied jobs
- Browse additional jobs

Duplicate applications and invitations are prevented.

---

## Employer — Search

Employers have four search categories:

- **People**
- **Job**
- **Invited**
- **Applied**

### People

Employers can:

- Browse candidates
- Search candidates by name
- Invite candidates

### Job

Employers can:

- View their jobs
- Edit jobs
- Delete jobs

### Invited

Employers can see invitation status:

- Pending
- Accepted
- Declined

### Applied

Employers can:

- View applicants
- See the job they applied for
- Show interest in applicants

---

# 📅 Interviews

Both employers and job seekers can access their interview list.

Each interview can show:

- Other person's profile / company
- Job
- Interview information
- External video-call link
- Join / Open action

If there are no interviews:

```text
No data found
```

---

# 🔔 Notifications

HireSwipe includes an in-app notification system.

Users can access notifications through the notification bell.

Notifications can cover events such as:

- New match
- New invitation
- New applicant
- Interview scheduled

Users can also configure notification preferences from their profile.

Notification settings are persisted so they remain after signing out and signing back in.

---

# 👤 Profile & Settings

The Profile section provides access to:

- Edit Profile
- Notification Settings
- Update Plan
- Switch User
- Sign Out

Users can update:

- Profile picture / company logo
- Basic profile information
- Job preferences
- CV
- Notification preferences

---

# 💳 Subscription Plans

HireSwipe includes a subscription-plan interface for Phase 1.

### Available Plans

- Monthly
- Quarterly
- Yearly

Every new user can receive a **14-day free trial**.

> ⚠️ Phase 1 does **not** process real online payments.

Plan prices are configurable and are subject to final client confirmation.

---

# 🛠️ Technology Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8+ |
| Database | MySQL / MariaDB |
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Server | Apache |
| Local Environment | XAMPP |
| Authentication | PHP Sessions |
| Password Security | `password_hash()` / `password_verify()` |
| Database Access | PDO Prepared Statements |
| Video Meetings | External meeting links |
| Development | Git / GitHub |

The client requirements specifically call for PHP 8+, MySQL/MariaDB, HTML, CSS and JavaScript, with compatibility with a standard local environment such as XAMPP.

---

# 📁 Project Structure

A simplified project structure is:

```text
HireSwipe/
│
├── config/
│   └── database.php
│
├── public/
│   ├── index.php
│   ├── login.php
│   ├── register.php
│   ├── dashboard.php
│   │
│   ├── employer-home.php
│   ├── post-job.php
│   ├── edit-job.php
│   ├── delete-job.php
│   ├── employer-search.php
│   │
│   ├── seeker-home.php
│   ├── apply.php
│   │
│   ├── interview.php
│   ├── notifications.php
│   ├── notification-settings.php
│   ├── profile.php
│   ├── edit-profile.php
│   ├── plans.php
│   └── switch-role.php
│
├── uploads/
│   ├── profiles/
│   ├── logos/
│   ├── cvs/
│   └── tickets/
│
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
│
├── database/
│   └── hireswipe.sql
│
├── README.md
└── .gitignore
```

> The exact directory structure may vary slightly depending on the current implementation.

---

# 🚀 Getting Started

## Prerequisites

Make sure the following are installed:

- **XAMPP**
- Apache
- MySQL / MariaDB
- PHP 8+
- Git
- Modern web browser

---

## 1️⃣ Clone the Repository

```bash
git clone https://github.com/HarshalLathiya/HireSwipe.git
```

Move into the project directory:

```bash
cd HireSwipe
```

---

## 2️⃣ Place the Project in XAMPP

Copy the project into:

```text
C:\xampp\htdocs\
```

For example:

```text
C:\xampp\htdocs\HireSwipe
```

---

## 3️⃣ Start XAMPP

Open the **XAMPP Control Panel** and start:

```text
Apache
MySQL
```

Both services should be running before launching the application.

---

# 🗄️ Database Setup

## 4️⃣ Create the Database

Open:

```text
http://localhost/phpmyadmin
```

Create a database, for example:

```text
hireswipe
```

---

## 5️⃣ Import the SQL File

Import:

```text
database/hireswipe.sql
```

through phpMyAdmin.

The SQL file contains the database structure, reference data and sample data required for testing.

The client requirements explicitly require a database script containing the table structure, reference lists, and sample users, jobs and candidates.

---

# ⚙️ Database Configuration

Update the database configuration according to your local XAMPP environment.

Example:

```php
$host = 'localhost';
$dbname = 'hireswipe';
$username = 'root';
$password = '';
```

> Do not commit real production passwords, API keys or secret credentials to Git.

---

# 🌐 Run the Application

After Apache and MySQL are running, open:

```text
http://localhost/HireSwipe/public/
```

or the appropriate entry point configured for your local project.

---

# 🧪 Testing the Application

The recommended testing flow is to verify both major user journeys.

## 👨‍💼 Employer Journey

```text
Register
   ↓
Choose Employer
   ↓
Complete Company Setup
   ↓
Create Job
   ↓
Browse Candidates
   ↓
Accept / Reject Candidate
   ↓
Invite Candidate
   ↓
View Applicant
   ↓
Mutual Interest / Invitation Accepted
   ↓
Interview
   ↓
Open Video Link
```

---

## 👨‍🎓 Job Seeker Journey

```text
Register
   ↓
Choose Job Seeker
   ↓
Complete Profile
   ↓
Upload Profile Picture + CV
   ↓
Browse Jobs
   ↓
Accept / Reject
   ↓
Apply
   ↓
Receive Invitation
   ↓
Accept / Decline
   ↓
Interview
   ↓
Open Video Link
```

---

# 🔐 Security

HireSwipe follows the core security requirements defined for Phase 1.

### Authentication

Passwords are stored using secure hashing rather than plain text.

```php
password_hash($password, PASSWORD_DEFAULT);
```

Password verification uses:

```php
password_verify($password, $hash);
```

### Database Security

Database operations use **PDO prepared statements** to reduce SQL injection risks.

### Application Security

The application includes protection considerations for:

- SQL Injection
- Cross-Site Scripting (XSS)
- CSRF
- Unauthorized data access / IDOR
- Session security
- Unsafe file uploads

### File Upload Validation

Uploads are validated by:

- File type
- File size
- Safe generated file names
- Server-side validation

Phase 1 requirements specify:

```text
Profile / Logo → Maximum 1 MB
CV             → PDF, Maximum 5 MB
```



---

# 📱 Responsive Design

HireSwipe follows a **mobile-first responsive approach**.

The application is designed to work on:

```text
📱 Mobile
│
├── ~360px phone width
│
├── Tablet
│
└── 💻 Laptop / Desktop
```

All major user journeys should remain usable on phone-sized screens as required by the client specification.

---

# 📋 Phase 1 Scope

HireSwipe Phase 1 includes:

- ✅ Account creation
- ✅ Sign in / Sign out
- ✅ Employer role
- ✅ Job seeker role
- ✅ Role switching
- ✅ Employer setup
- ✅ Job seeker setup
- ✅ Profile picture / company logo
- ✅ CV upload
- ✅ Ticket / certificate information
- ✅ Job creation
- ✅ Job editing
- ✅ Job deletion
- ✅ Job browsing
- ✅ Candidate browsing
- ✅ Accept / Reject
- ✅ Applications
- ✅ Invitations
- ✅ Employer search
- ✅ Candidate matching
- ✅ Interviews
- ✅ External video-call links
- ✅ Notifications
- ✅ Notification settings
- ✅ Profile editing
- ✅ Subscription plan screen
- ✅ Responsive web experience

---

# 🚫 Out of Scope

The following are intentionally outside the Phase 1 scope:

- ❌ Online payment processing
- ❌ Invoicing
- ❌ Built-in video calling
- ❌ Employer ↔ job seeker chat
- ❌ Facebook login
- ❌ Non-English languages
- ❌ Native mobile application
- ❌ Admin panel
- ❌ Analytics dashboard
- ❌ Email/SMS interview reminders

These items are explicitly identified as out of scope or later-phase functionality in the client requirements. 

---

# 🧭 Development Roadmap

Phase 1 is organized into six implementation steps:

### Step 1 — Foundation

- Database design
- Registration
- Sign in
- Role selection

### Step 2 — Profile Setup

- Employer setup wizard
- Job seeker setup wizard
- File uploads
- Location / map picker

### Step 3 — Jobs & Candidate Cards

- Post Job
- Edit Job
- Delete Job
- Job cards
- Candidate cards
- Accept / Reject

### Step 4 — Applications & Search

- Apply system
- Invitations
- Employer Search
- People
- Job
- Invited
- Applied

### Step 5 — Interviews & Notifications

- Interviews
- Video-call links
- Notifications
- Notification settings
- Profile editing
- Role switching

### Step 6 — Plans & Finalization

- Subscription plans
- UI polish
- Testing
- README
- User guide
- Demo preparation

The client document defines these as the suggested order of work within **Phase 1**, not as six separate formal project phases.

---

# 🧩 Core Database Entities

The application uses relational data structures for major business entities such as:

```text
Users
  │
  ├── Employer Profile
  │      └── Jobs
  │
  └── Job Seeker Profile
         ├── Industries
         ├── Tickets
         └── Applications
```

Additional relationships support:

```text
Jobs
 ├── Applications
 ├── Interests
 ├── Invitations
 ├── Rejections
 └── Interviews

Users
 ├── Notifications
 ├── Notification Settings
 └── Subscription
```

---

# 🔄 Matching Logic

The central matching concept can be summarized as:

```text
             EMPLOYER
                │
                │ Interest
                ▼
          Candidate Profile
                ▲
                │ Interest
                │
             JOB SEEKER
                │
                ▼
        Mutual Interest
                │
                ▼
          INTERVIEW
                │
                ▼
       External Video Call
```

An accepted employer invitation can also result in an interview.

---

# 🧠 Design Principles

HireSwipe follows a simple implementation philosophy:

### Keep it simple

The application focuses on the actual Phase 1 requirements without unnecessary architecture or infrastructure.

### User-first workflow

Important actions are designed around short, understandable flows.

### Responsive by default

The interface is designed for both mobile and desktop.

### Secure by default

Authentication, database queries, forms, sessions and file uploads are handled with security in mind.

### Maintainable code

The project uses meaningful names, sensible organization and configuration separation.

---

# 🧪 Acceptance Checklist

The Phase 1 client acceptance scenarios include:

- [ ] New user can register and sign in
- [ ] User can select a role
- [ ] Employer can complete setup
- [ ] Employer can upload a logo
- [ ] Job seeker can complete setup
- [ ] Job seeker can upload picture and CV
- [ ] Experience greater than age is rejected
- [ ] Employer can create a job
- [ ] Employer can edit a job
- [ ] Employer can delete a job
- [ ] Rejected jobs do not return
- [ ] Rejected candidates do not return
- [ ] Job seeker can apply
- [ ] Employer can view applicants
- [ ] Employer can invite candidates
- [ ] Job seeker can accept/decline invitations
- [ ] Mutual interest creates an interview
- [ ] Accepted invitation creates an interview
- [ ] Interview contains a video-call link
- [ ] Notifications are displayed
- [ ] Notification settings persist
- [ ] Profile can be updated
- [ ] CV can be replaced
- [ ] User can switch roles
- [ ] User can sign out
- [ ] Application works on phone-sized screens

---

# 🐛 Troubleshooting

## Apache is not starting

Check whether another application is already using port `80` or `443`.

You can change the Apache port in XAMPP if necessary.

---

## MySQL is not starting

Check whether another MySQL/MariaDB service is already running.

You can also verify the database configuration in the project's configuration file.

---

## Database connection error

Verify:

```text
Database name
Username
Password
Host
Port
```

Typical local XAMPP configuration:

```text
Host:     localhost
Database: hireswipe
User:     root
Password: empty
```

---

## Uploaded files are not visible

Check:

- Upload directory exists
- Directory permissions are correct
- PHP upload settings are enabled
- File size is within the configured limit
- Server-side validation is passing

---

# 📌 Important Development Notes

- Phase 1 uses **English only**.
- No administrator role is required in Phase 1.
- One account can contain both employer and job seeker profiles.
- Deleted jobs are soft-deleted.
- Location is stored but not used for distance-based ranking in Phase 1.
- Salary is represented as a single numeric value.
- Real payment processing is not implemented.
- Video calling is handled through external meeting links.
- Facebook login is intentionally excluded.

These constraints follow the assumptions and scope defined in the client requirements. 

---

# 📦 Deliverables

The HireSwipe Phase 1 project is intended to provide:

```text
✔ Working responsive web application
✔ Source code
✔ Git repository
✔ Database structure + reference data + sample data
✔ README
✔ User guide
✔ Demo journeys
```

The client requirements specifically request a working web application, Git repository with meaningful commit history, database script, README, user guide with screenshots, and a short demo of the employer and job-seeker journeys.

---

# 👥 User Roles

| Role | Primary Purpose |
|---|---|
| 👨‍💼 Employer | Find and recruit suitable candidates |
| 👨‍🎓 Job Seeker | Find jobs and apply for opportunities |
| 🔄 Both | Use both profiles from a single account |

> **No administrator role is required for Phase 1.**

---

# 💡 Why HireSwipe?

Traditional recruitment can involve:

```text
Search → Open Job → Read → Apply → Wait
```

HireSwipe introduces a simpler interaction:

```text
Discover → Accept / Reject → Match → Interview
```

The goal is not to replace the entire recruitment ecosystem, but to make the **initial matching and discovery process faster and easier**.

---

# 📜 License

This project was developed as part of the HireSwipe Phase 1 implementation.

If this repository is being used for a client, academic, or demonstration purpose, follow the applicable project ownership and usage terms.

---

# 🙌 Acknowledgement

Developed as a **Phase 1 responsive web application** based on the provided HireSwipe Client Requirements Document.

### HireSwipe

> **“Efficient recruitment processes”.**

---

## ⭐ If you find this project useful

Consider giving the repository a ⭐ and sharing feedback.

**Built with PHP • MySQL • HTML • CSS • JavaScript**