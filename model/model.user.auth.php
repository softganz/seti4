<?php
/**
 * User     :: User Authentication Model (External Verification and Password Hashing)
 * Author   :: Little Bear<softganz@gmail.com> + AI
 * Created  :: 2026-12-21
 * Modified :: 2026-12-26
 * Version  :: 7
 */

declare(strict_types=1);

class UserAuthModel {
	/**
	 * Split stored password into pepper version and hash
	 * Value without `$pvN$` prefix was created before pepper was introduced (version 0)
	 *
	 * @return array{0: int, 1: string}
	 */
	public static function parsePasswordHash(string $stored): array {
		if (preg_match('/^\$pv([1-9]\d*)\$(.+)$/s', $stored, $m)) {
			return [(int) $m[1], $m[2]];
		}
		return [0, $stored];
	}

	/**
	 * Check stored password is a one-way hash from password_hash()
	 */
	public static function isPasswordHash(?string $stored): bool {
		if (!$stored) {
			return false;
		}
		[, $hash] = self::parsePasswordHash($stored);
		return str_starts_with($hash, '$2y$') ||
			str_starts_with($hash, '$argon2id$');
	}

	/**
	 * Get current pepper version from config, throw when its secret is not configured
	 */
	public static function currentPepperVersion(): int {
		self::assertPasswordEnabled();
		return (int) cfg('system')->passwordPepperVersion;
	}

	/**
	 * Password features are enabled only when the current pepper version has a secret in system.passwordPeppers
	 */
	public static function isPasswordEnabled(): bool {
		$version = (int) (cfg('system')->passwordPepperVersion ?? 0);
		return $version >= 1 && self::pepperSecret($version) !== null;
	}

	/**
	 * Stop password functions when not enabled
	 */
	public static function assertPasswordEnabled(): void {
		if (!self::isPasswordEnabled()) {
			throw new \RuntimeException(
				'Current password pepper is not configured in system.passwordPeppers, password functions stopped.'
			);
		}
	}

	/**
	 * Get pepper secret of a version from config file (not stored in database), null when not configured
	 */
	public static function pepperSecret(int $version): ?string {
		$secrets = (array) (cfg('system')->passwordPeppers ?? null);
		$secret = $secrets[$version] ?? null;
		return is_string($secret) && $secret !== '' ? $secret : null;
	}

	/**
	 * Mix pepper into password before hashing, base64 keeps result under bcrypt 72-byte limit
	 */
	private static function pepperPassword(
		string $password,
		string $secret
	): string {
		return base64_encode(hash_hmac('sha256', $password, $secret, true));
	}

	/**
	 * Get password algorithm from config, throw when not supported by server
	 *
	 * @return string|int PASSWORD_BCRYPT or PASSWORD_ARGON2ID
	 */
	public static function passwordAlgorithm(): string|int {
		$name = strtolower((string) (cfg('system')->passwordEncrypt ?? 'Argon2id'));
		if ($name === 'bcrypt') {
			return PASSWORD_BCRYPT;
		}
		if ($name === 'argon2id' && in_array('argon2id', password_algos(), true)) {
			return PASSWORD_ARGON2ID;
		}
		throw new \RuntimeException(
			'Password algorithm ' . $name . ' is not supported on this server.'
		);
	}

	/**
	 * @uses UserAuthModel::hashPassword($password): string
	 */
	public static function hashPassword(string $password): string {
		$version = self::currentPepperVersion();
		$hash = password_hash(
			self::pepperPassword($password, self::pepperSecret($version)),
			self::passwordAlgorithm()
		);
		return '$pv' . $version . '$' . $hash;
	}

	/**
	 * @uses UserAuthModel::verifyPassword($password, $stored): bool
	 */
	public static function verifyPassword(
		string $password,
		?string $stored
	): bool {
		self::assertPasswordEnabled();
		if (empty($stored)) {
			return false;
		}
		[$version, $hash] = self::parsePasswordHash($stored);
		if (self::isPasswordHash($hash)) {
			if ($version === 0) {
				return password_verify($password, $hash);
			}
			$secret = self::pepperSecret($version);
			return $secret !== null &&
				password_verify(self::pepperPassword($password, $secret), $hash);
		}
		// Legacy value from self::encrypt_v1(), accepted until rehashed on sign in
		return $password === self::decrypt_v1($stored, cfg('encrypt_key'));
	}

	/**
	 * Check stored password should be replaced by hash of current algorithm and pepper version
	 * @uses UserAuthModel::passwordNeedsRehash($stored): bool
	 */
	public static function passwordNeedsRehash(string $stored): bool {
		[$version, $hash] = self::parsePasswordHash($stored);
		if (!self::isPasswordHash($hash)) {
			return true;
		}
		return $version !== self::currentPepperVersion() ||
			password_needs_rehash($hash, self::passwordAlgorithm());
	}

