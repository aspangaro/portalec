-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Key definitions for table llx_dolicomptaexpert_synclog

ALTER TABLE llx_dolicomptaexpert_synclog ADD INDEX idx_dolicomptaexpert_synclog_client (fk_client, date_creation);
