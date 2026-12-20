/* Test builder: edits the questions in the hidden JSON field. No external services. */
(function () {
	'use strict';

	var field = document.getElementById('clpt-questions-json');
	var root = document.getElementById('clpt-builder');
	if (!field || !root || !window.CLPT_BUILDER) { return; }
	var T = window.CLPT_BUILDER.i18n;
	var TYPES = window.CLPT_BUILDER.types;
	var list;
	try { list = JSON.parse(field.value || '[]'); } catch (e) { list = []; }
	if (!Array.isArray(list)) { list = []; }
	var open = {};

	function el(tag, attrs, children) {
		var n = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) {
			if (k === 'text') { n.textContent = attrs[k]; } else if (k.indexOf('on') === 0) { n.addEventListener(k.slice(2), attrs[k]); } else { n.setAttribute(k, attrs[k]); }
		});
		(children || []).forEach(function (c) { if (c) { n.appendChild(c); } });
		return n;
	}

	function lines(s) { return String(s || '').split(/\r?\n/).map(function (x) { return x.trim(); }).filter(Boolean); }
	function save() { field.value = JSON.stringify(list); }
	function newKey() {
		var used = {}, i = list.length + 1;
		list.forEach(function (q) { used[q.key] = true; });
		while (used['q' + i]) { i++; }
		return 'q' + i;
	}
	function blank(type) {
		var last = list[list.length - 1];
		return { key: newKey(), type: type || 'choice', text: '', options: [], correct: null, accepted: [], points: 1, part: last ? last.part : 1, band: last ? last.band : '', no_accent: false };
	}
	function incomplete(q) {
		if (!q.text) { return true; }
		if (q.type === 'choice') { return q.options.length < 2 || q.correct === null || q.correct >= q.options.length; }
		if (q.type === 'short') { return !q.accepted.length; }
		return false;
	}
	function total() {
		var p = 0;
		list.forEach(function (q) { p += parseFloat(q.points) || 0; });
		return T.total.replace('{n}', list.length).replace('{p}', Math.round(p * 2) / 2);
	}

	function row(label, input) { return el('p', { 'class': 'clpt-row' }, [el('label', {}, [el('span', { text: label }), input])]); }

	function card(q, i) {
		var body = el('div', { 'class': 'clpt-q-body' });
		var details = el('details', { 'class': 'clpt-q' + (incomplete(q) ? ' is-incomplete' : '') });
		if (open[q.key]) { details.open = true; }
		details.addEventListener('toggle', function () { open[q.key] = details.open; });

		var summary = el('summary', {}, [
			el('span', { 'class': 'clpt-q-num', text: String(i + 1) }),
			el('span', { 'class': 'clpt-q-type', text: TYPES[q.type] || q.type }),
			el('span', { 'class': 'clpt-q-text', text: q.text || '…' }),
			el('span', { 'class': 'clpt-q-meta', text: (incomplete(q) ? T.missing + ' · ' : '') + q.points + ' pt · ' + T.part + ' ' + q.part + (q.band ? ' · ' + q.band : '') })
		]);
		details.appendChild(summary);

		function update(fn, redraw) { return function (e) { fn(e.target); save(); if (redraw) { draw(); } else { summary.querySelector('.clpt-q-text').textContent = q.text || '…'; } }; }

		var type = el('select', { onchange: update(function (t) { q.type = t.value; if (q.type !== 'short') { q.no_accent = false; } }, true) });
		Object.keys(TYPES).forEach(function (k) { var o = el('option', { value: k, text: TYPES[k] }); if (k === q.type) { o.selected = true; } type.appendChild(o); });
		body.appendChild(row(T.type, type));

		var text = el('textarea', { rows: '2', 'class': 'large-text', oninput: update(function (t) { q.text = t.value; }) });
		text.value = q.text;
		body.appendChild(row(T.text, text));

		if (q.type === 'choice') {
			var opts = el('textarea', { rows: '4', 'class': 'large-text', onchange: update(function (t) { q.options = lines(t.value); if (q.correct !== null && q.correct >= q.options.length) { q.correct = null; } }, true) });
			opts.value = q.options.join('\n');
			body.appendChild(row(T.options, opts));
			var correct = el('select', { onchange: update(function (t) { q.correct = t.value === '' ? null : parseInt(t.value, 10); }, true) });
			correct.appendChild(el('option', { value: '', text: '—' }));
			q.options.forEach(function (o, k) { var op = el('option', { value: String(k), text: o }); if (q.correct === k) { op.selected = true; } correct.appendChild(op); });
			body.appendChild(row(T.correct, correct));
		} else if (q.type === 'short') {
			var acc = el('textarea', { rows: '3', 'class': 'large-text', onchange: update(function (t) { q.accepted = lines(t.value); }, true) });
			acc.value = q.accepted.join('\n');
			body.appendChild(row(T.accepted, acc));
			body.appendChild(el('p', { 'class': 'description', text: T.acceptedH }));
			var na = el('input', { type: 'checkbox', onchange: update(function (t) { q.no_accent = t.checked; }) });
			na.checked = !!q.no_accent;
			body.appendChild(el('p', {}, [el('label', {}, [na, document.createTextNode(' ' + T.noAccent)])]));
		} else {
			body.appendChild(el('p', { 'class': 'description', text: T.longNote }));
		}

		var points = el('input', { type: 'number', min: '0', max: '100', step: '0.5', 'class': 'small-text', value: String(q.points), onchange: update(function (t) { q.points = Math.max(0, Math.round((parseFloat(t.value) || 0) * 2) / 2); }, true) });
		var part = el('input', { type: 'number', min: '1', max: '50', step: '1', 'class': 'small-text', value: String(q.part), onchange: update(function (t) { q.part = Math.max(1, parseInt(t.value, 10) || 1); }, true) });
		var band = el('input', { type: 'text', 'class': 'small-text', maxlength: '20', value: q.band, onchange: update(function (t) { q.band = t.value.trim(); }, true) });
		var key = el('input', { type: 'text', 'class': 'small-text', maxlength: '64', value: q.key, onchange: update(function (t) { var v = t.value.toLowerCase().replace(/[^a-z0-9_-]/g, ''); var clash = list.some(function (o) { return o !== q && o.key === v; }); if (v && !clash) { q.key = v; } }, true) });
		body.appendChild(el('div', { 'class': 'clpt-inline-fields' }, [row(T.points, points), row(T.part, part), row(T.band, band), row(T.key, key)]));

		function move(d) { return function () { var j = i + d; if (j < 0 || j >= list.length) { return; } list.splice(j, 0, list.splice(i, 1)[0]); save(); draw(); }; }
		body.appendChild(el('p', { 'class': 'clpt-q-actions' }, [
			el('button', { type: 'button', 'class': 'button', text: T.up, onclick: move(-1) }),
			el('button', { type: 'button', 'class': 'button', text: T.down, onclick: move(1) }),
			el('button', { type: 'button', 'class': 'button', text: T.dup, onclick: function () { var c = JSON.parse(JSON.stringify(q)); c.key = newKey(); list.splice(i + 1, 0, c); open[c.key] = true; save(); draw(); } }),
			el('button', { type: 'button', 'class': 'button button-link-delete', text: T.del, onclick: function () { if (window.confirm(T.delAsk)) { list.splice(i, 1); save(); draw(); } } })
		]));
		details.appendChild(body);
		return details;
	}

	function draw() {
		root.innerHTML = '';
		root.appendChild(el('p', { 'class': 'clpt-total', text: total() }));
		if (!list.length) { root.appendChild(el('p', { text: T.none })); }
		var lastPart = null;
		list.forEach(function (q, i) {
			if (q.part !== lastPart) { root.appendChild(el('h4', { 'class': 'clpt-part', text: T.part + ' ' + q.part })); lastPart = q.part; }
			root.appendChild(card(q, i));
		});
		var add = el('p', { 'class': 'clpt-add' });
		Object.keys(TYPES).forEach(function (k) {
			add.appendChild(el('button', { type: 'button', 'class': 'button', text: T.add + ': ' + TYPES[k], onclick: function () { var q = blank(k); list.push(q); open[q.key] = true; save(); draw(); } }));
			add.appendChild(document.createTextNode(' '));
		});
		root.appendChild(add);
	}

	var file = document.getElementById('clpt-import-file');
	if (file && window.FileReader) {
		file.addEventListener('change', function () {
			var f = file.files && file.files[0];
			if (!f) { return; }
			var reader = new FileReader();
			reader.onload = function () {
				var data;
				try { data = JSON.parse(reader.result); } catch (e) { data = null; }
				if (!data || data.format !== 'clidante-placement' || !Array.isArray(data.questions)) { window.alert(T.badFile); file.value = ''; return; }
				if (list.length && !window.confirm(T.replace)) { file.value = ''; return; }
				list = data.questions.map(function (q) {
					return { key: String(q.key || ''), type: TYPES[q.type] ? q.type : 'choice', text: String(q.text || ''), options: Array.isArray(q.options) ? q.options.map(String) : [], correct: typeof q.correct === 'number' ? q.correct : null, accepted: Array.isArray(q.accepted) ? q.accepted.map(String) : [], points: parseFloat(q.points) || 0, part: parseInt(q.part, 10) || 1, band: String(q.band || ''), no_accent: !!q.no_accent };
				});
				open = {};
				save();
				draw();
				window.alert(T.replaced);
			};
			reader.readAsText(f);
		});
	}

	save();
	draw();
})();
