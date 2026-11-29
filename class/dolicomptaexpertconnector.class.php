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
 * \file		class/dolicomptaexpertconnector.class.php
 * \ingroup	dolicomptaexpert
 * \brief		Secured HTTP connector between the portal and a client Dolibarr
 *				instance equipped with the AccountancyToolbox module.
 */

require_once __DIR__.'/dolicomptaexpertclient.class.php';

/**
 * Class to connect to the remote client Dolibarr instance
 *
 * Every call is authenticated with the API key of a dedicated technical user
 * created on the client Dolibarr, and signed with HMAC-SHA256 so the client
 * side can verify the origin and reject replayed requests (see docs/CLIENT_API_CONTRACT.md).
 */
class DoliComptaExpertConnector
{
	/**
	 * @var DoliComptaExpertClient The client dossier
	 */
	private $client;

	/**
	 * @var string Last error message
	 */
	public $error = '';

	/**
	 * @var int HTTP status of the last call
	 */
	public $httpStatus = 0;

	/**
	 * Constructor
	 *
	 * @param DoliComptaExpertClient $client Client dossier
	 */
	public function __construct(DoliComptaExpertClient $client)
	{
		$this->client = $client;
	}

	/**
	 * Check the connection to the client Dolibarr (low cost endpoint)
	 *
	 * @return bool True if the client instance answers and the key is valid
	 */
	public function ping(): bool
	{
		$result = $this->get('/accountancytoolbox/portal/ping');
		$success = ($this->httpStatus == 200 && is_array($result) && !empty($result['success']));
		$this->client->recordSyncResult($success, $success ? '' : ($this->error ?: 'HTTP '.$this->httpStatus));
		return $success;
	}

	/**
	 * Fetch the key indicators of the client dossier (AccountancyToolbox boxes)
	 *
	 * @param  string $fiscalyearid Fiscal year to filter on ('' = current)
	 * @return array|null The decoded payload, null if KO
	 */
	public function fetchIndicators(string $fiscalyearid = ''): ?array
	{
		$params = $fiscalyearid !== '' ? array('fiscalyear' => $fiscalyearid) : array();
		return $this->get('/accountancytoolbox/portal/indicators', $params);
	}

	/**
	 * Fetch ledger entries page by page (never the whole dossier at once)
	 *
	 * @param  int    $page  Page number (0 based)
	 * @param  int    $limit Page size
	 * @param  string $sqlfilters Sql filters (as supported by the client API)
	 * @return array|null The decoded payload, null if KO
	 */
	public function fetchLedgerEntries(int $page = 0, int $limit = 0, string $sqlfilters = ''): ?array
	{
		$pageSize = $limit > 0 ? $limit : max(1, (int) getDolGlobalInt('DOLICOMPTAEXPERT_LEDGER_PAGE_SIZE', 100));
		$params = array('page' => (int) $page, 'limit' => $pageSize);
		if ($sqlfilters !== '') {
			$params['sqlfilters'] = $sqlfilters;
		}
		return $this->get('/accountancytoolbox/ledgerentries', $params);
	}

	/**
	 * Fetch a single ledger entry with its lines
	 *
	 * @param  int $entryid Ledger entry id on the client instance
	 * @return array|null The decoded payload, null if KO
	 */
	public function fetchLedgerEntry(int $entryid): ?array
	{
		$entry = $this->get('/accountancytoolbox/ledgerentries/'.((int) $entryid));
		if ($entry === null) {
			return null;
		}
		$lines = $this->get('/accountancytoolbox/ledgerentries/'.((int) $entryid).'/lines');
		if ($lines === null) {
			return null;
		}
		return array('entry' => $entry, 'lines' => $lines);
	}

	/**
	 * Fetch the trial balance of the client dossier
	 *
	 * @param  string $periodStart Start date (YYYY-MM-DD)
	 * @param  string $periodEnd   End date (YYYY-MM-DD)
	 * @param  bool   $auxiliary   Include auxiliary accounts
	 * @return array|null The decoded payload, null if KO
	 */
	public function fetchTrialBalance(string $periodStart = '', string $periodEnd = '', bool $auxiliary = false): ?array
	{
		$params = array('is_auxiliary' => $auxiliary ? 'true' : 'false');
		if ($periodStart !== '') {
			$params['period_start'] = $periodStart;
		}
		if ($periodEnd !== '') {
			$params['period_end'] = $periodEnd;
		}
		return $this->get('/accountancytoolbox/trialbalance', $params);
	}

	/**
	 * Fetch fiscal years of the client instance
	 *
	 * @return array|null The decoded payload, null if KO
	 */
	public function fetchFiscalYears(): ?array
	{
		return $this->get('/accountancytoolbox/fiscalyears', array('limit' => 10));
	}

