<?php
/* Copyright (C) 2026 Alexandre Spangaro <alexandre@inovea-conseil.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

/**
 * \file		class/dolicomptaexpertfec.class.php
 * \ingroup	dolicomptaexpert
 * \brief		Import and browse of FEC files (Fichier des Ecritures Comptables)
 *				for clients not on Dolibarr or to initialize a dossier coming
 *				from another software.
 */

require_once __DIR__.'/dolicomptaexpertclient.class.php';

/**
 * Class to manage FEC file imports
 *
 * Standard FEC text format: one entry line per line, 18 columns separated
 * by tabs: JournalCode, JournalLib, EcritureNum, EcritureDate, CompteNum,
 * CompteLib, CompAuxNum, CompAuxLib, PieceRef, PieceDate, EcritureLib,
 * Debit, Credit, EcritureLet, DateLet, ValidDate, Montantdevise, Idevise.
 */
class DoliComptaExpertFec
{
	/**
	 * @var DoliDB Database handler
	 */
	private $db;

	/**
	 * @var int Id of the fec file record
	 */
	public $id;

	/**
	 * @var string Error message
	 */
	public $error = '';

	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct(DoliDB $db)
	{
		$this->db = $db;
	}

	/**
	 * Import a uploaded FEC file into a dossier: store the file and parse
	 * its lines into llx_dolicomptaexpert_fecentry.
	 *
	 * @param  string $sourcePath Temporary path of the uploaded file ($_FILES tmp_name)
	 * @param  string $originalFilename Original filename
	 * @param  int    $fkClient   Client dossier id
	 * @param  User   $user       User that imports
	 * @return int Id of the created fec file record, < 0 if KO
	 */
	public function importFile(string $sourcePath, string $originalFilename, int $fkClient, User $user): int
	{
		global $conf;

		if (!(function_exists('dol_is_file') ? dol_is_file($sourcePath) : is_file($sourcePath)) || $fkClient <= 0) {
			$this->error = 'ErrorFileNotFound';
			return -1;
		}

		$uploadDir = DOL_DATA_ROOT.'/dolicomptaexpert/fec/'.((int) $fkClient);
		if (!(function_exists('dol_is_dir') ? dol_is_dir($uploadDir) : is_dir($uploadDir))) {
			dol_mkdir($uploadDir);
		}

		$storedFilename = dol_sanitizeFileName(dol_print_date(dol_now(), '%Y%m%d%H%M%S').'_'.dol_basename($originalFilename));
		$destPath = $uploadDir.'/'.$storedFilename;
		$moveResult = dol_move($sourcePath, $destPath, 1, 0, 1, 0);
		if (!$moveResult && !(function_exists('dol_is_file') ? dol_is_file($destPath) : is_file($destPath))) {
			$this->error = 'ErrorFailedToCopyFile';
			return -1;
		}

		$fecFileRef = 'FEC'.dol_print_date(dol_now(), '%y%m%d%H%M%S');
		$fileSize = (int) dol_filesize($destPath);

		$sql = 'INSERT INTO '.$this->db->prefix().'dolicomptaexpert_fecfile';
		$sql .= ' (ref, fk_client, label, filename, filesize, status, entity, date_creation, fk_user_creat)';
		$sql .= " VALUES ('".$this->db->escape($fecFileRef)."', ".((int) $fkClient);
		$sql .= ", '".$this->db->escape(dol_basename($originalFilename))."'";
		$sql .= ", '".$this->db->escape($storedFilename)."'";
		$sql .= ', '.(int) $fileSize.', 1, '.(int) ($conf->entity ?? 1);
		$sql .= ", '".$this->db->idate(dol_now())."', ".((int) $user->id).')';

		$this->db->begin();
		$result = $this->db->query($sql);
		if (!$result) {
			$this->error = $this->db->lasterror();
			$this->db->rollback();
			return -1;
		}
		$fecFileId = (int) $this->db->last_insert_id($this->db->prefix().'dolicomptaexpert_fecfile');
		$this->id = $fecFileId;

		$nbEntries = $this->parseFile($destPath, $fecFileId, $fkClient);
		if ($nbEntries < 0) {
			$this->db->rollback();
			$this->error = 'DoliComptaExpertErrFecParse';
			return -1;
		}

		$sqlUpdateFile = 'UPDATE '.$this->db->prefix().'dolicomptaexpert_fecfile';
		$sqlUpdateFile .= ' SET nb_entries = '.((int) $nbEntries);
		$sqlUpdateFile .= ", date_start = (SELECT MIN(fe.ecriture_date) FROM ".$this->db->prefix()."dolicomptaexpert_fecentry as fe WHERE fe.fk_fecfile = ".((int) $fecFileId).')';
		$sqlUpdateFile .= ", date_end = (SELECT MAX(fe.ecriture_date) FROM ".$this->db->prefix()."dolicomptaexpert_fecentry as fe WHERE fe.fk_fecfile = ".((int) $fecFileId).')';
		$sqlUpdateFile .= ' WHERE rowid = '.((int) $fecFileId);
		$this->db->query($sqlUpdateFile);

		$this->db->commit();

		return $fecFileId;
	}

