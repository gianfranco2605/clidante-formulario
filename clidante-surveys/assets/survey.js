(function () {
	'use strict';

	var reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

	function toArray(list) { return Array.prototype.slice.call(list); }

	function init(root) {
		var id = root.getAttribute('data-survey');
		var doneKey = 'clsv_done_' + id;
		var form = root.querySelector('.clsv-form');
		var intro = root.querySelector('.clsv-intro');
		var msg = root.querySelector('.clsv-msg');
		var done = root.querySelector('.clsv-done');
		var submit = root.querySelector('.clsv-submit');
		var prev = root.querySelector('.clsv-prev');
		var next = root.querySelector('.clsv-next');
		var progress = root.querySelector('.clsv-progress');
		var bar = progress ? progress.querySelector('.clsv-progress-bar') : null;
		var steps = toArray(root.querySelectorAll('.clsv-step'));
		// Una sezione per pagina, se il questionario ha più sezioni.
		var stepMode = steps.length > 1 && !!(prev && next && progress && bar);
		var current = 0;
		var finished = false;
		var canHistory = !!(window.history && window.history.pushState);
		// Modalità prova (?prova=1, solo per chi gestisce i questionari): risposte segnate come prova.
		var testMode = root.getAttribute('data-test') === '1' && !!CLSV.nonce;
		function apiHeaders(base) { if (testMode) { base['X-WP-Nonce'] = CLSV.nonce; } return base; }

		function t(group) {
			var lang = root.getAttribute('data-lang');
			return (CLSV.i18n[group] && (CLSV.i18n[group][lang] || CLSV.i18n[group].it)) || '';
		}

		function showMsg(key) {
			msg.setAttribute('data-msg', key);
			msg.textContent = t(key);
			msg.hidden = false;
		}

		function hideMsg() {
			msg.hidden = true;
			msg.removeAttribute('data-msg');
		}

		function refreshTexts() {
			submit.textContent = t('send');
			if (stepMode) {
				prev.textContent = t('back');
				next.textContent = t('next');
				progress.querySelector('.clsv-progress-text').textContent =
					t('progress').replace('{n}', current + 1).replace('{t}', steps.length);
			}
			if (!msg.hidden && msg.getAttribute('data-msg')) { msg.textContent = t(msg.getAttribute('data-msg')); }
			if (!done.hidden) { done.textContent = t('thanks'); }
		}

		// Percorso degli studenti (anonimo): solo "questo passo è stato raggiunto".
		// Un segno nella sessione della scheda evita di contare due volte lo stesso passo
		// se la pagina viene ricaricata; non lascia nulla dopo la chiusura della scheda.
		var counted = {};
		function hit(event) {
			if (!CLSV.step || finished) { return; }
			var mark = 'clsv_seen_' + id + '_' + event;
			if (counted[mark]) { return; }
			counted[mark] = true;
			try {
				if (window.sessionStorage.getItem(mark)) { return; }
				window.sessionStorage.setItem(mark, '1');
			} catch (e) { /* sessione non disponibile: si conta lo stesso */ }
			var body = new URLSearchParams();
			body.append('survey_id', id);
			body.append('event', event);
			if (testMode) { return; } // le prove non si contano nel percorso degli studenti
			if (navigator.sendBeacon && navigator.sendBeacon(CLSV.step, body)) { return; }
			if (window.fetch) { fetch(CLSV.step, { method: 'POST', body: body, keepalive: true }).catch(function () {}); }
		}

		function scrollTo(el, block) {
			if (el.scrollIntoView) { el.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: block }); }
		}

		function showDone() {
			finished = true;
			form.hidden = true;
			if (intro) { intro.hidden = true; }
			done.hidden = false;
			done.textContent = t('thanks');
		}

		function readValue(q) {
			var type = q.getAttribute('data-type');
			var sk = q.querySelector('.clsv-skip-input');
			if (sk && sk.checked) { return '__skip'; }
			if (type === 'multichoice') {
				var list = toArray(q.querySelectorAll('input:checked')).map(function (i) { return i.value; });
				return list.length ? list : null;
			}
			if (type === 'text' || type === 'shorttext') {
				return q.querySelector('textarea, input.clsv-input').value.trim() || null;
			}
			var c = q.querySelector('input:checked');
			return c ? c.value : null;
		}

		// Segna le domande obbligatorie senza risposta; restituisce la prima.
		function check(questions) {
			var first = null;
			questions.forEach(function (q) {
				var missing = q.getAttribute('data-required') === '1' && readValue(q) === null;
				q.classList.toggle('has-error', missing);
				if (missing && !first) { first = q; }
			});
			return first;
		}

		function focusQuestion(q) {
			scrollTo(q, 'center');
			var field = q.querySelector('input, textarea');
			if (field) { field.focus({ preventScroll: true }); }
		}

		// Mostra la parte i del questionario.
		function show(i, scroll) {
			current = Math.max(0, Math.min(i, steps.length - 1));
			var last = current === steps.length - 1;
			steps.forEach(function (s, k) { s.hidden = k !== current; });
			prev.hidden = current === 0;
			next.hidden = last;
			submit.hidden = !last;
			toArray(bar.children).forEach(function (seg, k) { seg.classList.toggle('is-done', k <= current); });
			hideMsg();
			refreshTexts();
			if (scroll) {
				scrollTo(form, 'start');
				steps[current].focus({ preventScroll: true });
			}
		}

		// Ogni parte entra nella cronologia: il tasto "indietro" del telefono
		// torna alla parte precedente invece di uscire dalla pagina e perdere le risposte.
		function remember(replace) {
			if (!canHistory) { return; }
			var state = Object.assign({}, window.history.state || {}, { clsv: id, step: current });
			try {
				if (replace) { window.history.replaceState(state, ''); } else { window.history.pushState(state, ''); }
			} catch (e) { canHistory = false; }
		}

		var saved = null;
		// Solo per la scheda aperta: chiusa e riaperta, il modulo riparte pulito. Mai in modalità prova.
		if (!testMode) { try { saved = window.sessionStorage.getItem(doneKey); } catch (e) { saved = null; } }

		// Lingua: dal browser se disponibile, altrimenti italiano.
		var allowedLangs = (root.getAttribute('data-langs') || 'it,en,fr,de').split(',');
		var nav = (navigator.language || 'it').slice(0, 2);
		if (allowedLangs.indexOf(nav) !== -1) { root.setAttribute('data-lang', nav); }
		root.querySelectorAll('.clsv-lang').forEach(function (b) {
			b.classList.toggle('is-active', b.getAttribute('data-set-lang') === root.getAttribute('data-lang'));
			b.addEventListener('click', function () {
				root.setAttribute('data-lang', b.getAttribute('data-set-lang'));
				root.querySelectorAll('.clsv-lang').forEach(function (x) { x.classList.toggle('is-active', x === b); });
				refreshTexts();
			});
		});

		if (stepMode) {
			// Un tratto per ogni sezione: pieno per quelle già raggiunte.
			steps.forEach(function () { bar.appendChild(document.createElement('i')); });
			progress.hidden = false;
			show(0, false);
			remember(true);

			next.addEventListener('click', function () {
				var bad = check(toArray(steps[current].querySelectorAll('.clsv-q')));
				if (bad) {
					showMsg('missing');
					focusQuestion(bad);
					return;
				}
				show(current + 1, true);
				remember(false);
				hit('start'); // chi va avanti ha iniziato, anche senza rispondere (domande facoltative)
				hit('p' + (current + 1));
			});

			prev.addEventListener('click', function () {
				var st = canHistory ? window.history.state : null;
				if (st && st.clsv === id && st.step === current && current > 0) {
					window.history.back(); // il resto lo fa "popstate"
				} else {
					show(current - 1, true);
					remember(true);
				}
			});

			window.addEventListener('popstate', function (e) {
				var st = e.state;
				if (finished || !st || st.clsv !== id) { return; }
				show(st.step, true);
			});
		}
		refreshTexts();
		if (saved) { showDone(); } else { hit('view'); }

		// Appena si risponde, la domanda non è più segnata in rosso.
		function clearError(e) {
			var q = e.target.closest ? e.target.closest('.clsv-q') : null;
			if (q) { hit('start'); }
			if (q && q.classList.contains('has-error') && readValue(q) !== null) { q.classList.remove('has-error'); }
		}
		// «Preferisco non rispondere»: svuota la domanda; se poi si risponde, la casella si toglie da sola.
		form.addEventListener('change', function (e) {
			var q = e.target.closest ? e.target.closest('.clsv-q') : null;
			if (!q) { return; }
			var sk = q.querySelector('.clsv-skip-input');
			if (!sk) { return; }
			if (e.target === sk) {
				if (sk.checked) {
					toArray(q.querySelectorAll('input, textarea')).forEach(function (f) {
						if (f === sk) { return; }
						if (f.type === 'radio' || f.type === 'checkbox') { f.checked = false; } else { f.value = ''; }
					});
				}
			} else if (sk.checked) {
				sk.checked = false;
			}
		});
		form.addEventListener('input', function (e) {
			var q = e.target.closest ? e.target.closest('.clsv-q') : null;
			var sk = q ? q.querySelector('.clsv-skip-input') : null;
			if (sk && e.target !== sk && sk.checked && e.target.value) { sk.checked = false; }
		});
		form.addEventListener('change', clearError);
		form.addEventListener('input', clearError);

		form.addEventListener('submit', function (ev) {
			ev.preventDefault();
			// "Invio" dalla tastiera in un campo di testo: nelle parti intermedie vale "Avanti".
			if (stepMode && current < steps.length - 1) {
				next.click();
				return;
			}
			hideMsg();
			var questions = toArray(form.querySelectorAll('.clsv-q'));
			var bad = check(questions);
			if (bad) {
				if (stepMode) {
					var k = steps.indexOf(bad.closest('.clsv-step'));
					if (k !== current) { show(k, false); remember(false); }
				}
				showMsg('missing');
				focusQuestion(bad);
				return;
			}

			var answers = {};
			questions.forEach(function (q) {
				var value = readValue(q);
				if (value !== null) { answers[q.getAttribute('data-key')] = value; }
			});

			// Cloudflare Turnstile (se attivo): serve il token prima di inviare.
			var widget = form.querySelector('.clsv-turnstile');
			var tokenField = form.querySelector('[name="cf-turnstile-response"]');
			var token = tokenField ? tokenField.value : '';
			if (widget && !token) {
				showMsg('wait');
				return;
			}

			submit.disabled = true;
			fetch(CLSV.endpoint, {
				method: 'POST',
				headers: apiHeaders({ 'Content-Type': 'application/json' }),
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
				try { window.sessionStorage.setItem(doneKey, '1'); } catch (e) { /* ignora */ }
				showDone();
				scrollTo(root, 'start');
			}).catch(function () {
				showMsg('error');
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
