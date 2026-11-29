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
 * \file		class/dolicomptaexpertlegal.class.php
 * \ingroup	dolicomptaexpert
 * \brief		Legal tracking of a client dossier (statutes, AG, capital, filings).
 */

require_once __DIR__.'/dolicomptaexpertclient.class.php';

/**
 * Class to manage legal events of a dossier
 */
class DoliComptaExpertLegal
{
	/**
	 * @var DoliDB Database handler
	 */
	private $db;

	/**
	 * @var int Id
	 */
	public $id;

	public const STATUS_CLOSED = 0;
	public const STATUS_OPEN = 1;
	public const STATUS_ALERT = 2;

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
	 * Create a legal event
	 *
	 * @param  User $user User that creates
	 * @return int Id of created record, < 0 if KO
	 */
	public function create(User $user): int
	{
		$sql = 'INSERT INTO '.$this->db->prefix().'dolicomptaexpert_legal';
		$sql .= ' (fk_client, legal_type, label, legal_date, next_due_date, status, note_private, fk_user, entity, date_creation)';
		$sql .= ' VALUES ('.((int) $this->fk_client).", '".$this->db->escape($this->legal_type)."'";
		$sql .= ", '".$this->db->escape($this->label)."'";
		$sql .= ', '.(!empty($this->legal_date) ? "'".$this->db->escape($this->legal_date)."'" : 'NULL');
		$sql .= ', '.(!empty($this->next_due_date) ? "'".$this->db->escape($this->next_due_date)."'" : 'NULL');
		$sql .= ', '.(int) ($this->status ?? self::STATUS_OPEN);
		$sql .= ", '".$this->db->escape($this->note_private ?? '')."'";
		$sql .= ', '.(!empty($this->fk_user) ? (int) $this->fk_user : 'NULL');
		$sql .= ', '.(int) ($this->entity ?? 1);
		$sql .= ", '".$this->db->idate(dol_now())."')";

		$result = $this->db->query($sql);
		if (!$result) {
			return -1;
		}

		$this->id = (int) $this->db->last_insert_id($this->db->prefix().'dolicomptaexpert_legal');
		return $this->id;
	}

	/**
	 * Fetch a legal event
	 *
	 * @param  int $id Legal event id
	 * @return int < 0 if KO, 0 if not found, > 0 if OK
	 */
	public function fetch(int $id): int
	{
		$sql = 'SELECT t.rowid, t.fk_client, t.legal_type, t.label, t.legal_date, t.next_due_date, t.status, t.note_private, t.fk_user';
		$sql .= ' FROM '.$this->db->prefix().'dolicomptaexpert_legal as t';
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
		$this->fk_client = (int) $obj->fk_client;
		$this->legal_type = $obj->legal_type;
		$this->label = $obj->label;
		$this->legal_date = $obj->legal_date;
		$this->next_due_date = $obj->next_due_date;
		$this->status = (int) $obj->status;
		$this->note_private = $obj->note_private;
		$this->fk_user = $obj->fk_user ? (int) $obj->fk_user : null;

		return 1;
	}

	/**
	 * Update a legal event
	 *
	 * @return bool True if OK
	 */
	public function update(): bool
	{
		$sql = 'UPDATE '.$this->db->prefix().'dolicomptaexpert_legal SET';
		$sql .= " legal_type = '".$this->db->escape($this->legal_type)."'";
		$sql .= ", label = '".$this->db->escape($this->label)."'";
		$sql .= ', legal_date = '.(!empty($this->legal_date) ? "'".$this->db->escape($this->legal_date)."'" : 'NULL');
		$sql .= ', next_due_date = '.(!empty($this->next_due_date) ? "'".$this->db->escape($this->next_due_date)."'" : 'NULL');
		$sql .= ', status = '.(int) $this->status;
		$sql .= ", note_private = '".$this->db->escape($this->note_private ?? '')."'";
		$sql .= ', fk_user = '.(!empty($this->fk_user) ? (int) $this->fk_user : 'NULL');
		$sql .= ' WHERE rowid = '.((int) $this->id);

		return (bool) $this->db->query($sql);
	}

