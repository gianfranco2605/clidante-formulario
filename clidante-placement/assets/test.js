/* Candidate page of the placement test. The page has no keys and no points: grading happens on the server. */
(function () {
	'use strict';

	var reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
	function toArray(list) { return Array.prototype.slice.call(list); }

	function init(root) {
		var C = window.CLPT;
		var id = root.getAttribute('data-test');
		var store = 'clpt_answers_' + id + '_' + root.getAttribute('data-version');
		var doneKey = 'clpt_done_' + id;
		var form = root.querySelector('.clpt-form');
		var steps = toArray(root.querySelectorAll('.clpt-step'));
		var prev = root.querySelector('.clpt-prev');
		var next = root.querySelector('.clpt-next');
		var finish = root.querySelector('.clpt-finish');
		var msg = root.querySelector('.clpt-msg');
		var progress = root.querySelector('.clpt-progress');
		var bars = toArray(progress.querySelectorAll('i'));
		var done = root.querySelector('.clpt-done');
		var restored = root.querySelector('.clpt-restored');
		var intro = root.querySelector('.clpt-intro');
		var testMode = root.getAttribute('data-test-mode') === '1' && !!C.nonce;
		var current = 0;
		var confirming = false;
		var sending = false;
		var finished = false;
		var canHistory = !!(window.history && window.history.pushState);
		var last = steps.length - 1;

		function lang() { return root.getAttribute('data-lang'); }
		function t(key) { var g = C.i18n[key] || {}; return g[lang()] || g.it || ''; }
		function scrollTo(el) { if (el.scrollIntoView) { el.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' }); } }

		function showMsg(key, extra) {
			msg.setAttribute('data-msg', key);
			msg.textContent = t(key) + (extra || '');
			msg.hidden = false;
		}
		function hideMsg() { msg.hidden = true; msg.removeAttribute('data-msg'); }

		function refresh() {
			prev.textContent = t('back');
			next.textContent = current === 0 ? t('start') : t('next');
			finish.textContent = confirming || current === last ? t('send') : t('finish');
			progress.setAttribute('aria-label', current > 0 ? t('progress').replace('{n}', current).replace('{t}', last) : '');
			if (!msg.hidden && msg.getAttribute('data-msg')) { msg.textContent = t(msg.getAttribute('data-msg')); }
			if (!restored.hidden) { restored.textContent = t('restored'); }
			if (finished) { showDone(lastResult); }
		}

		function show(i, scroll) {
			current = Math.max(0, Math.min(i, last));
			confirming = false;
			finish.classList.remove('is-confirm');
			steps.forEach(function (s, k) { s.hidden = k !== current; });
			prev.hidden = current === 0;
			next.hidden = current === last;
			finish.hidden = current === 0;
			progress.hidden = current === 0;
			bars.forEach(function (b, k) { b.classList.toggle('is-done', k < current); });
			hideMsg();
			refresh();
			if (scroll) { scrollTo(form); steps[current].focus({ preventScroll: true }); }
		}

		function remember(replace) {
			if (!canHistory) { return; }
			var st = Object.assign({}, window.history.state || {}, { clpt: id, step: current });
			try { if (replace) { window.history.replaceState(st, ''); } else { window.history.pushState(st, ''); } } catch (e) { canHistory = false; }
		}

		// Candidate data: checked in the page, checked again on the server.
		function dataField(name) { return form.querySelector('[name="' + name + '"]'); }
		function checkData() {
			var bad = [];
			var name = dataField('clpt_name'), email = dataField('clpt_email'), studies = dataField('clpt_studies'), consent = dataField('clpt_consent');
			if (name.value.trim().length < 2) { bad.push(name); }
			if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) { bad.push(email); }
			if (!studies.value.trim()) { bad.push(studies); }
			if (!consent.checked) { bad.push(consent); }
			[name, email, studies, consent].forEach(function (f) { f.closest('p').classList.toggle('has-error', bad.indexOf(f) !== -1); f.setAttribute('aria-invalid', bad.indexOf(f) !== -1 ? 'true' : 'false'); });
			return bad[0] || null;
		}

		// Answers only (never name or email), kept on this device until the test is sent.
		function readAnswers() {
			var out = {};
			toArray(form.querySelectorAll('.clpt-q')).forEach(function (q) {
				var key = q.getAttribute('data-key');
				if (q.getAttribute('data-type') === 'choice') {
					var c = q.querySelector('input:checked');
					if (c) { out[key] = c.value; }
				} else {
					var v = q.querySelector('input, textarea').value.trim();
					if (v) { out[key] = v; }
				}
			});
			return out;
		}
		function saveLocal() {
			if (finished) { return; }
			try { window.localStorage.setItem(store, JSON.stringify(readAnswers())); } catch (e) { /* storage not available */ }
		}
		function restoreLocal() {
			var data = null;
			try { data = JSON.parse(window.localStorage.getItem(store) || 'null'); } catch (e) { data = null; }
			if (!data || typeof data !== 'object') { return; }
			var any = false;
			toArray(form.querySelectorAll('.clpt-q')).forEach(function (q) {
				var key = q.getAttribute('data-key');
				if (!Object.prototype.hasOwnProperty.call(data, key)) { return; }
				if (q.getAttribute('data-type') === 'choice') {
					var r = q.querySelector('input[value="' + String(parseInt(data[key], 10)) + '"]');
					if (r) { r.checked = true; any = true; }
				} else {
					q.querySelector('input, textarea').value = String(data[key]).slice(0, 3000);
					any = true;
				}
			});
			if (any) { restored.hidden = false; }
		}
		function clearLocal() { try { window.localStorage.removeItem(store); } catch (e) { /* ignore */ } }

		var lastResult = null;
		function showDone(result) {
			finished = true;
			lastResult = result;
			form.hidden = true;
			restored.hidden = true;
			if (intro) { intro.hidden = true; }
			done.hidden = false;
			done.querySelector('.clpt-thanks').textContent = t('thanks');
			var r = done.querySelector('.clpt-result');
			if (result && typeof result.score !== 'undefined') {
				r.textContent = t('score').replace('{s}', result.score).replace('{m}', result.max); r.hidden = false;
			} else if (result && result.level) {
				r.textContent = t('level').replace('{l}', result.level); r.hidden = false;
			}
		}

		function send() {
			var bad = checkData();
			if (bad) { show(0, true); remember(false); showMsg('missingData'); bad.focus(); return; }
			var widget = form.querySelector('.clpt-turnstile');
			var tokenField = form.querySelector('[name="cf-turnstile-response"]');
			var token = tokenField ? tokenField.value : '';
			if (widget && !token) { showMsg('wait'); return; }
			sending = true;
			finish.disabled = true;
			var headers = { 'Content-Type': 'application/json' };
			if (testMode) { headers['X-WP-Nonce'] = C.nonce; }
			fetch(C.endpoint, {
				method: 'POST',
				headers: headers,
				credentials: 'same-origin',
				body: JSON.stringify({
					test_id: parseInt(id, 10),
					version: root.getAttribute('data-version'),
					lang: lang(),
					website: form.querySelector('[name="website"]').value,
					turnstile: token,
					name: dataField('clpt_name').value.trim(),
					email: dataField('clpt_email').value.trim(),
					studies: dataField('clpt_studies').value.trim(),
					consent: dataField('clpt_consent').checked,
					answers: readAnswers()
				})
			}).then(function (r) {
				if (r.status === 429) { throw new Error('rate'); }
				if (!r.ok) { throw new Error('error'); }
				return r.json();
			}).then(function (res) {
				clearLocal();
				try { window.sessionStorage.setItem(doneKey, '1'); } catch (e) { /* ignore */ }
				showDone(res);
				scrollTo(root);
			}).catch(function (e) {
				sending = false;
				finish.disabled = false;
				showMsg(e && e.message === 'rate' ? 'rate' : 'error');
				if (widget && window.turnstile) { window.turnstile.reset(widget); }
			});
		}

		// Language: from the browser when available, otherwise the first of the test.
		var allowed = (root.getAttribute('data-langs') || 'it').split(',');
		var nav = (navigator.language || 'it').slice(0, 2);
		if (allowed.indexOf(nav) !== -1) { root.setAttribute('data-lang', nav); }
		function markLang() { toArray(root.querySelectorAll('.clpt-lang')).forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-set-lang') === lang()); b.setAttribute('aria-pressed', b.getAttribute('data-set-lang') === lang() ? 'true' : 'false'); }); }
		toArray(root.querySelectorAll('.clpt-lang')).forEach(function (b) {
			b.addEventListener('click', function () { root.setAttribute('data-lang', b.getAttribute('data-set-lang')); markLang(); refresh(); });
		});
		markLang();

		next.addEventListener('click', function () {
			if (current === 0) {
				var bad = checkData();
				if (bad) { showMsg('missingData'); bad.focus(); return; }
			}
			show(current + 1, true);
			remember(false);
		});
		prev.addEventListener('click', function () {
			var st = canHistory ? window.history.state : null;
			if (st && st.clpt === id && st.step === current && current > 0) { window.history.back(); } else { show(current - 1, true); remember(true); }
		});
		window.addEventListener('popstate', function (e) {
			var st = e.state;
			if (finished || sending || !st || st.clpt !== id) { return; }
			show(st.step, true);
		});
		// «I'm done»: a second click confirms, so nobody sends the test by mistake.
		finish.addEventListener('click', function () {
			if (sending) { return; }
			if (!confirming) {
				confirming = true;
				finish.classList.add('is-confirm');
				refresh();
				showMsg('confirm');
				return;
			}
			send();
		});
		form.addEventListener('submit', function (e) { e.preventDefault(); });
		form.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && e.target.tagName === 'INPUT' && e.target.type !== 'checkbox' && e.target.type !== 'radio') { e.preventDefault(); }
		});
		form.addEventListener('input', function (e) {
			if (e.target.closest && e.target.closest('.clpt-q')) { saveLocal(); }
			var p = e.target.closest ? e.target.closest('.has-error') : null;
			if (p) { p.classList.remove('has-error'); }
		});
		form.addEventListener('change', function (e) {
			if (e.target.closest && e.target.closest('.clpt-q')) { saveLocal(); }
			var p = e.target.closest ? e.target.closest('.has-error') : null;
			if (p) { p.classList.remove('has-error'); }
		});

		var already = false;
		if (!testMode) { try { already = !!window.sessionStorage.getItem(doneKey); } catch (e) { already = false; } }
		if (already) {
			showDone(null);
		} else {
			restoreLocal();
			show(0, false);
			remember(true);
		}
	}

	function start() {
		toArray(document.querySelectorAll('.clpt')).forEach(function (root) {
			if (root.dataset.clptReady || !root.querySelector('.clpt-form') || !window.CLPT) { return; }
			root.dataset.clptReady = '1';
			init(root);
		});
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
