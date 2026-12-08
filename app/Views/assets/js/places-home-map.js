(function () {
  'use strict';
  var el = document.getElementById('pl-home-map');
  if (!el) { return; }

  var off = function (text) {
    el.classList.add('pl-map-off');
    el.textContent = text;
  };
  if (typeof L === 'undefined') { off('La carte n’a pas pu se charger (connexion Internet requise).'); return; }

  var markers = [];
  try { markers = JSON.parse(el.getAttribute('data-markers') || '[]'); } catch (e) { markers = []; }

  var map = L.map(el, { scrollWheelZoom: false }).setView([36.8065, 10.1815], 12);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'
  }).addTo(map);

  var line = function (text, cls) {
    var d = document.createElement('div');
    if (cls) { d.className = cls; }
    d.textContent = text;
    return d;
  };

  var points = [];
  markers.forEach(function (d) {
    if (!isFinite(d.lat) || !isFinite(d.lng)) { return; }
    var label = document.createElement('span');
    label.textContent = d.prix;
    var w = Math.max(58, String(d.prix).length * 9 + 24);
    var icon = L.divIcon({ className: 'pl-pin' + (d.best ? ' is-best' : ''), html: label, iconSize: [w, 28], iconAnchor: [w / 2, 35], popupAnchor: [0, -34] });
    var m = L.marker([d.lat, d.lng], { icon: icon, title: d.nom + ' - ' + d.prix + ' par heure', keyboard: true }).addTo(map);

    var box = document.createElement('div');
    box.className = 'pl-popup';
    var t = document.createElement('strong');
    t.textContent = d.nom;
    box.appendChild(t);
    box.appendChild(line([d.type, d.quartier].join(' · '), 'pl-muted'));
    box.appendChild(line(d.prix + ' / h · ' + d.libres + (d.libres > 1 ? ' places' : ' place') + (d.garde ? ' · Gardé' : ''), 'pl-facts'));
    var a = document.createElement('a');
    a.className = 'btn btn-primary btn-sm';
    a.href = d.url;
    a.textContent = 'Choisir ma place';
    box.appendChild(a);
    m.bindPopup(box, { minWidth: 190 });
    points.push([d.lat, d.lng]);
  });

  if (points.length) { map.fitBounds(points, { padding: [48, 48], maxZoom: 15 }); }
  else {
    var note = document.createElement('div');
    note.className = 'pl-note';
    note.style.cssText = 'position:absolute;z-index:500;left:12px;right:12px;top:12px';
    note.textContent = el.getAttribute('data-empty') || '';
    el.appendChild(note);
  }
  setTimeout(function () { map.invalidateSize(); }, 200);
})();
