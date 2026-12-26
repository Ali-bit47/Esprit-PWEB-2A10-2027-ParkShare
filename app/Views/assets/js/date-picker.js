/**
 * Calendrier du champ « Date d'acquisition » (format JJ/MM/AAAA), aux couleurs du site.
 * Le champ texte reste utilisable à la main ; le calendrier écrit la date choisie en JJ/MM/AAAA.
 * Les dates futures sont désactivées (même règle que le serveur).
 */
(function () {
  'use strict';
  var input = document.getElementById('date_acquisition');
  if (!input) { return; }

  var MONTHS = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
  var DAYS = ['Lu', 'Ma', 'Me', 'Je', 'Ve', 'Sa', 'Di'];
  var today = new Date(); today.setHours(0, 0, 0, 0);
  var MIN_YEAR = today.getFullYear() - 40;

  var pad = function (n) { return (n < 10 ? '0' : '') + n; };
  var fmt = function (d) { return pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear(); };
  var sameDay = function (a, b) { return !!a && !!b && a.getTime() === b.getTime(); };
  var parse = function (value) {
    var m = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(value.trim());
    if (!m) { return null; }
    var d = new Date(+m[3], +m[2] - 1, +m[1]);
    return (d.getFullYear() === +m[3] && d.getMonth() === +m[2] - 1 && d.getDate() === +m[1]) ? d : null;
  };

  var ICON = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>';
  var LEFT = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>';
  var RIGHT = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>';

  // --- Structure : le champ est enveloppé pour y accrocher le bouton et le calendrier ---
  var wrap = document.createElement('div');
  wrap.className = 'date-wrap';
  input.parentNode.insertBefore(wrap, input);
  wrap.appendChild(input);

  var button = document.createElement('button');
  button.type = 'button';
  button.className = 'date-btn';
  button.title = 'Ouvrir le calendrier';
  button.setAttribute('aria-label', 'Ouvrir le calendrier');
  button.setAttribute('aria-haspopup', 'dialog');
  button.setAttribute('aria-expanded', 'false');
  button.innerHTML = ICON;
  wrap.appendChild(button);

  var cal = document.createElement('div');
  cal.className = 'cal';
  cal.hidden = true;
  cal.setAttribute('role', 'dialog');
  cal.setAttribute('aria-label', 'Calendrier');
  cal.innerHTML =
    '<div class="cal-head">' +
      '<button type="button" class="cal-nav" data-nav="-1" aria-label="Mois précédent">' + LEFT + '</button>' +
      '<div class="cal-sel"><select class="cal-month" aria-label="Mois"></select><select class="cal-year" aria-label="Année"></select></div>' +
      '<button type="button" class="cal-nav" data-nav="1" aria-label="Mois suivant">' + RIGHT + '</button>' +
    '</div>' +
    '<div class="cal-week"></div><div class="cal-grid"></div>' +
    '<div class="cal-foot"><button type="button" class="cal-link" data-act="today">Aujourd’hui</button>' +
    '<button type="button" class="cal-link cal-link-muted" data-act="clear">Effacer</button></div>';
  wrap.appendChild(cal);

  var monthSel = cal.querySelector('.cal-month');
  var yearSel = cal.querySelector('.cal-year');
  var grid = cal.querySelector('.cal-grid');
  var prevBtn = cal.querySelector('[data-nav="-1"]');
  var nextBtn = cal.querySelector('[data-nav="1"]');

  MONTHS.forEach(function (name, i) { monthSel.appendChild(new Option(name, i)); });
  for (var y = today.getFullYear(); y >= MIN_YEAR; y--) { yearSel.appendChild(new Option(y, y)); }
  cal.querySelector('.cal-week').innerHTML = DAYS.map(function (d) { return '<span>' + d + '</span>'; }).join('');

  var view = { y: today.getFullYear(), m: today.getMonth() };
  var selected = null;

  var render = function () {
    monthSel.value = view.m;
    yearSel.value = view.y;
    prevBtn.disabled = view.y === MIN_YEAR && view.m === 0;
    nextBtn.disabled = view.y === today.getFullYear() && view.m === today.getMonth();

    var first = new Date(view.y, view.m, 1);
    var offset = (first.getDay() + 6) % 7;          // semaine commençant le lundi
    var html = '';
    for (var i = 0; i < 42; i++) {
      var d = new Date(view.y, view.m, 1 - offset + i);
      var cls = 'cal-day';
      if (d.getMonth() !== view.m) { cls += ' outside'; }
      if (sameDay(d, today)) { cls += ' today'; }
      if (sameDay(d, selected)) { cls += ' selected'; }
      var disabled = d > today ? ' disabled' : '';
      html += '<button type="button" class="' + cls + '" data-date="' + fmt(d) + '"' + disabled + '>' + d.getDate() + '</button>';
    }
    grid.innerHTML = html;
  };

  var open = function () {
    selected = parse(input.value);
    var base = selected || today;
    view = { y: Math.max(MIN_YEAR, base.getFullYear()), m: base.getMonth() };
    render();
    cal.hidden = false;
    button.setAttribute('aria-expanded', 'true');
  };
  var close = function () { cal.hidden = true; button.setAttribute('aria-expanded', 'false'); };

  var setValue = function (text) {
    input.value = text;
    input.dispatchEvent(new Event('input', { bubbles: true }));   // efface ou recalcule l'erreur éventuelle
    input.dispatchEvent(new Event('change', { bubbles: true }));
  };

  button.addEventListener('click', function () { if (cal.hidden) { open(); } else { close(); } });

  grid.addEventListener('click', function (event) {
    var day = event.target.closest('.cal-day');
    if (!day || day.disabled) { return; }
    setValue(day.getAttribute('data-date'));
    close();
    input.focus();
  });

  cal.addEventListener('click', function (event) {
    var nav = event.target.closest('[data-nav]');
    if (nav && !nav.disabled) {
      var d = new Date(view.y, view.m + parseInt(nav.getAttribute('data-nav'), 10), 1);
      view = { y: d.getFullYear(), m: d.getMonth() };
      render();
      return;
    }
    var act = event.target.closest('[data-act]');
    if (!act) { return; }
    if (act.getAttribute('data-act') === 'today') { setValue(fmt(today)); } else { setValue(''); }
    close();
  });

  var jump = function () {
    var d = new Date(+yearSel.value, +monthSel.value, 1);
    if (d > today) { d = new Date(today.getFullYear(), today.getMonth(), 1); }   // pas de mois futur
    view = { y: d.getFullYear(), m: d.getMonth() };
    render();
  };
  monthSel.addEventListener('change', jump);
  yearSel.addEventListener('change', jump);

  document.addEventListener('mousedown', function (event) { if (!cal.hidden && !wrap.contains(event.target)) { close(); } });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && !cal.hidden) { close(); button.focus(); }
  });
})();
