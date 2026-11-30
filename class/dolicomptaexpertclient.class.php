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
 * \file		class/dolicomptaexpertclient.class.php
 * \ingroup	dolicomptaexpert
 * \brief		Client dossier: a remote client Dolibarr instance equipped with AccountancyToolbox.
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';

/**
 * Class to manage a client dossier (remote Dolibarr instance)
 */
class DoliComptaExpertClient extends CommonObject
{
	/**
	 * @var string Id to identify managed object
	 */
	public $element = 'dolicomptaexpertclient';

	/**
	 * @var string Name of table without prefix where object is stored
	 */
	public $table_element = 'dolicomptaexpert_client';

	/**
	 * @var int Does this object support multicompany
	 */
	public $ismultientitymanaged = 1;

	public const STATUS_SUSPENDED = 0;
	public const STATUS_ACTIVE = 1;
	public const STATUS_ERROR = 2;

	/**
	 * @var array<string,string> Runtime cache of API keys (decrypted on demand only, never displayed)
	 */
	private static $apiKeyRuntimeCache = array();

	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct(DoliDB $db)
	{
		global $conf;

		$this->db = $db;

		if (!empty($conf->entity)) {
			$this->entity = $conf->entity;
		}

		$this->status = self::STATUS_ACTIVE;
	}

	/**
	 * Create object into database
	 *
	 * @param  User $user      User that creates
	 * @param  int  $notrigger 0 = launch triggers after, 1 = disable triggers
	 * @return int             Id of created object, < 0 if KO
	 */
	public function create(User $user, int $notrigger = 0): int
	{
		global $conf;

		// Reference from the selected numbering model (Pacioli, Savary, ...)
		if (empty($this->ref)) {
			require_once __DIR__.'/../core/modules/dolicomptaexpert/modules_dolicomptaexpert.php';
			$numberingModel = dolicomptaexpert_get_numbering_model($this->db);
			if ($numberingModel) {
				$nextRef = $numberingModel->getNextValue($this, 'next');
				if (is_string($nextRef) && $nextRef !== '' && $nextRef !== '-1') {
					$this->ref = $nextRef;
				}
			}
			if (empty($this->ref)) {
				$this->ref = 'DCX'.dol_print_date(dol_now(), '%y%m%d%H%M%S');
			}
		}
		$this->date_creation = dol_now();

		$sqlFields = array(
			'ref' => "'".$this->db->escape($this->ref)."'",
			'label' => "'".$this->db->escape($this->label)."'",
			'siret' => "'".$this->db->escape($this->siret ?? '')."'",
			'type' => "'".$this->db->escape($this->type ?? 'dolibarr')."'",
			'dolibarr_url' => "'".$this->db->escape($this->dolibarr_url ?? '')."'",
			'api_key_encrypted' => "'".$this->db->escape($this->api_key_encrypted ?? '')."'",
			'api_user_login' => "'".$this->db->escape($this->api_user_login ?? '')."'",
			'fk_soc' => !empty($this->fk_soc) ? (int) $this->fk_soc : 'NULL',
			'fk_user_collab' => !empty($this->fk_user_collab) ? (int) $this->fk_user_collab : 'NULL',
			'fiscalyear_start' => !empty($this->fiscalyear_start) ? "'".$this->db->escape($this->fiscalyear_start)."'" : 'NULL',
			'fiscalyear_end' => !empty($this->fiscalyear_end) ? "'".$this->db->escape($this->fiscalyear_end)."'" : 'NULL',
			'status' => (int) ($this->status ?? self::STATUS_ACTIVE),
			'cache_ttl_indicators' => (int) ($this->cache_ttl_indicators ?? 0),
			'cache_ttl_ledger' => (int) ($this->cache_ttl_ledger ?? 0),
			'entity' => (int) ($this->entity ?? $conf->entity),
			'date_creation' => "'".$this->db->idate($this->date_creation)."'",
			'fk_user_creat' => (int) $user->id,
		);

		$sqlInsertColumns = implode(', ', array_keys($sqlFields));
		$sqlInsertValues = implode(', ', $sqlFields);
		$sql = 'INSERT INTO '.$this->db->prefix().$this->table_element.' ('.$sqlInsertColumns.') VALUES ('.$sqlInsertValues.')';

		$this->db->begin();
		$result = $this->db->query($sql);
		if (!$result) {
			$this->error = $this->db->lasterror();
			$this->db->rollback();
			return -1;
		}

		$this->id = (int) $this->db->last_insert_id($this->db->prefix().$this->table_element);
		$this->db->commit();
		return $this->id;
	}

