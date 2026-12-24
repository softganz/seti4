/**
 * sg-lib   :: Javascript Library For SoftGanz
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-12-24
 * Modified :: 2026-12-24
 * Version  :: 1
 */

'use strict';

let version = '0.0.01';

console.log(`SG-INIT Version ${version} was loaded.`);

let signFormBound = false;

// Initial website
export function init() {
	console.log('init');
	if (signFormBound) return;
	signFormBound = true;
	document.addEventListener('submit', onSignFormSubmit);
}

// Proceed user signin
function onSignFormSubmit(e) {
	if (!e.target.matches('form.signform')) return;
	e.preventDefault();

	let form = e.target;
	let signInApi = SG.url('api/signin');
	let usernameEl = form.querySelector('.form-text.-username');
	let passwordEl = form.querySelector('.form-password.-password');
	let username = usernameEl ? usernameEl.value : '';
	let password = passwordEl ? passwordEl.value : '';

	let signInOk = function (result) {
		console.log(result);
		// If Sign In Complete then reload current page
		if (form.dataset.complete) {
			window.location = form.dataset.complete;
		} else if (form.dataset.rel && form.dataset.done) {
			sgActionDone(form.dataset.done, form, result);
		} else {
			// window.location = document.URL;
		}
	};

	let signInFail = function (result) {
		let message =
			(result && (result.error || result.text)) ||
			'เกิดข้อผิดพลาดในการเข้าสู่ระบบ';
		notify(message);
		if (passwordEl) passwordEl.select();
	};

	let isSignInOk = function (result) {
		return (
			result &&
			result.status === 'complete' &&
			result.token &&
			!result.error &&
			(!result.code || result.code === 200) &&
			(!result.responseCode || result.responseCode === 200)
		);
	};

	if (username == '') {
		notify('กรุณาป้อน Username');
		if (usernameEl) usernameEl.focus();
	} else if (
		username.indexOf('@') !== -1 &&
		!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(username)
	) {
		notify('กรุณาป้อนอีเมล์ให้ถูกต้อง');
		if (usernameEl) usernameEl.focus();
	} else if (password == '') {
		notify('กรุณาป้อน Password');
		if (passwordEl) passwordEl.focus();
	} else {
		notify('กำลังเข้าสู่ระบบ');
		let formData = new FormData(form);
		formData.delete('username');
		formData.delete('password');
		fetch(signInApi, {
			method: 'POST',
			headers: {
				Username: username,
				Password: password,
			},
			body: formData,
		})
			.then(function (response) {
				return response
					.json()
					.catch(function () {
						return null;
					})
					.then(function (result) {
						// Sometime sign in ok but error 500:Internal error or empty response
						if (isSignInOk(result)) {
							signInOk(result);
						} else {
							signInFail(result);
						}
					});
			})
			.catch(function () {
				signInFail(null);
			});
	}
}
