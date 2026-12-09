"""HTML for the printable PDFs and the cover cards (rendered by Chromium).

Layout follows the TeachLuma brand: Fredoka headings, Nunito body, navy +
gold, with the subject colour (ESL blue, Math orange, Science green).
`compact` (0–2) tightens spacing/type; fixes.py raises it when a pack runs
over its page budget.
"""
import base64
import re
from functools import lru_cache
from html import escape
from pathlib import Path

from . import config, diagrams, icons, illustrations, mathgen, spec as S, vector_emoji


def _font_css():
    rules = []
    for fam, weight, name in (("Fredoka", 600, "fredoka-latin-600-normal"), ("Fredoka", 700, "fredoka-latin-700-normal"),
                              ("Nunito", 400, "nunito-latin-400-normal"), ("Nunito", 600, "nunito-latin-600-normal"),
                              ("Nunito", 700, "nunito-latin-700-normal"), ("Nunito", 800, "nunito-latin-800-normal")):
        rules.append(f"@font-face{{font-family:'{fam}';font-weight:{weight};src:url('{(config.FONT_DIR / (name + '.woff2')).as_uri()}') format('woff2');}}")
    return "".join(rules)


def _css(subject, compact=0, footer=""):
    c = config.SUBJECT_COLORS[subject]
    b = config.BRAND
    # A CSS string, not HTML: escape backslashes and quotes only (an apostrophe must stay as is).
    css_footer = footer.replace("\\", "\\\\").replace('"', '\\"').replace("<", "\\3c ")
    base = [11.5, 10.8, 10.2][compact]
    gap = [1.0, 0.75, 0.55][compact]
    pal = config.PALETTE
    return f"""
{_font_css()}
:root{{--main:{c['main']};--ink:{c['ink']};--soft:{c['soft']};--navy:{b['navy']};--gold:{b['gold']};--head:{pal['heading']};
  --text:{pal['text']};--muted:{pal['muted']};--line:{pal['line']};--stripe:{pal['stripe']};
  --tip:{pal['tip']};--tip-soft:{pal['tip_soft']};--tip-ink:{pal['tip_ink']};--note:{pal['note']};--note-soft:{pal['note_soft']};--note-ink:{pal['note_ink']};--gap:{gap};}}
@page{{size:A4;margin:13mm 13mm 15mm 13mm;
  @bottom-left{{content:"{css_footer}";font:600 8pt Nunito;color:#8A93A8;}}
  @bottom-right{{content:"Page " counter(page) " of " counter(pages);font:600 8pt Nunito;color:#8A93A8;}}}}
@page cover{{margin:0;@bottom-left{{content:none}}@bottom-right{{content:none}}}}
*{{box-sizing:border-box}}
html,body{{margin:0;padding:0}}
body{{font-family:Nunito,Arial,sans-serif;font-size:{base}pt;color:var(--text);line-height:1.38;-webkit-print-color-adjust:exact;print-color-adjust:exact;font-variant-numeric:lining-nums}}
h1,h2,h3{{font-family:Fredoka,Nunito,sans-serif;color:var(--head);margin:0;font-weight:700;letter-spacing:-.005em}}
p{{margin:0 0 calc(2.5mm*var(--gap))}}
.emoji{{font-family:'Noto Color Emoji';line-height:1}}
.emoji img.pic{{height:1.15em;width:auto;vertical-align:-0.2em}}
.emoji img.pic{{max-width:2.4em;object-fit:contain}}
.card .emoji img.pic{{height:1.5em}}
.cover .art img.pic{{height:1em;margin:0 2mm}}
/* Vector emoji (vector_emoji.py): sized like the colour-font glyph they replace, everywhere. */
img.pic.vec{{height:1.08em!important;width:auto!important;max-width:none!important;vertical-align:-0.17em}}
.opt .emoji{{font-size:22pt;vertical-align:middle}}

.emoji.big{{font-size:1.9em;vertical-align:-0.25em;margin-right:1.5mm}}
.page{{break-before:page}}
.page:first-child{{break-before:auto}}
.cover{{page:cover;height:297mm;width:210mm;position:relative;overflow:hidden;background:#FFF8EC}}
.cover .band{{background:var(--navy);color:#fff;padding:22mm 18mm 16mm;position:relative}}
.cover .band:after{{content:"";position:absolute;left:0;right:0;bottom:-14mm;height:28mm;background:var(--navy);border-radius:0 0 50% 50%/0 0 100% 100%}}
.cover .logo{{height:12mm;margin-bottom:12mm}}
.cover h1{{color:#fff;font-size:30pt;line-height:1.1;position:relative;z-index:1}}
.cover .sub{{color:var(--gold);font:700 13pt Nunito;margin-top:4mm;position:relative;z-index:1}}
.badges{{display:flex;gap:3mm;flex-wrap:wrap;margin-top:6mm;position:relative;z-index:1}}
.badge{{display:inline-block;border-radius:20px;padding:1.6mm 4.5mm;font:800 9.5pt Nunito;background:#fff;color:var(--navy)}}
.badge.subj{{background:var(--ink);color:#fff}}
.badge.pro{{background:var(--gold);color:var(--navy)}}
.badge.free{{background:#1FB5A8;color:#fff}}
.cover .art{{text-align:center;margin:26mm 0 8mm;font-size:54pt;letter-spacing:6mm}}
.cover .inside{{margin:0 18mm;background:#fff;border-radius:6mm;padding:7mm 9mm;border:2px solid var(--soft)}}
.cover .inside h3{{font-size:14pt;margin-bottom:3mm}}
.cover .inside ul{{margin:0;padding-left:5mm;columns:2;column-gap:10mm}}
.cover .inside li{{margin:1mm 0;font-weight:600}}
.cover .foot{{position:absolute;bottom:12mm;left:18mm;right:18mm;display:flex;justify-content:space-between;font:700 10pt Nunito;color:var(--muted)}}
.head{{display:flex;justify-content:space-between;align-items:flex-end;padding-bottom:2mm;margin-bottom:calc(5mm*var(--gap));
  border-bottom:1.2mm solid var(--soft);box-shadow:inset 0 -.6mm 0 var(--main)}}
.head .kicker{{font:800 8.5pt Nunito;letter-spacing:.09em;text-transform:uppercase;color:var(--ink);display:flex;align-items:center;gap:1.6mm;height:3.4mm}}
.head .kicker svg{{width:3.4mm;height:3.4mm;flex:none}}
.head>div{{flex:1;padding-right:6mm}}
.head h2{{font-size:19pt;line-height:1.12}}
.head img{{height:8mm;flex:none}}
.namebar{{display:flex;gap:6mm;margin:0 0 calc(5mm*var(--gap));font-weight:700}}
.namebar span{{flex:1;border-bottom:1.5px solid #A9ADB5;padding-bottom:1mm;color:var(--head)}}
.namebar span.short{{flex:0 0 45mm}}
.grid{{display:grid;grid-template-columns:repeat(4,1fr);gap:3mm;margin-bottom:calc(5mm*var(--gap))}}
.grid div{{background:var(--soft);border-radius:3mm;padding:2.5mm 3mm;border-top:1mm solid var(--main)}}
.grid b{{display:block;font-size:7.8pt;text-transform:uppercase;color:var(--ink);letter-spacing:.07em;margin-bottom:.4mm}}
.sect,.blk{{break-inside:avoid}}
.sect.long{{break-inside:auto}}
.lp{{font-size:.9em}}
.lp table.t td{{padding-top:calc(1.6mm*var(--gap));padding-bottom:calc(1.6mm*var(--gap))}}
h3.sec{{break-after:avoid;font-size:13pt;margin:calc(5mm*var(--gap)) 0 calc(2mm*var(--gap));display:flex;align-items:center;gap:2.5mm}}
h3.sec .num{{background:var(--ink);color:#fff;border-radius:2.2mm;width:7.5mm;height:7.5mm;display:inline-flex;align-items:center;justify-content:center;font-size:11pt;flex:none}}
.instr{{color:var(--muted);font-weight:700;margin:0 0 calc(3mm*var(--gap))}}
ul.tight,ol.tight{{margin:0 0 calc(3mm*var(--gap));padding-left:6mm}}
ul.tight li,ol.tight li{{margin:calc(1mm*var(--gap)) 0}}
table{{border-collapse:collapse;width:100%}}
table.t th{{background:var(--head);color:#fff;font:700 9.5pt Nunito;text-align:left;padding:2mm 3mm;letter-spacing:.02em}}
table.t th:first-child{{border-radius:2mm 0 0 0}}table.t th:last-child{{border-radius:0 2mm 0 0}}
table.t td{{border-bottom:1px solid var(--line);padding:calc(2.2mm*var(--gap)) 3mm;vertical-align:top}}
table.t tr:nth-child(even) td{{background:var(--stripe)}}
table.t td.min{{white-space:nowrap;font-weight:800;color:var(--ink)}}
.item{{break-inside:avoid}}
.bank{{border:1.6px dashed var(--main);border-radius:3mm;padding:2.5mm 4mm;margin:0 0 calc(4mm*var(--gap));display:flex;flex-wrap:wrap;gap:2mm 7mm;font-weight:800;color:var(--ink);background:#fff}}
.bank b{{color:var(--muted);font-weight:800;margin-right:2mm}}
.line{{display:inline-block;min-width:32mm;border-bottom:1.5px solid #7A7F88;height:1.1em;vertical-align:baseline}}
.wline{{border-bottom:1.2px solid #C9C6C0;height:calc(9mm*var(--gap) + 2mm)}}
ol.items{{margin:0;padding-left:7mm}}
ol.items>li{{margin:0 0 calc(3.2mm*var(--gap));break-inside:avoid}}
.opts{{display:flex;gap:1.2mm 10mm;flex-wrap:wrap;margin-top:1.3mm;padding-left:1mm}}
.opts.stack{{display:block}}
.opts.stack .opt{{display:block;margin:0 0 1.1mm;padding-left:6mm;text-indent:-6mm}}
.opt .l{{font-weight:800;color:var(--ink);margin-right:1.4mm}}
.match{{display:grid;grid-template-columns:1fr 18mm 1fr;row-gap:calc(3.5mm*var(--gap));align-items:center}}
.match .l,.match .r{{border:1.5px solid var(--line);border-radius:3mm;padding:2mm 3mm;font-weight:700;display:flex;align-items:center;gap:3mm}}
.match .dot{{text-align:center;color:#A9ADB5;font-weight:800}}
.match .emoji{{font-size:20pt}}
.cards{{display:grid;grid-template-columns:repeat(4,1fr);gap:4mm}}
.card{{border:1.5px solid var(--line);border-radius:3mm;padding:3mm;text-align:center;break-inside:avoid}}
.card .emoji{{font-size:30pt;display:block;margin:1mm 0 3mm}}
.seq td{{padding:2mm 3mm;border:1.5px solid var(--line)}}
.seq td.box{{width:14mm;text-align:center;font-weight:800;color:#C9C6C0}}
.sort th{{background:var(--soft);color:var(--ink);font:800 10.5pt Nunito;padding:2mm;border:1.5px solid var(--line)}}
.sort td{{border:1.5px solid var(--line);height:calc(9mm*var(--gap) + 2mm)}}
.draw{{border:1.5px solid var(--line);border-radius:3mm;height:calc(48mm*var(--gap) + 10mm);margin:2mm 0}}
.mathgrid{{display:grid;grid-template-columns:1fr 1fr;gap:calc(5mm*var(--gap)) 8mm}}
.mathgrid.cols3{{grid-template-columns:1fr 1fr 1fr}}
.mq{{display:flex;gap:2.5mm;align-items:flex-start;width:100%;break-inside:avoid;font-size:1.06em;font-weight:700}}
.mq .n{{color:var(--main);font-weight:800;min-width:6mm}}
.passage{{border:1.5px solid var(--line);border-left:1.2mm solid var(--main);background:#FFFEFC;border-radius:3mm;padding:3mm 5mm;margin:0 0 calc(4mm*var(--gap));font-size:12pt;line-height:1.55;break-inside:avoid}}
.passage p{{margin:0 0 2mm}}
.passage .pt{{font:700 13pt Fredoka;color:var(--head);text-align:center;margin-bottom:2mm}}
.picto{{border:1.5px solid var(--line);border-radius:3mm;padding:3mm 4mm;margin:0 0 calc(4mm*var(--gap));break-inside:avoid}}
.picto .pt{{font:700 13pt Fredoka;color:var(--head);text-align:center;margin-bottom:2mm}}
.picto table td{{border-bottom:1px solid var(--line);padding:1.5mm 2mm}}
.picto td.pl{{width:44mm;font-weight:800;white-space:nowrap}}
.picto td.pl .emoji{{font-size:15pt}}
.picto td.pi .emoji{{font-size:19pt;margin-right:2.5mm}}
.picto .pk{{font-size:9pt;color:var(--muted);text-align:right;margin-top:1.5mm}}
.objs{{display:grid;grid-template-columns:repeat(5,9mm);gap:1.5mm 1mm;margin-top:2mm}}
.objs .emoji{{font-size:17pt;text-align:center}}
.cmp{{display:inline-block;width:9mm;height:9mm;border:2px solid var(--head);border-radius:50%;vertical-align:middle;margin:0 2.5mm}}
u.dig{{text-decoration:underline 2px var(--main);text-underline-offset:3px;color:var(--ink)}}
.mq svg{{display:block;margin-top:1.5mm}}
.mq .mqd{{display:flex;gap:3mm;align-items:flex-start;justify-content:space-between;width:100%}}
.mq .mqd>div{{flex:1;min-width:24mm}}
.mq .diagram{{display:block;flex:none;margin-top:.5mm}}
.mq .diagram svg{{display:block;height:auto;max-width:100%;margin:0}}
.rub th,.rub td{{border:1.5px solid var(--line);padding:calc(2.5mm*var(--gap)) 2.5mm;vertical-align:top;font-size:.93em}}
.rub th{{background:var(--head);color:#fff}}
.rub td:first-child{{font-weight:800;background:var(--soft);width:30mm}}
.rubp{{display:flex;flex-direction:column;min-height:262mm}}
.rubfoot{{flex:1;display:flex;flex-direction:column;gap:4mm;margin-top:6mm}}
.rubtot{{display:flex;gap:8mm;font-weight:800;color:var(--head)}}
.rubtot span{{flex:1;display:flex;align-items:flex-end;gap:2mm;white-space:nowrap}}
.rubtot span:last-child{{flex:0 0 62mm}}
.rubtot i{{flex:1;border-bottom:1.5px solid #A9ADB5;height:1.2em}}
.rubtot i.s{{flex:0 0 14mm}}
.rubbox{{border:1.5px solid var(--line);border-radius:3mm;padding:3mm 4mm 4mm}}
.rubbox b{{font-family:Fredoka;color:var(--head);font-size:12pt}}
.rubbox.grow{{flex:1;min-height:40mm;background:repeating-linear-gradient(to bottom,transparent 0,transparent 8.6mm,#D9D5CE 8.6mm,#D9D5CE 9mm);background-position:0 5mm;background-clip:content-box;background-origin:content-box}}
.rubbox .rl{{font-weight:700;color:var(--muted);border-bottom:1.2px solid #C9C6C0;padding:6mm 0 1mm}}
.key h3{{font-size:11.5pt;margin:calc(4mm*var(--gap)) 0 calc(1.5mm*var(--gap));color:var(--ink)}}
.key .ans{{columns:2;column-gap:10mm}}
.key .ans div{{break-inside:avoid;margin:0 0 calc(1.2mm*var(--gap))}}
.key .ans b{{color:var(--main);display:inline-block;min-width:8mm}}
/* Callout boxes: teacher tips (amber), vocabulary focus (subject colour), important notes (rose). */
.callout{{border-radius:3mm;border-left:1.3mm solid var(--c);background:var(--cb);padding:2.6mm 4mm 2.8mm;margin:calc(3.5mm*var(--gap)) 0;break-inside:avoid}}
.callout .ct{{display:flex;align-items:center;gap:1.8mm;font:800 8.3pt Nunito;letter-spacing:.08em;text-transform:uppercase;color:var(--ci);margin-bottom:1.2mm}}
.callout .ct svg{{width:4.4mm;height:4.4mm;flex:none}}
.callout p{{margin:0}}
.callout.tip{{--c:var(--tip);--cb:var(--tip-soft);--ci:var(--tip-ink)}}
.callout.vocab{{--c:var(--main);--cb:var(--soft);--ci:var(--ink)}}
.callout.important{{--c:var(--note);--cb:var(--note-soft);--ci:var(--note-ink)}}
.callout.vocab table.t th{{background:var(--ink)}}
.callout.vocab table.t td{{background:#fff}}
.callout.vocab table.t tr:nth-child(even) td{{background:#FFFFFFCC}}
.key .callout{{margin:0 0 2mm}}
.pmark{{font-size:1pt;color:#fff;position:absolute}}
.two{{display:grid;grid-template-columns:1fr 1fr;gap:6mm}}
"""


