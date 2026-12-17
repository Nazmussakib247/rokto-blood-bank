-- =====================================================================
-- Khulna District — Extended Administrative Data
-- District ID : 27
-- Upazilas    : 206–214 (already in seed.sql) + 495 (KCC, added here)
-- Unions      : 5001–5072  (64 rural unions + 8 KCC thanas)
-- Wards       : auto-ID   (9 wards per rural union, 31 KCC wards)
--
-- Run ORDER:
--   1. schema.sql
--   2. seed.sql
--   3. seed_khulna.sql   ← this file
--
-- Import:
--   mysql -u root -p blood_donation < sql/seed_khulna.sql
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ─────────────────────────────────────────────────────────────────────
-- Add union_name / ward_no columns to users (safe on existing DB)
-- ─────────────────────────────────────────────────────────────────────
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS union_name VARCHAR(80)    NULL AFTER upazila,
    ADD COLUMN IF NOT EXISTS ward_no    TINYINT UNSIGNED NULL AFTER union_name;

-- ─────────────────────────────────────────────────────────────────────
-- STEP 1 — Add Khulna City Corporation as upazila-level entry (id 495)
-- ─────────────────────────────────────────────────────────────────────
INSERT INTO upazilas (id, district_id, name, bn_name) VALUES
    (495, 27, 'Khulna City Corporation', 'খুলনা সিটি কর্পোরেশন')
ON DUPLICATE KEY UPDATE name = VALUES(name), bn_name = VALUES(bn_name);

-- ─────────────────────────────────────────────────────────────────────
-- STEP 2 — UNIONS
-- Rural upazilas (206–214): 64 unions   IDs 5001–5064
-- KCC thanas     (495):      8 thanas   IDs 5065–5072
-- ─────────────────────────────────────────────────────────────────────
INSERT INTO unions (id, upazila_id, name, bn_name) VALUES

-- ── পাইকগাছা উপজেলা (206) — ১০টি ইউনিয়ন ──────────────────────────
(5001, 206, 'Paikgacha',  'পাইকগাছা'),
(5002, 206, 'Chandkhali', 'চাঁদখালী'),
(5003, 206, 'Deluti',     'দেলুটি'),
(5004, 206, 'Gadaipur',   'গদাইপুর'),
(5005, 206, 'Gajalia',    'গাজলা'),
(5006, 206, 'Hardia',     'হরিদিয়া'),
(5007, 206, 'Kapilmuni',  'কপিলমুনি'),
(5008, 206, 'Lashkar',    'লস্কর'),
(5009, 206, 'Rarikhal',   'রাড়িখাল'),
(5010, 206, 'Soladana',   'সলুয়া'),

-- ── ফুলতলা উপজেলা (207) — ৪টি ইউনিয়ন ─────────────────────────────
(5011, 207, 'Phultala',   'ফুলতলা'),
(5012, 207, 'Athiakhali', 'আটিহাটি'),
(5013, 207, 'Damodar',    'দামোদর'),
(5014, 207, 'Jamira',     'জামিরা'),

-- ── দিঘলিয়া উপজেলা (208) — ৫টি ইউনিয়ন ───────────────────────────
(5015, 208, 'Digholia',  'দিঘলিয়া'),
(5016, 208, 'Noagram',   'নোয়াগ্রাম'),
(5017, 208, 'Senherhat', 'সেনহাটি'),
(5018, 208, 'Barakpur',  'বারাকপুর'),
(5019, 208, 'Gazirhat',  'গাজীরহাট'),

-- ── রূপসা উপজেলা (209) — ৫টি ইউনিয়ন ──────────────────────────────
(5020, 209, 'Rupsha',      'রূপসা'),
(5021, 209, 'Alaipur',     'আলাইপুর'),
(5022, 209, 'Baghmarha',   'বাগমারা'),
(5023, 209, 'Naihati',     'নৈহাটি'),
(5024, 209, 'Sreefaltola', 'শ্রীফলতলা'),

