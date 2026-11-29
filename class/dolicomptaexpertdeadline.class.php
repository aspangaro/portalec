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
 * \file		class/dolicomptaexpertdeadline.class.php
 * \ingroup	dolicomptaexpert
 * \brief		Fiscal deadlines of the connected client dossiers, with the
 *				split of declaration responsibility between client and firm.
 */

require_once __DIR__.'/dolicomptaexpertclient.class.php';

/**
 * Class to manage dossier deadlines
 */
class DoliComptaExpertDeadline
{
	/**
	 * @var DoliDB Database handler
	 */
	private $db;

	/**
	 * @var int Id
	 */
	public $id;

	public const STATUS_TODO = 0;
	public const STATUS_TRANSMITTED = 1;
	public const STATUS_DONE = 2;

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
	 * Create a deadline
	 *
	 * @return int Id of created record, < 0 if KO
	 */
	public function create(): int
	{
		$sql = 'INSERT INTO '.$this->db->prefix().'dolicomptaexpert_deadline';
		$sql .= ' (fk_client, deadline_type, label, period, due_date, amount, responsibility, status, entity, date_creation)';
		$sql .= ' VALUES ('.((int) $this->fk_client).", '".$this->db->escape($this->deadline_type)."'";
		$sql .= ", '".$this->db->escape($this->label)."', '".$this->db->escape($this->period ?? '')."'";
		$sql .= ", '".$this->db->escape($this->due_date)."'";
		$sql .= ', '.(isset($this->amount) && $this->amount !== '' ? (float) $this->amount : 'NULL');
		$sql .= ", '".$this->db->escape($this->responsibility ?? 'client')."'";
		$sql .= ', '.(int) ($this->status ?? self::STATUS_TODO);
		$sql .= ', '.(int) ($this->entity ?? 1);
		$sql .= ", '".$this->db->idate(dol_now())."')";

		$result = $this->db->query($sql);
		if (!$result) {
			if ($this->db->lasterrno() == 'DB_ERROR_RECORD_ALREADY_EXISTS') {
				// Already known deadline (unique index), ignore silently
				return 0;
			}
			return -1;
		}

		return (int) $this->db->last_insert_id($this->db->prefix().'dolicomptaexpert_deadline');
	}

	/**
	 * Fetch a deadline
	 *
	 * @param  int $id Deadline id
	 * @return int < 0 if KO, 0 if not found, > 0 if OK
	 */
	public function fetch(int $id): int
	{
		$sql = 'SELECT t.rowid, t.fk_client, t.deadline_type, t.label, t.period, t.due_date, t.amount,';
		$sql .= ' t.responsibility, t.status, t.date_transmitted, t.date_done, t.declared_ref, t.fk_user, t.note_private';
		$sql .= ' FROM '.$this->db->prefix().'dolicomptaexpert_deadline as t';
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
		$this->deadline_type = $obj->deadline_type;
		$this->label = $obj->label;
		$this->period = $obj->period;
		$this->due_date = $obj->due_date;
		$this->amount = $obj->amount !== null ? (float) $obj->amount : null;
		$this->responsibility = $obj->responsibility;
		$this->status = (int) $obj->status;
		$this->date_transmitted = $this->db->jdate($obj->date_transmitted);
		$this->date_done = $this->db->jdate($obj->date_done);
		$this->declared_ref = $obj->declared_ref;
		$this->fk_user = $obj->fk_user ? (int) $obj->fk_user : null;
		$this->note_private = $obj->note_private;

		return 1;
	}

