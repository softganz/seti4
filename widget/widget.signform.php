<?php
/**
 * Widget   :: Sign Form Widget
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2022-07-20
 * Modified :: 2026-12-31
 * Version  :: 22
 *
 * @uses new SignForm()
 */

class SignForm extends \Widget {
	protected string $version = '0.1.00';
	public ?string $username = null;
	public ?string $password = null;
	public ?int $time = 10080;
	public bool $showRegisterButton = true;
	public bool $showForgotButton = true;
	public bool $showGuide = true;
	public string $registerRel = '#main';
	public ?string $registerReturnUrl = null;
	public string $registerText = 'Create new account';
	public string $guideText = '<div class="-guideline"><h5>คำแนะนำในการเข้าสู่ระบบ</h5><ul><li>ป้อน <b>บัญชีผู้ใช้ (username) หรืออีเมล์ (email)</b> ที่ลงทะเบียนไว้กับเว็บไซท์</li><li>ป้อน <b>รหัสผ่าน (password)</b></li><li>คลิกที่ปุ่ม <strong>เข้าสู่ระบบ (Sign In)</strong></li><li>กรณีลืมรหัสผ่านคลิกที่ <b>ลืมรหัสผ่าน?</b></li><li>กรณีที่ยังไม่มีบัญชีผู้ใช้ กรุณา <strong>สมัครสมาชิก</strong> ก่อน</li></ul></div>';

	function __construct(
		$args = [],
		?string $formAction = null,
		?int $rememberTime = null,
		?string $done = null
	) {
		parent::__construct(
			array_replace(
				[
					'class' => '-normal',
					'formAction' => $formAction ?? \Url::link(q()), // default current url
					'done' => $done ?? 'reload',
					'username' => null,
					'password' => null,
					'time' => $rememberTime ?? $this->time,
					'showForgotButton' => $this->showForgotButton,
					'showRegisterButton' => $this->showRegisterButton,
					'showGuide' => $this->showGuide,
					'registerText' => $this->registerText,
					'guideText' => $this->guideText,
					'preText' => null,
					'postText' => null
				],
				$args
			)
		);
		unset($this->childContainer, $this->config, $this->childTagName);
		unset(
			$this->header,
			$this->itemClass,
			$this->mainAxisAlignment,
			$this->crossAxisAlignment
		);
		unset($this->href, $this->dataUrl, $this->webview);
		unset($this->children, $this->child);
	}

	#[\Override]
	function build() {
		return new \Container(
			class: 'widget-signform ' . ($this->class ? ' ' . $this->class : ''),
			children: [
				'<header><h3><i class="icon -material">login</i><span> กรณีเป็นสมาชิกเว็บอยู่แล้ว</span></h3></header>',
				$this->preText
					? new \Widget(
						children: SG\getFirst($this->preText->children, [$this->preText])
					)
					: null,
				self::form(
					action: $this->action ?? null,
					username: $this->username,
					password: $this->password,
					time: $this->time,
					done: $this->done,
					showForgotButton: $this->showForgotButton,
					showRegisterButton: $this->showRegisterButton,
					registerRel: $this->registerRel
				),
				$this->postText ? $this->postText : null,
				$this->showGuide
					? new \Widget(
						children: is_object($this->guideText)
							? $this->guideText->children
							: [$this->guideText]
					)
					: null,
				$this->postText
					? new \Widget(
						children: SG\getFirst($this->postText->children, [$this->postText])
					)
					: null
			] // children
		);
	}

	public static function form(
		?string $class = '',
		?string $action = null,
		?string $username = null,
		?string $password = null,
		?int $time = null,
		?string $done = null,
		?bool $showForgotButton = true,
		?bool $showRegisterButton = true,
		?string $registerRel = null,
		?bool $showResiterHeader = true
	) {
		$id = uniqid();
		return new \Form(
			action: $action ?? \Url::link(q()),
			id: 'signin-' . $id,
			class: 'signform -form' . ($class ? ' ' . $class : ''),
			done: $done,
			children: [
				'username' => \Form::text(
					id: 'username-' . $id,
					label: tr('Username') . ' ' . tr('or') . ' ' . tr('e-mail'),
					class: '-username -fill',
					placeholder: 'Username or email address',
					maxLength: 50,
					autocomplete: 'off',
					value: $username,
					container: ['class' => '-label-in']
				),
				'password' => \Form::password(
					id: 'password-' . $id,
					label: tr('Password'),
					class: '-password -fill',
					placeholder: 'Password',
					maxLength: 20,
					value: $password,
					postText: '<i class="icon -material -show-password" onClick=\'showPassword(this)\'>visibility_off</i>',
					container: ['class' => '-label-in -group']
				),
				'cookielength' => match ($time) {
					-1 => \Form::hidden(value: '-1'),
					default => \Form::select(
						id: 'time-' . $id,
						class: '-time -fill',
						value: $time,
						choices: [
							'60' => '1 ' . tr('Hour'),
							'1440' => '1 ' . tr('Day'),
							'10080' => '1 ' . tr('Week'),
							'43200' => '1 ' . tr('Month'),
							'-1' => tr('Forever')
						]
					)
				},
				'signin' => \Form::button(
					name: 'signin',
					class: '-primary -fill',
					value: '<i class="icon -material">login</i><span>'
						. tr('Sign in')
						. '</span>'
				),
				new Container(
					class: '-more',
					children: [
						$showForgotButton
							? new \Button(
								type: 'link',
								class: '-fill',
								href: 'javascript:void(0)',
								icon: new \Icon('restore'),
								text: tr('Request new password') . '?',
								onClick: 'window.location="'
									. \Url::link('user/password')
									. '";return false;'
							)
							: null,
						$showRegisterButton && user_access('register new member')
							? new \Column(
								class: '-not-member -sg-text-center',
								children: [
									$showResiterHeader ? '<h3>ยังไม่ได้เป็นสมาชิก</h3>' : null,
									new \Button([
										'type' => 'link',
										'class' => 'sg-action -fill',
										'href' => \Url::link('user/register'),
										'icon' => new \Icon('person_add'),
										'text' => tr('Create new account'),
										'rel' => $registerRel
									])
								]
							)
							: null
					]
				)
			] // children
		);
	}

