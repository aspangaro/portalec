-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Table: llx_dolicomptaexpert_synclog
-- Audit trail of every read/write operation performed by the portal on a
-- client Dolibarr instance (security requirement).

CREATE TABLE llx_dolicomptaexpert_synclog (
	rowid			integer AUTO_INCREMENT PRIMARY KEY,
	fk_client		integer NOT NULL,
	fk_user			integer DEFAULT NULL,					-- portal user that triggered the operation
	operation		varchar(64) NOT NULL,					-- e.g. "indicators.fetch", "ledgerentrylines.lettering"
	direction		varchar(8) NOT NULL,					-- "up" (push to client) or "down" (pull from client)
	http_status		integer DEFAULT NULL,
	result			smallint DEFAULT 1,						-- 1 = ok, 0 = ko
	message		varchar(255) DEFAULT NULL,
	ip				varchar(48) DEFAULT NULL,
	date_creation	datetime DEFAULT NULL
) ENGINE=innodb;
