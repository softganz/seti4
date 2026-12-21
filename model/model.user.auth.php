<?php
/**
 * User     :: User External Authentication Verification Model
 * Author   :: Little Bear<softganz@gmail.com> + AI
 * Created  :: 2026-12-21
 * Modified :: 2026-12-21
 * Version  :: 3
 *
 * @uses UserAuthModel::verifyFirebaseIdToken($idToken, $email): bool
 * @uses UserAuthModel::verifyGoogleIdToken($idToken, $email): bool
 * @uses UserAuthModel::verifyPsuAccessToken($accessToken, $email): bool
 */

declare(strict_types=1);

class UserAuthModel {
	/**
	 * Verify a Firebase ID token issued for the configured Firebase project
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
}
