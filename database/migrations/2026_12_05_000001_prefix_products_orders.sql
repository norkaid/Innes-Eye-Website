-- "products" and "orders" are common names that clash with other apps sharing one database
-- (e.g. a shared-hosting account with a single database). Rename them to innes_*.
-- New installations get these names directly from schema.sql.
RENAME TABLE products TO innes_products, orders TO innes_orders;
