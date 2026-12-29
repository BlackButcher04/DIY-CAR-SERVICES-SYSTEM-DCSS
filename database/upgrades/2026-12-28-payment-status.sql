-- DCSS payment status upgrade — 2026-12-28
--
-- Converts payment and booking states from the old paid/unpaid wording:
--   payment.paymentStatus  Paid   -> Valid
--                          Unpaid -> Invalid  (new default)
--   booking.status         Book Unsuccessful (Unpaid) -> Pending Payment
--
-- Only for a database created before 2026-12-28. A fresh install from
-- database/dcss.sql already contains these values and constraints.
--
--   mysql -u root -p dcss < database/upgrades/2026-12-28-payment-status.sql

ALTER TABLE `payment`
  MODIFY COLUMN `paymentStatus` varchar(30) NOT NULL DEFAULT 'Invalid';

UPDATE `payment`
   SET `paymentStatus` = CASE `paymentStatus`
                            WHEN 'Paid' THEN 'Valid'
                            ELSE 'Invalid'
                          END
 WHERE `paymentStatus` IN ('Paid','Unpaid');

UPDATE `booking`
   SET `status` = 'Pending Payment'
 WHERE `status` = 'Book Unsuccessful (Unpaid)';

ALTER TABLE `payment`
  ADD CONSTRAINT `chk_payment_status` CHECK (`paymentStatus` IN ('Valid','Invalid'));

-- Rollback:
-- ALTER TABLE `payment` DROP CONSTRAINT `chk_payment_status`;
-- UPDATE `payment` SET `paymentStatus` = 'Paid' WHERE `paymentStatus` = 'Valid';
-- UPDATE `payment` SET `paymentStatus` = 'Unpaid' WHERE `paymentStatus` = 'Invalid';
-- UPDATE `booking` SET `status` = 'Book Unsuccessful (Unpaid)' WHERE `status` = 'Pending Payment';
-- ALTER TABLE `payment` MODIFY COLUMN `paymentStatus` varchar(30) NOT NULL DEFAULT 'Unpaid';
