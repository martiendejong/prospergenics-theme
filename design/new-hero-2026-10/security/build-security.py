#!/usr/bin/env python3
"""
Generate the Security Experts category: /security-experts/ (list) and
/security-experts/<slug>/ (profile), from SECURITY_EXPERTS below.

    python build-security.py

Separate from the general /experts/ list on purpose: security people get a richer
profile (focus radar, certifications, disclosures, engagement types, secure contact).
Reuses the shared chrome + design tokens of people/build-profiles.py.
Edit data HERE, never the generated pages. Asset URLs are relative; the deploy
script rewrites them to the theme assets URL.

EXAMPLE profiles carry "example": True and show a visible "Example profile" ribbon
and are noindex. Never put invented credentials on a real person's page.
"""
import importlib.util, json, math, os, sys
from html import escape

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)
sys.path.insert(0, ROOT)
import site_chrome  # noqa: E402

spec = importlib.util.spec_from_file_location("bp", os.path.join(ROOT, "people", "build-profiles.py"))
bp = importlib.util.module_from_spec(spec); spec.loader.exec_module(bp)

SITE = bp.SITE

SECURITY_EXPERTS = [
    {
        "slug": "example-security-expert",
        "example": True,
        "name": "Mara Voorbeeld", "initial": "M",
        "role": "Offensive Security Consultant · Web, Cloud & AI",
        "location": "Netherlands · remote worldwide",
        "quote": "I break your system before someone else does, then I stay until the fix is verified.",
        "story": "Mara spent a decade on both sides of the wall: first building web platforms, then attacking them for a living. She specialises in the places modern teams get surprised: identity and SSO flows, cloud misconfiguration and the new attack surface of LLM-powered features. Her reports are written for the developer who has to fix the issue on Monday morning, not for the compliance folder.",
        "stats": [("12", "years in security"), ("140+", "assessments delivered"), ("38", "coordinated disclosures"), ("<48h", "first response")],
        "radar": [("Web & API", 94), ("Identity / SSO", 90), ("Cloud", 82), ("AI / LLM", 86), ("Mobile", 58), ("Red team", 70)],
        "focus": [
            ("Penetration testing", "Web apps, APIs and SSO/OAuth flows. Manual first, tooling second. Every finding reproducible in a few lines."),
            ("AI & LLM security", "Prompt injection, tool-abuse and data-exfiltration paths in agent platforms and RAG systems."),
            ("Cloud & infrastructure review", "Identity, network and secrets posture on AWS, Azure and self-hosted stacks."),
            ("Secure development coaching", "Threat modelling workshops and code-review sessions with your own team."),
        ],
        "certs": [("OSCP", "Offensive Security"), ("OSWE", "Offensive Security"), ("CISSP", "ISC2"), ("CCSP", "ISC2")],
        "disclosures": [
            ("2026", "Authentication bypass in a widely used SSO component", "Coordinated disclosure, fixed in 6 days", "Critical"),
            ("2025", "Stored XSS to account takeover in a SaaS CMS", "Coordinated disclosure, bounty awarded", "High"),
            ("2025", "Server-side request forgery in an AI document pipeline", "Coordinated disclosure, CVE assigned", "High"),
        ],
        "engagements": [
            ("Rapid assessment", "2 - 5 days", "Focused test of one application or flow. Written findings + a debrief call."),
            ("Full penetration test", "2 - 4 weeks", "Scoped test with retest of all fixes included."),
            ("Advisory retainer", "Monthly", "Ongoing review of designs, PRs and incidents with a fixed response time."),
        ],
        "languages": ["English", "Nederlands"],
        "contact": {"pgp": "9F2A 41C7 0B3D E6A8 5C19  D0F4 7A22 B861 3E5C 90AD", "available": "Booking from January 2027"},
    },
]

LEVEL = {"Critical": "crit", "High": "high", "Medium": "med"}


