-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Key definitions for table llx_dolicomptaexpert_fecfile

ALTER TABLE llx_dolicomptaexpert_fecfile ADD UNIQUE INDEX uk_dolicomptaexpert_fecfile_ref (ref, entity);
ALTER TABLE llx_dolicomptaexpert_fecfile ADD INDEX idx_dolicomptaexpert_fecfile_client (fk_client, date_creation);
