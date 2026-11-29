-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Key definitions for table llx_dolicomptaexpert_cache

ALTER TABLE llx_dolicomptaexpert_cache ADD UNIQUE INDEX uk_dolicomptaexpert_cache_resource (fk_client, resource, hash_params);