def e(s):
    return escape(str(s))


# One emoji "cluster": a flag pair, a keycap, or a base emoji with its
# variation selector / skin tone / ZWJ continuation.
EMOJI_CLUSTER = re.compile(
    "[\U0001F1E6-\U0001F1FF]{2}|[0-9#*]\uFE0F?\u20E3"
    "|[\U0001F000-\U0001FAFF\u2600-\u27BF\u2B00-\u2BFF\u2190-\u21FF\u2300-\u23FF\u2934\u2935\u3030\u303D\u3297\u3299]"
    "(?:\uFE0F|[\U0001F3FB-\U0001F3FF])*"
    "(?:\u200D[\U0001F000-\U0001FAFF\u2600-\u27BF\u2640\u2642\u2695\u2696\u2708](?:\uFE0F|[\U0001F3FB-\U0001F3FF])*)*")


@lru_cache(maxsize=2048)
def _vec(cluster):
    """<img> of one emoji as an SVG data URI (vector in the PDF), or None to use the font."""
    data = vector_emoji.svg(cluster)
    if data is None:
        return None
    uri = "data:image/svg+xml;base64," + base64.b64encode(data.encode()).decode()
    return f'<img class="pic vec" src="{uri}" alt="{e(cluster)}">'


def _emoji_inner(s):
    """Emoji characters as vector images; anything else (or an emoji the vector
    set lacks) stays as escaped text in the colour emoji font."""
    out, pos = [], 0
    for m in EMOJI_CLUSTER.finditer(s):
        out.append(e(s[pos:m.start()]))
        out.append(_vec(m.group(0)) or e(m.group(0)))
        pos = m.end()
    out.append(e(s[pos:]))
    return "".join(out)


