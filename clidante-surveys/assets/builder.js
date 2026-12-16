(function () {
	'use strict';

	var cfg = window.CLSV_BUILDER || { languages: { it: 'Italiano' }, types: {} };
	var LANGS = Object.keys(cfg.languages);
	var store = document.getElementById('clsv-questions-json');
	var root = document.getElementById('clsv-builder');
	if (!store || !root) { return; }

	var lang = 'it';
	var items = [];

	function rid(prefix) { return prefix + Math.random().toString(36).slice(2, 8); }
	function emptyLabels() { var o = {}; LANGS.forEach(function (l) { o[l] = ''; }); return o; }
	function same(a, b) { return JSON.stringify(a || {}) === JSON.stringify(b || {}); }
	function el(tag, attrs, children) {
		var e = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) {
			if (k === 'text') { e.textContent = attrs[k]; }
			else if (k.slice(0, 2) === 'on') { e.addEventListener(k.slice(2), attrs[k]); }
			else { e.setAttribute(k, attrs[k]); }
		});
		(children || []).forEach(function (c) { if (c) { e.appendChild(c); } });
		return e;
	}

	// Domande salvate -> elenco con titoli di sezione separati.
	function load() {
		var qs = [];
		try { qs = JSON.parse(store.value || '[]') || []; } catch (e) { qs = []; }
		var prev = null;
		qs.forEach(function (q) {
			var sec = q.section || emptyLabels();
			if (prev === null || !same(sec, prev)) {
				if (Object.keys(sec).some(function (k) { return sec[k]; })) {
					items.push({ kind: 'section', labels: Object.assign(emptyLabels(), sec) });
				}
				prev = sec;
			}
			items.push({
				kind: 'q', key: q.key, type: q.type, required: !!q.required, skip: q.skip !== false,
				labels: Object.assign(emptyLabels(), q.labels || {}),
				options: (q.options || []).map(function (o) { return { value: o.value, labels: Object.assign(emptyLabels(), o.labels || {}) }; })
			});
		});
	}

	// Elenco -> domande con la sezione corrente.
	function serialize() {
		var out = [];
		var sec = emptyLabels();
		items.forEach(function (it) {
			if (it.kind === 'section') { sec = it.labels; return; }
			out.push({ key: it.key, type: it.type, required: it.required, skip: it.skip !== false, section: sec, labels: it.labels, options: it.options });
		});
		store.value = JSON.stringify(out);
	}

	function missing(l) {
		var n = 0;
		items.forEach(function (it) {
			if (!it.labels[l]) { n++; }
			(it.options || []).forEach(function (o) { if (!o.labels[l]) { n++; } });
		});
		return n;
	}

	function move(i, d) {
		var j = i + d;
		if (j < 0 || j >= items.length) { return; }
		var t = items[i]; items[i] = items[j]; items[j] = t;
		render();
	}

	function labelInput(obj, placeholder) {
		return el('input', {
			type: 'text', class: 'widefat', value: obj.labels[lang] || '', placeholder: placeholder,
			oninput: function (e) { obj.labels[lang] = e.target.value; serialize(); updateTabs(); }
		});
	}

	function toolbar(i) {
		return el('div', { class: 'clsv-b-tools' }, [
			el('button', { type: 'button', class: 'button-link', title: 'Su', text: '↑', onclick: function () { move(i, -1); } }),
			el('button', { type: 'button', class: 'button-link', title: 'Giù', text: '↓', onclick: function () { move(i, 1); } }),
			el('button', { type: 'button', class: 'button-link', text: 'Duplica', onclick: function () {
				var copy = JSON.parse(JSON.stringify(items[i]));
				if (copy.kind === 'q') { copy.key = rid('q_'); }
				items.splice(i + 1, 0, copy); render();
			} }),
			el('button', { type: 'button', class: 'button-link clsv-b-del', text: 'Elimina', onclick: function () {
				if (window.confirm('Eliminare questo elemento?')) { items.splice(i, 1); render(); }
			} })
		]);
	}

	function questionCard(it, i, num) {
		var typeSel = el('select', { onchange: function (e) {
			it.type = e.target.value;
			if ((it.type === 'choice' || it.type === 'multichoice') && !it.options.length) {
				it.options.push({ value: rid('o_'), labels: emptyLabels() });
			}
			render();
		} });
		Object.keys(cfg.types).forEach(function (t) {
			var o = el('option', { value: t, text: cfg.types[t] });
			if (t === it.type) { o.selected = true; }
			typeSel.appendChild(o);
		});
		var req = el('input', { type: 'checkbox', onchange: function (e) { it.required = e.target.checked; serialize(); } });
		req.checked = it.required;
		var skp = el('input', { type: 'checkbox', onchange: function (e) { it.skip = e.target.checked; serialize(); } });
		skp.checked = it.skip !== false;

		var body = [
			el('div', { class: 'clsv-b-head' }, [
				el('strong', { text: num + '.' }), typeSel,
				el('label', {}, [req, document.createTextNode(' Obbligatoria')]),
				el('label', { title: 'Mostra «Preferisco non rispondere» sotto la domanda' }, [skp, document.createTextNode(' Permetti di non rispondere')]),
				toolbar(i)
			]),
			labelInput(it, 'Testo della domanda (' + cfg.languages[lang] + ')')
		];

		if (it.type === 'choice' || it.type === 'multichoice') {
			var list = el('div', { class: 'clsv-b-opts' });
			it.options.forEach(function (o, k) {
				list.appendChild(el('div', { class: 'clsv-b-opt' }, [
					el('span', { text: '•' }),
					labelInput(o, 'Opzione ' + (k + 1)),
					el('button', { type: 'button', class: 'button-link clsv-b-del', text: '×', title: 'Elimina opzione', onclick: function () { it.options.splice(k, 1); render(); } })
				]));
			});
			list.appendChild(el('button', { type: 'button', class: 'button', text: '+ Opzione', onclick: function () {
				it.options.push({ value: rid('o_'), labels: emptyLabels() }); render();
			} }));
			body.push(list);
		}
		return el('div', { class: 'clsv-b-card' }, body);
	}

	function sectionCard(it, i) {
		return el('div', { class: 'clsv-b-card clsv-b-section' }, [
			el('div', { class: 'clsv-b-head' }, [el('strong', { text: 'Sezione · nuova pagina' }), toolbar(i)]),
			labelInput(it, 'Titolo della sezione (' + cfg.languages[lang] + ')')
		]);
	}

	var tabs = el('div', { class: 'clsv-b-tabs' });
	function updateTabs() {
		tabs.innerHTML = '';
		tabs.appendChild(el('span', { text: 'Lingua che stai modificando: ' }));
		LANGS.forEach(function (l) {
			var m = missing(l);
			tabs.appendChild(el('button', {
				type: 'button', class: 'button' + (l === lang ? ' button-primary' : ''),
				text: cfg.languages[l] + (m ? ' (' + m + ' da tradurre)' : ' ✓'),
				onclick: function () { lang = l; render(); }
			}));
		});
	}

	function render() {
		root.innerHTML = '';
		updateTabs();
		root.appendChild(tabs);
		var num = 0;
		items.forEach(function (it, i) {
			root.appendChild(it.kind === 'section' ? sectionCard(it, i) : questionCard(it, i, ++num));
		});
		if (!items.length) {
			root.appendChild(el('p', { text: 'Nessuna domanda. Aggiungi la prima domanda qui sotto.' }));
		}
		root.appendChild(el('p', { class: 'clsv-b-add' }, [
			el('button', { type: 'button', class: 'button button-primary', text: '+ Domanda', onclick: function () {
				items.push({ kind: 'q', key: rid('q_'), type: 'rating', required: false, skip: true, labels: emptyLabels(), options: [] }); render();
			} }),
			el('button', { type: 'button', class: 'button', text: '+ Sezione (nuova pagina)', onclick: function () {
				items.push({ kind: 'section', labels: emptyLabels() }); render();
			} })
		]));
		root.appendChild(el('p', { class: 'description', text: 'Ogni sezione è una pagina: lo studente vede una sezione alla volta e passa alla successiva con «Avanti». Senza sezioni, tutte le domande stanno in una sola pagina.' }));
		serialize();
	}

	load();
	render();

	// QR code del link: disegnato nel browser, con il margine bianco richiesto per la lettura.
	function qrCanvas(url, size) {
		var holder = document.createElement('div');
		var quiet = Math.round(size / 8);
		window.jQuery(holder).qrcode({ render: 'canvas', width: size - 2 * quiet, height: size - 2 * quiet, text: url, correctLevel: 0 });
		var src = holder.querySelector('canvas');
		var out = document.createElement('canvas');
		out.width = out.height = size;
		var ctx = out.getContext('2d');
		ctx.fillStyle = '#fff';
		ctx.fillRect(0, 0, size, size);
		ctx.imageSmoothingEnabled = false;
		ctx.drawImage(src, quiet, quiet);
		return out;
	}

	var qrBox = document.querySelector('[data-clsv-qr]');
	if (qrBox && window.jQuery && window.jQuery.fn.qrcode) {
		var qrUrl = qrBox.getAttribute('data-clsv-qr');
		var preview = qrCanvas(qrUrl, 480);
		preview.style.width = '100%';
		preview.style.maxWidth = '220px';
		preview.style.height = 'auto';
		preview.style.border = '1px solid #dcdcde';
		qrBox.querySelector('.clsv-qr-img').appendChild(preview);

		qrBox.querySelector('[data-clsv-qr-download]').addEventListener('click', function () {
			var a = document.createElement('a');
			a.download = 'questionario-qr.png';
			a.href = qrCanvas(qrUrl, 1024).toDataURL('image/png');
			document.body.appendChild(a);
			a.click();
			a.remove();
		});

		qrBox.querySelector('[data-clsv-qr-print]').addEventListener('click', function () {
			var w = window.open('', '_blank');
			if (!w) { return; }
			var d = w.document;
			var esc = function (t) { var x = document.createElement('div'); x.textContent = t; return x.innerHTML; };
			d.write('<!doctype html><title>QR code</title><style>body{font:20px system-ui,sans-serif;text-align:center;margin:40px}img{width:70vmin;max-width:600px}p{word-break:break-all;color:#444}</style>' +
				'<h1>' + esc(qrBox.getAttribute('data-title')) + '</h1><img alt="QR code" onload="window.print()" src="' + qrCanvas(qrUrl, 1024).toDataURL('image/png') + '"><p>' + esc(qrUrl) + '</p>');
			d.close();
			w.focus();
		});
	}

	// Pulsante "Copia link" nella colonna laterale.
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-clsv-copy]');
		if (!b || !navigator.clipboard) { return; }
		navigator.clipboard.writeText(b.getAttribute('data-clsv-copy')).then(function () {
			b.textContent = 'Copiato ✓';
		});
	});
})();
