/*
 * Happy New Year 2027 greeting.
 * Shows a short fireworks burst with a "Happy New Year 2027" card the first time
 * a visitor opens the site in a browser session. Runs only during January 2027
 * (by the visitor's own calendar); the footer also stops loading this file
 * after January, so nothing needs removing by hand.
 */
(function () {
    'use strict';

    var YEAR = 2027;
    var now = new Date();
    if (now.getFullYear() !== YEAR || now.getMonth() !== 0) return;   // January only

    var SEEN_KEY = 'tl_newyear_' + YEAR;
    try {
        if (sessionStorage.getItem(SEEN_KEY)) return;                 // once per visit
        sessionStorage.setItem(SEEN_KEY, '1');
    } catch (e) { /* storage blocked: still show it */ }

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var COLORS = ['#FBB829', '#F57C2B', '#1FB5A8', '#E8527A', '#7C5CD6', '#2F6FE4', '#2EA45B', '#FFFFFF'];
    var SHOW_MS = 6500;

    var css = ''
        + '.tl-ny{position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;'
        + 'background:radial-gradient(ellipse at center,rgba(23,42,110,.88),rgba(10,18,52,.94));opacity:0;transition:opacity .5s ease;cursor:pointer}'
        + '.tl-ny.is-on{opacity:1}'
        + '.tl-ny canvas{position:absolute;inset:0;width:100%;height:100%}'
        + '.tl-ny-card{position:relative;text-align:center;color:#fff;padding:1.5rem 2rem;max-width:90vw;'
        + 'transform:scale(.7);transition:transform .6s cubic-bezier(.2,1.4,.4,1)}'
        + '.tl-ny.is-on .tl-ny-card{transform:scale(1)}'
        + '.tl-ny-small{font-family:Nunito,system-ui,sans-serif;font-weight:800;letter-spacing:.2em;'
        + 'text-transform:uppercase;font-size:clamp(.9rem,2.6vw,1.2rem);color:#FFF1CC;margin:0}'
        + '.tl-ny-big{font-family:Fredoka,Nunito,system-ui,sans-serif;font-weight:700;line-height:1;margin:.3rem 0;'
        + 'font-size:clamp(2.6rem,11vw,6.5rem);color:#FBB829;text-shadow:0 0 18px rgba(251,184,41,.8),0 4px 0 #EDA412}'
        + '.tl-ny-year{display:block;color:#fff;text-shadow:0 0 22px rgba(255,255,255,.7)}'
        + '.tl-ny-msg{font-family:Nunito,system-ui,sans-serif;font-weight:600;font-size:clamp(1rem,3vw,1.25rem);margin:.6rem 0 0}'
        + '.tl-ny-close{position:absolute;top:12px;right:14px;z-index:2;background:rgba(255,255,255,.15);color:#fff;'
        + 'border:0;border-radius:50%;width:40px;height:40px;font-size:1.5rem;line-height:1;cursor:pointer}'
        + '.tl-ny-close:focus-visible{outline:3px solid #FBB829;outline-offset:2px}';

    function start() {
        var style = document.createElement('style');
        style.textContent = css;
        document.head.appendChild(style);

        var wrap = document.createElement('div');
        wrap.className = 'tl-ny';
        wrap.setAttribute('role', 'dialog');
        wrap.setAttribute('aria-label', 'Happy New Year ' + YEAR);
        wrap.innerHTML = '<canvas aria-hidden="true"></canvas>'
            + '<button type="button" class="tl-ny-close" aria-label="Close">&times;</button>'
            + '<div class="tl-ny-card">'
            + '<p class="tl-ny-small">TeachLuma wishes you a</p>'
            + '<p class="tl-ny-big">Happy New Year <span class="tl-ny-year">' + YEAR + '</span></p>'
            + '<p class="tl-ny-msg">Thank you for teaching with us. Here&rsquo;s to a wonderful year in your classroom! \uD83C\uDF89</p>'
            + '</div>';
        document.body.appendChild(wrap);

        var canvas = wrap.querySelector('canvas');
        var ctx = canvas.getContext('2d');
        var dpr = Math.min(window.devicePixelRatio || 1, 2);
        var W = 0, H = 0, particles = [], rockets = [], running = true, last = 0, launched = 0;

        function size() {
            W = window.innerWidth; H = window.innerHeight;
            canvas.width = W * dpr; canvas.height = H * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        }
        size();
        window.addEventListener('resize', size);

        function rand(a, b) { return a + Math.random() * (b - a); }
        function pick() { return COLORS[Math.floor(Math.random() * COLORS.length)]; }

        function launch() {
            rockets.push({ x: rand(W * 0.15, W * 0.85), y: H, vx: rand(-1, 1), vy: rand(-H / 75, -H / 60) - 4,
                           target: rand(H * 0.15, H * 0.45), color: pick() });
            launched++;
        }

        function burst(x, y, color) {
            var n = W < 600 ? 45 : 80, second = pick();
            for (var i = 0; i < n; i++) {
                var a = (Math.PI * 2 * i) / n, s = rand(1.5, 6);
                particles.push({ x: x, y: y, vx: Math.cos(a) * s, vy: Math.sin(a) * s, life: 1,
                                 decay: rand(0.010, 0.02), color: Math.random() < 0.7 ? color : second });
            }
        }

        function frame(t) {
            if (!running) return;
            var dt = Math.min((t - last) / 16.7 || 1, 3); last = t;
            ctx.globalCompositeOperation = 'destination-out';
            ctx.fillStyle = 'rgba(0,0,0,0.22)';
            ctx.fillRect(0, 0, W, H);
            ctx.globalCompositeOperation = 'lighter';

            for (var i = rockets.length - 1; i >= 0; i--) {
                var r = rockets[i];
                r.x += r.vx * dt; r.y += r.vy * dt; r.vy += 0.12 * dt;
                ctx.fillStyle = r.color;
                ctx.beginPath(); ctx.arc(r.x, r.y, 2.5, 0, Math.PI * 2); ctx.fill();
                if (r.y <= r.target || r.vy >= 0) { burst(r.x, r.y, r.color); rockets.splice(i, 1); }
            }
            for (var j = particles.length - 1; j >= 0; j--) {
                var p = particles[j];
                p.x += p.vx * dt; p.y += p.vy * dt;
                p.vx *= 0.985; p.vy = p.vy * 0.985 + 0.06 * dt;
                p.life -= p.decay * dt;
                if (p.life <= 0) { particles.splice(j, 1); continue; }
                ctx.globalAlpha = p.life;
                ctx.fillStyle = p.color;
                ctx.beginPath(); ctx.arc(p.x, p.y, 2.2, 0, Math.PI * 2); ctx.fill();
            }
            ctx.globalAlpha = 1;
            requestAnimationFrame(frame);
        }

        if (!reduceMotion) {
            launch(); launch();
            var timer = setInterval(function () {
                if (!running || launched > 18) { clearInterval(timer); return; }
                launch(); if (Math.random() < 0.5) launch();
            }, 420);
            requestAnimationFrame(frame);
        }

        requestAnimationFrame(function () { wrap.classList.add('is-on'); });

        var closed = false;
        function close() {
            if (closed) return; closed = true;
            wrap.classList.remove('is-on');
            document.removeEventListener('keydown', onKey);
            setTimeout(function () {
                running = false;
                window.removeEventListener('resize', size);
                wrap.remove(); style.remove();
            }, 550);
        }
        function onKey(e) { if (e.key === 'Escape') close(); }

        wrap.addEventListener('click', close);
        document.addEventListener('keydown', onKey);
        setTimeout(close, SHOW_MS);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