def _emoji(s, size=None):
    style = f' style="font-size:{size}"' if size else ""
    if illustrations.is_picture(s):     # built-in drawing, sized like an emoji glyph
        src = Path(illustrations.picture_png(s[4:], 400, square=False)).as_uri()
        return f'<span class="emoji"{style}><img class="pic" src="{src}" alt="{e(s[4:])}"></span>'
    return f'<span class="emoji"{style}>{_emoji_inner(str(s))}</span>'


EMOJI_RUN = re.compile("([\U0001F000-\U0001FAFF\u2600-\u27BF\u2B00-\u2BFF](?:[\uFE0F\u200D\u20E3]|[\U0001F000-\U0001FAFF\u2600-\u27BF])*)")


def _text(s):
    """Escaped text with any emoji wrapped so they render large and in colour."""
    out, pos = [], 0
    for m in EMOJI_RUN.finditer(str(s)):
        out.append(e(str(s)[pos:m.start()]))
        out.append(f'<span class="emoji big">{_emoji_inner(m.group(1))}</span>')
        pos = m.end()
    out.append(e(str(s)[pos:]))
    return "".join(out)


def _cell(s):
    """Text, or a big emoji when the value is an emoji."""
    return _emoji(s) if illustrations.is_emoji(str(s)) else _text(s)


