ALTER TABLE sales
    ADD COLUMN status ENUM('Completed', 'Voided') NOT NULL DEFAULT 'Completed' AFTER payment_method,
    ADD COLUMN void_reason VARCHAR(255) DEFAULT NULL AFTER status,
    ADD COLUMN voided_by INT(11) DEFAULT NULL AFTER void_reason,
    ADD COLUMN voided_at TIMESTAMP NULL DEFAULT NULL AFTER voided_by;

ALTER TABLE sales
    ADD KEY idx_sales_status (status),
    ADD KEY idx_sales_voided_by (voided_by);

ALTER TABLE sales
    ADD CONSTRAINT sales_ibfk_2 FOREIGN KEY (voided_by) REFERENCES users (user_id);
