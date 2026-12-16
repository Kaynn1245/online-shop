/* VOLT Tech Store - main.js (plain JavaScript, no libraries) */
document.addEventListener('DOMContentLoaded', function () {

  /* ---- mobile menu + search bar ---- */
  var navToggle = document.getElementById('navToggle'), navLinks = document.getElementById('navLinks');
  if (navToggle) navToggle.addEventListener('click', function () { navLinks.classList.toggle('open'); });
  var searchToggle = document.getElementById('searchToggle'), searchBar = document.getElementById('searchBar');
  if (searchToggle) searchToggle.addEventListener('click', function () {
    searchBar.classList.toggle('open');
    if (searchBar.classList.contains('open')) searchBar.querySelector('input').focus();
  });

  /* ---- back to top ---- */
  var toTop = document.getElementById('toTop');
  window.addEventListener('scroll', function () { toTop.hidden = window.scrollY < 500; });
  toTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });

  /* ---- toast message ---- */
  var toastEl = document.getElementById('toast'), toastTimer;
  function toast(msg, isError) {
    toastEl.textContent = msg; toastEl.className = 'toast show' + (isError ? ' error' : '');
    clearTimeout(toastTimer); toastTimer = setTimeout(function () { toastEl.className = 'toast'; }, 2600);
  }

  /* ---- hero carousel: fade slides, arrows, dots, autoplay ---- */
  var hero = document.getElementById('heroCarousel');
  if (hero) {
    var slides = hero.querySelectorAll('.hero-slide'), dots = hero.querySelectorAll('.dot'), cur = 0, timer;
    function show(n) {
      cur = (n + slides.length) % slides.length;
      slides.forEach(function (s, i) { s.classList.toggle('active', i === cur); });
      dots.forEach(function (d, i) { d.classList.toggle('active', i === cur); });
    }
    function play() { clearInterval(timer); timer = setInterval(function () { show(cur + 1); }, +hero.dataset.autoplay || 5000); }
    hero.querySelector('.prev').addEventListener('click', function () { show(cur - 1); play(); });
    hero.querySelector('.next').addEventListener('click', function () { show(cur + 1); play(); });
    dots.forEach(function (d, i) { d.addEventListener('click', function () { show(i); play(); }); });
    hero.addEventListener('mouseenter', function () { clearInterval(timer); });
    hero.addEventListener('mouseleave', play);
    play();
  }

  /* ---- middle product slider: arrows scroll one card ---- */
  var slider = document.getElementById('productSlider');
  if (slider) {
    function step() { var item = slider.querySelector('.slide-item'); return item.offsetWidth + 22; }
    document.querySelector('.slider-prev').addEventListener('click', function () { slider.scrollBy({ left: -step(), behavior: 'smooth' }); });
    document.querySelector('.slider-next').addEventListener('click', function () {
      var atEnd = slider.scrollLeft + slider.clientWidth >= slider.scrollWidth - 4;
      if (atEnd) slider.scrollTo({ left: 0, behavior: 'smooth' }); else slider.scrollBy({ left: step(), behavior: 'smooth' });
    });
  }

  /* ---- iPhone storage selection: update price, stock and the hidden variant id ---- */
  function money(n) { return '$' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  document.querySelectorAll('.storage-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var scope = btn.closest('.product-card');
      scope.querySelectorAll('.storage-btn').forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
      var base = parseFloat(btn.dataset.price), disc = parseFloat(scope.dataset.discount) || 0, stock = parseInt(btn.dataset.stock, 10);
      scope.querySelector('.price').textContent = money(Math.round(base * (1 - disc / 100) * 100) / 100);
      var old = scope.querySelector('.old-price'); if (old) old.textContent = money(base);
      var st = scope.querySelector('.stock');
      st.className = 'stock ' + (stock > 0 ? (stock <= 5 ? 'low' : 'in') : 'out');
      st.textContent = stock > 0 ? (stock <= 5 ? 'Only ' + stock + ' left' : 'In stock (' + stock + ')') : 'Out of stock';
      scope.querySelector('.variant-input').value = btn.dataset.variant;
      scope.querySelector('.add-btn').disabled = stock < 1;
    });
  });

  /* ---- add to cart without reloading the page (updates the badge) ---- */
  var badge = document.getElementById('cartBadge');
  document.querySelectorAll('form.ajax-cart').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'fetch' } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          toast(d.message, !d.ok);
          if (d.ok && badge) { badge.textContent = d.count; badge.hidden = d.count < 1; badge.classList.remove('bump'); void badge.offsetWidth; badge.classList.add('bump'); }
        })
        .catch(function () { form.submit(); });   // if anything fails, fall back to a normal form post
    });
  });

  /* ---- products page: highlight the category button for the section on screen ---- */
  var tabs = document.querySelectorAll('.cat-tabs a');
  if (tabs.length && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) tabs.forEach(function (t) { t.classList.toggle('on', t.getAttribute('href') === '#' + en.target.id); });
      });
    }, { rootMargin: '-35% 0px -55% 0px' });
    document.querySelectorAll('.prod-section').forEach(function (s) { io.observe(s); });
  }
});