def _head(kicker, title, logo=True):
    img = f'<img src="{config.LOGO_SVG.as_uri()}" alt="">' if logo else ""
    icon = icons.for_kicker(kicker)
    return (f'<div class="head"><div><div class="kicker">{icons.svg(icon) if icon else ""}<span>{e(kicker)}</span></div>'
            f'<h2>{e(title)}</h2></div>{img}</div>')


CALLOUTS = {"tip": "bulb", "vocab": "book", "important": "alert"}


def callout(kind, title, body_html, icon=None):
    """A breakout box: light tint, rounded corners, coloured left accent and a
    vector icon. kind is "tip" (Teacher Tips), "vocab" (Vocabulary Focus) or
    "important" (Important Notes)."""
    return (f'<div class="callout {kind}"><div class="ct">{icons.svg(icon or CALLOUTS[kind])}<span>{e(title)}</span></div>'
            f'{body_html}</div>')


# ---------------------------------------------------------------- sections
def render_section(sec, n, seed):
    t = sec["type"]
    title = sec.get("title") or {"match": "Match", "fill_blank": "Fill in the blanks", "multiple_choice": "Choose the answer",
                                 "true_false": "True or false?", "short_answer": "Answer the questions", "label": "Label the pictures",
                                 "sequence": "Put them in order", "sort": "Sort the words", "draw_write": "Draw and write",
                                 "math": "Solve"}[t]
    pics = sum(1 for it in sec.get("items") or [] if isinstance(it, dict) and (set(it.get("render") or {}) & {"clock", "rect", "thermo", "base10", "objects", "fraction", "shape"}
                                                                       or (sec["type"] == "math" and diagrams.supports(it))))
    long = " long" if pics > 4 or len(sec.get("items") or []) > 10 else ""   # tall sections may break between rows
    out = [f'<div class="sect{long}"><h3 class="sec"><span class="num">{n}</span>{e(title)}</h3><p class="instr">{e(sec["instructions"])}</p>']
    if sec.get("passage"):                     # a reading text printed before the questions
        head = f'<div class="pt">{e(sec["passage_title"])}</div>' if sec.get("passage_title") else ""
        out.append(f'<div class="passage">{head}' + "".join(f"<p>{_text(x)}</p>" for x in S.as_lines(sec["passage"])) + "</div>")
    bank = S.word_bank(sec, seed)
    if bank and t != "sort":
        out.append('<div class="bank"><b>Word bank:</b>' + "".join(f"<span>{e(w)}</span>" for w in bank) + "</div>")
    items = sec.get("items", [])
    if t == "match":
        rights = S.shuffled([it["right"] for it in items], seed)
        rows = []
        for i, it in enumerate(items):
            rows.append(f'<div class="l item"><b>{i + 1}.</b> {_cell(it["left"])}</div><div class="dot">• &nbsp; •</div>'
                        f'<div class="r item"><b>{S.LETTERS[i]}.</b> {_cell(rights[i])}</div>')
        out.append(f'<div class="match">{"".join(rows)}</div>')
    elif t == "fill_blank":
        def blank(it):
            width = "12mm" if len(str(it["answer"])) <= 2 else "32mm"
            return _text(it["text"]).replace("____", "___").replace("___", f'<span class="line" style="min-width:{width}"></span>')
        out.append('<ol class="items">' + "".join(f"<li>{blank(it)}</li>" for it in items) + "</ol>")
    elif t == "multiple_choice":
        def opts_html(it):
            # Short options sit on one row; any longer option puts every option on its own line,
            # so a choice never wraps on its own half-way across the page.
            texts = [str(o) for o in it["options"]]
            stack = " stack" if max(len(x) for x in texts) > 24 or sum(len(x) for x in texts) > 60 else ""
            return f"<div class='opts{stack}'>" + "".join(f"<span class='opt'><span class='l'>{S.LETTERS[k]})</span>{_cell(o)}</span>"
                                                     for k, o in enumerate(it["options"])) + "</div>"
        def q_html(i, it):
            q = str(it["q"]).strip()
            if q in ("", str(i + 1)):              # listening items: the list number is the whole question
                return ""
            return _emoji(it["q"], "28pt") if illustrations.is_emoji(q) else _text(it["q"])
        out.append('<ol class="items">' + "".join(
            f"<li>{q_html(i, it)}{opts_html(it)}</li>" for i, it in enumerate(items)) + "</ol>")
    elif t == "true_false":
        out.append('<ol class="items">' + "".join(
            f"<li>{_text(it['statement'])}<div class='opts'><span class='opt'>True</span><span class='opt'>False</span></div></li>" for it in items) + "</ol>")
    elif t == "short_answer":
        lines = sec.get("lines", 2)
        out.append('<ol class="items">' + "".join(
            f"<li>{_text(it['q'])}" + '<div class="wline"></div>' * lines + "</li>" for it in items) + "</ol>")
    elif t == "label":
        out.append('<div class="cards">' + "".join(
            f'<div class="card"><b>{i + 1}</b>{_emoji(it["emoji"])}<span class="line" style="min-width:90%"></span></div>' for i, it in enumerate(items)) + "</div>")
    elif t == "sequence":
        order = S.shuffled(items, seed)
        out.append('<table class="seq">' + "".join(f'<tr class="item"><td class="box">&nbsp;</td><td><b>{S.LETTERS[i]}.</b> {_text(s)}</td></tr>'
                                                  for i, s in enumerate(order)) + "</table>")
    elif t == "sort":
        out.append('<div class="bank"><b>Words:</b>' + "".join(f"<span>{e(w)}</span>" for w in bank) + "</div>")
        groups = list(sec["groups"])
        rows = max(len(v) for v in sec["groups"].values())
        out.append('<table class="sort"><tr>' + "".join(f"<th>{e(g)}</th>" for g in groups) + "</tr>"
                   + "".join("<tr>" + "<td></td>" * len(groups) + "</tr>" for _ in range(rows)) + "</table>")
    elif t == "draw_write":
        out.append('<ol class="items">' + "".join(
            f"<li>{_text(it['prompt'])}" + ("<div class='draw'></div>" if it.get("box", True) else "")
            + '<div class="wline"></div>' * it.get("lines", 1) + "</li>" for it in items) + "</ol>")
    elif t == "math":
        graph = next(((it.get("render") or {}).get("pictograph") for it in items if (it.get("render") or {}).get("pictograph")), None)
        if graph:
            out.append(pictograph_html(*graph))
        plot = next(((it.get("render") or {}).get("lineplot") for it in items if (it.get("render") or {}).get("lineplot")), None)
        if plot:
            title, things, unit = mathgen.LINEPLOT_THEMES[plot[0]]
            out.append(f'<div class="picto"><div class="pt">{e(title)}</div>'
                       f'{illustrations.lineplot_svg(mathgen.lineplot_data(*plot), f"{unit}s")}<div class="pk">Each X shows one of the {e(things)}.</div></div>')
        pie = next(((it.get("render") or {}).get("pie") for it in items if (it.get("render") or {}).get("pie")), None)
        if pie:
            data, total = mathgen.pie_data(*pie)
            out.append(f'<div class="picto"><div class="pt">{e(mathgen.PIE_THEMES[pie[0]][0])} ({total} {e(mathgen.PIE_THEMES[pie[0]][1])})</div>'
                       f'{illustrations.pie_svg(data)}</div>')
        has_pic = any((it.get("render") and not set(it["render"]) & {"pictograph", "lineplot", "pie"}) or diagrams.supports(it) for it in items)
        # Three columns only for short prompts with a single blank (e.g. "29 + 12 = ____").
        cols = "" if has_pic or any(len(it["prompt"]) > 18 or it["prompt"].count("____") > 1 for it in items) else " cols3"
        cells = []
        for i, it in enumerate(items):
            pic = ""
            r = it.get("render") or {}
            if "clock" in r:
                pic = illustrations.clock_svg(r["clock"][0], r["clock"][1], 140, r.get("hands", True))
            elif "fraction" in r:
                pic = illustrations.fraction_svg(*r["fraction"], size=100)
            elif "base10" in r:
                pic = illustrations.base10_svg(*r["base10"])
            elif "thermo" in r:
                pic = illustrations.thermometer_svg(r["thermo"])
            elif "pictograph" in r or "lineplot" in r or "pie" in r:
                pic = ""                      # drawn once above the questions
            elif "objects" in r:
                thing, n = r["objects"]
                pic = '<div class="objs">' + _emoji(thing) * n + "</div>"
            elif "numberline" in r:
                pic = illustrations.numberline_svg(*r["numberline"])
            elif "shape" in r:
                pic = illustrations.shape_svg(r["shape"])
            elif "rect" in r and max(r["rect"]) <= 12:
                pic = illustrations.rect_svg(*r["rect"], unit=12)
            elif diagrams.supports(it):            # geometry / coordinate figure (diagrams.py)
                pic = diagrams.svg(it) or ""
            prompt = e(it["prompt"])
            if it["gen"] == "expanded_form":
                prompt = prompt.replace("______________", '<span class="line" style="min-width:52mm"></span>')
            if it["gen"] == "digit_value":
                # Underline the digit being asked about inside the number.
                n, pos = str(it["params"]["n"]), it["params"]["pos"]
                marked = f"{n[:pos]}<u class='dig'>{n[pos]}</u>{n[pos + 1:]}"
                prompt = prompt[:prompt.rfind(n)] + marked + prompt[prompt.rfind(n) + len(n):]
            prompt = prompt.replace("◯", '<span class="cmp"></span>').replace("____", '<span class="line" style="min-width:18mm"></span>')
            if pic.startswith('<span class="diagram">'):    # figure beside the question, not under it
                cells.append(f'<div class="mq"><span class="n">{i + 1}.</span><div class="mqd"><div>{prompt}</div>{pic}</div></div>')
            else:
                cells.append(f'<div class="mq"><span class="n">{i + 1}.</span><div>{prompt}{pic}</div></div>')
        out.append(f'<div class="mathgrid{cols}">{"".join(cells)}</div>')
    out.append("</div>")
    return "".join(out)


