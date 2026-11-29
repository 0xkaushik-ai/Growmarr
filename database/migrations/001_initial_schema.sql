-- Growmarr Media SQLite schema and seed content (migration 001).
-- Migrations in database/migrations are applied automatically, in order, by
-- migrate_database() in app/bootstrap.php. PRAGMA user_version stores the last
-- applied migration number.

CREATE TABLE IF NOT EXISTS admins (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT NOT NULL COLLATE NOCASE UNIQUE CHECK (length(email) <= 254),
  password_hash TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS services (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL CHECK (length(name) <= 120),
  description TEXT NOT NULL,
  icon TEXT NOT NULL DEFAULT 'spark',
  display_order INTEGER NOT NULL DEFAULT 0,
  is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_services_active_order ON services (is_active, display_order);

CREATE TABLE IF NOT EXISTS portfolio (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  title TEXT NOT NULL CHECK (length(title) <= 180),
  category TEXT NOT NULL CHECK (length(category) <= 100),
  description TEXT NOT NULL,
  image_path TEXT DEFAULT NULL,
  is_demo INTEGER NOT NULL DEFAULT 0 CHECK (is_demo IN (0, 1)),
  is_published INTEGER NOT NULL DEFAULT 0 CHECK (is_published IN (0, 1)),
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_portfolio_published ON portfolio (is_published, created_at);

CREATE TABLE IF NOT EXISTS testimonials (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  client_name TEXT NOT NULL CHECK (length(client_name) <= 120),
  role TEXT DEFAULT NULL,
  company TEXT DEFAULT NULL,
  quote TEXT NOT NULL,
  is_published INTEGER NOT NULL DEFAULT 0 CHECK (is_published IN (0, 1)),
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_testimonials_published ON testimonials (is_published, created_at);

CREATE TABLE IF NOT EXISTS inquiries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT NOT NULL,
  phone TEXT DEFAULT NULL,
  business_name TEXT DEFAULT NULL,
  service_interested TEXT DEFAULT NULL,
  budget TEXT DEFAULT NULL,
  message TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'contacted', 'qualified', 'closed')),
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_inquiries_status_date ON inquiries (status, created_at);

-- SQLite has no ON UPDATE CURRENT_TIMESTAMP; emulate it with triggers.
CREATE TRIGGER IF NOT EXISTS trg_services_updated_at AFTER UPDATE ON services
FOR EACH ROW WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE services SET updated_at = CURRENT_TIMESTAMP WHERE id = NEW.id;
END;

CREATE TRIGGER IF NOT EXISTS trg_portfolio_updated_at AFTER UPDATE ON portfolio
FOR EACH ROW WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE portfolio SET updated_at = CURRENT_TIMESTAMP WHERE id = NEW.id;
END;

CREATE TRIGGER IF NOT EXISTS trg_testimonials_updated_at AFTER UPDATE ON testimonials
FOR EACH ROW WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE testimonials SET updated_at = CURRENT_TIMESTAMP WHERE id = NEW.id;
END;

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
