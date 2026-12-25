<?php
/**
 * core     :: Common class
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2007-07-09
 * Modified :: 2026-12-24
 * Version  :: 32
 */

/********************************************
 * Class :: sgClass
 * Base class of SoftGanz Framework
 ********************************************/
class sgClass {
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
		return $this->count ? $this->count : 0;
	}

	public function __set($name, $value) {
		//debugMsg('SET '.$name.' = '.(is_string($value) ? $value : gettype($value)));
		$this->{$name} = $value;
	}

	public function __get($name) {
		if (isset($this->{$name})) {
			return $this->{$name};
		} else if (isset($this->_PROPERTY->{$name})) {
			return $this->_PROPERTY->{$name};
		}

		/*
		$trace = debug_backtrace();
		trigger_error(
			'Undefined property via __get(): ' . $name .
			' in ' . $trace[0]['file'] .
			' on line ' . $trace[0]['line'],
			E_USER_NOTICE
		);
		*/
		return null;
	}

}




/********************************************
 * Class :: Cfg
 * Cfg class for keep core system configuration
 ********************************************/
class Cfg {
	public $cfg = array();

	function __construct($cfg_file=null) {
		if ( $cfg_file ) foreach ( explode(";",$cfg_file) as $cfile ) $this->load($cfile);
	}

	/**
	 * Property :: value
	 * purpose : get configuration value
	 */
	function value($key=null,$cfg_value=null) {
	global $cfg;
		$cfg_name=isset($this) && get_class($this)=='cfg' ? 'this':'cfg';
		if (isset($cfg_value)) $$cfg_name->cfg[$key]=$cfg_value;
		if (isset($key)) {
			$ret = isset($$cfg_name->cfg[$key]) ? $$cfg_name->cfg[$key] : null;
		} else $ret = $$cfg_name->cfg;
		if (is_object($ret) || is_array($ret)) reset($ret);
		return $ret;
	}

	/**
	 * Method :: load
	 * purpose : process configuration line and store in property cfg
	 */
	function load($config_file_list=null,$folders=null) {
		//echo 'load config from <b>'.$config_file_list.'</b> in folder '.$folders.'<br>';
		if (is_array($config_file_list)) {
			$this->cfg=array_merge($this->cfg,$config_file_list);
			ksort($this->cfg);
		} else if ($config_file_list) {
			$folders=isset($folders)?explode(';',$folders):array('.');
			foreach ( explode(";",$config_file_list) as $config_file ) {
				foreach ($folders as $folder) {
					$each_config_file=$folder.'/'.$config_file;
					if ( file_exists($each_config_file) and is_file($each_config_file) ) {
						include($each_config_file);
						if (isset($cfg) && is_array($cfg)) $this->cfg=array_merge($this->cfg,$cfg);
						break;
					}
				}
			}
		ksort($this->cfg);
		}
	}

	/**
	 * Method :: add
	 * purpose : add config value
	 */
	function add($key,$value) {
	global $cfg;
		$cfg_name=get_class($this)=='cfg' ? 'this':'cfg';
		$$cfg_name->cfg[$key]=$value;
	}

	/**
	 * Method :: delete
	 * purpose : delete config value
	 */
	function delete($key) {
	global $cfg;
		$cfg_name=get_class($this)=='cfg' ? 'this':'cfg';
		unset($$cfg_name->cfg[$key]);
	}
} // end of class cfg




/********************************************
 * Class :: Timer
 * Timer class for timer of execution
 ********************************************/
class Timer {
	public $time = [];

	function start($key=null) { $this->time[$key]["start"] = microtime(); } //start

	function stop($key=null) { $this->time[$key]["stop"] = microtime(); } //stop

	function get($key=null,$digit=null) {
		if (!isset($this->time[$key]["start"]) || !isset($this->time[$key]["stop"])) {
			return false;
		}
		$result = $this->elapsed($this->time[$key]["start"], $this->time[$key]["stop"])*1000;
		if (isset($digit)) $result = number_format($result, $digit);

		return $result;
	} //getTime

	function build($key=null) { return ' <span style="padding:3px;color:red;">timer of '.$key.' is '.$this->get($key).' ms.</span>'; }

	function debug($debug=null,$key=null) { if (cfg($debug) || debug('timer')) return $this->build($key); }

