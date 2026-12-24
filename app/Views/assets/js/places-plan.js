(function () {
  'use strict';

  var root = document.getElementById('pl-editor');
  if (!root) { return; }

  var MAX = parseInt(root.getAttribute('data-max'), 10) || 20;
  var MAX_PLACES = parseInt(root.getAttribute('data-max-places'), 10) || 200;
  var SPOTS = 'spemx';
  var SHORT = { p: 'PMR', e: 'EV', m: 'Moto', x: 'HS', E: 'IN', S: 'OUT' };
  var TYPES = ['standard', 'pmr', 'electrique', 'moto'];

  var plan = { rows: 4, cols: 8, grid: [], labels: [] };
  try { plan = JSON.parse(root.getAttribute('data-plan')); } catch (e) {  }
  var grid = plan.grid.map(function (line) { return line.split(''); });
  var labels = plan.labels.slice();

  var names = grid.map(function (line, r) {
    return line.map(function (c, k) { return (plan.names && plan.names[r] && plan.names[r][k]) || ''; });
  });
  var tool = 's';

  var gridEl = document.getElementById('pl-grid');
  var errorEl = document.getElementById('plan-error');
  var form = document.getElementById('pl-form-plan');
  var rowsInput = document.getElementById('plan-rows');
  var colsInput = document.getElementById('plan-cols');

  function showError(message) {
    errorEl.textContent = message || '';
    errorEl.hidden = !message;
  }

  function numbers() {
    var counters = {};
    return grid.map(function (line, r) {
      var prefix = (labels[r] || '').toUpperCase();
      return line.map(function (code, k) {
        if (SPOTS.indexOf(code) === -1) { return ''; }
        if (names[r][k]) { return names[r][k]; }
        counters[prefix] = (counters[prefix] || 0) + 1;
        return prefix + counters[prefix];
      });
    });
  }

  function counts() {
    var c = { places: 0, E: 0, S: 0 };
    grid.forEach(function (line) {
      line.forEach(function (code) {
        if (SPOTS.indexOf(code) !== -1) { c.places++; } else if (code === 'E' || code === 'S') { c[code]++; }
      });
    });
    return c;
  }

  function paintCell(btn, code, numero) {
    btn.setAttribute('data-c', code);
    btn.textContent = '';
    if (SPOTS.indexOf(code) !== -1) {
      var n = document.createElement('span');
      n.textContent = numero;
      btn.appendChild(n);
      if (SHORT[code]) { var s = document.createElement('small'); s.textContent = SHORT[code]; btn.appendChild(s); }
    } else if (SHORT[code]) {
      var t = document.createElement('small');
      t.textContent = SHORT[code];
      btn.appendChild(t);
    }
    btn.setAttribute('aria-label', 'Ligne ' + (parseInt(btn.getAttribute('data-r'), 10) + 1) + ', colonne ' + (parseInt(btn.getAttribute('data-k'), 10) + 1) + ' : ' + label(code, numero));
  }

  function label(code, numero) {
    return { '.': 'vide', a: 'allée', E: 'entrée', S: 'sortie', s: 'place ' + numero, p: 'place PMR ' + numero, e: 'borne électrique ' + numero, m: 'place moto ' + numero, x: 'place hors service ' + numero }[code];
  }

  function refresh() {
    var nums = numbers();
    Array.prototype.forEach.call(gridEl.querySelectorAll('.pl-gc'), function (btn) {
      var r = parseInt(btn.getAttribute('data-r'), 10);
      var k = parseInt(btn.getAttribute('data-k'), 10);
      paintCell(btn, grid[r][k], nums[r][k]);
    });
    var c = counts();
    Array.prototype.forEach.call(root.querySelectorAll('[data-count]'), function (el) {
      el.textContent = String(c[el.getAttribute('data-count')]);
    });
  }

  function build() {
    gridEl.textContent = '';
    grid.forEach(function (line, r) {
      var row = document.createElement('div');
      row.className = 'pl-grid-row';

      var input = document.createElement('input');
      input.type = 'text';
      input.className = 'pl-grid-label';
      input.value = labels[r] || '';
      input.placeholder = '—';
      input.setAttribute('aria-label', 'Préfixe de la rangée ' + (r + 1));
      input.addEventListener('input', function () {
        var clean = input.value.replace(/[^A-Za-z0-9\-]/g, '').slice(0, 5).toUpperCase();
        if (clean !== input.value) { input.value = clean; }
        labels[r] = clean;
        refresh();
      });
      row.appendChild(input);

      line.forEach(function (code, k) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pl-gc';
        btn.setAttribute('data-r', String(r));
        btn.setAttribute('data-k', String(k));
        row.appendChild(btn);
      });
      gridEl.appendChild(row);
    });
    refresh();
  }

  var painting = false;
  function apply(btn) {
    if (!btn || !btn.classList.contains('pl-gc')) { return; }
    var r = parseInt(btn.getAttribute('data-r'), 10);
    var k = parseInt(btn.getAttribute('data-k'), 10);
    if (tool === 'N') { return; }
    if (grid[r][k] === tool) { return; }
    grid[r][k] = tool;
    if (SPOTS.indexOf(tool) === -1) { names[r][k] = ''; }
    refresh();
    showError('');
  }

  var editor = null;
  function closeEditor(save) {
    if (!editor) { return; }
    var ed = editor;
    editor = null;
    if (save) {
      var v = ed.input.value.trim().toUpperCase();
      if (v !== '' && !/^[A-Z0-9\-]{1,8}$/.test(v)) {
        showError('Nom de place invalide : 8 caractères maximum (lettres, chiffres, tiret).');
      } else {
        names[ed.r][ed.k] = v;
        showError('');
      }
    }
    if (ed.input.parentNode) { ed.input.parentNode.removeChild(ed.input); }
    refresh();
  }
  function openEditor(btn) {
    closeEditor(true);
    var r = parseInt(btn.getAttribute('data-r'), 10);
    var k = parseInt(btn.getAttribute('data-k'), 10);
    if (SPOTS.indexOf(grid[r][k]) === -1) { showError('Cliquez sur une place (pas sur une case vide, une entrée ou une sortie) pour la nommer.'); return; }
    var input = document.createElement('input');
    input.type = 'text';
    input.className = 'pl-name-edit';
    input.maxLength = 8;
    input.value = numbers()[r][k];
    input.setAttribute('aria-label', 'Nom de la place (ligne ' + (r + 1) + ', colonne ' + (k + 1) + ')');
    var board = gridEl.parentNode;
    var br = board.getBoundingClientRect();
    var cr = btn.getBoundingClientRect();
    input.style.left = (cr.left - br.left + board.scrollLeft - 6) + 'px';
    input.style.top = (cr.top - br.top + board.scrollTop + 4) + 'px';
    board.style.position = 'relative';
    board.appendChild(input);
    editor = { input: input, r: r, k: k };
    input.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter') { ev.preventDefault(); closeEditor(true); }
      else if (ev.key === 'Escape') { ev.preventDefault(); closeEditor(false); }
    });
    input.addEventListener('blur', function () { closeEditor(true); });
    input.focus();
    input.select();
  }

  gridEl.addEventListener('pointerdown', function (e) {
    var btn = e.target.closest('.pl-gc');
    if (!btn) { return; }
    e.preventDefault();
    if (tool === 'N') { openEditor(btn); return; }
    painting = true;
    apply(btn);
  });
  gridEl.addEventListener('pointermove', function (e) {
    if (!painting) { return; }
    apply(document.elementFromPoint(e.clientX, e.clientY) && document.elementFromPoint(e.clientX, e.clientY).closest('.pl-gc'));
  });
  document.addEventListener('pointerup', function () { painting = false; });
  document.addEventListener('pointercancel', function () { painting = false; });

  gridEl.addEventListener('keydown', function (e) {
    if ((e.key === 'Enter' || e.key === ' ') && e.target.classList.contains('pl-gc')) {
      e.preventDefault();
      if (tool === 'N') { openEditor(e.target); } else { apply(e.target); }
    }
  });

  Array.prototype.forEach.call(root.querySelectorAll('.pl-tool'), function (btn) {
    btn.addEventListener('click', function () {
      tool = btn.getAttribute('data-tool');
      Array.prototype.forEach.call(root.querySelectorAll('.pl-tool'), function (b) { b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
    });
  });

  document.getElementById('plan-resize').addEventListener('click', function () {
    var r = parseInt(rowsInput.value, 10);
    var c = parseInt(colsInput.value, 10);
    if (!(r >= 1 && r <= MAX && c >= 1 && c <= MAX)) {
      showError('La taille doit être comprise entre 1 et ' + MAX + ' lignes et colonnes.');
      return;
    }
    var next = [];
    var nextNames = [];
    for (var i = 0; i < r; i++) {
      var line = [];
      var nline = [];
      for (var j = 0; j < c; j++) {
        line.push((grid[i] && grid[i][j]) || '.');
        nline.push((names[i] && names[i][j]) || '');
      }
      next.push(line);
      nextNames.push(nline);
    }
    grid = next;
    names = nextNames;
    labels = labels.slice(0, r);
    while (labels.length < r) { labels.push(''); }
    showError('');
    build();
  });

  document.getElementById('plan-fill').addEventListener('click', function () {
    grid = grid.map(function (line) { return line.map(function (code) { return code === '.' ? 's' : code; }); });
    refresh();
  });
  document.getElementById('plan-clear').addEventListener('click', function () {
    grid = grid.map(function (line) { return line.map(function () { return '.'; }); });
    names = grid.map(function (line) { return line.map(function () { return ''; }); });
    refresh();
  });

  form.addEventListener('submit', function (e) {
    var c = counts();
    var message = '';
    if (c.places < 1) { message = 'Ajoutez au moins une place sur le plan.'; }
    else if (c.places > MAX_PLACES) { message = 'Un parking ne peut pas dépasser ' + MAX_PLACES + ' places.'; }
    else if (c.E < 1 || c.S < 1) { message = 'Placez au moins une entrée et une sortie sur le plan.'; }

    if (!message) {
      var seen = {};
      numbers().forEach(function (line) {
        line.forEach(function (n) {
          if (!n) { return; }
          if (seen[n] && !message) { message = 'Deux places portent le même nom (« ' + n + ' ») : donnez-leur des noms différents.'; }
          seen[n] = true;
        });
      });
    }

    var tarifs = {};
    TYPES.forEach(function (t) {
      var input = root.querySelector('[data-tarif="' + t + '"]');
      var v = input ? input.value.trim().replace(',', '.') : '';
      if (!message && v !== '' && !(/^\d+(\.\d{1,2})?$/.test(v) && parseFloat(v) >= 0.1 && parseFloat(v) <= 100)) {
        message = 'Tarif invalide : un nombre entre 0,1 et 100 DT, ou vide pour le tarif du parking.';
        input.focus();
      }
      tarifs[t] = v;
    });

    if (message) { e.preventDefault(); showError(message); return; }
    document.getElementById('plan-json').value = JSON.stringify({
      rows: grid.length, cols: grid[0].length,
      grid: grid.map(function (line) { return line.join(''); }),
      labels: labels, names: names, tarifs: tarifs
    });
  });

  build();
})();
