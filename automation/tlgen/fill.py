"""Page filling: no handout ends on a half-empty page.

Every handout in the main PDF (lesson plan, worksheet, quiz, homework,
rubric, answer key) starts on a new page, so its last page is often only
partly used. This module renders the pack, measures how far down each
handout's last page the content reaches, and picks a spacing value
(the CSS --gap) per handout:

* if a tighter layout saves a whole page, it takes that page count and
  then spaces the content back out as far as that page count allows;
* otherwise it spaces the content out until the last page is well used
  without spilling onto a new page.

Handouts start on their own pages, so each one's spacing can be searched
independently, all in the same renders.
"""
import re
import subprocess
import tempfile
from pathlib import Path

from PIL import Image

from . import render_html, render_pdf

PAGE_MM = 297.0
TOP_MM, BOTTOM_MM = 13.0, 15.0          # @page margins in render_html._css
GOOD = 0.80                              # last page at least this full: leave as it is
MIN_GAP = 0.5
MAX_GAP = {"lesson": 1.6, "worksheet": 1.75, "quiz": 1.75, "homework": 1.9, "rubric": 1.6, "key": 2.8}
BASE_GAP = [1.0, 0.75, 0.55]            # render_html._css, by compact level
DPI = 30


def _measure(pdf: Path):
    """[(handout name or None, fill of the page 0..1)] for every page of the PDF."""
    text = subprocess.run(["pdftotext", "-layout", str(pdf), "-"], capture_output=True, text=True, timeout=180).stdout
    pages_text = text.split("\f")
    with tempfile.TemporaryDirectory() as tmp:
        subprocess.run(["pdftoppm", "-r", str(DPI), "-gray", "-png", str(pdf), f"{tmp}/p"], check=True, capture_output=True, timeout=180)
        files = sorted(Path(tmp).glob("p*.png"), key=lambda f: int(f.stem.split("-")[-1]))
        return _fills(files, pages_text)


def _fills(files, pages_text):
    out, current = [], None
    for i, f in enumerate(files):
        m = re.search(r"@@(\w+)@@", pages_text[i] if i < len(pages_text) else "")
        if m:
            current = m.group(1)
        with Image.open(f) as im:
            g = im.convert("L")
            w, h = g.size
            px = g.load()
            top = int(h * TOP_MM / PAGE_MM)
            bottom = int(h * (PAGE_MM - BOTTOM_MM) / PAGE_MM)
            last = top
            for y in range(top, bottom):
                if sum(1 for x in range(0, w, 2) if px[x, y] < 215) >= 2:
                    last = y
        out.append((current if i else None, (last - top) / max(1, bottom - top)))
    return out


def probe(spec, compact, gaps):
    """{handout: (pages, fill of its last page)} for the given spacing values."""
    with tempfile.TemporaryDirectory() as tmp:
        pdf = render_pdf.html_to_pdf(render_html.main_pack(spec, compact, gaps, marks=True), Path(tmp) / "probe.pdf")
        pages = _measure(pdf)
    result = {}
    for name, fill in pages:
        if name:
            n, _ = result.get(name, (0, 0))
            result[name] = (n + 1, fill)
    return result


def optimize(spec, compact=0, log=print):
    """Spacing per handout so that no last page is left half empty."""
    base = BASE_GAP[compact]
    start = probe(spec, compact, {})
    names = [n for n, (pages, fill) in start.items() if fill < GOOD]
    if not names:
        return {}
    tight = probe(spec, compact, {n: MIN_GAP for n in names})
    plan = {}
    for n in names:
        pages, fill = start[n]
        tight_pages = tight.get(n, (pages, 0))[0]
        if tight_pages < pages and fill < 0.65:
            plan[n] = {"pages": tight_pages, "lo": MIN_GAP, "hi": base}       # save a page, then refill it
        else:
            plan[n] = {"pages": pages, "lo": base, "hi": MAX_GAP.get(n, 1.7)}  # spread out within the same pages
    # Is the top of each range already allowed? Then take it.
    top = probe(spec, compact, {n: p["hi"] for n, p in plan.items()})
    best = {n: p["lo"] for n, p in plan.items()}
    for n, p in plan.items():
        if top.get(n, (99, 0))[0] <= p["pages"]:
            best[n] = p["lo"] = p["hi"]
    for _ in range(5):                                   # bisection, all handouts in the same renders
        open_ = {n: p for n, p in plan.items() if p["hi"] - p["lo"] > 0.04}
        if not open_:
            break
        mids = {n: (p["lo"] + p["hi"]) / 2 for n, p in open_.items()}
        trial = probe(spec, compact, {**best, **mids})
        for n, mid in mids.items():
            if trial.get(n, (99, 0))[0] <= plan[n]["pages"]:
                plan[n]["lo"] = best[n] = mid
            else:
                plan[n]["hi"] = mid
    final = probe(spec, compact, best)
    for n in names:
        log(f"  {n}: {start[n][0]} page(s), last page {start[n][1]:.0%} full → spacing {best[n]:.2f}: "
            f"{final.get(n, (0, 0))[0]} page(s), last page {final.get(n, (0, 0))[1]:.0%} full")
    return best


def report(spec, compact, gaps):
    """{handout: (pages, last-page fill)} of the final layout, for QC."""
    return probe(spec, compact, gaps)