def pictograph_html(theme, seed):
    title, cats = mathgen.PICTO_THEMES[theme]
    counts = mathgen.picto_data(theme, seed)
    rows = "".join(f'<tr><td class="pl">{_emoji(icon)} {e(name.capitalize())}</td><td class="pi">' + _emoji(icon) * n + "</td></tr>"
                   for (icon, name), n in zip(cats, counts))
    return f'<div class="picto"><div class="pt">{e(title)}</div><table>{rows}</table><div class="pk">Each picture shows 1.</div></div>'


# ---------------------------------------------------------------- pages
def whats_included(spec):
    m = spec["meta"]
    lines = ["Teacher lesson plan with timings, materials and differentiation"]
    if spec.get("vocabulary"):
        lines.append(f"Key vocabulary list ({len(spec['vocabulary'])} words with meanings and examples)")
    ws = spec["worksheet"]["sections"]
    lines.append(f"Student worksheet ({len(ws)} activities)")
    if m["tier"] == "pro":
        lines.append(f"Quiz / assessment ({len(spec['quiz']['sections'])} parts)")
        lines.append("Homework practice page")
        lines.append(f"Printable flashcards: {len(spec['vocabulary'])} A5 picture cards (separate PDF)")
        lines.append("Assessment rubric (4 levels)")
        lines.append("Lesson slides (editable PowerPoint)")
        lines.append("Editable Word version of all student pages")
    else:
        lines.append("Editable Word version of the worksheet")
    lines.append("Complete answer key (also as a separate PDF)")
    return lines


