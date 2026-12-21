"""Measure the generated WordPress template on desktop and mobile in headless Chrome."""
import os
from pathlib import Path
import shutil
import subprocess
import tempfile

root = Path(__file__).resolve().parents[1]
chrome = shutil.which("google-chrome") or shutil.which("chromium")
if not chrome:
    raise SystemExit("Chrome is required for the responsive layout test.")

checks = """
addEventListener('load', () => {
  const opening = document.querySelector('.kv2ps-opening-grid');
  const workshop = document.querySelector('.kv2ps-workshop');
  const columns = node => getComputedStyle(node).gridTemplateColumns.split(' ').length;
  const slider = opening.querySelector('input[type=range]');
  slider.value = 83;
  slider.dispatchEvent(new Event('input'));
  const position = slider.closest('figure').style.getPropertyValue('--kv2ps-position');
  const specs = document.querySelector('.kv2ps-specs');
  const area = document.querySelector('.kv2ps-project-sections');
  const boxes = [opening, workshop, specs].map(el => el.getBoundingClientRect());
  const expected = innerWidth <= 760 ? 1 : 2;
  const ok = document.documentElement.scrollWidth <= innerWidth + 1 &&
    columns(opening) === expected && columns(workshop) === expected &&
    position === '83%' && specs.clientWidth >= area.clientWidth * .80 &&
    boxes[0].bottom <= boxes[1].top && boxes[1].bottom <= boxes[2].top;
  document.documentElement.dataset.layoutTest = ok ? 'pass' : 'fail';
  document.documentElement.dataset.layoutDetails = [innerWidth, columns(opening), columns(workshop), position, specs.clientWidth].join('/');
});
"""
with tempfile.TemporaryDirectory() as tmp:
    page = Path(tmp) / "project.html"
    subprocess.run(["php", "tests/single-layout-contract.php"], cwd=root, check=True,
                   env={**os.environ, "KV2PS_FIXTURE_OUTPUT": str(page)})
    page.write_text(page.read_text() + "<script>" + checks + "</script>")
    for width in (360, 768, 1366):
        cmd = [chrome, "--headless", "--no-sandbox", "--disable-gpu",
               "--hide-scrollbars", "--window-size=%d,900" % width,
               "--user-data-dir=" + str(Path(tmp) / str(width)), "--dump-dom", page.as_uri()]
        result = subprocess.run(cmd, check=True, capture_output=True, text=True, timeout=35)
        html_tag = result.stdout.split("<html", 1)[-1].split(">", 1)[0]
        if 'data-layout-test="pass"' not in html_tag:
            raise SystemExit(f"Responsive layout failed at {width}px: {html_tag}")
        print(f"Verified the case study at {width}px: {html_tag}")
