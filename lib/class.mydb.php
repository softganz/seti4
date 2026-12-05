<?php
/**
 * MyDb     :: Database Management
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2009-07-06
 * Modified :: 2026-12-05
 * Version  :: 18
 *
 * @uses mydb::select(stmt, where, var)
 * @uses mydb::query(stmt, where, var)
 */

// @deprecated

/**
 * shotcut to 	call $GLOBALS['mydb']
 */

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function mydb() {
	return R()->myDb;
}

#[AllowDynamicProperties]
class MyDbResult {
	private $_PROPERTY;
	function __construct() {
		$this->_PROPERTY = new stdClass();
		$this->_PROPERTY->count = 0;
		$this->_PROPERTY->empty = true;
	}

	function count($num = null) {
		if (!is_null($num)) {
			$this->_PROPERTY->count = $num;
			$this->_PROPERTY->empty = empty($num);
		}
		return $this->_PROPERTY->count ? $this->_PROPERTY->count : 0;
	}
}

/**
 * Wrapper for mysqli_stmt that allows extra metadata properties
 * (_prepare, _errno, _error_msg, _query) without triggering the
 * "Creation of dynamic property" deprecation on the native class.
 */
#[AllowDynamicProperties]
class MyDbStmt {
	public $stmt;
	public $_prepare = false;
	public $_errno = null;
	public $_error_msg = null;
	public $_query;

	function __construct($stmt) {
		$this->stmt = $stmt;
	}

	function prepare($query) {
		return $this->stmt->prepare($query);
	}
	function execute() {
		return $this->stmt->execute();
	}
	function get_result() {
		return $this->stmt->get_result();
	}
	function close() {
		return $this->stmt->close();
	}
	function result_metadata() {
		return $this->stmt->result_metadata();
	}

	// Proxy native mysqli_stmt properties (e.g. affected_rows)
	function __get($name) {
		return $this->stmt->{$name};
	}
}

#[AllowDynamicProperties]
class MyDb {
	public $class = 'mydb';
	public static $version = '4.00';
	public $dbUri;
	private $server;
	private $user;
	private $password;
	private $host;
	public $db;
	private $mydb;

	public $status = false;
	public $simulate = false;
	public $insert_id = null;

	public $_watchlog = true;
	public $_debug = false;
	public $_query_times = 0;
	public $_last_query_time = 0;
	public $_query;
	public $_query_count = 0;
	public $_affected_rows;
	public $_error;
	public $_error_no;
	public $_errors = [];
	public $_wheres = [];
	public $_values = [];
	public $_field = [];
	public $_query_items = [];

	private $_multiquery = false;

	public $mysqli;

	/**
	 * mydb construct
	 * @param String $dbUri
	 */
	function __construct($dbUri = null) {
		$out = [];
		if (is_string($dbUri)) {
			$this->dbUri = $dbUri;
			preg_match(
				'/(mysql)\:\/\/([^:]*)\:([^@]*)\@([^\/]*)\/(.*)/i',
				$dbUri,
				$out
			);
		} elseif (is_array($dbUri)) {
			$out = $dbUri;
		}

		// url format -> mysql://username:password@host/db
		[
			,
			$this->server,
			$this->user,
			$this->password,
			$this->host,
			$this->db
		] = $out;

		try {
			$mysqli = @new mysqli($this->host, $this->user, $this->password);
		} catch (mysqli_sql_exception $exception) {
			throw new Exception('+ขออภัย มีปัญหาในการติดต่อกับฐานข้อมูล');
		} catch (Exception $exception) {
			throw new Exception('+ขออภัย มีปัญหาในการติดต่อกับฐานข้อมูล');
		}

		if (empty($dbUri) || $mysqli->connect_error) {
			$this->_errors[] = $this->error_msg =
				'Connect Error ('
				. $mysqli->connect_errno
				. ') : '
				. $mysqli->connect_error;
		} else {
			$this->status = true;

			// Disabled Strict mode
			$mysqli->query('SET @@SESSION.sql_mode = ""');
			// $mysqli->query('SET GLOBAL slow_query_log=1;');

			if (cfg('db.character_set_name')) {
				$mysqli->set_charset(cfg('db.character_set_name'));
			}

			$mysqli->select_db($this->db);
		}
		$this->mysqli = $mysqli;
	}

	public function reset() {
		$myDb = isset($this) && $this->mydb ? $this : mydb();
		$myDb->_wheres = [];
		$myDb->_values = [];
	}

	public static function where($cond) {
		$myDb = mydb();
		if ($cond) {
			if (is_array($cond)) {
				foreach ($cond as $k => $v) {
					$myDb->_wheres[$k] = $v;
				}
			} else {
				$myDb->_wheres[] = $cond;
			}
		}
		$args = func_get_args();
		for ($i = 1; $i < count($args); $i = $i + 2) {
			if (isset($args[$i])) {
				// Convert array to set of string if key not :SET
				if (is_array($args[$i + 1])) {
					$args[$i + 1] =
						(preg_match('/^\:SET/i', $args[$i]) ? '' : 'SET-STRING:')
						. implode(', ', $args[$i + 1]);
				}
				$myDb->_values[$args[$i]] = isset($args[$i + 1]) ? $args[$i + 1] : null;
			}
		}
	}

	public static function value($key = null, $value = null, $escape = true) {
		$myDb = mydb();
		if ($key) {
			if (isset($value)) {
				$myDb->_values =
					[$key => $escape ? mydb()->escape($value) : $value] + $myDb->_values;
			}
			return $myDb->_values[$key];
		}
		return $myDb->_values;
	}

