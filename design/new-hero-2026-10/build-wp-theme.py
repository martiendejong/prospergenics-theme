#!/usr/bin/env python3
"""
Generate the "Prospergenics 2026" WordPress theme from the static design in THIS folder.

    python build-wp-theme.py

Output: ../../wp-theme/prospergenics-2026/
  front-page.php   <- index.html        (homepage, markup/CSS/JS preserved 1:1)
  page-about.php   <- about/index.html  (used automatically for the page with slug "about")
  *.php            <- wp/*.php          (hand-written WP templates + functions.php, copied verbatim)
  assets/          <- assets/
  style.css                            (theme header; everything else is in wp/)

Personal profile pages (people/<slug>/index.html) and the two list pages
(experts/, community/) are static and deploy straight into public_html/ - see
deploy-wp-theme-vimexx.py; they are not theme templates.

The conversion only rewrites asset URLs to the theme directory, inserts the
mandatory wp_head()/wp_footer() hooks and swaps the static site header/footer blocks for
the PHP-rendered ones (inc/site-chrome.php, same nav.json/CSS/JS). Everything else stays byte-identical so
the interactive front-end (slider, parallax, scroll effects) keeps working as-is.
Re-run after every design change, then deploy with deploy-wp-theme-to-test.py.
"""
import os, re, shutil
from urllib.parse import unquote

HERE = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.normpath(os.path.join(HERE, "..", "..", "wp-theme", "prospergenics-2026"))
TPL = "<?php echo esc_url( get_template_directory_uri() ); ?>"
HOME = "<?php echo esc_url( home_url( '/' ) ); ?>"


def convert(html, asset_prefix):
    # WP hooks, with the original markup untouched otherwise
    html = html.replace('<html lang="en">', '<html <?php language_attributes(); ?>>', 1)
    html = html.replace('<html lang="en" class="no-js">',
                        '<html class="no-js" <?php language_attributes(); ?>>', 1)
    html = html.replace("</head>", "<?php wp_head(); ?>\n</head>", 1)
    # wp_body_open right after <body>, as in header.php (plugins hook in there; ARC-19)
    # (the tag on its own line: "<body>" also appears inside a CSS comment)
    html, found = re.subn(r"^<body>$", "<body>\n<?php wp_body_open(); ?>", html, count=1, flags=re.M)
    if not found:
        raise SystemExit("<body> line not found")
    html = html.replace("</body>", "<?php wp_footer(); ?>\n</body>", 1)
    # The ProsperGenics Daily teaser (pg-news plugin): marker in index.html -> action hook (no output without the plugin)
    html = re.sub(r"<!-- PG_NEWS_FRONT[^>]*?-->", "<?php do_action('pg_news_front'); ?>", html)
    # asset URLs -> theme directory (src/href/CSS url()/JS string literals)
    html = html.replace("https://test.prospergenics.com/assets/", f"{TPL}/assets/")
    html = html.replace(f"'{asset_prefix}assets/", f"'{TPL}/assets/")
    html = html.replace(f'"{asset_prefix}assets/', f'"{TPL}/assets/')
    html = html.replace(f"url('{asset_prefix}assets/", f"url('{TPL}/assets/")
    # og:url: static design URL -> WordPress home_url() so the tag is correct on every environment
    html = html.replace(
        'property="og:url" content="https://test.prospergenics.com/"',
        'property="og:url" content="' + HOME + '"',
    )
    return html


def php_chrome(html, header_args):
    """The static header/footer blocks (site_chrome.py) -> the same chrome rendered by
    inc/site-chrome.php, so WordPress pages know who is logged in (account links, admin bar)."""
    def swap(text, name, php):
        pattern = re.compile(r"<!-- site-chrome:%s -->.*?<!-- /site-chrome:%s -->" % (name, name), re.S)
        if not pattern.search(text):
            raise SystemExit(f"site-chrome:{name} block not found")
        return pattern.sub(lambda _m: f"<!-- site-chrome:{name} (inc/site-chrome.php) -->\n  {php}", text, count=1)
    # after the header (so the skip link stays the first Tab stop): member notices such as the
    # email-verification banner, the same hook header.php fires (ARC-19)
    html = swap(html, "header", f"<?php echo prospergenics_2026_site_header( {header_args} ); // phpcs:ignore WordPress.Security.EscapeOutput ?>\n  <?php do_action( 'prospergenics_2026_after_site_header' ); ?>")
    html = swap(html, "footer", "<?php echo prospergenics_2026_site_footer(); // phpcs:ignore WordPress.Security.EscapeOutput ?>")
    # the CoachOS chat gets the team facts and who is logged in as page context (inc/coach-context.php)
    coach = re.compile(r"<!-- coach:embed -->.*?<!-- /coach:embed -->", re.S)
    return coach.sub(lambda _m: "<?php echo prospergenics_2026_coach_embed(); // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped in inc/coach-context.php ?>", html, count=1)


def contact_php(encoded):
    """href for /contact/?subject=<encoded> on the static page -> the same URL from the PHP helper."""
    subject = unquote(encoded)
    if not re.fullmatch(r"[A-Za-z0-9 ,.-]+", subject):
        raise SystemExit(f"unexpected contact subject: {subject!r}")
    return f"href=\"<?php echo esc_url( prospergenics_2026_contact_url( '{subject}' ) ); ?>\""


