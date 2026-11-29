-- Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
--
-- Table: llx_dolicomptaexpert_deadline
-- Fiscal deadlines of the connected client dossiers, with the split of the
-- declaration responsibility between the client and the firm.

CREATE TABLE llx_dolicomptaexpert_deadline (
	rowid			integer AUTO_INCREMENT PRIMARY KEY,
	fk_client		integer NOT NULL,
	deadline_type	varchar(32) NOT NULL,					-- 'tva', 'is', 'cfe', 'cvae', 'das2', 'other'
	label			varchar(255) NOT NULL,
	period			varchar(64),							-- e.g. 'Janvier 2026', 'T1 2026'
	due_date		date NOT NULL,
	amount			double DEFAULT NULL,					-- estimated amount to declare/pay
	responsibility	varchar(8) NOT NULL DEFAULT 'client',	-- 'client' or 'firm' (firm in charge of the declaration)
	status			smallint DEFAULT 0,						-- 0 = to do, 1 = transmitted, 2 = done
	date_transmitted datetime DEFAULT NULL,
	date_done		datetime DEFAULT NULL,
	declared_ref	varchar(64),							-- declaration reference pushed to the client
	fk_user			integer DEFAULT NULL,					-- collaborator that did the action
	note_private	text,
	entity			integer DEFAULT 1,
	date_creation	datetime DEFAULT NULL,
	tms				timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=innodb;
