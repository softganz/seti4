<?php
/**
 * User    :: New User Register
 * Author  :: Little Bear<softganz@gmail.com>
 * Created :: 2024-02-14
 * Modify  :: 2026-12-21
 * Version :: 9
 *
 * @uses user/register
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

import('package:external/PHPMailer/src/PHPMailer.php');
import('package:external/PHPMailer/src/SMTP.php');
import('package:external/PHPMailer/src/Exception.php');

class UserRegister extends \Page {
	public ?string $saveUrl = 'user/register..save';
	public ?string $confirm = null;
	public ?string $signWith = null;
	public ?string $returnUrl = 'my';
	public object $register;

	function __construct() {
		parent::__construct([
			'confirm' => \Request::all('confirm'),
			'signWith' => \Request::all('signWith'),
			'rel' => \Request::all('rel'),
			'returnUrl' => \Request::all('ret', null, $this->returnUrl),
			'register' => (object) \Request::all('register')
		]);
	}

	/**
	 * Right to build
	 *
	 * @return object|boolean
	 */
	function rightToBuild(): object|bool {
		return match (true) {
			!user_access('register new member') => error(
				_HTTP_ERROR_NOT_ALLOWED,
				'ขออภัย!!! ยังไม่มีการเปิดรับสมัครสมาชิกใหม่'
			),
			default => true
		};
	}

	/**
	 * Build page
	 *
	 * @return object
	 */
	#[\Override]
	function build(): object {
		return new \Scaffold(
			// appBar: new \AppBar(title: tr('Register New Member')), // AppBar
			body: match ($this->signWith) {
				'google' => $this->signWithGoogle(),
				default => new UserRegisterFormWidget(
					saveUrl: $this->saveUrl,
					retuenUrl: $this->returnUrl
				)
			}
		);
	}

	function signWithGoogle() {
		$jwt = Jwt::isValid(post('credential'));

		if ($jwt->payload->email) {
			return new Form([
				'title' => 'Sign Up With Google',
				'action' => url('api/user/register/google'),
				'class' => 'sg-form',
				'checkValid' => true,
				'rel' => 'notify',
				'done' =>
					'reload:'
					. url('api/system/date', ['credential' => post('credential')]),
				'children' => [
					new Container([
						'class' => '-sg-text-center',
						'child' =>
							'<img class="profile-photo" src="'
							. $jwt->payload->picture
							. '" /> '
							. $jwt->payload->email
					]), // Container
					'name' => [
						'type' => 'text',
						'class' => '-fill',
						'require' => true,
						'value' => $jwt->payload->name,
						'placeholder' => 'ระบุชื่อ-นามสกุล'
					],
					'email' => [
						'type' => 'text',
						'class' => '-fill',
						'readonly' => true,
						'value' => $jwt->payload->email
					],
					'googleToken' => [
						'type' => 'hidden',
						'value' => post('credential')
					],
					'accept' => [
						'type' => 'checkbox',
						'require' => true,
						'choices' => [
							'yes' =>
								'ใช่, ฉันเข้าใจและยอมรับข้อตกลงรวมทั้งเงื่อนไขในการใช้บริการ'
						]
					],
					'save' => [
						'type' => 'button',
						'value' => 'Create my account',
						'class' => '-primary -fill'
					],
					new Container([
						'class' => '-sg-text-center',
						'child' =>
							'ฉันมีบัญชีการใช้งานอยู่แล้ว? <a class="btn -link" href="'
							. url('my')
							. '"><i class="icon -material">login</i><s[an>เข้าสู่ระบบสมาชิก</span></a>'
					]) // Container
				] // children
			]);
		} else {
			return error(_HTTP_ERROR_BAD_REQUEST, 'ไม่มีข้อมูลจาก Google');
		}
	}

	function verify() {
		return (object) ['text' => Poison::getDayKey(5, true)];
	}

	/**
	 * Save user register
	 *
	 * @return array
	 */
	function save(): array|string {
		// Check referer domain must same as current domain
		$fromDomain = parse_url($_SERVER['HTTP_REFERER']);
		if ($fromDomain['host'] != _DOMAIN_SHORT) {
			http_response_code(_HTTP_ERROR_NOT_ACCEPTABLE);
			return ['submit' => ['Invalid source domain']];
		}

		if ($errors = $this->checkValid()) {
			http_response_code(_HTTP_ERROR_NOT_ACCEPTABLE);
			return $errors;
		}

		$recaptcha = Request::all('g-recaptcha-response');

		if (cfg('captcha') && !$recaptcha) {
			$this->register->status = 'waiting';
		}

		$result = UserModel::create($this->register);

		if ($result->status === 'enable') {
			R(
				'user',
				UserModel::signInProcess(
					$this->register->username,
					$this->register->password
				)
			);
		}

		$this->processRegisterMethod($result);

		$this->saveCompleted($result);

		return [
			'location' =>
				$result->status === 'waiting'
					? Url::link('user/waiting', ['u' => $result->username])
					: $this->register->returnUrl ?? $this->returnUrl
		];
	}

	/**
	 * Do save completed
	 *
	 * @param object $result
	 * @return void
	 */
	protected function saveCompleted(object $result): void {}

	/**
	 * Check all field is valid
	 *
	 * @return array
	 */
	private function checkValid(): array {
		$cfgUserRegister = cfg('user')->register;

		$errors = [];

		if (empty($this->register->username)) {
			$errors['username'][] = 'กรุณาป้อน ชื่อสมาชิก (Username)';
		}

		// Check username length
		if ($this->register->username) {
			if (strlen($this->register->username) < 4) {
				$errors['username'][] = 'ชื่อสมาชิก (Username) อย่างน้อย 4 อักษร';
			}

			// Check username valid char
			if (
				!preg_match($cfgUserRegister->usernameMatch, $this->register->username)
			) {
				$errors['username'][] =
					'ชื่อสมาชิก (Username) <strong><em>'
					. $this->register->username
					. '</em></strong> มีอักษรหรือความยาวไม่ตรงตามเงื่อนไข';
			}

			// Check duplicate username
			if (
				\DB::select(
					'SELECT `uid` FROM %users% WHERE `username` = :username LIMIT 1',
					var: [':username' => $this->register->username]
				)->valueOf('uid')
			) {
				$errors['username'][] =
					'ชื่อสมาชิก (Username) <strong><em>'
					. $this->register->username
					. '</em></strong> มีผู้อื่นใช้ไปแล้ว';
			}
		}

		// Check password valid
		if (
			!UserValidModel::checkPasswordValid(
				$this->register->password,
				$passwordError
			)
		) {
			$errors['password'] = $passwordError;
		}

		// Check re-password valid
		if (
			!UserValidModel::checkRePasswordValid(
				$this->register->password,
				$this->register->repassword,
				$rePasswordError
			)
		) {
			$errors['repassword'] = $rePasswordError;
		}

		// Check fill name
		if ($this->register->name == '') {
			$errors['name'][] = 'กรุณาป้อน ชื่อสำหรับแสดง (Name)';
		}

		// Check duplicate name
		if (
			\DB::SELECT(
				'SELECT `uid` FROM %users% WHERE `name` = :name LIMIT 1',
				var: [':name' => $this->register->name]
			)->valueOf('uid')
		) {
			$errors['name'][] =
				'ชื่อ <strong><em>'
				. $this->register->name
				. '</em></strong> มีผู้อื่นใช้ไปแล้ว';
		}

		// Check fill email
		if ($this->register->email === '') {
			$errors['email'][] = 'กรุณาป้อน อีเมล์ (E-mail)';
		}

		// Check invalid email
		if ($this->register->email && !sg_is_email($this->register->email)) {
			$errors['email'][] = 'อีเมล์ (E-mail) ไม่ถูกต้อง';
		}

		// Check duplicate email
		if (
			$this->register->email &&
			\DB::select(
				'SELECT `uid` FROM %users% WHERE `email` = :email LIMIT 1',
				var: [':email' => $this->register->email]
			)->valueOf('uid')
		) {
			$errors['email'][] =
				'อีเมล์ <strong><em>'
				. $this->register->email
				. '</em></strong> ได้มีการลงทะเบียนไว้แล้ว หรือ <a href="'
				. url('user/password')
				. '">ท่านจำรหัสผ่านไม่ได้</a>';
		}

		if (sg::is_spam_word([$this->register->email])) {
			$errors['accept'][] = 'มีคำต้องห้ามอยู่ในข้อมูลที่ป้อนเข้ามา';
		}

		if (!$this->register->accept) {
			$errors['accept'][] = 'กรุณายอมรับข้อตกลงการใช้งาน';
		}

		return $errors;
	}

	/**
	 * Process register method after create user complete
	 *
	 * @return string
	 */
	private function processRegisterMethod(): string {
		$ret = '';

		switch (cfg('user')->registrationConfirmMethod) {
			case 'email':
				$this->sendMail();

				$ret .= message('status', 'Member register complete');
				$ret .=
					'<p>ได้ทำการส่งอี-เมล์ไปที่ <strong>'
					. $this->register->email
					. '</strong> เรียบร้อย ให้ท่านเปิดอ่านอีเมล์และคลิกยืนยันการเป็นสมาชิก การสมัครสมาชิกจึงจะสมบูรณ์</p><p>หากท่านไม่ได้รับอีเมล์ กรุณาตรวจสอบในพื้นที่ของ <strong>Junk mail</strong> ด้วย</p>';
				break;

			case 'waiting':
				$ret .= message('status', tr('Member register complete'));
				$ret .=
					'<p>กรุณารอสักครู่ เพื่อให้ผู้ดูแลระบบตรวจสอบและกำหนดสิทธิ์ในการใช้งานให้ท่าน</p>';
				R(
					'user',
					UserModel::signInProcess(
						$this->register->username,
						$this->register->repassword
					)
				);
				break;

			case 'waiting,email':
				$ret .= message('status', tr('Member register complete'));
				$ret .=
					'<p>กรุณารอสักครู่ เพื่อให้ผู้ดูแลระบบตรวจสอบและกำหนดสิทธิ์ในการใช้งานให้ท่าน และจะส่งอี-เมล์ยืนยันการใช้งานไปที่ <strong>'
					. $this->register->email
					. '</strong> ให้ท่านเปิดอ่านอีเมล์และคลิกยืนยันการเป็นสมาชิก การสมัครสมาชิกจึงจะสมบูรณ์</p><p>หากท่านไม่ได้รับอีเมล์ กรุณาตรวจสอบในพื้นที่ของ <strong>Junk mail</strong> ด้วย';
				R(
					'user',
					UserModel::signInProcess(
						$this->register->username,
						$this->register->repassword
					)
				);
				break;

			default:
				$ret .= message('status', 'Member register complete');
				unset($GLOBALS['counter']->members);
				CounterModel::make(cfg('counter'));
				cfg_db('counter', $GLOBALS['counter']);
		}

		return $ret;
	}

	/**
	 * Send register email
	 *
	 * @return void
	 */
	private function sendMail() {
		$cfgMail = cfg('mail');

		[, $mailDomain] = explode('@', $cfgMail->username);

		$mail = new PHPMailer(true);

		try {
			//Server settings
			$mail->CharSet = 'UTF-8';
			$mail->isSMTP();
			$mail->Host = $cfgMail->host; // Set your SMTP server
			$mail->SMTPAuth = true;
			$mail->Username = $cfgMail->username; // SMTP username
			$mail->Password = $cfgMail->password; // SMTP password
			$mail->SMTPSecure = $cfgMail->SMTPSecure;
			$mail->Port = $cfgMail->port;

			//Recipients
			$mail->setFrom('noreply@' . $mailDomain, 'noreply@' . _DOMAIN_SHORT);
			$mail->addAddress($this->register->email, $this->register->name);

			// Content
			$mail->isHTML(true);
			$mail->Subject =
				_DOMAIN_SHORT
				. ' : '
				. tr('Confirm to be member of')
				. ' '
				. _DOMAIN_SHORT;

			$mail->Body = $this->mailMessage();

			$mail->AltBody = 'This is the plain text body';

			$mail->send();
		} catch (Exception $e) {
			throw new \Exception($e->getMessage(), _HTTP_ERROR_NOT_ACCEPTABLE);
		}
	}

	/**
	 * Create mail message
	 *
	 * @return string
	 */
	private function mailMessage(): string {
		$confirm_url =
			cfg('domain')
			. \Url::link('user/email/confirm', ['code' => $this->register->code]);
		return '<p>สวัสดีครับ</p>
		<p>ท่านได้ทำการลงทะเบียนเพื่อสมัครเป็นสมาชิกของเว็บไซท์ '
			. cfg('domain.short')
			. '</p>

		<p>ชื่อ ( username ) : '
			. $this->register->username
			. '<br />
		รหัสผ่าน ( password ) : '
			. $this->register->repassword
			. '<br />
		อีเมล์ ( e-mail ) : '
			. $this->register->email
			. '</p>

		<p>ขอให้ท่านยืนยันการสมัครเป็นสมาชิก โดย <a href="'
			. $confirm_url
			. '">คลิกยืนยันการเป็นสมาชิก</a><br />หรือนำที่อยู่นี้ -> '
			. $confirm_url
			. ' ไปวางไว้ในช่องที่อยู่ของเบราเซอร์ที่ท่านใช้<p>

		<p>ขอแสดงความนับถือ</p>

		<p>Web Team.</p>
		<p>Hi</p>
		<p>You are register on website '
			. cfg('domain.short')
			. '</p>
		<p>username : '
			. $this->register->username
			. '<br />
		password : '
			. $this->register->repassword
			. '<br />
		e-mail : '
			. $this->register->email
			. '</p>
		<p>Plese confirm by <a href="'
			. $confirm_url
			. '">click here to confirm</a><br />or copy url address -> '
			. $confirm_url
			. ' and paste in address bar of your browser</p>

		<p>Sincerely,</p>

		<p>Web Team.</p>';
	}
}
?>