def inline_fonts(html):
    """The homepage's fonts.css <link> -> the same @font-face rules inline (card #7223): one render-blocking
    request less before the first paint and before the browser knows the font URLs. assets/fonts/fonts.css
    stays the one source (the other templates still link it)."""
    link = f'<link rel="stylesheet" href="{TPL}/assets/fonts/fonts.css" />'
    if html.count(link) != 1:
        raise SystemExit("index.html: the fonts.css <link> was not found once")
    with open(os.path.join(HERE, "assets", "fonts", "fonts.css"), encoding="utf-8") as f:
        css = re.sub(r"/\*.*?\*/\s*", "", f.read(), flags=re.S).strip()
    urls = css.count("url(")
    css, n = re.subn(r"url\('([a-z0-9-]+\.woff2)'\)", lambda m: f"url('{TPL}/assets/fonts/{m.group(1)}')", css)
    if not n or n != urls:
        raise SystemExit("fonts.css: unexpected url() in an @font-face rule")
    return html.replace(link, '<style id="pg-fonts">/* assets/fonts/fonts.css, inlined by build-wp-theme.py (#7223) */\n' + css + "\n</style>", 1)


def build():
    if os.path.isdir(OUT):
        shutil.rmtree(OUT)
    os.makedirs(OUT)

    # homepage
    with open(os.path.join(HERE, "index.html"), encoding="utf-8") as f:
        home = php_chrome(convert(f.read(), ""), "array( 'autohide' => true )")
    if "prospergenics_2026_coach_embed()" not in home:
        raise SystemExit("coach:embed block not found in index.html")
    home = home.replace('href="about/"', f'href="{HOME}about/"')
    home = home.replace('href="people/', f'href="{HOME}people/')
    home = home.replace('href="experts/"', f'href="{HOME}experts/"')
    home = home.replace('href="community/"', f'href="{HOME}community/"')
    # contact buttons (/contact/?subject=...) -> the theme's helper, prospergenics_2026_contact_url()
    home = re.sub(r'href="/contact/\?subject=([^"&]+)"', lambda m: contact_php(m.group(1)), home)
    home = inline_fonts(home)
    with open(os.path.join(OUT, "front-page.php"), "w", encoding="utf-8", newline="\n") as f:
        f.write("<?php /* Front page - generated from design/new-hero-2026-10/index.html by build-wp-theme.py; edit the source, not this file. */ ?>\n" + home)

    # about page (template auto-applies to the page with slug "about")
    with open(os.path.join(HERE, "about", "index.html"), encoding="utf-8") as f:
        about = php_chrome(convert(f.read(), "../"), "array( 'current' => 'About' )")
    about = about.replace('href="../"', f'href="{HOME}"')
    about = about.replace('href="./"', f'href="{HOME}about/"')
    about = about.replace('href="../#', f'href="{HOME}#')
    # its own address for sharing (card #7233), on whichever site WordPress runs
    if about.count('<meta property="og:url" content="https://test.prospergenics.com/about/" />') != 1:
        raise SystemExit("about/index.html: og:url not found")
    about = about.replace('<meta property="og:url" content="https://test.prospergenics.com/about/" />',
                          "<meta property=\"og:url\" content=\"<?php echo esc_url( home_url( '/about/' ) ); ?>\" />")
    with open(os.path.join(OUT, "page-about.php"), "w", encoding="utf-8", newline="\n") as f:
        f.write("<?php /* About page - generated from design/new-hero-2026-10/about/index.html by build-wp-theme.py; edit the source, not this file. */ ?>\n" + about)

    shutil.copytree(os.path.join(HERE, "assets"), os.path.join(OUT, "assets"))

    # hand-written WP templates (e.g. single.php for posts/courses): copied verbatim
    wp_src = os.path.join(HERE, "wp")
    if os.path.isdir(wp_src):
        for fn in os.listdir(wp_src):
            if fn.endswith(".php"):
                shutil.copy(os.path.join(wp_src, fn), os.path.join(OUT, fn))
        # theme modules required by functions.php (security, SEO, contact form, ...)
        if os.path.isdir(os.path.join(wp_src, "inc")):
            shutil.copytree(os.path.join(wp_src, "inc"), os.path.join(OUT, "inc"))

    with open(os.path.join(OUT, "style.css"), "w", encoding="utf-8", newline="\n") as f:
        f.write("""/*
Theme Name: Prospergenics 2026
Theme URI: https://prospergenics.com
Author: Prospergenics Team
Description: 2026 redesign - interactive hero with showcase slider, parallax and scroll effects, plus the About narrative page. All page CSS/JS lives inline in the templates (generated from design/new-hero-2026-10 in the prospergenics-theme repo).
Version: 1.0.0
Requires PHP: 7.4
License: GNU General Public License v2 or later
Text Domain: prospergenics-2026
*/
""")

    # functions.php, index.php, page.php, 404.php, header.php, footer.php, searchform.php
    # and single.php all live in wp/ and are copied verbatim above.

    n = sum(len(fs) for _, _, fs in os.walk(OUT))
    print(f"built {OUT} ({n} files)")


if __name__ == "__main__":
    build()