def radar_svg(items, size=340):
    cx = cy = size / 2; R = size / 2 - 58; n = len(items)
    def pt(i, r):
        a = -math.pi / 2 + 2 * math.pi * i / n
        return cx + r * math.cos(a), cy + r * math.sin(a)
    grid = ""
    for k in (0.25, 0.5, 0.75, 1):
        grid += '<polygon points="%s" class="rg"/>' % " ".join("%.1f,%.1f" % pt(i, R * k) for i in range(n))
    axes = "".join('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" class="rg"/>' % (cx, cy, *pt(i, R)) for i in range(n))
    poly = " ".join("%.1f,%.1f" % pt(i, R * v / 100) for i, (_, v) in enumerate(items))
    dots = "".join('<circle cx="%.1f" cy="%.1f" r="4.5" class="rd"/>' % pt(i, R * v / 100) for i, (_, v) in enumerate(items))
    labels = ""
    for i, (name, v) in enumerate(items):
        x, y = pt(i, R + 26)
        anc = "middle" if abs(x - cx) < 8 else ("start" if x > cx else "end")
        labels += '<text x="%.1f" y="%.1f" text-anchor="%s" class="rl">%s<tspan x="%.1f" dy="15" class="rv">%d</tspan></text>' % (x, y - 4, anc, escape(name), x, v)
    return ('<svg class="radar" viewBox="-40 0 %d %d" role="img" aria-label="Focus areas radar chart: %s">%s%s'
            '<polygon points="%s" class="rp"/>%s%s</svg>') % (
        size + 80, size, escape(", ".join(f"{n} {v}" for n, v in items)), grid, axes, poly, dots, labels)


