/**
 * User     :: Register JavaScript
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-12-02
 * Modified :: 2026-12-02
 * Version  :: 1
 *
 * @uses import { CheckComplete } from "/js/user.register.js";
 */

export class CheckComplete {
	constructor({ formId, validCheck, passwordMinLength } = {}) {
		this.formElement = $(formId);
		this.checkValids = validCheck;
		this.passwordMinLength = passwordMinLength;
		this.usernameValid = true;
		this.passwordValid = true;
		this.emailValid = true;
		this.rePasswordValid = true;
		this.acceptValid = false;
	}

	registerSubmit() {
		let $formElement = $(this.formElement);

		$.post($formElement.attr('action'), $formElement.serialize())
			.done(function (response) {
				let location = response.location;
				if (location === undefined || location === '') location = 'my';
				if (!location.match(/^\//)) location = SG.url(location);
				window.location = location;
			})
			.fail((response) => {
				console.clear();

				const fieldMap = {
					username: 'edit-register-username',
					password: 'edit-register-password',
					repassword: 'edit-register-repassword',
					name: 'edit-register-name',
					email: 'edit-register-email',
					accept: 'edit-register-accept-yes',
					submit: 'edit-register-verify',
				};

				Object.keys(response.responseJSON).forEach((key) => {
					const id = fieldMap[key];
					if (id)
						this.showErrors(
							document.getElementById(id),
							response.responseJSON[key],
						);
				});
			});

		event.preventDefault();
		return false;
	}

	checkAllComplete() {
		let $btn = $('.btn.-next');
		let error = false;
		let acceptValid = $('#edit-register-accept-yes').is(':checked');
		let spamwordValid =
			$('#spamword').text() != '' &&
			$('#spamword').text() === $('#edit-register-verify').val();

		if (
			!this.usernameValid ||
			!this.passwordValid ||
			!this.emailValid ||
			!acceptValid ||
			!spamwordValid
		)
			error = true;

		if (error) {
			$btn.addClass('-disabled');
		} else {
			$btn.removeClass('-disabled');
		}
	}

	showErrors(element, errors = []) {
		let $this = $(element);
		let $errorEle = $this.closest('.form-item').find('.-error');

		if (errors.length === 0) {
			// No errors
			$errorEle.remove();
		} else if ($errorEle.length) {
			// Error element exists
			$errorEle.html(this.error2text(errors));
		} else {
			// Error element exists
			$this
				.closest('.form-item')
				.find('.description')
				.before(
					$('<div>')
						.addClass('-error')
						.css('padding', '8px')
						.html(this.error2text(errors)),
				);
		}
	}

	error2text(errors = []) {
		return '<ul><li>' + errors.join('</li><li>') + '</li></ul>';
	}

	async userExists(para) {
		let exists = false;
		try {
			const baseUrl = SG.url('api/user/exists');
			const url = new URL(baseUrl, window.location.origin);
			url.search = new URLSearchParams(para).toString();

			const response = await fetch(url, {
				method: 'GET',
				headers: {
					Accept: 'application/json',
					'X-Requested-With': 'XMLHttpRequest',
				},
				credentials: 'same-origin',
			});

			console.clear();

			if (!response.ok) {
				const error = await response.json();
				return error.errorMessage || 'Network error occurred';
			}
		} catch (error) {
			console.error('Error:', error);
			return 'Network error occurred. Please try again.';
		}

		return exists;
	}

	async checkUserValid(element) {
		let $this = $(element);
		let username = $this.val().toLowerCase();
		let errors = [];
		const usernameRegex = /[a-z0-9\.\-\_]/;

		if (username.match(usernameRegex)) {
			username = username.replace(/ /g, '');
			$this.val(username);
		}

		$('#edit-register-name').val(username);

		if (username === '') {
			this.usernameValid = false;
			this.showErrors(element, ['ยังไม่มีการป้อนข้อมูล']);
			this.checkAllComplete();
			return true;
		} else if (username.length < 4) {
			errors.push('ชื่อสมาชิกน้อยกว่า 4 ตัวอักษร');
		} else {
			let exists = await this.userExists({ name: username });
			if (exists != false) errors.push(exists);
		}

		if (errors.length === 0) {
			this.usernameValid = true;
			this.showErrors(element);
		} else {
			this.usernameValid = false;
			this.showErrors(element, errors);
			$this.focus();
		}
		this.checkAllComplete();
	}

	checkPasswordValid(element) {
		let $this = $(element);
		let password = $this.val();

		if (!this.validPassword(element, password)) {
			return false;
		} else {
			this.showErrors(element);
		}

		this.checkAllComplete();
	}

	validPassword(element, password) {
		let passwordChar =
			/[a-zA-Zก-ฮ\!\@\#\$\%\^\&\*\(\)\_\+\-\=\{\}\[\]\|\:\"\;\\\'\<\>\?\,\.\\/\\\\]/;
		let errors = [];

		if (password.length == 0) return true;

		if (password.length < this.passwordMinLength)
			errors.push('รหัสผ่านต้องมากกว่า ' + this.passwordMinLength + 'ตัวอักษร');
		if (password.length === 0) {
			errors.push('กรุณาป้อนรหัสผ่านใหม่');
		} else {
			if (password.length < this.passwordMinLength)
				errors.push(
					'รหัสผ่านต้องมากกว่า ' + this.passwordMinLength + ' ตัวอักษร',
				);
			else if (
				this.checkValids.indexOf('passwordContainNumeric') &&
				!password.match(/\d/)
			)
				errors.push('รหัสผ่านต้องมีตัวเลขอย่างน้อย 1 ตัว');
			else if (
				this.checkValids.indexOf('passwordContainLetter') &&
				!password.match(passwordChar)
			)
				errors.push('รหัสผ่านต้องมีตัวอักษรอย่างน้อย 1 ตัว');
		}

		if (errors.length === 0) {
			this.passwordValid = true;
			return true;
		} else {
			this.passwordValid = false;
			this.showErrors(element, errors);
			return false;
		}
	}

	checkRePasswordValid(element) {
		let $this = $(element);
		let rePassword = $this.val();
		let errors = [];

		if (rePassword != $('#edit-register-password').val())
			errors.push('ยืนยันรหัสผ่านไม่ตรงกัน');

		this.rePasswordValid = errors.length === 0;
		this.showErrors(element, errors);
		this.checkAllComplete();
	}

	async checkEmailValid(element) {
		let $this = $(element);
		let email = $this.val();
		let errors = [];
		const validRegex =
			/^[a-zA-Z0-9.!#$%&\'*+/=?^_`{|}~-]+@[a-zA-Z0-9-]+(?:\.[a-zA-Z0-9-]+)*$/;

		if (email === '') {
			this.emailValid = false;
			this.showErrors(element, ['ยังไม่มีการป้อนข้อมูล']);
			this.checkAllComplete();
			return true;
		} else if (!email.match(validRegex)) {
			errors.push('รูปแบบของอีเมล์ไม่ถูกต้อง');
		} else {
			let exists = await this.userExists({ email: email });
			if (exists === false) {
			} else errors.push(exists);
		}

		if (errors.length === 0) {
			this.emailValid = true;
			this.showErrors(element);
		} else {
			this.emailValid = false;
			this.showErrors(element, errors);
			$this.focus();
		}
		this.checkAllComplete();
	}

	async checkAccept(element) {
		let acceptChecked = $(element).is(':checked');
		let $verifyElement = $('#form-item-edit-register-verify');

		if (acceptChecked) {
			$verifyElement.css('display', 'flex').find('input').attr('type', 'text');

			// Check spam word
			if (!$('#spamword').text()) {
				try {
					const baseUrl = SG.url('user/register..verify');
					const url = new URL(baseUrl, window.location.origin);

					const response = await fetch(url, {
						method: 'GET',
						headers: {
							Accept: 'application/json',
							'X-Requested-With': 'XMLHttpRequest',
						},
						credentials: 'same-origin',
					});

					if (!response.ok) {
						const error = await response.json();
						return error.text || 'Network error occurred';
					}

					const data = await response.json();
					$('#spamword').text(data.text);
				} catch (error) {
					console.error('Error:', error);
					return 'Network error occurred. Please try again.';
				}
			}
		} else {
			$verifyElement.hide();
		}

		this.checkAllComplete();
	}
}
