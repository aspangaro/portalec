-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Key definitions for table llx_dolicomptaexpert_legal

ALTER TABLE llx_dolicomptaexpert_legal ADD INDEX idx_dolicomptaexpert_legal_client (fk_client, next_due_date);
