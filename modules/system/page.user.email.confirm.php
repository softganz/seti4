<?php
/**
 * User     :: Email Regiser Confirm Page
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 20xx-xx-xx
 * Modified :: 2026-12-02
 * Version  :: 2
 *
 * @uses user/email/confirm
 */

declare(strict_types=1);

namespace User;

class UserEmailConfirm extends \Page {
	public string $confirmCode;
	function __construct() {
		parent::__construct([
			'confirmCode' => \Request::all('code')
		]);
	}

	/**
	 * Right to build page
	 *
	 * @return object|boolean
	 */
	function rightToBuild(): object|bool {
		return match (true) {
			empty($this->confirmCode) => error(
				_HTTP_ERROR_BAD_REQUEST,
				'Invalid register confirm code'
			),
			default => true
		};
	}

	/**
	 * Build page
	 *
	 * return object
	 */
	#[\Override]
	function build(): object {
		$result = \UserModel::emailConfirm($this->confirmCode);
		return new \Scaffold(
			appBar: new \AppBar(title: 'User registration confirm'), // AppBar
			body: match ($result->complete) {
				true => new \Widget(
					children: [
						'<p>การยืนยันการสมัครเป็นสมาชิกของเว็บไซท์ '
						. cfg('domain.short')
						. ' เสร็จสมบูรณ์ กรุณา Sign in ด้วย username และ password ที่ท่านได้รับจากอีเมล์ เพื่อเข้าสู่ระบบสมาชิกต่อไป</p>',
						new \SignForm(
							formAction: \Url::link('my'),
							done: 'reload:' . \Url::link('my')
						)
					]
				),
				default => new \Widget(
					children: [
						'Registration confirm error : ',
						'<ul><li>'
						. implode('</li><li>', (array) $result->error)
						. '</li></ul>'
					]
				)
			}
		);
	}
}
?>
