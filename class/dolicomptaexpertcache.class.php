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
 * \file		class/dolicomptaexpertcache.class.php
 * \ingroup	dolicomptaexpert
 * \brief		Database-backed cache of payloads fetched from client instances.
 */

/**
 * Class to manage the payload cache of the portal
 *
 * The cache is stored per (client, resource, params hash) so the portal never
 * pulls the whole dossier of a client on every page render: data is fetched
 * page by page and served from the cache until the TTL expires.
 */
class DoliComptaExpertCache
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
	 * Compute the params hash used as cache key component
	 *
	 * @param  array<string,mixed> $params Request parameters
	 * @return string 32 chars hash
	 */
	public static function hashParams(array $params): string
	{
		ksort($params);
		return dol_hash(json_encode($params), '0', 'dolicomptacache');
	}

	/**
	 * Return a cached payload if it is still valid
	 *
	 * @param  int                 $fkClient Client dossier id
	 * @param  string              $resource Resource key
	 * @param  array<string,mixed> $params   Request parameters
	 * @return array|null The decoded payload, null if no valid cache entry
	 */
	public function get(int $fkClient, string $resource, array $params = array()): ?array
	{
		$sql = 'SELECT payload FROM '.$this->db->prefix().'dolicomptaexpert_cache';
		$sql .= ' WHERE fk_client = '.$fkClient;
		$sql .= " AND resource = '".$this->db->escape($resource)."'";
		$sql .= " AND hash_params = '".$this->db->escape(self::hashParams($params))."'";
		$sql .= ' AND date_fetch >= DATE_ADD(NOW(), INTERVAL -ttl SECOND)';

		$result = $this->db->query($sql);
		if (!$result) {
			return null;
		}
		$obj = $this->db->fetch_object($result);
		if (!$obj) {
			return null;
		}

		$decoded = json_decode((string) $obj->payload, true);
		return is_array($decoded) ? $decoded : null;
	}

	/**
	 * Store a payload in the cache (insert or update)
	 *
	 * @param  int                 $fkClient Client dossier id
	 * @param  string              $resource Resource key
	 * @param  array<string,mixed> $params   Request parameters
	 * @param  array<string,mixed> $payload  Payload to store
	 * @param  int                 $ttl      Validity in seconds
	 * @return bool True if OK
	 */
	public function set(int $fkClient, string $resource, array $params, array $payload, int $ttl): bool
	{
		$jsonPayload = json_encode($payload);
		if ($jsonPayload === false) {
			return false;
		}
		$ttl = max(0, $ttl);

		$sql = 'INSERT INTO '.$this->db->prefix().'dolicomptaexpert_cache';
		$sql .= ' (fk_client, resource, hash_params, payload, date_fetch, ttl)';
		$sql .= ' VALUES ('.$fkClient.", '".$this->db->escape($resource)."'";
		$sql .= ", '".$this->db->escape(self::hashParams($params))."'";
		$sql .= ", '".$this->db->escape($jsonPayload)."'";
		$sql .= ", '".$this->db->idate(dol_now())."', ".$ttl.')';
		$sql .= ' ON DUPLICATE KEY UPDATE payload = VALUES(payload), date_fetch = VALUES(date_fetch), ttl = VALUES(ttl)';

		$result = $this->db->query($sql);
		return (bool) $result;
	}

	/**
	 * Invalidate cache entries of a client (all resources or one resource)
	 *
	 * @param  int    $fkClient Client dossier id
	 * @param  string $resource Resource key, '' = all resources of the client
	 * @return void
	 */
	public function clear(int $fkClient, string $resource = ''): void
	{
		$sql = 'DELETE FROM '.$this->db->prefix().'dolicomptaexpert_cache WHERE fk_client = '.((int) $fkClient);
		if ($resource !== '') {
			$sql .= " AND resource = '".$this->db->escape($resource)."'";
		}
		$this->db->query($sql);
	}

	/**
	 * Get a resource through the cache: return the cached payload when valid,
	 * otherwise call the fetcher, store its result and return it.
	 *
	 * @param  int                 $fkClient Client dossier id
	 * @param  string              $resource Resource key
	 * @param  array<string,mixed> $params   Request parameters
	 * @param  int                 $ttl      Cache validity in seconds
	 * @param  callable            $fetcher  Function returning ?array, called on cache miss
	 * @return array|null The payload, null if the fetch failed
	 */
	public function remember(int $fkClient, string $resource, array $params, int $ttl, callable $fetcher): ?array
	{
		$cached = $this->get($fkClient, $resource, $params);
		if ($cached !== null) {
			return $cached;
		}

		$fetched = $fetcher();
		if ($fetched !== null) {
			$this->set($fkClient, $resource, $params, $fetched, $ttl);
		}

		return $fetched;
	}
}