	function elapsed($a, $b) {
		list($a_micro, $a_int) = explode(' ', $a ?? '');
		list($b_micro, $b_int) = explode(' ', $b ?? '');

		$a_micro = floatval($a_micro);
		$a_int = intval($a_int);
		$b_micro = floatval($b_micro);
		$b_int = intval($b_int);

		if ($a_int > $b_int) {
			return ($a_int - $b_int) + ($a_micro - $b_micro);
		}
		else if ($a_int == $b_int) {
			if ($a_micro > $b_micro) {
				return ($a_int - $b_int) + ($a_micro - $b_micro);
			}
			else if ($a_micro<$b_micro) {
				return ($b_int - $a_int) + ($b_micro - $a_micro);
			}
			else {
				return 0;
			 }
		}
		else { // $a_int < $b_int
			return ($b_int - $a_int) + ($b_micro - $a_micro);
		}
	} //elapsed
} // end of class Timer




/********************************************
 * Class :: Session
 * Session class for php session management using database
 *
 * REMARK :: TO DEBUG SIGN IN SESSION, REMOVE CLASS form.signform in library-xx.xx.js
 ********************************************/
class Session implements SessionHandlerInterface {

	// Capture PDO connection reference while it is still alive (set in open()).
	// Hold the PDO object so session write() does not depend on the DB wrapper.
	private ?\PDO $PDO = null;

	public function __construct() {}

	public function __destruct() {
		// echo 'SESSION DESTRUCT<br>';
		return session_write_close();
	}

	#[\ReturnTypeWillChange]
	public function open($path, $name) {
		// echo 'SESSION OPEN<br>';
		// Capture PDO connection while it's still alive
		if (function_exists('R')) {
			$DB = R('DB')->connection;
			if ($DB && $DB->PDO()) $this->PDO = $DB->PDO();
		}
		return true;
	}

	#[\ReturnTypeWillChange]
	public function close() {
		// echo 'SESSION CLOSE<br>';
		return true;
	}

	#[\ReturnTypeWillChange]
	public function read($sess_id) {
		// echo 'SESSION READ<br>';
		if (!$this->PDO) return '';
		$row = \DB::select(
			'SELECT `sess_data` FROM %session% WHERE `sess_id` = :id LIMIT 1',
			var: [':id' => $sess_id]
		);
		return $row->sess_data ?? '';
	}

	#[\ReturnTypeWillChange]
	public function write($sess_id = null, $data = null) {
		// echo 'SESSION WRITE<br>';
		$debug = false;
		if ($debug) echo 'Session write of '.$sess_id.'<br />data = '.$data.'<br />';

		$userInfo = isset($_SESSION['user']) ? (object) $_SESSION['user'] : (object) [];

		if (!$this->PDO) return false;

		if ($debug) print_o($this->PDO, 'write:PDO', 1);

		if ($debug) print_o($userInfo, '$userInfo', 1);

		// $username = $_SESSION['user']->username ?? null;
		// echo 'WRITE SESSION<br>';
		try {
			$stmt = $this->PDO->prepare(
				'INSERT INTO ' . db('%session%') . '
				(`sess_id`, `user`, `expire`, `sess_start`, `sess_last_acc`, `sess_data`)
				VALUES (:sess_id, :expire1, :user1, NOW(), NOW(), :data1)
				ON DUPLICATE KEY UPDATE
					`sess_last_acc` = NOW()
					, `expire` = :expire2
					, `user` = :user2
					, `sess_data` = :data2'
			);
			$stmt->execute([
				':sess_id' => $sess_id,
				':expire1' => $userInfo->remember ?? 0,
				':expire2' => $userInfo->remember ?? 0,
				':user1' => $userInfo->username ?? '',
				':user2' => $userInfo->username ?? '',
				':data1' => $data,
				':data2' => $data,
			]);
		} catch (\Throwable $exception) {
			// echo 'SESSION UPDATE ERROR: ' . get_class($exception) . '<br />';
			// echo 'SESSION UPDATE ERROR: ' . $exception->getMessage() . '<br>';
			return false;
		}
		// echo 'SESSION WRITE DONE!!!<br>';
		return true;
	}

	#[\ReturnTypeWillChange]
	public function destroy($sess_id) {
		// echo 'SESSION DESTROY<br>';
		if (!$this->PDO) return true;
		\DB::query(
			'DELETE FROM %session% WHERE sess_id = :id LIMIT 1',
			var: [':id' => $sess_id]
		);
		return true;
	}

	#[\ReturnTypeWillChange]
	public function gc($maxLifetime = 86400) {
		// echo 'SESSION GC<br>';
		if (!$this->PDO) return true;

		\DB::query(
			'DELETE FROM %session% WHERE sess_last_acc < :end',
			var: [':end' => date('Y-m-d H:i:s', time() - $maxLifetime)]
		);

		LogModel::save([
			'module' => 'session',
			'keyword' => 'gc',
			'message' => 'gc was execute',
		]);
		
		return true;
	}
}




