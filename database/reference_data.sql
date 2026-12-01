USE hireswipe;

INSERT INTO industries (name) VALUES
('Consulting & Strategy'),
('Design & Architecture'),
('Education & Training'),
('Engineering'),
('Farming, Animal & Conservation'),
('Government & Defence'),
('Healthcare & Medical'),
('Hospitality & Tourism'),
('Human Resources & Recruitment'),
('Information & Communication Technology'),
('Insurance & Superannuation'),
('Legal'),
('Manufacturing, Transport & Logistics'),
('Marketing & Communications'),
('Mining, Resources & Energy'),
('Real Estate & Property'),
('Retail & Consumer Products'),
('Sales');

INSERT INTO company_preferences (name) VALUES
('Dog friendly'),
('Work from home'),
('Remote work'),
('Parental leave'),
('Upskilling'),
('Learning & development'),
('Flexible hours'),
('Growth opportunities'),
('Travel'),
('Staff discounts'),
('Social events'),
('Paid parking'),
('Great culture'),
('Woman CEO'),
('Start-up company'),
('Established company'),
('Small company'),
('Large company'),
('Gym membership')
ON DUPLICATE KEY UPDATE name=VALUES(name);