	/**
	 * Prepare statement by replace keys with value
	 * @param Object $myDb
	 * @param String $stmt
	 * @param Array $args
	 * @return String
	 */
	public static function prepare_stmt($myDb, $stmt, $args = []) {
		$debug = false;

		if (empty($myDb)) {
			$myDb = mydb();
		}

		//print_o($args,'prepare_stmt $args',1);

		$args_array = [];

		// Merge $this->_values to $args
		if (!empty($myDb->_values)) {
			$valueArgs = [];
			foreach ($myDb->_values as $k => $v) {
				$valueArgs[] = $k;
				$valueArgs[] = $v;
			}
			//debugMsg($valueArgs,'$valueArgs');
			$args = array_merge_recursive($valueArgs, $args);
			//debugMsg($args,'$args');
		}

		// Convert and merge array & object parameter to args_array
		foreach ($args as $argKey => $argValue) {
			if (is_null($argKey)) {
				continue;
			}
			//echo $argKey.'='.(is_array($argValue) || is_object($argValue)?print_o($argValue,'$argValue'):$argValue).'<br />';
			if (is_array($argValue)) {
				$args_array = array_merge_recursive($args_array, $argValue);
			}
			if (is_object($argValue)) {
				$args_array = array_merge_recursive($args_array, (array) $argValue);
			}
			if (is_array($argValue) || is_object($argValue)) {
				unset($args[$argKey]);
			}
		}

		// reset array key to zero
		if (is_array($args)) {
			$args = array_values($args);
		}

		// merge $args_array to $args
		foreach ($args_array as $k => $v) {
			$args[] = (preg_match('/^\:/', $k) ? '' : ':') . $k;
			$args[] = $v;
		}
		unset($args_array);

		$args_num = count($args);

		// debugMsg($args,'$queryArgs');

		// replace %table_name% with table_prefix and table_name
		//$db_prefix=cfg('db.prefix');
		//	$stmt = strpos($stmt,'%')===false ? $stmt : preg_replace('/\s\%([a-zA-Z_][a-zA-Z0-9_.]*)\%/ie','\' `\'.$db_prefix."\\1".\'`\'',$stmt);

		//		$stmt = strpos($stmt,'%')===false ? $stmt : preg_replace('/\s\%([a-zA-Z_][a-zA-Z0-9_.]*)\%/ie','\' \'.(db("\\1")).\'\'',$stmt);

		// Convert argument value into right format
		$vars = $vark = [];

		if (isset($args[0]) && is_string($args[0])) {
			$args_num = count($args);
			for ($i = 0; $i < $args_num; $i = $i + 2) {
				if (isset($args[$i]) && isset($args[$i + 1])) {
					$key = $args[$i];
					$value = $args[$i + 1];
					// debugMsg('$key = '.$key);

					if (is_null($value)) {
						$value = 'NULL';
					} elseif (preg_match('/^(\:SET)(\:.*)/i', $key, $out)) {
						$vars[$out[2]] = mydb::valueOfSet($value);
					} elseif (preg_match('/^(\:SET-STRING)(\:.*)/i', $key, $out)) {
						$vars[$out[2]] = mydb::valueOfSetString($value);
					} elseif (is_string($value) && substr($key, 0, 1) == '$') {
						$value = $value;
					} elseif (is_string($value) && substr($value, 0, 5) == 'func.') {
						$value = substr($value, 5);
					} elseif (is_string($value) && substr($value, 0, 4) == 'SET:') {
						$value = substr($value, 4);
					} elseif (
						is_string($value) &&
						substr($value, 0, 11) == 'SET-STRING:'
					) {
						$values = [];
						foreach (explode(',', substr($value, 11)) as $v) {
							$values[] = '"' . mydb()->escape($v) . '"';
						}
						$value = implode(',', $values);
						//$value = implode(',', array_walk(explode(',',substr($value,11))),create_function('&$elem','$elem = mydb()->escape($elem);'));
					} elseif (preg_match('/^(\:JSON_OBJECT)(\:.*)/i', $key, $out)) {
						// JSON Object
						// debugMsg($out, '$out');
						// debugMsg($value, '$value');
						$value = mydb::jsonObjectString($value);
						// debugMsg('$vars['.$key.'] = '.$vars[$key]);
					} elseif (is_string($value)) {
						$value = '"' . mydb()->escape($value) . '"';
					} elseif (is_bool($value)) {
						$value = $value ? 1 : 0;
					} elseif (is_numeric($value)) {
						$value = $value;
					} elseif (is_array($value)) {
						$value = implode(',', $value);
					} else {
						$value = '""';
					}

					$vars[$args[$i]] = $value;
				} elseif (
					isset($args[$i]) &&
					is_null($args[$i]) &&
					is_null($args[$i + 1])
				) {
					// Do nothing
				} elseif ($args[$i]) {
					$value = 'NULL';
					$vars[$args[$i]] = 'NULL';
				}
			}
		}
		if ($debug) {
			debugMsg($vars, '$vars');
		}
		$vark = array_keys($vars);

		// Replace %WHERE% with implode of $this->_wheres
		$whereStr = empty($myDb->_wheres)
			? ''
			: 'WHERE ' . implode(' AND ', $myDb->_wheres);
		$stmt = str_replace('%WHERE%', $whereStr, $stmt);

		// Quote value keys before use preg_replace
		$vark = array_map(function ($v) {
			return '#' . preg_quote($v) . '#';
		}, $vark);

		// Replace value keys with $this->_values
		$stmt = preg_replace($vark, $vars, $stmt);

		// Replace %tablename% with db(%tablename%)
		$stmt =
			strpos($stmt, '%') === false
				? $stmt
				: preg_replace_callback(
					'/\s\%([a-zA-Z_][a-zA-Z0-9_.]*)\%/i',
					[self::class, 'mydb_db_replace'],
					$stmt
				); // return ' '.db($m[1])

		$stmt = mydb::jsonVersionConvert($stmt);

		return $stmt;
	}

	/**
	 * Replace %tablename% with prefix and tablename
	 * @param Array $m
	 * @return String
	 */
	private static function mydb_db_replace($m) {
		return ' ' . db($m[1]);
	}