/********************************************
 * Class :: Arrays
 * Arrays class for array data
 ********************************************/
class Arrays {
	static function value($arr=array(),$name='', $options = array()) {
		if ($name && is_object($arr)) {$prefix='->';$suffix='';}
		else if ($name && is_array($arr)) {$prefix='[';$suffix=']';}
		else $prefix=$suffix='';
		$result = '<ul class="array-value '.(isset($options['class']) ? $options['class'] : '').'" style="margin:0 0 0 15px;padding:0px;">'._NL;
		if ( is_object($arr) || (is_array($arr) and count($arr) > 0) ) {
			foreach ( $arr as $key=>$value ) {
				$vtype = GetType($value);
				$result .= '<li><span style="color:#ff9a56">'.$name.$prefix.$key.$suffix.'</font> <font color=gray>['.$vtype.']</font> : ';
				switch ($vtype) {
					case 'boolean' : $result .= $value ? 'true' : 'false'; break;
					case 'array' : $result .= self::value($value,$name.$prefix.$key.$suffix); break;
					case 'object' : $result .= self::value($value,$name.$prefix.$key.$suffix); break;
					default :
						if (preg_match('/^(SELECT|UPDATE|INSERT|DELETE)/i', $value)) {
							$result = '<pre>'.$value.'</pre>';
						} else {
							$result .= '<font color="#ff9a56">'.htmlSpecialChars($value).'</font>';
						}
						break;
				}
				$result .= '</li>'._NL;
			}
		} else $result .= '<li>(empty)</li>'._NL;
		$result .= '</ul>'._NL;
		return $result;
	}

	static function table($arr=array(),$name="") {
		if (is_resource($arr)) {
			if (!function_exists('db_fetch_object')) return;
			$$data = [];
			while ($item = db_fetch_object($arr)) $data[] = (array) $item;
			$arr = $data;
		}
		if (!is_array($arr) || empty($arr)) return false;
		$firstElement = array_first($arr);
		$header = array_keys($firstElement['value']);
		$no = 0;
		$ret = '<table class="item" cellspacing=0 cellpadding=2><caption>'.$name.'</caption><tr>';
		foreach ($header as $key) $ret .='<th>'.$key.'</th>';
		$ret .= '</tr>';
		foreach ($arr as $item) {
			$ret .= '<tr valign="top" class="'.(++$no%2?'odd':'even').'">';
			foreach ($item as $value) $ret .= '<td>'.$value.'</td>';
			$ret .= '</tr>';
		}
		$ret .= '</table>';
		return $ret;
	}

	static function convert($arr=array(),$flags=null) {
		$result = array();
		if ( ! is_array($arr) or count($arr) == 0 ) return $result;
		foreach ( $arr as $key=>$value ) {
			if ( is_array($value) ) {
				if ( $flags & _KEYTOLOWER ) $key = StrToLower($key);
				if ( $flags & _KEYTOUPPER ) $key = StrToUpper($key);
				$result[$key] = Arrays::Convert($value,$flags) ;
			} else {
				if ( is_numeric($flags) && ($flags & _REMOVEEMPTY) && is_string($value) && trim($value) == '' ) {
					unset($result[$key]);
				} else {
					if (is_numeric($flags) && is_String($value)) {
						if ( $flags & _TRIM ) $value = trim($value);
						if ( $flags & _STRIPSLASHES ) $value = stripSlashes($value);
						if ( $flags & _ADDSLASHES ) $value = addSlashes($value);
						if ( $flags & _HTMLSPECIALCHARS ) $value = htmlSpecialChars($value,ENT_QUOTES);
						if ( $flags & _NEWLINE_TO_BR ) $value = nl2br($value);
						if ( $flags & _URLENCODE ) $value = urlEncode($value);
						if ( $flags & _STRIPTAG ) $value = \sg_strip_tags($value);
					}
					if (is_numeric($flags) && $flags & _KEYTOLOWER ) $key = strToLower($key);
					if (is_numeric($flags) && $flags & _KEYTOUPPER ) $key = strToUpper($key);
					$result[$key] = $value;
				}
			}
		}
		return $result;
	}

	/**
	 * Method :: Search
	 * purpose : search string or string in array from any array
	 * 
	 * use :
	 * string arrays::search(string needle , array haystack )
	 * 
	 * return needle string if found in array
	*/
	static function search($needle=null,$haystack=array()) {
		$result=false;

		foreach ( $haystack as $k=>$v ) {
			if ( Is_Array($v) ) {
				if ( $result = arrays::search($needle,$v) ) break;
			} else {
				$v=preg_replace('/ /','',$v);
				if ( preg_match("/$needle/i",$v) ) {
					return $result=$v;
				}
			}
		}
		return $result;
	}
} // end of class Arrays