-- ── তেরখাদা উপজেলা (210) — ৫টি ইউনিয়ন ────────────────────────────
(5025, 210, 'Terokhada',    'তেরখাদা'),
(5026, 210, 'Ajgara',       'আজগড়া'),
(5027, 210, 'Barasat',      'বারাসাত'),
(5028, 210, 'Madhugramhat', 'মধুগ্রামহাট'),
(5029, 210, 'Sachhia',      'সাচিয়া'),

-- ── ডুমুরিয়া উপজেলা (211) — ১১টি ইউনিয়ন ──────────────────────────
(5030, 211, 'Dumuria',      'ডুমুরিয়া'),
(5031, 211, 'Atlia',        'আটলিয়া'),
(5032, 211, 'Gutudia',      'গুটুদিয়া'),
(5033, 211, 'Maguraghona',  'মাগুরাঘোনা'),
(5034, 211, 'Rangpur',      'রংপুর'),
(5035, 211, 'Raghunathpur', 'রঘুনাথপুর'),
(5036, 211, 'Rudaghara',    'রুদাঘরা'),
(5037, 211, 'Sahishdaha',   'সাহিসদাহ'),
(5038, 211, 'Shantipur',    'শান্তিপুর'),
(5039, 211, 'Shoronkhola',  'শরণখোলা'),
(5040, 211, 'Thuthulia',    'থুকড়া'),

-- ── বটিয়াঘাটা উপজেলা (212) — ৮টি ইউনিয়ন ──────────────────────────
(5041, 212, 'Batiaghata',  'বটিয়াঘাটা'),
(5042, 212, 'Baliadanga',  'বালিয়াডাঙ্গা'),
(5043, 212, 'Gangarampur', 'গাঙ্গারামপুর'),
(5044, 212, 'Hogla',       'হোগলা'),
(5045, 212, 'Jalma',       'জলমা'),
(5046, 212, 'Jugipol',     'যুগিপোল'),
(5047, 212, 'Surkhali',    'সুরখালী'),
(5048, 212, 'Amirpur',     'আমিরপুর'),

-- ── দাকোপ উপজেলা (213) — ৯টি ইউনিয়ন ──────────────────────────────
(5049, 213, 'Dacope',       'দাকোপ'),
(5050, 213, 'Banisanta',    'বানিশান্তা'),
(5051, 213, 'Bajua',        'বাজুয়া'),
(5052, 213, 'Kailashnagar', 'কৈলাশনগর'),
(5053, 213, 'Kamarkhola',   'কামারখোলা'),
(5054, 213, 'Laodob',       'লাওডোব'),
(5055, 213, 'Pankhali',     'পানখালী'),
(5056, 213, 'Sutarkhali',   'সুতারখালী'),
(5057, 213, 'Tildanga',     'তিলডাঙ্গা'),

-- ── কয়রা উপজেলা (214) — ৭টি ইউনিয়ন ───────────────────────────────
(5058, 214, 'Koyra',            'কয়রা'),
(5059, 214, 'Amadi',            'আমাদি'),
(5060, 214, 'Bagali',           'বাগালী'),
(5061, 214, 'Maharajpur',       'মহারাজপুর'),
(5062, 214, 'Maheshwaripur',    'মহেশ্বরীপুর'),
(5063, 214, 'Uttar Bedkashi',   'উত্তর বেদকাশী'),
(5064, 214, 'Dakshin Bedkashi', 'দক্ষিণ বেদকাশী'),

-- ── খুলনা সিটি কর্পোরেশন (495) — ৮টি থানা ─────────────────────────
(5065, 495, 'Kotwali',        'কোতোয়ালী'),
(5066, 495, 'Khalishpur',     'খালিশপুর'),
(5067, 495, 'Daulatpur',      'দৌলতপুর'),
(5068, 495, 'Khan Jahan Ali', 'খান জাহান আলী'),
(5069, 495, 'Sonadanga',      'সোনাডাঙ্গা'),
(5070, 495, 'Harintana',      'হরিণটানা'),
(5071, 495, 'Labanchara',     'লাবণচারা'),
(5072, 495, 'Arongghata',     'আড়ংঘাটা')

ON DUPLICATE KEY UPDATE name = VALUES(name), bn_name = VALUES(bn_name);

