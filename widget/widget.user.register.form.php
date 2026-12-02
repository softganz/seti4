<?php
/**
 * User     :: Register Form Widget
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2019-05-06
 * Modified :: 2026-12-02
 * Version  :: 16
 *
 * @uses new UserRegisterFormWidget()
 */

class UserRegisterFormWidget extends Widget {
	protected ?string $captchaKey = null;
	public ?string $saveUrl = null;
	public ?string $returnUrl = null;
	public ?string $username = null;
	public ?string $password = null;
	public ?string $repassword = null;
	public ?string $name = null;
	public ?string $email = null;
	public ?object $cfgUserRegister = null;
	public array $validCheck = [];

	function __construct(
		?string $saveUrl = null,
		?string $retuenUrl = null,
		?string $username = null,
		?string $password = null,
		?string $repassword = null,
		?string $name = null,
		?string $email = null
	) {
		parent::__construct([
			'saveUrl' => $saveUrl,
			'retuenUrl' => $retuenUrl,
			'username' => $username,
			'password' => $password,
			'repassword' => $repassword,
			'name' => $name,
			'email' => $email,
			'captchaKey' => cfg('captcha'),
			'cfgUserRegister' => ($cfgUserRegister = cfg('user')->register),
			'validCheck' => explode(',', $cfgUserRegister->valid)
		]);
	}

	/**
	 * Set emain description
	 *
	 * @return string
	 */
	private static function emailDesc(): string {
		return '<ul><li>กรุณาป้อนอี-เมล์ของท่านให้ถูกต้อง ทางเว็บไซท์จะไม่มีการแสดงอีเมล์นี้ของท่านในหน้าเว็บไซท์ แต่จะใช้ในกรณีดังต่อไปนี้<ol><li>ท่านลืมรหัสผ่าน ระบบจะส่งรหัสผ่านไปให้ท่านตามอีเมล์ที่ระบุนี้</li><li>มีการติดต่อจากแบบฟอร์มที่ให้กรอกในหน้าเว็บไซท์เพื่อส่งถึงท่าน</li></ol></li>'
			. match (cfg('user')->registrationConfirmMethod) {
				'email'
					=> '<li><strong>เมื่อท่านลงทะเบียนเรียบร้อย เราจะส่งอี-เมล์ถึงท่าน ตามอี-เมล์ที่ท่านระบุ และท่านจะต้องทำการยืนยันการเป็นสมาชิก การสมัครสมาชิกจึงจะสมบูรณ์</strong></li>',
				'waiting'
					=> '<li><strong>เมื่อท่านลงทะเบียนเรียบร้อย กรุณารอจนกว่าผู้ดูแลเว็บไซท์กำหนดสิทธิ์ให้เริ่มใช้งานได้</strong></li>',
				'waiting,email'
					=> '<li><strong>เมื่อท่านลงทะเบียนเรียบร้อย กรุณารอจนกว่าผู้ดูแลเว็บไซท์กำหนดสิทธิ์ให้เริ่มใช้งานได้</strong></li><li><strong>เมื่อผู้ดูแลระบบกำหนดสิทธิ์เรียบร้อย เราจะส่งอี-เมล์ถึงท่าน ตามอี-เมล์ที่ท่านระบุ และท่านจะต้องทำการยืนยันการเป็นสมาชิก การสมัครสมาชิกจึงจะสมบูรณ์</strong></li>',
				default => ''
			}
			. '</ul>';
	}