/********************************************
 * Class :: Cache
 * Cache class for manage cache
 ********************************************/
class Cache {
	public static function add(string $cid, object $data, int $expire, string $headers) {
		\DB::query(
			'INSERT INTO %cache%
			(`cid`, `data`, `expire`, `created`, `headers`)
			VALUES
			(:cid, :data, :expire, :created, :headers)
			ON DUPLICATE KEY UPDATE
			`cid` = :cid',
			var: [
				':cid' => $cid,
				':data' => \SG\json_encode($data),
				':expire' => $expire,
				':created' => time(),
				':headers' => $headers,
			]
		);
	}

	public static function get(string $cid): object|null {
		$cache = \DB::select(
			'SELECT `cid`, `headers`, `data`, `expire`, `created` FROM %cache% WHERE `cid` = :cid LIMIT 1',
			var: [':cid' => $cid]
		);

		if (empty($cache->headers)) return null;

		$cache->data = preg_match('/^{/', $cache->data) ? \SG\json_decode($cache->data) : unserialize($cache->data);
		$cache->data->token = $cache->data->session;
		$cache->remain = $cache->expire - time();

		return $cache;
	}

	public static function clear(string $cacheId, ?string $username = null) {
		if (empty($cacheId)) return false;

		\DB::query(
			'DELETE FROM %cache% %WHERE% LIMIT 1',
			where: [
				['`cid` = :cid', ':cid' => $cacheId],
				$username ? ['`headers` = :username', ':username' => $username] : null
			]
		);
	}

	public static function clear_expire() {
		\DB::query(
			'DELETE FROM %cache% WHERE expire > 0 AND expire < :ctime',
			var: [':ctime' => time()]
		);
	}

	public static function getByCondition(?string $username = null, ?string $orderBy = 'expire', ?string $sortDirection = 'DESC') {
		$orderList = [
			'expire' => '`cache`.`expire`'
		];

		return \DB::select(
			'SELECT
			`cache`.`headers` AS `username`
			, `cache`.`created`
			, `cache`.`expire`
			, `cache`.`data` ->> "$.ip" AS `ip`
			, `cache`.`cid` AS `token`
			FROM %cache% AS `cache`
			%WHERE%
			ORDER BY $ORDER$ $SORT$',
			where: [
				$username ? ['`cache`.`headers` = :username', ':username' => $username] : null
			],
			var: [
				'$ORDER$' => $orderList[$orderBy] ?? $orderList['expire'],
				'$SORT$' => $sortDirection
			]
		);
	}
} //--- End of class Cache




/*********************************
 * Class  :: classFile
 **********************************/
class classFile {
	public $format=array();
	public $upload=null;
	public $folder=null;
	public $filename=null;
	public $upload_folder;
	public $destination=null;
	public $replace=false;
	public $check_valid_name=true;

	function __construct($upload=null,$folder=null,$format=null) {
		if (isset($upload)) $this->upload=(object)$upload;
		if (isset($folder)) $this->folder=$folder;
		if (isset($format)) $this->format=$format;
		if ($this->upload->name) {
			$this->upload->_file=sg_explode_filename($this->upload->name,'pic');
			$this->filename=$this->upload->_file->name;
			$this->destination=$this->folder.$this->filename;
		}
	}

	function set_upload($upload) {
		$this->upload=(object)$upload;
		$this->filename=sg_valid_filename($upload->name);
	}

	function set_folder($folder=null) {
		$this->folder=$folder?$folder:cfg('upload.folder').i()->username.'/';
		return $this->upload_folder;
	}

	function set_filename($filename) {
		$this->filename=$filename;
		$this->upload->_file=sg_explode_filename($filename);
		return $this->filename;
	}

	function valid_format() { return in_array($this->upload->type,$this->format); }

	function valid_extension() { return in_array($this->upload->_file->ext,$this->format); }

	function valid_size($size) { return $this->upload->size <= $size;}

	function duplicate() { return file_exists($this->folder.$this->filename) && is_file($this->folder.$this->filename);}

	function check_upload_folder() {
		if (!file_exists($this->folder)) {
			mkdir($this->folder);
			if (cfg('upload.folder.chmod')) chmod($this->folder,cfg('upload.folder.chmod'));
		}
	}

	function generate_nextfile($name = 'pic', $digit = 20) {
		$new_filename = sg_generate_nextfile($this->folder, $name, $this->upload->_file->ext, $digit);
		$this->upload->_file = sg_explode_filename($new_filename);
		$this->set_filename($this->upload->_file->name);
	}