	/**
	 * Load object in memory from the database
	 *
	 * @param  int    $id  Id object
	 * @param  string $ref Ref
	 * @return int         < 0 if KO, 0 if not found, > 0 if OK
	 */
	public function fetch(int $id, string $ref = ''): int
	{
		$sql = 'SELECT t.rowid, t.ref, t.label, t.siret, t.type, t.dolibarr_url, t.api_key_encrypted, t.api_user_login,';
		$sql .= ' t.fk_soc, t.fk_user_collab, t.fiscalyear_start, t.fiscalyear_end, t.status, t.note_public, t.note_private, t.last_sync, t.last_sync_status,';
		$sql .= ' t.cache_ttl_indicators, t.cache_ttl_ledger, t.entity, t.date_creation, t.tms';
		$sql .= ' FROM '.$this->db->prefix().$this->table_element.' as t';
		if ($id > 0) {
			$sql .= ' WHERE t.rowid = '.((int) $id);
		} else {
			$sql .= " WHERE t.ref = '".$this->db->escape($ref)."'";
		}

		$result = $this->db->query($sql);
		if (!$result) {
			$this->error = $this->db->lasterror();
			return -1;
		}

		$obj = $this->db->fetch_object($result);
		if (!$obj) {
			return 0;
		}

		$this->id = (int) $obj->rowid;
		$this->ref = $obj->ref;
		$this->label = $obj->label;
		$this->siret = $obj->siret;
		$this->type = $obj->type;
		$this->dolibarr_url = $obj->dolibarr_url;
		$this->api_key_encrypted = $obj->api_key_encrypted;
		$this->api_user_login = $obj->api_user_login;
		$this->fk_soc = $obj->fk_soc ? (int) $obj->fk_soc : null;
		$this->fk_user_collab = $obj->fk_user_collab ? (int) $obj->fk_user_collab : null;
		$this->fiscalyear_start = $obj->fiscalyear_start;
		$this->fiscalyear_end = $obj->fiscalyear_end;
		$this->status = (int) $obj->status;
		$this->note_public = $obj->note_public;
		$this->note_private = $obj->note_private;
		$this->last_sync = $this->db->jdate($obj->last_sync);
		$this->last_sync_status = $obj->last_sync_status;
		$this->cache_ttl_indicators = (int) $obj->cache_ttl_indicators;
		$this->cache_ttl_ledger = (int) $obj->cache_ttl_ledger;
		$this->entity = (int) $obj->entity;
		$this->date_creation = $this->db->jdate($obj->date_creation);
		$this->date_modification = $this->db->jdate($obj->tms);

		return 1;
	}

	/**
	 * Update object into database
	 *
	 * @param  User $user      User that modifies
	 * @param  int  $notrigger 0 = launch triggers after, 1 = disable triggers
	 * @return int             < 0 if KO, > 0 if OK
	 */
	public function update(User $user, int $notrigger = 0): int
	{
		$sqlUpdateFields = array(
			"label = '".$this->db->escape($this->label)."'",
			"siret = '".$this->db->escape($this->siret ?? '')."'",
			"type = '".$this->db->escape($this->type ?? 'dolibarr')."'",
			"fk_user_collab = ".(!empty($this->fk_user_collab) ? (int) $this->fk_user_collab : 'NULL'),
			"fiscalyear_start = ".(!empty($this->fiscalyear_start) ? "'".$this->db->escape($this->fiscalyear_start)."'" : 'NULL'),
			"fiscalyear_end = ".(!empty($this->fiscalyear_end) ? "'".$this->db->escape($this->fiscalyear_end)."'" : 'NULL'),
			"dolibarr_url = '".$this->db->escape($this->dolibarr_url)."'",
			"api_user_login = '".$this->db->escape($this->api_user_login ?? '')."'",
			'fk_soc = '.(!empty($this->fk_soc) ? (int) $this->fk_soc : 'NULL'),
			'status = '.(int) $this->status,
			'cache_ttl_indicators = '.(int) $this->cache_ttl_indicators,
			'cache_ttl_ledger = '.(int) $this->cache_ttl_ledger,
			"note_public = '".$this->db->escape($this->note_public ?? '')."'",
			"note_private = '".$this->db->escape($this->note_private ?? '')."'",
		);

		// Update the stored key only if a new key was provided (see setApiKeyFromPlain)
		if (!empty($this->api_key_encrypted)) {
			$sqlUpdateFields[] = "api_key_encrypted = '".$this->db->escape($this->api_key_encrypted)."'";
		}

		$sql = 'UPDATE '.$this->db->prefix().$this->table_element.' SET '.implode(', ', $sqlUpdateFields);
		$sql .= ' WHERE rowid = '.((int) $this->id);

		$result = $this->db->query($sql);
		if (!$result) {
			$this->error = $this->db->lasterror();
			return -1;
		}

		return 1;
	}

