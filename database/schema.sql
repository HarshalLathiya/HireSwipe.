CREATE DATABASE IF NOT EXISTS hireswipe
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE hireswipe;

CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    phone VARCHAR(30) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NULL,
    last_name VARCHAR(100) NULL,
    notification_master_enabled TINYINT(1) NOT NULL DEFAULT 1,
    trial_started_at DATETIME NULL,
    trial_ends_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE industries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE employer_profiles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    company_name VARCHAR(255) NOT NULL,
    company_email VARCHAR(255) NULL,
    contact_info VARCHAR(255) NULL,
    address VARCHAR(500) NOT NULL,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    industry_id INT UNSIGNED NOT NULL,
    position VARCHAR(255) NOT NULL,
    employment_type ENUM('Full time','Part time','Internship') NOT NULL,
    salary DECIMAL(12,2) NOT NULL DEFAULT 0,
    job_detail TEXT NOT NULL,
    logo_path VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    CONSTRAINT fk_employer_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_employer_industry FOREIGN KEY (industry_id) REFERENCES industries(id)
) ENGINE=InnoDB;

CREATE TABLE job_seeker_profiles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    age TINYINT UNSIGNED NOT NULL,
    address VARCHAR(500) NOT NULL,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    nationality VARCHAR(150) NOT NULL,
    qualification VARCHAR(255) NOT NULL,
    experience_years DECIMAL(4,1) NOT NULL,
    expected_salary DECIMAL(12,2) NOT NULL,
    employment_type ENUM('Full time','Half time','Casual') NOT NULL,
    profile_picture_path VARCHAR(500) NULL,
    cv_path VARCHAR(500) NULL,
    cv_original_name VARCHAR(255) NULL,
    work_type ENUM('On-site','Hybrid','Remote') NULL,
    about TEXT NULL,
    company_expectations TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    CONSTRAINT fk_seeker_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE job_seeker_industries (
    job_seeker_id BIGINT UNSIGNED NOT NULL,
    industry_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (job_seeker_id, industry_id),
    CONSTRAINT fk_jsi_seeker FOREIGN KEY (job_seeker_id) REFERENCES job_seeker_profiles(id) ON DELETE CASCADE,
    CONSTRAINT fk_jsi_industry FOREIGN KEY (industry_id) REFERENCES industries(id)
) ENGINE=InnoDB;

CREATE TABLE tickets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_seeker_id BIGINT UNSIGNED NOT NULL,
    ticket_value VARCHAR(255) NOT NULL,
    pdf_path VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_ticket_seeker FOREIGN KEY (job_seeker_id) REFERENCES job_seeker_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE jobs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employer_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    position VARCHAR(255) NULL,
    employment_type VARCHAR(50) NOT NULL,
    job_type VARCHAR(50) NOT NULL,
    workplace_type ENUM('On-site','Hybrid','Remote') NOT NULL,
    experience_required DECIMAL(4,1) NOT NULL DEFAULT 0,
    salary DECIMAL(12,2) NOT NULL,
    address VARCHAR(500) NOT NULL,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    is_deleted TINYINT(1) NOT NULL DEFAULT 0,
    deleted_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_job_employer FOREIGN KEY (employer_id) REFERENCES employer_profiles(id),
    INDEX idx_jobs_active (is_deleted, created_at),
    INDEX idx_jobs_title (title)
) ENGINE=InnoDB;

CREATE TABLE job_rejections (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id BIGINT UNSIGNED NOT NULL,
    job_seeker_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_job_rejection (job_id, job_seeker_id),
    CONSTRAINT fk_jr_job FOREIGN KEY (job_id) REFERENCES jobs(id),
    CONSTRAINT fk_jr_seeker FOREIGN KEY (job_seeker_id) REFERENCES job_seeker_profiles(id)
) ENGINE=InnoDB;

CREATE TABLE candidate_rejections (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employer_id BIGINT UNSIGNED NOT NULL,
    job_seeker_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_candidate_rejection (employer_id, job_seeker_id),
    CONSTRAINT fk_cr_employer FOREIGN KEY (employer_id) REFERENCES employer_profiles(id),
    CONSTRAINT fk_cr_seeker FOREIGN KEY (job_seeker_id) REFERENCES job_seeker_profiles(id)
) ENGINE=InnoDB;

CREATE TABLE applications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id BIGINT UNSIGNED NOT NULL,
    job_seeker_id BIGINT UNSIGNED NOT NULL,
    status ENUM('applied','accepted','declined') NOT NULL DEFAULT 'applied',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_application (job_id, job_seeker_id),
    CONSTRAINT fk_app_job FOREIGN KEY (job_id) REFERENCES jobs(id),
    CONSTRAINT fk_app_seeker FOREIGN KEY (job_seeker_id) REFERENCES job_seeker_profiles(id)
) ENGINE=InnoDB;

