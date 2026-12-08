(function () {
  'use strict';
  var form = document.getElementById('pl-form-reservation');
  if (!form) { return; }

  var hours = parseInt(form.getAttribute('data-hours'), 10) || 1;
  var num = form.querySelector('[data-seat-num]');
  var rate = form.querySelector('[data-seat-rate]');
  var total = form.querySelector('[data-seat-total]');
  if (!num) { return; }

  function money(n) {
    return n.toFixed(2).replace(/\.?0+$/, '').replace('.', ',') + ' DT';
  }

  function update() {
    var checked = form.querySelector('.pl-seat-input:checked');
    if (!checked) { num.textContent = '—'; rate.textContent = '—'; total.textContent = '—'; return; }
    var price = parseFloat(checked.getAttribute('data-prix'));
    num.textContent = checked.getAttribute('data-numero');
    rate.textContent = money(price) + ' / h';
    total.textContent = money(price * hours);
  }

  form.addEventListener('change', function (e) {
    if (e.target.classList && e.target.classList.contains('pl-seat-input')) { update(); }
  });
  update();
})();
