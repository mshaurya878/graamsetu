-- ============================================================================
-- GraamSetu Migration 003 Rollback: Hybrid API Firewall Tables
-- Author: GraamSetu Security Engineering
-- Date: 2026-11-02
-- Usage: Execute manually if rolling back Milestone 1
-- ============================================================================

DROP TABLE IF EXISTS `api_security_events`;
DROP TABLE IF EXISTS `api_nonces`;
DROP TABLE IF EXISTS `api_rate_limits`;
DROP TABLE IF EXISTS `api_keys`;
DROP TABLE IF EXISTS `api_clients`;

DELETE FROM `migrations` WHERE `migration_file` = '003_create_api_firewall_tables.sql';
