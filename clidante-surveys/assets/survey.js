(function () {
	'use strict';

	function init(root) {
		var id = root.getAttribute('data-survey');
		var doneKey = 'clsv_done_' + id;
		var form = root.querySelector('.clsv-form');
		var msg = root.querySelector('.clsv-msg');
		var done = root.querySelector('.clsv-done');
		var submit = root.querySelector('.clsv-submit');

		function t(group) {
			var lang = root.getAttribute('data-lang');
			return (CLSV.i18n[group] && (CLSV.i18n[group][lang] || CLSV.i18n[group].it)) || '';
		}

		function refreshTexts() {
			submit.textContent = t('send');
			if (!done.hidden) { done.textContent = t('thanks'); }
		}

		function showDone() {
			form.hidden = true;
			done.hidden = false;
			done.textContent = t('thanks');
		}

		var saved = null;
		try { saved = window.localStorage.getItem(doneKey); } catch (e) { saved = null; }
		if (saved) { showDone(); }

		// Lingua: dal browser se disponibile, altrimenti italiano.
		var nav = (navigator.language || 'it').slice(0, 2);
		if (['it', 'en', 'fr', 'de'].indexOf(nav) !== -1) { root.setAttribute('data-lang', nav); }
		root.querySelectorAll('.clsv-lang').forEach(function (b) {
			b.classList.toggle('is-active', b.getAttribute('data-set-lang') === root.getAttribute('data-lang'));
			b.addEventListener('click', function () {
				root.setAttribute('data-lang', b.getAttribute('data-set-lang'));
				root.querySelectorAll('.clsv-lang').forEach(function (x) { x.classList.toggle('is-active', x === b); });
				refreshTexts();
			});
		});
		refreshTexts();

		form.addEventListener('submit', function (ev) {
			ev.preventDefault();
			msg.hidden = true;
			var answers = {};
			var bad = false;

			form.querySelectorAll('.clsv-q').forEach(function (q) {
				var key = q.getAttribute('data-key');
				var type = q.getAttribute('data-type');
				var value = null;
				if (type === 'multichoice') {
					value = Array.prototype.map.call(q.querySelectorAll('input:checked'), function (i) { return i.value; });
					if (!value.length) { value = null; }
				} else if (type === 'text' || type === 'shorttext') {
					value = q.querySelector('textarea, input.clsv-input').value.trim() || null;
				} else {
					var c = q.querySelector('input:checked');
					value = c ? c.value : null;
				}
				var missing = value === null && q.getAttribute('data-required') === '1';
				q.classList.toggle('has-error', missing);
				if (missing) { bad = true; }
				if (value !== null) { answers[key] = value; }
			});

			if (bad) {
				msg.textContent = t('missing');
				msg.hidden = false;
				return;
			}

			// Cloudflare Turnstile (se attivo): serve il token prima di inviare.
			var widget = form.querySelector('.clsv-turnstile');
			var tokenField = form.querySelector('[name="cf-turnstile-response"]');
			var token = tokenField ? tokenField.value : '';
			if (widget && !token) {
				msg.textContent = t('wait');
				msg.hidden = false;
				return;
			}

			submit.disabled = true;
			fetch(CLSV.endpoint, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({
					survey_id: parseInt(id, 10),
					lang: root.getAttribute('data-lang'),
					website: form.querySelector('[name="website"]').value,
					turnstile: token,
					answers: answers
				})
			}).then(function (r) {
				if (!r.ok) { throw new Error('http ' + r.status); }
				return r.json();
			}).then(function () {
				try { window.localStorage.setItem(doneKey, '1'); } catch (e) { /* ignora */ }
				showDone();
			}).catch(function () {
				msg.textContent = t('error');
				msg.hidden = false;
				submit.disabled = false;
				// Il token Turnstile vale una sola volta: ne serve uno nuovo.
				if (widget && window.turnstile) { window.turnstile.reset(widget); }
			});
		});
	}

	// Con le ottimizzazioni JS di LiteSpeed (rinvio o caricamento ritardato)
	// lo script può arrivare a pagina già pronta: in quel caso si parte subito.
	function start() {
		document.querySelectorAll('.clsv').forEach(function (root) {
			if (root.dataset.clsvReady) { return; }
			root.dataset.clsvReady = '1';
			init(root);
		});
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
