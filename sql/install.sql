-- ============================================================================
-- Optional standalone SQL setup helper for psql:
--   psql -U postgres -c "CREATE DATABASE thefacebook;"
--   psql -U postgres -d thefacebook -f sql/schema.sql
-- Note: Running the PHP app (or `php scripts/setup_db.php`) automatically
-- creates the schema and inserts bcrypt-hashed demo student accounts via
-- `sql/seed_data.php`.
-- ============================================================================
\i sql/schema.sql
