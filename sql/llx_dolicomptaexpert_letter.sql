-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Table: llx_dolicomptaexpert_letter
-- Letters of mission (lettre de mission) generated for a client dossier,
-- prefilled with the indicators of the dossier.

CREATE TABLE llx_dolicomptaexpert_letter (
	rowid			integer AUTO_INCREMENT PRIMARY KEY,
	ref				varchar(64) NOT NULL,
	fk_client		integer NOT NULL,
	letter_type		varchar(32) NOT NULL DEFAULT 'mission',	-- 'mission', 'renewal', 'addon'
	title			varchar(255),
	mission_start	date DEFAULT NULL,
	mission_end		date DEFAULT NULL,
	fee_amount		double DEFAULT NULL,					-- annual fee of the firm
	indicators_snapshot	text,							-- JSON snapshot of the dossier indicators at generation time
	template_name	varchar(128) DEFAULT 'letter_of_mission',-- ODT template used
	filename		varchar(255),							-- generated document filename
	status			smallint DEFAULT 0,						-- 0 = draft, 1 = generated, 2 = sent, 3 = signed
	date_sent		datetime DEFAULT NULL,
	date_signed		date DEFAULT NULL,
	note_private	text,
	entity			integer DEFAULT 1,
	date_creation	datetime DEFAULT NULL,
	tms				timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	fk_user_creat	integer DEFAULT NULL
) ENGINE=innodb;
