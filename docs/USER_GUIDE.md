# HireSwipe Phase 1 — Short User Guide

## 1. Run the application

1. Install XAMPP with PHP 8+ and MySQL/MariaDB.
2. Copy `HireSwipe` into `xampp/htdocs/`.
3. Start Apache and MySQL.
4. Create the `hireswipe` database.
5. Import, in order:
   - `database/schema.sql`
   - `database/reference_data.sql`
   - `database/sample_data.sql`
6. Check `config/database.php`.
7. Open `http://localhost/HireSwipe/public/`.

## 2. Demo accounts

- Employer: `employer.demo@hireswipe.test`
- Job seeker: `seeker.demo@hireswipe.test`
- Password for both: `Password@123`

## 3. Employer demo flow

1. Sign in as the demo employer.
2. Open **Post Job** and create a job.
3. Open **Search → People**.
4. Choose the job and invite the demo candidate.
5. Open **Search → Invited** to review invitation status.
6. Open **Search → Applied** after a job seeker applies.
7. Use **Home** to show candidate interest for a selected job.
8. Open **Interview** after mutual interest or an accepted invitation.
9. Open the external Jitsi meeting link.
10. Open **Profile → Notification Settings** to change preferences.

## 4. Job seeker demo flow

1. Sign in as the demo job seeker.
2. Open **Home** to review one job card at a time.
3. Choose **Interested** or **Not Interested**.
4. Open **Apply → More jobs for you** and apply to a job.
5. Open **Apply → Applied** to verify the application.
6. Open **Apply → Invited** to accept or decline employer invitations.
7. Open **Interview** to join the external meeting.
8. Open **Profile → Edit Profile** to update details, picture or CV.

## 5. Role switching

A user account may contain both profiles. Use **Profile → Switch User** to move between Employer and Job Seeker without signing out. If the second profile does not exist, HireSwipe redirects to that role's setup wizard.

## 6. Phase 1 boundaries

The implementation intentionally does not include online payments, chat, built-in video calling, native mobile applications, admin panel, analytics dashboard, AI recommendations, distance ranking, email/SMS reminders or multilingual support.
