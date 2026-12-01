"""Color variants on white (#ffffff) and dark backgrounds -> tests/out/colors.png (grid, not in git).
Amount "many" only to show more flakes per shot; colors and outline are the real plugin output."""
import json, pathlib, subprocess
from playwright.sync_api import sync_playwright
from PIL import Image, ImageDraw, ImageFont

ROOT = pathlib.Path(__file__).resolve().parent
OUT = ROOT / 'out'; OUT.mkdir(exist_ok=True)
VARIANTS = [
    ('White (default)', {}),
    ('Ice blue', {'color': '#cfe3ff'}),
    ('Lavender', {'color': '#e6dcff'}),
    ('Light site mode', {'light': 1}),
]
BGS = [('#ffffff', '#222'), ('#2a1450', '#eee')]
W, H = 560, 320
shots = []
with sync_playwright() as p:
    b = p.chromium.launch()
    for label, opts in VARIANTS:
        row = []
        for bg, fg in BGS:
            js = subprocess.run(['php', str(ROOT / 'render.php'), json.dumps({'amount': 3, **opts})], capture_output=True, text=True, check=True).stdout
            f = OUT / 'c.html'
            f.write_text(f'<!doctype html><body style="margin:0;background:{bg};color:{fg};font:16px system-ui;padding:16px">Sample text on {bg}{js}</body>')
            pg = b.new_page(viewport={'width': W, 'height': H}, device_scale_factor=2)
            pg.goto(f.as_uri()); pg.wait_for_selector('canvas.pifagor-snow', state='attached', timeout=10000); pg.wait_for_timeout(3000)
            path = OUT / f'color-{len(shots)}-{len(row)}.png'; pg.screenshot(path=str(path)); row.append(path); pg.close()
        shots.append((label, row))
    b.close()

pad = 50
grid = Image.new('RGB', (W * 2 * 2, (H * 2 + pad) * len(shots)), '#f0f0f1')
d = ImageDraw.Draw(grid)
try: font = ImageFont.truetype('/System/Library/Fonts/Helvetica.ttc', 32)
except Exception: font = ImageFont.load_default()
for i, (label, row) in enumerate(shots):
    y = i * (H * 2 + pad)
    d.text((12, y + 8), label, fill='#111', font=font)
    for j, path in enumerate(row):
        grid.paste(Image.open(path), (j * W * 2, y + pad))
grid.save(OUT / 'colors.png')
print(OUT / 'colors.png')
