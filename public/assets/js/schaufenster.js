// Blendet Abschnitte beim Hereinscrollen sanft ein. Ohne JavaScript oder bei
// "Bewegung reduzieren" ist alles sofort sichtbar.
(function () {
  if (!('IntersectionObserver' in window)) return;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var teile = document.querySelectorAll('.zeig');
  document.documentElement.classList.add('bewegt');
  var waechter = new IntersectionObserver(function (eintraege) {
    eintraege.forEach(function (e) {
      if (e.isIntersecting) { e.target.classList.add('da'); waechter.unobserve(e.target); }
    });
  }, { rootMargin: '0px 0px -8% 0px' });
  teile.forEach(function (t) { waechter.observe(t); });
})();
