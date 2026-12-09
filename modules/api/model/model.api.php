<?php
/**
 * API     :: API Model
 * Created :: 2023-11-13
 * Modify  :: 2026-12-09
 * Version :: 7
 *
 * @usage import('model:module.modelname.php')
 * @usage new ApiModel([])
 * @usage ApiModel::function($conditions)
 */

use Softganz\DB;
use Softganz\JsonDataModel;
use Softganz\DBException;

class ApiModel {
	function __construct($args = []) {}

	/**
	 * Send API
	 * @param mixed $curlOptions By-ref: receives the built cURL options array
	 *        with sensitive headers redacted (safe to persist/log)
	 * @param string|null $url
	 * @param string|null $method
	 * @param mixed $postFields
	 * @param array|null $auth ['key' => header name, 'value' => secret]
	 * @param string|null $contentType
	 * @param string|null $result
	 * @param bool|null $debug
	 * @param bool|null $returnTransfer
	 * @param int|null $timeout Total timeout in seconds (0 = default 15, clamped to 120)
	 * @param ?array $headers
	 */
	public static function send(
		mixed &$curlOptions = null,
		?string $url = null,
		?string $method = 'GET',
		mixed $postFields = null,
		?array $auth = null,
		?string $contentType = null,
		?string $result = null,
		?bool $debug = null,
		bool $returnTransfer = true,
		int $timeout = 0,
		bool $followLocation = false,
		?array $headers = [],
		int $maxResponseSize = 10485760
	) {
		$method = strtoupper((string) $method);
		$headers = $headers ?? [];

		// SSRF guard: https + allowlisted host only (loopback http allowed for local services)
		$protocols = self::assertUrlAllowed((string) $url);

		// Reject CR/LF in anything that becomes a header line (header injection)
		$hasCrlf = static fn($v) => is_string($v) && preg_match('/[\r\n]/', $v);
		if (
			$hasCrlf($contentType) ||
			($auth &&
				($hasCrlf($auth['key'] ?? null) || $hasCrlf($auth['value'] ?? null))) ||
			array_filter($headers, $hasCrlf)
		) {
			throw new \InvalidArgumentException('Invalid header value');
		}
		if (
			$auth &&
			(!isset($auth['key'], $auth['value']) || $auth['key'] === '')
		) {
			throw new \InvalidArgumentException('Invalid auth header');
		}

		$authHeader = null;
		if ($auth) {
			$authHeader = $auth['key'] . ': ' . $auth['value'];
			$headers[] = $authHeader;
		}
		if ($contentType) {
			$headers[] = 'Content-Type: ' . $contentType;
		}

		// Never wait forever: default 15s total / 5s connect, caller value clamped
		$timeout = $timeout > 0 ? min($timeout, 120) : 15;
		$maxResponseSize = max(0, $maxResponseSize);

		$curlOptions = [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => $returnTransfer,
			CURLOPT_SSL_VERIFYHOST => 2,
			CURLOPT_VERBOSE => 0,
			CURLOPT_HTTPHEADER => $headers,
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => $timeout,
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_FOLLOWLOCATION => $followLocation,
			CURLOPT_CUSTOMREQUEST => $method,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_PROTOCOLS_STR => $protocols,
			CURLOPT_REDIR_PROTOCOLS_STR => $protocols
		];

		if ($method === 'POST') {
			$curlOptions[CURLOPT_POST] = 1;
		}
		if ($postFields) {
			if ($contentType === 'application/json') {
				// Send parameter as json
				$curlOptions[CURLOPT_POSTFIELDS] = json_encode(
					$postFields,
					JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
				);
			} else {
				// Send parameter as query
				$curlOptions[CURLOPT_POSTFIELDS] = http_build_query(
					$postFields,
					'',
					'&'
				);
			}
		}

		// Cap response size so a hostile/broken endpoint cannot exhaust memory
		$body = '';
		$tooLarge = false;
		$writeFn = static function ($ch, string $data) use (
			&$body,
			&$tooLarge,
			$maxResponseSize
		) {
			if (
				$maxResponseSize > 0 &&
				strlen($body) + strlen($data) > $maxResponseSize
			) {
				$tooLarge = true;
				return 0; // abort transfer
			}
			$body .= $data;
			return strlen($data);
		};

		$ch = curl_init();
		curl_setopt_array($ch, $curlOptions);
		curl_setopt($ch, CURLOPT_WRITEFUNCTION, $writeFn);

		$curlResult = curl_exec($ch);
		$info = curl_getinfo($ch);
		$info['error'] = curl_error($ch);
		$info['http_code'] = $info['http_code'] ?? 0;
		unset($ch);

		if ($tooLarge) {
			$info['error'] = 'Response too large';
			$curlResult = false;
			$body = '';
		}

		if ($debug) {
			debugMsg($curlResult, '$curlResult');
			debugMsg($info, '$info');
		}

		// Redact secrets before handing options back (callers persist them)
		if ($authHeader !== null && isset($curlOptions[CURLOPT_HTTPHEADER])) {
			$curlOptions[CURLOPT_HTTPHEADER] = array_map(
				static fn($h) => $h === $authHeader
					? explode(':', $authHeader, 2)[0] . ': ***REDACTED***'
					: $h,
				$curlOptions[CURLOPT_HTTPHEADER]
			);
		}
		unset($curlOptions[CURLOPT_WRITEFUNCTION]);

		$payload = $curlResult === false ? '' : $body;
		return match (true) {
			$result === 'json' => $payload === '' ? null : json_decode($payload),
			$result === 'text' => $payload,
			default => $payload
		};
	}