	public static function valueOfSet($value) {
		$value =
			is_array($value) || is_object($value)
				? (array) $value
				: explode(',', $value);
		$setValue = [];
		foreach ($value as $key => $v) {
			$setValue[] = mydb()->escape($v);
		}
		$result = implode(' , ', $setValue);
		return $result;
	}

	public static function valueOfSetString($value) {
		$value =
			is_array($value) || is_object($value)
				? (array) $value
				: explode(',', $value);
		$setValue = [];
		foreach ($value as $key => $v) {
			$setValue[] = '"' . mydb()->escape($v) . '"';
		}
		$result = implode(' , ', $setValue);
		return $result;
	}

	public static function jsonObjectString($value, $key = null) {
		// debugMsg($value, 'JSON Value');
		$jsonString = '';
		if ($key) {
			$jsonString .= '"' . $key . '" , ';
		}
		$jsonString .= 'JSON_OBJECT(';
		foreach ((array) $value as $jsonKey => $jsonValue) {
			// debugMsg('KEY '.$jsonKey.' = '.$jsonValue);
			if (is_array($jsonValue)) {
				// debugMsg($jsonValue, '$jsonValue');
				$jsonString .= mydb::jsonObjectString($jsonValue, $jsonKey) . ' , ';
				// return $jsonString;
			} elseif (is_object($jsonValue)) {
				$jsonString .= mydb::jsonObjectString($jsonValue, $jsonKey) . ' , ';
			} else {
				$jsonString .=
					'"'
					. $jsonKey
					. '" , "'
					. preg_replace('/[\"]/', '', $jsonValue)
					. '" ,';
				// debugMsg($jsonString);
			}
		}
		$jsonString = rtrim($jsonString, ' , ');
		$jsonString .= ')';
		return $jsonString;
	}

	public static function jsonVersionConvert($stmt) {
		// Convert ->> to JSON_UNQUOTE(JSON_EXTRACT()) in mariadb to mySQL 5.7
		if (preg_match('/\-\>\>/', $stmt, $out)) {
			// debugMsg('SRC STMT');
			// debugMsg($stmt);
			// debugMsg($out, '$out');
			// preg_match('/(`\w.*`) \-\>\> ("\$\.\w*\")/', $stmt, $out);
			// debugMsg($out, '$out');

			// Convert format from `table`.`field` ->> "$.jsonKey" to JSON_UNQUOTE(JSON_EXTRACT())
			$stmt = preg_replace(
				'/(`\w*`\.`\w*`) \-\>\> ("\$\.\w*")/',
				'JSON_UNQUOTE(JSON_EXTRACT($1, $2))',
				$stmt
			);
			// $stmt = preg_replace('/(`dos`\.`information`) \-\>\> ("\$\.\w*\")/', 'JSON_UNQUOTE(JSON_EXTRACT($1, $2))', $stmt);
			// debugMsg('CONVERT STMT');
			// debugMsg($stmt);
		}
		return $stmt;
	}

	/**
	 * Prepare query statement
	 * @param String $stmt
	 * @param String $key
	 * @param Mixed $value
	 * @return String query statement
	 */
	public function prepare($stmt) {
		static $methodCount = 0;
		$methodCount++;
		$prepareArgs = func_get_args();
		$isExtDb =
			isset($prepareArgs[1]) &&
			is_object($prepareArgs[1]) &&
			(isset($prepareArgs[1]->class) && $prepareArgs[1]->class == 'mydb')
				? $prepareArgs[1]
				: false;
		$myDb = $isExtDb ? $isExtDb : mydb();
		//debugMsg('<em>===== PREPARE START ('.$methodCount.') ============</em>');
		//debugMsg('DB='.$myDb->db);
		//debugMsg('Prepare :: mydb :: '.print_o($myDb,'$myDb'));

		if (is_array($stmt)) {
			[$stmt, $options] = $stmt;
		}
		$prepareArgs = func_get_args();

		// remove query statment in first parameter
		array_shift($prepareArgs);
		if ($isExtDb) {
			unset($prepareArgs[0]);
		}

		//debugMsg('Prepare :: '.$stmt);
		// debugMsg('With '.print_o($prepareArgs,'$prepareArgs'));

		$replaceStmt = mydb::prepare_stmt($myDb, $stmt, $prepareArgs);

		if (!$replaceStmt || !$myDb->status) {
			return false;
		}

		$sqlStmt = new MyDbStmt($myDb->mysqli->stmt_init());
		$sqlStmt->_prepare = false;
		$sqlStmt->_errno = null;
		$sqlStmt->_error_msg = null;

		try {
			if ($sqlStmt->prepare($replaceStmt)) {
				$sqlStmt->_prepare = true;
			}
		} catch (Exception $exception) {
			// print_r($exception);
			$sqlStmt->_errno = $exception->getCode();
			$sqlStmt->_error_msg = $exception->getMessage();
			// debugMsg('SQL PREPARE EXCEPTION');
			// debugMsg(print_r($exception,1));
			// debugMsg($sqlStmt, '$sqlStmtEXCEPTION');
		}

		$sqlStmt->_query = trim($replaceStmt);
		//debugMsg('<em>===== PREPARE COMPLETE ('.$methodCount.') =====</em>');
		return $sqlStmt;
	}

