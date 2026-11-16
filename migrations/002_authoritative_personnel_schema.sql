-- ============================================================
--  VARS - Visiting Airmen Record System
--  Migration 002: Authoritative Personnel, Trades, and Predefined Movement Reasons
-- ============================================================

-- 1. Add section_trade to personnel table if not exists
ALTER TABLE personnel 
ADD COLUMN IF NOT EXISTS section_trade VARCHAR(100) NOT NULL DEFAULT '' AFTER name;

-- 2. Add section_trade and movement_reason to inter_camp_movements if not exists
ALTER TABLE inter_camp_movements 
ADD COLUMN IF NOT EXISTS section_trade VARCHAR(100) NOT NULL DEFAULT '' AFTER name;

ALTER TABLE inter_camp_movements 
ADD COLUMN IF NOT EXISTS movement_reason VARCHAR(120) NOT NULL DEFAULT '' AFTER destination_camp;

-- 3. Seed authoritative SLAF personnel directory
INSERT INTO personnel (svs_no, `rank`, name, section_trade, nic_no, parent_camp, contact_no, is_active, created_at)
VALUES 
    ('S/12345', 'CPL', 'K.A. Perera', 'Aero E (Aero Electrical)', '199214502341', 'SJP', '0712345671', 1, NOW()),
    ('S/13456', 'SGT', 'W.M. Silva', 'Airframe Fitter', '198823401298', 'KAT', '0773456782', 1, NOW()),
    ('S/14567', 'LAC', 'T.D. Fernando', 'Admin / Provost', '199634509876', 'RMA', '0754567893', 1, NOW()),
    ('S/15678', 'FSGT', 'H.K. Jayasinghe', 'Armament Fitter', '198512304567', 'CBY', '0785678904', 1, NOW()),
    ('S/16789', 'CPL', 'P.B. Bandara', 'Ops / ATC Specialist', '199345601234', 'VAV', '0726789015', 1, NOW()),
    ('S/17890', 'AC', 'N.C. Dissanayake', 'Logistics / Equipment', '199856702345', 'HIN', '0767890126', 1, NOW()),
    ('S/18901', 'WO', 'R.P. Gunawardena', 'Radio / Radar Tech', '198212309876', 'AMP', '0708901237', 1, NOW()),
    ('S/19012', 'LAC', 'M.S. Rathnayake', 'Motor Transport (MT)', '199523408765', 'BTT', '0719012348', 1, NOW()),
    ('S/20123', 'CPL', 'G.H. Wickramasinghe', 'Fire Fighting / Rescue', '199134507654', 'SIG', '0770123459', 1, NOW()),
    ('S/21234', 'LAC', 'A.J. Kulatunga', 'Airframe Fitter', '199745606543', 'EKL', '0751234560', 1, NOW()),
    ('S/22345', 'SGT', 'D.M. Rajapaksha', 'Electronics & Comms', '198956705432', 'CMB', '0782345671', 1, NOW()),
    ('S/23456', 'LAC', 'S.K. Samarasekara', 'Medical Assistant', '199667804321', 'SJP', '0723456782', 1, NOW()),
    ('S/24567', 'CPL', 'L.N. Senanayake', 'Catering / Hospitality', '199278903210', 'KAT', '0764567893', 1, NOW()),
    ('S/25678', 'AC', 'K.G. Jayawardena', 'Security Police', '199989002109', 'SJP', '0705678904', 1, NOW()),
    ('S/26789', 'MWO', 'U.H. Alwis', 'General Engineering', '198012308765', 'KAT', '0716789015', 1, NOW())
ON DUPLICATE KEY UPDATE 
    section_trade = VALUES(section_trade),
    `rank` = VALUES(`rank`),
    name = VALUES(name),
    parent_camp = VALUES(parent_camp);

-- Update existing records if any
UPDATE personnel SET section_trade = 'Airframe Fitter' WHERE svs_no = 'S/85274' AND (section_trade = '' OR section_trade IS NULL);
UPDATE personnel SET section_trade = 'MT Fitter' WHERE svs_no = 'S/80621' AND (section_trade = '' OR section_trade IS NULL);

