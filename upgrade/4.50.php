<?php
declare(strict_types=1);
/**
 * Upgrade  :: Upgrade to version 4.50
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-12-19
 * Modified :: 2026-12-25
 * Version  :: 3
 *
 * @uses admin/upgrade
 */

$version = '4.50';

// Create user_attempts table for IP sign-in throttling
if (!\DB::tableExists('%user_attempts%')) {
	\DB::query(
		'CREATE TABLE IF NOT EXISTS %user_attempts% (
			`ip` varchar(45) NOT NULL,
			`uid` int(10) unsigned NOT NULL DEFAULT 0,
			`attempts` int(10) unsigned NOT NULL DEFAULT 0,
			`firstAt` int(10) unsigned NOT NULL DEFAULT 0,
			`blockedUntil` int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY (`ip`, `uid`),
			KEY `blockedUntil` (`blockedUntil`)
		);'
	);
	$result[$version][] = ['Create table user_attempts.', R('query'), '', ''];
} elseif (
	!\DB::select(
		'SHOW INDEX FROM %user_attempts% WHERE `Key_name` = :key',
		var: [':key' => 'blockedUntil']
	)->count
) {
	\DB::query(
		'ALTER TABLE %user_attempts% ADD KEY `blockedUntil` (`blockedUntil`)'
	);
	$result[$version][] = [
		'Add blockedUntil index to user_attempts.',
		R('query'),
		'',
		''
	];
}

// Create system_ratelimit table for access rate limit
if (!\DB::tableExists('%system_ratelimit%')) {
	\DB::query(
		'CREATE TABLE IF NOT EXISTS %system_ratelimit% (
			`ip` varchar(45) NOT NULL,
			`windowStart` int(10) unsigned NOT NULL DEFAULT 0,
			`currCount` int(10) unsigned NOT NULL DEFAULT 0,
			`prevCount` int(10) unsigned NOT NULL DEFAULT 0,
			`blockedUntil` int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY (`ip`),
			KEY `windowStart` (`windowStart`)
		);'
	);
	$result[$version][] = ['Create table system_ratelimit.', R('query'), '', ''];
}
