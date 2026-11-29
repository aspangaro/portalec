-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Key definitions for table llx_dolicomptaexpert_client

ALTER TABLE llx_dolicomptaexpert_client ADD UNIQUE INDEX uk_dolicomptaexpert_client_ref (ref, entity);
ALTER TABLE llx_dolicomptaexpert_client ADD INDEX idx_dolicomptaexpert_client_status (status);
ALTER TABLE llx_dolicomptaexpert_client ADD INDEX idx_dolicomptaexpert_client_collab (fk_user_collab);