STYLE_EXTRA = """
  .ribbon { display:inline-block; font-family:'Sora',sans-serif; font-weight:700; font-size:12px; letter-spacing:.08em; text-transform:uppercase; color:#8a5a00; background:#fff3cf; border:1px dashed #d9a400; border-radius:999px; padding:6px 14px; margin-bottom:16px; }
  .s-hero { position:relative; overflow:hidden; color:#e6f7ec; background:radial-gradient(1100px 520px at 85% -10%, #1a7a46 0%, transparent 60%), linear-gradient(170deg,#0b2016 0%,#0f3d28 100%); padding:clamp(38px,6vw,76px) 0 clamp(54px,7vw,92px); }
  .s-hero::before { content:""; position:absolute; inset:0; background-image:linear-gradient(rgba(134,224,166,.07) 1px,transparent 1px),linear-gradient(90deg,rgba(134,224,166,.07) 1px,transparent 1px); background-size:44px 44px; -webkit-mask-image:radial-gradient(ellipse at 70% 30%,#000 0%,transparent 70%); mask-image:radial-gradient(ellipse at 70% 30%,#000 0%,transparent 70%); }
  .s-hero .wrap { position:relative; z-index:2; display:grid; grid-template-columns:300px minmax(0,1fr); gap:clamp(28px,5vw,64px); align-items:center; }
  .s-hero h1 { color:#fff; font-weight:800; font-size:clamp(36px,5.4vw,64px); line-height:1; letter-spacing:-.03em; margin-top:18px; text-shadow:none; }
  .s-hero .p-role { color:var(--green-300); }
  .s-hero .p-quote { color:#d9f5e3; border-color:var(--green-500); text-shadow:none; }
  .s-hero .eyebrow { background:rgba(52,199,89,.14); color:var(--green-300); border-color:rgba(134,224,166,.3); }
  .s-hero .p-portrait { background:linear-gradient(150deg,var(--green-600),var(--green-300)); }
  .shield { position:absolute; right:14px; bottom:14px; width:46px; height:46px; filter:drop-shadow(0 6px 10px rgba(0,0,0,.35)); }
  .meta-line { margin-top:20px; display:flex; flex-wrap:wrap; gap:8px 18px; font-size:14px; color:#b9dcc6; }
  .meta-line b { color:#fff; font-weight:600; }
  .cta-row { margin-top:26px; display:flex; flex-wrap:wrap; gap:12px; }
  .btn { display:inline-flex; align-items:center; gap:8px; font-family:'Sora',sans-serif; font-weight:700; font-size:15px; text-decoration:none; border-radius:999px; padding:13px 24px; transition:transform .2s var(--ease), box-shadow .2s var(--ease); }
  .btn:hover { transform:translateY(-2px); }
  .btn-primary { background:var(--green-500); color:var(--ink); box-shadow:0 12px 30px -12px rgba(52,199,89,.7); }
  .btn-ghost { color:#e6f7ec; border:1px solid rgba(134,224,166,.4); }
  .stats { position:relative; z-index:3; margin-top:-38px; }
  .stats ul { list-style:none; display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); background:#fff; border:1px solid var(--line); border-radius:22px; box-shadow:0 24px 54px -30px rgba(11,32,22,.5); overflow:hidden; }
  .stats li { padding:22px 20px; border-right:1px solid var(--line); }
  .stats li:last-child { border-right:0; }
  .stats strong { display:block; font-family:'Gabarito',sans-serif; font-weight:800; font-size:clamp(30px,3.6vw,42px); letter-spacing:-.02em; color:var(--green-700); line-height:1; }
  .stats span { display:block; margin-top:6px; font-size:13.5px; color:var(--muted); }
  .two { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,380px); gap:clamp(24px,4vw,56px); align-items:center; }
  .radar { width:100%; height:auto; max-width:380px; justify-self:center; }
  .radar .rg { fill:none; stroke:rgba(15,61,40,.16); stroke-width:1; }
  .radar .rp { fill:rgba(52,199,89,.22); stroke:var(--green-600); stroke-width:2.2; stroke-linejoin:round; }
  .radar .rd { fill:var(--green-600); stroke:#fff; stroke-width:2; }
  .radar .rl { font-family:'Sora',sans-serif; font-weight:600; font-size:12.5px; fill:var(--green-900); }
  .radar .rv { font-weight:800; fill:var(--green-600); font-size:12px; }
  .focus { list-style:none; display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:14px; }
  .focus .card { max-width:none; position:relative; padding-left:58px; }
  .focus .card::before { content:attr(data-n); position:absolute; left:18px; top:18px; width:28px; height:28px; border-radius:9px; display:grid; place-items:center; font-family:'Sora',sans-serif; font-weight:800; font-size:13px; color:#fff; background:linear-gradient(150deg,var(--green-600),var(--green-300)); }
  .certs { display:flex; flex-wrap:wrap; gap:12px; }
  .cert { display:flex; align-items:center; gap:12px; background:#fff; border:1px solid var(--line); border-radius:16px; padding:12px 18px 12px 12px; box-shadow:0 14px 34px -26px rgba(11,32,22,.35); }
  .cert i { font-style:normal; width:44px; height:44px; border-radius:12px; display:grid; place-items:center; font-family:'Sora',sans-serif; font-weight:800; font-size:12px; color:#fff; background:var(--green-900); }
  .cert b { display:block; font-family:'Sora',sans-serif; font-size:15px; color:var(--green-900); }
  .cert small { font-size:12.5px; color:var(--muted); }
  .log { list-style:none; border-left:2px solid var(--line); margin-left:8px; max-width:760px; }
  .log li { position:relative; padding:0 0 22px 28px; }
  .log li::before { content:""; position:absolute; left:-7px; top:5px; width:12px; height:12px; border-radius:50%; background:var(--green-500); box-shadow:0 0 0 4px var(--green-100); }
  .log .yr { font-family:'Sora',sans-serif; font-weight:700; font-size:13px; color:var(--green-700); }
  .log h3 { font-weight:700; font-size:17px; color:var(--ink); margin:2px 0; }
  .log p { font-size:14.5px; color:var(--muted); }
  .sev { display:inline-block; font-family:'Sora',sans-serif; font-weight:700; font-size:11px; letter-spacing:.06em; text-transform:uppercase; padding:3px 10px; border-radius:999px; margin-left:8px; vertical-align:middle; }
  .sev.crit { background:#ffe1e1; color:#a31515; } .sev.high { background:#ffeccc; color:#955200; } .sev.med { background:#fff6c9; color:#7a6200; }
  .eng { display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:14px; }
  .eng .card { max-width:none; } .eng .when { font-family:'Sora',sans-serif; font-weight:700; font-size:12.5px; color:var(--green-700); margin-top:4px; }
  .secure { margin-top:clamp(40px,5vw,60px); border-radius:26px; padding:clamp(24px,4vw,40px); color:#e6f7ec; background:linear-gradient(160deg,#0b2016,#0f3d28); display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); gap:24px; }
  .secure h2 { color:#fff; margin-bottom:10px; text-shadow:none; } .secure p { color:#b9dcc6; font-size:15.5px; line-height:1.6; text-shadow:none; }
  .term { font-family:ui-monospace,'Cascadia Mono',Consolas,monospace; font-size:13px; line-height:1.7; background:rgba(0,0,0,.35); border:1px solid rgba(134,224,166,.25); border-radius:16px; padding:18px 20px; color:var(--green-300); overflow-wrap:anywhere; }
  .term .k { color:#7fb895; } .term .v { color:#fff; }
  .back2 { margin-top:34px; }
  @media (max-width:860px) { .s-hero .wrap { grid-template-columns:1fr; } .two,.secure { grid-template-columns:1fr; } .stats li { border-right:0; border-bottom:1px solid var(--line); } }
"""

