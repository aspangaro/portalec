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
 * \file		class/dolicomptaexpertcron.class.php
 * \ingroup	dolicomptaexpert
 * \brief		Cron jobs of the DoliCompta+ Expert portal.
 */

require_once __DIR__.'/dolicomptaexpertclient.class.php';
require_once __DIR__.'/dolicomptaexpertconnector.class.php';
require_once __DIR__.'/dolicomptaexpertcache.class.php';

/**
 * Class to run portal cron jobs
 */
class DoliComptaExpertCron
{
	/**
	 * @var DoliDB Database handler
	 */
	private $db;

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
	 * Refresh the indicators cache of all active client instances
	 *
	 * @param  string $unused Cron parameter (not used)
	 * @return int 0 if OK, 1 if KO
	 */
	public function refreshClientsCache(string $unused = ''): int
	{
		$client = new DoliComptaExpertClient($this->db);
		if ($client->fetchAll('t.rowid', 'ASC', 0, 0, (string) DoliComptaExpertClient::STATUS_ACTIVE) < 0) {
			return 1;
		}

		$cache = new DoliComptaExpertCache($this->db);
		$errors = 0;

		foreach ($client->lines as $clientLine) {
			$fetchedClient = new DoliComptaExpertClient($this->db);
			if ($fetchedClient->fetch((int) $clientLine->rowid) <= 0) {
				$errors++;
				continue;
			}

			$connector = new DoliComptaExpertConnector($fetchedClient);
			$indicators = $connector->fetchIndicators();
			$ttl = max(60, (int) ($fetchedClient->cache_ttl_indicators ?: getDolGlobalInt('DOLICOMPTAEXPERT_DEFAULT_TTL_INDICATORS', 900)));

			if ($indicators === null) {
				$fetchedClient->recordSyncResult(false, $connector->error);
				$errors++;
				continue;
			}

			$cache->set((int) $fetchedClient->id, 'indicators', array(), $indicators, $ttl);
			$fetchedClient->recordSyncResult(true);
			$fetchedClient->logSync('indicators.cronfetch', 'down', $connector->httpStatus, true);
		}

		if ($errors > 0) {
			dol_syslog(__METHOD__.' '.$errors.' client(s) in error during cache refresh', LOG_WARNING);
		}

		return 0;
	}
}
