USE hireswipe;

-- Demo credentials (local development only):
-- employer.demo@hireswipe.test / Password@123
-- seeker.demo@hireswipe.test   / Password@123
-- The password hash below is generated with password_hash('Password@123', PASSWORD_DEFAULT).

INSERT INTO users
(email, phone, password_hash, first_name, last_name, trial_started_at, trial_ends_at)
VALUES
('employer.demo@hireswipe.test', '+919999000001',
 '$2y$12$QgH623CFjo3yjUZLpvShpuDJ9eUy3cq8aaJMDs/tKjKau1vlw.ciG',
 'Demo', 'Employer', NOW(), DATE_ADD(NOW(), INTERVAL 14 DAY)),
('seeker.demo@hireswipe.test', '+919999000002',
 '$2y$12$QgH623CFjo3yjUZLpvShpuDJ9eUy3cq8aaJMDs/tKjKau1vlw.ciG',
 'Demo', 'Seeker', NOW(), DATE_ADD(NOW(), INTERVAL 14 DAY));

SET @employer_user_id = (SELECT id FROM users WHERE email='employer.demo@hireswipe.test');
SET @seeker_user_id   = (SELECT id FROM users WHERE email='seeker.demo@hireswipe.test');
SET @ict_industry = (SELECT id FROM industries WHERE name='Information & Communication Technology');
SET @engineering_industry = (SELECT id FROM industries WHERE name='Engineering');

INSERT INTO employer_profiles
(user_id, company_name, company_email, contact_info, address, latitude, longitude,
 industry_id, position, employment_type, salary, job_detail)
VALUES
(@employer_user_id, 'DemoTech Solutions', 'employer.demo@hireswipe.test', '+91 99990 00001',
 'Ahmedabad, Gujarat, India', 23.0225000, 72.5714000,
 @ict_industry, 'HR Manager', 'Full time', 60000,
 'Technology company hiring software professionals for product development.');

SET @employer_id = (SELECT id FROM employer_profiles WHERE user_id=@employer_user_id);

INSERT INTO job_seeker_profiles
(user_id, name, age, address, latitude, longitude, nationality, qualification,
 experience_years, expected_salary, employment_type, work_type, about, company_expectations)
VALUES
(@seeker_user_id, 'Demo Job Seeker', 24, 'Ahmedabad, Gujarat, India', 23.0225000, 72.5714000,
 'Indian', 'MCA', 2.0, 50000, 'Full time', 'Hybrid',
 'Full-stack developer interested in modern web technologies.',
 'Growth opportunities, learning and development, flexible hours and great culture.');

SET @seeker_id = (SELECT id FROM job_seeker_profiles WHERE user_id=@seeker_user_id);

INSERT INTO job_seeker_industries(job_seeker_id, industry_id)
VALUES (@seeker_id, @ict_industry), (@seeker_id, @engineering_industry);

INSERT INTO tickets(job_seeker_id, ticket_value)
VALUES (@seeker_id, 'Web Development Certification');

INSERT INTO jobs
(employer_id, title, description, position, employment_type, job_type, workplace_type,
 experience_required, salary, address, latitude, longitude)
VALUES
(@employer_id, 'Full Stack Developer',
 'Build and maintain responsive web applications using PHP, JavaScript, MySQL and modern frontend practices.',
 'Software Developer', 'Full time', 'Full time', 'Hybrid', 1.0, 55000,
 'Ahmedabad, Gujarat, India', 23.0225000, 72.5714000),
(@employer_id, 'Junior Web Developer',
 'Work with the engineering team to develop and improve web application features.',
 'Web Developer', 'Full time', 'Full time', 'On-site', 0.0, 35000,
 'Ahmedabad, Gujarat, India', 23.0225000, 72.5714000);

INSERT INTO notification_settings(user_id) VALUES (@employer_user_id), (@seeker_user_id);

INSERT INTO subscriptions(user_id, plan, start_date, end_date)
VALUES
(@employer_user_id, 'free_trial', NOW(), DATE_ADD(NOW(), INTERVAL 14 DAY)),
(@seeker_user_id, 'free_trial', NOW(), DATE_ADD(NOW(), INTERVAL 14 DAY));