SHIELD = ('<svg class="shield" viewBox="0 0 48 48" aria-label="Verified"><path d="M24 3 6 10v13c0 11 7.6 19.4 18 22 10.4-2.6 18-11 18-22V10L24 3z" fill="#0f3d28"/>'
          '<path d="M24 3 6 10v13c0 11 7.6 19.4 18 22V3z" fill="#1a7a46"/><path d="M16 24l6 6 11-12" fill="none" stroke="#86e0a6" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>')

PAGE = """<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>{name} · Security expert · ProsperGenics</title>
<meta name="description" content="{name}, {role}. Focus areas, certifications, disclosures and how to engage." />
{head_meta}
<link rel="icon" href="../../assets/logo.png" />
<link rel="stylesheet" href="../../assets/fonts/fonts.css" />
<script type="application/ld+json">
{jsonld}
</script>
<style>
{style}
  .p-portrait {{ position:relative; width:300px; height:330px; overflow:hidden; clip-path:polygon(26px 0,100% 0,calc(100% - 26px) 100%,0 100%); }}
  .p-portrait.p-initial {{ display:grid; place-items:center; font-family:'Sora',sans-serif; font-weight:800; font-size:110px; color:#fff; }}
  .p-role {{ margin-top:10px; font-family:'Sora',sans-serif; font-weight:600; font-size:clamp(15px,1.8vw,19px); }}
  .p-quote {{ margin-top:22px; max-width:46ch; font-family:'Sora',sans-serif; font-weight:500; font-size:clamp(17px,2vw,22px); line-height:1.45; border-left:3px solid; padding-left:16px; }}
  .pv-block {{ margin-top:clamp(34px,4.5vw,56px); }}
  .pv-block h2 {{ font-weight:800; font-size:clamp(22px,2.8vw,32px); letter-spacing:-.02em; color:var(--ink); margin-bottom:18px; }}
  .pv-block h2 .accent {{ color:var(--green-600); }}
  .prose p {{ font-size:clamp(16px,1.5vw,18.5px); line-height:1.68; color:var(--body); max-width:62ch; }}
  .cards {{ list-style:none; display:grid; gap:14px; }}
  .card {{ background:#fff; border:1px solid var(--line); border-radius:18px; padding:18px 22px; max-width:720px; box-shadow:0 14px 34px -26px rgba(11,32,22,.35); }}
  .card h3 {{ font-weight:700; font-size:17px; color:var(--green-900); }}
  .card p {{ font-size:15px; line-height:1.6; color:var(--body); margin-top:8px; }}
  .back {{ display:inline-flex; align-items:center; gap:8px; font-family:'Sora',sans-serif; font-weight:600; font-size:15px; color:var(--green-700); text-decoration:none; }}
{extra}
{chrome_css}
</style>
</head>
<body>
  {site_header}
  <main>
    <section class="s-hero">
      <div class="wrap">
        <div class="p-portrait p-initial">{initial}{shield}</div>
        <div>
          {ribbon}
          <p class="eyebrow"><span class="dot"></span>Security expert</p>
          <h1>{name}</h1>
          <p class="p-role">{role}</p>
          <blockquote class="p-quote">"{quote}"</blockquote>
          <p class="meta-line"><span><b>Based:</b> {location}</span><span><b>Languages:</b> {languages}</span><span><b>Status:</b> {available}</span></p>
          <div class="cta-row"><a class="btn btn-primary" href="#contact">Request an engagement</a><a class="btn btn-ghost" href="#disclosures">See track record</a></div>
        </div>
      </div>
    </section>

    <section class="stats"><div class="wrap"><ul>{stats}</ul></div></section>

    <section class="pv">
      <div class="wrap">
        <div class="pv-block"><h2>The <span class="accent">story</span></h2><div class="prose"><p>{story}</p></div></div>

        <div class="pv-block"><h2>Where the expertise <span class="accent">is deepest</span></h2>
          <div class="two">
            <ul class="focus cards">{focus}</ul>
            {radar}
          </div>
        </div>

        <div class="pv-block"><h2>Certi<span class="accent">fications</span></h2><div class="certs">{certs}</div></div>

        <div class="pv-block" id="disclosures"><h2>Track <span class="accent">record</span></h2><ul class="log">{disclosures}</ul></div>

        <div class="pv-block"><h2>How to <span class="accent">work together</span></h2><div class="eng">{engagements}</div></div>

        <div class="secure" id="contact">
          <div><h2>Secure contact</h2><p>Vulnerability reports and sensitive scoping details go over an encrypted channel. Introductions are brokered by ProsperGenics, so you always know who you are talking to and what has been agreed.</p></div>
          <div class="term"><span class="k">pgp&nbsp;fingerprint</span><br /><span class="v">{pgp}</span><br /><br /><span class="k">availability</span><br /><span class="v">{available}</span><br /><br /><span class="k">intake</span><br /><span class="v">via ProsperGenics (reply within 48h)</span></div>
        </div>
        <p class="back2"><a class="back" href="../">&larr; All security experts</a></p>
      </div>
    </section>
  </main>
  {site_footer}
  {chrome_js}
</body>
</html>
"""

