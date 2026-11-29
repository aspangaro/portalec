-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Key definitions for table llx_dolicomptaexpert_revision

ALTER TABLE llx_dolicomptaexpert_revision ADD UNIQUE INDEX uk_dolicomptaexpert_revision_ref (ref);
ALTER TABLE llx_dolicomptaexpert_revision ADD INDEX idx_dolicomptaexpert_revision_client (fk_client, status);
