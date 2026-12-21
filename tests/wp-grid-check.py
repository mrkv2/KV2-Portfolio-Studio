"""Measure the six actual Astra/WordPress cards on desktop, tablet and phone."""
import json
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile

root, manifest = map(Path, sys.argv[1:])
url = json.loads(manifest.read_text())["case"]
script = """
function check(frame) {
  const d = frame.contentDocument;
  const cards = [...d.querySelectorAll('.kv2ps-related-grid .kv2ps-card')];
  const rows = new Map();
  for (const card of cards) {
    const top = Math.round(card.getBoundingClientRect().top);
    rows.set(top, (rows.get(top) || 0) + 1);
  }
  const grid = d.querySelector('.kv2ps-related-grid');
  const css = frame.contentWindow.getComputedStyle(grid);
  document.documentElement.dataset.css = [css.display,css.gridTemplateColumns,grid.offsetWidth,
    ...Array.from(d.styleSheets).map(s => s.href || 'inline').filter(s=>s.includes('kv2')||s.includes('atelier'))].join('|');
  const w = frame.contentWindow.innerWidth;
  document.documentElement.dataset.result = [w,d.documentElement.scrollWidth,...rows.values()].join(',');
}
"""
chrome = shutil.which("google-chrome") or shutil.which("chromium")
with tempfile.TemporaryDirectory() as tmp:
    for width, expected in ((1366,[3,3]), (768,[2,2,2]), (360,[1]*6)):
        (root/"grid-test.html").write_text(f'<meta charset="utf-8"><script>{script}</script><iframe style="border:0" width="{width}" height="900" src="{url}" onload="check(this)"></iframe>')
        cmd = [chrome, "--headless", "--no-sandbox", "--disable-gpu", "--hide-scrollbars",
               "--user-data-dir=" + tmp + "/" + str(width), "--window-size=1440,1000",
               "--virtual-time-budget=2000", "--dump-dom", "http://127.0.0.1:8123/grid-test.html"]
        result = subprocess.run(cmd, check=True, capture_output=True, text=True, timeout=50)
        value = ",".join(map(str, [width,width,*expected]))
        if f'data-result="{value}"' not in result.stdout:
            raise RuntimeError("Unexpected layout: " + result.stdout[:1000])
        print("Verified actual WordPress card rows", width, expected)