LIST = """<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Security experts · ProsperGenics</title>
<meta name="description" content="Vetted security experts: penetration testing, cloud and AI security, secure development." />
{head_meta}
<link rel="icon" href="../assets/logo.png" />
<link rel="stylesheet" href="../assets/fonts/fonts.css" />
<style>
{style}
  .l-hero {{ padding:clamp(36px,6vw,72px) 0 10px; }}
  h1 {{ font-weight:800; font-size:clamp(38px,6vw,72px); line-height:1; letter-spacing:-.03em; margin-top:22px; max-width:18ch; }}
  h1 .accent {{ color:var(--green-600); }}
  .lede {{ margin-top:22px; max-width:56ch; font-size:clamp(16.5px,1.8vw,19.5px); line-height:1.6; color:var(--body); }}
  .grid {{ display:grid; grid-template-columns:repeat(auto-fill,minmax(320px,1fr)); gap:24px; padding:clamp(30px,5vw,52px) 0 60px; }}
  .pcard {{ display:block; text-decoration:none; background:#fff; border:1px solid var(--line); border-radius:22px; padding:22px; box-shadow:0 18px 44px -30px rgba(11,32,22,.4); transition:transform .25s var(--ease); }}
  .pcard:hover {{ transform:translateY(-4px); }}
  .pcard .av {{ width:64px; height:64px; border-radius:18px; display:grid; place-items:center; font-family:'Sora',sans-serif; font-weight:800; font-size:28px; color:#fff; background:linear-gradient(150deg,var(--green-600),var(--green-300)); }}
  .pcard h2 {{ margin-top:14px; font-weight:800; font-size:21px; }} .pcard .r {{ font-size:13.5px; color:var(--green-700); font-weight:600; margin:4px 0 10px; font-family:'Sora',sans-serif; }}
  .pcard p {{ font-size:14.5px; line-height:1.55; color:var(--body); margin-bottom:12px; }}
  .pcard .chips {{ gap:7px; }} .pcard .chip {{ font-size:12px; padding:5px 12px; }}
{chrome_css}
</style>
</head>
<body>
  {site_header}
  <main><section class="l-hero"><div class="wrap">
    <p class="eyebrow"><span class="dot"></span>Security experts</p>
    <h1>People who find the <span class="accent">holes first.</span></h1>
    <p class="lede">Penetration testers, cloud and AI security specialists and secure-development coaches, introduced through ProsperGenics.</p>
    <div class="grid">{cards}</div>
  </div></section></main>
  {site_footer}
  {chrome_js}
</body>
</html>
"""