	/**
	 * Parse a FEC text file and insert its lines. Lines are inserted in a
	 * single multi-values INSERT per chunk to stay fast on big files.
	 *
	 * @param  string $filePath  Path of the stored FEC file
	 * @param  int    $fecFileId Fec file record id
	 * @param  int    $fkClient  Client dossier id
	 * @return int Number of imported entries, < 0 if KO
	 */
	public function parseFile(string $filePath, int $fecFileId, int $fkClient): int
	{
		$handle = fopen($filePath, 'r');
		if (!$handle) {
			return -1;
		}

		$nbEntries = 0;
		$chunkValues = array();
		$nowSql = $this->db->idate(dol_now());

		while (($line = fgets($handle)) !== false) {
			$line = trim($line);
			if ($line === '') {
				continue;
			}
			// Skip the header line (contains "JournalCode" or "JournalCode")
			if (strpos($line, 'JournalCode') !== false) {
				continue;
			}

			$columns = explode("\t", $line);
			if (count($columns) < 13) {
				// Try semicolon for non standard exports
				$columns = explode(';', $line);
			}
			if (count($columns) < 13) {
				continue;
			}

			// Standard FEC column order
			$journalCode = $this->db->escape(dol_substr(trim($columns[0]), 0, 32));
			$journalLib = $this->db->escape(dol_substr(trim($columns[1]), 0, 128));
			$ecritureNum = $this->db->escape(dol_substr(trim($columns[2]), 0, 64));
			$ecritureDate = $this->db->escape($this->formatFecDate(trim($columns[3])));
			$compteNum = $this->db->escape(dol_substr(trim($columns[4]), 0, 64));
			$compteLib = $this->db->escape(dol_substr(trim($columns[5]), 0, 255));
			$pieceRef = $this->db->escape(dol_substr(trim($columns[8]), 0, 128));
			$pieceDate = !empty($columns[9]) ? $this->db->escape($this->formatFecDate(trim($columns[9]))) : 'NULL';
			$labelOperation = $this->db->escape(dol_substr(trim($columns[10]), 0, 1000));
			$debit = (float) price2num(trim($columns[11]));
			$credit = (float) price2num(trim($columns[12]));
			$ecritureLet = isset($columns[13]) ? $this->db->escape(dol_substr(trim($columns[13]), 0, 64)) : '';
			$validationDate = isset($columns[15]) && trim($columns[15]) !== '' ? $this->db->escape($this->formatFecDate(trim($columns[15]))) : 'NULL';

			if ($ecritureDate === 'NULL' || $compteNum === '') {
				continue;
			}

			$chunkValues[] = '('.((int) $fecFileId).', '.((int) $fkClient).", '".$ecritureNum."', '".$ecritureDate."'";
			$chunkValues[] = "'".$compteNum."', '".$compteLib."', '".$journalCode."', '".$journalLib."'";
			$chunkValues[] = ", '".$pieceRef."', ".($pieceDate === 'NULL' ? 'NULL' : "'".$pieceDate."'").", '".$labelOperation."'";
			$chunkValues[] = ', '.(float) $debit.', '.(float) $credit.", '".$ecritureLet."'";
			$chunkValues[] = ', '.($validationDate === 'NULL' ? 'NULL' : "'".$validationDate."'").", '".$nowSql."')";

			$nbEntries++;

			// Flush by chunks of 200 entries
			if ($nbEntries % 200 === 0) {
				if (!$this->flushEntries($chunkValues)) {
					fclose($handle);
					return -1;
				}
				$chunkValues = array();
			}
		}

		fclose($handle);

		if (!empty($chunkValues) && !$this->flushEntries($chunkValues)) {
			return -1;
		}

		return $nbEntries;
	}

	/**
	 * Insert a chunk of fecentry rows
	 *
	 * @param  array<int,string> $chunkValues Values of the rows to insert
	 * @return bool True if OK
	 */
	private function flushEntries(array $chunkValues): bool
	{
		if (empty($chunkValues)) {
			return true;
		}
		// The chunk was built as consecutive partial strings: group them per row (7 parts per row)
		$rowParts = array();
		$partsPerRow = 7;
		$partsCount = count($chunkValues);
		for ($offset = 0; $offset < $partsCount; $offset += $partsPerRow) {
			$rowParts[] = implode('', array_slice($chunkValues, $offset, $partsPerRow));
		}

		$sql = 'INSERT INTO '.$this->db->prefix().'dolicomptaexpert_fecentry';
		$sql .= ' (fk_fecfile, fk_client, ecriture_num, ecriture_date, compte_num, compte_lib, journal_code, journal_lib,';
		$sql .= ' piece_ref, piece_date, label_operation, debit, credit, ecriture_let, validation_date, date_creation)';
		$sql .= ' VALUES '.implode(', ', $rowParts);

		return (bool) $this->db->query($sql);
	}

