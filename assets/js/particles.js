<<<<<<< HEAD
=======
/* ============================================================
   particles.js — Canvas empreintes de pattes + traînée souris
   Symfony : public/js/particles.js
   ============================================================ */

>>>>>>> 8257fce0ddeb0bb0e67132eb90c7e324626c5034
const canvas = document.getElementById('hero-canvas');
const ctx    = canvas.getContext('2d');
const COLORS = ['#E8723A', '#4A7C59', '#D4956A', '#7CB99A', '#F5A67A'];

function resizeCanvas() { canvas.width = window.innerWidth; canvas.height = window.innerHeight; }
resizeCanvas();
window.addEventListener('resize', resizeCanvas);

let mx = window.innerWidth / 2, my = window.innerHeight / 2;
document.addEventListener('mousemove', e => { mx = e.clientX; my = e.clientY; });

function drawPaw(x, y, s, alpha, color) {
  ctx.save();
  ctx.globalAlpha = alpha;
  ctx.fillStyle   = color;
  ctx.beginPath();
  ctx.ellipse(x, y, s * .7, s * .55, 0, 0, Math.PI * 2);
  ctx.fill();
  [[-s*.6,-s*.75],[0,-s*.95],[s*.6,-s*.75],[s*.9,-s*.3]].forEach(([tx,ty]) => {
    ctx.beginPath();
    ctx.ellipse(x+tx, y+ty, s*.32, s*.28, 0, 0, Math.PI*2);
    ctx.fill();
  });
  ctx.restore();
}

class Particle {
  constructor(fromMouse = false) { this.reset(fromMouse); }
  reset(fromMouse = false) {
    if (fromMouse && mx) { this.x = mx+(Math.random()-.5)*60; this.y = my+(Math.random()-.5)*60; }
    else { this.x = Math.random()*canvas.width; this.y = Math.random()*canvas.height; }
    this.size        = 4 + Math.random() * 10;
    this.alpha       = 0;
    this.targetAlpha = .05 + Math.random() * .12;
    this.color       = COLORS[Math.floor(Math.random()*COLORS.length)];
    this.vx          = (Math.random()-.5)*.4;
    this.vy          = -.2 - Math.random()*.5;
    this.life        = 0;
    this.maxLife     = 120 + Math.random()*180;
    this.angle       = Math.random()*Math.PI*2;
    this.spin        = (Math.random()-.5)*.02;
  }
  update() {
    this.life++;
    this.angle += this.spin;
    const p = this.life / this.maxLife;
    if      (p < .2) this.alpha = (p/.2)*this.targetAlpha;
    else if (p > .7) this.alpha = ((1-p)/.3)*this.targetAlpha;
    else             this.alpha = this.targetAlpha;
    this.x += this.vx; this.y += this.vy; this.size *= .999;
    if (this.life >= this.maxLife) this.reset(false);
  }
  draw() {
    ctx.save();
    ctx.translate(this.x, this.y);
    ctx.rotate(this.angle);
    drawPaw(0, 0, this.size, this.alpha, this.color);
    ctx.restore();
  }
}

const particles = Array.from({ length: 55 }, () => new Particle(false));
const trail     = Array.from({ length: 20 }, () => { const p = new Particle(false); p.life = p.maxLife; return p; });
let trailIdx = 0;

document.addEventListener('mousemove', () => {
  const p = trail[trailIdx % 20];
  p.x = mx+(Math.random()-.5)*30; p.y = my+(Math.random()-.5)*30;
  p.size = 3+Math.random()*7; p.alpha = 0;
  p.targetAlpha = .08+Math.random()*.14;
  p.life = 0; p.maxLife = 60+Math.random()*80;
  p.vx = (Math.random()-.5)*.6; p.vy = -.3-Math.random()*.4;
  p.color = COLORS[Math.floor(Math.random()*COLORS.length)];
  trailIdx++;
});

function animate() {
  ctx.clearRect(0, 0, canvas.width, canvas.height);
  particles.forEach(p => { p.update(); p.draw(); });
  trail.forEach(p => { if (p.life < p.maxLife) { p.update(); p.draw(); } });
  requestAnimationFrame(animate);
}
animate();
