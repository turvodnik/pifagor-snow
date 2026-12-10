/* Pifagor Snow - snow over the page on one canvas, no libraries.
   PHP replaces the global placeholder PFSNOW_CFG with settings JSON {n, k, s, v, c, h, b, m, t, p}.
     n - max flakes, k - density factor, s - size factor, v - speed factor,
     c - flake color, h - shadow (outline) color rgba, b - shadow blur px, m - react to pointer (1/0), t - extra start delay (ms), p - hide on phones (1/0).
   Zero impact on loading: starts after `load` + requestIdleCallback (fallback setTimeout),
   pointer-events: none, pauses in hidden tabs, skipped with prefers-reduced-motion and Save-Data,
   flake count by screen area with a cap, DPR not above 2. */
(function (o) {
	var w = window, d = document, mm = w.matchMedia;
	if (w.pfSnow) return;
	w.pfSnow = 1;
	if (mm('(prefers-reduced-motion: reduce)').matches) return;
	if (navigator.connection && navigator.connection.saveData) return;
	if (o.p && mm('(max-width: 767px)').matches) return;

	function start() {
		var c = d.createElement('canvas'), x = c.getContext('2d');
		if (!x) return;
		c.setAttribute('aria-hidden', 'true');
		c.className = 'pifagor-snow';
		c.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:2147483000;opacity:0;transition:opacity 2s';
		d.body.appendChild(c);

		var W, H, R, flakes = [], mx = -1e4, my = -1e4, raf = 0, last = 0, coarse = mm('(pointer: coarse)').matches;
		/* Sprites are drawn once with the chosen colors: 3 six-pointed crystals and a soft dot.
		   Each shape is drawn twice: first wider in the outline color (a thin crisp rim plus a soft shadow),
		   then in the flake color on top. The rim is what keeps white flakes visible on white
		   (product photos, light cards); on dark backgrounds it merges with the page. Costs nothing per frame. */
		function sprite(shape) {
			var e = d.createElement('canvas'), q = e.getContext('2d');
			e.width = e.height = 64;
			q.translate(32, 32);
			q.lineCap = q.lineJoin = 'round';
			q.shadowColor = o.h;
			q.shadowBlur = o.b;
			q.strokeStyle = q.fillStyle = o.h;
			shape(q, RIM);
			q.shadowColor = 'transparent';
			q.strokeStyle = q.fillStyle = o.c;
			shape(q, 0);
			return e;
		}
		/* One path per pass, stroked once: overlapping arms do not darken the translucent rim. */
		function crystal(v) {
			return sprite(function (q, r) {
				q.lineWidth = (v === 2 ? 3 : 2.4) + r;
				q.beginPath();
				for (var i = 0; i < 6; i++) {
					q.rotate(1.0472);
					q.moveTo(0, 0); q.lineTo(0, -26);
					if (v === 0) { q.moveTo(0, -10); q.lineTo(-7, -16); q.moveTo(0, -10); q.lineTo(7, -16); q.moveTo(0, -18); q.lineTo(-5, -23); q.moveTo(0, -18); q.lineTo(5, -23); }
					if (v === 1) { q.moveTo(0, -14); q.lineTo(-9, -19); q.moveTo(0, -14); q.lineTo(9, -19); }
					if (v === 2) { q.moveTo(-5, -20); q.lineTo(0, -15); q.lineTo(5, -20); }
				}
				q.stroke();
				q.beginPath(); q.arc(0, 0, (v === 1 ? 4 : 3) + r / 2, 0, 6.2832); q.fill();
			});
		}
		var RIM = 4;
		/* Grains: only the soft shadow, no crisp rim (the circle itself is drawn off the sprite and only
		   its shadow lands here), so small dots read as soft snow, not as rings. */
		var dot = sprite(function (q, r) {
			q.beginPath();
			if (r) { q.shadowBlur = o.b + 5; q.shadowOffsetX = -200; q.arc(200, 0, 15 + r, 0, 6.2832); }
			else { q.shadowOffsetX = 0; q.arc(0, 0, 15, 0, 6.2832); }
			q.fill();
		});
		var cr = [crystal(0), crystal(1), crystal(2)];
		function size() {
			R = Math.min(w.devicePixelRatio || 1, 2);
			W = w.innerWidth; H = w.innerHeight;
			c.width = W * R; c.height = H * R;
			var n = Math.round(Math.min(o.n, W * H * o.k / (coarse ? 16000 : 12000)));
			while (flakes.length < n) flakes.push(make(true));
			flakes.length = n;
		}
		function make(any) {
			var r = Math.random(), big = Math.random() < 0.45, s = big ? 5 + r * r * 9 : 1.2 + r * 2.2;
			return {
				img: big ? cr[Math.floor(Math.random() * 3)] : dot, rot: Math.random() * 6.28, vr: (Math.random() - 0.5) * 0.02 * o.v,
				x: Math.random() * W, y: any ? Math.random() * H : -10,
				s: s * o.s,
				vy: (0.3 + (big ? 0.35 : s * 0.15) + Math.random() * 0.25) * o.v,
				ph: Math.random() * 6.28, sw: 0.3 + Math.random() * 0.6,
				a: big ? 0.45 + Math.random() * 0.35 : 0.5 + Math.random() * 0.4,
				dx: 0, dy: 0
			};
		}
		/* Exactly one frame is ever queued: a hidden tab keeps its pending callback and runs it on return,
		   so scheduling another one on visibilitychange would add a second loop (one more per tab switch). */
		function loop() { if (!raf) raf = w.requestAnimationFrame(tick); }
		function tick(t) {
			raf = 0;
			if (d.hidden) return;
			var dt = last ? Math.min((t - last) / 16.7, 3) : 1;
			last = t;
			x.setTransform(R, 0, 0, R, 0, 0);
			x.clearRect(0, 0, W, H);
			for (var i = 0; i < flakes.length; i++) {
				var f = flakes[i];
				f.ph += 0.01 * dt * o.v;
				var ex = f.x - mx, ey = f.y - my, dist = ex * ex + ey * ey;
				if (dist < 12100) {
					var q = Math.sqrt(dist), k = (1 - q / 110) * 0.9;
					f.dx += ex / (q + 1) * k;
					f.dy += ey / (q + 1) * k * 0.6;
				}
				f.dx *= 0.94; f.dy *= 0.94;
				f.x += (Math.sin(f.ph) * f.sw + f.dx) * dt;
				f.y += (f.vy + f.dy) * dt;
				if (f.y > H + 20 || f.x < -30 || f.x > W + 30) { flakes[i] = make(false); continue; }
				f.rot += f.vr * dt;
				var co = Math.cos(f.rot) * R, si = Math.sin(f.rot) * R;
				x.globalAlpha = f.a;
				x.setTransform(co, si, -si, co, f.x * R, f.y * R);
				x.drawImage(f.img, -f.s, -f.s, f.s * 2, f.s * 2);
			}
			loop();
		}
		function off() { mx = my = -1e4; }
		size();
		w.addEventListener('resize', size, { passive: true });
		if (o.m) {
			w.addEventListener('pointermove', function (e) { mx = e.clientX; my = e.clientY; }, { passive: true });
			w.addEventListener('pointerup', function (e) { if (e.pointerType !== 'mouse') off(); }, { passive: true });
			d.addEventListener('mouseleave', off, { passive: true });
			w.addEventListener('blur', off);
		}
		d.addEventListener('visibilitychange', function () {
			if (d.hidden) { w.cancelAnimationFrame(raf); raf = 0; }
			else { last = 0; loop(); }
		});
		w.requestAnimationFrame(function () { c.style.opacity = '1'; });
		loop();
	}
	function later() {
		setTimeout(function () {
			if (w.requestIdleCallback) w.requestIdleCallback(start, { timeout: 4000 });
			else setTimeout(start, 2500);
		}, o.t);
	}
	if (d.readyState === 'complete') later();
	else w.addEventListener('load', later, { once: true });
})(PFSNOW_CFG);
