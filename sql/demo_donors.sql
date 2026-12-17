-- রক্ত: demo donors for the public donor list.
-- Every name ends in "(ডেমো)", every phone starts 0100000 (not a real
-- Bangladeshi number) and every email is demoN@example.com, so nobody can
-- mistake them for real people or reach anyone by calling them.
-- The password hash is not a valid hash, so these accounts can never sign in.
-- Run once in phpMyAdmin (SQL tab). Running it again does nothing new.
--
-- To remove all demo donors later:
--   DELETE FROM users WHERE email LIKE 'demo%@example.com';

INSERT IGNORE INTO users
  (role, name, email, phone, password_hash, gender, date_of_birth, blood_group,
   district, upazila, show_phone, show_address, is_available, last_donation_date, email_verified_at)
VALUES
  ('donor','রাফি আহমেদ (ডেমো)','demo1@example.com','01000000001','!demo-no-login','male','1990-01-01','A+','Khulna','Khulna City Corporation',1,1,1,NULL,UTC_TIMESTAMP()),
  ('donor','নুসরাত জাহান (ডেমো)','demo2@example.com','01000000002','!demo-no-login','female','1997-02-04','A-','Khulna','Khulna City Corporation',1,1,1,'2026-05-10',UTC_TIMESTAMP()),
  ('donor','তানভীর হাসান (ডেমো)','demo3@example.com','01000000003','!demo-no-login','male','1990-03-07','B+','Khulna','Dumuria',1,1,1,NULL,UTC_TIMESTAMP()),
  ('donor','তাসনিম আক্তার (ডেমো)','demo4@example.com','01000000004','!demo-no-login','female','1997-04-10','B-','Khulna','Dumuria',1,1,1,'2026-03-02',UTC_TIMESTAMP()),
  ('donor','সাকিব রহমান (ডেমো)','demo5@example.com','01000000005','!demo-no-login','male','1990-05-13','AB+','Khulna','Rupsha',1,1,1,'2025-12-20',UTC_TIMESTAMP()),
  ('donor','সুমাইয়া ইসলাম (ডেমো)','demo6@example.com','01000000006','!demo-no-login','female','1997-06-16','AB-','Khulna','Rupsha',1,1,1,NULL,UTC_TIMESTAMP()),
  ('donor','মেহেদী হাসান (ডেমো)','demo7@example.com','01000000007','!demo-no-login','male','1990-07-19','O+','Khulna','Fultola',1,1,1,'2026-06-15',UTC_TIMESTAMP()),
  ('donor','ফারজানা রহমান (ডেমো)','demo8@example.com','01000000008','!demo-no-login','female','1997-08-22','O-','Khulna','Fultola',1,1,1,'2026-01-28',UTC_TIMESTAMP()),
  ('donor','আরিফ হোসেন (ডেমো)','demo9@example.com','01000000009','!demo-no-login','male','1990-09-25','A+','Khulna','Digholia',1,1,1,NULL,UTC_TIMESTAMP()),
  ('donor','মাহিয়া খান (ডেমো)','demo10@example.com','01000000010','!demo-no-login','female','1997-10-01','A-','Khulna','Digholia',1,1,1,'2026-05-10',UTC_TIMESTAMP()),
  ('donor','নাঈম ইসলাম (ডেমো)','demo11@example.com','01000000011','!demo-no-login','male','1990-11-04','B+','Khulna','Botiaghata',1,1,1,NULL,UTC_TIMESTAMP()),
  ('donor','আফরোজা সুলতানা (ডেমো)','demo12@example.com','01000000012','!demo-no-login','female','1997-12-07','B-','Khulna','Botiaghata',1,1,1,'2026-03-02',UTC_TIMESTAMP()),
  ('donor','রিয়াদ চৌধুরী (ডেমো)','demo13@example.com','01000000013','!demo-no-login','male','1990-01-10','AB+','Dhaka','Savar',1,1,1,'2025-12-20',UTC_TIMESTAMP()),
  ('donor','রুমানা পারভীন (ডেমো)','demo14@example.com','01000000014','!demo-no-login','female','1997-02-13','AB-','Dhaka','Dhamrai',1,1,1,NULL,UTC_TIMESTAMP()),
  ('donor','ফাহিম মাহমুদ (ডেমো)','demo15@example.com','01000000015','!demo-no-login','male','1990-03-16','O+','Dhaka','Keraniganj',1,1,1,'2026-06-15',UTC_TIMESTAMP()),
  ('donor','সাবরিনা হক (ডেমো)','demo16@example.com','01000000016','!demo-no-login','female','1997-04-19','O-','Dhaka','Nawabganj',1,1,1,'2026-01-28',UTC_TIMESTAMP()),
  ('donor','জুবায়ের আলম (ডেমো)','demo17@example.com','01000000017','!demo-no-login','male','1990-05-22','A+','Dhaka','Dohar',1,1,1,NULL,UTC_TIMESTAMP()),
  ('donor','ইশরাত জাহান (ডেমো)','demo18@example.com','01000000018','!demo-no-login','female','1997-06-25','A-','Dhaka','Savar',1,1,1,'2026-05-10',UTC_TIMESTAMP()),
  ('donor','সাদমান সাকিব (ডেমো)','demo19@example.com','01000000019','!demo-no-login','male','1990-07-01','B+','Dhaka','Keraniganj',1,1,1,NULL,UTC_TIMESTAMP()),
  ('donor','লামিয়া আক্তার (ডেমো)','demo20@example.com','01000000020','!demo-no-login','female','1997-08-04','B-','Dhaka','Dhamrai',1,1,1,'2026-03-02',UTC_TIMESTAMP()),
  ('donor','ইমরান কবির (ডেমো)','demo21@example.com','01000000021','!demo-no-login','male','1990-09-07','AB+','Dhaka','Savar',1,1,1,'2025-12-20',UTC_TIMESTAMP()),
  ('donor','তানজিলা হোসেন (ডেমো)','demo22@example.com','01000000022','!demo-no-login','female','1997-10-10','AB-','Dhaka','Dohar',1,1,1,NULL,UTC_TIMESTAMP()),
  ('donor','শাহরিয়ার নাফিস (ডেমো)','demo23@example.com','01000000023','!demo-no-login','male','1990-11-13','O+','Dhaka','Nawabganj',1,1,1,'2026-06-15',UTC_TIMESTAMP()),
  ('donor','নাদিয়া চৌধুরী (ডেমো)','demo24@example.com','01000000024','!demo-no-login','female','1997-12-16','O-','Dhaka','Keraniganj',1,1,1,'2026-01-28',UTC_TIMESTAMP());

-- New site name (shown in page titles, emails and the legal pages).
UPDATE settings SET `value` = 'রক্ত' WHERE `key` = 'site_name';