	/**
	 * Delete object in database and purge its cached payloads
	 *
	 * @param  User $user      User that deletes
	 * @param  int  $notrigger 0 = launch triggers after, 1 = disable triggers
	 * @return int             < 0 if KO, > 0 if OK
	 */
	public function delete(User $user, int $notrigger = 0): int
	{
		$this->db->begin();

		$sql = 'DELETE FROM '.$this->db->prefix().'dolicomptaexpert_cache WHERE fk_client = '.((int) $this->id);
		if (!$this->db->query($sql)) {
			$this->error = $this->db->lasterror();
			$this->db->rollback();
			return -1;
		}

		$sql = 'DELETE FROM '.$this->db->prefix().$this->table_element.' WHERE rowid = '.((int) $this->id);
		if (!$this->db->query($sql)) {
			$this->error = $this->db->lasterror();
			$this->db->rollback();
			return -1;
		}

		$this->db->commit();
		return 1;
	}

	/**
	 * Load all client dossiers into $this->lines
	 *
	 * @param  string $sortfield    Sort field
	 * @param  string $sortorder    Sort order
	 * @param  int    $limit         Limit
	 * @param  int    $offset        Offset
	 * @param  string $statusFilter  Filter on status ('' = no filter)
	 * @return int                   < 0 if KO, number of records if OK
	 */
	public function fetchAll(string $sortfield = 't.label', string $sortorder = 'ASC', int $limit = 0, int $offset = 0, string $statusFilter = ''): int
	{
		$sql = 'SELECT t.rowid, t.ref, t.label, t.type, t.dolibarr_url, t.fk_soc, t.fk_user_collab, t.status, t.last_sync, t.last_sync_status';
		$sql .= ' FROM '.$this->db->prefix().$this->table_element.' as t';
		$sql .= ' WHERE t.entity IN ('.getEntity($this->table_element).')';
		if ($statusFilter !== '') {
			$sql .= ' AND t.status = '.((int) $statusFilter);
		}
		$sql .= $this->db->order($sortfield, $sortorder);
		if ($limit > 0) {
			$sql .= $this->db->plimit($limit, $offset);
		}

		$result = $this->db->query($sql);
		if (!$result) {
			$this->error = $this->db->lasterror();
			return -1;
		}

		$this->lines = array();
		while ($obj = $this->db->fetch_object($result)) {
			$this->lines[(int) $obj->rowid] = $obj;
		}

		return count($this->lines);
	}

	/**
	 * Encrypt and store the API key of the technical user of the client Dolibarr
	 *
	 * @param  string $plainApiKey The plaintext API key to store
	 * @return void
	 */
	public function setApiKeyFromPlain(string $plainApiKey): void
	{
		if ($plainApiKey === '') {
			return;
		}
		$encryptedKey = dolEncrypt($plainApiKey);
		if ($encryptedKey === '' || strpos($encryptedKey, 'Error') === 0) {
			// Fallback if no encryption key is defined in conf.php
			$encryptedKey = dol_hash($plainApiKey, '0', 'dolicomptaexpertkey');
		}
		$this->api_key_encrypted = $encryptedKey;
		self::$apiKeyRuntimeCache[$this->id] = $plainApiKey;
	}

	/**
	 * Return the decrypted API key for connector usage (never displayed nor logged)
	 *
	 * @return string The plaintext API key, '' if not available
	 */
	public function getDecryptedApiKey(): string
	{
		if (!empty(self::$apiKeyRuntimeCache[$this->id])) {
			return self::$apiKeyRuntimeCache[$this->id];
		}
		if (empty($this->api_key_encrypted)) {
			return '';
		}

		$plainKey = dolDecrypt($this->api_key_encrypted);
		if ($plainKey === '' || strpos($plainKey, 'Error') === 0) {
			return '';
		}

		self::$apiKeyRuntimeCache[$this->id] = $plainKey;
		return $plainKey;
	}

	/**
	 * Record the result of the last connection attempt to the client instance
	 *
	 * @param  bool   $success Connection result
	 * @param  string $message Optional message
	 * @return void
	 */
	public function recordSyncResult(bool $success, string $message = ''): void
	{
		$sql = 'UPDATE '.$this->db->prefix().$this->table_element.' SET';
		$sql .= " last_sync = '".$this->db->idate(dol_now())."'";
		$sql .= ", last_sync_status = '".($success ? 'ok' : 'ko')."'";
		$sql .= ', status = '.($success ? self::STATUS_ACTIVE : self::STATUS_ERROR);
		$sql .= ' WHERE rowid = '.((int) $this->id);
		$this->db->query($sql);

		$this->last_sync = dol_now();
		$this->last_sync_status = $success ? 'ok' : 'ko';
		$this->status = $success ? self::STATUS_ACTIVE : self::STATUS_ERROR;

		$this->logSync('connection.check', 'down', null, $success, $message);
	}