	function copy() {
		$src_file=$this->upload->tmp_name;
		$dest_file=$this->folder.$this->filename;

		$this->check_upload_folder();

		if (!copy($src_file,$dest_file)) return false;

		if (cfg('upload.file.chmod') && file_exists($dest_file) && is_file($dest_file)) chmod($dest_file,cfg('upload.file.chmod'));
		return true;
	}
}//--- End Of Class classFile




/********************************************
 * Class :: Firebase
 * Firebase Realtime Database client (Admin SDK pattern)
 * - ใช้ Service Account (ส่งผ่าน $sa) สร้าง OAuth2 access token
 * - เรียก Realtime Database REST API ด้วย curl (ไม่พึ่งพา library ภายนอก)
 ********************************************/
class Firebase {
	private string $projectId; // project id หรือ host เช่น sg-cityclimate / https://sg-cityclimate.firebaseio.com
	private string $table;   // เช่น cityclimate
	private $sa;             // service account (object/array) + config อื่น ๆ
	private ?string $accessToken = null;
	private ?int $tokenExp = null;
	private array $debug = [];

	public function __construct(?object $sa, string $table = '') {
		// $sa = is_object($sa) ? $sa : (object) ($sa ?? []);
		$this->sa = $sa;
		$this->projectId = trim((string) ($this->sa->project_id ?? ''));
		$this->table = trim($table, '/');
		$this->debug = [
			'projectId' => $this->projectId,
			'table' => $table,
			'sa' => $this->sa,
		];
		if ($this->sa === null) $this->debug['error'] = 'No service accounts: Firebase Admin SDK';
	}

	/**
	 * Debuging info
	 *
	 * @return array
	 */
	function debug(): array {return $this->debug;}

	function projectId(): string {return $this->projectId;}

	public function getAccessToken(): string { return $this->accessToken(); }
	
	/**
	 * base URL ของ database
	 */
	private function baseUrl(): string {return 'https://' . $this->host();}

