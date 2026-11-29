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
 * \file		class/dolicomptaexpertletter.class.php
 * \ingroup	dolicomptaexpert
 * \brief		Letters of mission generated for client dossiers.
 */

require_once __DIR__.'/dolicomptaexpertclient.class.php';

/**
 * Class to manage letters of mission
 *
 * The letter is generated from an ODT template stored in the module
 * doctemplates directory (placeholder based generation).
 */
class DoliComptaExpertLetter
{
	/**
	 * @var DoliDB Database handler
	 */
	private $db;

	/**
	 * @var int Id
	 */
	public $id;

	public const STATUS_DRAFT = 0;
	public const STATUS_GENERATED = 1;
	public const STATUS_SENT = 2;
	public const STATUS_SIGNED = 3;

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
	 * Create a letter record
	 *
	 * @param  User $user User that creates
	 * @return int Id of created record, < 0 if KO
	 */
	public function create(User $user): int
	{
		$this->ref = !empty($this->ref) ? $this->ref : 'LET'.dol_print_date(dol_now(), '%y%m%d%H%M%S');

		$sql = 'INSERT INTO '.$this->db->prefix().'dolicomptaexpert_letter';
		$sql .= ' (ref, fk_client, letter_type, title, mission_start, mission_end, fee_amount, indicators_snapshot, template_name, status, note_private, entity, date_creation, fk_user_creat)';
		$sql .= ' VALUES ('."'".$this->db->escape($this->ref)."'";
		$sql .= ', '.((int) $this->fk_client);
		$sql .= ", '".$this->db->escape($this->letter_type ?? 'mission')."'";
		$sql .= ", '".$this->db->escape($this->title ?? '')."'";
		$sql .= ', '.(!empty($this->mission_start) ? "'".$this->db->escape($this->mission_start)."'" : 'NULL');
		$sql .= ', '.(!empty($this->mission_end) ? "'".$this->db->escape($this->mission_end)."'" : 'NULL');
		$sql .= ', '.(isset($this->fee_amount) && $this->fee_amount !== '' ? (float) $this->fee_amount : 'NULL');
		$sql .= ", '".$this->db->escape($this->indicators_snapshot ?? '')."'";
		$sql .= ", '".$this->db->escape($this->template_name ?? 'letter_of_mission')."'";
		$sql .= ', '.(int) ($this->status ?? self::STATUS_DRAFT);
		$sql .= ", '".$this->db->escape($this->note_private ?? '')."'";
		$sql .= ', '.(int) ($this->entity ?? 1);
		$sql .= ", '".$this->db->idate(dol_now())."'";
		$sql .= ', '.((int) $user->id).')';

		$result = $this->db->query($sql);
		if (!$result) {
			return -1;
		}

		$this->id = (int) $this->db->last_insert_id($this->db->prefix().'dolicomptaexpert_letter');
		return $this->id;
	}

	/**
	 * Fetch a letter
	 *
	 * @param  int $id Letter id
	 * @return int < 0 if KO, 0 if not found, > 0 if OK
	 */
	public function fetch(int $id): int
	{
		$sql = 'SELECT t.rowid, t.ref, t.fk_client, t.letter_type, t.title, t.mission_start, t.mission_end,';
		$sql .= ' t.fee_amount, t.indicators_snapshot, t.template_name, t.filename, t.status, t.date_sent, t.date_signed, t.note_private';
		$sql .= ' FROM '.$this->db->prefix().'dolicomptaexpert_letter as t';
		$sql .= ' WHERE t.rowid = '.((int) $id);

		$result = $this->db->query($sql);
		if (!$result) {
			return -1;
		}
		$obj = $this->db->fetch_object($result);
		if (!$obj) {
			return 0;
		}

		$this->id = (int) $obj->rowid;
		$this->ref = $obj->ref;
		$this->fk_client = (int) $obj->fk_client;
		$this->letter_type = $obj->letter_type;
		$this->title = $obj->title;
		$this->mission_start = $obj->mission_start;
		$this->mission_end = $obj->mission_end;
		$this->fee_amount = $obj->fee_amount !== null ? (float) $obj->fee_amount : null;
		$this->indicators_snapshot = $obj->indicators_snapshot;
		$this->template_name = $obj->template_name;
		$this->filename = $obj->filename;
		$this->status = (int) $obj->status;
		$this->date_sent = $this->db->jdate($obj->date_sent);
		$this->date_signed = $obj->date_signed;
		$this->note_private = $obj->note_private;

		return 1;
	}