	/**
	 * Letter (or unletter) ledger entry lines on the client instance
	 *
	 * @param  array<int,int> $lineIds  Ledger entry line ids
	 * @param  bool           $unletter True to unletter, false to letter
	 * @return bool True if OK
	 */
	public function lettering(array $lineIds, bool $unletter = false): bool
	{
		$operation = $unletter ? 'ledgerentrylines.unlettering' : 'ledgerentrylines.lettering';
		$method = $unletter ? 'DELETE' : 'POST';
		$result = $this->call($method, '/accountancytoolbox/ledgerentrylines/lettering', array('ledger_entry_lines' => array_values($lineIds)));
		$success = ($this->httpStatus >= 200 && $this->httpStatus < 300 && is_array($result));
		$this->client->logSync($operation, 'up', $this->httpStatus, $success, $success ? '' : $this->error);
		return $success;
	}

	/**
	 * Push a teledeclaration payload to the client instance
	 *
	 * @param  array<string,mixed> $payload Declaration payload (report values, statement references)
	 * @return bool True if OK
	 */
	public function pushDeclaration(array $payload): bool
	{
		$result = $this->call('POST', '/accountancytoolbox/portal/declaration', $payload);
		$success = ($this->httpStatus >= 200 && $this->httpStatus < 300 && is_array($result) && !empty($result['success']));
		$this->client->logSync('declaration.push', 'up', $this->httpStatus, $success, $success ? '' : $this->error);
		return $success;
	}

	/**
	 * Perform a GET request on the client Dolibarr REST API
	 *
	 * @param  string                     $path   API path (without /api/index.php)
	 * @param  array<string,string|int>   $params Query parameters
	 * @return array|null Decoded JSON payload, null if KO
	 */
	public function get(string $path, array $params = array()): ?array
	{
		$result = $this->call('GET', $path, $params);
		if ($this->httpStatus >= 200 && $this->httpStatus < 300 && is_array($result)) {
			return $result;
		}
		return null;
	}

	/**
	 * Perform an HTTP call to the client Dolibarr REST API using getURLContent()
	 *
	 * @param  string               $method HTTP method (GET, POST, PUT, DELETE)
	 * @param  string               $path   API path (without /api/index.php)
	 * @param  array<string,mixed>  $data   Query parameters (GET) or body (others)
	 * @return array|null Decoded JSON payload, null if KO (error in $this->error)
	 */
	public function call(string $method, string $path, array $data = array()): ?array
	{
		$this->error = '';
		$this->httpStatus = 0;

		$apiKeyPlain = $this->client->getDecryptedApiKey();
		if ($apiKeyPlain === '') {
			$this->error = 'DoliComptaExpertErrApiKeyNotAvailable';
			dol_syslog(__METHOD__.' no api key available for client id='.((int) $this->client->id), LOG_WARNING);
			return null;
		}

		// Force https: the accounting data of clients must never circulate in clear
		$baseUrl = preg_replace('/^http:\/\//i', 'https://', rtrim($this->client->dolibarr_url, '/'));
		$requestUrl = $baseUrl.'/api/index.php'.$path;
		if ($method == 'GET' && !empty($data)) {
			$requestUrl .= '?'.http_build_query($data);
		}

		$now = (string) dol_now();
		$signature = hash_hmac('sha256', $method.'|'.$path.'|'.$now, $apiKeyPlain);

		$requestHeaders = array(
			'Content-Type: application/json',
			'DOLAPIKEY: '.$apiKeyPlain,
			'X-Portal-Name: dolicomptaexpert',
			'X-Portal-Timestamp: '.$now,
			'X-Portal-Signature: '.$signature,
		);

		$requestBody = ($method != 'GET' && !empty($data)) ? json_encode($data) : '';

		$timeout = max(1, (int) getDolGlobalString('DOLICOMPTAEXPERT_HTTP_TIMEOUT', '10'));
		$httpResponse = getURLContent($requestUrl, $requestBody, $requestHeaders, $method, array('timeout' => $timeout));

		if (!is_array($httpResponse)) {
			$this->error = 'DoliComptaExpertErrConnectionFailed';
			dol_syslog(__METHOD__.' connection failed to '.$baseUrl, LOG_WARNING);
			$this->client->logSync('http.'.$method, 'down', null, false, $this->error);
			return null;
		}

		$httpStatusLine = (string) ($httpResponse['http_code'] ?? '');
		if (preg_match('/(\d{3})/', $httpStatusLine, $regStatus)) {
			$this->httpStatus = (int) $regStatus[1];
		}
		$responseBody = (string) ($httpResponse['content'] ?? '');

		$decoded = json_decode($responseBody, true);
		if (!is_array($decoded)) {
			$this->error = 'DoliComptaExpertErrBadResponse';
			$this->client->logSync('http.'.$method, 'down', $this->httpStatus, false, $this->error);
			return null;
		}

		if ($this->httpStatus >= 400) {
			$this->error = (string) ($decoded['error']['message'] ?? 'HTTP '.$this->httpStatus);
			dol_syslog(__METHOD__.' http error '.$this->httpStatus.' on '.$path, LOG_WARNING);
			return $decoded;
		}

		return $decoded;
	}
}