	private static function base64url(string $s): string {return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');}

	/**
	 * คืน host ของ Realtime Database เสมอ (ตัด scheme / เติม .firebaseio.com ถ้าจำเป็น)
	 */
	function host(): string {return $host = $this->projectId . '.firebaseio.com';}

	/**
	 * Base64 url decode
	 *
	 * @param string $s
	 * @return string
	 */
	private static function base64urlDecode(string $s): string {
		$s = strtr($s, '-_', '+/');
		$pad = strlen($s) % 4;
		if ($pad) $s .= str_repeat('=', 4 - $pad);
		return (string) base64_decode($s);
	}

	/**
	 * สร้าง JWT จาก service account (RS256) — วิธีเดียวกับ Firebase Admin SDK
	 */
	private function makeJwt(int $now): string {
		$sa = is_object($this->sa) ? $this->sa : (object) $this->sa;

		// private key จาก service account JSON อาจถูกเก็บเป็น literal "\n"
		// (backslash-n) แทน newline จริง ทำให้ openssl_sign ล้มเหลวเงียบ → ค่าว่าง → Invalid JWT Signature
		$privateKey = (string) ($sa->private_key ?? '');
		if (strpos($privateKey, '\n') !== false) {
			$privateKey = str_replace('\n', "\n", $privateKey);
		}
		$privateKey = trim($privateKey);

		$header = self::base64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
		$claim = self::base64url(json_encode([
			'iss' => $sa->client_email ?? '',
			'scope' => 'https://www.googleapis.com/auth/firebase.database https://www.googleapis.com/auth/userinfo.email',
			'aud' => 'https://oauth2.googleapis.com/token',
			'iat' => $now,
			'exp' => $now + 3600,
		]));
		$sig = '';
		$ok = openssl_sign("$header.$claim", $sig, $privateKey, OPENSSL_ALGO_SHA256);
		if ($ok === false) {
			// debugMsg(openssl_error_string(), 'openssl_error');
			throw new \RuntimeException('Cannot sign JWT: invalid service account private key');
		}
		return "$header.$claim." . self::base64url($sig);
	}

	/**
	 * คืน OAuth2 access token (cache จนหมดอายุ) — ถ้าไม่มี $sa คืนค่าว่าง
	 */
	private function accessToken(): string {
		if ($this->sa === null) return '';
		$now = time();
		if ($this->accessToken !== '' && $this->accessToken !== null && $this->tokenExp > $now + 60) {
			return $this->accessToken;
		}
		$jwt = $this->makeJwt($now);
		$ch = curl_init('https://oauth2.googleapis.com/token');
		curl_setopt_array($ch, [
			CURLOPT_POST => true,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
			CURLOPT_POSTFIELDS => http_build_query([
				'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
				'assertion' => $jwt,
			]),
		]);
		$raw = curl_exec($ch);
		curl_close($ch);
		$resp = json_decode($raw, true);
		$this->accessToken = $resp['access_token'] ?? '';
		$this->tokenExp = $now + (int) ($resp['expires_in'] ?? 3600);
		return $this->accessToken;
	}

	/**
	 * คืน HTTP header สำหรับแนบ access token (Bearer) — ถ้าไม่มี token คืน array ว่าง
	 */
	private function authHeaders(): array {
		$token = $this->accessToken();
		return $token !== '' ? ['Authorization: Bearer ' . $token] : [];
	}

	/**
	 * POST → สร้าง node ใหม่ใต้ /$table (คืนค่า JSON {"name":<key>})
	 */
	function post($data) {
		if ($this->sa === null) return null;

		$url = $this->baseUrl() . '/' . $this->table . '.json';
		$body = json_encode($data);
		$ch = curl_init($url);
		curl_setopt_array($ch, [
			CURLOPT_CUSTOMREQUEST => 'POST',
			CURLOPT_POSTFIELDS => $body,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_TIMEOUT => 3,
			CURLOPT_HTTPHEADER => $header = array_merge(
				[
					'Content-Type: application/json',
					'Content-Length: ' . strlen($body)
				],
				$heaauthHeadersder = $this->authHeaders()
			),
		]);

		$result = curl_exec($ch);
		curl_close($ch);

		$this->debug['posthUrl'] = $url;
		$this->debug['body'] = $body;
		$this->debug['header'] = $header;
		$this->debug['result'] = $result;

		return $result;
	}

	/**
	 * PUT → เขียนทับ /$table/$key
	 */
	function put($key, $data) {
		if ($this->sa === null) return null;

		$url = $this->baseUrl() . '/' . $this->table . '/' . $key . '.json';
		$body = json_encode($data);
		$ch = curl_init($url);
		curl_setopt_array($ch, [
			CURLOPT_CUSTOMREQUEST => 'PUT',
			CURLOPT_POSTFIELDS => $body,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_TIMEOUT => 3,
			CURLOPT_HTTPHEADER => $header = array_merge(
				[
					'Content-Type: application/json',
					'Content-Length: ' . strlen($body)
				],
				$heaauthHeadersder = $this->authHeaders()
			),
		]);

		$result = curl_exec($ch);
		curl_close($ch);

		$this->debug['puthUrl'] = $url;
		$this->debug['body'] = $body;
		$this->debug['header'] = $header;
		$this->debug['result'] = $result;

		return $result;
	}

	/**
	 * PATCH → อัปเดตบางฟิลด์ใน /$table/$key
	 */
	function patch($key, $data) {
		if ($this->sa === null) return null;

		$url = $this->baseUrl() . '/' . $this->table . '/' . $key . '.json';
		$body = json_encode($data);
		$ch = curl_init($url);
		curl_setopt_array($ch, [
			CURLOPT_CUSTOMREQUEST => 'PATCH',
			CURLOPT_POSTFIELDS => $body,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_TIMEOUT => 3,
			CURLOPT_HTTPHEADER => $header = array_merge(
				[
					'Content-Type: application/json',
					'Content-Length: ' . strlen($body)
				],
				$heaauthHeadersder = $this->authHeaders()
			),
		]);

		$result = curl_exec($ch);
		curl_close($ch);

		$this->debug['patchUrl'] = $url;
		$this->debug['body'] = $body;
		$this->debug['header'] = $header;
		$this->debug['result'] = $result;

		return $result;
	}

	/**
	 * เรียก Cloud Function (HTTP trigger) — config รับจาก $sa
	 */
	function functions($funcName, $data, $options = '{}') {
		if ($this->sa === null) return null;
		$sa = is_object($this->sa) ? $this->sa : (object) ($this->sa ?? []);
		$functionsHost = $sa->functions ?? null;
		$url = 'https://' . $functionsHost . '-' . $this->host() . '.cloudfunctions.net/' . $funcName;

		$token = null;
		if (isset($sa->imed) && is_object($sa->imed)) {
			$token = $sa->imed->token->firebase ?? ($sa->imed->firebase ?? null);
		}
		if ($token === null) {
			$token = $sa->token ?? null;
		}
		$data['token'] = $token;

		$data_string = json_encode($data);

		$ch = curl_init($url);
		curl_setopt_array($ch, [
			CURLOPT_CUSTOMREQUEST => 'POST',
			CURLOPT_URL => $url,
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => $data_string,
			CURLOPT_TIMEOUT => 1,
			CURLOPT_CONNECTTIMEOUT => 1,
			CURLOPT_RETURNTRANSFER => false,
		]);

		ob_start();
		$ret = curl_exec($ch);
		ob_end_clean();

		return $ret;
	}
} // End of class Firebase


/*********************************
 * Class  :: Jwt
 **********************************/
class Jwt {
	public static function generate($headers, $payload, $secret = 'secret') {
		$headers_encoded = Jwt::base64url_encode(json_encode($headers));

		$payload_encoded = Jwt::base64url_encode(json_encode($payload));

		$signature = hash_hmac('SHA256', "$headers_encoded.$payload_encoded", $secret, true);
		$signature_encoded = Jwt::base64url_encode($signature);

		$jwt = "$headers_encoded.$payload_encoded.$signature_encoded";

		return $jwt;
	}