	/**
	 * Extend from old mysqli::query with prepare and bind_param
	 * @param string $stmt
	 * @param string $types  , mixed $var1  [, mixed $...  ]
	 * @param int $resultmode
	 */
	public static function query($stmt, $resultmode = null) {
		$is_simulate = false;
		$optionDefault = '{debug: false, reset:true}';
		$optionPara = '{}';
		$debug = false;
		$myDb = mydb();
		$options = (object) [];
		//$myDb = $isExtDb ? $isExtDb : mydb();

		mydb()->_query_count++;

		if (mydb()->_watchlog && $debug) {
			debugMsg('<p>===== QUERY START =====</p>');
		}
		//echo 'Query :: DB = '.$myDb->db.'<br />';

		if (!$myDb->status) {
			return false;
		}
		if ($debug) {
			debugMsg('Query :: Src = ' . $stmt);
		}

		// $prepareArgs[0] is query statement

		// If second parameter is condition value
		if (
			is_string($resultmode) ||
			is_array($resultmode) ||
			is_object($resultmode) ||
			strpos($stmt, '%') != false
		) {
			$prepareArgs = func_get_args();

			$prepareArgs[0] = trim($prepareArgs[0]);

			// Find config JSON format {} at end of stmt
			preg_match(_JSON_PATTERN, $prepareArgs[0], $matches);

			if ($matches) {
				$prepareArgs[0] = trim($matches[1]);
				$optionPara = str_replace("'", '"', $matches[1]);
			}
			//debugMsg($args,'$args_after');

			$options = \SG\json_decode($optionPara, $optionDefault);

			$prepareStmt = call_user_func_array([$myDb, 'prepare'], $prepareArgs);

			$stmt = $prepareStmt->_query;
			// echo '<pre>'.$stmt.'</pre>';
			// print_o($prepareStmt, '$stmtResult',1);
			// echo $prepareStmt['errno'];

			// debugMsg($prepareArgs,'$prepareArgs');
			// debugMsg('Query :: QUERY prepare = '.$stmt);
			if (!$prepareStmt->_errno) {
				$prepareStmt->close();
			}
			$resultmode = null;
		}

		if ($myDb->simulate) {
			echo 'Simulate :' . $stmt;
		}

		$data = (object) [
			'_error' => false,
			'_error_no' => null,
			'_affected_rows' => 0,
			'_query' => '',
			'items' => []
		];

		$timer = new Timer();
		$timer->start('query');

		if (isset($prepareStmt->_errno) && $prepareStmt->_errno) {
			//
		} elseif ($myDb->simulate) {
			$res = null;
		} elseif ($myDb->_multiquery) {
			$res = $myDb->mysqli->multi_query($stmt);
			if ($res) {
				$i = 0;
				$data->items[$i] = [];
				// Cycle through multiquery results
				do {
					$data->_query .= $stmt . _NL;
					if ($res = $myDb->mysqli->store_result()) {
						// Cycle through each results
						foreach ($res->fetch_all(MYSQLI_ASSOC) as $rs) {
							$data->items[$i][] = (object) $rs;
						}
						$res->free();
						$i++;
					}
				} while ($myDb->mysqli->more_results() && $myDb->mysqli->next_result());
				$myDb->mysqli->next_result();
			}
		} else {
			try {
				$res = $myDb->mysqli->query($stmt);
				$data->_query = $stmt;
				if (is_object($res) && $res) {
					if ($debug) {
						debugMsg('QUERY RESULT of ' . $stmt . '<br />$res = ');
					}
					// Cycle through results
					while ($row = $res->fetch_array(MYSQLI_ASSOC)) {
						$data->items[] = (object) $row;
					}
					// print_o($res, '$res',1);
					// $res->free();
					// Free result set
					$res->close();
					$myDb->mysqli->next_result();
					if ($debug) {
						debugMsg($data, '$data');
					}
				}
			} catch (mysqli_sql_exception $e) {
				if ($debug) {
					debugMsg('QUERY NO RESULT of ' . $stmt . '<br />$res = ');
				}
				// $queryError = $this->PDO->errorInfo();
				// $this->logError('DB', 'Select', $this->stmt, $queryError[1], $queryError[2]);
				// $this->updateLastQueryStmt($this->stmt());

				//return false;
			}
		}
		$timer->stop('query');

		$myDb->_last_query_time = $timer->get('query', 3);
		$myDb->_query_times += (float) str_replace(
			',',
			'',
			(string) $myDb->_last_query_time
		);
		$myDb->insert_id = $myDb->mysqli->insert_id;

		$myDb->setMultiQuery(false);
		if ($options->reset) {
			$myDb->reset();
		}

		if (mydb()->_watchlog) {
			if ($debug) {
				debugMsg('QUERY=' . $stmt);
				debugMsg('ERROR=' . $myDb->mysqli->error);
				debugMsg(mydb()->_watchlog ? 'Watch Log ENABLE' : '');
			}

			$myDb->_error = $data->_error = $myDb->mysqli->error;
			$myDb->_error_no = $data->_error_no = $myDb->mysqli->errno;
			$myDb->_affected_rows = $data->_affected_rows = $affected_rows =
				$myDb->mysqli->affected_rows;
			$error =
				isset($myDb->mysqli->error) && $myDb->mysqli->error
					? '<font color="red">-- ' . $myDb->mysqli->error . '</font>'
					: null;

			if ($error || post('debug') == 'query') {
				$caller = get_caller(__FUNCTION__);
			}

			$queryMsg = preg_replace('/\t/Sm', ' ', $stmt) . ';';
			$queryMsg .=
				'<br><font color="green">-- '
				. ($is_simulate ? 'was simulate ' : '')
				. 'in <b>'
				. $myDb->_last_query_time
				. '</b> ms.</font>';
			$queryMsg .= $affected_rows
				? ' <strong>' . $affected_rows . '</strong> affected rows'
				: '';
			$queryMsg .= $error ? '<br>' . $error : '';
			$queryMsg .= isset($caller['from'])
				? '<br /><font color="gray">-- Call from ' . $caller['from'] . '</font>'
				: '';

			$data->_query = $myDb->_query = $queryMsg;
			$myDb->_query_items[] = $queryMsg;
			mydb()->_query = $queryMsg;
			R('query', $queryMsg);
			R('DB')->queryItems[] = $queryMsg;

			if ($error) {
				mydb()->_watchlog = false;
				$myDb->_errors[] = $myDb->_error;
				LogModel::save([
					'module' => 'DB',
					'keyword' => 'Query',
					'message' => $queryMsg
				]);
			}
		}
		if (mydb()->_watchlog && $debug) {
			debugMsg('<p>===== QUERY DONE =====</p>');
		}
		mydb()->_watchlog = true;
		return $data;
	}

