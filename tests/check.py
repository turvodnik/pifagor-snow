"""Playwright check of the real plugin output (tests/render.php) on local pages.
Light and dark background, 1366 and 390 px, FPS, clicks through the canvas, reduced motion, hide on phones.
Screenshots -> tests/out/ (not in git)."""
import json, pathlib, subprocess
from playwright.sync_api import sync_playwright

ROOT = pathlib.Path(__file__).resolve().parent
OUT = ROOT / 'out'
OUT.mkdir(exist_ok=True)

def page_html(bg, fg, opts=None):
    js = subprocess.run(['php', str(ROOT / 'render.php'), json.dumps(opts or {})], capture_output=True, text=True, check=True).stdout
    body = ''.join(f'<p>Paragraph {i}: lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>' for i in range(30))
    return (f'<!doctype html><html lang="en"><meta name="viewport" content="width=device-width,initial-scale=1">'
            f'<body style="margin:0;padding:2rem;background:{bg};color:{fg};font:18px system-ui">'
            f'<h1>Pifagor Snow test</h1><button id="b" style="font-size:20px;padding:1rem 2rem" onclick="window.hits=(window.hits||0)+1">Click me</button>'
            f'<a id="a" href="#target">Link</a>{body}<p id="target">target</p>{js}</body></html>')

def write(name, html):
    p = OUT / f'{name}.html'
    p.write_text(html)
    return p.as_uri()

FPS = """() => new Promise(r => { let n = 0; const t0 = performance.now();
  function f(t) { n++; if (t - t0 < 2000) requestAnimationFrame(f); else r(Math.round(n * 1000 / (t - t0))); }
  requestAnimationFrame(f); })"""

res = {}
light = write('light', page_html('#f6f1ff', '#222'))
dark = write('dark', page_html('#2a1450', '#eee'))
phone_off = write('phone_off', page_html('#2a1450', '#eee', {'phone': 1}))
many = write('many', page_html('#2a1450', '#eee', {'amount': 3, 'size': 1.5}))
off = write('off', page_html('#2a1450', '#eee', {'on': 0}))

with sync_playwright() as p:
    b = p.chromium.launch()
    for name, url in (('light', light), ('dark', dark), ('many', many)):
        for w, h, mobile in ((1366, 768, False), (390, 844, True)):
            ctx = b.new_context(viewport={'width': w, 'height': h}, device_scale_factor=2 if mobile else 1, is_mobile=mobile, has_touch=mobile)
            pg = ctx.new_page()
            pg.goto(url)
            pg.wait_for_selector('canvas.pifagor-snow', state='attached', timeout=10000)
            pg.wait_for_timeout(2500)
            fps = pg.evaluate(FPS)
            cv = pg.evaluate("""() => { const c = document.querySelector('canvas.pifagor-snow'), s = getComputedStyle(c);
              return {pe: s.pointerEvents, pos: s.position, w: c.width, h: c.height, n: document.querySelectorAll('canvas.pifagor-snow').length}; }""")
            # click through canvas: element at button center must be the button, click must register
            box = pg.locator('#b').bounding_box()
            top = pg.evaluate(f"document.elementFromPoint({box['x'] + 10}, {box['y'] + 10}).id")
            if mobile:
                pg.tap('#b')
            else:
                pg.mouse.click(box['x'] + 10, box['y'] + 10)
            pg.click('#a')
            hits = pg.evaluate('window.hits || 0')
            hashok = pg.evaluate('location.hash')
            pg.screenshot(path=str(OUT / f'{name}-{w}.png'))
            res[f'{name}-{w}'] = dict(fps=fps, canvas=cv, top_element=top, clicks=hits, link=hashok)
            ctx.close()
    # reduced motion, hide on phones, disabled
    ctx = b.new_context(viewport={'width': 1366, 'height': 768}, reduced_motion='reduce')
    pg = ctx.new_page(); pg.goto(dark); pg.wait_for_timeout(5000)
    res['reduced_motion_canvas'] = pg.evaluate("document.querySelectorAll('canvas.pifagor-snow').length"); ctx.close()
    ctx = b.new_context(viewport={'width': 390, 'height': 844}, is_mobile=True, has_touch=True)
    pg = ctx.new_page(); pg.goto(phone_off); pg.wait_for_timeout(5000)
    res['phone_off_390_canvas'] = pg.evaluate("document.querySelectorAll('canvas.pifagor-snow').length"); ctx.close()
    ctx = b.new_context(viewport={'width': 1366, 'height': 768})
    pg = ctx.new_page(); pg.goto(phone_off); pg.wait_for_selector('canvas.pifagor-snow', state='attached', timeout=10000)
    res['phone_off_1366_canvas'] = pg.evaluate("document.querySelectorAll('canvas.pifagor-snow').length")
    pg.goto(off); pg.wait_for_timeout(1000)
    res['disabled_script_tags'] = pg.evaluate("document.querySelectorAll('#pifagor-snow').length")
    # nothing before load: a slow image holds the load event for 3 s, canvas must not appear meanwhile
    slow = write('slow', page_html('#2a1450', '#eee').replace('<h1>', '<img src="https://slow.test/x.png" alt=""><h1>'))
    pg.route('https://slow.test/**', lambda r: (pg.wait_for_timeout(3000), r.fulfill(status=404)))
    pg.goto(slow, wait_until='domcontentloaded'); pg.wait_for_timeout(1500)
    res['canvas_before_load'] = pg.evaluate("document.querySelectorAll('canvas.pifagor-snow').length")
    pg.wait_for_selector('canvas.pifagor-snow', state='attached', timeout=15000)
    res['canvas_after_load'] = pg.evaluate("document.querySelectorAll('canvas.pifagor-snow').length")
    ctx.close()
    b.close()

print(json.dumps(res, indent=1))