	public static function isValid($jwt, $secret = 'secret') {
		// split the jwt
		$tokenParts = explode('.', $jwt);
		$header = base64_decode($tokenParts[0]);
		$payload = base64_decode($tokenParts[1]);
		$signature_provided = $tokenParts[2];

		// echo '$jwt = '.$jwt.'<br /><br />';
		// echo '$header = '.$header.'<br /><br />';
		// echo '$payload = '.$payload.'<br /><br />';
		// check the expiration time - note this will cause an error if there is no 'exp' claim in the jwt
		$expiration = json_decode($payload)->exp;
		$is_token_expired = ($expiration - time()) < 0;

		// echo 'expiration = '.$expiration.' '.date('Y-m-d H:i:s', $expiration).'<br /><br />';
		// build a signature based on the header and payload using the secret
		$base64_url_header = Jwt::base64url_encode($header);
		$base64_url_payload = Jwt::base64url_encode($payload);
		$signature = hash_hmac('SHA256', $base64_url_header . "." . $base64_url_payload, $secret, true);
		$base64_url_signature = Jwt::base64url_encode($signature);

		// verify it matches the signature provided in the jwt
		$is_signature_valid = ($base64_url_signature === $signature_provided);

		// echo '$base64_url_signature = '.$base64_url_signature.'<br /><br />';
		// echo '$signature_provided = '.$signature_provided.'<br /><br />';

		return (object) [
			'header' => json_decode($header),
			'payload' => json_decode($payload),
			'expiration' => $expiration,
			'signature' => $base64_url_signature,
			'signatureProvided' => $signature_provided,
			'valid' => $is_token_expired || !$is_signature_valid ? 0 : 1,
		];
		if ($is_token_expired || !$is_signature_valid) {
			return FALSE;
		} else {
			return TRUE;
		}
	}

	public static function base64url_encode($str) {
	    return rtrim(strtr(base64_encode($str), '+/', '-_'), '=');
	}
}

class Url {
	/**
	 * Generate url for anchor
	 * @param String $url
	 * @param String $get
	 * @param String $frement
	 * @return String
	 */
	static function link($url = null, $get = null, $frement = null, $subdomain = null) {
		$get_a = '';
		$ret = '';
		if (isset($get) && is_array($get)) {
			foreach ($get as $k => $v) if (!is_null($v)) $get_a .= $k.'='.$v.'&';
			$get = rtrim($get_a, '&');
			if (empty($get)) unset($get);
		}
		if (substr($url,0,2) === '//') ; // do nothing
		else if (substr($url,0,1) === '/') $url = substr($url,1);

		$fullUrl = preg_match('/^(\/\/|http\:\/\/|https\:\/\/)/', $url, $out) ? '' : cfg('url');

		if (cfg('clean_url')) {
			$ret .= isset($url) ? $url : cfg('clean_url_home');
			if ( isset($get) ) $ret .= '?'.$get;
		} else {
			$ret .= $url ? '?'.$url : '';
			if ( isset($get) ) $ret .= ($url ? '&' : '?').$get;
		}
		if ($frement) $ret .= '#'.$frement;
		//	echo 'url alias of '.$ret.' = '.url_alias($ret)->system.'<br >';
		if ($url_alias = url_alias_of_system($ret)) $ret = $url_alias->system;
		$ret = cfg('url.domain').(cfg('url.domain') ? '' : $fullUrl) . $ret;
		return $ret;
	}

	static function file($url, $get = null) {
		if (isset($get)) $get = preg_replace('/^\?/', '', $get);
		$ret = '';
		$ret .= $url;
		if (isset($get)) $ret .= '?'.$get;
		// if ($frement) $ret .= '#'.$frement;
		$ret = cfg('url') . $ret;
		return $ret;
	}

