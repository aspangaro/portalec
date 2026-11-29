-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Key definitions for table llx_dolicomptaexpert_fecentry

ALTER TABLE llx_dolicomptaexpert_fecentry ADD INDEX idx_dolicomptaexpert_fecentry_file (fk_fecfile, ecriture_date);
ALTER TABLE llx_dolicomptaexpert_fecentry ADD INDEX idx_dolicomptaexpert_fecentry_client (fk_client, compte_num);