	/**
	 * Load upcoming deadlines into $this->lines, restricted to the dossiers
	 * visible by the user.
	 *
	 * @param  User   $user           User that must see the deadlines
	 * @param  int    $limit          Max records
	 * @param  string $typeFilter     Filter on deadline_type ('' = all)
	 * @param  string $respFilter     Filter on responsibility ('' = all, 'client', 'firm')
	 * @param  bool   $onlyTodo       Only status to do
	 * @return int                     < 0 if KO, number of records if OK
	 */
	public function fetchAllUpcoming(User $user, int $limit = 100, string $typeFilter = '', string $respFilter = '', bool $onlyTodo = true): int
	{
		$sql = 'SELECT d.rowid, d.fk_client, d.deadline_type, d.label, d.period, d.due_date, d.amount,';
		$sql .= ' d.responsibility, d.status, d.date_transmitted, d.date_done, c.label as client_label, c.ref as client_ref';
		$sql .= ' FROM '.$this->db->prefix().'dolicomptaexpert_deadline as d';
		$sql .= ' INNER JOIN '.$this->db->prefix().'dolicomptaexpert_client as c ON c.rowid = d.fk_client';
		$visibleByAll = (!empty($user->admin) || $user->hasRight('dolicomptaexpert', 'client', 'write'));
		if (!$visibleByAll) {
			$sql .= ' LEFT JOIN '.$this->db->prefix().'societe_commerciaux as sc ON sc.fk_soc = c.fk_soc AND sc.fk_user = '.((int) $user->id);
		}

		$sql .= ' WHERE d.entity IN ('.getEntity('dolicomptaexpert_deadline').')';

		if (!$visibleByAll) {
			$sql .= ' AND (c.fk_user_collab = '.((int) $user->id).' OR sc.rowid IS NOT NULL)';
		}

		if ($onlyTodo) {
			$sql .= ' AND d.status < '.self::STATUS_DONE;
		}
		if ($typeFilter !== '') {
			$sql .= " AND d.deadline_type = '".$this->db->escape($typeFilter)."'";
		}
		if ($respFilter !== '') {
			$sql .= " AND d.responsibility = '".$this->db->escape($respFilter)."'";
		}

		$sql .= $this->db->order('d.due_date', 'ASC');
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
	 * Set the deadline as transmitted (elements sent by the client / to the client)
	 *
	 * @param  User   $user   User that does the action
	 * @param  string $refRef Optional declaration reference
	 * @return bool True if OK
	 */
	public function markTransmitted(User $user, string $refRef = ''): bool
	{
		$sql = 'UPDATE '.$this->db->prefix().'dolicomptaexpert_deadline SET';
		$sql .= " status = ".self::STATUS_TRANSMITTED.", date_transmitted = '".$this->db->idate(dol_now())."'";
		$sql .= ', fk_user = '.((int) $user->id);
		if ($refRef !== '') {
			$sql .= ", declared_ref = '".$this->db->escape($refRef)."'";
		}
		$sql .= ' WHERE rowid = '.((int) $this->id);

		$this->status = self::STATUS_TRANSMITTED;
		$this->date_transmitted = dol_now();
		return (bool) $this->db->query($sql);
	}

	/**
	 * Set the deadline as done (declaration made)
	 *
	 * @param  User $user User that does the action
	 * @return bool True if OK
	 */
	public function markDone(User $user): bool
	{
		$sql = 'UPDATE '.$this->db->prefix().'dolicomptaexpert_deadline SET';
		$sql .= " status = ".self::STATUS_DONE.", date_done = '".$this->db->idate(dol_now())."'";
		$sql .= ', fk_user = '.((int) $user->id);
		$sql .= ' WHERE rowid = '.((int) $this->id);

		$this->status = self::STATUS_DONE;
		$this->date_done = dol_now();
		return (bool) $this->db->query($sql);
	}

	/**
	 * Sync the deadlines of a client dossier from its Dolibarr instance
	 * (client API endpoint portal/deadlines, see docs/CLIENT_API_CONTRACT.md).
	 * The client sends the list of its upcoming deadlines with the split
	 * (responsibility 'client' or 'firm'), like the accountancytoolbox
	 * deadlines page does.
	 *
	 * @param  DoliComptaExpertClient $client    Client dossier
	 * @param  DoliComptaExpertConnector $connector Connector to the client instance
	 * @return int Number of imported deadlines, < 0 if KO
	 */
	public function syncFromClient(DoliComptaExpertClient $client, DoliComptaExpertConnector $connector): int
	{
		$payload = $connector->get('/accountancytoolbox/portal/deadlines', array('limit' => 50));
		if ($payload === null) {
			return -1;
		}

		$nbImported = 0;
		$deadlineList = isset($payload['deadlines']) && is_array($payload['deadlines']) ? $payload['deadlines'] : array();
		foreach ($deadlineList as $deadlineRecord) {
			if (!is_array($deadlineRecord) || empty($deadlineRecord['due_date'])) {
				continue;
			}
			$this->id = 0;
			$this->fk_client = $client->id;
			$this->deadline_type = (string) ($deadlineRecord['type'] ?? 'other');
			$this->label = (string) ($deadlineRecord['label'] ?? 'Deadline');
			$this->period = (string) ($deadlineRecord['period'] ?? '');
			$this->due_date = substr((string) $deadlineRecord['due_date'], 0, 10);
			$this->amount = $deadlineRecord['amount'] ?? null;
			$this->responsibility = (isset($deadlineRecord['byfirm']) && $deadlineRecord['byfirm']) ? 'firm' : 'client';
			$this->status = self::STATUS_TODO;
			$newid = $this->create();
			if ($newid > 0) {
				$nbImported++;
			} elseif ($newid < 0) {
				return -1;
			}
		}

		$client->logSync('deadlines.sync', 'down', $connector->httpStatus, true, $nbImported.' deadlines');

		return $nbImported;
	}

	/**
	 * Return status label key
	 *
	 * @param  int $status Status code
	 * @return string
	 */
	public function getLibStatus(int $status): string
	{
		global $langs;

		if ($status == self::STATUS_DONE) {
			return $langs->transnoentities('Done');
		}
		if ($status == self::STATUS_TRANSMITTED) {
			return $langs->transnoentities('DoliComptaExpertDeadlineTransmitted');
		}
		return $langs->transnoentities('ToDo');
	}
}