	function build() {
		return new Form([
			'variable' => 'register',
			'action' => \Url::link($this->saveUrl),
			'id' => 'edit-register',
			'class' => 'user-register-form',
			// 'title' => '<header class="header"><h3>'.tr('Register New Member').'</h3></header>',
			'checkValid' => true,
			'rel' => SG\getFirst($this->rel, 'edit-register'),
			// 'attribute' => [
			// 	'data-password-min-length' => $this->cfgUserRegister->passwordMinLength,
			// 	'onSubmit' => $this->captchaKey
			// 		? null
			// 		: 'checkComplete.registerSubmit(this)'
			// ],
			'children' => [
				'rel' => $this->rel
					? ['type' => 'hidden', 'value' => $this->rel]
					: null,
				'ret' => $this->returnUrl
					? ['type' => 'hidden', 'value' => $this->returnUrl]
					: null,
				'step' => ['type' => 'hidden', 'value' => 1],

				self::showGoogleRegister(),
				new \Header([
					'crossAxisAlignment' => 'center',
					'title' => tr('Register New Member'),
					'leading' => new Icon('person_add_alt')
				]),
				new \Children(
					tagName: 'div',
					id: 'account',
					class: 'widget-card user-register-form-account',
					children: [
						new \Header(title: 'ข้อมูลสมาชิก (Account information)'),
						'username' => [
							'type' => 'text',
							'label' => 'ชื่อสมาชิก ( Username )',
							'maxlength' => cfg('member.username.maxlength'),
							'class' => '-fill -check-key-up',
							'require' => true,
							'value' => $this->username,
							'placeholder' => 'username',
							'description' => cfg('user')->register->usernameMatchText,
							'attribute' => [
								'style' => 'text-transform:lowercase;',
								'onKeyUp' => 'checkComplete.checkUserValid(this)',
								'onblur' => 'checkComplete.checkUserValid(this)'
							]
						],
						'password' => [
							'type' => 'password',
							'label' => 'รหัสผ่าน ( Password )',
							'maxlength' => cfg('member.password.maxlength'),
							'class' => '-fill',
							'require' => true,
							'value' => $this->password ?? null,
							'placeholder' => 'password',
							'attribute' => [
								'onKeyUp' => 'checkComplete.checkPasswordValid(this)'
							],
							'description' =>
								'<ul>'
								. (in_array('passwordMinLength', $this->validCheck)
									? '<li>รหัสผ่านต้องมีความยาวอย่างน้อย <strong>'
										. $this->cfgUserRegister->passwordMinLength
										. ' ตัวอักษร</strong></li>'
									: '')
								. (in_array('passwordContainNumeric', $this->validCheck)
									? '<li>'
										. tr('Password must include at least one number')
										. '</li>'
									: '')
								. (in_array('passwordContainLetter', $this->validCheck)
									? '<li>'
										. tr('Password must include at least one letter')
										. '</li>'
									: '')
								. (in_array('passwordContainUpperCase', $this->validCheck)
									? '<li>'
										. tr('Password must include at least one upper case letter')
										. '</li>'
									: '')
								. '</ul>',
							'posttext' =>
								'<i class="icon -material -show-password" onClick=\'showPassword(this)\'>visibility_off</i>',
							'container' => ['class' => '-group']
						],
						'repassword' => [
							'type' => 'password',
							'label' => 'ยืนยันรหัสผ่าน ( Re-enter Password )',
							'maxlength' => cfg('member.password.maxlength'),
							'class' => '-fill',
							'require' => true,
							'value' => $this->repassword ?? null,
							'attribute' => [
								'onKeyUp' => 'checkComplete.checkRePasswordValid(this)'
							],
							'placeholder' => 're-password',
							'description' =>
								'ยืนยันรหัสผ่านอีกครั้งเพื่อความถูกต้องของการป้อนรหัสผ่าน',
							'posttext' =>
								'<i class="icon -material -show-password" onClick=\'showPassword(this)\'>visibility_off</i>',
							'container' => ['class' => '-group']
						]
					]
				),
				new \Children(
					tagName: 'div',
					id: 'personal',
					class: 'widget-card user-register-form-personal',
					children: [
						new \Header(title: 'ข้อมูลส่วนบุคคล (Personal information)'),
						'name' => [
							'type' => 'text',
							'label' => 'ชื่อสำหรับแสดง ( Name )',
							'maxlength' => 50,
							'class' => '-fill',
							'require' => true,
							'value' => $this->name ?? null,
							'placeholder' => 'ระบุชื่อจริงสำหรับนำไปแสดง',
							'description' => cfg('member.username.name_text')
						],
						'email' => [
							'type' => 'text',
							'label' => 'อีเมล์ ( E-Mail )',
							'maxlength' => 50,
							'class' => '-fill -check-key-up',
							'require' => true,
							'value' => $this->email,
							'description' => self::emailDesc(),
							'placeholder' => 'name@example.com',
							'attribute' => [
								'style' => 'text-transform:lowercase;',
								'onKeyUp' => 'checkComplete.checkEmailValid(this)'
							]
						]
					]
				),
				'accept' => [
					'type' => 'checkbox',
					'choices' => [
						'yes' =>
							'<b>ฉันเข้าใจและยอมรับข้อตกลงรวมทั้งเงื่อนไขในการใช้บริการ <a href="'
							. \Url::link('privacy')
							. '" target="_blank" data-webview="เงื่อนไขการใช้งาน">รายละเอียดเงื่อนไข</a></b>'
					],
					// 'description' => 'ยอมรับข้อตกลงการใช้งาน',
					'attribute' => ['onChange' => 'checkComplete.checkAccept(this)']
				],
				'verify' => [
					'type' => 'text',
					'label' => 'Verify your account',
					'require' => true,
					'pretext' => '<em id="spamword" class="spamword"></em> ',
					'placeholder' => 'พิมพ์อักขระที่ปรากฎด้านหน้าของช่อง',
					'description' =>
						'ท่านจำเป็นต้องป้อนตัวอักษรของ Anti-spam word ในช่องข้างบนให้ถูกต้อง',
					'attribute' => ['onKeyUp' => 'checkComplete.checkAllComplete(this)'],
					'container' => ['class' => '-hidden']
				],
				'submit' => [
					'type' => 'button',
					'items' => [
						// 'cancel' => [
						// 	'type' => 'cancel',
						// 	'class' => '-link',
						// 	'value' => '<i class="icon -material -gray">cancel</i><span>{tr:Cancel}</span>'
						// ],
						'next' => [
							'type' => 'submit',
							'class' =>
								'-primary -next -disabled'
								. ($this->captchaKey ? ' g-recaptcha' : ''),
							'value' =>
								'<i class="icon -material">navigate_next</i><span><b>{tr:Sign up now}</b></span>',
							'attribute' => [
								'data-sitekey' => $this->captchaKey,
								'data-callback' => 'onSubmit',
								'data-action' => 'submit'
							]
						]
					],
					'container' => ['class' => '-sg-text-right']
				],
				'help' => [
					'type' => 'textfield',
					'value' =>
						'<strong>หมายเหตุ</strong> กรุณากรอกข้อมูลในช่องที่มีเครื่องหมาย * กํากับอยู่ให้ครบถ้วนสมบูรณ์'
				],
				cfg('user')->registrationConfirmMethod === 'email'
					? new \Notify(
						child: '<strong>เมื่อท่านลงทะเบียนเรียบร้อย เราจะส่งอี-เมล์ถึงท่าน ตามอี-เมล์ที่ท่านระบุ และท่านจะต้องทำการยืนยันการเป็นสมาชิกจากอีเมล์ของท่าน การสมัครสมาชิกจึงจะสมบูรณ์</strong>'
					)
					: null,

				$this->script()
			] // children
		]);

		// event_tricker('user.register_form', $self, $this->register, $form);
	}

