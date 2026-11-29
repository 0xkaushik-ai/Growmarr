-- Persistent rate limiting for login attempts and contact form submissions.
-- Keys are SHA-256 hashes of bucket + client IP, so raw IPs are not stored.
CREATE TABLE IF NOT EXISTS rate_limits (
  bucket_key TEXT PRIMARY KEY,
  hits INTEGER NOT NULL DEFAULT 0,
  window_start INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_rate_limits_window ON rate_limits (window_start);