	/**
	 * @uses UserAuthModel::encrypt_v1($txt, $key): string
	 */
	public static function encrypt_v1(string $txt, string $key) {
		srand((int) ((float) microtime() * 1000000));
		$encrypt_key = md5((string) rand(0, 32000));
		$ctr = 0;
		$tmp = '';
		for ($i = 0; $i < strlen($txt); $i++) {
			if ($ctr === strlen($encrypt_key)) {
				$ctr = 0;
			}
			$tmp .=
				substr($encrypt_key, $ctr, 1)
				. (substr($txt, $i, 1) ^ substr($encrypt_key, $ctr, 1));
			$ctr++;
		}
		return base64_encode(_crypt_key_ed($tmp, $key));
	}

	/**
	 * @uses UserAuthModel::decrypt_v1($txt, $key): string
	 */
	public static function decrypt_v1(string $txt, string $key) {
		$txt = _crypt_key_ed(base64_decode($txt), $key);
		$tmp = '';
		for ($i = 0; $i < strlen($txt); $i++) {
			$md5 = substr($txt, $i, 1);
			$i++;
			$tmp .= substr($txt, $i, 1) ^ $md5;
		}
		return $tmp;
	}

	/**
	 * Verify a Firebase ID token issued for the configured Firebase project
	 * @uses UserAuthModel::verifyFirebaseIdToken($idToken, $email): bool
	 */
	public static function verifyFirebaseIdToken(
		string $idToken,
		string $email
	): bool {
		$projectId = (string) (cfg('firebase')->project_id ?? '');
		if ($projectId === '') {
			return false;
		}

		$payload = self::verifyRs256Jwt(
			$idToken,
			self::fetchCertificates(
				'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com'
			)
		);

		return $payload !== null &&
			($payload->iss ?? null) ===
				'https://securetoken.google.com/' . $projectId &&
			($payload->aud ?? null) === $projectId &&
			self::isVerifiedEmailFor($payload, $email);
	}

	/**
	 * Verify a Google Sign-In credential (ID token) issued for the configured Google client ID
	 * @uses UserAuthModel::verifyGoogleIdToken($idToken, $email): bool
	 */
	public static function verifyGoogleIdToken(
		string $idToken,
		string $email
	): bool {
		$clientId = (string) (cfg('signin')->google->id ?? '');
		if ($clientId === '') {
			return false;
		}

		$payload = self::verifyRs256Jwt(
			$idToken,
			self::fetchCertificates('https://www.googleapis.com/oauth2/v1/certs')
		);

		return $payload !== null &&
			in_array(
				$payload->iss ?? null,
				['https://accounts.google.com', 'accounts.google.com'],
				true
			) &&
			($payload->aud ?? null) === $clientId &&
			self::isVerifiedEmailFor($payload, $email);
	}

	/**
	 * Verify a PSU Passport access token by reading the profile it grants and matching its email
	 * @uses UserAuthModel::verifyPsuAccessToken($accessToken, $email): bool
	 */
	public static function verifyPsuAccessToken(
		string $accessToken,
		string $email
	): bool {
		$urlMe = (string) (cfg('signin')->psu->urlMe ?? '');
		if ($urlMe === '' || $accessToken === '') {
			return false;
		}

		$profile = self::fetchPsuProfile($urlMe, $accessToken);

		return is_object($profile) &&
			is_string($profile->user_email ?? null) &&
			strtolower($profile->user_email) === strtolower($email);
	}