	/**
	 * Insert a record into the sync log table (audit trail)
	 *
	 * @param  string   $operation  Operation name
	 * @param  string   $direction  'up' or 'down'
	 * @param  int|null $httpStatus HTTP status returned by the client instance
	 * @param  bool     $success    Operation result
	 * @param  string   $message    Optional message
	 * @return void
	 */
	public function logSync(string $operation, string $direction, ?int $httpStatus, bool $success, string $message = ''): void
	{
		global $user;

		$sql = 'INSERT INTO '.$this->db->prefix().'dolicomptaexpert_synclog';
		$sql .= ' (fk_client, fk_user, operation, direction, http_status, result, message, ip, date_creation)';
		$sql .= ' VALUES ('.((int) $this->id).', '.(is_object($user) ? (int) $user->id : 0).", '".$this->db->escape($operation)."'";
		$sql .= ", '".$this->db->escape($direction)."', ".($httpStatus !== null ? (int) $httpStatus : 'NULL');
		$sql .= ', '.($success ? 1 : 0).", '".$this->db->escape(dol_substr($message, 0, 250))."'";
		$sql .= ", '".(empty($_SERVER['REMOTE_ADDR']) ? '' : $this->db->escape($_SERVER['REMOTE_ADDR']))."'";
		$sql .= ", '".$this->db->idate(dol_now())."')";
		$this->db->query($sql);
	}

	/**
	 * Check if a user can access this dossier.
	 *
	 * Same principle as the Dolibarr "commerciaux" (sales representatives) of a
	 * third party: an admin sees everything, a collaborator sees only the
	 * dossiers assigned to him (fk_user_collab) or the dossiers of the third
	 * parties he is sales representative of (llx_societe_commerciaux).
	 *
	 * @param  User $user User to test
	 * @return bool True if the user can access the dossier
	 */
	public function canBeAccessedBy(User $user): bool
	{
		if (!empty($user->admin) || $user->hasRight('dolicomptaexpert', 'client', 'write')) {
			return true;
		}
		if (!empty($this->fk_user_collab) && (int) $this->fk_user_collab == (int) $user->id) {
			return true;
		}
		// Dossiers of third parties the user is sales representative of
		if (!empty($this->fk_soc)) {
			$sql = 'SELECT COUNT(sc.rowid) as nb';
			$sql .= ' FROM '.$this->db->prefix().'societe_commerciaux as sc';
			$sql .= ' WHERE sc.fk_soc = '.((int) $this->fk_soc).' AND sc.fk_user = '.((int) $user->id);
			$result = $this->db->query($sql);
			if ($result) {
				$obj = $this->db->fetch_object($result);
				if ($obj && (int) $obj->nb > 0) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Load all dossiers visible by a user into $this->lines
	 *
	 * @param  User   $user         User that must see the dossiers
	 * @param  string $statusFilter Filter on status ('' = no filter)
	 * @return int                  < 0 if KO, number of visible records if OK
	 */
	public function fetchAllVisible(User $user, string $statusFilter = ''): int
	{
		if (!empty($user->admin) || $user->hasRight('dolicomptaexpert', 'client', 'write')) {
			return $this->fetchAll('t.label', 'ASC', 0, 0, $statusFilter);
		}

		$sql = 'SELECT t.rowid, t.ref, t.label, t.type, t.dolibarr_url, t.fk_soc, t.fk_user_collab, t.status, t.last_sync, t.last_sync_status';
		$sql .= ' FROM '.$this->db->prefix().$this->table_element.' as t';
		$sql .= ' LEFT JOIN '.$this->db->prefix().'societe_commerciaux as sc ON sc.fk_soc = t.fk_soc AND sc.fk_user = '.((int) $user->id);
		$sql .= ' WHERE t.entity IN ('.getEntity($this->table_element).')';
		$sql .= ' AND (t.fk_user_collab = '.((int) $user->id).' OR sc.rowid IS NOT NULL)';
		if ($statusFilter !== '') {
			$sql .= ' AND t.status = '.((int) $statusFilter);
		}
		$sql .= $this->db->order('t.label', 'ASC');

		$result = $this->db->query($sql);
		if (!$result) {
			$this->error = $this->db->lasterror();
			return -1;
		}

		$this->lines = array();
		while ($obj = $this->db->fetch_object($result)) {
			$this->lines[(int) $obj->rowid] = $obj;
		}

		return count($this->lines);
	}

	/**
	 * Return the label of the status
	 *
	 * @param  int $status Status code
	 * @return string
	 */
	public function getLibStatus(int $status): string
	{
		global $langs;

		if ($status == self::STATUS_ACTIVE) {
			return $langs->transnoentities('Active');
		}
		if ($status == self::STATUS_ERROR) {
			return $langs->transnoentities('DoliComptaExpertClientStatusError');
		}
		return $langs->transnoentities('Suspended');
	}
}
