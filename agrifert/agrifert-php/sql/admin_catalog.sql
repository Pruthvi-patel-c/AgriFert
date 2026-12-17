-- ----------------------------------------------------------------------
-- Agrifert 2.0 — Admin catalogue schema (ADDITIVE ONLY)
--
-- Run through setup.php (automatic) or import manually:
--   mysql -u root -p agrifert < sql/admin_catalog.sql
--
-- Nothing here drops, renames or rewrites an existing table. The only
-- change is one nullable column on `products`, so every existing row and
-- every existing query keeps working unchanged. Products without a photo
-- simply keep using the built-in SVG artwork.
-- ----------------------------------------------------------------------

-- Optional uploaded photograph for a product. NULL = use the SVG art.
ALTER TABLE products ADD COLUMN IF NOT EXISTS image_path VARCHAR(200) DEFAULT NULL AFTER tone;

-- Who added or last edited the item (admin user id). NULL for the seeded
-- catalogue that shipped with the demo.
ALTER TABLE products ADD COLUMN IF NOT EXISTS updated_by INT UNSIGNED DEFAULT NULL;

-- Quick lookup for "recently added" in the admin dashboard.
ALTER TABLE products ADD COLUMN IF NOT EXISTS updated_at DATETIME DEFAULT NULL;
