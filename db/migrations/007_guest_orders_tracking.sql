-- Guest checkout and customer-facing order tracking.
-- 1) Orders no longer need an account (customer_id NULL = guest order).
-- 2) More delivery steps for the tracking timeline:
--    new → confirmed (verified by phone) → packed → shipped (handed to courier)
--    → on_the_way → delivered; plus returned / cancelled.
-- 3) The customer's own note on an order (the owner's note stays in `note`).

ALTER TABLE orders
  MODIFY customer_id INT UNSIGNED NULL,
  MODIFY status ENUM('new','confirmed','packed','shipped','on_the_way','delivered','returned','cancelled') NOT NULL DEFAULT 'new',
  ADD COLUMN customer_note VARCHAR(500) NULL AFTER note;