def cover(spec):
    m = spec["meta"]
    c = config.SUBJECT_COLORS[m["subject"]]
    tier = '<span class="badge pro">PRO</span>' if m["tier"] == "pro" else '<span class="badge free">FREE</span>'
    art = "".join(_emoji(x) for x in (spec.get("cover_emoji") or [])[:4])
    inside = "".join(f"<li>{e(x)}</li>" for x in whats_included(spec))
    return f"""<section class="cover page"><div class="band"><img class="logo" src="{config.LOGO_WHITE_SVG.as_uri()}" alt="TeachLuma">
<h1>{e(m['title'])}</h1><div class="sub">{e(m['topic'])}</div>
<div class="badges"><span class="badge subj">{e(c['name'])}</span><span class="badge">{e(S.grade_display(m['grade']))}</span>{tier}<span class="badge">{e(m['suggested_duration'])}</span></div></div>
<div class="art">{art}</div>
<div class="inside"><h3>Inside this pack</h3><ul>{inside}</ul></div>
<div class="foot"><span>teachluma.com</span><span>For classroom use by the purchasing teacher</span></div></section>"""


def lesson_plan(spec):
    m, lp = spec["meta"], spec["lesson_plan"]
    out = [f'<section class="page lp">{_head("Teacher lesson plan", m["title"])}',
           '<div class="grid">' + "".join(f"<div><b>{k}</b>{e(v)}</div>" for k, v in (
               ("Subject", config.SUBJECT_COLORS[m["subject"]]["name"]), ("Grade", S.grade_display(m["grade"])),
               ("Duration", m["suggested_duration"]), ("Level", S.level_display(m)))) + "</div>",
           f'<p>{e(m["overview"])}</p>',
           '<div class="two blk"><div><h3 class="sec">Learning objectives</h3><ul class="tight">' + "".join(f"<li>{e(x)}</li>" for x in S.as_lines(m["learning_objectives"])) + "</ul></div>",
           '<div><h3 class="sec">Materials</h3><ul class="tight">' + "".join(f"<li>{e(x)}</li>" for x in S.as_lines(lp["materials"])) + "</ul></div></div>"]
    if spec.get("vocabulary"):
        table = ('<table class="t"><thead><tr><th></th><th>Word</th><th>Meaning</th><th>Example</th></tr></thead>' + "".join(
            f'<tr class="item"><td>{_emoji(v.get("emoji", ""), "15pt")}</td><td><b>{e(v["word"])}</b></td><td>{e(v["definition"])}</td><td>{e(v.get("example", ""))}</td></tr>'
            for v in spec["vocabulary"]) + "</table>")
        out.append(callout("vocab", "Vocabulary focus", table))
    out.append('<div class="blk"><h3 class="sec">Lesson procedure</h3><table class="t"><thead><tr><th>Stage</th><th>Time</th><th>What to do</th></tr></thead>' + "".join(
        f'<tr class="item"><td><b>{e(st["name"])}</b></td><td class="min">{st["minutes"]} min</td><td><ul class="tight">'
        + "".join(f"<li>{e(x)}</li>" for x in S.as_lines(st["steps"])) + "</ul></td></tr>" for st in lp["stages"]) + "</table></div>")
    diff = lp.get("differentiation") or {}
    if diff:
        out.append('<div class="two blk">' + "".join(
            f'<div><h3 class="sec">{e(lbl)}</h3><ul class="tight">' + "".join(f"<li>{e(x)}</li>" for x in S.as_lines(diff.get(k))) + "</ul></div>"
            for k, lbl in (("support", "Support"), ("challenge", "Challenge")) if diff.get(k)) + "</div>")
    tail = ""
    if lp.get("assessment"):
        tail += f'<h3 class="sec">Assessment</h3><p>{e(lp["assessment"])}</p>'
    if m.get("teacher_tips"):
        tail += callout("tip", "Teacher tip", f'<p>{e(m["teacher_tips"])}</p>')
    out.append(f'<div class="blk">{tail}</div>')
    out.append("</section>")
    return "".join(out)


def student_part(spec, part):
    m, doc = spec["meta"], spec[part]
    out = [f'<section class="page">{_head(S.PART_TITLES[part] + " · " + S.grade_display(m["grade"]), doc.get("title") or m["topic"])}',
           '<div class="namebar"><span>Name:</span><span class="short">Date:</span>'
           + ('<span class="short">Score: &nbsp;&nbsp;&nbsp;&nbsp; / ' + str(_points(doc)) + "</span>" if part == "quiz" else "") + "</div>"]
    for i, sec in enumerate(doc["sections"]):
        out.append(render_section(sec, i + 1, S.seed_for(spec, part, i)))
    out.append("</section>")
    return "".join(out)