	/**
	 * SSRF guard for outbound API calls.
	 * - https only, except loopback (localhost/127.0.0.1/::1) which may use http
	 * - host must be in cfg('api')->allowHosts (built-in defaults if unset);
	 *   entries may be exact hosts, "*.example.com" wildcards, or "*" (any host,
	 *   still https-only and private/reserved IPs rejected)
	 * - userinfo in URL and private/link-local/metadata IPs are always rejected
	 * Returns the CURLOPT_PROTOCOLS_STR value to apply.
	 */
	private static function assertUrlAllowed(string $url): string {
		$parts = parse_url($url);
		if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
			throw new \InvalidArgumentException('Invalid URL');
		}
		if (isset($parts['user']) || isset($parts['pass'])) {
			throw new \InvalidArgumentException('URL userinfo not allowed');
		}

		$scheme = strtolower($parts['scheme']);
		$host = strtolower(trim($parts['host'], '[]'));
		$isLoopback = in_array($host, ['localhost', '127.0.0.1', '::1'], true);

		if ($isLoopback) {
			if (!in_array($scheme, ['http', 'https'], true)) {
				throw new \InvalidArgumentException('Protocol not allowed');
			}
			return 'https,http';
		}

		if ($scheme !== 'https') {
			throw new \InvalidArgumentException('HTTPS required');
		}
		if (
			filter_var($host, FILTER_VALIDATE_IP) &&
			!filter_var(
				$host,
				FILTER_VALIDATE_IP,
				FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
			)
		) {
			throw new \InvalidArgumentException('Private/reserved IP not allowed');
		}

