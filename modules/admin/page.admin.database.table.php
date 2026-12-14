<?php
/**
 * Admin   :: Database Table
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2025-04-36
 * Modified :: 2026-12-14
 * Version  :: 2
 *
 * @return Widget
 *
 * @usage admin/database/table
 */

class AdminDatabaseTable extends Page {
	function __construct() {
		parent::__construct();
	}

	function build() {
		$tables = \DB::select(
			'SELECT * from `INFORMATION_SCHEMA`.`TABLES`  
			WHERE `TABLE_TYPE` = "base table"
			ORDER BY `TABLE_SCHEMA`, `TABLE_NAME`'
		);
		// debugMsg($tables, '$tables');

		return new Scaffold([
			'appBar' => new AppBar([
				'title' => 'Database Tables'
			]),
			'body' => new ScrollView([
				'child' => new Table([
					'class' => '-nowrap',
					'thead' => array_keys((array) $tables->items[0]),
					'children' => $tables->items
				]) // Table
			]) // ScrollView
		]);
	}
}
?>
