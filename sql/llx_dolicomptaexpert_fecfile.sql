-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Table: llx_dolicomptaexpert_fecfile
-- FEC files imported into a dossier (for clients not on Dolibarr, or to
-- initialize a dossier coming from another software).

CREATE TABLE llx_dolicomptaexpert_fecfile (
	rowid			integer AUTO_INCREMENT PRIMARY KEY,
	ref				varchar(64) NOT NULL,
	fk_client		integer NOT NULL,
	label			varchar(255),
	filename		varchar(255) NOT NULL,					-- stored filename under dolicomptaexpert/fec/
	filesize		integer DEFAULT NULL,
	nb_entries		integer DEFAULT 0,						-- number of imported FEC lines
	date_start		date DEFAULT NULL,						-- first accounting date found
	date_end		date DEFAULT NULL,						-- last accounting date found
	status			smallint DEFAULT 1,						-- 0 = error, 1 = imported
	note_private	text,
	entity			integer DEFAULT 1,
	date_creation	datetime DEFAULT NULL,
	tms				timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	fk_user_creat	integer DEFAULT NULL
) ENGINE=innodb;