	static function js($url, $get = null) {
		if (isset($get)) $get = preg_replace('/^\?/', '', $get);
		$ret = '';
		if (cfg('clean_url')) {
			$ret .= $url;
			if (isset($get)) $ret .= '?'.$get;
		} else {
			$ret .= '?'.$url;
			if (isset($get)) $ret .= '&'.$get;
		}
		// if ($frement) $ret .= '#'.$frement;
		//	echo 'url alias of '.$ret.' = '.url_alias($ret)->system.'<br >';
		if ($url_alias = url_alias_of_system($ret)) $ret = $url_alias->system;
		$ret = cfg('url') . $ret;
		return $ret;
	}
}

/**
 * Class    :: Request
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-04-16
 * Modified :: 2026-10-02
 * Version  :: 3
 */
class Request {
	/**
	 * Get value by key from $_POST
	 * @param string $key
	 * @param string $regx
	 * @param mixed $defaultValue
	 * @param integer $flag
	 * @return mixed
	 */
	public static function post($key = null, $regx = null, mixed $defaultValue = null, $flag = _TRIM) {
		static $count = 0;

		$count++;
		$post = $_POST;

		return self::getValue($post, $key, $regx, $defaultValue, $flag);
	}

	/**
	 * Get value by key from $_GET
	 * @param string $key
	 * @param string $regx
	 * @param mixed $defaultValue
	 * @param integer $flag
	 * @return mixed
	 */
	public static function get($key = null, $regx = null, mixed $defaultValue = null, $flag = _TRIM) {
		static $count = 0;

		$count++;
		$get = self::getRequestValue($_GET);

		return self::getValue($get, $key, $regx, $defaultValue, $flag);
	}

	/**
	 * Get value by key from $_REQUEST
	 * @param string $key
	 * @param string $regx
	 * @param mixed $defaultValue
	 * @param integer $flag
	 * @return mixed
	 */
	public static function all($key = null, $regx = null, mixed $defaultValue = null, $flag = _TRIM) {
		static $count = 0;

		$count++;
		$request = self::getRequestValue($_REQUEST);

		return self::getValue($request, $key, $regx, $defaultValue, $flag);
	}

	/**
	 * Get request value and remove first element
	 *
	 * @param array $request
	 * @return array
	 */
	static private function getRequestValue(array $request): array {
		$request = (array) array_replace_recursive([], $request); // Clone array to avoid reference issues
		$request = array_slice($request, 1, null, true); // Remove first element which is controller command, preserve keys
		return $request;
	}

	/**
	 * Get value by key from $values
	 * @param array $values
	 * @param string $key
	 * @param string $regx
	 * @param mixed $defaultValue
	 * @param integer $flag
	 * @return mixed
	 */
	static private function getValue($values, $key, $regx, mixed $defaultValue, $flag = _TRIM): mixed {
		if (!user_access('input format type script')) $flag = $flag | _STRIPTAG;

		if ($flag) $values = Arrays::convert($values, $flag);

		if (!isset($key)) return (object) $values;

		// Multiple request key
		if (is_array($key)) {
			$srcValue = null;
			foreach ($key as $getKey) {
				$srcValue = $values[$getKey] ?? null;
				// Value not set or is set but empty string
				if (is_null($srcValue) || $srcValue === '') continue;

				// If found then break
				break;
			}
		} else {
			// Single request key
			$srcValue = $values[$key] ?? null;
		}

		// Check valid with regular expression
		if ($regx) {
			// Return null on array|object|null
			if (is_array($srcValue) || is_object($srcValue)) {
				$srcValue = null;
			}
			// Start validation
			$value = \SG\valid($srcValue, $regx);
			if ($value != $srcValue) $value = null;

			if ($regx === 'int' && $value != '' && !is_null($value)) {
				$value = intval($value);
			}
			// debugMsg('key = ' . $key . ', regx = ' . $regx . ', src = ' . '(' . gettype($values[$key]) . ') ' . $values[$key] . ', value = (' . (gettype($value)) . ') ' . (gettype($value) === 'boolean' ? ($value ? 'true' : 'false') : $value));
		} elseif (is_array($srcValue) || is_object($srcValue) || is_null($srcValue)) {
			// return on array, object, null
			return self::setDefaultValue($srcValue, $defaultValue);
		} else {
			$value = $srcValue;
		}


		return self::setDefaultValue($value, $defaultValue);
	}

	/**
	 * Check defaut value
	 *
	 * @param mixed $value
	 * @param mixed $defaultValue
	 * @return mixed
	 */
	private static function setDefaultValue(mixed $value, mixed $defaultValue): mixed {
		if ($value === '') $value = null;
		return is_null($value) && !is_null($defaultValue) ? $defaultValue : $value;
	}
}
?>