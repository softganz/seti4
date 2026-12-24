/**
 * sg-lib   :: Javascript Library For SoftGanz
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2009-09-22
 * Modified :: 2026-12-24
 * Version  :: 8
 */

'use strict';

let version = '0.0.01';

console.log(`SG-INIT Version ${version} was loaded.`);

let signFormBound = false;
let initBound = false;

// Initial website
export function init() {
	console.log('init');
	if (!signFormBound) {
		signFormBound = true;
		document.addEventListener('submit', onSignFormSubmit);
	}
	if (initBound) return;
	initBound = true;

	initColorScheme();
	initMonospaceTab();
	initTooltip();
	initConfirm();
	initSmoothScroll();
	initEditorClick();

	onReady(function () {
		initNotifyTooltip();
		initPdfLink();
		initSgLoad();
		initPlugins();
	});
}

// On load ready
function onReady(fn) {
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', fn, { once: true });
	} else {
		fn();
	}
}

// Notify tooltip
function initNotifyTooltip() {
	$('body').append(
		'<div id="notify" class="notify-main -no-print"></div><div id="tooltip" class="-noprint"></div>',
	);
	$('#notify').hide();
}

// Init PDF link
function initPdfLink() {
	$('a[href$=".pdf"], a[href*="files/"]').addClass('pdflink');
}

// Init sg-load
function initSgLoad() {
	$('.sg-load,[data-load]').each(function (index) {
		let $this = $(this);
		let loadUrl = $this.data('url');
		let replace = $this.data('replace');
		let para = {};

		para = $this.data();
		delete para.url;

		if (loadUrl == undefined) loadUrl = $this.data('load');

		if (loadUrl) {
			if (loadUrl.left(1) != '/') loadUrl = SG.url(loadUrl);
			$.post(loadUrl, para, function (html) {
				if (replace) {
					$this.replaceWith(html);
				} else {
					$this.html(html);
				}
			});
		}
	});
}

// Init theme color
function initColorScheme() {
	document.addEventListener('click', function (event) {
		if (!event.target.classList.contains('-change-color-scheme')) return;

		if (document.body.classList.contains('theme-dark')) {
			event.target.textContent = 'light_mode';
			document.body.classList.remove('theme-dark');
			setCookie('color-scheme', 'light', 365);
		} else {
			event.target.textContent = 'dark_mode';
			document.body.classList.add('theme-dark');
			setCookie('color-scheme', 'dark', 365);
		}
	});
}

// Tab press, add tab to textarea
function initMonospaceTab() {
	$(document).on('keydown', '.-monospace', function (event) {
		if (event.key == 'Tab') {
			event.preventDefault();
			let target = event.target;
			var start = target.selectionStart;
			var end = target.selectionEnd;

			target.value =
				target.value.substring(0, start) + '\t' + target.value.substring(end);

			target.selectionStart = target.selectionEnd = start + 1;
		}
	});
}

// Show tooltip on mouse move
function initTooltip() {
	$(document)
		.on('mousemove', '[data-tooltip]', function (e) {
			var moveLeft = 0;
			var moveDown = 0;
			var target = '#tooltip';
			var leftD = e.pageX + 20;
			var maxRight = leftD + $(target).outerWidth();
			var windowLeft = $(window).width() - 40;
			var windowRight = 0;
			var maxLeft =
				e.pageX - (parseInt(moveLeft) + $(target).outerWidth() + 20);
			var text = $(this).data('tooltip');
			$(target).html(text).show();

			if (maxRight > windowLeft && maxLeft > windowRight) {
				leftD = maxLeft;
			}
			var topD = e.pageY + 10;
			var maxBottom = parseInt(e.pageY + parseInt(moveDown) + 20);
			var windowBottom = parseInt(
				parseInt($(document).scrollTop()) + parseInt($(window).height()),
			);
			var maxTop = topD;
			var windowTop = parseInt($(document).scrollTop());
			if (maxBottom > windowBottom) {
				topD = windowBottom - $(target).outerHeight() - 20;
			} else if (maxTop < windowTop) {
				topD = windowTop + 20;
			}
			$(target).css('top', topD).css('left', leftD);
		})
		.on('mouseleave', '[data-tooltip]', function (e) {
			var target = '#tooltip';
			$(target).hide();
		});
}

// Open confirm box when link has data-confirm using $.confirm library
function initConfirm() {
	$(document).on('click', 'a[data-confirm]', function (ele) {
		var $this = $(this);
		if ($this.data('confirmed')) return true;
		if ($this.data('confirming')) return false;
		$this.data('confirming', true);
		ele.stopPropagation();

		$.confirm({
			title: $this.data('title') ? $this.data('title') : $this.data('confirm'),
			content: $this.data('confirm'),
			draggable: true,
			escapeKey: true,
			backgroundDismiss: false,
			escapeKey: 'Cancel',
			scrollToPreviousElement: false,
			boxWidth: $this.data('confirm-width') || '80%',
			useBootstrap: false,
			theme: 'material',
			buttons: {
				Cancel: {
					btnClass: 'btn -link -cancel',
					action: function () {
						$this.removeData('confirming');
					},
				},
				Ok: {
					text: ' <i class="icon -material">done_all</i> OK ',
					btnClass: 'btn -primary',
					keys: ['enter', 'o'],
					action: function () {
						$this.data('confirmed', true);
						$this.trigger('click');
						setTimeout(function () {
							$this.removeData('confirmed');
							$this.removeData('confirming');
						}, 0);
					},
				},
			},
		});
		ele.stopPropagation();
		return false;
	});
}

// Scroll to DOM id or link name
function initSmoothScroll() {
	$(document).on('click', 'a[href^=\\#]:not(.sg-action)', function (e) {
		e.preventDefault();
		var dest = $(this).attr('href');
		var isTabClick = $(this).parent().parent().hasClass('tabs');

		if (dest == '#' || isTabClick) return;

		var id = dest.substring(1);
		if ($(dest).length) {
			$('html,body').animate({ scrollTop: $(dest).offset().top - 128 }, 'slow');
			return true;
		} else if ($('a[name="' + id + '"]').length) {
			$('html,body').animate(
				{ scrollTop: $('a[name="' + id + '"]').offset().top - 128 },
				'slow',
			);
			return true;
		}
	});
}

// Init editor click
function initEditorClick() {
	document.addEventListener(
		'click',
		function (e) {
			if (window.editor) window.editor.click(e);
		},
		false,
	);
}

// Init easy slider plugins
function initPlugins() {
	if ($.fn.easySlider) {
		$('.sg-slider').easySlider({
			auto: true,
			continuous: true,
			pause: 5000,
			speed: 500,
			controlsShow: false,
			debug: false,
		});
	}
	if ($.fn.responsivemenu) {
		$('.sg-responsivemenu').responsivemenu();
	}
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
			window.location = document.URL;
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
