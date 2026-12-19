<?php
declare(strict_types=1);
/**
 * Upgrade  :: Upgrade to version 4.50
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-12-19
 * Modified :: 2026-12-19
 * Version  :: 1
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
			PRIMARY KEY (`ip`, `uid`)
		);'
	);
	$result[$version][] = ['Create table user_attempts.', R('query'), '', ''];
}
