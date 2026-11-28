CREATE DATABASE IF NOT EXISTS growmarr_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE growmarr_db;

CREATE TABLE IF NOT EXISTS admins (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email VARCHAR(254) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS services (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  icon VARCHAR(40) NOT NULL DEFAULT 'spark',
  display_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_services_active_order (is_active, display_order)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS portfolio (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(180) NOT NULL,
  category VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  image_path VARCHAR(255) DEFAULT NULL,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_portfolio_published (is_published, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS testimonials (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_name VARCHAR(120) NOT NULL,
  role VARCHAR(120) DEFAULT NULL,
  company VARCHAR(160) DEFAULT NULL,
  quote TEXT NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_testimonials_published (is_published, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS inquiries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(254) NOT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  business_name VARCHAR(160) DEFAULT NULL,
  service_interested VARCHAR(120) DEFAULT NULL,
  budget VARCHAR(80) DEFAULT NULL,
  message TEXT NOT NULL,
  status ENUM('new', 'contacted', 'qualified', 'closed') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_inquiries_status_date (status, created_at)
) ENGINE=InnoDB;

INSERT INTO services (name, description, icon, display_order, is_active)
SELECT 'Social Media Marketing', 'Build a distinctive social presence with thoughtful strategy, consistent content and community-first management.', 'social', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM services WHERE name = 'Social Media Marketing');

INSERT INTO services (name, description, icon, display_order, is_active)
SELECT 'Performance Marketing & Paid Ads', 'Reach the right people with carefully structured campaigns, clear reporting and ongoing creative testing.', 'target', 2, 1
WHERE NOT EXISTS (SELECT 1 FROM services WHERE name = 'Performance Marketing & Paid Ads');

INSERT INTO services (name, description, icon, display_order, is_active)
SELECT 'Branding & Creative Design', 'Create a memorable brand system and polished visual assets that make your business easier to recognize.', 'design', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM services WHERE name = 'Branding & Creative Design');

INSERT INTO services (name, description, icon, display_order, is_active)
SELECT 'Content Creation & Video Editing', 'Turn your ideas into engaging short-form video and useful content shaped around your audience and goals.', 'video', 4, 1
WHERE NOT EXISTS (SELECT 1 FROM services WHERE name = 'Content Creation & Video Editing');

INSERT INTO portfolio (title, category, description, image_path, is_demo, is_published)
SELECT 'The Everyday Edit', 'Social Media', 'A sample concept exploring a warm, editorial social identity for a modern lifestyle brand. This is demo content, not a client engagement or performance claim.', NULL, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM portfolio WHERE title = 'The Everyday Edit');

INSERT INTO portfolio (title, category, description, image_path, is_demo, is_published)
SELECT 'Fresh Perspective', 'Branding', 'A sample concept showing how confident typography and a bright visual system can bring a fictional wellness brand to life. Demo content only.', NULL, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM portfolio WHERE title = 'Fresh Perspective');

INSERT INTO portfolio (title, category, description, image_path, is_demo, is_published)
SELECT 'Motion in Focus', 'Content & Video', 'A sample creative direction for a short-form product storytelling series. This concept is illustrative and does not represent client results.', NULL, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM portfolio WHERE title = 'Motion in Focus');

INSERT INTO portfolio (title, category, description, image_path, is_demo, is_published)
SELECT 'Made to Be Seen', 'Paid Campaigns', 'A sample campaign visual concept focused on clarity and creative consistency. Demo content only; no advertising results are claimed.', NULL, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM portfolio WHERE title = 'Made to Be Seen');
