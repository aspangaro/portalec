-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Table: llx_dolicomptaexpert_revision
-- Review (accounting dossier revision) of a client, driven by the accounting expert.

CREATE TABLE llx_dolicomptaexpert_revision (
	rowid			integer AUTO_INCREMENT PRIMARY KEY,
	ref				varchar(64) NOT NULL,
	fk_client		integer NOT NULL,
	fiscalyear_start	date DEFAULT NULL,
	fiscalyear_end		date DEFAULT NULL,
	status			smallint DEFAULT 0,						-- 0 = draft, 1 = in progress, 2 = reviewed, 3 = validated (teledeclaration ready)
	note_private	text,
	date_creation	datetime DEFAULT NULL,
	date_valid		datetime DEFAULT NULL,
	fk_user_valid	integer DEFAULT NULL,
	tms				timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	import_key		varchar(14) DEFAULT NULL
) ENGINE=innodb;