	/**
	 * Select data from table with SELECT command
	 * @param mixed $queryStmt	Use mysqlwqi_stmt or query statement with bind_param
	 * @return object Record on single row request or record set on many rows request
	 * resultType object, resource, none, resource default = object
	 */
	public static function select($queryStmt = null) {
		static $selectCountTimes = 0;
		$optionDefault =
			'{debug: false, reset: true, key: null, showCount: null, resultType: "object", fieldType: false, value: null, group: null, fieldOnly: false}';
		$optionPara = '{}';
		$selectResult = new MyDbResult();
		$stmtResult = new stdClass();
		$mysqlnd = function_exists('mysqli_fetch_all');
		$sumFields = [];
		$isClearWhere = false;
		$args = func_get_args();
		$debug = mydb()->_debug;

		if (empty($queryStmt) || !is_string($queryStmt)) {
			return $selectResult;
		}

		$selectCountTimes++;
		$is_simulate = false;

		$isExtDb =
			isset($args[1]) && is_object($args[1]) && $args[1]->class == 'mydb'
				? $args[1]
				: false;
		$myDb = $isExtDb ? $isExtDb : mydb();

		if (!isset($myDb) || !$myDb->status) {
			return $selectResult;
		}

		$myDb->_field = null;
		mydb()->_query_count++;

		if (!is_string($queryStmt)) {
			return $selectResult;
		}

		$queryStmt = trim($queryStmt);

		// Find config JSON format {} at end of stmt
		preg_match(_JSON_PATTERN, $queryStmt, $matches);

		if ($matches) {
			$queryStmt = $args[0] = trim($matches[1]);
			$optionPara = str_replace("'", '"', $matches[2]);
		}

		$options = \SG\json_decode($optionPara, $optionDefault);

		if (empty($options->key)) {
			unset($options->key);
		}
		if ($options->debug) {
			$debug = $options->debug;
		}

		if ($debug) {
			debugMsg(
				'<font color="green"><b>===> MyDb Version '
					. MyDb::$version
					. ' SELECT START #'
					. $selectCountTimes
					. '</b></font><br />'
					. (mydb()->_watchlog
						? '<font color="green"><b>watch_log true</b></font><br />'
						: '')
					. ($mysqlnd
						? '<font color="green"><b>Use mysqlnd and get_result for better performance *****</b></font>'
						: '<font color="red"><b>Use mysqli_query is lower performance *****</b></font>')
					. '<br />'
					. '<b>Query : </b>'
					. $queryStmt
			);
			debugMsg(
				'<b>Default Options : </b>'
					. $optionDefault
					. '<br />'
					. '<b>Options : </b>'
					. $optionPara
					. '<br />'
					. print_o($options, '$options')
			);
			if ($matches) {
				debugMsg($matches, '$matches');
			}
			debugMsg(
				'$queryStmt = '
					. $queryStmt
					. '<br />optionPara = '
					. $optionPara
					. '<br />'
					. print_o($args, '$args_after')
			);
		}

		if (isset($options->sum)) {
			$sumFields = explode(',', $options->sum);
		}

		$prepareStmt = call_user_func_array([$myDb, 'prepare'], $args);
		// debugMsg($prepareStmt, '$prepareStmt');

		if ($isExtDb) {
			unset($args[1]);
		}

		if ($debug) {
			debugMsg('Prepare complete :: ' . $prepareStmt->_query);
			debugMsg($prepareStmt, '$prepareStmt');
		}

		// if (!$prepareStmt->_prepare) return $selectResult;

		$timer = new Timer();
		$timer->start('query');

		if ($prepareStmt->_prepare && $mysqlnd) {
			// get_result ใช้ได้เมื่อมี driver
			// สามารถ query ได้มากกว่า
			$prepareStmt->execute();
			$stmtResult = $prepareStmt->get_result();
			$affected_rows = $prepareStmt->affected_rows;
		} elseif ($prepareStmt->_prepare) {
			$stmtResult = $myDb->mysqli->query($prepareStmt->_query);
			$affected_rows = $myDb->mysqli->affected_rows;
		} else {
			// Prepare error
			// debugMsg('PREPARE ERROR!!!'.$prepareStmt->_error_msg);
		}

		$timer->stop('query');

		$myDb->_last_query_time = $timer->get('query', 3);
		// debugMsg('$myDb->_query_times='.$myDb->_query_times);
		// debugMsg('$myDb->_last_query_time = '.$myDb->_last_query_time);
		$myDb->_query_times += (float) str_replace(
			',',
			'',
			(string) ($myDb->_last_query_time ?? 0)
		);

		if (
			(isset($prepareStmt->_error_msg) && $prepareStmt->_error_msg) ||
			post('debug') == 'query'
		) {
			$caller = get_caller(__FUNCTION__);
		}

		$queryMsg = $prepareStmt->_query . ';';
		$queryMsg .=
			isset($prepareStmt->_error_msg) && $prepareStmt->_error_msg
				? '<br><font color="red">-- '
					. $prepareStmt->_errno
					. ':'
					. $prepareStmt->_error_msg
					. '</font>'
				: '';

		$queryMsg .=
			'<br /><font color="green">-- '
			. ($is_simulate ? 'was simulate ' : '')
			. 'in <b>'
			. $myDb->_last_query_time
			. '</b> ms.</font>';
		$queryMsg .= $affected_rows
			? ' <strong>' . $affected_rows . '</strong> affected rows'
			: '';
		$queryMsg .= isset($caller['from'])
			? '<br /><font color="gray">-- Call <b>MYDB</b> from '
				. $caller['from']
				. '</font><br />'
			: '';

		if ($debug && $prepareStmt->_error_msg) {
			debugMsg(
				'<font color="red"><b>SELECT ERROR :</b><hr />' . $queryMsg . '</font>'
			);
		}

		if (mydb()->_watchlog) {
			mydb()->_query = $queryMsg;
			R('query', $queryMsg);
		}

		$myDb->_query_items[] = $queryMsg;
		R('DB')->queryItems[] = $queryMsg;

		$selectResult->_type = 'record set';
		$selectResult->_empty = true;
		$selectResult->_errno = $prepareStmt->_errno;
		$selectResult->_error = $prepareStmt->_errno;
		$selectResult->_error_msg = $prepareStmt->_error_msg;
		$selectResult->_found_rows = 0;
		$selectResult->_num_rows = 0;
		$selectResult->_start_row = 0;
		$selectResult->_times = $myDb->_last_query_time;
		$selectResult->_query = $prepareStmt->_query; //preg_replace('/\t/Sm', ' ', $prepareStmt->_query).';';
		$selectResult->_vars = array_merge_recursive(
			$myDb->_values,
			array_slice($args, 1)
		);
		if ($sumFields) {
			$selectResult->sum = new stdClass();
			foreach ($sumFields as $v) {
				$selectResult->sum->{$v} = 0;
			}
		}
		if ($options->fieldType) {
			$selectResult->_field = $myDb->__fetch_fields($prepareStmt);
		}

		$selectResult->items = [];

		// Clear where condition and value
		if ($options->reset) {
			$myDb->reset();
		}

		// If error then watchdog log
		if (
			isset($prepareStmt->_error_msg) &&
			$prepareStmt->_error_msg &&
			mydb()->_watchlog
		) {
			mydb()->_query = $queryMsg;
			R('query', $queryMsg);
			$selectResult->_query = $queryMsg;
			$myDb->_error = $selectResult->_errno;
			$myDb->_error_msg = $selectResult->_error_msg;
			if (mydb()->_watchlog) {
				mydb()->_watchlog = false;
				LogModel::save([
					'module' => 'DB',
					'keyword' => 'Select',
					'message' => $queryMsg
				]);
			}
			mydb()->_watchlog = true;
			return $selectResult;
		}

		mydb()->_watchlog = true;

		// Calculate Found Rows
		$foundRows = $myDb->mysqli
			->query('SELECT FOUND_ROWS() `totals` LIMIT 1')
			->fetch_array(MYSQLI_ASSOC);
		$selectResult->_found_rows = $foundRows['totals'];

		$selectResult->_num_rows = $stmtResult->num_rows;
		$selectResult->count($stmtResult->num_rows);

		//Uses the stored result and counts the rows.
		$lists = [];
		$rsCount = 0;
		switch ($options->resultType) {
			case 'resource':
				$selectResult->resource = $stmtResult;
				break;

			case 'array':
				$selectResult = [];
				while ($rs = $stmtResult->fetch_array(MYSQLI_ASSOC)) {
					$selectResult[$rs[$options->key]] = $rs[$options->value];
				}
				break;

			default:
				if ($selectResult->count() >= 1) {
					while ($rs = $stmtResult->fetch_array(MYSQLI_ASSOC)) {
						if ($options->showCount) {
							echo ++$rsCount . ' ';
						}
						if (isset($options->group) && $options->group != '') {
							if (isset($options->key) && isset($options->value)) {
								$selectResult->items[$rs[$options->group]][$rs[$options->key]] =
									$rs[$options->value];
							} elseif (isset($options->key)) {
								$selectResult->items[$rs[$options->group]][
									$rs[$options->key]
								] = (object) $rs;
							} else {
								$selectResult->items[$rs[$options->group]][] = (object) $rs;
							}
						} elseif (isset($options->key)) {
							if ($options->value) {
								$selectResult->items[$rs[$options->key]] = $rs[$options->value];
							} else {
								$selectResult->items[$rs[$options->key]] = (object) $rs;
							}
						} else {
							$selectResult->items[] = (object) $rs;
						}
						// Calculate SUM on field by config->sum
						if ($sumFields) {
							foreach ($sumFields as $sumFieldName) {
								$selectResult->sum->{$sumFieldName} += $rs[$sumFieldName];
							}
						}
						if (!isset($is_lists)) {
							$is_lists = count((array) $rs) === 1;
						}
						if ($is_lists) {
							// $lists = array_map(function($value) {return $value;}, $rs);
							$lists[] = reset($rs);
						}
					}
					if ($options->showCount) {
						echo '<br />';
					}
				}

				if ($lists) {
					$selectResult->lists = (object) [
						'text' => implode(',', $lists),
						'qoute' => '"' . implode('","', $lists) . '"'
					];
				}

				if (
					preg_match('/(LIMIT[\s].*1|LIMIT[\s].*1;)$/i', $selectResult->_query)
				) {
					$selectResult->_type = 'record';
					if ($selectResult->_num_rows) {
						$rs = reset($selectResult->items);
						$selectResult->_num_rows = count((array) $rs);
						foreach ($rs as $key => $value) {
							$selectResult->{$key} = $value;
						}
					}
					unset($selectResult->items);
					//debugMsg('SELECT LIMIT 1 process ==> '.print_o($selectResult,'$selectResult'));
				}

				$selectResult->_empty = $selectResult->_num_rows <= 0;
				if ($options->fieldOnly) {
					// debugMsg($selectResult, 'selectResult');
					$selectResult = mydb::clearProp($selectResult);
					// debugMsg((Array)$selectResult, 'selectResult');
					// debugMsg('COUNT='.count((Array)$selectResult));
					// if (isset($selectResult->items) && count($selectResult->items) == 0) $selectResult = NULL;
					// else if (count((Array) $selectResult) == 0) $selectResult = NULL;
				}
				break;
		}

		if ($prepareStmt->_prepare) {
			$prepareStmt->close();
		}
		if ($debug) {
			debugMsg(
				'<font color="green"><b><=== SELECT END #'
					. $selectCountTimes
					. '</b></font>'
			);
		}

		return $selectResult;
	}

