-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Table: llx_dolicomptaexpert_cache
-- Cached payloads of data fetched from remote client Dolibarr instances.
-- One row per (client, resource). Payload is stored as JSON to avoid pulling
-- the whole dossier of a client at each portal request.

CREATE TABLE llx_dolicomptaexpert_cache (
	rowid			integer AUTO_INCREMENT PRIMARY KEY,
	fk_client		integer NOT NULL,
	resource		varchar(64) NOT NULL,					-- resource key, e.g. "indicators", "trialbalance", "ledger"
	hash_params		varchar(64) NOT NULL,				-- hash of the request parameters (fiscal year, filters, page)
	payload			longtext NOT NULL,						-- JSON encoded payload
	date_fetch		datetime NOT NULL,						-- date the payload was fetched from the client instance
	ttl				integer NOT NULL DEFAULT 300,			-- validity of the payload in seconds
	tms				timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=innodb;