CREATE TABLE interests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id BIGINT UNSIGNED NOT NULL,
    employer_id BIGINT UNSIGNED NOT NULL,
    job_seeker_id BIGINT UNSIGNED NOT NULL,
    job_seeker_interested TINYINT(1) NOT NULL DEFAULT 0,
    employer_interested TINYINT(1) NOT NULL DEFAULT 0,
    matched_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_interest (job_id, employer_id, job_seeker_id),
    CONSTRAINT fk_interest_job FOREIGN KEY (job_id) REFERENCES jobs(id),
    CONSTRAINT fk_interest_employer FOREIGN KEY (employer_id) REFERENCES employer_profiles(id),
    CONSTRAINT fk_interest_seeker FOREIGN KEY (job_seeker_id) REFERENCES job_seeker_profiles(id)
) ENGINE=InnoDB;

CREATE TABLE invitations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employer_id BIGINT UNSIGNED NOT NULL,
    job_seeker_id BIGINT UNSIGNED NOT NULL,
    job_id BIGINT UNSIGNED NOT NULL,
    status ENUM('pending','accepted','declined') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_invitation (employer_id, job_seeker_id, job_id),
    CONSTRAINT fk_inv_employer FOREIGN KEY (employer_id) REFERENCES employer_profiles(id),
    CONSTRAINT fk_inv_seeker FOREIGN KEY (job_seeker_id) REFERENCES job_seeker_profiles(id),
    CONSTRAINT fk_inv_job FOREIGN KEY (job_id) REFERENCES jobs(id)
) ENGINE=InnoDB;

CREATE TABLE interviews (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employer_id BIGINT UNSIGNED NOT NULL,
    job_seeker_id BIGINT UNSIGNED NOT NULL,
    job_id BIGINT UNSIGNED NOT NULL,
    meeting_url VARCHAR(500) NOT NULL,
    source ENUM('mutual_interest','accepted_invitation') NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'scheduled',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_interview_pair_job (employer_id, job_seeker_id, job_id),
    CONSTRAINT fk_int_employer FOREIGN KEY (employer_id) REFERENCES employer_profiles(id),
    CONSTRAINT fk_int_seeker FOREIGN KEY (job_seeker_id) REFERENCES job_seeker_profiles(id),
    CONSTRAINT fk_int_job FOREIGN KEY (job_id) REFERENCES jobs(id)
) ENGINE=InnoDB;

CREATE TABLE notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    role_context ENUM('employer','job_seeker') NULL,
    type VARCHAR(60) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message VARCHAR(500) NULL,
    icon_path VARCHAR(500) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_notifications_user (user_id, is_read, created_at)
) ENGINE=InnoDB;

CREATE TABLE notification_settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    master_enabled TINYINT(1) NOT NULL DEFAULT 1,
    relevant_jobs TINYINT(1) NOT NULL DEFAULT 1,
    match_found TINYINT(1) NOT NULL DEFAULT 1,
    invitation_notifications TINYINT(1) NOT NULL DEFAULT 1,
    meeting_notifications TINYINT(1) NOT NULL DEFAULT 1,
    meeting_reminders TINYINT(1) NOT NULL DEFAULT 1,
    pending_invitation_reminders TINYINT(1) NOT NULL DEFAULT 1,
    someone_applied TINYINT(1) NOT NULL DEFAULT 1,
    pending_applicant_reminders TINYINT(1) NOT NULL DEFAULT 1,
    promotional_notifications TINYINT(1) NOT NULL DEFAULT 1,
    plan_renewal_reminders TINYINT(1) NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_notification_settings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE subscriptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    plan ENUM('free_trial','monthly','quarterly','yearly') NOT NULL,
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_subscription_user FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_subscription_user_dates (user_id, end_date)
) ENGINE=InnoDB;


CREATE TABLE otp_verifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    otp_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    verified_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_otp_email_created (email, created_at)
) ENGINE=InnoDB;

CREATE TABLE company_preferences (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE job_seeker_company_preferences (
    job_seeker_id BIGINT UNSIGNED NOT NULL,
    preference_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (job_seeker_id, preference_id),
    CONSTRAINT fk_jscp_seeker FOREIGN KEY (job_seeker_id) REFERENCES job_seeker_profiles(id) ON DELETE CASCADE,
    CONSTRAINT fk_jscp_pref FOREIGN KEY (preference_id) REFERENCES company_preferences(id) ON DELETE CASCADE
) ENGINE=InnoDB;
