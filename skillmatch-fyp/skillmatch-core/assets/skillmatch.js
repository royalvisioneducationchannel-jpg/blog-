/**
 * SkillMatch Core — small front-end helpers (no libraries).
 * 1. Confirm dialogs for dangerous buttons (forms with data-confirm).
 * 2. Team chat: send without page reload + poll every 15 seconds.
 * 3. Highlight the current page in the Elementor sidebar menu.
 * 4. AI Assistant chat (one request per message; the server runs the tools).
 * Everything still works without JavaScript (forms post normally).
 */
(function () {
	'use strict';

	// 1. Confirm before delete / leave / remove actions.
	document.addEventListener('submit', function (e) {
		var msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
		if (msg && !window.confirm(msg)) {
			e.preventDefault();
		}
	});

	// 2. Team chat (AJAX polling).
	document.querySelectorAll('.sm-chat').forEach(function (chat) {
		if (!window.SM || !window.fetch) {
			return;
		}
		var team = chat.getAttribute('data-team');
		var log = chat.querySelector('.sm-chat-log');
		var form = chat.querySelector('.sm-chat-form');
		var box = form.querySelector('textarea');
		var busy = false;

		function lastId() {
			var msgs = log.querySelectorAll('.sm-msg');
			return msgs.length ? msgs[msgs.length - 1].getAttribute('data-id') : 0;
		}
		function scrollDown() {
			log.scrollTop = log.scrollHeight;
		}
		function request(message) {
			if (busy) {
				return Promise.resolve();
			}
			busy = true;
			var data = new FormData();
			data.append('action', 'sm_chat');
			data.append('nonce', SM.nonce);
			data.append('team', team);
			data.append('after', lastId());
			if (message) {
				data.append('message', message);
			}
			return fetch(SM.ajax, { method: 'POST', body: data, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res && res.success && res.data.html) {
						var empty = log.querySelector('.sm-chat-empty');
						if (empty) {
							empty.remove();
						}
						log.insertAdjacentHTML('beforeend', res.data.html);
						scrollDown();
					}
				})
				.catch(function () { /* network hiccup: next poll will retry */ })
				.finally(function () { busy = false; });
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var text = box.value.trim();
			if (!text) {
				return;
			}
			box.value = '';
			request(text);
		});
		// Enter sends, Shift+Enter makes a new line.
		box.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && !e.shiftKey) {
				e.preventDefault();
				form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true }));
			}
		});

		scrollDown();
		setInterval(function () {
			if (!document.hidden) {
				request('');
			}
		}, 15000);
	});

	// 3. Active sidebar link (Elementor Icon List with class sm-el-nav).
	var here = location.pathname.replace(/\/+$/, '');
	var best = null;
	var bestLen = 0;
	document.querySelectorAll('.sm-el-nav .elementor-icon-list-item a').forEach(function (a) {
		var path = new URL(a.href, location.href).pathname.replace(/\/+$/, '');
		if (path && here.indexOf(path) === 0 && path.length > bestLen) {
			best = a;
			bestLen = path.length;
		}
	});
	if (best) {
		best.closest('.elementor-icon-list-item').classList.add('is-active');
		best.setAttribute('aria-current', 'page');
	}

	// 4. AI Assistant chat.
	document.querySelectorAll('.sm-ai').forEach(function (chat) {
		if (!window.SM || !window.fetch) {
			return;
		}
		var log = chat.querySelector('.sm-ai-log');
		var form = chat.querySelector('.sm-ai-form');
		var box = form.querySelector('textarea');
		var button = form.querySelector('button');
		var panel = document.querySelector('.sm-ai-panel');
		var busy = false;

		function scrollDown() {
			log.scrollTop = log.scrollHeight;
		}
		function bubble(role, text) {
			var div = document.createElement('div');
			div.className = 'sm-ai-msg is-' + role;
			var body = document.createElement('div');
			body.className = 'sm-ai-body';
			var p = document.createElement('p');
			p.textContent = text; // user text is shown as plain text, never as HTML
			body.appendChild(p);
			div.appendChild(body);
			log.appendChild(div);
			scrollDown();
			return div;
		}
		function send(text) {
			if (busy || !text) {
				return;
			}
			busy = true;
			button.disabled = true;
			bubble('user', text);
			var typing = bubble('assistant', '');
			typing.classList.add('is-typing');
			typing.querySelector('p').innerHTML = '<span></span><span></span><span></span>';
			typing.setAttribute('aria-label', 'Assistant is typing');
			var data = new FormData();
			data.append('action', 'sm_ai');
			data.append('nonce', SM.nonce);
			data.append('message', text);
			fetch(SM.ajax, { method: 'POST', body: data, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					typing.remove();
					if (res && res.success) {
						log.insertAdjacentHTML('beforeend', res.data.html); // HTML is escaped on the server
						if (panel && res.data.panel) {
							panel.innerHTML = res.data.panel;
						}
					} else {
						bubble('error', (res && res.data && res.data.message) || 'Something went wrong. Please try again.');
					}
				})
				.catch(function () {
					typing.remove();
					bubble('error', 'Network problem. Please try again.');
				})
				.finally(function () {
					busy = false;
					button.disabled = false;
					scrollDown();
					box.focus();
				});
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var text = box.value.trim();
			box.value = '';
			send(text);
		});
		box.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && !e.shiftKey) {
				e.preventDefault();
				form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true }));
			}
		});
		chat.querySelectorAll('.sm-ai-chip').forEach(function (chip) {
			chip.addEventListener('click', function () {
				send(chip.textContent);
			});
		});
		var clear = chat.querySelector('.sm-ai-clear');
		if (clear) {
			clear.addEventListener('click', function () {
				if (!window.confirm('Clear this conversation?')) {
					return;
				}
				var data = new FormData();
				data.append('action', 'sm_ai_clear');
				data.append('nonce', SM.nonce);
				fetch(SM.ajax, { method: 'POST', body: data, credentials: 'same-origin' }).then(function () {
					log.querySelectorAll('.sm-ai-msg:not(.sm-ai-hello)').forEach(function (m) { m.remove(); });
				});
			});
		}
		scrollDown();
	});
})();
