<?php
/**
 * User     :: User External Authentication Verification Model
 * Author   :: Little Bear<softganz@gmail.com> + AI
 * Created  :: 2021-07-22
 * Modified :: 2026-12-21
 * Version  :: 43
 *
 * @uses new UserAuthModel()
 * @uses UserAuthModel::function()
 */

declare(strict_types=1);
class UserAuthModel {
	/**
	 * Verify a Firebase ID token: RS256 signature against Google's securetoken certificates,
	 * issuer and audience equal to the configured Firebase project, unexpired, and a verified email matching $email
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

		$parts = explode('.', $idToken);
		if (count($parts) !== 3) {
			return false;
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
			return false;
		}

		$certificates = self::firebaseCertificates();
		if (empty($certificates[$header->kid])) {
			return false;
		}
		$publicKey = openssl_pkey_get_public($certificates[$header->kid]);
		if ($publicKey === false) {
			return false;
		}
		if (
			openssl_verify(
				"$headerB64.$payloadB64",
				$signature,
				$publicKey,
				OPENSSL_ALGO_SHA256
			) !== 1
		) {
			return false;
		}

		$now = time();
		return ($payload->iss ?? null) ===
			'https://securetoken.google.com/' . $projectId &&
			($payload->aud ?? null) === $projectId &&
			intval($payload->exp ?? 0) > $now &&
			intval($payload->iat ?? 0) <= $now + 300 &&
			is_string($payload->sub ?? null) &&
			$payload->sub !== '' &&
			($payload->email_verified ?? false) === true &&
			is_string($payload->email ?? null) &&
			strtolower($payload->email) === strtolower($email);
	}

	/**
	 * Google securetoken signing certificates keyed by kid, empty array when unavailable
	 */
	private static function firebaseCertificates(): array {
		$json = @file_get_contents(
			'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com',
			false,
			stream_context_create(['http' => ['timeout' => 5]])
		);
		$certificates = $json ? json_decode($json, true) : null;
		return is_array($certificates) ? $certificates : [];
	}
}
