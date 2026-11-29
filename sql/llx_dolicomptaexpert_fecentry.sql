-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Table: llx_dolicomptaexpert_fecentry
-- Parsed entries of an imported FEC file (standard FEC: 18 columns, tab separated).

CREATE TABLE llx_dolicomptaexpert_fecentry (
	rowid			integer AUTO_INCREMENT PRIMARY KEY,
	fk_fecfile		integer NOT NULL,
	fk_client		integer NOT NULL,
	ecriture_num	varchar(64) NOT NULL,
	ecriture_date	date NOT NULL,
	compte_num		varchar(64) NOT NULL,
	compte_lib		varchar(255),
	journal_code	varchar(32),
	journal_lib		varchar(128),
	piece_ref		varchar(128),
	piece_date		date DEFAULT NULL,
	label_operation	text,
	debit			double DEFAULT 0,
	credit			double DEFAULT 0,
	ecriture_let	varchar(64),
	validation_date	date DEFAULT NULL,
	monnaie		varchar(3) DEFAULT 'EUR',
	id_journal		integer DEFAULT NULL,
	date_creation	datetime DEFAULT NULL
) ENGINE=innodb;