-- ─────────────────────────────────────────────────────────────────────
-- STEP 3 — WARDS
--
-- Rural unions (5001–5064): 9 wards each (standard Bangladesh UP structure)
-- KCC thanas  (5065–5072): 31 KCC wards distributed by thana
-- ─────────────────────────────────────────────────────────────────────

-- ── Rural unions: ward 1 ────────────────────────────────────────────
INSERT INTO wards (union_id, ward_no, name, bn_name)
SELECT id, 1, 'Ward No. 1', '১ নং ওয়ার্ড' FROM unions WHERE id BETWEEN 5001 AND 5064
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ── Rural unions: ward 2 ────────────────────────────────────────────
INSERT INTO wards (union_id, ward_no, name, bn_name)
SELECT id, 2, 'Ward No. 2', '২ নং ওয়ার্ড' FROM unions WHERE id BETWEEN 5001 AND 5064
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ── Rural unions: ward 3 ────────────────────────────────────────────
INSERT INTO wards (union_id, ward_no, name, bn_name)
SELECT id, 3, 'Ward No. 3', '৩ নং ওয়ার্ড' FROM unions WHERE id BETWEEN 5001 AND 5064
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ── Rural unions: ward 4 ────────────────────────────────────────────
INSERT INTO wards (union_id, ward_no, name, bn_name)
SELECT id, 4, 'Ward No. 4', '৪ নং ওয়ার্ড' FROM unions WHERE id BETWEEN 5001 AND 5064
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ── Rural unions: ward 5 ────────────────────────────────────────────
INSERT INTO wards (union_id, ward_no, name, bn_name)
SELECT id, 5, 'Ward No. 5', '৫ নং ওয়ার্ড' FROM unions WHERE id BETWEEN 5001 AND 5064
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ── Rural unions: ward 6 ────────────────────────────────────────────
INSERT INTO wards (union_id, ward_no, name, bn_name)
SELECT id, 6, 'Ward No. 6', '৬ নং ওয়ার্ড' FROM unions WHERE id BETWEEN 5001 AND 5064
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ── Rural unions: ward 7 ────────────────────────────────────────────
INSERT INTO wards (union_id, ward_no, name, bn_name)
SELECT id, 7, 'Ward No. 7', '৭ নং ওয়ার্ড' FROM unions WHERE id BETWEEN 5001 AND 5064
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ── Rural unions: ward 8 ────────────────────────────────────────────
INSERT INTO wards (union_id, ward_no, name, bn_name)
SELECT id, 8, 'Ward No. 8', '৮ নং ওয়ার্ড' FROM unions WHERE id BETWEEN 5001 AND 5064
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ── Rural unions: ward 9 ────────────────────────────────────────────
INSERT INTO wards (union_id, ward_no, name, bn_name)
SELECT id, 9, 'Ward No. 9', '৯ নং ওয়ার্ড' FROM unions WHERE id BETWEEN 5001 AND 5064
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ─────────────────────────────────────────────────────────────────────
-- KCC Wards (31 total) — distributed across 8 thanas
--
-- Kotwali (5065)        : Wards  1–4
-- Khalishpur (5066)     : Wards  5–11
-- Daulatpur (5067)      : Wards 12–16
-- Khan Jahan Ali (5068) : Wards 17–22
-- Sonadanga (5069)      : Wards 23–26
-- Harintana (5070)      : Wards 27–28
-- Labanchara (5071)     : Wards 29–30
-- Arongghata (5072)     : Ward  31
-- ─────────────────────────────────────────────────────────────────────
INSERT INTO wards (union_id, ward_no, name, bn_name) VALUES
-- Kotwali (5065) — Wards 1-4
(5065,  1, 'KCC Ward No. 1',  'কেসিসি ১ নং ওয়ার্ড'),
(5065,  2, 'KCC Ward No. 2',  'কেসিসি ২ নং ওয়ার্ড'),
(5065,  3, 'KCC Ward No. 3',  'কেসিসি ৩ নং ওয়ার্ড'),
(5065,  4, 'KCC Ward No. 4',  'কেসিসি ৪ নং ওয়ার্ড'),
-- Khalishpur (5066) — Wards 5-11
(5066,  5, 'KCC Ward No. 5',  'কেসিসি ৫ নং ওয়ার্ড'),
(5066,  6, 'KCC Ward No. 6',  'কেসিসি ৬ নং ওয়ার্ড'),
(5066,  7, 'KCC Ward No. 7',  'কেসিসি ৭ নং ওয়ার্ড'),
(5066,  8, 'KCC Ward No. 8',  'কেসিসি ৮ নং ওয়ার্ড'),
(5066,  9, 'KCC Ward No. 9',  'কেসিসি ৯ নং ওয়ার্ড'),
(5066, 10, 'KCC Ward No. 10', 'কেসিসি ১০ নং ওয়ার্ড'),
(5066, 11, 'KCC Ward No. 11', 'কেসিসি ১১ নং ওয়ার্ড'),
-- Daulatpur (5067) — Wards 12-16
(5067, 12, 'KCC Ward No. 12', 'কেসিসি ১২ নং ওয়ার্ড'),
(5067, 13, 'KCC Ward No. 13', 'কেসিসি ১৩ নং ওয়ার্ড'),
(5067, 14, 'KCC Ward No. 14', 'কেসিসি ১৪ নং ওয়ার্ড'),
(5067, 15, 'KCC Ward No. 15', 'কেসিসি ১৫ নং ওয়ার্ড'),
(5067, 16, 'KCC Ward No. 16', 'কেসিসি ১৬ নং ওয়ার্ড'),
-- Khan Jahan Ali (5068) — Wards 17-22
(5068, 17, 'KCC Ward No. 17', 'কেসিসি ১৭ নং ওয়ার্ড'),
(5068, 18, 'KCC Ward No. 18', 'কেসিসি ১৮ নং ওয়ার্ড'),
(5068, 19, 'KCC Ward No. 19', 'কেসিসি ১৯ নং ওয়ার্ড'),
(5068, 20, 'KCC Ward No. 20', 'কেসিসি ২০ নং ওয়ার্ড'),
(5068, 21, 'KCC Ward No. 21', 'কেসিসি ২১ নং ওয়ার্ড'),
(5068, 22, 'KCC Ward No. 22', 'কেসিসি ২২ নং ওয়ার্ড'),
-- Sonadanga (5069) — Wards 23-26
(5069, 23, 'KCC Ward No. 23', 'কেসিসি ২৩ নং ওয়ার্ড'),
(5069, 24, 'KCC Ward No. 24', 'কেসিসি ২৪ নং ওয়ার্ড'),
(5069, 25, 'KCC Ward No. 25', 'কেসিসি ২৫ নং ওয়ার্ড'),
(5069, 26, 'KCC Ward No. 26', 'কেসিসি ২৬ নং ওয়ার্ড'),
-- Harintana (5070) — Wards 27-28
(5070, 27, 'KCC Ward No. 27', 'কেসিসি ২৭ নং ওয়ার্ড'),
(5070, 28, 'KCC Ward No. 28', 'কেসিসি ২৮ নং ওয়ার্ড'),
-- Labanchara (5071) — Wards 29-30
(5071, 29, 'KCC Ward No. 29', 'কেসিসি ২৯ নং ওয়ার্ড'),
(5071, 30, 'KCC Ward No. 30', 'কেসিসি ৩০ নং ওয়ার্ড'),
-- Arongghata (5072) — Ward 31
(5072, 31, 'KCC Ward No. 31', 'কেসিসি ৩১ নং ওয়ার্ড')

ON DUPLICATE KEY UPDATE name = VALUES(name);

SET FOREIGN_KEY_CHECKS = 1;

-- ─────────────────────────────────────────────────────────────────────
-- Summary
-- ─────────────────────────────────────────────────────────────────────
-- Upazilas added : 1  (Khulna City Corporation, id=495)
-- Unions added   : 72 (64 rural + 8 KCC thanas)
-- Wards added    : 607 (576 rural [64×9] + 31 KCC)
-- ─────────────────────────────────────────────────────────────────────