	public static function userMenu(?string $paperMenu = null) {
		$ret = '<ul class="menu -sub -member">' . _NL;
		$ret .=
			'<li><a href="'
			. \Url::link('my')
			. '">'
			. tr('Welcome')
			. ' '
			. i()->name
			. '</a></li>'
			. _NL;
		$ret .=
			'<li><a href="'
			. \Url::link('my')
			. '">'
			. tr('Edit My <strong>Profile</strong>')
			. '</a></li>'
			. _NL;
		if ($paperMenu) {
			foreach (explode(',', $paperMenu) as $fid) {
				[$fid, $text] = explode(':', $fid);
				$text = $text
					? $text
					: tr('Create') . ' <strong>' . $fid . '</strong> ' . tr('content');
				if (user_access('administer papers,create ' . $fid . ' paper')) {
					$ret .=
						'<li><a href="'
						. \Url::link('paper/post/' . $fid)
						. '">'
						. $text
						. '</a></li>'
						. _NL;
				}
			}
		}
		if (isset($para->link) && is_array($para->links) && $para->links) {
			foreach ($para->links as $link) {
				$ret .= '<li>' . $link . '</li>' . _NL;
			}
		}

		if (isset($para->menu) && is_array($para->menu) && $para->menu) {
			foreach ($para->menu as $menu) {
				if (user_access($menu['access'])) {
					$ret .=
						'<li class="member-zone-link">'
						. '<a href="'
						. $menu['url']
						. '">'
						. $menu['text']
						. '</a>'
						. '</li>'
						. _NL;
				}
			}
		}

		if (module_install('blog')) {
			$ret .=
				'<li><a href="'
				. \Url::link('dashboard')
				. '">บล็อก (Blog) ของฉัน</a></li>'
				. _NL;
		}

		if (module_install('paper')) {
			$ret .=
				'<li><a class="-new" href="'
				. \Url::link('paper/my')
				. '">จัดการเอกสาร</a></li>'
				. _NL;
		}

		if (is_admin()) {
			$ret .=
				'<li><a href="'
				. \Url::link('admin')
				. '">Website <strong>Admin</strong>istrator</a></li>'
				. _NL;
		}

		$ret .=
			'<li><a href="'
			. \Url::link('signout')
			. '">'
			. tr('Sign out')
			. '</a></li>'
			. _NL;
		$ret .= '</ul>' . _NL;

		return $ret;
	}
}

/**
 * Widget   :: widget_signform
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2011-11-04
 * Modified :: 2026-12-23
 * Version  :: 3
 *
 * Get widget signform
 * Call from html class "widget signform"
 *
 * param string $para
 * 	data-header=Header
 * 	data-limit=Limit (default all)
 * 	data-order=Order Field
 * 	data-sort=ASC|DESC
 * @return String
 * @uses <div class="widget signform" data-option-replace="yes" data-paper="story:ส่งข่าว-บทความ-วีดีโอ"></div>
 */
function widget_signform() {
	$para = para(func_get_args(), 'class=signform');
	// debugMsg($para, '$para');
	$para->nocontainer = 'yes';
	$ret = '';

	$time = \SG\getFirst(
		$para->cookielength ?? null,
		$_POST['cookielength'] ?? null,
		10080
	);
	$ret .=
		'<a href="'
		. \Url::link('my')
		. '">'
		. (i()->ok
			? '<img class="profile-photo" src="'
				. \BasicModel::user_photo(i()->username)
				. '" width="32" height="32" />'
			: '<i class="icon -material">person</i>')
		. '<span>'
		. (i()->ok ? i()->name : tr('Member zone', 'มุมสมาชิก'))
		. '</span>'
		. '</a>';

	if (i()->ok) {
		$ret .= \SignForm::userMenu($para->{'data-paper'});
	} elseif (!empty($para->form) && $para->form === 'link') {
		$ret .=
			'<ul><li><a href="'
			. \Url::link('user')
			. '">'
			. tr('Sign in')
			. '</a></li><li><a href="'
			. \Url::link('user/register')
			. '">'
			. tr('Create Account')
			. '!</a></li></ul>';
	} else {
		$ret .=
			'<ul class="widget-signform -for-profile"><li>'
			. SignForm::form(time: $time, showResiterHeader: false)->build()
			. '</li>'
			. '</ul>'
			. _NL;
	}
	return [$ret, $para];
}
?>