	/**
	 * Profile from PSU Passport for the access token, null when the request fails
	 */
	private static function fetchPsuProfile(
		string $url,
		string $accessToken
	): ?object {
		$curl = curl_init();
		curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT => 10,
			CURLOPT_CUSTOMREQUEST => 'POST',
			CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken]
		]);
		$response = curl_exec($curl);
		$httpCode = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

		if ($response === false || $httpCode !== 200) {
			return null;
		}
		$profile = json_decode((string) $response);
		return is_object($profile) ? $profile : null;
	}

	/**
	 * Check RS256 signature of a JWT against certificates keyed by kid, returns payload when valid
	 */
	private static function verifyRs256Jwt(
		string $jwt,
		array $certificates
	): ?object {
		$parts = explode('.', $jwt);
		if (count($parts) !== 3) {
			return null;
		}
		[$headerB64, $payloadB64, $signatureB64] = $parts;

		$header = json_decode(base64_decode(strtr($headerB64, '-_', '+/')));
		$payload = json_decode(base64_decode(strtr($payloadB64, '-_', '+/')));
		$signature = base64_decode(strtr($signatureB64, '-_', '+/'), true);
		if (
			!is_object($header) ||
			($header->alg ?? null) !== 'RS256' ||
			empty($header->kid) ||
			!is_object($payload) ||
			$signature === false
		) {
			return null;
		}

		if (empty($certificates[$header->kid])) {
			return null;
		}
		$publicKey = openssl_pkey_get_public($certificates[$header->kid]);
		if ($publicKey === false) {
			return null;
		}
		if (
			openssl_verify(
				"$headerB64.$payloadB64",
				$signature,
				$publicKey,
				OPENSSL_ALGO_SHA256
			) !== 1
		) {
			return null;
		}

		return $payload;
	}

	/**
	 * Check token is unexpired, issued recently, has a subject, and carries a verified email equal to $email
	 */
	private static function isVerifiedEmailFor(
		object $payload,
		string $email
	): bool {
		$now = time();
		return intval($payload->exp ?? 0) > $now &&
			intval($payload->iat ?? 0) <= $now + 300 &&
			is_string($payload->sub ?? null) &&
			$payload->sub !== '' &&
			($payload->email_verified ?? false) === true &&
			is_string($payload->email ?? null) &&
			strtolower($payload->email) === strtolower($email);
	}

	/**
	 * Signing certificates from a Google endpoint keyed by kid, empty array when unavailable
	 */
	private static function fetchCertificates(string $url): array {
		$json = @file_get_contents(
			$url,
			false,
			stream_context_create(['http' => ['timeout' => 5]])
		);
		$certificates = $json ? json_decode($json, true) : null;
		return is_array($certificates) ? $certificates : [];
	}

	/**
	 * Server-side session cache key. Only a hash of the token is stored so the raw token is never kept in %cache%
	 * @uses UserAuthModel::sessionCacheId($token): string
	 */
	public static function sessionCacheId(string $token): string {
		return 'user:' . hash('sha256', $token);
	}

	/**
	 * Returns the sign-in token secret, or null when it is missing or still the placeholder (fail closed)
	 * @uses UserAuthModel::sessionSecret(): ?string
	 */
	public static function sessionSecret(): ?string {
		$secret = cfg('system')->loginToken->jwtSecret ?? null;
		if (
			!is_string($secret) ||
			strlen($secret) < 32 ||
			$secret === 'Enter Secret Here'
		) {
			return null;
		}
		return $secret;
	}

	/**
	 * @uses UserAuthModel::issueSessionToken($uid, $expire, $secret): string
	 */
	public static function issueSessionToken(
		int $uid,
		int $expire,
		string $secret
	): string {
		return Jwt::generate(
			['type' => 'JWT', 'alg' => 'HS256'],
			[
				'id' => $uid,
				'exp' => $expire,
				'jti' => bin2hex(random_bytes(16))
			],
			$secret
		);
	}

	/**
	 * Returns JWT claims when the token has a valid HS256 signature and is not expired, otherwise null
	 * @uses UserAuthModel::verifySessionToken($token): ?object
	 */
	public static function verifySessionToken(?string $token): ?object {
		$secret = self::sessionSecret();
		if (
			$secret === null ||
			!is_string($token) ||
			!preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', $token)
		) {
			return null;
		}

		[$headerPart, $payloadPart, $signaturePart] = explode('.', $token);
		$expected = Jwt::base64url_encode(
			hash_hmac('sha256', $headerPart . '.' . $payloadPart, $secret, true)
		);
		if (!hash_equals($expected, $signaturePart)) {
			return null;
		}

		$header = json_decode(self::base64urlDecode($headerPart));
		$claims = json_decode(self::base64urlDecode($payloadPart));
		if (
			($header->alg ?? null) !== 'HS256' ||
			!is_object($claims) ||
			($claims->exp ?? 0) <= time()
		) {
			return null;
		}
		return $claims;
	}

	private static function base64urlDecode(string $value): string {
		return base64_decode(strtr($value, '-_', '+/')) ?: '';
	}

	/**
	 * Claims of a system-shaped JWT (HS256 header, id claim) without signature or exp checks, null for other tokens
	 * @uses UserAuthModel::sessionTokenClaims($token): ?object
	 */
	public static function sessionTokenClaims(?string $token): ?object {
		if (
			!is_string($token) ||
			!preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', $token)
		) {
			return null;
		}
		[$headerPart, $payloadPart] = explode('.', $token);
		$header = json_decode(self::base64urlDecode($headerPart));
		$claims = json_decode(self::base64urlDecode($payloadPart));
		if (
			($header->alg ?? null) !== 'HS256' ||
			!is_object($claims) ||
			!isset($claims->id)
		) {
			return null;
		}
		return $claims;
	}

	/**
	 * Lookup claims only. The signature is verified later by UserAuthModel::verifyGoogleIdToken()
	 * @uses UserAuthModel::googleIdTokenClaims($credential): object
	 */
	public static function googleIdTokenClaims(string $credential): object {
		$claims = json_decode(
			self::base64urlDecode(explode('.', $credential)[1] ?? '')
		);
		return (object) [
			'email' => is_object($claims) ? $claims->email ?? null : null,
			'jti' => is_object($claims) ? $claims->jti ?? null : null
		];
	}
}
