const glow  = document.getElementById('cursor-glow');
const blob1 = document.querySelector('.blob1');
const blob2 = document.querySelector('.blob2');
const blob3 = document.querySelector('.blob3');

let mouseX = window.innerWidth  / 2;
let mouseY = window.innerHeight / 2;
let glowX  = mouseX;
let glowY  = mouseY;

document.addEventListener('mousemove', e => { mouseX = e.clientX; mouseY = e.clientY; });

function animateMouse() {
  glowX += (mouseX - glowX) * 0.07;
  glowY += (mouseY - glowY) * 0.07;

  if (glow) { glow.style.left = glowX + 'px'; glow.style.top = glowY + 'px'; }

  const cx = window.innerWidth / 2, cy = window.innerHeight / 2;
  const dx = (mouseX - cx) / cx,   dy = (mouseY - cy) / cy;

  if (blob1) blob1.style.transform = `translate(${dx * -38}px, ${dy * -28}px)`;
  if (blob2) blob2.style.transform = `translate(${dx *  24}px, ${dy *  20}px)`;
  if (blob3) blob3.style.transform = `translate(${dx *  16}px, ${dy * -14}px)`;

  requestAnimationFrame(animateMouse);
}
animateMouse();

document.querySelectorAll('.hero-card').forEach(card => {
  const base = card.classList.contains('hc1') ? 'rotate(-6deg)'
             : card.classList.contains('hc2') ? 'rotate(4deg)'
             :                                  'rotate(-2deg)';

  card.addEventListener('mousemove', e => {
    const r  = card.getBoundingClientRect();
    const px = (e.clientX - r.left) / r.width  - 0.5;
    const py = (e.clientY - r.top)  / r.height - 0.5;
    card.style.transform = `${base} rotateY(${px * 18}deg) rotateX(${-py * 14}deg) scale(1.04)`;
  });
  card.addEventListener('mouseleave', () => { card.style.transform = base; });
});