	/**
	 * Delete a legal event
	 *
	 * @return bool True if OK
	 */
	public function delete(): bool
	{
		$sql = 'DELETE FROM '.$this->db->prefix().'dolicomptaexpert_legal WHERE rowid = '.((int) $this->id);
		return (bool) $this->db->query($sql);
	}

	/**
	 * Load all legal events of a dossier into $this->lines
	 *
	 * @param  int  $fkClient   Client dossier id
	 * @param  bool $onlyOpen    Only open/alert events
	 * @return int               < 0 if KO, number of records if OK
	 */
	public function fetchAllOfClient(int $fkClient, bool $onlyOpen = false): int
	{
		$sql = 'SELECT t.rowid, t.fk_client, t.legal_type, t.label, t.legal_date, t.next_due_date, t.status, t.note_private, t.fk_user';
		$sql .= ' FROM '.$this->db->prefix().'dolicomptaexpert_legal as t';
		$sql .= ' WHERE t.fk_client = '.((int) $fkClient);
		$sql .= ' AND t.entity IN ('.getEntity('dolicomptaexpert_legal').')';
		if ($onlyOpen) {
			$sql .= ' AND t.status >= '.self::STATUS_OPEN;
		}
		$sql .= $this->db->order('t.next_due_date', 'ASC');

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
	 * Load upcoming legal events of all visible dossiers into $this->lines
	 *
	 * @param  User $user    User that must see the events
	 * @param  int  $limit   Max records
	 * @return int            < 0 if KO, number of records if OK
	 */
	public function fetchAllUpcoming(User $user, int $limit = 100): int
	{
		$sql = 'SELECT l.rowid, l.fk_client, l.legal_type, l.label, l.legal_date, l.next_due_date, l.status, c.label as client_label';
		$sql .= ' FROM '.$this->db->prefix().'dolicomptaexpert_legal as l';
		$sql .= ' INNER JOIN '.$this->db->prefix().'dolicomptaexpert_client as c ON c.rowid = l.fk_client';

		$visibleByAll = (!empty($user->admin) || $user->hasRight('dolicomptaexpert', 'client', 'write'));
		if (!$visibleByAll) {
			$sql .= ' LEFT JOIN '.$this->db->prefix().'societe_commerciaux as sc ON sc.fk_soc = c.fk_soc AND sc.fk_user = '.((int) $user->id);
		}

		$sql .= ' WHERE l.entity IN ('.getEntity('dolicomptaexpert_legal').')';
		$sql .= ' AND l.status >= '.self::STATUS_OPEN;
		$sql .= ' AND l.next_due_date IS NOT NULL';

		if (!$visibleByAll) {
			$sql .= ' AND (c.fk_user_collab = '.((int) $user->id).' OR sc.rowid IS NOT NULL)';
		}

		$sql .= $this->db->order('l.next_due_date', 'ASC');
		$sql .= $this->db->plimit(max(1, $limit), 0);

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
	 * Return the label of a legal type
	 *
	 * @param  string $legalType Legal type code
	 * @return string
	 */
	public function getLibType(string $legalType): string
	{
		global $langs;

		$typeLabels = array(
			'statutes' => 'DoliComptaExpertLegalTypeStatutes',
			'ag' => 'DoliComptaExpertLegalTypeAg',
			'capital' => 'DoliComptaExpertLegalTypeCapital',
			'director' => 'DoliComptaExpertLegalTypeDirector',
			'rcs' => 'DoliComptaExpertLegalTypeRcs',
		);

		if (isset($typeLabels[$legalType])) {
			return $langs->transnoentities($typeLabels[$legalType]);
		}
		return $langs->transnoentities('Other');
	}
}
