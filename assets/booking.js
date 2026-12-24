(function () {
	'use strict';
	var R = document.getElementById('nbd');
	if (!R || !window.NB) { return; }
	// Trin: 1 tid, 2 oplysninger, 3 betaling, 4 supplerende spørgsmål (efter betaling).
	function nbDob(v) { var m = /^(\d{2})(\d{2})(\d{2})-\d{4}$/.exec(v); if (!m) { return false; } var d = +m[1], mo = +m[2]; var x = new Date(2000, mo - 1, d); return x.getMonth() === mo - 1 && x.getDate() === d; }
	function nbDate(v) { var m = /^(\d{2})-(\d{2})-(\d{4})$/.exec(v); if (!m || +m[3] < 1900) { return false; } var x = new Date(+m[3], +m[2] - 1, +m[1]); return x.getMonth() === +m[2] - 1 && x.getDate() === +m[1] && x < new Date(new Date().setHours(0, 0, 0, 0)); }
	var step = 1, sel = { slot: null, date: null, time: null }, view = new Date(), slots = {}, full = {}, busy = false, ref = null, gift = '';
	view.setDate(1);
	var MON = ['januar', 'februar', 'marts', 'april', 'maj', 'juni', 'juli', 'august', 'september', 'oktober', 'november', 'december'];
	function q(s) { return R.querySelector(s); }
	function qa(s) { return R.querySelectorAll(s); }
	// CPR-nr. står i trin 2 for ydelser uden supplerende spørgsmål, ellers i trin 4 efter betalingen.
	var c2 = !!R.querySelector('[data-p="2"] #nbd-c');
	function vs(n) { return Array.prototype.map.call(R.querySelectorAll('input[name=' + n + ']:checked'), function (e) { return e.value; }); }
	function val(id) { var e = q('#' + id); return e ? e.value : ''; }
	function visit() {
		var f = vs('nbv_formaal'), t = {};
		f.forEach(function (k) { t[k] = val('nbv-f-' + k); });
		return { hoejde: parseInt(val('nbv-hoejde'), 10) || 0, vaegt: parseFloat(String(val('nbv-vaegt')).replace(',', '.')) || 0, henvist: v('nbv_henvist'), henviser: val('nbv-henviser'), gravid: v('nbv_gravid'), billed: v('nbv_billed'), billedtekst: val('nbv-billedtekst'), helbred: vs('nbv_helbred'), helbredtekst: val('nbv-helbredtekst'), formaal: f, formaaltekst: t, samtykke: vs('nbv_samtykke'), note: val('nbv-note') };
	}
	// Med kryds i "Jeg har ikke et dansk CPR-nr." bruges fødselsdatoen i stedet.
	function noCpr() { return q('#nbd-nocpr').checked; }
	function idOk() { return noCpr() ? nbDate(q('#nbd-dob').value) && !!v('nbd_koen') : nbDob(q('#nbd-c').value); }
	function v(n) { var e = R.querySelector('input[name=' + n + ']:checked'); return e ? e.value : ''; }
	function pad(n) { return (n < 10 ? '0' : '') + n; }
	function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
	function err(t) { var e = q('#nbd-err'); e.textContent = t || ''; e.hidden = !t; }
	function long(ds) { var p = ds.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]).toLocaleDateString('da-DK', { weekday: 'long', day: 'numeric', month: 'long' }); }
	function post(path, body) {
		return fetch(NB.api + path, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
			.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, code: r.status, j: j }; }); });
	}

	function valid() {
		if (step === 1) { return !!sel.slot; }
		if (step === 2) { return q('#nbd-n').value.trim().length > 1 && /\S+@\S+\.\S+/.test(q('#nbd-e').value) && q('#nbd-t').value.replace(/\D/g, '').length >= 8 && (!c2 || idOk()) && q('#nbd-ok').checked; }
		if (step === 4) {
			var V = visit(), hv = V.hoejde > 197 || V.vaegt > 159;
			q('[data-stop=g]').hidden = V.gravid !== 'ja'; q('[data-stop=hv]').hidden = !hv;
			R.querySelectorAll('[data-if]').forEach(function (e) {
				var k = e.dataset.if, on = k === 'henvist' ? V.henvist === 'ja' : k === 'billed' ? V.billed === 'ja' : k === 'helbred' ? V.helbred.length > 0 : V.formaal.indexOf(k.slice(2)) > -1;
				e.hidden = !on;
			});
			return !busy && idOk() && V.hoejde >= 100 && V.hoejde <= 230 && V.vaegt >= 30 && V.vaegt <= 300 && !!V.henvist && !!V.gravid && !!V.billed && V.formaal.length > 0 && V.samtykke.length === 3;
		}
		return !busy;
	}
	function show() {
		qa('.nbd-pane').forEach(function (p) { p.hidden = +p.dataset.p !== step; });
		qa('.nbd-steps li').forEach(function (l) { var s = +l.dataset.s; l.className = s === step ? 'on' : (s < step ? 'done' : ''); });
		q('#nbd-back').hidden = step === 1 || step === 4;
		var n = q('#nbd-next');
		n.textContent = step === 3 ? (gift ? 'Book med gavekort' : 'Gå til betaling') : (step === 4 ? 'Send svar' : 'Videre');
		n.disabled = !valid();
	}
	function load() {
		var y = view.getFullYear(), m = view.getMonth();
		var from = iso(new Date(y, m, 1)), to = iso(new Date(y, m + 1, 0));
		q('#nbd-mon').textContent = MON[m] + ' ' + y;
		q('#nbd-days').classList.add('nbd-load');
		fetch(NB.api + 'slots?svc=' + encodeURIComponent(NB.svc || 'dexa') + '&from=' + from + '&to=' + to + '&_=' + Date.now(), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
			slots = {}; full = {};
			(j.slots || []).forEach(function (s) { (slots[s.date] = slots[s.date] || []).push(s); });
			(j.full || []).forEach(function (d) { if (!slots[d]) { full[d] = 1; } });
			cal(); times();
			var none = q('#nbd-none'), nx = j.next;
			none.hidden = Object.keys(slots).length > 0;
			none.innerHTML = nx ? 'Ingen ledige tider i denne måned. Næste ledige tid: <button type="button" class="nbd-lnk" data-q="' + nx.id + '" data-qd="' + nx.date + '" data-qt="' + nx.time + '">' + long(nx.date) + ' kl. ' + nx.time.replace(':', '.') + '</button>' : 'Ingen ledige tider i denne måned. Prøv næste måned, eller ring til os.';
			if (sel.slot && !(slots[sel.date] || []).some(function (x) { return x.id === sel.slot; })) { sel.slot = null; sum(); }
		}).catch(function () { err('Ledige tider kunne ikke hentes. Prøv igen, eller ring til os.'); })
			.then(function () { q('#nbd-days').classList.remove('nbd-load'); });
	}
	function cal() {
		var y = view.getFullYear(), m = view.getMonth();
		var first = (new Date(y, m, 1).getDay() + 6) % 7, days = new Date(y, m + 1, 0).getDate(), h = '<tr>';
		for (var i = 0; i < first; i++) { h += '<td></td>'; }
		for (var d = 1; d <= days; d++) {
			var k = iso(new Date(y, m, d)), ok = !!slots[k], fu = !!full[k];
			h += '<td><button type="button" class="d' + (fu ? ' full' : '') + (sel.date === k ? ' sel' : '') + '" data-d="' + k + '"' + (ok || fu ? '' : ' disabled') + ' aria-label="' + long(k) + (ok ? '' : (fu ? ', fuldt booket' : ', ingen ledige tider')) + '"' + (fu ? ' title="Fuldt booket"' : '') + '>' + d + '</button></td>';
			if ((first + d) % 7 === 0 && d < days) { h += '</tr><tr>'; }
		}
		q('#nbd-days').innerHTML = h + '</tr>';
		var lg = q('#nbd-legend'); if (lg) { lg.hidden = !Object.keys(full).some(function (k) { return k.slice(0, 7) === iso(new Date(y, m, 1)).slice(0, 7); }); }
	}
	function times() {
		var box = q('#nbd-times');
		if (sel.date && full[sel.date] && !slots[sel.date]) { box.innerHTML = '<p class="nbd-full">Fuldt booket. Vælg en anden dag.</p>'; q('#nbd-dlab').textContent = long(sel.date); return; }
		if (!sel.date || !slots[sel.date]) { box.innerHTML = ''; q('#nbd-dlab').textContent = 'Vælg en dag'; return; }
		q('#nbd-dlab').textContent = 'Ledige tider ' + long(sel.date);
		var btn = function (s) { return '<button type="button" data-t="' + s.id + '"' + (sel.slot === s.id ? ' class="sel"' : '') + '>' + s.time + '</button>'; }, L = slots[sel.date];
		if (L.length <= 8) { box.innerHTML = L.map(btn).join(''); return; }
		// Mange tider: del op i formiddag, eftermiddag og aften.
		var G = [['Formiddag', function (t) { return t < '12:00'; }], ['Eftermiddag', function (t) { return t >= '12:00' && t < '17:00'; }], ['Aften', function (t) { return t >= '17:00'; }]];
		box.innerHTML = G.map(function (g) { var x = L.filter(function (s) { return g[1](s.time); }); return x.length ? '<p class="nbd-tg">' + g[0] + '</p>' + x.map(btn).join('') : ''; }).join('');
	}
	// Hop til en bestemt ledig tid (hurtigvalg, "Første ledige tid" eller "Næste ledige tid").
	function jump(id, d, t) {
		if (step !== 1) { step = 1; show(); }
		var p = d.split('-'); view = new Date(+p[0], +p[1] - 1, 1);
		sel.date = d; sel.slot = id; sel.time = t; sum(); load(); show();
		q('#nbd-flow').scrollIntoView({ behavior: 'smooth', block: 'start' });
	}
	function quick() {
		var Q = NB.quick || [], box = q('#nbd-quick');
		if (!box) { return; }
		box.hidden = Q.length < 2;
		q('#nbd-qbtns').innerHTML = Q.map(function (x) { var p = x.date.split('-'), dd = new Date(+p[0], +p[1] - 1, +p[2]); return '<button type="button" data-q="' + x.id + '" data-qd="' + x.date + '" data-qt="' + x.time + '">' + dd.toLocaleDateString('da-DK', { weekday: 'short', day: 'numeric', month: 'short' }) + ' ' + x.time.replace(':', '.') + '</button>'; }).join('');
	}
	function sum(txt) { q('#nbd-st').textContent = txt || (sel.slot ? long(sel.date) + ' kl. ' + String(sel.time).replace(':', '.') : 'Ikke valgt'); }

	function pay() {
		busy = true; show(); err('');
		post('hold', { slot_id: sel.slot, page: NB.page, t: NB.t, hp: q('#nbd-hp').value, name: q('#nbd-n').value, email: q('#nbd-e').value, phone: q('#nbd-t').value, cpr: c2 && !noCpr() ? q('#nbd-c').value : '', nocpr: c2 && noCpr(), dob: c2 && noCpr() ? q('#nbd-dob').value : '', koen: c2 && noCpr() ? v('nbd_koen') : '', gift: gift, accept: q('#nbd-ok').checked, method: (q('input[name=nbpm]:checked') || {}).value || '' })
			.then(function (x) {
				if (x.ok && x.j.url) { window.location.href = x.j.url; return; }
				busy = false;
				err((x.j && x.j.message) || 'Bookingen kunne ikke gennemføres. Prøv igen, eller ring til os.');
				if (x.code === 409) { sel.slot = null; step = 1; load(); sum(); }
				show();
			}).catch(function () { busy = false; err('Forbindelsen fejlede. Prøv igen.'); show(); });
	}
	function sendVisit() {
		busy = true; show(); err('');
		post('visit', { ref: ref, cpr: noCpr() ? '' : q('#nbd-c').value, nocpr: noCpr(), dob: noCpr() ? q('#nbd-dob').value : '', koen: noCpr() ? v('nbd_koen') : '', visit: visit() })
			.then(function (x) {
				busy = false;
				if (x.ok) {
					result('Tak - din booking er modtaget', x.j.flag
						? 'Vi har modtaget dine svar. Ud fra svarene kan scanningen sandsynligvis ikke gennemføres som planlagt. En læge kontakter dig, og kan scanningen ikke udføres, refunderer vi hele beløbet.'
						: 'Tak - vi har modtaget dine svar. Din tid er bekræftet, og du får en bekræftelse på e-mail.');
					return;
				}
				err((x.j && x.j.message) || 'Svarene kunne ikke sendes. Prøv igen, eller ring til os.'); show();
			}).catch(function () { busy = false; err('Forbindelsen fejlede. Prøv igen.'); show(); });
	}

	R.addEventListener('click', function (e) {
		var b = e.target.closest('button, a[data-q]'); if (!b || !R.contains(b)) { return; }
		if (b.dataset.q) { e.preventDefault(); jump(+b.dataset.q, b.dataset.qd, b.dataset.qt); return; }
		if (b.dataset.m) { view.setMonth(view.getMonth() + (+b.dataset.m)); sel.date = null; load(); return; }
		if (b.dataset.d) { sel.date = b.dataset.d; cal(); times(); show(); return; }
		if (b.dataset.t) { sel.slot = +b.dataset.t; sel.time = b.textContent; times(); sum(); show(); return; }
		if (b.id === 'nbd-next' && !b.disabled) {
			if (step === 3) { pay(); return; }
			if (step === 4) { sendVisit(); return; }
			step++; err(''); show(); q('#nbd-flow').scrollIntoView({ behavior: 'smooth', block: 'start' }); return;
		}
		if (b.id === 'nbd-back') { step--; err(''); show(); }
	});
	// CPR-nr.: kun tal, bindestreg indsættes automatisk efter 6 cifre (ddmmåå-xxxx).
	q('#nbd-c').addEventListener('input', function (e) { var d = e.target.value.replace(/\D/g, '').slice(0, 10); e.target.value = d.length > 6 ? d.slice(0, 6) + '-' + d.slice(6) : d; if (nbDob(e.target.value)) { q('#nbd-c-e').hidden = true; } });
	// Tydelig besked, hvis feltet er udfyldt forkert, når man forlader det.
	q('#nbd-c').addEventListener('blur', function (e) { var v = e.target.value; q('#nbd-c-e').hidden = !v || nbDob(v); });
	q('#nbd-nocpr').addEventListener('change', function () { var n = noCpr(); q('#nbd-c-w').hidden = n; q('#nbd-dob-w').hidden = !n; if (n) { q('#nbd-dob').focus(); } });
	q('#nbd-dob').addEventListener('input', function (e) {
		if (e.inputType && e.inputType.indexOf('delete') === 0) { return; }
		var d = e.target.value.replace(/\D/g, '').slice(0, 8); e.target.value = d.slice(0, 2) + (d.length > 2 ? '-' + d.slice(2, 4) : '') + (d.length > 4 ? '-' + d.slice(4) : '');
		if (nbDate(e.target.value)) { q('#nbd-dob-e').hidden = true; }
	});
	q('#nbd-dob').addEventListener('blur', function (e) { var v = e.target.value; q('#nbd-dob-e').hidden = !v || nbDate(v); });
	// Gavekort: tjek koden, før den bruges.
	if (q('#nbd-gchk')) q('#nbd-gchk').addEventListener('click', function () {
		var c = q('#nbd-g').value.trim().toUpperCase(), m = q('#nbd-gmsg');
		if (!c) { gift = ''; m.textContent = ''; show(); return; }
		post('gift/check', { code: c }).then(function (x) {
			if (x.ok) { gift = c; m.textContent = 'Gavekortet er gyldigt (til og med ' + x.j.expires + '). Der skal ikke betales mere.'; }
			else { gift = ''; m.textContent = (x.j && x.j.message) || 'Koden kunne ikke bruges.'; }
			show();
		});
	});
	if (q('#nbd-g')) q('#nbd-g').addEventListener('input', function () { if (gift) { gift = ''; q('#nbd-gmsg').textContent = ''; show(); } });
	R.addEventListener('change', show); R.addEventListener('input', show);

	function result(h, t) { q('#nbd-flow').hidden = true; var r = q('#nbd-result'); r.hidden = false; q('#nbd-rh').textContent = h; q('#nbd-rt').textContent = t; r.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
	function toVisit(j, paidNote) { step = 4; sum(j.when); q('#nbd-paid').hidden = !paidNote; show(); }

	// Tilbage fra betaling, eller link fra e-mail til spørgeskemaet.
	var u = new URLSearchParams(location.search), st = u.get('nb');
	ref = u.get('ref');
	if ((st === 'ok' || st === 'visit') && ref) {
		var tries = 0;
		(function poll() {
			fetch(NB.api + 'status?ref=' + encodeURIComponent(ref) + '&_=' + Date.now()).then(function (r) { return r.json(); }).then(function (j) {
				if (j.visit) { result('Tak - vi har dine svar', 'Din tid ' + j.when + ' er bekræftet. Du har fået en bekræftelse på e-mail.'); return; }
				if (j.status === 'paid' && j.needs_visit === false) { result('Tak - din tid er booket', 'Din tid ' + j.when + ' er bekræftet. Du har fået en bekræftelse på e-mail.'); return; }
				if (j.status === 'paid') {
					toVisit(j, true);
					if (st === 'ok') { try { if (window.gtag) { window.gtag('event', 'booking_completed'); } } catch (x) {} }
				} else if (j.status === 'hold' && tries++ < 10) { setTimeout(poll, 2000); }
				else if (j.status === 'hold') { toVisit(j, false); }
				else if (j.status === 'expired' && st === 'ok') { result('Betalingen blev ikke gennemført', 'Tiden er frigivet igen. Du kan vælge en ny tid og prøve igen.'); }
				else if (j.status) { result('Bookingen er ikke aktiv', 'Status: ' + j.label + '. Kontakt os, hvis du har spørgsmål.'); }
				else { result('Ukendt booking', 'Linket er ikke gyldigt. Kontakt os, hvis du har spørgsmål.'); }
			}).catch(function () { result('Tak', 'Du får en e-mail, når betalingen er registreret.'); });
		})();
	} else if (st === 'cancel' && ref) {
		post('cancel', { ref: ref }).then(function (x) {
			if (x.j.status === 'paid') { if (NB.visit === false || NB.visit === '') { result('Tak - din tid er booket', 'Du har fået en bekræftelse på e-mail.'); return; } toVisit({ when: '' }, true); return; }
			err('Betalingen blev afbrudt, og tiden er frigivet. Du kan vælge en ny tid.');
		}).catch(function () {});
		if (history.replaceState) { history.replaceState(null, '', location.pathname); }
		load();
	} else {
		// Åbn kalenderen på den første ledige dag, så tiderne står klar med det samme.
		var F = (NB.quick || [])[0];
		if (F) { var fp = F.date.split('-'); view = new Date(+fp[0], +fp[1] - 1, 1); sel.date = F.date; }
		load();
	}
	quick();
	show();
})();