def _points(doc):
    return sum(len(s.get("items", [])) or sum(len(v) for v in s.get("groups", {}).values()) for s in doc["sections"])


A5_CARD_CSS = """
@page{size:A5 landscape;margin:0;@bottom-left{content:none}@bottom-right{content:none}}
.a5{width:210mm;height:148mm;padding:7mm;break-after:page;position:relative;overflow:hidden}
.a5:last-child{break-after:auto}
.a5 .inner{height:100%;border:2.5mm solid var(--soft);border-radius:7mm;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:5mm 12mm 12mm}
.a5 .emoji{font-size:140pt;line-height:1}
.a5 .emoji img.pic{height:1em;max-width:1.9em;object-fit:contain}
.a5 .emoji img.pic.vec{height:1.08em!important}
.a5 .w{font-family:Fredoka;font-weight:700;color:var(--navy);line-height:1.05;margin-top:5mm}
.a5 .d{font-size:14pt;color:var(--muted);margin-top:2.5mm;max-width:165mm}
.a5 .foot{position:absolute;left:15mm;right:15mm;bottom:12mm;display:flex;justify-content:space-between;align-items:center;font:700 9pt Nunito;color:#9AA3B8}
.a5 .foot img{height:5.5mm}
"""


def flashcards(spec):
    """One picture card per A5 page (landscape), as a separate printable file."""
    m = spec["meta"]
    vocab = spec["vocabulary"]
    cards = []
    for n, v in enumerate(vocab, 1):
        word = v["word"]
        size = "54pt" if len(word) <= 12 else ("44pt" if len(word) <= 18 else "36pt")
        cards.append(f'<section class="a5"><div class="inner">{_emoji(v.get("emoji", ""))}'
                     f'<div class="w" style="font-size:{size}">{e(word)}</div><div class="d">{e(v["definition"])}</div></div>'
                     f'<div class="foot"><img src="{config.LOGO_SVG.as_uri()}" alt=""><span>{e(m["topic"])} · {n}/{len(vocab)}</span></div></section>')
    return "".join(cards)


def rubric(spec):
    r = spec["rubric"]
    head = "<tr><th>Criteria</th>" + "".join(f"<th>{lvl}</th>" for lvl in ("4 · Excellent", "3 · Good", "2 · Developing", "1 · Beginning")) + "</tr>"
    rows = "".join("<tr class='item'><td>" + e(c["name"]) + "</td>" + "".join(f"<td>{e(x)}</td>" for x in c["levels"]) + "</tr>" for c in r["criteria"])
    note = callout("important", "Important note", f'<p>{e(r["note"])}</p>') if r.get("note") else ""
    # The rest of the page is the part teachers write on: total, comments and the student's own reflection.
    # The comments box grows to the bottom of the page, so the rubric never leaves half a page empty.
    total = 4 * len(r["criteria"])
    foot = ('<div class="rubfoot">'
            f'<div class="rubtot"><span>Student: <i></i></span><span>Total score: <i class="s"></i> / {total}</span></div>'
            '<div class="rubbox grow"><b>Teacher comments</b></div>'
            '<div class="rubbox"><b>Student reflection</b><div class="rl">One thing I did well:</div><div class="rl">One thing I will work on next time:</div></div>'
            "</div>")
    return f'<section class="page rubp">{_head("Assessment rubric", spec["meta"]["topic"])}<table class="rub">{head}{rows}</table>{note}{foot}</section>'


def answer_key(spec, standalone=False):
    out = [f'<section class="page key">{_head("Answer key", spec["meta"]["title"])}']
    for part in S.parts(spec):
        heading = f'<h2 style="font-size:14pt;margin-top:3mm">{S.PART_TITLES[part]}</h2>'
        for i, sec in enumerate(spec[part]["sections"]):
            title = sec.get("title") or sec["type"].replace("_", " ").title()
            ans = S.section_answers(sec, S.seed_for(spec, part, i))
            script = "".join(f"<div>{e(x)}</div>" for x in S.as_lines(sec.get("teacher_script")))
            script = callout("important", "Teacher reads aloud", script, icon="speaker") if script else ""
            # The part heading travels with its first section so it is never stranded.
            out.append(f"<div class='blk'>{heading if i == 0 else ''}<h3>{i + 1}. {e(title)}</h3>{script}<div class='ans'>" + "".join(f"<div><b>{e(a)}</b> {_text(b)}</div>" for a, b in ans) + "</div></div>")
    out.append("</section>")
    return "".join(out)


def document(body, subject, compact=0, footer="", title="", extra_css=""):
    return f'<!doctype html><html><head><meta charset="utf-8"><title>{e(title)}</title><style>{_css(subject, compact, footer)}{extra_css}</style></head><body>{body}</body></html>'


def _tune(html, name, gaps, marks):
    """Give one handout its own spacing (fill.py picks it so its last page is never half empty)
    and, for measuring renders only, an invisible marker naming the handout."""
    style = f' style="--gap:{gaps[name]:.3f}"' if gaps and name in gaps else ""
    mark = f'<span class="pmark">@@{name}@@</span>' if marks else ""
    i = html.index(">", html.index("<section")) + 1
    return html[:html.index("<section")] + html[html.index("<section"):i].replace("<section", f"<section{style}", 1) + mark + html[i:]


def main_pack(spec, compact=0, gaps=None, marks=False):
    m = spec["meta"]
    body = [cover(spec), _tune(lesson_plan(spec), "lesson", gaps, marks)] + [_tune(student_part(spec, p), p, gaps, marks) for p in S.parts(spec)]
    if m["tier"] == "pro":
        body.append(_tune(rubric(spec), "rubric", gaps, marks))          # flashcards are a separate A5 file
    body.append(_tune(answer_key(spec), "key", gaps, marks))
    return document("".join(body), m["subject"], compact, f"TeachLuma · {m['title']}", m["title"])


