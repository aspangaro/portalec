-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Key definitions for table llx_dolicomptaexpert_deadline

ALTER TABLE llx_dolicomptaexpert_deadline ADD INDEX idx_dolicomptaexpert_deadline_client (fk_client, due_date);
ALTER TABLE llx_dolicomptaexpert_deadline ADD INDEX idx_dolicomptaexpert_deadline_status (status, due_date);
ALTER TABLE llx_dolicomptaexpert_deadline ADD UNIQUE INDEX uk_dolicomptaexpert_deadline_unique (fk_client, deadline_type, period, due_date);