	/**
	 * Render Google register button
	 *
	 * @return object|null
	 */
	private static function showGoogleRegister(): object|null {
		$googleId = cfg('signin')->google->id ?? null;
		if (empty($googleId)) {
			return null;
		}

		return new Container([
			'class' => '-sg-text-center -sg-paddingmore',
			'children' => [
				new Row([
					'mainAxisAlignment' => 'center',
					'children' => [
						'<script src="https://accounts.google.com/gsi/client" async defer></script>,
						<div id="g_id_onload" data-client_id="'
						. $googleId
						. '" data-login_uri="'
						. _DOMAIN
						. \Url::link('user/register', ['signWith' => 'google'])
						. '" data-auto_prompt="false" data-ux_mode="redirect">
						</div>
						<div class="g_id_signin" data-type="standard" data-size="large" data-theme="filled_blue" data-text="signup_with" data-context="signup" data-shape="circle" data-logo_alignment="left">
						</div>'
					] // children
				]), // Row
				'<div>หรือ</div>'
			] // children
		]);
	}

	private function script() {
		return '<script type="module">
			import { CheckComplete } from "'
			. \Url::js('js/user.register.js')
			. '";
			
			$.getScript("https://www.google.com/recaptcha/api.js", function(data, textStatus, jqxhr) {});

			let formId = "#edit-register";
			let validCheck = '
			. json_encode($this->validCheck)
			. ';
			let passwordMinLength = '
			. $this->cfgUserRegister->passwordMinLength
			. ';
			
			window.checkComplete = new CheckComplete({
				formId: formId,
				passwordMinLength: passwordMinLength,
				validCheck: validCheck,
			});

			// For g-recaptcha
			window.onSubmit = function (token) {
				checkComplete.registerSubmit();
			}
			</script>

			<style>
			.form-item.-edit-register-verify {display: hidden; flex-wrap: wrap; gap: 8px;}
			.form-item.-edit-register-verify>label {flex: 0 0 100%;}
			.form-item.-edit-register-verify>input {flex: 1;}
			.form-item.-edit-register-verify>div {flex: 0 0 100%;}
			.user-register-form .form-item>.description {display: none;}
			.user-register-form .form-item:focus-within>.description {display: block;}
			</style>';
	}
}
?>
