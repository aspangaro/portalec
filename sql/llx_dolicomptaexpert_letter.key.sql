-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Key definitions for table llx_dolicomptaexpert_letter

ALTER TABLE llx_dolicomptaexpert_letter ADD UNIQUE INDEX uk_dolicomptaexpert_letter_ref (ref, entity);
ALTER TABLE llx_dolicomptaexpert_letter ADD INDEX idx_dolicomptaexpert_letter_client (fk_client, status);