def write(path, html):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, "w", encoding="utf-8") as f:
        f.write(html)


def build():
    cards = ""
    for m in SECURITY_EXPERTS:
        url = f"{SITE}/security-experts/{m['slug']}/"
        og = f"{SITE}/wp-content/themes/prospergenics-2026/assets/og-image.jpg"
        meta = bp.head_meta(url, f"{m['name']} · Security expert · ProsperGenics", f"{m['name']}, {m['role']}.", og)
        if m.get("example"):
            meta = '<meta name="robots" content="noindex" />\n' + meta.replace('<meta name="robots" content="noindex" />', "")
        jsonld = {"@context": "https://schema.org", "@type": "Person", "name": m["name"], "jobTitle": m["role"], "url": url,
                  "knowsAbout": [n for n, _ in m["radar"]], "hasCredential": [c for c, _ in m["certs"]],
                  "memberOf": {"@type": "Organization", "name": "ProsperGenics", "url": SITE}}
        html = PAGE.format(
            site_header=site_chrome.header("../../"), site_footer=site_chrome.footer("../../"),
            chrome_css=site_chrome.CSS, chrome_js=site_chrome.JS, style=bp.STYLE, extra=STYLE_EXTRA,
            head_meta=meta, jsonld=json.dumps(jsonld, indent=2), name=m["name"], role=m["role"], quote=m["quote"], story=m["story"],
            initial=m["initial"], shield=SHIELD, location=m["location"], languages=" · ".join(m["languages"]),
            available=m["contact"]["available"], pgp=m["contact"]["pgp"],
            ribbon='<span class="ribbon">Example profile · fictional data</span>' if m.get("example") else "",
            stats="".join(f"<li><strong>{a}</strong><span>{b}</span></li>" for a, b in m["stats"]),
            focus="".join(f'<li class="card" data-n="{i+1}"><h3>{t}</h3><p>{d}</p></li>' for i, (t, d) in enumerate(m["focus"])),
            radar=radar_svg(m["radar"]),
            certs="".join(f'<div class="cert"><i>{c[:5]}</i><div><b>{c}</b><small>{o}</small></div></div>' for c, o in m["certs"]),
            disclosures="".join(f'<li><span class="yr">{y}</span><h3>{t}<span class="sev {LEVEL[s]}">{s}</span></h3><p>{d}</p></li>' for y, t, d, s in m["disclosures"]),
            engagements="".join(f'<div class="card"><h3>{t}</h3><div class="when">{w}</div><p>{d}</p></div>' for t, w, d in m["engagements"]),
        )
        write(os.path.join(HERE, "..", "security-experts", m["slug"], "index.html"), html)
        chips = "".join(f'<span class="chip">{n}</span>' for n, _ in sorted(m["radar"], key=lambda x: -x[1])[:3])
        cards += (f'<a class="pcard" href="{m["slug"]}/"><div class="av">{m["initial"]}</div><h2>{m["name"]}</h2>'
                  f'<div class="r">{m["role"]}</div><p>{m["quote"]}</p><div class="chips">{chips}</div></a>')
    meta = bp.head_meta(f"{SITE}/security-experts/", "Security experts · ProsperGenics", "Security experts.", f"{SITE}/wp-content/themes/prospergenics-2026/assets/og-image.jpg")
    write(os.path.join(HERE, "..", "security-experts", "index.html"), LIST.format(
        site_header=site_chrome.header("../"), site_footer=site_chrome.footer("../"),
        chrome_css=site_chrome.CSS, chrome_js=site_chrome.JS, style=bp.STYLE, head_meta=meta, cards=cards))
    print(f"built {len(SECURITY_EXPERTS)} security expert(s)")


if __name__ == "__main__":
    build()