	/**
	 * Real Escape String for User Input
	 *
	 * @para String $str
	 * @return String
	 */
	public static function escape($str) {
		return mydb()->mysqli->escape_string($str);
	}

	/**
	 * Calculate found rows on select with SQL_CALC_FOUND_ROWS
	 *
	 * @return Int
	 */
	public static function found_rows() {
		$stmt = 'SELECT FOUND_ROWS() `totals`;
			-- {reset:false}
			';
		$dbs = mydb::select($stmt);
		$totals = $dbs->items[0]->totals;
		return $totals;
	}

	/**
	 * Calculate found rows on select with SQL_CALC_FOUND_ROWS
	 *
	 * @return Int
	 */
	public static function count_rows($table, $condition) {
		$args[] =
			'SELECT COUNT(*) `totals` FROM '
			. $table
			. ' WHERE '
			. $condition
			. ';
			-- {reset:false}
			';
		$stmt = call_user_func_array([mydb(), 'prepare'], $args);
		//echo '<br /><br /><br />'.$stmt;

		$stmt =
			'SELECT COUNT(*) `totals` FROM '
			. $table
			. ' WHERE '
			. $condition
			. ';
			-- {reset:false}
			';
		$dbs = mydb::select($stmt);
		$totals = $dbs->items[0]->totals;
		return $totals;
	}

