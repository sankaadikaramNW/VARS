-- ============================================================
-- VARS - Migration 004: Remove Unused Database Fields
-- Safe removal of unused authority fields from inter_camp_movements
-- ============================================================

ALTER TABLE inter_camp_movements 
    DROP COLUMN IF EXISTS authority_designation,
    DROP COLUMN IF EXISTS authority_ref;

