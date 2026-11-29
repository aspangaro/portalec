-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Table: llx_dolicomptaexpert_legal
-- Legal tracking of a client dossier (statutes, AG, deposit of acts...).

CREATE TABLE llx_dolicomptaexpert_legal (
	rowid			integer AUTO_INCREMENT PRIMARY KEY,
	fk_client		integer NOT NULL,
	legal_type		varchar(32) NOT NULL,					-- 'statutes', 'ag', 'capital', 'director', 'rcs', 'other'
	label			varchar(255) NOT NULL,
	legal_date		date DEFAULT NULL,						-- date of the event/legal act
	next_due_date	date DEFAULT NULL,						-- next legal due date (AG to hold, filing...)
	status			smallint DEFAULT 1,						-- 0 = closed, 1 = open, 2 = alert
	note_private	text,
	fk_user			integer DEFAULT NULL,					-- collaborator in charge
	entity			integer DEFAULT 1,
	date_creation	datetime DEFAULT NULL,
	tms				timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=innodb;