	/**
	 * Convert a FEC date (YYYYMMDD) into a SQL date (YYYY-MM-DD)
	 *
	 * @param  string $dateValue Raw date from the FEC file
	 * @return string SQL date or NULL string
	 */
	private function formatFecDate(string $dateValue): string
	{
		if (strlen($dateValue) === 8 && ctype_digit($dateValue)) {
			return substr($dateValue, 0, 4).'-'.substr($dateValue, 4, 2).'-'.substr($dateValue, 6, 2);
		}
		if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateValue)) {
			return $dateValue;
		}
		return 'NULL';
	}

	/**
	 * Load the fec files of a dossier into $this->lines
	 *
	 * @param  int $fkClient Client dossier id
	 * @return int            < 0 if KO, number of records if OK
	 */
	public function fetchAllFilesOfClient(int $fkClient): int
	{
		$sql = 'SELECT t.rowid, t.ref, t.label, t.filename, t.filesize, t.nb_entries, t.date_start, t.date_end, t.status, t.date_creation';
		$sql .= ' FROM '.$this->db->prefix().'dolicomptaexpert_fecfile as t';
		$sql .= ' WHERE t.fk_client = '.((int) $fkClient);
		$sql .= ' AND t.entity IN ('.getEntity('dolicomptaexpert_fecfile').')';
		$sql .= $this->db->order('t.date_creation', 'DESC');

		$result = $this->db->query($sql);
		if (!$result) {
			return -1;
		}

		$this->lines = array();
		while ($obj = $this->db->fetch_object($result)) {
			$this->lines[(int) $obj->rowid] = $obj;
		}

		return count($this->lines);
	}

	/**
	 * Browse the entries of a dossier (page by page, like the remote ledger)
	 *
	 * @param  int    $fkClient Client dossier id
	 * @param  int    $page     Page number (0 based)
	 * @param  int    $pageSize Page size
	 * @return array<int,array<string,mixed>> The entries of the page, empty array if KO
	 */
	public function fetchEntriesOfClient(int $fkClient, int $page = 0, int $pageSize = 100): array
	{
		$sql = 'SELECT fe.rowid, fe.ecriture_num, fe.ecriture_date, fe.compte_num, fe.compte_lib, fe.journal_code,';
		$sql .= ' fe.piece_ref, fe.label_operation, fe.debit, fe.credit, fe.ecriture_let';
		$sql .= ' FROM '.$this->db->prefix().'dolicomptaexpert_fecentry as fe';
		$sql .= ' WHERE fe.fk_client = '.((int) $fkClient);
		$sql .= $this->db->order('fe.ecriture_date, fe.rowid', 'ASC');
		$sql .= $this->db->plimit(max(1, $pageSize), max(0, $page) * max(1, $pageSize));

		$result = $this->db->query($sql);
		if (!$result) {
			return array();
		}

		$entries = array();
		while ($obj = $this->db->fetch_object($result)) {
			$entries[] = array(
				'id' => (int) $obj->rowid,
				'ecriture_num' => $obj->ecriture_num,
				'ecriture_date' => $obj->ecriture_date,
				'compte_num' => $obj->compte_num,
				'compte_lib' => $obj->compte_lib,
				'journal_code' => $obj->journal_code,
				'piece_ref' => $obj->piece_ref,
				'label_operation' => $obj->label_operation,
				'debit' => (float) $obj->debit,
				'credit' => (float) $obj->credit,
				'ecriture_let' => $obj->ecriture_let,
			);
		}

		return $entries;
	}

	/**
	 * Compute the trial balance of the imported FEC entries of a dossier
	 *
	 * @param  int $fkClient Client dossier id
	 * @return array<int,array<string,mixed>> Trial balance per account, empty array if KO
	 */
	public function computeTrialBalance(int $fkClient): array
	{
		$sql = 'SELECT fe.compte_num, MAX(fe.compte_lib) as compte_lib, SUM(fe.debit) as debit, SUM(fe.credit) as credit';
		$sql .= ' FROM '.$this->db->prefix().'dolicomptaexpert_fecentry as fe';
		$sql .= ' WHERE fe.fk_client = '.((int) $fkClient);
		$sql .= ' GROUP BY fe.compte_num';
		$sql .= $this->db->order('fe.compte_num', 'ASC');

		$result = $this->db->query($sql);
		if (!$result) {
			return array();
		}

		$balance = array();
		while ($obj = $this->db->fetch_object($result)) {
			$debitTotal = (float) $obj->debit;
			$creditTotal = (float) $obj->credit;
			$balance[] = array(
				'compte_num' => $obj->compte_num,
				'compte_lib' => $obj->compte_lib,
				'debit' => $debitTotal,
				'credit' => $creditTotal,
				'solde' => $debitTotal - $creditTotal,
			);
		}

		return $balance;
	}
}