def key_only(spec, compact=0, gaps=None):
    m = spec["meta"]
    return document(_tune(answer_key(spec, True), "key", gaps, False), m["subject"], compact, f"TeachLuma · Answer key · {m['title']}", "Answer key")


def flashcards_only(spec, compact=0):
    m = spec["meta"]
    return document(flashcards(spec), m["subject"], compact, "", "Flashcards", extra_css=A5_CARD_CSS)


# ---------------------------------------------------------------- cover cards (thumbnail)
def thumb_card(spec, width=1200, height=900, pages=None):
    """Resource-card thumbnail. The site shows these in a 4:3 frame, so the
    card is designed at 4:3 and the title shrinks until it fits inside a safe
    margin. The script records the result in body[data-fit] ("ok" or
    "overflow"), which QC reads back (images.thumbnail_fits)."""
    m = spec["meta"]
    c = config.SUBJECT_COLORS[m["subject"]]
    b = config.BRAND
    tier = ("PRO", b["gold"], b["navy"]) if m["tier"] == "pro" else ("FREE", "#1FB5A8", "#fff")
    art = "".join(_emoji(x) for x in (spec.get("cover_emoji") or [])[:4])
    # pages: up to two PNGs of real pages from the pack. When given, they
    # replace the emoji art with a fanned page mockup (same area, so the
    # title's safe area and the fit check are unchanged).
    if pages:
        sheets = "".join(f'<img class="sheet s{i}" src="{Path(pg).as_uri()}" alt="">' for i, pg in enumerate(pages[:2]))
        badge = f'<div class="seal">{_emoji((spec.get("cover_emoji") or [""])[0])}</div>' if spec.get("cover_emoji") else ""
        art_html = f'<div class="mock">{sheets}{badge}</div>'
    else:
        art_html = f'<div class="art">{art}</div>'
    title = m["title"]
    size = 88 if len(title) <= 30 else (78 if len(title) <= 45 else 68)
    pad = 64
    text_bottom = height - 150          # badges sit below this line
    return f"""<!doctype html><html><head><meta charset="utf-8"><style>{_font_css()}
html,body{{margin:0;width:{width}px;height:{height}px;overflow:hidden}}
body{{background:linear-gradient(135deg,{b['navy']} 0%,{b['navy_dark']} 100%);font-family:Nunito;color:#fff;position:relative}}
.blob{{position:absolute;right:-170px;top:-290px;width:740px;height:740px;border-radius:50%;background:{c['main']};opacity:.95}}
.blob2{{position:absolute;right:-90px;bottom:-230px;width:420px;height:420px;border-radius:50%;background:{b['gold']};opacity:.9}}
.art{{position:absolute;right:60px;top:36px;width:450px;height:330px;display:grid;grid-template-columns:1fr 1fr;justify-items:center;align-items:center;gap:10px 20px;font-family:'Noto Color Emoji';font-size:110px;line-height:1.1}}
.art img.pic{{height:1.2em;max-width:1.85em;object-fit:contain;vertical-align:middle}}
.art img.pic.vec{{height:1.08em!important;vertical-align:middle}}
.mock{{position:absolute;right:70px;top:34px;width:470px;height:400px}}
.sheet{{position:absolute;height:372px;width:auto;background:#fff;border:7px solid #fff;border-radius:10px;
  box-shadow:0 2px 3px rgba(9,18,52,.18),0 14px 26px rgba(9,18,52,.32),0 30px 60px rgba(9,18,52,.22)}}
.sheet.s1{{left:0;top:22px;transform:rotate(-7deg)}}
.sheet.s0{{right:0;top:4px;transform:rotate(4deg);z-index:2}}
.seal{{position:absolute;left:150px;bottom:-12px;z-index:3;width:118px;height:118px;border-radius:50%;background:#fff;
  display:flex;align-items:center;justify-content:center;font-size:72px;box-shadow:0 10px 24px rgba(9,18,52,.3);border:6px solid {c['main']}}}
.seal .emoji{{font-family:'Noto Color Emoji';line-height:1}}
.seal img.pic{{height:1.05em;max-width:1.4em;object-fit:contain}}
/* below the top corner, where the site's subject and access badges sit on cards */
.logo{{position:absolute;left:{pad}px;top:210px;height:64px}}
.txt{{position:absolute;left:{pad}px;right:{pad}px;top:470px}}
h1{{font-family:Fredoka;font-weight:700;font-size:{size}px;line-height:1.06;margin:0 0 20px;overflow-wrap:break-word;text-shadow:0 3px 0 rgba(0,0,0,.18)}}
.sub{{font-size:34px;font-weight:800;color:{b['gold']}}}
.badges{{position:absolute;left:{pad}px;bottom:{pad}px;display:flex;gap:16px}}
.badges span{{border-radius:40px;padding:12px 28px;font-weight:800;font-size:30px;background:#fff;color:{b['navy']}}}
</style></head><body data-fit="pending"><div class="blob"></div><div class="blob2"></div>{art_html}
<img class="logo" src="{config.LOGO_WHITE_SVG.as_uri()}" alt="">
<div class="txt"><h1>{e(title)}</h1><div class="sub">{e(S.grade_display(m['grade']))} · {e(c['name'])}</div></div>
<div class="badges"><span style="background:{c['main']};color:#fff">{e(m['resource_type'])}</span><span style="background:{tier[1]};color:{tier[2]}">{tier[0]}</span></div>
<script>
document.fonts.ready.then(function () {{
  var h = document.querySelector('h1'), box = document.querySelector('.txt'), size = parseFloat(getComputedStyle(h).fontSize);
  function fits() {{ return box.getBoundingClientRect().bottom <= {text_bottom} && h.scrollWidth <= h.clientWidth; }}
  while (!fits() && size > 44) {{ size -= 2; h.style.fontSize = size + 'px'; }}
  document.body.setAttribute('data-fit', fits() ? 'ok' : 'overflow');
}});
</script>
</body></html>"""