	/**
	 * Load letters of a dossier into $this->lines
	 *
	 * @param  int $fkClient Client dossier id (0 = all visible dossiers)
	 * @return int            < 0 if KO, number of records if OK
	 */
	public function fetchAllOfClient(int $fkClient = 0): int
	{
		$sql = 'SELECT t.rowid, t.ref, t.fk_client, t.letter_type, t.title, t.mission_start, t.mission_end, t.fee_amount, t.status, t.date_sent, t.date_signed,';
		$sql .= ' c.label as client_label';
		$sql .= ' FROM '.$this->db->prefix().'dolicomptaexpert_letter as t';
		$sql .= ' INNER JOIN '.$this->db->prefix().'dolicomptaexpert_client as c ON c.rowid = t.fk_client';
		$sql .= ' WHERE t.entity IN ('.getEntity('dolicomptaexpert_letter').')';
		if ($fkClient > 0) {
			$sql .= ' AND t.fk_client = '.((int) $fkClient);
		}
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
	 * Set the status of the letter
	 *
	 * @param  int    $status New status
	 * @return bool True if OK
	 */
	public function setStatus(int $status): bool
	{
		$sql = 'UPDATE '.$this->db->prefix().'dolicomptaexpert_letter SET status = '.((int) $status);
		if ($status == self::STATUS_SENT) {
			$sql .= ", date_sent = '".$this->db->idate(dol_now())."'";
		}
		$sql .= ' WHERE rowid = '.((int) $this->id);

		$this->status = $status;
		return (bool) $this->db->query($sql);
	}

	/**
	 * Generate the ODT document of the letter from the module template
	 * (doctemplates/letter_of_mission.odt), prefilled with the dossier data
	 * and its indicators.
	 *
	 * @param  DoliComptaExpertClient $client     Client dossier
	 * @param  array<string,mixed>    $indicators Decoded indicators of the dossier (may be empty)
	 * @param  User                   $user       User that generates
	 * @return string Filename of the generated document, '' if KO
	 */
	public function generateDocument(DoliComptaExpertClient $client, array $indicators, User $user): string
	{
		global $conf, $langs;

		$templatePath = __DIR__.'/../doctemplates/'.($this->template_name ?: 'letter_of_mission').'.odt';
		if (!(function_exists('dol_is_file') ? dol_is_file($templatePath) : is_file($templatePath))) {
			$this->error = 'DoliComptaExpertErrLetterTemplateMissing';
			return '';
		}

		$destdir = $conf->dolicomptaexpert->multidir_output[$conf->entity ?? 1] ?? '';
		if (empty($destdir)) {
			$destdir = DOL_DATA_ROOT.'/dolicomptaexpert';
		}
		$destdir .= '/letters/'.((int) $client->id);
		if (!(function_exists('dol_is_dir') ? dol_is_dir($destdir) : is_dir($destdir))) {
			dol_mkdir($destdir);
		}

		$indicatorsDecoded = is_string($this->indicators_snapshot) && $this->indicators_snapshot !== ''
			? (array) json_decode($this->indicators_snapshot, true) : $indicators;

		$replacementArray = array(
			'CLIENT_NAME' => $client->label,
			'CLIENT_SIRET' => (string) ($client->siret ?? ''),
			'CLIENT_REF' => $client->ref,
			'LETTER_REF' => $this->ref,
			'LETTER_TITLE' => (string) ($this->title ?? ''),
			'LETTER_TYPE' => (string) ($this->letter_type ?? 'mission'),
			'MISSION_START' => (string) ($this->mission_start ?? ''),
			'MISSION_END' => (string) ($this->mission_end ?? ''),
			'FEE_AMOUNT' => isset($this->fee_amount) ? price($this->fee_amount) : '',
			'UNBALANCED_ENTRIES' => (string) ($indicatorsDecoded['unbalanced_entries'] ?? ''),
			'DUPLICATE_ENTRIES' => (string) ($indicatorsDecoded['duplicate_entries'] ?? ''),
			'OVERDUE_INVOICES' => (string) ($indicatorsDecoded['overdue_invoices'] ?? ''),
			'CA_CURRENT' => isset($indicatorsDecoded['ca']['current']) ? price($indicatorsDecoded['ca']['current']) : '',
			'DATE_TODAY' => dol_print_date(dol_now(), 'day'),
			'FIRM_NAME' => getDolGlobalString('MAIN_INFO_SOCIETE_NOM'),
		);

		$generatedContent = file_get_contents($templatePath);
		if ($generatedContent === false) {
			$this->error = 'DoliComptaExpertErrLetterTemplateMissing';
			return '';
		}

		// Replace the placeholders inside the ODT XML parts (text/segment)
		foreach ($replacementArray as $placeholderKey => $placeholderValue) {
			$generatedContent = str_replace('{'.$placeholderKey.'}', $placeholderValue, $generatedContent);
		}

		$filename = dol_sanitizeFileName($this->ref).'-'.dol_print_date(dol_now(), '%Y%m%d%H%M%S').'.odt';
		$destfile = $destdir.'/'.$filename;

		$fileHandle = fopen($destfile, 'wb');
		if (!$fileHandle) {
			$this->error = 'ErrorFailedToWriteFile';
			return '';
		}
		fwrite($fileHandle, $generatedContent);
		fclose($fileHandle);

		$sql = 'UPDATE '.$this->db->prefix().'dolicomptaexpert_letter';
		$sql .= " SET filename = '".$this->db->escape($filename)."', status = ".self::STATUS_GENERATED;
		$sql .= ' WHERE rowid = '.((int) $this->id);
		$this->db->query($sql);

		$this->filename = $filename;
		$this->status = self::STATUS_GENERATED;

		$client->logSync('letter.generate', 'local', null, true, $this->ref);

		return $filename;
	}

	/**
	 * Return the status label
	 *
	 * @param  int $status Status code
	 * @return string
	 */
	public function getLibStatus(int $status): string
	{
		global $langs;

		$statusLabels = array(
			self::STATUS_DRAFT => 'DoliComptaExpertLetterStatusDraft',
			self::STATUS_GENERATED => 'DoliComptaExpertLetterStatusGenerated',
			self::STATUS_SENT => 'DoliComptaExpertLetterStatusSent',
			self::STATUS_SIGNED => 'DoliComptaExpertLetterStatusSigned',
		);

		return $langs->transnoentities($statusLabels[$status] ?? 'DoliComptaExpertLetterStatusDraft');
	}
}
