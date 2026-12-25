(function () {
  'use strict';

  var TUNIS = [36.8065, 10.1815];
  var OSM = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
  var ATTR = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>';

  function off(el, message) {
    el.classList.add('pl-map-off');
    el.textContent = message;
  }

  var results = document.getElementById('pl-results-map');
  if (results) {
    if (typeof L === 'undefined') {
      off(results, 'La carte n’a pas pu se charger (connexion Internet requise). La liste reste utilisable.');
    } else {
      var markers = [];
      try { markers = JSON.parse(results.getAttribute('data-markers') || '[]'); } catch (e) { markers = []; }
      var uLat = parseFloat(results.getAttribute('data-user-lat'));
      var uLng = parseFloat(results.getAttribute('data-user-lng'));
      var map = L.map(results, { scrollWheelZoom: true }).setView(TUNIS, 12);
      L.tileLayer(OSM, { maxZoom: 19, attribution: ATTR }).addTo(map);

      var cards = {};
      Array.prototype.forEach.call(document.querySelectorAll('.pl-result[data-pid]'), function (li) { cards[li.getAttribute('data-pid')] = li; });
      var pins = {};
      var points = [];

      var line = function (text, cls) {
        var d = document.createElement('div');
        if (cls) { d.className = cls; }
        d.textContent = text;
        return d;
      };
      var popup = function (d) {
        var box = document.createElement('div');
        box.className = 'pl-popup';
        var t = document.createElement('strong');
        t.textContent = d.nom;
        box.appendChild(t);
        box.appendChild(line([d.type, d.quartier].join(' · '), 'pl-muted'));
        var facts = [d.prix + ' / h'];
        if (d.dist) { facts.push('à ' + d.dist); }
        facts.push(d.libres + (d.libres > 1 ? ' places libres' : ' place libre'));
        if (d.garde) { facts.push('Gardé'); }
        box.appendChild(line(facts.join(' · '), 'pl-facts'));
        var a = document.createElement('a');
        a.className = 'btn btn-primary btn-sm';
        a.href = d.url;
        a.textContent = 'Choisir ma place';
        box.appendChild(a);
        return box;
      };
      var setActive = function (id, on) {
        var m = pins[id];
        if (m) {
          var node = m.getElement();
          if (node) { node.classList.toggle('is-active', on); }
          m.setZIndexOffset(on ? 1000 : 0);
        }
        if (cards[id]) { cards[id].classList.toggle('is-active', on); }
      };

      markers.forEach(function (d) {
        if (!isFinite(d.lat) || !isFinite(d.lng)) { return; }
        var label = document.createElement('span');
        label.textContent = d.prix;
        var w = Math.max(58, String(d.prix).length * 9 + 24);
        var icon = L.divIcon({ className: 'pl-pin' + (d.best ? ' is-best' : ''), html: label, iconSize: [w, 28], iconAnchor: [w / 2, 35], popupAnchor: [0, -34] });
        var m = L.marker([d.lat, d.lng], { icon: icon, title: d.nom + ' - ' + d.prix + ' par heure', keyboard: true }).addTo(map);
        m.bindPopup(popup(d), { minWidth: 190 });
        m.on('mouseover', function () { setActive(d.id, true); });
        m.on('mouseout', function () { setActive(d.id, false); });
        m.on('click', function () { if (cards[d.id] && cards[d.id].scrollIntoView) { cards[d.id].scrollIntoView({ block: 'nearest', behavior: 'smooth' }); } });
        pins[d.id] = m;
        points.push([d.lat, d.lng]);
      });

      Object.keys(cards).forEach(function (id) {
        var c = cards[id];
        c.addEventListener('mouseenter', function () { setActive(id, true); });
        c.addEventListener('mouseleave', function () { setActive(id, false); });
        c.addEventListener('click', function (e) {
          if (e.target.closest('a, button') || !pins[id]) { return; }
          map.panTo(pins[id].getLatLng());
          pins[id].openPopup();
        });
      });

      if (isFinite(uLat) && isFinite(uLng)) {
        L.circleMarker([uLat, uLng], { radius: 8, color: '#fff', weight: 3, fillColor: '#3b82f6', fillOpacity: 1 }).addTo(map).bindTooltip('Vous êtes ici');
        points.push([uLat, uLng]);
      }
      if (points.length) { map.fitBounds(points, { padding: [48, 48], maxZoom: 15 }); }
      if (!markers.length) {
        var note = document.createElement('div');
        note.className = 'pl-note';
        note.style.cssText = 'position:absolute;z-index:500;left:12px;right:12px;top:12px';
        note.textContent = results.getAttribute('data-empty') || '';
        results.appendChild(note);
      }
    }
  }

  var el = document.getElementById('pl-picker');
  if (!el) { return; }
  var statusEl = document.getElementById('map-status');
  var say = function (message, isError) {
    if (!statusEl) { return; }
    statusEl.textContent = message || '';
    statusEl.classList.toggle('is-error', !!isError);
  };
  if (typeof L === 'undefined') {
    off(el, 'La carte n’a pas pu se charger (connexion Internet requise). Vous pouvez saisir l’adresse à la main.');
    return;
  }

  var latInput = document.getElementById('latitude');
  var lngInput = document.getElementById('longitude');
  var sLat = parseFloat(el.getAttribute('data-lat'));
  var sLng = parseFloat(el.getAttribute('data-lng'));
  var hasStart = isFinite(sLat) && isFinite(sLng);
  var pmap = L.map(el, { scrollWheelZoom: false }).setView(hasStart ? [sLat, sLng] : TUNIS, hasStart ? 16 : 12);
  L.tileLayer(OSM, { maxZoom: 19, attribution: ATTR }).addTo(pmap);

  var pin = L.divIcon({ className: 'map-pin-icon', html: '<span></span>', iconSize: [30, 40], iconAnchor: [15, 38] });
  var marker = null;
  var place = function (ll) {
    if (!marker) {
      marker = L.marker(ll, { icon: pin, draggable: true }).addTo(pmap);
      marker.on('dragend', function () { pick(marker.getLatLng()); });
    } else { marker.setLatLng(ll); }
  };
  if (hasStart) { place([sLat, sLng]); }

  var fill = function (id, value) {
    if (!value) { return; }
    var f = document.getElementById(id);
    if (f) { f.value = value; f.dispatchEvent(new Event('input', { bubbles: true })); }
  };
  var token = 0;
  var getJson = function (url) {
    return fetch(url, { headers: { 'Accept': 'application/json' } })
      .then(function (r) { if (!r.ok) { throw new Error('http'); } return r.json(); });
  };
  var applyAddress = function (road, suburb, city) {
    fill('adresse', road);
    fill('quartier', suburb);
    fill('ville', city);
  };
  var reverseNominatim = function (ll) {
    return getJson('https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&zoom=18&accept-language=fr&lat='
      + encodeURIComponent(ll.lat) + '&lon=' + encodeURIComponent(ll.lng)).then(function (data) {
      var a = (data && data.address) || {};
      return {
        road: [a.house_number, a.road || a.pedestrian || a.footway].filter(Boolean).join(' ') || (data && data.name) || '',
        suburb: a.suburb || a.neighbourhood || a.quarter || a.city_district || '',
        city: a.city || a.town || a.village || a.municipality || a.state || ''
      };
    });
  };
  var reversePhoton = function (ll) {
    return getJson('https://photon.komoot.io/reverse?lang=fr&lat=' + encodeURIComponent(ll.lat) + '&lon=' + encodeURIComponent(ll.lng)).then(function (data) {
      var f = data && data.features && data.features[0];
      var a = (f && f.properties) || {};
      return {
        road: [a.housenumber, a.street].filter(Boolean).join(' ') || a.name || '',
        suburb: a.district || a.locality || '',
        city: a.city || a.county || a.state || ''
      };
    });
  };
  var reverse = function (ll) {
    var mine = ++token;
    say('Recherche de l’adresse…');
    reverseNominatim(ll).catch(function () { return reversePhoton(ll); })
      .then(function (r) {
        if (mine !== token) { return; }
        applyAddress(r.road, r.suburb, r.city);
        say('Adresse remplie depuis la carte. Vérifiez-la et corrigez-la si besoin.');
      })
      .catch(function () { if (mine === token) { say('Position enregistrée, mais l’adresse n’a pas pu être récupérée : saisissez-la à la main.', true); } });
  };
  var pick = function (ll) {
    place(ll);
    if (latInput) { latInput.value = ll.lat.toFixed(7); }
    if (lngInput) { lngInput.value = ll.lng.toFixed(7); }
    reverse(ll);
  };
  pmap.on('click', function (e) { pick(e.latlng); });

  var input = document.getElementById('map-search');
  var btn = document.getElementById('map-search-btn');
  var search = function () {
    var q = input ? input.value.trim() : '';
    if (q.length < 3) { say('Tapez au moins 3 caractères pour rechercher une adresse.', true); return; }
    say('Recherche…');
    var viaNominatim = getJson('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=tn&accept-language=fr&q=' + encodeURIComponent(q))
      .then(function (list) { return list && list.length ? L.latLng(parseFloat(list[0].lat), parseFloat(list[0].lon)) : null; });
    var viaPhoton = function () {
      return getJson('https://photon.komoot.io/api/?lang=fr&limit=1&bbox=7.5,30.2,11.6,37.6&q=' + encodeURIComponent(q))
        .then(function (data) {
          var f = data && data.features && data.features[0];
          return f ? L.latLng(f.geometry.coordinates[1], f.geometry.coordinates[0]) : null;
        });
    };
    viaNominatim.catch(viaPhoton)
      .then(function (ll) {
        if (!ll) { say('Adresse introuvable en Tunisie. Essayez un autre nom ou cliquez sur la carte.', true); return; }
        pmap.setView(ll, 17);
        pick(ll);
      })
      .catch(function () { say('Recherche indisponible (service de recherche injoignable). Cliquez directement sur la carte.', true); });
  };
  if (btn) { btn.addEventListener('click', search); }
  if (input) { input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); search(); } }); }

  var locate = document.getElementById('map-locate');
  if (locate) {
    locate.addEventListener('click', function () {
      if (!navigator.geolocation) { say('Géolocalisation indisponible sur cet appareil.', true); return; }
      say('Recherche de votre position…');
      navigator.geolocation.getCurrentPosition(function (pos) {
        var ll = L.latLng(pos.coords.latitude, pos.coords.longitude);
        pmap.setView(ll, 17);
        pick(ll);
      }, function () { say('Position refusée ou indisponible. Cliquez sur la carte pour choisir l’emplacement.', true); }, { enableHighAccuracy: true, timeout: 10000 });
    });
  }
})();
