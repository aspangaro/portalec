-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- This program is free software; you can redistribute it and/or modify
-- it under the terms of the GNU General Public License as published by
-- the Free Software Foundation; either version 3 of the License, or
-- (at your option) any later version.
--
-- Table: llx_dolicomptaexpert_client
-- A remote client Dolibarr instance equipped with the AccountancyToolbox module.

CREATE TABLE llx_dolicomptaexpert_client (
	rowid			integer AUTO_INCREMENT PRIMARY KEY,
	ref				varchar(64) DEFAULT NULL,				-- internal reference of the client dossier
	label			varchar(255) NOT NULL,					-- commercial name of the client company
	siret			varchar(32),							-- company registration number
	dolibarr_url	varchar(255) NOT NULL,					-- root URL of the client Dolibarr
	api_key_encrypted	varchar(512) NOT NULL,				-- encrypted API key of the technical user on the client Dolibarr
	api_user_login	varchar(64),							-- login of the technical user on the client Dolibarr
	fk_soc			integer DEFAULT NULL,					-- optional link to a local third party (the client company)
	status			smallint DEFAULT 1,						-- 0 = suspended, 1 = active, 2 = connection error
	note_public		text,
	note_private	text,
	last_sync		datetime DEFAULT NULL,					-- last successful connection to the client instance
	last_sync_status	varchar(16) DEFAULT NULL,			-- ok / ko
	cache_ttl_indicators	integer DEFAULT 900,			-- cache TTL in seconds for indicators
	cache_ttl_ledger		integer DEFAULT 300,			-- cache TTL in seconds for ledger data
	entity			integer DEFAULT 1,
	date_creation	datetime DEFAULT NULL,
	tms				timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	fk_user_creat	integer DEFAULT NULL,
	import_key		varchar(14) DEFAULT NULL
) ENGINE=innodb;