	/**
	 * Clear property that leading with _
	 *
	 * @param Object $rs
	 * @return Object
	 */
	public static function clearProp($rs) {
		foreach ($rs as $key => $value) {
			if (substr($key, 0, 1) == '_') {
				unset($rs->{$key});
			}
		}
		return $rs;
	}

	/**
	 * Table list of current database
	 *
	 * @return Array
	 */
	public static function table_list() {
		$tables = [];
		$query = 'SHOW TABLES FROM `' . mydb()->db . '`; -- {reset:false}';
		mydb()->_watchlog = false;
		$dbs = mydb()->select($query);
		foreach ($dbs->items as $rs) {
			$rs = array_values((array) $rs);
			$tables[] = $rs[0];
		}
		return $tables;
	}

	/**
	 * Table Exists
	 *
	 * @param String $tablename
	 * @return Boolean
	 */
	public static function table_exists($table_name = null) {
		$table_name = trim(db($table_name));
		$table_name = str_replace('`', '', $table_name);
		if (empty($table_name)) {
			return false;
		}
		return in_array($table_name, mydb()->table_list()) ? $table_name : false;
	}

	/**
	 * Get Column Name of Table
	 *
	 * @param String $table
	 * @param String $col_name
	 * @return object
	 */
	public static function columns($table, $col_name = '', $dbname = '') {
		static $tables = null;
		if (!isset($tables[$table])) {
			$tables = [];
			if (substr($table, 0, 1) == '`') {
				$tablename = $table;
			} elseif (substr($table, 0, 1) == '%') {
				$tablename = $table;
			} else {
				$tablename = '%' . $table . '%';
			}
			$stmt =
				'SHOW COLUMNS FROM '
				. ($dbname ? '`' . $dbname . '`.' : '')
				. $tablename
				. '; -- {reset:false}';
			if ($dbs = mydb::select($stmt)) {
				foreach ($dbs->items as $rs) {
					foreach ($rs as $key => $value) {
						if (is_long($key)) {
							unset($rs[$key]);
						}
					}
					$tables[$table][$rs->Field] = $rs;
				}
			}
		}
		// debugMsg($tables,'$tables');
		return $col_name
			? (array_key_exists($col_name, $tables[$table])
				? $tables[$table][$col_name]
				: false)
			: $tables[$table];
	}

	/**
	 * Clear Auto ID
	 *
	 * @param String $table
	 * @return Integer
	 */
	public static function clear_autoid($table) {
		foreach (mydb::columns($table) as $fld) {
			//print_o($fld,'$fld',1);
			if (preg_match('|auto_increment|', $fld->Extra)) {
				$auto_fld = $fld->Field;
				break;
			}
		}
		if (isset($auto_fld)) {
			$next_id =
				mydb::select(
					'SELECT MAX('
						. $auto_fld
						. ') lastid FROM '
						. db($table)
						. ' LIMIT 1; -- {reset:false}'
				)->lastid + 1;
			mydb::query('ALTER TABLE ' . db($table) . ' AUTO_INCREMENT =' . $next_id);
		}
		return $next_id;
	}

	/**
	 * Get set member of field
	 *
	 * @param String $table_name
	 * @param String $col_name
	 * @return array|bool
	 */
	public static function get_set_member($table_name = null, $col_name = null) {
		$rs = mydb::columns($table_name, $col_name);
		$type_def = $rs->Type;
		$open = strpos($type_def, '(');
		$close = strrpos($type_def, ')');
		if (!$open || !$close) {
			return false;
		}
		$options = substr($type_def, $open + 2, $close - $open - 3);
		$options = explode('\',\'', $options);
		return $options;
	}

	/**
	 * Make set string from array
	 *
	 * @param Array set_value
	 * @return String
	 */
	public static function make_set($set_value = []) {
		$result = null;
		if (is_array($set_value) and count($set_value)) {
			$set_array = [];
			foreach ($set_value as $set_key => $v) {
				if ($v) {
					$set_array[] = $set_key;
				}
			}
			$result = implode(',', $set_array);
		}
		return $result;
	}

