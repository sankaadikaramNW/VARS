-- ============================================================
-- VARS - Migration 003: Remove Legacy Visitors Module
-- Safe removal of legacy visitors table to transition fully
-- to Service Number-Based Serviceman & Inter-Camp Movement architecture.
-- ============================================================

DROP TABLE IF EXISTS visitors;