		$allowed = cfg('api')->allowHosts ?? null;
		if (!is_array($allowed) || $allowed === []) {
			$allowed = ['medata.nhso.go.th', 'service.softganz.com'];
		}
		foreach ($allowed as $entry) {
			$entry = strtolower(trim((string) $entry));
			if ($entry === '') {
				continue;
			}
			if ($entry === '*') {
				return 'https';
			}
			if (str_starts_with($entry, '*.')) {
				$suffix = substr($entry, 1); // ".example.com"
				if (str_ends_with($host, $suffix) && strlen($host) > strlen($suffix)) {
					return 'https';
				}
			} elseif ($host === $entry) {
				return 'https';
			}
		}
		throw new \InvalidArgumentException('Host not allowed: ' . $host);
	}

	/**
	 * Strip secret values from cURL options before persisting/logging.
	 * Sensitive headers (Authorization, *api-key*, *token*, *secret*, Cookie)
	 * are replaced with ***REDACTED***; CURLOPT_USERPWD/COOKIE are removed.
	 */
	public static function redactCurlOptions(mixed $options): mixed {
		if (!is_array($options)) {
			return $options;
		}
		$sensitive = static fn(string $name) => (bool) preg_match(
			'/^(authorization|proxy-authorization|cookie)$|api[-_]?key|token|secret|password|passwd/i',
			trim($name)
		);
		if (
			isset($options[CURLOPT_HTTPHEADER]) &&
			is_array($options[CURLOPT_HTTPHEADER])
		) {
			$options[CURLOPT_HTTPHEADER] = array_map(static function ($h) use (
				$sensitive
			) {
				if (!is_string($h) || !str_contains($h, ':')) {
					return $h;
				}
				[$name] = explode(':', $h, 2);
				return $sensitive($name) ? trim($name) . ': ***REDACTED***' : $h;
			}, $options[CURLOPT_HTTPHEADER]);
		}
		unset(
			$options[CURLOPT_USERPWD],
			$options[CURLOPT_COOKIE],
			$options[CURLOPT_WRITEFUNCTION]
		);
		return $options;
	}

	public static function waitInfo($conditions = []) {
		$info = DB::select([
			'SELECT * FROM %api_wait% %WHERE% LIMIT 1',
			'where' => [
				'%WHERE%' => [
					$conditions['id']
						? ['`apiId` = :apiId', ':apiId' => $conditions['id']]
						: null,
					$conditions['key']
						? ['`apiKey` = :apiKey', ':apiKey' => $conditions['key']]
						: null
				]
			] // where
		]);

		return $info;
	}

	public static function resend($options = []) {
		// Options come from DB (curlParam): never trust them blindly.
		// Force TLS verification and bounded timeouts, drop callbacks/credentials.
		$options = is_array($options) ? $options : [];
		unset(
			$options[CURLOPT_WRITEFUNCTION],
			$options[CURLOPT_HEADERFUNCTION],
			$options[CURLOPT_USERPWD],
			$options[CURLOPT_COOKIE]
		);
		try {
			// Same SSRF guard as send(): persisted URL must still be allowed
			$protocols = self::assertUrlAllowed((string) ($options[CURLOPT_URL] ?? ''));
		} catch (\Throwable $exception) {
			return (object) ['status' => 0, 'message' => $exception->getMessage()];
		}
		$options[CURLOPT_PROTOCOLS_STR] = $protocols;
		$options[CURLOPT_REDIR_PROTOCOLS_STR] = $protocols;
		$options[CURLOPT_SSL_VERIFYPEER] = true;
		$options[CURLOPT_SSL_VERIFYHOST] = 2;
		$options[CURLOPT_TIMEOUT] =
			isset($options[CURLOPT_TIMEOUT]) && $options[CURLOPT_TIMEOUT] > 0
				? min((int) $options[CURLOPT_TIMEOUT], 120)
				: 15;
		$options[CURLOPT_CONNECTTIMEOUT] = 5;
		$options[CURLOPT_RETURNTRANSFER] = true;

		$ch = curl_init();

		curl_setopt_array($ch, $options);

		$result = curl_exec($ch);
		$info = curl_getinfo($ch);
		$info['error'] = curl_error($ch);
		unset($ch);

		return \json_decode((string) $result);

		// if ($args['result'] === 'json') {
		// 	if (debug()) debugMsg($result);
		// 	// $info['text'] = $result;
		// 	// $info['result'] = \json_decode($result);
		// 	return \json_decode($result);
		// } else if ($args['result'] === 'text') {
		// 	return $result;//['result'];
		// } else {
		// 	return $result;
		// }
	}

	public static function sendLater($args = []) {
		if (empty($args['apiModel'])) {
			return false;
		}

		$data = [
			':userId' => i()->uid,
			':apiKey' => $args['apiKey'],
			':apiModel' => $args['apiModel'],
			':status' => 'WAITING',
			':sendResult' => SG\json_encode($args['sendResult']),
			':curlParam' => SG\json_encode(
				self::redactCurlOptions($args['curlParam'])
			),
			':created' => date('U')
		];
		DB::query([
			'INSERT INTO %api_wait%
			(`userId`, `apiKey`, `apiModel`, `status`, `sendResult`, `curlParam`, `created`)
			VALUES
			(:userId, :apiKey, :apiModel, :status, :sendResult, :curlParam, :created)',
			'var' => $data
		]);
		// debugMsg(R('query'));
	}

	public static function sendComplete($args = []) {
		if (empty($args['apiModel'])) {
			return false;
		}

		$args['curlParam'] = self::redactCurlOptions($args['curlParam']);
		if (
			isset($args['curlParam'][CURLOPT_POSTFIELDS]) &&
			is_string($args['curlParam'][CURLOPT_POSTFIELDS])
		) {
			$args['curlParam'][CURLOPT_POSTFIELDS] = json_decode(
				$args['curlParam'][CURLOPT_POSTFIELDS]
			);
		}

		$data = [
			':userId' => i()->uid,
			':apiKey' => $args['apiKey'],
			':apiModel' => $args['apiModel'],
			':status' => 'COMPLETE',
			':sendResult' => new JsonDataModel((object) $args['sendResult']),
			':curlParam' => new JsonDataModel((object) $args['curlParam']),
			':created' => date('U')
		];

		try {
			DB::query([
				'INSERT INTO %api_wait%
				(`userId`, `apiKey`, `apiModel`, `status`, `sendResult`, `curlParam`, `created`)
				VALUES
				(
					:userId
					, :apiKey
					, :apiModel
					, :status
					, :sendResult
					, :curlParam
					, :created
				)',
				'var' => $data
			]);
		} catch (DBException $exception) {
		}
		// debugMsg(R('query'));
	}

	public static function getQueue($conditions = []) {
		$conditions = SG\json_decode(
			$conditions,
			(object) [
				'status' => '',
				'options' => [
					'start' => 0,
					'items' => 10,
					'orderBy' => 'apiId',
					'sortOrder' => 'DESC'
				]
			]
		);

		// debugMsg($conditions, '$conditions');
		$result = DB::select([
			'SELECT *, FROM_UNIXTIME(`created`) `created` FROM %api_wait% %WHERE% $ORDER$ $LIMIT$',
			'where' => [
				'%WHERE%' => [
					$conditions->status
						? ['`status` = :status', ':status' => $conditions->status]
						: null
				]
			],
			'var' => [
				'$ORDER$' =>
					'ORDER BY '
					. $conditions->options['orderBy']
					. ' '
					. $conditions->options['sortOrder'],
				'$LIMIT$' =>
					'LIMIT '
					. $conditions->options['start']
					. ','
					. $conditions->options['items']
			]
		]);
		// debugMsg(R('query'));
		return $result;
	}

	/**
	 * $options - Bool updateStatus
	 *
	 */
	public static function getWaiting($options = []) {
		$result = DB::select(
			'SELECT * FROM %api_wait% WHERE `status` = "WAITING" LIMIT 10'
		);
		if ($options['updateStatus']) {
			DB::query(
				'UPDATE %api_wait% SET `status` = "SENDING" WHERE `status` = "WAITING" LIMIT 10'
			);
		}
		return $result;
	}
}
?>
