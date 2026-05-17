<<<<<<< HEAD
=======
/**
 * Affiche la page demandée et masque les autres.
 * @param {string} id  'home' | 'about' | 'contact'
 */
>>>>>>> 8257fce0ddeb0bb0e67132eb90c7e324626c5034
function showPage(id) {
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  document.getElementById('page-' + id).classList.add('active');

  document.querySelectorAll('.nav-links a').forEach(a => a.classList.remove('active'));
  const navMap = { home: 'nav-home', about: 'nav-about', contact: 'nav-contact' };
  if (navMap[id]) document.getElementById(navMap[id]).classList.add('active');

  window.scrollTo({ top: 0, behavior: 'smooth' });
  setTimeout(observeReveal, 100);
  return false;
}

<<<<<<< HEAD
=======
/**
 * IntersectionObserver sur .reveal — déclenche .visible à l'entrée viewport.
 */
>>>>>>> 8257fce0ddeb0bb0e67132eb90c7e324626c5034
function observeReveal() {
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12 });

  document.querySelectorAll('.reveal:not(.visible)').forEach(el => observer.observe(el));
}

observeReveal();

window.addEventListener('scroll', () => {
  const btn = document.getElementById('scrollTop');
  if (btn) btn.classList.toggle('visible', window.scrollY > 400);

  const nav = document.querySelector('nav');
  if (nav) nav.style.boxShadow = window.scrollY > 40
    ? '0 4px 24px rgba(61,43,31,.08)' : 'none';
});
