-- DCSS — minimal seed: the single `customize` row every page reads.
--
-- No accounts, services, cars, bookings or feedback. The one-time installer
-- imports this automatically after dcss.sql; manually:
--   mysql -u root -p dcss < database/seed.sql
--
-- Everything here is a neutral placeholder: change it in Admin → Website
-- preferences / Operations settings after you log in.

INSERT INTO `customize` (
  `customizeID`, `webtitle`, `logo`, `banner`, `ads_banner1`, `ads_banner2`, `ads_banner3`,
  `colour`, `description`, `car_limit`, `off_days`, `available_times`,
  `garage_location`, `garage_email`, `garage_phone`, `longitude`, `latitude`,
  `secret_key`, `category_code`
) VALUES (
  1,
  'DIY Car Services System',
  '', '', '', '', '',
  'deep-purple',
  'Workshop management for car service bookings — customers book a service, pay a deposit online and track the job.',
  '1',
  '',
  '9.00 a.m. - 10.00 a.m.,10.00 a.m. - 11.00 a.m.,11.00 a.m. - 12.00 p.m.,2.00 p.m. - 3.00 p.m.,3.00 p.m. - 4.00 p.m.,4.00 p.m. - 5.00 p.m.',
  '', '', '', 0, 0,
  '', ''
);
