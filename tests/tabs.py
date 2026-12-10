"""Tab switching must not add animation loops.
Counts frames drawn per second (clearRect calls on the snow canvas) against the browser's own rAF rate,
before and after 4 hide/show cycles. A browser keeps a hidden tab's pending rAF callback and runs it on return,
so hide+show here happen in one task: the pending frame has not run yet, exactly as after a real tab switch
(headless Chromium does not hide a background tab, so real tab switching cannot be used here)."""
import json, pathlib, subprocess
from playwright.sync_api import sync_playwright

ROOT = pathlib.Path(__file__).resolve().parent
OUT = ROOT / 'out'; OUT.mkdir(exist_ok=True)
js = subprocess.run(['php', str(ROOT / 'render.php'), '{}'], capture_output=True, text=True, check=True).stdout
COUNT = """() => { const p = CanvasRenderingContext2D.prototype, o = p.clearRect; window.draws = 0;
  p.clearRect = function () { if (this.canvas.className === 'pifagor-snow') window.draws++; return o.apply(this, arguments); };
  let h = false; Object.defineProperty(document, 'hidden', { get: () => h, configurable: true });
  window.flip = v => { h = v; document.dispatchEvent(new Event('visibilitychange')); }; }"""
RATE = """() => new Promise(r => { const d0 = window.draws; let n = 0; const t0 = performance.now();
  function f(t) { n++; if (t - t0 < 1500) requestAnimationFrame(f); else r({draws: window.draws - d0, frames: n}); }
  requestAnimationFrame(f); })"""
f = OUT / 'tabs.html'
f.write_text(f'<!doctype html><body style="margin:0;background:#fff">{js}</body>')

res = {}
with sync_playwright() as p:
    b = p.chromium.launch()
    ctx = b.new_context(viewport={'width': 800, 'height': 600})
    pg = ctx.new_page(); pg.add_init_script(f'({COUNT})()')
    pg.goto(f.as_uri()); pg.wait_for_selector('canvas.pifagor-snow', state='attached', timeout=10000); pg.wait_for_timeout(1000)
    res['before'] = pg.evaluate(RATE)
    for _ in range(4):
        pg.evaluate('flip(true); flip(false)')
        pg.wait_for_timeout(100)
    res['after_4_switches'] = pg.evaluate(RATE)
    pg.evaluate('flip(true)'); pg.wait_for_timeout(300)
    res['while_hidden'] = pg.evaluate(RATE)
    pg.evaluate('flip(false)'); pg.wait_for_timeout(300)
    res['shown_again'] = pg.evaluate(RATE)
    ctx.close()
    b.close()

print(json.dumps(res, indent=1))
bad = [k for k in ('before', 'after_4_switches', 'shown_again') if res[k]['draws'] > res[k]['frames'] * 1.1]
if res['while_hidden']['draws'] > 2: bad.append('while_hidden')
print('FAIL: ' + ', '.join(bad) if bad else 'OK: one draw per browser frame')
raise SystemExit(1 if bad else 0)
