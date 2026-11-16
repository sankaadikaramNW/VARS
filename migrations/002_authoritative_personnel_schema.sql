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