	/**
	 * Convert record to record set
	 * @param record $rs
	 * @return record set
	 */
	public static function convert_record_to_recordset($rs) {
		$value = (object) [
			'_type' => 'record set',
			'_empty' => true,
			'_error' => false,
			'_num_rows' => 0,
			'items' => []
		];

		if (!is_object($rs)) {
			return $value;
		}

		if ($rs->_num_rows) {
			foreach ($rs as $k => $v) {
				if (substr($k, 0, 1) == '_') {
					unset($rs->$k);
				}
			}
			$value->items[] = $rs;
			$value->_num_rows = 1;
			$value->_empty = false;
		}
		return $value;
	}

	/**
	 * Create Insert Query Statement
	 * @param String $table_name
	 * @param Array $values
	 * @return String $sql_cmd
	 */
	public static function create_insert_cmd(
		$table_name = null,
		$values = [],
		$postsign = ''
	) {
		if (is_object($values)) {
			$values = (array) $values;
		}
		if (empty($values) || !is_array($values)) {
			$values = [];
		}
		if (!preg_match('/^[\`\%]/', $table_name)) {
			$table_name = '%' . $table_name . '%';
		}
		$columns = mydb::columns($table_name);
		$field_list = $value_list = '';
		foreach ($values as $field => $value) {
			if (!isset($columns[$field])) {
				continue;
			}
			$field_list .= ' `' . $field . '` ,';
			if (substr($value, 0, 5) === 'func.') {
				$func = substr($value, 5);
				if ($func === 'NOW()') {
					$func = '"' . date('Y-m-d H:i:s') . '"';
				}
				$value_list .= ' ' . $func . ' ';
			} else {
				$value_list .= ' :' . $field . $postsign . ' ';
			}
			$value_list .= ',';
		}
		$field_list = substr($field_list, 0, -1);
		$value_list = substr($value_list, 0, -1);
		$sql_cmd =
			'INSERT INTO '
			. $table_name
			. ' ( '
			. $field_list
			. ' ) VALUES ( '
			. $value_list
			. ' );';
		return $sql_cmd;
	}

	/**
	 * Create Update Query Statement
	 * @param String $table_name
	 * @param Array $values
	 * @param String $cond
	 * @return String $sql_cmd
	 */
	public static function create_update_cmd(
		$table_name = null,
		$values = [],
		$cond = ''
	) {
		if (is_object($values)) {
			$values = (array) $values;
		}
		if (empty($values) || !is_array($values)) {
			$values = [];
		}
		if (!preg_match('/^[\`\%]/', $table_name)) {
			$table_name = '%' . $table_name . '%';
		}
		$columns = mydb::columns($table_name);
		$value_list = '';
		foreach ($values as $field => $value) {
			if (isset($columns[$field])) {
				$value_list .= ' `' . $field . '` = ';
				if (substr($value, 0, 5) === 'func.') {
					$func = substr($value, 5);
					if ($func === 'NOW()') {
						$func = '"' . date('Y-m-d H:i:s') . '"';
					}
					$value_list .= ' ' . $func . ' ';
				} elseif (is_null($value)) {
					$value_list .= 'NULL';
				} else {
					$value_list .= ' "' . trim(addslashes($value)) . '" ';
				}
				$value_list .= ',';
			}
		}
		$value_list = substr($value_list, 0, -1);
		//$table_name = mydb::db_replace(' '.$table_name);
		$sql_cmd =
			'UPDATE '
			. $table_name
			. ' SET '
			. $value_list
			. ' WHERE '
			. $cond
			. ' ;';
		return $sql_cmd;
	}

	public static function create_fieldupdate($field, $separator = ',') {
		$result = [];
		foreach (explode($separator, $field) as $value) {
			$result[] =
				'`' . mydb()->mysqli->escape_string($value) . '` = :' . $value;
		}
		$ret = implode(' , ', $result);
		return $ret;
	}

	/**
	 * Check for table is lock
	 * @param String $table_name
	 * @param String $db_name
	 * @return Boolean
	 */
	public static function table_is_lock($table_name, $db_name = null) {
		if (!$db_name) {
			$db_name = mydb()->db;
		}
		$stmt =
			'SHOW OPEN TABLES FROM `'
			. $db_name
			. '` LIKE "'
			. $table_name
			. '"; -- {reset:false}';
		$dbs = mydb::select($stmt);
		$isTableLock = false;
		foreach ($dbs->items as $rs) {
			if ($rs->In_use) {
				$isTableLock = true;
				break;
			}
		}
		return $isTableLock;
	}

	private function __fetch_fields($stmt) {
		$fields = [];
		$metadata = $stmt->result_metadata();
		//debugMsg(print_r($metadata,1));
		if (!isset($metadata)) {
			return;
		}
		while ($field = $metadata->fetch_field()) {
			//$fields->{$field->name} = $field;
			$fields[$field->name] = $field;
		}
		return $fields;
	}

	public static function printTable($dbs, $options = '{}') {
		$defaults = '{class: ""}';
		$options = \SG\json_decode($options, $defaults);
		$thead = [];

		if (is_array($dbs->items)) {
			foreach (reset($dbs->items) as $key => $value) {
				$thead[] = $key;
			}
		} else {
			foreach (reset($dbs) as $key => $value) {
				$thead[] = $key;
			}
		}

		$tables = new Table();
		if ($options->class) {
			$tables->addClass($options->class);
		}
		$tables->thead = $thead;

		if (is_array($dbs->items)) {
			foreach ($dbs->items as $value) {
				$tables->children[] = (array) $value;
			}
		} else {
			foreach ($dbs as $value) {
				$tables->children[] = (array) $value;
			}
		}

		return $tables->build();
	}

	public static function setMultiQuery($value = true) {
		mydb()->_multiquery = $value;
	}
} // end of class mydb
?>
