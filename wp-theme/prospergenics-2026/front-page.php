<?php /* Front page - generated from design/new-hero-2026-10/index.html by build-wp-theme.py; edit the source, not this file. */ ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>ProsperGenics — Create value</title>
<!-- og:/twitter: title, description, url and image are printed once by the theme (inc/seo.php, wp_head); cards 6528/5322 -->
<meta property="og:image:width" content="1200" />
<meta property="og:image:height" content="630" />
<meta property="og:locale" content="en_US" />
<link rel="icon" type="image/png" sizes="32x32" href="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/favicon-32x32.png" />
<link rel="icon" type="image/png" sizes="16x16" href="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/favicon-16x16.png" />
<link rel="apple-touch-icon" sizes="180x180" href="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/apple-touch-icon.png" />
<link rel="shortcut icon" href="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/favicon.ico" />
<!-- the LCP image (card #7223): phones up to 480px get a centre crop of the hero photo, 1200x580 (118 KB instead of
     220 KB, the same framing); each preload only for the width its CSS uses, so no phone fetches both -->
<link rel="preload" as="image" href="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/hero-top-mobile.webp" fetchpriority="high" media="(max-width: 480px)" />
<link rel="preload" as="image" href="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/hero-top.webp" fetchpriority="high" media="(min-width: 480.02px)" />
<link rel="preload" href="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/fonts/gabarito-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin />
<link rel="preload" href="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/fonts/inter-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin />
<style id="pg-fonts">/* assets/fonts/fonts.css, inlined by build-wp-theme.py (#7223) */
@font-face { font-family: 'Gabarito'; font-style: normal; font-display: swap; font-weight: 700; src: url('<?php echo esc_url( get_template_directory_uri() ); ?>/assets/fonts/gabarito-latin-700-normal.woff2') format('woff2'); unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD; }
@font-face { font-family: 'Gabarito'; font-style: normal; font-display: swap; font-weight: 800; src: url('<?php echo esc_url( get_template_directory_uri() ); ?>/assets/fonts/gabarito-latin-800-normal.woff2') format('woff2'); unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD; }
@font-face { font-family: 'Gabarito'; font-style: normal; font-display: swap; font-weight: 900; src: url('<?php echo esc_url( get_template_directory_uri() ); ?>/assets/fonts/gabarito-latin-900-normal.woff2') format('woff2'); unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD; }
@font-face { font-family: 'Sora'; font-style: normal; font-display: swap; font-weight: 400; src: url('<?php echo esc_url( get_template_directory_uri() ); ?>/assets/fonts/sora-latin-400-normal.woff2') format('woff2'); unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD; }
@font-face { font-family: 'Sora'; font-style: normal; font-display: swap; font-weight: 500; src: url('<?php echo esc_url( get_template_directory_uri() ); ?>/assets/fonts/sora-latin-500-normal.woff2') format('woff2'); unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD; }
@font-face { font-family: 'Sora'; font-style: normal; font-display: swap; font-weight: 600; src: url('<?php echo esc_url( get_template_directory_uri() ); ?>/assets/fonts/sora-latin-600-normal.woff2') format('woff2'); unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD; }
@font-face { font-family: 'Sora'; font-style: normal; font-display: swap; font-weight: 700; src: url('<?php echo esc_url( get_template_directory_uri() ); ?>/assets/fonts/sora-latin-700-normal.woff2') format('woff2'); unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD; }
@font-face { font-family: 'Sora'; font-style: normal; font-display: swap; font-weight: 800; src: url('<?php echo esc_url( get_template_directory_uri() ); ?>/assets/fonts/sora-latin-800-normal.woff2') format('woff2'); unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD; }
@font-face { font-family: 'Inter'; font-style: normal; font-display: swap; font-weight: 400; src: url('<?php echo esc_url( get_template_directory_uri() ); ?>/assets/fonts/inter-latin-400-normal.woff2') format('woff2'); unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD; }
@font-face { font-family: 'Inter'; font-style: normal; font-display: swap; font-weight: 500; src: url('<?php echo esc_url( get_template_directory_uri() ); ?>/assets/fonts/inter-latin-500-normal.woff2') format('woff2'); unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD; }
@font-face { font-family: 'Inter'; font-style: normal; font-display: swap; font-weight: 600; src: url('<?php echo esc_url( get_template_directory_uri() ); ?>/assets/fonts/inter-latin-600-normal.woff2') format('woff2'); unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD; }
</style>
<style>
  h1, h2, h3 { font-family: 'Gabarito', sans-serif !important; }
  :root {
    /* ProsperGenics palette — deep forest → vivid growth green */
    --ink:        #0b2016;   /* near-black forest, for the big type */
    --green-900:  #0f3d28;
    --green-700:  #1a7a46;
    --green-600:  #22a65a;
    --green-500:  #34c759;   /* the "growth" accent */
    --green-300:  #86e0a6;
    --green-100:  #d9f5e3;
    --accent-end: #1f9a55;   /* lightest stop of the accent heading gradient: 3.4:1 on paper (UX-15; #86e0a6 was 1.5:1) */
    --paper:      #f4faf6;   /* off-white with a green whisper */
    --paper-2:    #eaf5ee;
    --line:       rgba(15,61,40,.12);
    --muted:      #4a6555;
    --white:      #ffffff;
    --shadow:     0 24px 60px -20px rgba(11,32,22,.35);
    --radius:     28px;
    --ease:       cubic-bezier(.22,.61,.36,1);
  }

  * { box-sizing: border-box; margin: 0; padding: 0; }
  html { scroll-behavior: smooth; }
  body {
    font-family: 'Inter', system-ui, sans-serif;
    color: var(--ink);
    background: var(--paper);
    -webkit-font-smoothing: antialiased;
    overflow-x: hidden;
  }
  /* No sideways scrolling, ever. body { overflow-x: hidden } alone is passed on to the viewport,
     which still scrolls sideways when something pokes out: by script, by focusing an off-screen
     link, and with touch or a trackpad in Safari. With the root clipping instead, body is no
     scroll container, so sticky headers keep working and there is nothing to scroll to. */
  @supports (overflow: clip) {
    html { overflow-x: hidden; }
    body { overflow-x: clip; }
  }

  /* site-chrome:css */

  /* ── site header + footer: wp/inc/site-chrome/site-chrome.css, the one copy for every page type ──
     WordPress prints it from inc/site-chrome.php (inner pages and the jengo-listings takeover);
     site_chrome.py copies it into index.html, about/index.html and the people/experts/community pages.
     Literal colours and every rule scoped under .site-header / .site-footer, so pages whose own
     stylesheets reuse .pg-nav, .brand, .nav-links or .nav-cta (the jengo-listings plugin) can't change it. */
  /* the focus ring, one token for every page type (audit UX-9): green-700 is 5.07:1 on paper,
     5.36:1 on white; dark green surfaces (the footer, the inner-page heroes) switch it to white,
     >= 4.1:1 on every green they use. Page styles use var(--focus-ring, #1a7a46). */
  :root { --focus-ring: #1a7a46; }
  .site-footer, .post-hero { --focus-ring: #fff; }
  .site-header :focus-visible, .site-footer :focus-visible, .skip-link:focus-visible { outline: 3px solid var(--focus-ring); outline-offset: 3px; }
  /* skip link (audit UX-16): first in <body> on every page, off screen until it has focus */
  .skip-link { position: fixed; top: calc(12px + var(--wp-admin--admin-bar--height, 0px)); left: 16px; z-index: 100000; padding: 12px 18px; border-radius: 10px; background: #0f3d28; color: #fff; font: 600 15px/1.2 'Inter', system-ui, sans-serif; text-decoration: none; transform: translateY(calc(-100% - 24px - var(--wp-admin--admin-bar--height, 0px))); }
  .skip-link:focus { transform: none; }
  /* where the target is a whole banner or breadcrumb given tabindex="-1" (jengo-listings, #7227) */
  #main[tabindex="-1"]:focus { outline: none; }
  /* the skip link scrolls #main to the top of the window, which is under the sticky header (76px,
     69px from 880px down, plus the admin bar): on the jengo-listings course and lesson pages the
     breadcrumb at the top of the banner, the next Tab stop, was hidden there (#7761). Elsewhere
     #main starts below the header anyway, so the skip no longer scrolls at all. */
  :root { --header-h: 76px; }
  @media (max-width: 880px) { :root { --header-h: 69px; } }
  #main { scroll-margin-top: calc(var(--header-h) + var(--wp-admin--admin-bar--height, 0px)); }
  /* and when the browser scrolls a breadcrumb link into view itself (Tab pressed while the plugin's
     smooth skip scroll still runs, Shift+Tab back up), it stops below the header as well */
  .pg-breadcrumb.pg-crumbs a { scroll-margin-top: calc(var(--header-h) + 12px + var(--wp-admin--admin-bar--height, 0px)); }
  .site-header { position: sticky; top: 0; z-index: 50; box-sizing: border-box; width: 100%; max-width: none; margin: 0; display: flex; align-items: center; gap: 28px; min-height: 76px; padding: 14px clamp(20px, 5vw, 72px); background: rgba(244,250,246,.94); -webkit-backdrop-filter: blur(14px); backdrop-filter: blur(14px); border: 0; border-bottom: 1px solid rgba(15,61,40,.12); font-family: 'Inter', system-ui, sans-serif; transition: transform .3s cubic-bezier(.22,.61,.36,1); }
  .site-header *, .site-header *::before, .site-header *::after { box-sizing: border-box; }
  .site-header .brand { display: flex; align-items: center; gap: 10px; flex-shrink: 0; margin: 0 auto 0 0; padding: 0; text-decoration: none; }
  .site-header .brand img { height: 40px; width: auto; display: block; }
  .site-header .brand-text { font-family: 'Sora', sans-serif; font-weight: 800; font-size: 20px; line-height: 1; color: #0f3d28; letter-spacing: -.02em; white-space: nowrap; }
  .site-header .nav-links { display: flex; align-items: center; gap: 28px; margin: 0; padding: 0; }
  .site-header .nav-links a { font-size: 15px; font-weight: 500; line-height: 1.2; color: #0f3d28; text-decoration: none; white-space: nowrap; opacity: .8; padding: 4px 0; box-shadow: none; transition: opacity .2s; }
  .site-header .nav-links a:hover, .site-header .nav-links a:focus-visible { opacity: 1; }
  /* the current section (aria-current, set by the shared nav render on every page type): underline
     only, no bolder weight, so links never shift between pages */
  .site-header .nav-links a[aria-current="page"] { opacity: 1; box-shadow: inset 0 -2px 0 #1a7a46; }
  .site-header .nav-account { position: relative; display: flex; align-items: center; gap: 18px; flex-shrink: 0; }
  .site-header .nav-account-link { font-size: 15px; font-weight: 500; line-height: 1.2; color: #0f3d28; text-decoration: none; white-space: nowrap; opacity: .8; transition: opacity .2s; }
  .site-header .nav-account-link:hover, .site-header .nav-account-link:focus-visible { opacity: 1; }
  .site-header .nav-account-join { font-weight: 600; color: #1a7a46; opacity: 1; }
  .site-header .nav-account-toggle { display: inline-flex; align-items: center; gap: 8px; margin: 0; padding: 2px; border: 0; border-radius: 999px; background: transparent; color: #0f3d28; font: 500 15px/1.2 'Inter', system-ui, sans-serif; white-space: nowrap; cursor: pointer; }
  .site-header .nav-account-toggle::after { content: ""; width: 7px; height: 7px; margin: 0 4px 0 2px; border-right: 1.5px solid currentColor; border-bottom: 1.5px solid currentColor; transform: translateY(-2px) rotate(45deg); transition: transform .2s; }
  .site-header .nav-account-toggle[aria-expanded="true"]::after { transform: translateY(2px) rotate(225deg); }
  .site-header .nav-account-toggle img, .site-header .nav-account-initial { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; flex-shrink: 0; }
  .site-header .nav-account-initial { display: inline-flex; align-items: center; justify-content: center; background: #d9f5e3; color: #0f3d28; font-weight: 700; font-size: 14px; }
  .site-header .nav-account-menu { position: absolute; top: calc(100% + 14px); right: 0; z-index: 2; display: grid; min-width: 210px; padding: 6px; background: #fff; border: 1px solid rgba(15,61,40,.12); border-radius: 14px; box-shadow: 0 24px 60px -20px rgba(11,32,22,.35); }
  .site-header .nav-account-menu[hidden] { display: none; }
  .site-header .nav-account-menu a { display: flex; align-items: center; min-height: 42px; padding: 0 12px; border-radius: 10px; font-size: 15px; font-weight: 500; color: #0f3d28; text-decoration: none; white-space: nowrap; }
  .site-header .nav-account-menu a:hover, .site-header .nav-account-menu a:focus-visible { background: #eaf5ee; }
  .site-header .nav-cta { display: inline-flex; align-items: center; flex-shrink: 0; margin: 0; font-family: 'Sora', sans-serif; font-weight: 600; font-size: 14px; line-height: 1.2; padding: 10px 18px; border-radius: 999px; border: 1.5px solid #1a7a46; color: #0f3d28; background: transparent; text-decoration: none; white-space: nowrap; cursor: pointer; transition: background .2s, color .2s; }
  .site-header .nav-cta:hover { background: #1a7a46; color: #fff; }
  .site-header .nav-toggle { display: none; flex-shrink: 0; width: 44px; height: 44px; margin: 0; padding: 0; border-radius: 12px; border: 1.5px solid rgba(15,61,40,.12); background: #fff; cursor: pointer; align-items: center; justify-content: center; -webkit-tap-highlight-color: transparent; }
  .site-header .nav-toggle[aria-expanded="true"] { background: #eaf5ee; border-color: #86e0a6; }
  .site-header .nav-toggle-bars, .site-header .nav-toggle-bars::before, .site-header .nav-toggle-bars::after { display: block; width: 20px; height: 2px; border-radius: 2px; background: #0f3d28; transition: transform .2s cubic-bezier(.22,.61,.36,1), opacity .2s; }
  .site-header .nav-toggle-bars { position: relative; }
  .site-header .nav-toggle-bars::before, .site-header .nav-toggle-bars::after { content: ""; position: absolute; left: 0; }
  .site-header .nav-toggle-bars::before { top: -6px; }
  .site-header .nav-toggle-bars::after { top: 6px; }
  .site-header .nav-toggle[aria-expanded="true"] .nav-toggle-bars { background: transparent; }
  .site-header .nav-toggle[aria-expanded="true"] .nav-toggle-bars::before { transform: translateY(6px) rotate(45deg); }
  .site-header .nav-toggle[aria-expanded="true"] .nav-toggle-bars::after { transform: translateY(-6px) rotate(-45deg); }
  .site-header .nav-panel { position: absolute; top: 100%; left: 12px; right: 12px; margin-top: 6px; max-height: calc(100vh - 100px); overflow-y: auto; background: #fff; border: 1px solid rgba(15,61,40,.12); border-radius: 18px; box-shadow: 0 24px 60px -20px rgba(11,32,22,.35); padding: 10px; }
  .site-header .nav-panel[hidden] { display: none; }
  .site-header .nav-panel nav { display: grid; }
  .site-header .nav-panel a { display: flex; align-items: center; min-height: 48px; padding: 0 14px; border-radius: 12px; font-size: 17px; font-weight: 500; color: #0f3d28; text-decoration: none; opacity: 1; }
  .site-header .nav-panel a:hover, .site-header .nav-panel a:focus-visible { background: #eaf5ee; }
  .site-header .nav-panel a[aria-current="page"] { background: #eaf5ee; box-shadow: inset 3px 0 0 #1a7a46; }
  .site-header .nav-panel .nav-panel-account { display: grid; margin-top: 6px; padding-top: 6px; border-top: 1px solid rgba(15,61,40,.12); }
  .site-header .nav-panel .nav-panel-cta { margin-top: 6px; justify-content: center; background: #1a7a46; color: #fff; font-family: 'Sora', sans-serif; font-weight: 600; }
  .site-header .nav-panel .nav-panel-cta:hover { background: #0f3d28; }
  /* below 1181px the links and account links move into the menu, so the bar always stays one row */
  @media (max-width: 1180px) {
    .site-header { gap: 16px; }
    .site-header .nav-links, .site-header .nav-account { display: none; }
    .site-header .nav-toggle { display: inline-flex; }
  }
  @media (min-width: 1181px) { .site-header .nav-panel { display: none !important; } }
  @media (max-width: 880px) {
    .site-header { min-height: 68px; padding: 12px 16px; }
    .site-header > .nav-cta { display: none; }
    .site-header .brand img { height: 36px; }
  }
  /* homepage: fixed over the hero, visible at load, hidden while scrolling down (site-chrome.js) */
  .site-header--autohide { position: fixed; left: 0; right: 0; }
  .site-header--autohide.is-hidden { transform: translateY(calc(-100% - 60px)); }
  /* keyboard users always see where focus is, even before the script runs */
  .site-header--autohide.is-hidden:focus-within { transform: none; }
  /* below the WordPress admin bar (32px, 46px from 782px down; it scrolls away below 601px) */
  .site-header--adminbar { top: 32px; }
  @media (max-width: 782px) { .site-header--adminbar { top: 46px; } }
  @media (max-width: 600px) { .site-header--adminbar:not(.site-header--autohide) { top: 0; } }
  @media (prefers-reduced-motion: reduce) { .site-header, .site-header * { transition: none !important; } }

  .site-footer { background: #0f3d28; color: rgba(255,255,255,.78); margin: clamp(48px, 7vw, 96px) 0 0; padding: 0; border: 0; font-family: 'Inter', system-ui, sans-serif; }
  .site-footer *, .site-footer *::before, .site-footer *::after { box-sizing: border-box; }
  .site-footer .site-footer-inner { max-width: 1500px; margin: 0 auto; padding: clamp(40px, 5vw, 64px) clamp(20px, 5vw, 72px) 28px; display: grid; grid-template-columns: minmax(0, 1.4fr) repeat(3, minmax(0, 1fr)); gap: 32px 40px; }
  .site-footer .f-brand { display: grid; gap: 14px; align-content: start; }
  .site-footer .f-brand img { height: 44px; width: auto; background: #f4faf6; border-radius: 10px; padding: 4px; }
  .site-footer .f-brand p { font-size: 15px; line-height: 1.6; max-width: 34ch; color: rgba(255,255,255,.78); margin: 0; text-shadow: none; }
  .site-footer h2 { font-family: 'Sora', sans-serif !important; font-size: 13px; font-weight: 700; line-height: 1.3; letter-spacing: .1em; text-transform: uppercase; color: #86e0a6; margin: 0 0 14px; text-shadow: none; }
  .site-footer ul { list-style: none; display: grid; gap: 10px; margin: 0; padding: 0; }
  .site-footer li { margin: 0; padding: 0; }
  .site-footer a { color: #fff; text-decoration: none; font-size: 15px; line-height: 1.4; }
  .site-footer a:hover { text-decoration: underline; }
  .site-footer .site-footer-base { max-width: 1500px; margin: 0 auto; padding: 18px clamp(20px, 5vw, 72px) 28px; border-top: 1px solid rgba(255,255,255,.14); display: flex; flex-wrap: wrap; gap: 10px 28px; font-size: 13.5px; }
  .site-footer .site-footer-base nav { display: flex; flex-wrap: wrap; gap: 8px 20px; }
  .site-footer .site-footer-base a { font-size: 13.5px; color: rgba(255,255,255,.85); }
  @media (max-width: 880px) {
    .site-footer .site-footer-inner { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .site-footer .f-brand { grid-column: 1 / -1; }
  }

  /* jengo-listings breadcrumb (inc/site-chrome.php, prospergenics_2026_listings_breadcrumb): no pale
     strip of its own. On green banners it sits inside, above the title and aligned with it; on the
     light list pages it lines up with the page header. */
  .pg-breadcrumb.pg-crumbs { line-height: 1.4; }
  .pg-breadcrumb.pg-crumbs a { border-radius: 4px; }
  .pg-breadcrumb.pg-crumbs a:hover { text-decoration: underline; text-underline-offset: 3px; }
  .pg-breadcrumb.pg-crumbs a:focus-visible { outline: 3px solid var(--focus-ring, #1a7a46); outline-offset: 2px; }
  .pg-breadcrumb.pg-crumbs [aria-current="page"] { font-weight: 600; color: var(--green-900, #0f3d24); }
  .pg-breadcrumb.pg-crumbs--light { max-width: 1500px; padding: 18px clamp(24px, 5vw, 72px) 0; }
  .pg-hero--crumbs.dir-hero, .pg-hero--crumbs.course-hero { padding-top: clamp(22px, 2.6vw, 34px); }
  .pg-hero--crumbs.learn-hero { padding-top: clamp(18px, 2.2vw, 28px); }
  .pg-breadcrumb.pg-crumbs--on-hero {
    --focus-ring: #fff;
    max-width: none; margin: 0 0 clamp(26px, 3.6vw, 52px); padding: 0; flex: 0 0 100%;
    font-size: 13.5px; color: rgba(255,255,255,.9);
  }
  .dir-hero-inner > .pg-breadcrumb.pg-crumbs--on-hero { margin-bottom: clamp(2px, 1vw, 10px); }
  .learn-hero-inner > .pg-breadcrumb.pg-crumbs--on-hero { margin-bottom: clamp(16px, 2vw, 24px); }
  .pg-breadcrumb.pg-crumbs--on-hero a { color: rgba(255,255,255,.9); }
  .pg-breadcrumb.pg-crumbs--on-hero a:hover { color: #fff; }
  .pg-breadcrumb.pg-crumbs--on-hero .sep { opacity: .6; }
  .pg-breadcrumb.pg-crumbs--on-hero [aria-current="page"] { color: #fff; }

  /* the instructor on a jengo-listings course page, linked to their /people/ page (inc/listings-pages.php,
     card #6524): underlined in the badge's own white on the green banner, in green in "Course details" */
  .ch-badge a, .lh-badge a { color: inherit; text-decoration: underline; text-underline-offset: 3px; border-radius: 4px; }
  .ch-badge a:focus-visible, .lh-badge a:focus-visible { outline: 3px solid #fff; outline-offset: 2px; }
  .sc-row .val a { color: #1a7a46; text-decoration: underline; text-underline-offset: 3px; border-radius: 4px; }
  .sc-row .val a:hover { color: #0f3d28; }
  .sc-row .val a:focus-visible { outline: 3px solid #1a7a46; outline-offset: 2px; }

  /* no photo or logo: the branded pattern of the /courses/ cards (assets/platform/courses.css, audit
     UX-8, card #6538) instead of a big single letter: the ProsperGenics sprout on the brand green,
     with one of three textures (pg-pattern--1..3, picked by slug). Here for every page type: the
     jengo-listings cards (inc/listings-pages.php, inc/members-directory.php), the homepage slider and
     the static people/, experts/ and community/ pages (people/build-profiles.py). Decorative
     (aria-hidden): the name is always next to it. Literal colours, as in the rest of this file. */
  .pg-pattern { display: block; width: 100%; height: 100%; min-height: 120px; background-color: #0f3d28; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64' fill='none' stroke='white' stroke-opacity='.6' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M32 52V24'/%3E%3Cpath d='M32 34c-9 0-15-6-15-14 9 0 15 6 15 14z'/%3E%3Cpath d='M32 28c0-8 6-14 14-14 0 8-6 14-14 14z'/%3E%3Cpath d='M32 52l-9 5M32 52l9 5M32 52v7'/%3E%3Ccircle cx='22' cy='58' r='1.6'/%3E%3Ccircle cx='42' cy='58' r='1.6'/%3E%3C/svg%3E"), var(--pg-texture), linear-gradient(140deg, #0f3d28, #1a7a46 70%, #1d8e4f); background-repeat: no-repeat, repeat, no-repeat; background-position: center, 0 0, 0 0; background-size: clamp(48px, 22%, 96px) auto, var(--pg-texture-size), cover; }
  .pg-pattern--1 { --pg-texture: radial-gradient(rgba(255,255,255,.14) 1.5px, transparent 1.7px); --pg-texture-size: 18px 18px; }
  .pg-pattern--2 { --pg-texture: repeating-linear-gradient(135deg, rgba(255,255,255,.08) 0 2px, transparent 2px 16px); --pg-texture-size: auto; }
  .pg-pattern--3 { --pg-texture: repeating-radial-gradient(circle at 85% 15%, rgba(255,255,255,.09) 0 2px, transparent 2px 22px); --pg-texture-size: auto; }
  /* filling its frame edge to edge: a jengo-listings card thumb (152px, the status pill on top), the
     homepage slider portrait, the profile portrait and the experts/community card picture */
  .dc-thumb > .pg-pattern, .fc-portrait > .pg-pattern, .p-portrait > .pg-pattern, .pc-media > .pg-pattern { position: absolute; inset: 0; min-height: 0; }
  .dc-thumb > .dc-status { z-index: 1; }

  /* jengo-listings search box (/members/, /tools/, /services/, /partners/, card #7234): the plugin
     drops the input's outline and only tints the top and bottom border on focus (its clip-path cuts
     the slanted sides away), so focus was invisible. The site's 3px ring instead: the box goes
     square while it has focus, so the clip-path can't cut the ring; #1a7a46 is 5.07:1 on paper. */
  .search-wrap .search-box:focus-within { clip-path: none; border-color: #1a7a46; outline: 3px solid var(--focus-ring, #1a7a46); outline-offset: 2px; }

  /* the accent words of the jengo-listings list headings ("Members who create value", /tools/,
     /services/, /partners/, card #7235): the plugin fades them to #34c759 and #86e0a6 (2.1:1 and
     1.6:1 on paper); the homepage's accent gradient instead, #1a7a46 to #1f9a55 (5.07:1 and 3.4:1).
     Only the image: the plugin's background-clip: text stays. */
  header.pg-header h1 .accent { background-image: linear-gradient(100deg, #1a7a46 0%, #1f9a55 100%); }

  /* /site-chrome:css */
  :focus-visible { outline: 3px solid var(--focus-ring); outline-offset: 3px; }
  /* homepage only: room under the footer for the fixed (compact) chat launcher at full scroll */
  .site-footer .site-footer-base { padding-bottom: 120px; }

  /* ─────────────────────────────  HERO  ───────────────────────────── */
  .hero { position: relative; max-width: 1500px; margin: 0 auto; padding: 0 clamp(24px, 5vw, 72px); }

  /* TOP half: message (left, on paper) + team photo fading in from ~30% */
  .hero-top { position: relative; min-height: 520px; display: flex; align-items: flex-start; padding-top: 130px; }
  .hero-top-photo {
    position: absolute; top: 0; bottom: 0; left: 50%; width: 100vw; transform: translateX(-50%);
    z-index: 0; pointer-events: none;
    background: url('<?php echo esc_url( get_template_directory_uri() ); ?>/assets/hero-top.webp') center 12% / cover no-repeat;
    opacity: .97;
    /* full screen width; soft fade at top + bottom into the paper. The top fade is short (9%, ~44px)
       so it never reaches the people's heads (Martien, 31 Oct). */
    -webkit-mask-image: linear-gradient(to bottom, transparent 0%, rgba(0, 0, 0, 0.35) 3%, rgba(0, 0, 0, 0.75) 6%, #000 9%, #000 80%, rgba(0, 0, 0, 0.8) 85%, rgba(0, 0, 0, 0.4) 90%, rgba(0, 0, 0, 0.1) 95%, transparent 100%);
            mask-image: linear-gradient(to bottom, transparent 0%, rgba(0, 0, 0, 0.35) 3%, rgba(0, 0, 0, 0.75) 6%, #000 9%, #000 80%, rgba(0, 0, 0, 0.8) 85%, rgba(0, 0, 0, 0.4) 90%, rgba(0, 0, 0, 0.1) 95%, transparent 100%);
  }
  /* BOTTOM half: slider on a plain (paper) background */
  .hero-bottom { position: relative; z-index: 5; padding: 30px 0 72px; display: flex; align-items: center; gap: clamp(40px, 6vw, 80px); }

  @media (max-width: 980px){
    .hero { padding: 0; }
    /* column-reverse + order values: full-bleed photo on top, headline below it */
    .hero-top { display: flex; flex-direction: column-reverse; min-height: 0; padding-top: 0; }
    .copy { order: 1; position: relative; z-index: 2; max-width: 100%; padding: 20px; }
    .copy::before { display: none; }            /* text is on clean bg on mobile; no halo needed */
    h1 { font-size: clamp(46px, 15vw, 72px); }
    .sub { font-size: clamp(17px, 4.6vw, 21px); max-width: 100%; margin-top: 18px; }
    .hero-top-photo {
      order: 2; position: relative; left: auto; right: auto; top: 0; margin: 0; transform: none;
      width: 100vw; height: 232px; border-radius: 0; opacity: 1;
      background-position: center 16%;
      /* soft paper fade at the top too, like desktop (Martien, 18 Nov): 7.5% of the 232px photo is ~17px,
         clear of the heads (~28px down at 360-430px) */
      -webkit-mask-image: linear-gradient(to bottom, transparent 0%, rgba(0, 0, 0, 0.35) 2.5%, rgba(0, 0, 0, 0.75) 5%, #000 7.5%, #000 84%, transparent 100%);
              mask-image: linear-gradient(to bottom, transparent 0%, rgba(0, 0, 0, 0.35) 2.5%, rgba(0, 0, 0, 0.75) 5%, #000 7.5%, #000 84%, transparent 100%);
    }
    .hero-bottom { padding: 20px; }
  }
  /* phones: the centre crop of the photo (same framing, as cover crops the sides anyway; #7223) */
  @media (max-width: 480px){ .hero-top-photo { background-image: url('<?php echo esc_url( get_template_directory_uri() ); ?>/assets/hero-top-mobile.webp'); } }

  /* ---- LEFT: the message ---- */
  .copy { position: relative; z-index: 5; max-width: 620px; }
  /* paper halo behind the text: opaque-ish in the middle, fully transparent toward the edges,
     so the full-width team photo stays visible around it but the copy stays readable.
     The box starts at the top of the hero and the ellipse reaches 0 before the box's top edge
     (centre 54% / radius 75% > the 70% stop), so the halo never ends in a visible line (Martien, 31 Oct). */
  .copy::before {
    content: ""; position: absolute; z-index: -1; inset: -130px -110px -280px -320px; pointer-events: none;
    background: radial-gradient(ellipse 56% 75% at 58% 54%,
      rgba(244,250,246,.97) 0%, rgba(244,250,246,.80) 34%, rgba(244,250,246,.75) 50%, rgba(244,250,246,0) 70%);
  }
  .eyebrow {
    display: inline-flex; align-items: center; gap: 10px;
    font-family:'Sora',sans-serif; font-weight:600; font-size:13px; letter-spacing:.08em; text-transform:uppercase;
    color: var(--green-700);
    padding: 8px 14px 8px 10px; border-radius: 999px;
    background: var(--green-100); border: 1px solid rgba(34,166,90,.2);
    margin-bottom: 28px;
  }
  .eyebrow .dot { width: 7px; height: 7px; border-radius: 50%; background: var(--green-500); box-shadow: 0 0 0 4px rgba(52,199,89,.22); }

  h1 {
    font-family: 'Sora', sans-serif;
    font-weight: 800;
    font-size: clamp(54px, 8vw, 104px);
    line-height: .92;
    letter-spacing: -.035em;
    color: var(--ink);
  }
  h1 .accent {
    display: block;
    background: linear-gradient(100deg, var(--green-700) 0%, var(--accent-end) 100%);
    -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;
  }
  .sub {
    margin-top: 26px;
    font-family: 'Sora', sans-serif;
    font-weight: 500;
    font-size: clamp(19px, 2.3vw, 25px);
    line-height: 1.35;
    color: var(--green-900);
    max-width: 30ch;
  }
  .lede {
    margin-top: 20px;
    font-size: 16.5px; line-height: 1.6; color: var(--muted);
    max-width: 44ch;
  }

  .actions { margin-top: 38px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
  .btn {
    display: inline-flex; align-items: center; gap: 10px;
    font-family: 'Sora', sans-serif; font-weight: 600; font-size: 16px;
    padding: 16px 26px; border-radius: 999px; cursor: pointer; border: none;
    text-decoration: none; transition: transform .2s var(--ease), box-shadow .2s var(--ease);
  }
  .btn .arrow { transition: transform .25s var(--ease); }
  .btn:hover .arrow { transform: translateX(5px); }
  .btn-primary {
    color: #fff;
    background: linear-gradient(100deg, var(--green-700), var(--green-600));
    box-shadow: 0 14px 30px -12px var(--green-600);
  }
  .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 20px 38px -12px var(--green-600); }
  .btn-ghost { color: var(--green-900); background: transparent; padding-left: 8px; }
  .btn-ghost:hover { color: var(--green-700); }

  /* trust strip */
  .trust { margin-top: 48px; display: flex; align-items: center; gap: 22px; flex-wrap: wrap; color: var(--muted); font-size: 13.5px; }
  .trust .sep { width: 4px; height: 4px; border-radius: 50%; background: var(--green-300); }
  .trust b { color: var(--green-900); font-weight: 600; }

  /* ---- RIGHT: the graphic ---- */
  .stage { position: relative; height: clamp(440px, 60vw, 640px); }
  @media (max-width: 980px){ .stage { height: clamp(380px, 85vw, 520px); margin-top: 8px; } }

  /* the big organic growth-blob holding the photo */
  .orb {
    position: absolute; inset: 0; margin: auto;
    width: 100%; height: 100%;
  }
  .blob {
    position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%);
    width: 108%; height: 108%;
    background: radial-gradient(130% 120% at 30% 20%, var(--green-300) 0%, var(--green-500) 42%, var(--green-700) 100%);
    border-radius: 42% 58% 55% 45% / 52% 44% 56% 48%;
    filter: saturate(1.05);
    box-shadow: var(--shadow);
    animation: morph 14s var(--ease) infinite;
  }
  @keyframes morph {
    0%,100% { border-radius: 42% 58% 55% 45% / 52% 44% 56% 48%; }
    33%     { border-radius: 58% 42% 48% 52% / 44% 56% 46% 54%; }
    66%     { border-radius: 48% 52% 60% 40% / 58% 42% 54% 46%; }
  }
  /* concentric growth-ring echo */
  .ring { position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%); border-radius: 50%; border: 1.5px dashed rgba(26,122,70,.28); }
  .ring.r1 { width: 112%; height: 112%; animation: spin 46s linear infinite; }
  .ring.r2 { width: 128%; height: 128%; border-style: solid; border-color: rgba(52,199,89,.12); animation: spin 70s linear infinite reverse; }
  @keyframes spin { to { transform: translate(-50%,-50%) rotate(360deg); } }

  /* the team photo, cut-out, sitting inside the blob */
  .photo-wrap {
    position: absolute; inset: 6% 4% 0 4%;
    display: flex; align-items: flex-end; justify-content: center;
    border-radius: 40% 56% 52% 46% / 50% 44% 56% 50%;
    overflow: hidden;
    -webkit-mask-image: radial-gradient(120% 115% at 50% 40%, #000 60%, transparent 100%);
            mask-image: radial-gradient(120% 115% at 50% 40%, #000 60%, transparent 100%);
  }
  .photo-wrap img { width: 100%; height: 100%; object-fit: cover; object-position: 46% 34%; transform: scale(1.38); transform-origin: 46% 38%; }
  /* placeholder until the real cut-out team photo is dropped in */
  .photo-ph {
    position: absolute; inset: 14% 12% 8% 12%;
    border-radius: 24px;
    background: linear-gradient(160deg, rgba(255,255,255,.22), rgba(255,255,255,.05));
    border: 1.5px dashed rgba(255,255,255,.55);
    display: grid; place-items: center; text-align: center;
    color: rgba(255,255,255,.92); font-family:'Sora',sans-serif; font-weight:600; font-size:15px; line-height:1.5;
    backdrop-filter: blur(2px);
  }
  .photo-ph span { display:block; font-weight:400; font-size:12.5px; opacity:.85; margin-top:6px; }

  /* geometry: square · circle · triangle (brand primitives) floating */
  .geo { position: absolute; z-index: 6; }
  .geo.sq {
    width: 86px; height: 86px; right: -2%; top: 8%;
    background: var(--white); border-radius: 18px;
    box-shadow: var(--shadow); display: grid; place-items: center;
    animation: float 7s var(--ease) infinite;
  }
  .geo.sq::after { content:""; width: 34px; height: 34px; border-radius: 9px; background: linear-gradient(135deg,var(--green-600),var(--green-500)); }
  .geo.ci {
    width: 70px; height: 70px; left: -3%; top: 26%;
    background: var(--green-900); border-radius: 50%;
    box-shadow: var(--shadow); display: grid; place-items: center;
    animation: float 9s var(--ease) infinite reverse;
  }
  .geo.ci::after { content:""; width: 26px; height: 26px; border-radius: 50%; border: 5px solid var(--green-300); }
  .geo.tri {
    left: 4%; bottom: 6%;
    width: 0; height: 0; border-left: 34px solid transparent; border-right: 34px solid transparent;
    border-bottom: 58px solid var(--white);
    filter: drop-shadow(0 16px 24px rgba(11,32,22,.25));
    animation: float 8s var(--ease) 1s infinite;
  }
  @keyframes float { 0%,100%{ transform: translateY(0) rotate(0); } 50%{ transform: translateY(-16px) rotate(4deg); } }

  /* floating value-proof chips — concrete evidence, not slogans */
  .chip {
    position: absolute; z-index: 7; text-decoration: none;
    display: flex; align-items: center; gap: 10px;
    background: rgba(255,255,255,.94); backdrop-filter: blur(10px);
    border: 1px solid var(--line); border-radius: 16px;
    padding: 11px 15px; box-shadow: var(--shadow);
    font-size: 13.5px; font-weight: 700; color: var(--green-900);
    animation: float 10s var(--ease) infinite;
    transition: transform .2s var(--ease), box-shadow .2s var(--ease), border-color .2s;
  }
  .chip:hover { transform: translateY(-4px) scale(1.03); border-color: var(--green-300); box-shadow: 0 26px 50px -18px var(--green-700); }
  .chip .ic { width: 32px; height: 32px; border-radius: 9px; display: grid; place-items: center; font-size: 16px; background: var(--green-100); flex: none; }
  .chip small { display:block; font-weight:500; font-size:11px; color: var(--muted); margin-top: 1px; }
  .chip.c1 { right: -7%; top: 12%;  animation-delay: .2s; }
  .chip.c2 { left: -10%; top: 34%;  animation-delay: 1.1s; }
  .chip.c3 { right: -9%; bottom: 24%; animation-delay: 1.7s; }
  .chip.c4 { left: -7%; bottom: 6%;  animation-delay: 2.3s; }
  @media (max-width: 1200px){ .chip.c1,.chip.c3{ right:-2%; } .chip.c2,.chip.c4{ left:-2%; } }
  @media (max-width: 980px){ .chip, .geo.sq { display: none; } }

  /* the four value links as a row under the CTAs */
  .quicklinks { display: flex; margin-top: 30px; flex-wrap: wrap; gap: 10px; }
  .quicklinks a {
    display: inline-flex; align-items: center; gap: 8px; text-decoration: none;
    font-family:'Sora',sans-serif; font-weight:600; font-size: 13.5px; color: var(--green-900);
    background: rgba(255,255,255,.9); border: 1px solid var(--line); border-radius: 999px; padding: 10px 16px;
    transition: transform .2s var(--ease), box-shadow .2s var(--ease), border-color .2s;
  }
  .quicklinks a:hover { transform: translateY(-2px); border-color: var(--green-300); box-shadow: 0 14px 28px -14px var(--green-700); }
  .quicklinks a .ic { font-size: 15px; }

  /* faint full-hero team photo backdrop, radially faded */
  .hero-photobg {
    position: absolute; top: 0; bottom: 0; left: 50%; width: 100vw; transform: translateX(-50%);
    z-index: 0; pointer-events: none;
    background: url('<?php echo esc_url( get_template_directory_uri() ); ?>/assets/hero-bg.webp') center 28% / cover no-repeat;
    opacity: .62;
  }
  /* a wash to keep text crisp over the photo (stronger on the left, behind the copy) */
  .hero-wash {
    position: absolute; top: 0; bottom: 0; left: 50%; width: 100vw; transform: translateX(-50%);
    z-index: 0; pointer-events: none;
    background: linear-gradient(100deg, var(--paper) 0%, rgba(244,250,246,.94) 26%, rgba(244,250,246,.6) 50%, rgba(244,250,246,.22) 78%, rgba(244,250,246,.08) 100%);
  }

  /* soft ambient background shapes */
  .bg-arc { position: absolute; z-index: 0; border-radius: 50%; filter: blur(2px); opacity: .5; pointer-events: none; }
  .bg-arc.a1 { width: 620px; height: 620px; right: -220px; top: -180px; background: radial-gradient(circle, var(--green-100), transparent 65%); }
  .bg-arc.a2 { width: 480px; height: 480px; left: -200px; bottom: -160px; background: radial-gradient(circle, var(--paper-2), transparent 70%); opacity:.9; }

  /* ───────────────  SECOND MESSAGE: "see how value gets created"  ─────────────── */
  .proof {
    position: relative; z-index: 5;
    max-width: 1500px; margin: 0 auto;
    padding: 20px clamp(24px, 5vw, 72px) clamp(16px, 2.4vw, 32px);
  }
  /* intro: "alchemy of prosperity" text left, picture right */
  .proof-intro {
    display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, .95fr);
    gap: clamp(32px, 6vw, 80px); align-items: center;
  }
  .proof-copy h2.alchemy {
    font-family:'Sora',sans-serif; font-weight:800;
    font-size: clamp(38px, 4.6vw, 66px); line-height: 1.0; letter-spacing: -.03em; color: var(--ink);
    max-width: 13ch;
  }
  .proof-copy h2.alchemy .accent {
    display: block;
    background: linear-gradient(100deg, var(--green-700) 0%, var(--accent-end) 100%);
    -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;
    padding-bottom: .06em;
  }
  .proof-copy p { margin-top: 22px; font-size: clamp(16.5px, 1.5vw, 19px); line-height: 1.65; color: var(--muted); max-width: 46ch; }
  /* layout box only; the reveal animation owns this element's transform */
  .proof-visual { position: relative; aspect-ratio: 5 / 4; }
  /* .pv-scale carries the whole skewed panel (same parallelogram cut as the
     showcase slider, a touch larger) AND the scroll-driven scale, so the cut
     scales along with the picture */
  .proof-visual .pv-scale {
    position: relative; display: block; width: 100%; height: 100%; transform-origin: center; transform: scale(0.8);
    clip-path: polygon(34px 0, 100% 0, calc(100% - 34px) 100%, 0 100%);
    background: var(--green-900); overflow: hidden; text-decoration: none;
  }
  .proof-visual img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .5s var(--ease); }
  .pv-link:hover img { transform: scale(1.06); }
  /* half-transparent caption band, same slanted treatment as the showcase slider captions */
  .pv-caption {
    position: absolute; left: 0; right: 0; bottom: 0; z-index: 2; height: 32%;
    display: flex; align-items: flex-end; padding: 0 30px 20px 28px;
    background: linear-gradient(183deg, rgba(8,26,17,0) 0%, rgba(8,26,17,.55) 35%, rgba(8,26,17,.92) 80%);
    clip-path: polygon(0 18%, 100% 34%, 100% 100%, 0 100%);
    font-family:'Sora',sans-serif; font-weight: 700; font-size: clamp(17px, 1.6vw, 22px);
    color: #fff; letter-spacing: -.015em;
  }
  .pv-caption .arrow { margin-left: 10px; transition: transform .25s var(--ease); }
  .pv-link:hover .pv-caption .arrow { transform: translateX(6px); }
  @media (max-width: 980px){
    .proof-intro { grid-template-columns: 1fr; gap: 26px; }
    .proof-visual { aspect-ratio: 16 / 10; }
    /* scroll effects are desktop-only for now */
    .proof-visual .pv-scale { clip-path: polygon(20px 0, 100% 0, calc(100% - 20px) 100%, 0 100%); transform: none; }
  }
  .hero-bottom-cta { flex: 1; }
  /* the full-size chat launcher (fixed, bottom-right) sits beside this block: keep the text out of
     the right ~300px of the viewport, net of the space the centred 1500px hero already leaves */
  @media (min-width: 981px){ .hero-bottom { padding-right: max(0px, calc(300px - max(0px, (100vw - 1500px) / 2) - clamp(24px, 5vw, 72px))); } }
  .hbc-head {
    font-family: 'Sora', sans-serif; font-weight: 800;
    font-size: clamp(36px, 4vw, 56px); line-height: 1.0; letter-spacing: -.03em;
    color: var(--ink); margin-bottom: 16px;
  }
  .hbc-head .accent {
    display: block;
    background: linear-gradient(100deg, var(--green-700) 0%, var(--accent-end) 100%);
    -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;
  }
  .hbc-body { font-size: 16px; line-height: 1.6; color: var(--muted); }
  .hero-bottom-cta { cursor: pointer; display: flex; flex-direction: column; align-items: flex-start; }
  .hbc-arrow {
    align-self: flex-end; margin-right: 36px;
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
    margin-top: 24px;
    height: 46px; padding: 0 16px 0 22px; border-radius: 999px;
    background: var(--green-100); border: 1.5px solid rgba(26,122,70,.20);
    color: var(--green-700); font-family: 'Sora', sans-serif; font-weight: 600; font-size: 14px;
    white-space: nowrap;
    transition: background .2s, border-color .2s;
    animation: hbc-point 2s ease-in-out infinite;
  }
  .hbc-arrow svg { width: 20px; height: 20px; fill: currentColor; flex-shrink: 0; }
  .hero-bottom-cta:hover .hbc-arrow { background: var(--green-200); border-color: rgba(26,122,70,.4); }
  @keyframes hbc-point {
    0%, 100% { transform: translateX(0); }
    50%       { transform: translateX(10px); }
  }
  @media (max-width: 980px) { .hero-bottom-cta { display: none; } }

  /* ───────────────  INTERACTIVE 4-SLIDE SHOWCASE  ─────────────── */
  .showcase { display: flex; align-items: stretch; gap: 20px; flex: none; width: 598px; height: 332px; }
  /* left menu: transparent, sits on the hero bg */
  .showcase-menu { width: 174px; flex: none; display: flex; flex-direction: column; justify-content: center; gap: 7px; }
  .sc-tab {
    display: flex; align-items: center; gap: 12px; width: 100%; text-align: left; border: none; cursor: pointer; text-decoration: none;
    background: transparent; color: var(--ink); font-family:'Sora',sans-serif; font-weight:700; font-size:15.5px;
    padding: 12px 15px; border-radius: 12px; transition: background-color .2s var(--ease), color .2s var(--ease), box-shadow .2s var(--ease); /* not outline: the focus ring appears at once */
  }
  .sc-tab svg { width: 21px; height: 21px; fill: var(--green-700); flex: none; transition: fill .2s; }
  .sc-tab .arr { margin-left: auto; font-size: 18px; opacity: 0; transform: translateX(-6px); transition: all .2s var(--ease); }
  .sc-tab:hover { color: var(--green-700); }
  .sc-tab.active { background: var(--green-700); color: #fff; box-shadow: 0 16px 30px -14px var(--green-700); } /* green-700: 5.3:1 with white (green-600 was 3.1:1) */
  .sc-tab.active svg { fill: #fff; }
  .sc-tab.active .arr { opacity: 1; transform: none; }
  /* pause icon, used by the member stream's pause button (.flow-toggle) */
  .sc-toggle-icon { width: 10px; height: 12px; flex: none; border-left: 3px solid currentColor; border-right: 3px solid currentColor; }
  /* the panel is clipped (clip-path), so its ring sits inside: white on a dark band, whatever the photo */
  .showcase-panel:focus-visible { outline-color: #fff; outline-offset: -6px; box-shadow: inset 0 0 0 12px rgba(11,32,22,.9); }
  /* right panel: parallelogram with subtly slanted left + right edges */
  .showcase-panel {
    position: relative; flex: 1; display: block; text-decoration: none; overflow: hidden;
    background-color: var(--green-900); background-size: cover; background-position: center;
    clip-path: polygon(26px 0, 100% 0, calc(100% - 26px) 100%, 0 100%);
    transition: background-image .35s var(--ease);
  }
  /* dark caption band with a slanted top edge (higher on the left) */
  .sc-caption {
    position: absolute; left: 0; right: 0; bottom: 0; height: 37%; z-index: 2;
    background: linear-gradient(183deg, rgba(8,26,17,0) 0%, rgba(8,26,17,.58) 32%, rgba(8,26,17,.95) 72%);
    clip-path: polygon(0 10%, 100% 24%, 100% 100%, 0 100%);
    display: flex; flex-direction: column; justify-content: flex-end; padding: 0 56px 22px 28px;
  }
  .sc-caption h2 { font-family:'Sora',sans-serif; font-weight:700; font-size: 20px; color:#fff; line-height:1.1; letter-spacing:-.015em; margin-bottom: 7px; }
  .sc-caption p { font-size: 12px; line-height:1.4; color: rgba(255,255,255,.85); max-width: 30ch; }
  .sc-go { position:absolute; right: 22px; bottom: 22px; z-index:3; margin-right: 20px; width: 40px; height:40px; border-radius:50%; border:1.5px solid rgba(255,255,255,.7); color:#fff; display:grid; place-items:center; font-size:17px; transition: all .2s var(--ease); }
  .showcase-panel:hover .sc-go { background:#fff; color: var(--green-900); border-color:#fff; }
  @media (max-width: 620px){
    .showcase { flex-direction: column; height: auto; max-width: 100%; gap: 14px; }
    .showcase-menu { width: 100%; display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .sc-tab { justify-content: flex-start; white-space: nowrap; font-size: 14px; padding: 12px 14px; }
    .sc-tab .arr { display: none; }
    .showcase-panel { flex: none; width: 100%; height: 300px; clip-path: polygon(18px 0, 100% 0, calc(100% - 18px) 100%, 0 100%); }
    .sc-caption { height: 44%; padding: 0 46px 18px 22px; }
    .sc-caption h2 { font-size: 20px; }
  }

  /* ───────────────  VALUE TEST · "How valuable are you?"  ─────────────── */
  /* the test panel grows in to its own width (scroll-scale 0.84 -> 1, origin top, card #7215):
     at 1.2 it reached past both screen edges (-87 to 1498 px at 1440) and made the page scroll sideways */
  .vtest { max-width: 1500px; margin: 0 auto; padding: clamp(28px, 3.6vw, 52px) clamp(24px, 5vw, 72px) clamp(36px, 5vw, 72px); }
  .vtest .projects-head { text-align: center; }
  .vtest .projects-head p { margin-left: auto; margin-right: auto; }
  .vtest-box {
    margin-top: 34px; transform-origin: 50% 0;
    background: #fff; border: 1px solid var(--line); transform: skewX(-3deg);
    box-shadow: 0 30px 70px -50px rgba(11,32,22,.45);
  }
  .vtest-in { display: block; transform: skewX(3deg); padding: clamp(28px, 4vw, 56px) clamp(24px, 5vw, 72px); }
  .vt-progress { display: flex; gap: 8px; margin-bottom: 22px; }
  .vt-dot { width: 34px; height: 5px; background: var(--green-100); transition: background .3s; }
  .vt-dot.done { background: var(--green-500); }
  .vt-question { font-family:'Sora',sans-serif; font-weight: 800; font-size: clamp(22px, 2.6vw, 36px); line-height: 1.15; letter-spacing: -.02em; color: var(--ink); max-width: 28ch; }
  .vt-email { min-height: 0; }
  /* the field BOX is skewed like the panel, but the typed text stays straight: the wrapper
     carries the skew + styling, the textarea inside is counter-skewed and invisible */
  .vt-field {
    margin-top: 22px; transform: skewX(-3deg);
    background: var(--paper); border: 1.5px solid var(--line); transition: border-color .2s;
  }
  /* focus: the site's 3px ring (card #7234; a 1.5px #22a65a border alone was about 3:1 and easy to
     miss), on the field box, so it follows the skew; #1a7a46 on the white panel is 5.36:1 */
  .vt-field:focus-within { border-color: var(--focus-ring, #1a7a46); outline: 3px solid var(--focus-ring, #1a7a46); outline-offset: 2px; }
  .vt-answer {
    display: block; transform: skewX(3deg);
    width: calc(100% - 12px); margin: 0 auto; min-height: 110px; resize: vertical;
    font-family: 'Inter', system-ui, sans-serif; font-size: 16.5px; line-height: 1.6; color: var(--ink);
    padding: 16px 18px; background: transparent; border: none; border-radius: 0; outline: none;
  }
  .vt-nav { margin-top: 22px; display: flex; align-items: center; gap: 14px; }
  .vt-back { background: none; border: none; cursor: pointer; font-family:'Sora',sans-serif; font-weight: 600; font-size: 14px; color: var(--muted); padding: 10px 0; }
  .vt-back:hover { color: var(--green-700); }
  .vt-hint { margin-left: auto; font-size: 13px; color: var(--muted); }
  .vt-busy { display: flex; align-items: center; gap: 16px; padding: 26px 0 10px; font-family:'Sora',sans-serif; font-weight: 600; font-size: 17px; color: var(--green-900); }
  .vt-busy .l-blob { position: relative; inset: auto; width: 46px; height: 46px; flex: none; animation: morph 4s var(--ease) infinite; }
  .vt-profile {
    font-family:'Sora',sans-serif; font-weight: 800; font-size: clamp(34px, 4vw, 58px); line-height: 1.02; letter-spacing: -.03em;
    background: linear-gradient(100deg, var(--green-700) 0%, var(--accent-end) 100%);
    -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;
    padding-bottom: .08em;
  }
  .vt-result-text { margin-top: 14px; font-size: clamp(16.5px, 1.5vw, 19px); line-height: 1.65; color: var(--ink); max-width: 62ch; }
  .vt-cta { margin-top: 26px; display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
  .vt-cta .btn-primary {
    display: inline-flex; align-items: center; gap: 10px; text-decoration: none;
    font-family:'Sora',sans-serif; font-weight: 600; font-size: 16px; padding: 16px 26px; border-radius: 999px;
    color: #fff; background: linear-gradient(100deg, var(--green-700), var(--green-600));
    box-shadow: 0 14px 30px -12px var(--green-600); transition: transform .2s var(--ease);
  }
  .vt-cta .btn-primary:hover { transform: translateY(-2px); }
  .vt-cta-note { font-size: 14.5px; color: var(--muted); max-width: 40ch; }
  .vt-error { margin-top: 16px; font-size: 14px; color: #a33; }
  .vt-privacy { margin-top: 14px; font-size: 13px; line-height: 1.5; color: var(--muted); }
  .vt-privacy a { color: var(--green-700); }
  @media (max-width: 640px){
    .vtest-box, .vtest-in, .vt-field, .vt-answer { transform: none; }
    .vtest-in { padding: 24px 18px; }
    .vt-answer { width: 100%; }
  }

  /* ───────────────  COMMUNITY VOICES · flowing review banner  ─────────────── */
  .voices { position: relative; padding: clamp(10px, 1.6vw, 22px) 0 clamp(20px, 2.6vw, 34px); overflow: hidden; overflow: clip; /* clip, unlike hidden, can never be scrolled sideways by focus (card 7225) */ }
  .voices-head { max-width: 1500px; margin: 0 auto; padding: 0 clamp(24px, 5vw, 72px); }
  /* same typography as the alchemy heading and the "Not sure where to start?" block */
  .voices-head h2, .projects-head h2 {
    font-family:'Sora',sans-serif; font-weight:800; font-size: clamp(38px, 4.6vw, 66px);
    line-height: 1.0; letter-spacing: -.03em; color: var(--ink);
  }
  .voices-head h2 .accent, .projects-head h2 .accent {
    display: block;
    background: linear-gradient(100deg, var(--green-700) 0%, var(--accent-end) 100%);
    -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;
    padding-bottom: .06em;
  }
  .voices-head p, .projects-head p { margin-top: 22px; font-size: clamp(16.5px, 1.5vw, 19px); line-height: 1.65; color: var(--muted); max-width: 46ch; }
  /* links to the two curated list pages (/experts/ and /community/) */
  .voices-links { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 20px; max-width: none; }
  .voices-links a { font-family: 'Sora', sans-serif; font-weight: 600; font-size: 14px; color: var(--green-900); text-decoration: none; background: var(--green-100); border: 1px solid rgba(34,166,90,.25); border-radius: 999px; padding: 9px 18px; transition: all .2s; }
  .voices-links a:hover { background: var(--green-700); color: #fff; }
  .flow {
    /* vertical padding gives the lens (taller than the cards) room to stay fully visible,
       also while the whole strip scroll-zooms to 1.2 */
    position: relative; margin-top: 28px; padding: 56px 0 64px;
    -webkit-mask-image: linear-gradient(to right, transparent, #000 7%, #000 93%, transparent);
            mask-image: linear-gradient(to right, transparent, #000 7%, #000 93%, transparent);
  }
  /* the stream runs left-to-right and loops seamlessly: the card set is rendered twice and the
     track slides exactly one set-width (-50% -> 0), so the last frame equals the first */
  .flow-track { display: flex; width: max-content; animation: flow-ltr 127s linear infinite; filter: saturate(.4); }
  /* the stream stops while the pointer or keyboard focus is in it, and for good with the pause
     button (audit UX-10, WCAG 2.2.2); under reduced motion it doesn't move at all */
  .flow:hover .flow-track, .flow:focus-within .flow-track { animation-play-state: paused; }
  .flow.is-paused .flow-track, .flow.is-paused .flow-track *, .flow.is-paused .flow-tri, .flow.is-paused .flow-tri * { animation-play-state: paused !important; }
  /* keyboard focus on a portrait (card #7225, WCAG 2.4.7): the stream is paused and the script
     below slides the focused card into the middle (the track can be thousands of pixels off screen).
     While focus is inside, no edge fade and no scroll-zoom, so the whole ring is visible; the ring
     sits just inside the card, which is nearly as wide as a phone screen. */
  .flow:focus-within { -webkit-mask-image: none; mask-image: none; transform: none !important; }
  /* the ring is drawn by a pseudo-element on top of the card (card 7225): an inset outline sat under
     the portrait, so at 1440px its top and bottom edges were hidden; dark line with a white inner
     line so it shows over the photo and over the page */
  a.flow-card:focus-visible { outline: none; border-radius: 6px; }
  a.flow-card:focus-visible::after { content: ""; position: absolute; inset: 0; z-index: 5; pointer-events: none; border: 3px solid var(--green-900); border-radius: 6px; box-shadow: inset 0 0 0 2px #fff; }
  .flow-toggle { display: inline-flex; align-items: center; gap: 8px; font-family: 'Sora', sans-serif; font-weight: 600; font-size: 14px; color: var(--green-900); background: transparent; border: 1.5px solid var(--line); border-radius: 999px; padding: 8px 16px; cursor: pointer; }
  .flow-toggle:hover { border-color: var(--green-700); }
  .flow-toggle.is-stopped .sc-toggle-icon { width: 0; height: 0; border-style: solid; border-width: 6px 0 6px 10px; border-color: transparent transparent transparent currentColor; }
  @media (prefers-reduced-motion: reduce) { .flow-toggle { display: none; } }
  @keyframes flow-ltr { from { transform: translateX(-50%); } to { transform: translateX(0); } }
  .flow-set { display: flex; }
  /* portrait left, text right; the empty 1fr edge rows centre the text block vertically */
  .flow-card {
    position: relative; flex: none; width: 536px; margin-right: 56px;
    display: grid; grid-template-columns: 264px minmax(0, 1fr); grid-template-rows: 1fr auto auto auto 1fr;
    column-gap: 20px;
  }
  /* cards link to the personal profile pages (/people/<slug>/) */
  a.flow-card { color: inherit; text-decoration: none; cursor: pointer; }
  a.flow-card:hover .fc-name { color: var(--green-700); }
  /* gentle bob: whole sine periods so each loop ends at its start; 7/9/11 share no factor with
     each other or with the 127s stream and 19s lens morph, so the combination never settles.
     Cycle of 3 must divide the cards-per-set count, or the duplicate set breaks the seam. */
  @keyframes bob { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-7px); } }
  .flow-set .flow-card:nth-child(3n+1) { animation: bob 7s ease-in-out infinite; }
  .flow-set .flow-card:nth-child(3n+2) { animation: bob 9s ease-in-out infinite; }
  .flow-set .flow-card:nth-child(3n)   { animation: bob 11s ease-in-out infinite; }
  /* the per-member triangles are retired in favour of two banner-wide triforces */
  .fc-ring { display: none; }
  /* two dashed-outline triforces drift across the WHOLE banner and wrap around: they leave
     one side and re-enter on the other (both keyframe ends are off-screen, so the loop jump
     is invisible; the banner's edge mask fades them out before the border anyway). Nesting
     gives each motion its own axis: outer = x-drift, span = y-weave + size pulse, i = spin.
     All durations are prime and pairwise different, so the pattern never visibly repeats. */
  .flow-tri { position: absolute; top: 0; bottom: 0; left: 0; width: 52px; pointer-events: none; animation: tri-x 41s linear infinite; }
  .flow-tri span {
    position: absolute; left: 0; width: 52px; height: 48px;
    animation: tri-y 13s ease-in-out infinite alternate, tri-puls 23s ease-in-out infinite;
  }
  .flow-tri i {
    display: block; width: 100%; height: 100%;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 44 40' fill='none' stroke='%231a7a46' stroke-opacity='.55' stroke-width='1.5' stroke-dasharray='3 3'%3E%3Cpath d='M22 1 L43 39 L1 39 Z'/%3E%3Cpath d='M11.5 20 L32.5 20 L22 39 Z'/%3E%3C/svg%3E") center / contain no-repeat;
    animation: tri-spin 29s linear infinite;
  }
  .flow-tri2 { width: 40px; animation-duration: 53s; animation-direction: reverse; }
  .flow-tri2 span { width: 40px; height: 37px; animation-duration: 17s, 37s; animation-direction: alternate-reverse, reverse; }
  .flow-tri2 i { animation-duration: 31s; animation-direction: reverse; }
  @keyframes tri-x { from { left: -70px; } to { left: 100%; } }
  @keyframes tri-y { from { top: 4%; } to { top: 82%; } }
  @keyframes tri-puls { 0%, 100% { transform: scale(.65); } 50% { transform: scale(1.35); } }
  @keyframes tri-spin { to { transform: rotate(360deg); } }
  /* portrait: straight rectangle with the same slanted cut as the showcase panels */
  .fc-portrait {
    grid-column: 1; grid-row: 1 / -1; position: relative; display: block; width: 264px; height: 220px;
    overflow: hidden; clip-path: polygon(22px 0, 100% 0, calc(100% - 22px) 100%, 0 100%);
    background: linear-gradient(165deg, var(--green-100), var(--paper-2) 70%);
  }
  .fc-portrait img { width: 100%; height: 100%; object-fit: cover; }
  /* no photo yet (.fc-nophoto): the branded pattern of site-chrome.css fills the portrait (card
     #6538); swap for a real portrait once there is one */
  .fc-name { grid-column: 2; grid-row: 2; font-family:'Sora',sans-serif; font-weight: 800; font-size: 17.5px; color: var(--green-900); line-height: 1.2; }
  .fc-role { grid-column: 2; grid-row: 3; font-size: 13px; color: var(--muted); margin: 4px 0 10px; }
  .fc-quote { grid-column: 2; grid-row: 4; font-size: 14px; line-height: 1.6; color: var(--ink); }
  /* the alchemy lens: same slanted-rectangle form as the portraits (skew keeps the dashed
     border, clip-path would not), a bit bigger than a portrait and fully visible mid-stream.
     The track is slightly desaturated and the lens re-saturates whatever flows through it, so
     every voice "comes to life" as it passes the centre - value creation, literally. */
  .flow-lens {
    position: absolute; left: 50%; top: 50%;
    width: min(280px, 72vw); height: 300px;
    transform: translate(-50%,-50%) skewX(-5deg);
    pointer-events: none; z-index: 3;
    border: 2px dashed rgba(26,122,70,.38);
    -webkit-backdrop-filter: saturate(2.6) brightness(1.02);
            backdrop-filter: saturate(2.6) brightness(1.02);
    box-shadow: 0 30px 70px -45px rgba(26,122,70,.5);
  }
  /* no backdrop-filter support -> don't leave the whole stream dull */
  @supports not ((backdrop-filter: saturate(1)) or (-webkit-backdrop-filter: saturate(1))) { .flow-track { filter: none; } }
  @media (max-width: 640px){
    .flow-card { width: 436px; margin-right: 40px; grid-template-columns: 212px minmax(0, 1fr); column-gap: 16px; }
    .fc-portrait { width: 212px; height: 184px; clip-path: polygon(18px 0, 100% 0, calc(100% - 18px) 100%, 0 100%); }
    .flow-tri { width: 38px; }
    .flow-tri span { width: 38px; height: 35px; }
    .flow-tri2 { width: 30px; }
    .flow-tri2 span { width: 30px; height: 28px; }
    .fc-quote { font-size: 13px; }
    .flow-lens { width: 56vw; height: 256px; }
  }
  /* a card never wider than the screen (card 7225): at 436px it overran a 390px phone, so the focus ring
     was cut on one side; narrower portrait, text column keeps ~178px */
  @media (max-width: 450px){
    .flow-card { width: calc(100vw - 16px); grid-template-columns: 180px minmax(0, 1fr); column-gap: 14px; }
    .fc-portrait { width: 180px; height: 156px; clip-path: polygon(16px 0, 100% 0, calc(100% - 16px) 100%, 0 100%); }
  }

  /* ───────────────  SERVICES · four cards  ─────────────── */
  .projects { max-width: 1500px; margin: 0 auto; padding: clamp(28px, 3.6vw, 52px) clamp(24px, 5vw, 72px) 110px; }
  /* The cards and their styles come from wp/inc/services/ (one copy, also used on /services/);
     site_chrome.py writes the block below and the cards in the section (card #7219). No scroll-zoom:
     nothing scales or moves this section. */
  /* services:css */

  /* ── service cards (card #7219): wp/inc/services/services.css, the one copy ──
     The homepage "Our services" section (site_chrome.py copies it into index.html) and the
     jengo-listings /services/ pages (inc/services.php prints it) use the same cards, from
     inc/services/services.json. Literal colours, every rule under .svc-*, so the plugin's own
     stylesheet can't change it. Contrast on white: #0b2016 17:1, #4a6555 6.4:1, #1a7a46 5.4:1;
     the example label is white on #0b2016 at .88 over any image (>= 9:1). */
  .svc-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: clamp(16px, 1.8vw, 24px); }
  .projects-head + .svc-grid { margin-top: clamp(24px, 3vw, 40px); }
  @media (max-width: 1100px) { .svc-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 640px) { .svc-grid { grid-template-columns: minmax(0, 1fr); } }
  .svc-card {
    position: relative; display: flex; flex-direction: column; min-width: 0; overflow: hidden;
    background: #fff; border: 1px solid #d6e8dc; border-radius: 16px; box-shadow: 0 1px 2px rgba(11,32,22,.05);
    transition: transform .25s cubic-bezier(.22,.61,.36,1), box-shadow .25s cubic-bezier(.22,.61,.36,1);
  }
  .svc-card:hover { transform: translateY(-3px); box-shadow: 0 18px 40px -24px rgba(11,32,22,.45); }
  /* the brand's slanted bottom cut; a real example carries a visible label (a service without one
     would get the branded panel, .svc-media--brand) */
  .svc-media {
    position: relative; margin: 0; aspect-ratio: 16 / 9; overflow: hidden;
    background: linear-gradient(140deg, #0f3d28, #1a7a46 60%, #1d8e4f);
    clip-path: polygon(0 0, 100% 0, 100% 88%, 0 100%);
  }
  .svc-media img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; display: block; }
  .svc-ex {
    position: absolute; left: 12px; bottom: 18px; max-width: calc(100% - 24px);
    padding: 4px 10px; border-radius: 999px; background: rgba(11,32,22,.88); color: #fff;
    font: 600 12.5px/1.35 'Inter', system-ui, sans-serif; text-shadow: none;
  }
  .svc-media--brand { display: grid; place-items: center; color: #fff; }
  .svc-media--brand svg { width: 56px; height: 56px; }
  .svc-body { display: flex; flex-direction: column; gap: 12px; flex: 1; padding: 20px 22px 22px; }
  .svc-name { margin: 0; font-family: 'Sora', sans-serif; font-weight: 800; font-size: 21px; line-height: 1.2; letter-spacing: -.01em; color: #0b2016; }
  .svc-promise { margin: 0; font-size: 15.5px; line-height: 1.55; color: #4a6555; }
  .svc-points { list-style: none; display: grid; gap: 7px; margin: 0; padding: 0; font-size: 14.5px; line-height: 1.45; color: #0b2016; }
  .svc-points li { display: flex; gap: 9px; align-items: baseline; }
  .svc-points li::before { content: ""; flex: none; width: 7px; height: 7px; border-radius: 50%; background: #22a65a; transform: translateY(-1px); }
  .svc-more { margin-top: auto; padding-top: 4px; font-family: 'Inter', system-ui, sans-serif; font-weight: 700; font-size: 15px; color: #1a7a46; text-decoration: none; }
  /* (Inter, not Sora: Sora has no → glyph.) The whole card is the link's target; the link stays the
     one tab stop, and its focus ring sits in the card body, clear of the clipped image (#7225). */
  .svc-more::after { content: ""; position: absolute; inset: 0; z-index: 1; border-radius: 16px; }
  .svc-card:hover .svc-more { text-decoration: underline; text-underline-offset: 3px; }
  .svc-more:focus-visible { outline: 3px solid var(--focus-ring, #1a7a46); outline-offset: 3px; border-radius: 4px; }
  .svc-card:has(.svc-more:focus-visible) { outline: 3px solid var(--focus-ring, #1a7a46); outline-offset: 3px; }
  .svc-cta { display: flex; flex-wrap: wrap; align-items: center; gap: 12px 20px; margin-top: clamp(24px, 3vw, 36px); }
  .svc-cta-btn {
    display: inline-flex; align-items: center; gap: 8px; padding: 13px 24px; border-radius: 999px;
    background: #1a7a46; color: #fff; font-family: 'Inter', system-ui, sans-serif; font-weight: 700; font-size: 16px; line-height: 1.2;
    text-decoration: none; white-space: nowrap; transition: background-color .2s;
  }
  .svc-cta-btn:hover { background: #0f3d28; }
  .svc-cta-btn:focus-visible { outline: 3px solid var(--focus-ring, #1a7a46); outline-offset: 3px; }
  .svc-cta-note { margin: 0; max-width: 62ch; font-size: 15.5px; line-height: 1.55; color: #4a6555; }
  /* /services/<slug>/: "What you get" and the example, in the plugin's main column */
  .svc-get { margin-top: clamp(28px, 4vw, 44px); }
  .svc-get h2 { margin: 0 0 16px; font-family: 'Sora', sans-serif; font-weight: 800; font-size: clamp(22px, 2.4vw, 30px); letter-spacing: -.02em; color: #0b2016; }
  .svc-get .svc-points { font-size: 16px; gap: 10px; }
  .svc-get .svc-media { margin-top: 24px; border-radius: 16px; max-width: 640px; }
  @media (prefers-reduced-motion: reduce) {
    .svc-card, .svc-cta-btn { transition: none; }
    .svc-card:hover { transform: none; }
  }

  /* /services:css */
  /* homepage only: the fixed chat launcher (orb + WhatsApp, bottom right) never covers the section.
     The grid and button row keep out of the right 300px of the viewport, as the hero's CTA does,
     and the section ends with enough room that, scrolled to its end, the cards sit above the launcher
     (desktop: 30px + 149px orb; from 880px down the compact 96px orb). */
  .svc-section { padding-bottom: 180px; }
  @media (min-width: 881px){ .svc-section .svc-grid { padding-right: max(0px, calc(300px - max(0px, (100vw - 1500px) / 2) - clamp(24px, 5vw, 72px))); } }
  @media (min-width: 881px){ .svc-section .svc-cta { padding-right: max(0px, calc(300px - max(0px, (100vw - 1500px) / 2) - clamp(24px, 5vw, 72px))); } }
  @media (max-width: 880px){ .svc-section { padding-bottom: 150px; } }

  /* ───────────────  TOOLS · list + fixed preview panel  ─────────────── */
  /* Same pattern as the hero showcase: a list of the seven tools (real links to /tools/<slug>/,
     each with its name and one-liner) and one large slanted preview panel. Hover, keyboard focus
     or a tap on a touch screen switches the preview; clicking opens the tool. The panel has a
     fixed size, so switching never moves the page. Below 981px there is no preview: the list
     becomes cards that carry everything themselves. Lesiamon 8 Nov: the old expanding trapezium
     strip spilled off the screen and showed only one real tool. */
  .tools { display: grid; grid-template-columns: minmax(300px, 37%) minmax(0, 1fr); gap: clamp(20px, 2.6vw, 40px); margin-top: 34px; transform-origin: 50% 0; }
  .tools-list { list-style: none; display: flex; flex-direction: column; justify-content: center; gap: 4px; }
  .tool-item {
    display: grid; grid-template-columns: 40px minmax(0, 1fr) 18px; align-items: center; column-gap: 14px;
    padding: 10px 14px 10px 10px; border-radius: 14px; text-decoration: none; color: var(--ink);
    transition: background-color .2s var(--ease), color .2s var(--ease), box-shadow .2s var(--ease); /* not outline: the focus ring appears at once */
  }
  .tool-item:focus-visible { outline: 3px solid var(--focus-ring, #1a7a46); outline-offset: 3px; }
  .tool-ico { width: 40px; height: 40px; border-radius: 11px; display: grid; place-items: center; background: var(--green-100); color: var(--green-700); transition: background-color .2s, color .2s; }
  .tool-ico svg, .tp-art-ico svg { fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
  .tool-ico svg { width: 21px; height: 21px; }
  .tool-txt { min-width: 0; }
  .tool-name { display: block; font-family: 'Sora', sans-serif; font-weight: 700; font-size: 16px; line-height: 1.25; letter-spacing: -.01em; }
  .tool-line { display: block; margin-top: 2px; font-size: 13.5px; line-height: 1.4; color: var(--muted); }
  .tool-arr { font-size: 17px; color: var(--green-700); }
  /* as tall as the list next to it (never shorter than 500px); neither changes when the preview switches */
  .tools-stage { position: relative; min-height: 500px; }
  .tool-panel {
    --focus-ring: #fff;
    position: absolute; inset: 0; display: grid; grid-template-rows: minmax(0, 1fr) auto;
    background: var(--green-900); color: #fff; overflow: hidden;
    clip-path: polygon(26px 0, 100% 0, calc(100% - 26px) 100%, 0 100%);
  }
  .tool-panel[hidden] { display: none; }
  .tool-panel.is-entering { animation: tool-in .3s var(--ease); }
  @keyframes tool-in { from { opacity: 0; } }
  .tp-media { position: relative; min-height: 0; overflow: hidden; background: #0b1424; }
  .tp-media img { display: block; width: 100%; height: 100%; object-fit: cover; object-position: 50% 0; }
  /* the screenshot fades into the panel colour where the text starts */
  .tp-media::after { content: ""; position: absolute; inset: auto 0 0 0; height: 30%; background: linear-gradient(180deg, rgba(15,61,40,0), var(--green-900)); }
  /* no screenshot yet: an honest branded panel (icon + the tool's own tagline), never a mock UI */
  .tool-panel.tp-branded {
    background:
      linear-gradient(rgba(255,255,255,.045) 1px, transparent 1px) 0 0 / 34px 34px,
      linear-gradient(90deg, rgba(255,255,255,.045) 1px, transparent 1px) 0 0 / 34px 34px,
      radial-gradient(130% 120% at 88% 0%, #1f7a4a 0%, var(--green-900) 50%, var(--ink) 100%);
  }
  .tp-art { display: flex; align-items: center; gap: clamp(20px, 2.4vw, 34px); padding: 30px 56px 20px 60px; background: none; }
  .tp-art::after { display: none; }
  .tp-art-ico { flex: none; width: clamp(84px, 8vw, 112px); aspect-ratio: 1; border-radius: 28px; display: grid; place-items: center; background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.2); color: var(--green-300); }
  .tp-art-ico svg { width: 50%; height: 50%; stroke-width: 1.5; }
  .tp-art-tag { font-family: 'Sora', sans-serif; font-weight: 700; font-size: clamp(20px, 2vw, 28px); line-height: 1.22; letter-spacing: -.02em; color: #fff; max-width: 22ch; }
  .tp-body { display: flex; flex-direction: column; gap: 10px; padding: 18px 54px 26px 46px; }
  .tp-body h3 { font-family: 'Sora', sans-serif; font-weight: 800; font-size: 26px; line-height: 1.1; letter-spacing: -.02em; color: #fff; }
  .tp-body p { font-size: 15px; line-height: 1.55; color: rgba(255,255,255,.9); max-width: 64ch; }
  /* Explore first: the button stays on the left, clear of the chat launcher at the bottom right */
  .tp-foot { display: flex; flex-wrap: wrap; align-items: center; gap: 12px 18px; margin-top: 4px; }
  .tp-chips { list-style: none; display: flex; flex-wrap: wrap; gap: 8px; }
  .tp-chips li { padding: 5px 12px; border-radius: 999px; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.22); font-size: 12.5px; font-weight: 600; line-height: 1.3; color: var(--green-100); }
  .tp-go { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 999px; background: #fff; color: var(--green-900); font-family: 'Sora', sans-serif; font-weight: 600; font-size: 14px; text-decoration: none; white-space: nowrap; transition: background-color .2s; }
  .tp-go:hover { background: var(--green-100); }
  .tp-go:focus-visible { outline: 3px solid var(--focus-ring); outline-offset: 3px; }
  .tp-go .arrow { transition: transform .2s var(--ease); }
  .tp-go:hover .arrow { transform: translateX(4px); }
  .tools-all { margin-top: 18px; }
  .tools-all .tp-go { background: var(--green-900); color: #fff; }
  .tools-all .tp-go:hover { background: var(--green-700, var(--green-900)); opacity: .9; }
  @media (min-width: 981px){
    .tool-arr { opacity: 0; transform: translateX(-6px); transition: opacity .2s var(--ease), transform .2s var(--ease); }
    .tool-item:hover { background: #fff; box-shadow: 0 0 0 1px var(--line); }
    .tool-item.is-active { background: var(--green-700); color: #fff; box-shadow: 0 16px 30px -14px var(--green-700); } /* green-700: 5.3:1 with white */
    .tool-item.is-active .tool-line, .tool-item.is-active .tool-arr { color: #fff; }
    .tool-item.is-active .tool-ico { background: rgba(255,255,255,.16); color: #fff; }
    .tool-item.is-active .tool-arr { opacity: 1; transform: none; }
  }
  /* tablets and phones: no preview, the list becomes cards (2 across, then 1) */
  @media (max-width: 980px){
    .tools { display: block; }
    .tools-stage { display: none; }
    .tools-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); gap: 12px; }
    .tool-item { height: 100%; padding: 14px 16px 14px 14px; background: #fff; border: 1px solid var(--line); }
    .tool-item:hover { border-color: var(--green-300); }
  }
  @media (prefers-reduced-motion: reduce){
    .tool-item, .tool-ico, .tool-arr, .tp-go, .tp-go .arrow { transition: none; }
    .tool-panel.is-entering { animation: none; }
  }

  /* ───────────────  PARTNERS · slanted chips  ─────────────── */
  .plist { display: flex; flex-wrap: wrap; gap: 16px; margin-top: 34px; transform-origin: 50% 0; }
  .partner {
    position: relative; display: block; text-decoration: none;
    padding: 18px 34px 20px 30px; background: #fff; border: 1px solid var(--line);
    transform: skewX(-5deg); transition: transform .2s var(--ease), box-shadow .2s var(--ease), border-color .2s;
  }
  .partner:hover { transform: skewX(-5deg) translateY(-4px); box-shadow: var(--shadow); border-color: transparent; }
  .pr-in { display: block; transform: skewX(5deg); }
  .pr-in strong { display: block; font-family:'Sora',sans-serif; font-weight: 700; font-size: 17px; color: var(--green-900); }
  .pr-what { display: block; font-size: 13px; color: var(--muted); margin-top: 3px; }
  .pr-domain { display: block; font-family:'Sora',sans-serif; font-weight: 600; font-size: 13px; color: var(--green-700); margin-top: 8px; }
  @media (max-width: 640px){ .partner { flex: 1 1 100%; } }

  /* ───────────────  FLOATING CHAT LAUNCHER (bottom-right)  ─────────────── */
  .launcher { position: fixed; right: 30px; bottom: 30px; z-index: 60; display: flex; align-items: flex-end; gap: 12px; }
  .launcher-orb, .launcher .wa-btn, .launcher-bubble { transition: width .35s var(--ease), height .35s var(--ease), left .35s var(--ease), bottom .35s var(--ease), opacity .25s, transform .2s var(--ease); }
  .launcher-orb {
    position: relative; width: 194px; height: 149px; border: none; background: transparent;
    padding: 0; cursor: pointer; filter: drop-shadow(0 20px 38px rgba(11,32,22,.44));
    transition: transform .2s var(--ease);
  }
  .launcher-orb:hover { transform: translateY(-3px) scale(1.02); }
  /* rings orbit the button on a small circle while spinning; one cycle ends exactly at its
     start (whole turns only) so the loop is seamless, and 17s/26s are co-prime so the two
     rings' combined pattern takes ~7.4 min to realign */
  .launcher-orb .l-ring { position: absolute; inset: -5px; border-radius: 50%; border: 2.5px dashed rgba(26,122,70,.6); animation: ring-orbit 17s linear infinite; }
  .launcher-orb .l-ring.l-ring2 { inset: -1px; border-style: solid; border-color: rgba(52,199,89,.38); animation: ring-orbit 26s linear infinite reverse; }
  @keyframes ring-orbit {
    from { transform: rotate(0turn) translateX(8px) rotate(0turn); }
    to   { transform: rotate(1turn) translateX(8px) rotate(1turn); }
  }
  .launcher-orb .l-blob {
    position: absolute; inset: 0; border-radius: 46% 54% 55% 45% / 52% 46% 56% 48%;
    background: radial-gradient(130% 120% at 30% 20%, var(--green-300), var(--green-500) 45%, var(--green-700));
    animation: morph 12s var(--ease) infinite;
  }
  .launcher-orb .l-photo {
    position: absolute; inset: 6px; overflow: hidden;
    border-radius: 46% 54% 55% 45% / 52% 46% 56% 48%; animation: morph 12s var(--ease) infinite;
  }
  .launcher-orb .l-photo img { width: 100%; height: 100%; object-fit: cover; object-position: center 30%; transform: scale(2.5); transform-origin: 39% 54%; }
  .launcher-orb .l-pulse {
    position: absolute; right: 12px; top: 8px; width: 15px; height: 15px; border-radius: 50%;
    background: var(--green-500); border: 2.5px solid #fff; animation: pulse 2s infinite;
  }
  /* the CoachOS panel defaults to bottom:88px (embed.js inline CSS) which half-covers the orb;
     lift it above the launcher (30px bottom + 149px orb + 20px gap) and shorten it to fit.
     Phones (<= 560px) get their own rule below body.launcher-compact .co-embed-panel (#8078). */
  @media (min-width: 561px){
    .co-embed-panel { bottom: 200px !important; height: min(560px, calc(100vh - 232px)) !important; }
  }
  /* the photo is scaled 2.5x inside a clipped circle and the decorative rings orbit around the launcher; their boxes would otherwise swallow taps around the launcher - taps fall through to the button instead */
  .launcher-orb .l-photo, .launcher-orb .l-ring { pointer-events: none; }
  @keyframes pulse { 0%{box-shadow:0 0 0 0 rgba(52,199,89,.55);} 70%{box-shadow:0 0 0 13px rgba(52,199,89,0);} 100%{box-shadow:0 0 0 0 rgba(52,199,89,0);} }
  .launcher-bubble {
    position: absolute; z-index: 5; right: 224px; bottom: 48px; white-space: nowrap;
    background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: 11px 16px;
    box-shadow: var(--shadow); font-family:'Sora',sans-serif; font-weight:700; font-size:13.5px; color: var(--green-900);
  }
  .launcher-bubble small { display:block; font-weight:500; font-size:11.5px; color:var(--muted); margin-top:2px; }
  .launcher-bubble::after { content:""; position:absolute; right:-7px; bottom:20px; width:13px; height:13px; background:#fff; border-right:1px solid var(--line); border-bottom:1px solid var(--line); transform: rotate(-45deg); }
  .wa-btn {
    position: absolute; z-index: 5; left: -26px; bottom: 4px;
    width: 54px; height: 54px; border-radius: 50%; background: #25D366; display: grid; place-items: center;
    box-shadow: 0 10px 24px -8px rgba(37,211,102,.75); text-decoration: none;
    transition: transform .2s var(--ease);
  }
  .wa-btn:hover { transform: scale(1.09); }
  .wa-btn svg { width: 30px; height: 30px; fill: #fff; }
  /* compact state: desktop-style blob + rings + same photo zoom, just smaller */
  .launcher.is-compact .launcher-orb { width: 96px; height: 96px; filter: drop-shadow(0 12px 26px rgba(11,32,22,.42)); }
  /* blob, rings and photo all inherit desktop defaults — only fine-tune pulse position */
  .launcher.is-compact .launcher-orb .l-pulse { right: 8px; top: 6px; width: 13px; height: 13px; }
  /* the bubble only appears as a hint on hover/focus of the compact button */
  .launcher-bubble { opacity: 0; pointer-events: none; transform: translateX(12px); }
  .launcher.is-compact .launcher-bubble { right: 110px; bottom: 30px; }
  .launcher.is-compact:hover .launcher-bubble, .launcher.is-compact:focus-within .launcher-bubble { opacity: 1; transform: none; }
  .launcher.is-compact .wa-btn { left: -22px; bottom: -2px; width: 44px; height: 44px; }
  .launcher.is-compact .wa-btn svg { width: 24px; height: 24px; }
  body.launcher-compact .co-embed-panel { bottom: 120px !important; height: min(560px, calc(100vh - 152px)) !important; }
  /* phones (#8078): embed.js makes the panel full screen below 481px and edge to edge up to 560px; keep it
     a card instead: 12px from both edges, rounded, a soft shadow, above the compact launcher (18px + 96px
     orb + 6px). With the on-screen keyboard open it sits 12px above the keyboard and shrinks to the visible
     area, so the input stays in view: --co-kb (keyboard height) and --co-vv-top come from visualViewport
     (launcher script); without them 100dvh and the 120px clearance apply. */
  @media (max-width: 560px){
    body.launcher-compact .co-embed-panel {
      left: 12px !important; right: 12px !important; width: auto !important;
      bottom: max(120px, calc(var(--co-kb, 0px) + 12px)) !important;
      height: min(560px, calc(100dvh - var(--co-vv-top, 0px) - max(120px, calc(var(--co-kb, 0px) + 12px)) - 12px)) !important;
      border-radius: 18px !important;
      box-shadow: 0 22px 48px -12px rgba(11,32,22,.5), 0 4px 14px rgba(11,32,22,.16) !important;
    }
    /* the close button: a 40px tap target; the header padding is trimmed so it grows by only ~6px */
    body.launcher-compact .co-embed-header { padding-top: 4px; padding-bottom: 4px; }
    body.launcher-compact .co-embed-close { min-width: 40px; min-height: 40px; }
  }
  @media (max-width: 560px){
    .launcher { right: 18px; bottom: 18px; gap: 8px; }
    .launcher-bubble { display: none; }
    .launcher-orb .l-photo img { width: 84px; height: 100%; object-fit: cover; transform: scale(3.5); transform-origin: 39% 54%; object-position: -2px 22%; }
  }
  /* minimise (#7759, Lesiamon 18 Nov): a small "-" badge on the orb's top-left edge tucks the whole launcher
     (orb, hint bubble, WhatsApp) away into a "Chat" tab at the right screen edge, so it never hides the page.
     Both are siblings of the orb, not inside it: embed.js opens the chat on any click inside .launcher-orb. */
  .launcher-min {
    position: absolute; z-index: 6; left: 20px; top: 12px; width: 30px; height: 30px; padding: 0;
    display: grid; place-items: center; border-radius: 50%; cursor: pointer;
    background: #fff; color: var(--green-900); border: 1.5px solid var(--green-700);
    box-shadow: 0 6px 14px -6px rgba(11,32,22,.55); transition: transform .2s var(--ease), background-color .2s;
  }
  /* a larger tap area than the badge itself */
  .launcher-min::before { content: ""; position: absolute; inset: -7px; border-radius: 50%; }
  .launcher-min:hover { background: var(--green-100); transform: scale(1.08); }
  .launcher-min svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 2.6; stroke-linecap: round; }
  .launcher.is-compact .launcher-min { left: 0; top: 0; width: 26px; height: 26px; }
  .launcher.is-compact .launcher-min svg { width: 14px; height: 14px; }
  .launcher.is-minimised .launcher-orb, .launcher.is-minimised .launcher-bubble,
  .launcher.is-minimised .wa-btn, .launcher.is-minimised .launcher-min { display: none; }
  .launcher-tab {
    position: fixed; right: 0; bottom: 30px; z-index: 60; display: flex; align-items: center; gap: 7px;
    padding: 10px 14px 10px 13px; border: none; border-radius: 999px 0 0 999px; cursor: pointer;
    background: var(--green-700); color: #fff; font-family: 'Sora', sans-serif; font-weight: 700; font-size: 13.5px; line-height: 1;
    box-shadow: 0 10px 24px -10px rgba(11,32,22,.6); animation: tab-in .3s var(--ease);
    transition: padding .2s var(--ease), background-color .2s;
  }
  .launcher-tab[hidden] { display: none; }
  .launcher-tab:hover { background: var(--green-900); padding-right: 18px; }
  .launcher-tab svg { width: 20px; height: 20px; fill: currentColor; flex: none; }
  @keyframes tab-in { from { transform: translateX(100%); } }
  @media (max-width: 560px){ .launcher-tab { bottom: 18px; } }
  @media (prefers-reduced-motion: reduce){ .launcher-orb, .launcher .wa-btn, .launcher-bubble, .launcher-min, .launcher-tab { transition: none; } .launcher-tab { animation: none; } }

  /* subtle double text-shadow on all headings and body text */
  h1, h2, h3, h4, h5, h6, p {
    text-shadow: 0px 2px 0 rgba(70,70,70,.05), 2px 2px 0 rgba(70,70,70,.05), 0px -1px 0 rgba(70,70,70,.05), 2px -1px 0 rgba(70,70,70,.05);
  }

  /* entrance animations */
  .reveal { opacity: 0; transform: translateY(22px); animation: rise .9s var(--ease) forwards; }
  .d1{animation-delay:.05s} .d2{animation-delay:.15s} .d3{animation-delay:.28s} .d4{animation-delay:.4s} .d5{animation-delay:.52s}
  @keyframes rise { to { opacity:1; transform:none; } }
  @media (prefers-reduced-motion: reduce){ *{ animation:none !important; } .reveal{ opacity:1; transform:none; } .proof-visual .pv-scale{ transform:none; } }
</style>
<?php wp_head(); ?>
</head>
<body>
<?php wp_body_open(); ?>

  <!-- site-chrome:header (inc/site-chrome.php) -->
  <?php echo prospergenics_2026_site_header( array( 'autohide' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
  <?php do_action( 'prospergenics_2026_after_site_header' ); ?>

  <main id="main">

  <section class="hero">
    <!-- TOP: message (left, on paper) + team photo fading in from ~30% -->
    <div class="hero-top">
      <div class="hero-top-photo"></div>
      <div class="copy">
        <div class="copy-inner">
          <h1 class="reveal d1">You create <span class="accent">value</span></h1>
          <p class="sub reveal d2">Prospergenics is an ecosystem that helps you realize your true capacity.</p>
        </div>
      </div>
    </div>

    <!-- BOTTOM: interactive 4-slide showcase on a plain background -->
    <div class="hero-bottom">
      <div class="showcase reveal d3">
        <div class="showcase-menu">
          <a class="sc-tab active" href="/courses/" data-i="0"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3zm0 13L4.21 11.78 12 7.56l7.79 4.22L12 16zM5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg><span>Courses</span><span class="arr">→</span></a>
          <a class="sc-tab" href="/people/" data-i="1"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg><span>People</span><span class="arr">→</span></a>
          <a class="sc-tab" href="/tools/" data-i="2"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M13 13v8h8v-8h-8zM3 21h8v-8H3v8zM3 3v8h8V3H3zm13.66-1.31L11 7.34 16.66 13l5.66-5.66-5.66-5.65z"/></svg><span>Tools</span><span class="arr">→</span></a>
          <a class="sc-tab" href="/services/" data-i="3"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 6h-4V4c0-1.11-.89-2-2-2h-4c-1.11 0-2 .89-2 2v2H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2zm-6 0h-4V4h4v2z"/></svg><span>Services</span><span class="arr">→</span></a>
          <a class="sc-tab" href="/partners/" data-i="4"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 7V3H2v18h20V7H12zM6 19H4v-2h2v2zm0-4H4v-2h2v2zm0-4H4V9h2v2zm0-4H4V5h2v2zm4 12H8v-2h2v2zm0-4H8v-2h2v2zm0-4H8V9h2v2zm0-4H8V5h2v2zm10 12h-8v-2h2v-2h-2v-2h2v-2h-2V9h8v10zm-2-8h-2v2h2v-2zm0 4h-2v2h2v-2z"/></svg><span>Partners</span><span class="arr">→</span></a>
        </div>
        <a class="showcase-panel" id="scPanel" href="/courses/">
          <div class="sc-caption">
            <h2 id="scTitle">Learn and get certified</h2>
            <p id="scDesc">Turn knowledge into provable, useful skills.</p>
          </div>
          <span class="sc-go">→</span>
        </a>
      </div>
      <div class="hero-bottom-cta reveal d4">
        <p class="hbc-head">Need our <span class="accent">help?</span></p>
        <p class="hbc-body">Tell us what you want to achieve. We'll guide you through the next step.</p>
        <span class="hbc-arrow">
          Chat with us
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8-8-8z"/></svg>
        </span>
      </div>
    </div>
  </section>

  <!-- SECOND MESSAGE · who we are (summary of the About page) -->
  <section class="proof" id="about">
    <div class="proof-intro" data-scroll-scale="1.05" data-scroll-scale-from="0.97">
      <div class="proof-copy reveal d1">
        <h2 class="alchemy">Discover the&nbsp;alchemy <span class="accent">of prosperity</span></h2>
        <p>ProsperGenics is a community of people who want to create value for themselves, for others, and for the communities around them.</p>
      </div>
      <div class="proof-visual reveal d2">
        <a class="pv-scale pv-link" href="/courses/">
          <img decoding="async" width="1400" height="1050" data-lazy-src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/discover-alchemy.webp" alt="A ProsperGenics community session - browse the course material" />
          <noscript><img loading="lazy" decoding="async" width="1400" height="1050" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/discover-alchemy.webp" alt="A ProsperGenics community session - browse the course material" /></noscript>
          <span class="pv-caption">Browse Course Material <span class="arrow">&rarr;</span></span>
        </a>
      </div>
    </div>
  </section>
  <?php do_action('pg_news_front'); ?>

  <!-- VALUE TEST · five open questions, analysed by the CoachOS 'value-test' context on the
       prospergenics tenant (coaching.martiendejong.nl); everyone comes out valuable, each in
       their own way. Result ends with a CTA to the courses signup. -->
  <section class="vtest" id="value-test">
    <div class="projects-head">
      <h2>How valuable <span class="accent">are you?</span></h2>
      <p>Five honest questions. Take the test and find out where your value lies.</p>
    </div>
    <div class="vtest-box" data-scroll-scale="1" data-scroll-scale-from="0.84" data-scroll-scale-window="0.65">
      <div class="vtest-in" id="vtStage">
        <div class="vt-progress" id="vtProgress" aria-hidden="true"></div>
        <div class="vt-question" id="vtQuestion"></div>
        <div class="vt-field"><textarea class="vt-answer" id="vtAnswer" rows="4" aria-labelledby="vtQuestion" placeholder="Just write what comes up - there are no wrong answers."></textarea></div>
        <div class="vt-nav">
          <button class="vt-back" id="vtBack" type="button" style="visibility:hidden">&larr; Back</button>
          <button class="btn btn-primary" id="vtNext" type="button">Next <span class="arrow">&rarr;</span></button>
          <span class="vt-hint" id="vtHint"></span>
        </div>
        <div class="vt-error" id="vtError" role="alert" style="display:none"></div>
      </div>
    </div>
  </section>

  <!-- COMMUNITY VOICES · flowing banner. The cards between the people:slider markers are generated
       by people/build-profiles.py from PROFILES (the "slider" flag): edit them there, never here.
       Two identical .flow-sets make the loop seamless; each holds a multiple of 3 cards (see the
       bob keyframes note in the CSS). -->
  <section class="voices" id="voices">
    <div class="voices-head">
      <h2>Meet the <span class="accent">alchemists</span></h2>
      <p>The people who turn skills, ideas and opportunities into real value.</p>
      <p class="voices-links"><a href="/people/">All people &rarr;</a><a href="/experts/">Our experts &rarr;</a><a href="<?php echo esc_url( home_url( '/' ) ); ?>community/">Community stories &rarr;</a><button class="flow-toggle" id="flowToggle" type="button"><span class="sc-toggle-icon" aria-hidden="true"></span><span class="flow-toggle-label">Pause the moving portraits</span></button></p>
    </div>
    <div class="flow" data-scroll-scale="1.3" data-scroll-scale-from="0.8" data-scroll-scale-window="0.65">
      <div class="flow-tri" aria-hidden="true"><span><i></i></span></div>
      <div class="flow-tri flow-tri2" aria-hidden="true"><span><i></i></span></div>
      <div class="flow-track">
        <!-- people:slider -->
        <div class="flow-set">
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/martien/">
            <span class="fc-ring" aria-hidden="true"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="830" height="830" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/martien.webp" alt="Martien de Jong" style="object-position: 45% 25%" /></span>
            <div class="fc-name">Martien de Jong</div>
            <div class="fc-role">Software Developer, Founder</div>
            <p class="fc-quote">"I'm building Jengo, our AI agent platform. It runs most of what we ship."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/simitia/">
            <span class="fc-ring" aria-hidden="true"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/sandra_profile-300x300.webp" alt="Simitia Mpoe" style="object-position: center 25%" /></span>
            <div class="fc-name">Simitia Mpoe</div>
            <div class="fc-role">Founding team, Software Developer, Founder of Maa-Link Ride</div>
            <p class="fc-quote">"I design and build web products, and I'm growing my own business with everything I learn."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/diko/">
            <span class="fc-ring" aria-hidden="true"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/diko_profile-300x300.webp" alt="Diko Mohammed" style="object-position: center 30%" /></span>
            <div class="fc-name">Diko Mohammed</div>
            <div class="fc-role">Founding team, Software Developer, Co-Founder of Afrigentic</div>
            <p class="fc-quote">"I turn opportunities into products. Right now that means integrations and new partnerships."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/sjoerd/">
            <span class="fc-ring" aria-hidden="true"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="1269" height="840" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/sjoerd-wide.webp" alt="Sjoerd Schepman" style="object-position: 50% 15%" /></span>
            <div class="fc-name">Sjoerd Schepman</div>
            <div class="fc-role">Curator Perridon Holdings, Supporting member</div>
            <p class="fc-quote">"I curate the Perridon collection, researching the provenance and the stories behind every piece."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/faith/">
            <span class="fc-ring" aria-hidden="true"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/faith-nkumun-300x300.webp" alt="Faith Nkumun" style="object-position: center 20%" /></span>
            <div class="fc-name">Faith Nkumun</div>
            <div class="fc-role">Entrepreneur, Community member</div>
            <p class="fc-quote">"I had a small store in Oloolaimutia. Here I learned the business skills to take it further."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/maxwell/">
            <span class="fc-ring" aria-hidden="true"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/maxwell-300x300.webp" alt="Maxwell" style="object-position: center 20%" /></span>
            <div class="fc-name">Maxwell</div>
            <div class="fc-role">Student, Community member</div>
            <p class="fc-quote">"I'm still studying, and I apply what I learn on real projects with real customers."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/lessy/">
            <span class="fc-ring" aria-hidden="true"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/lessy_profile-300x300.webp" alt="Finehas Lesiamon" style="object-position: center 25%" /></span>
            <div class="fc-name">Finehas Lesiamon</div>
            <div class="fc-role">Founding team, Trainer, Software Developer</div>
            <p class="fc-quote">"I develop software and train new developers. Good software starts with understanding people."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/frank/">
            <span class="fc-ring" aria-hidden="true"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/frank_profile-300x300.webp" alt="Frank Kobaai" style="object-position: center 25%" /></span>
            <div class="fc-name">Frank Kobaai</div>
            <div class="fc-role">Founding team, Trainer, Software Developer</div>
            <p class="fc-quote">"I build and ship features for our web platforms, with real responsibility from day one."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/sophy/">
            <span class="fc-ring" aria-hidden="true"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/sofy-300x300.webp" alt="Sophy Nashipae de Jong" style="object-position: center 20%" /></span>
            <div class="fc-name">Sophy Nashipae de Jong</div>
            <div class="fc-role">Community member</div>
            <p class="fc-quote">"I'm learning Dutch with our own coach app. Learning works better when it feels personal."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/mayiani/">
            <span class="fc-ring" aria-hidden="true"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/mayiani-300x300.webp" alt="Mayiani Nanana Mpoe" style="object-position: center 40%" /></span>
            <div class="fc-name">Mayiani Nanana Mpoe</div>
            <div class="fc-role">Active community member</div>
            <p class="fc-quote">"I'm learning digital skills step by step and putting them to work in daily life."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/lou/">
            <span class="fc-ring" aria-hidden="true"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/lou-300x300.webp" alt="Lou Marten" style="object-position: center 30%" /></span>
            <div class="fc-name">Lou Marten</div>
            <div class="fc-role">Marketing, Supporting member</div>
            <p class="fc-quote">"I work on our brand and marketing, finding the right words for what we build."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/natumi/">
            <span class="fc-ring" aria-hidden="true"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/natumi-300x300.webp" alt="Natumi" style="object-position: center 30%" /></span>
            <div class="fc-name">Natumi</div>
            <div class="fc-role">Livestock keeper, Community member</div>
            <p class="fc-quote">"People invested in me. I grew my herd and the results now pay the school fees."</p>
          </a>
        </div>
        <div class="flow-set" aria-hidden="true">
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/martien/" tabindex="-1">
            <span class="fc-ring"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="830" height="830" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/martien.webp" alt="" style="object-position: 45% 25%" /></span>
            <div class="fc-name">Martien de Jong</div>
            <div class="fc-role">Software Developer, Founder</div>
            <p class="fc-quote">"I'm building Jengo, our AI agent platform. It runs most of what we ship."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/simitia/" tabindex="-1">
            <span class="fc-ring"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/sandra_profile-300x300.webp" alt="" style="object-position: center 25%" /></span>
            <div class="fc-name">Simitia Mpoe</div>
            <div class="fc-role">Founding team, Software Developer, Founder of Maa-Link Ride</div>
            <p class="fc-quote">"I design and build web products, and I'm growing my own business with everything I learn."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/diko/" tabindex="-1">
            <span class="fc-ring"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/diko_profile-300x300.webp" alt="" style="object-position: center 30%" /></span>
            <div class="fc-name">Diko Mohammed</div>
            <div class="fc-role">Founding team, Software Developer, Co-Founder of Afrigentic</div>
            <p class="fc-quote">"I turn opportunities into products. Right now that means integrations and new partnerships."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/sjoerd/" tabindex="-1">
            <span class="fc-ring"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="1269" height="840" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/sjoerd-wide.webp" alt="" style="object-position: 50% 15%" /></span>
            <div class="fc-name">Sjoerd Schepman</div>
            <div class="fc-role">Curator Perridon Holdings, Supporting member</div>
            <p class="fc-quote">"I curate the Perridon collection, researching the provenance and the stories behind every piece."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/faith/" tabindex="-1">
            <span class="fc-ring"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/faith-nkumun-300x300.webp" alt="" style="object-position: center 20%" /></span>
            <div class="fc-name">Faith Nkumun</div>
            <div class="fc-role">Entrepreneur, Community member</div>
            <p class="fc-quote">"I had a small store in Oloolaimutia. Here I learned the business skills to take it further."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/maxwell/" tabindex="-1">
            <span class="fc-ring"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/maxwell-300x300.webp" alt="" style="object-position: center 20%" /></span>
            <div class="fc-name">Maxwell</div>
            <div class="fc-role">Student, Community member</div>
            <p class="fc-quote">"I'm still studying, and I apply what I learn on real projects with real customers."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/lessy/" tabindex="-1">
            <span class="fc-ring"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/lessy_profile-300x300.webp" alt="" style="object-position: center 25%" /></span>
            <div class="fc-name">Finehas Lesiamon</div>
            <div class="fc-role">Founding team, Trainer, Software Developer</div>
            <p class="fc-quote">"I develop software and train new developers. Good software starts with understanding people."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/frank/" tabindex="-1">
            <span class="fc-ring"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/frank_profile-300x300.webp" alt="" style="object-position: center 25%" /></span>
            <div class="fc-name">Frank Kobaai</div>
            <div class="fc-role">Founding team, Trainer, Software Developer</div>
            <p class="fc-quote">"I build and ship features for our web platforms, with real responsibility from day one."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/sophy/" tabindex="-1">
            <span class="fc-ring"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/sofy-300x300.webp" alt="" style="object-position: center 20%" /></span>
            <div class="fc-name">Sophy Nashipae de Jong</div>
            <div class="fc-role">Community member</div>
            <p class="fc-quote">"I'm learning Dutch with our own coach app. Learning works better when it feels personal."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/mayiani/" tabindex="-1">
            <span class="fc-ring"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/mayiani-300x300.webp" alt="" style="object-position: center 40%" /></span>
            <div class="fc-name">Mayiani Nanana Mpoe</div>
            <div class="fc-role">Active community member</div>
            <p class="fc-quote">"I'm learning digital skills step by step and putting them to work in daily life."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/lou/" tabindex="-1">
            <span class="fc-ring"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/lou-300x300.webp" alt="" style="object-position: center 30%" /></span>
            <div class="fc-name">Lou Marten</div>
            <div class="fc-role">Marketing, Supporting member</div>
            <p class="fc-quote">"I work on our brand and marketing, finding the right words for what we build."</p>
          </a>
          <a class="flow-card" href="<?php echo esc_url( home_url( '/' ) ); ?>people/natumi/" tabindex="-1">
            <span class="fc-ring"></span>
            <span class="fc-portrait"><img loading="lazy" decoding="async" width="300" height="300" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/natumi-300x300.webp" alt="" style="object-position: center 30%" /></span>
            <div class="fc-name">Natumi</div>
            <div class="fc-role">Livestock keeper, Community member</div>
            <p class="fc-quote">"People invested in me. I grew my herd and the results now pay the school fees."</p>
          </a>
        </div>
        <!-- /people:slider -->
      </div>
      <div class="flow-lens" aria-hidden="true"></div>
    </div>
  </section>

  <!-- TOOLS · the seven systems we built ourselves and use daily, the same list as /tools/ (the
       jengo-listings "tools" collection), each a link to its /tools/<slug>/ page. The preview shows a
       real screenshot where we have one (Jengo, SEO God) and otherwise an honest branded panel:
       icon, the tool's own tagline, description and skills, never a made-up UI. -->
  <section class="projects" id="projects">
    <div class="projects-head">
      <h2>Tools we use, <span class="accent">built ourselves</span></h2>
      <p>The systems behind our daily work. We use them, we build them, we offer them.</p>
      <p class="tools-all"><a class="tp-go" href="/tools/">All tools <span class="arrow" aria-hidden="true">&rarr;</span></a></p>
    </div>
    <div class="tools" data-scroll-scale="1" data-scroll-scale-from="0.94">
      <ul class="tools-list">
        <li><a class="tool-item is-active" href="/tools/jengo/" data-i="0"><span class="tool-ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M7 9l3 3-3 3M13 15h4"/></svg></span><span class="tool-txt"><span class="tool-name">Jengo</span><span class="tool-line">An AI developer: plans, codes, reviews, deploys.</span></span><span class="tool-arr" aria-hidden="true">&rarr;</span></a></li>
        <li><a class="tool-item" href="/tools/coachos/" data-i="1"><span class="tool-ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/><path d="M8.5 12h.01M12 12h.01M15.5 12h.01"/></svg></span><span class="tool-txt"><span class="tool-name">CoachOS</span><span class="tool-line">Your knowledge as AI chat, courses and videos.</span></span><span class="tool-arr" aria-hidden="true">&rarr;</span></a></li>
        <li><a class="tool-item" href="/tools/jengowork/" data-i="2"><span class="tool-ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="4" width="5" height="13" rx="1.5"/><rect x="9.5" y="4" width="5" height="9" rx="1.5"/><rect x="16" y="4" width="5" height="16" rx="1.5"/></svg></span><span class="tool-txt"><span class="tool-name">JengoWork</span><span class="tool-line">Task boards for AI agents and people.</span></span><span class="tool-arr" aria-hidden="true">&rarr;</span></a></li>
        <li><a class="tool-item" href="/tools/jengo-meet/" data-i="3"><span class="tool-ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3M8.5 21h7"/></svg></span><span class="tool-txt"><span class="tool-name">Jengo Meet</span><span class="tool-line">Records, transcribes and summarises meetings.</span></span><span class="tool-arr" aria-hidden="true">&rarr;</span></a></li>
        <li><a class="tool-item" href="/tools/jengomail/" data-i="4"><span class="tool-ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3.5 7.5l8.5 6 8.5-6"/></svg></span><span class="tool-txt"><span class="tool-name">JengoMail</span><span class="tool-line">Shared inboxes with AI triage and drafting.</span></span><span class="tool-arr" aria-hidden="true">&rarr;</span></a></li>
        <li><a class="tool-item" href="/tools/jengo-knowledge/" data-i="5"><span class="tool-ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="6" cy="6" r="2.5"/><circle cx="18" cy="7" r="2.5"/><circle cx="12" cy="18" r="2.5"/><path d="M8.5 6.2l7 .6M7.2 8.3l3.6 7.4M16.8 9.3l-3.6 6.5"/></svg></span><span class="tool-txt"><span class="tool-name">Jengo Knowledge</span><span class="tool-line">Knowledge search with RAG and an ontology.</span></span><span class="tool-arr" aria-hidden="true">&rarr;</span></a></li>
        <li><a class="tool-item" href="/tools/seo-god/" data-i="6"><span class="tool-ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.3 15.3L21 21M7.5 12.5l2-2 1.5 1.5 2.5-3"/></svg></span><span class="tool-txt"><span class="tool-name">SEO God</span><span class="tool-line">Automated SEO and AI-optimisation at scale.</span></span><span class="tool-arr" aria-hidden="true">&rarr;</span></a></li>
        <li><a class="tool-item" href="/tools/jengomail-reporter/" data-i="7"><span class="tool-ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M8 12.5l2.7 2.7L16 9.5"/></svg></span><span class="tool-txt"><span class="tool-name">JengoMail Reporter</span><span class="tool-line">Flags important mail and drafts your reply.</span></span><span class="tool-arr" aria-hidden="true">&rarr;</span></a></li>
      </ul>
      <div class="tools-stage">
        <div class="tool-panel" data-i="0">
          <div class="tp-media"><img loading="lazy" decoding="async" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/jengo-task-outcomes.webp" width="1000" height="910" alt="The Jengo dashboard: tasks its agents completed and rescheduled over the last 30 days, with cost per task" /></div>
          <div class="tp-body">
            <h3>Jengo</h3>
            <p>Our autonomous AI development system. It picks up tasks from a board, researches, writes, reviews and deploys code, steered from a chat on your phone.</p>
            <div class="tp-foot"><a class="tp-go" href="/tools/jengo/">Explore Jengo <span class="arrow" aria-hidden="true">&rarr;</span></a><ul class="tp-chips" aria-label="Jengo skills"><li>AI agent</li><li>Software development</li><li>Automation</li></ul></div>
          </div>
        </div>
        <div class="tool-panel tp-branded" data-i="1" hidden>
          <div class="tp-media tp-art"><span class="tp-art-ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/><path d="M8.5 12h.01M12 12h.01M15.5 12h.01"/></svg></span><p class="tp-art-tag">AI coaching: chat, courses and avatar videos under your own brand.</p></div>
          <div class="tp-body">
            <h3>CoachOS</h3>
            <p>Turns an organisation&#39;s knowledge into an assistant: an embeddable AI chat, courses and avatar videos. The chat on this site runs on it.</p>
            <div class="tp-foot"><a class="tp-go" href="/tools/coachos/">Explore CoachOS <span class="arrow" aria-hidden="true">&rarr;</span></a><ul class="tp-chips" aria-label="CoachOS skills"><li>AI chat</li><li>Courses</li><li>Avatar videos</li></ul></div>
          </div>
        </div>
        <div class="tool-panel tp-branded" data-i="2" hidden>
          <div class="tp-media tp-art"><span class="tp-art-ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="4" width="5" height="13" rx="1.5"/><rect x="9.5" y="4" width="5" height="9" rx="1.5"/><rect x="16" y="4" width="5" height="16" rx="1.5"/></svg></span><p class="tp-art-tag">Task boards where humans and AI agents work side by side.</p></div>
          <div class="tp-body">
            <h3>JengoWork</h3>
            <p>Task management with kanban boards, swimlanes, scoring and review gates, built so AI agents and people work side by side.</p>
            <div class="tp-foot"><a class="tp-go" href="/tools/jengowork/">Explore JengoWork <span class="arrow" aria-hidden="true">&rarr;</span></a><ul class="tp-chips" aria-label="JengoWork skills"><li>Task management</li><li>Kanban</li><li>AI agents</li></ul></div>
          </div>
        </div>
        <div class="tool-panel tp-branded" data-i="3" hidden>
          <div class="tp-media tp-art"><span class="tp-art-ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3M8.5 21h7"/></svg></span><p class="tp-art-tag">Record, transcribe, summarise, follow up.</p></div>
          <div class="tp-body">
            <h3>Jengo Meet</h3>
            <p>Records and transcribes meetings, with structured summaries, action points and search.</p>
            <div class="tp-foot"><a class="tp-go" href="/tools/jengo-meet/">Explore Jengo Meet <span class="arrow" aria-hidden="true">&rarr;</span></a><ul class="tp-chips" aria-label="Jengo Meet skills"><li>Meetings</li><li>Transcription</li><li>Summaries</li></ul></div>
          </div>
        </div>
        <div class="tool-panel tp-branded" data-i="4" hidden>
          <div class="tp-media tp-art"><span class="tp-art-ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3.5 7.5l8.5 6 8.5-6"/></svg></span><p class="tp-art-tag">Web e-mail with shared inboxes, rules and AI assistance.</p></div>
          <div class="tp-body">
            <h3>JengoMail</h3>
            <p>Web e-mail with personal and shared inboxes, rules and snippets, and AI help for triage and drafting.</p>
            <div class="tp-foot"><a class="tp-go" href="/tools/jengomail/">Explore JengoMail <span class="arrow" aria-hidden="true">&rarr;</span></a><ul class="tp-chips" aria-label="JengoMail skills"><li>E-mail</li><li>Shared inbox</li><li>Automation</li></ul></div>
          </div>
        </div>
        <div class="tool-panel tp-branded" data-i="5" hidden>
          <div class="tp-media tp-art"><span class="tp-art-ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="6" cy="6" r="2.5"/><circle cx="18" cy="7" r="2.5"/><circle cx="12" cy="18" r="2.5"/><path d="M8.5 6.2l7 .6M7.2 8.3l3.6 7.4M16.8 9.3l-3.6 6.5"/></svg></span><p class="tp-art-tag">A knowledge base your agents and your team can actually query.</p></div>
          <div class="tp-body">
            <h3>Jengo Knowledge</h3>
            <p>A knowledge system with retrieval-augmented search, an agent chat with tools, and an ontology with provenance.</p>
            <div class="tp-foot"><a class="tp-go" href="/tools/jengo-knowledge/">Explore Jengo Knowledge <span class="arrow" aria-hidden="true">&rarr;</span></a><ul class="tp-chips" aria-label="Jengo Knowledge skills"><li>Knowledge base</li><li>RAG</li><li>Ontology</li></ul></div>
          </div>
        </div>
        <div class="tool-panel" data-i="6" hidden>
          <div class="tp-media"><img loading="lazy" decoding="async" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/seomagic.webp" width="1054" height="610" alt="The SEO God start page: WordPress SEO automation with automated analysis, smart content and real-time tracking" /></div>
          <div class="tp-body">
            <h3>SEO God</h3>
            <p>Automates SEO and AI-optimisation: content, on-page optimisation and translations at scale.</p>
            <div class="tp-foot"><a class="tp-go" href="/tools/seo-god/">Explore SEO God <span class="arrow" aria-hidden="true">&rarr;</span></a><ul class="tp-chips" aria-label="SEO God skills"><li>SEO</li><li>AI-optimisation</li><li>Content</li></ul></div>
          </div>
        </div>
        <div class="tool-panel tp-branded" data-i="7" hidden>
          <div class="tp-media tp-art"><span class="tp-art-ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M8 12.5l2.7 2.7L16 9.5"/></svg></span><p class="tp-art-tag">Important mail, found and answered.</p></div>
          <div class="tp-body">
            <h3>JengoMail Reporter</h3>
            <p>A Windows tray app that watches JengoMail, spots the mail that needs action, and starts Jengo to prepare a draft reply with the offer or plan it needs.</p>
            <div class="tp-foot"><a class="tp-go" href="/tools/jengomail-reporter/">Explore JengoMail Reporter <span class="arrow" aria-hidden="true">&rarr;</span></a><ul class="tp-chips" aria-label="JengoMail Reporter skills"><li>E-mail</li><li>Windows app</li><li>AI drafting</li></ul></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- SERVICES · what we do for clients; each card leads to a showcase page with the
       real projects as examples (CoachOS: POG dorpsgids, citizenship, Karibu Mara;
       research: Art Revisionist; provenance: Bugatti Insights; online presence:
       SEO God, Port of Giethoorn, Art Revisionist). Card #7219 (Lesiamon, "build it"): white cards
       with a labelled real example (CoachOS has no screenshot of its own, so a branded panel), three
       "what you get" points and a "See ..." link each; the content is wp/inc/services/services.json,
       shared with /services/, written in here by site_chrome.py. -->
  <section class="projects svc-section" id="services">
    <div class="projects-head">
      <h2>Our <span class="accent">services</span></h2>
      <p>What we do for organisations, powered by the systems above.</p>
    </div>
    <!-- services:cards -->
    <div class="svc-grid">
      <article class="svc-card">
        <figure class="svc-media"><img src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/coachos-chat.webp" width="1120" height="630" alt="" loading="lazy" decoding="async" style="object-position:50% 50%" /><figcaption class="svc-ex">Example: the chat on this site</figcaption></figure>
        <div class="svc-body">
          <h3 class="svc-name">CoachOS</h3>
          <p class="svc-promise">AI chat, courses and avatar videos for your organisation, on your own platform.</p>
          <ul class="svc-points"><li>A chat assistant trained on your knowledge</li><li>Courses with progress tracking</li><li>Avatar videos, under your own brand</li></ul>
          <a class="svc-more" href="/services/coachos/">See CoachOS <span aria-hidden="true">→</span></a>
        </div>
      </article>
      <article class="svc-card">
        <figure class="svc-media"><img src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/artrevisionist-home.webp" width="1351" height="760" alt="" loading="lazy" decoding="async" style="object-position:50% 20%" /><figcaption class="svc-ex">Example: Art Revisionist</figcaption></figure>
        <div class="svc-body">
          <h3 class="svc-name">Research &amp; investigation</h3>
          <p class="svc-promise">Deep research that corrects the record, with evidence anyone can verify.</p>
          <ul class="svc-points"><li>Every claim traced to a source</li><li>Art attribution and historical questions</li><li>Findings published so others can check them</li></ul>
          <a class="svc-more" href="/services/research/">See research <span aria-hidden="true">→</span></a>
        </div>
      </article>
      <article class="svc-card">
        <figure class="svc-media"><img src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/bugatti-insights.webp" width="512" height="512" alt="" loading="lazy" decoding="async" style="object-position:50% 60%" /><figcaption class="svc-ex">Example: Bugatti Insights</figcaption></figure>
        <div class="svc-body">
          <h3 class="svc-name">Provenance</h3>
          <p class="svc-promise">Provenance systems that give objects a verifiable history.</p>
          <ul class="svc-points"><li>Structured records of who, when and where</li><li>Documented sources for each claim</li><li>A public page that tells the object&#039;s story</li></ul>
          <a class="svc-more" href="/services/provenance/">See provenance <span aria-hidden="true">→</span></a>
        </div>
      </article>
      <article class="svc-card">
        <figure class="svc-media"><img src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/seomagic-hero.webp" width="854" height="480" alt="" loading="lazy" decoding="async" style="object-position:50% 0%" /><figcaption class="svc-ex">Example: our SEO tool</figcaption></figure>
        <div class="svc-body">
          <h3 class="svc-name">Online presence</h3>
          <p class="svc-promise">Websites, SEO, AI-optimisation and social media that get you found.</p>
          <ul class="svc-points"><li>A website built and run for you</li><li>Found in search and in AI answers</li><li>Social media promotion as one system</li></ul>
          <a class="svc-more" href="/services/online-presence/">See online presence <span aria-hidden="true">→</span></a>
        </div>
      </article>
    </div>
    <div class="svc-cta"><a class="svc-cta-btn" href="<?php echo esc_url( prospergenics_2026_contact_url( 'Services for my organisation' ) ); ?>">Discuss your project <span aria-hidden="true">→</span></a><p class="svc-cta-note">Not sure which fits? Tell us the problem and we&#039;ll suggest one.</p></div>
    <!-- /services:cards -->
  </section>

  <!-- PROGRAMS · the four program pages and /about/ linked from the homepage so they are discovered
       and crawled (task 3371). Same cards as the partners below. -->
  <section class="projects" id="programs">
    <div class="projects-head">
      <h2>Our <span class="accent">programs</span></h2>
      <p>Structured paths from where you are to where you want to be. <a href="/about/">About ProsperGenics</a></p>
    </div>
    <div class="plist" data-scroll-scale="1" data-scroll-scale-from="0.84">
      <a class="partner" href="/ai-and-technology-training/">
        <span class="pr-in"><strong>AI &amp; Technology</strong><span class="pr-what">AI and technology training for digital skills</span></span>
      </a>
      <a class="partner" href="/community-development/">
        <span class="pr-in"><strong>Community Development</strong><span class="pr-what">Building capacity and leadership in communities</span></span>
      </a>
      <a class="partner" href="/entrepreneurship-support/">
        <span class="pr-in"><strong>Entrepreneurship</strong><span class="pr-what">Start and grow your own business</span></span>
      </a>
      <a class="partner" href="/claude-code-cursor-coaching/">
        <span class="pr-in"><strong>Claude Code Coaching</strong><span class="pr-what">AI-assisted development for teams and individuals</span></span>
      </a>
    </div>
  </section>

  <!-- PARTNERS · mirrors the Partners slide in the hero; /partners becomes the full
       filterable list page (see docs/listing-pages-architecture.md). Only live partners are
       listed: the ones still in progress (Eblossm, Port of Giethoorn, De Dames van De Jonge, AgentX) are
       added once they are live (audit UX-8). -->
  <section class="projects" id="partners">
    <div class="projects-head">
      <h2>Our <span class="accent">partners</span></h2>
      <p>Companies and organisations we create value with.</p>
    </div>
    <div class="plist" data-scroll-scale="1" data-scroll-scale-from="0.84">
      <a class="partner" href="https://martiendejong.nl" target="_blank" rel="noopener">
        <span class="pr-in"><strong>Martien de Jong</strong><span class="pr-what">Software development</span><span class="pr-domain">martiendejong.nl</span></span>
      </a>
      <a class="partner" href="https://bugattiinsights.com" target="_blank" rel="noopener">
        <span class="pr-in"><strong>Bugatti Insights</strong><span class="pr-what">Automotive provenance research</span><span class="pr-domain">bugattiinsights.com</span></span>
      </a>
      <a class="partner" href="https://artrevisionist.com" target="_blank" rel="noopener">
        <span class="pr-in"><strong>Art Revisionist</strong><span class="pr-what">Historical art attribution research</span><span class="pr-domain">artrevisionist.com</span></span>
      </a>
    </div>
  </section>

  </main>

  <!-- site-chrome:footer (inc/site-chrome.php) -->
  <?php echo prospergenics_2026_site_footer(); // phpcs:ignore WordPress.Security.EscapeOutput ?>

  <!-- Floating chat launcher: ProsperGenics coach (CoachOS tenant) + WhatsApp; the "-" badge minimises it
       to the "Chat" tab (#7759).
       Compact round button by default; full size (orb + bubble) only while the "Not sure where
       to start?" block is on screen on desktop, where space is reserved for it. -->
  <div class="launcher">
    <div class="launcher-bubble">Chat with ProsperGenics<small>Ask about tools, training &amp; projects</small></div>
    <button class="launcher-orb" type="button" aria-haspopup="dialog" aria-label="Open ProsperGenics chat">
      <span class="l-ring"></span><span class="l-ring l-ring2"></span>
      <span class="l-blob"></span>
      <span class="l-photo"><img decoding="async" width="600" height="800" data-lazy-src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/contact-bg.webp" data-lazy-late alt="Lessy &amp; Diko — chat with ProsperGenics" /><noscript><img decoding="async" width="600" height="800" src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/contact-bg.webp" alt="Lessy &amp; Diko — chat with ProsperGenics" /></noscript></span>
      <span class="l-pulse"></span>
    </button>
    <a class="wa-btn" href="https://wa.me/254741619743" target="_blank" rel="noopener" aria-label="Chat with ProsperGenics on WhatsApp" title="Chat with ProsperGenics on WhatsApp">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38c1.45.79 3.08 1.2 4.79 1.2h.01c5.46 0 9.9-4.45 9.9-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2m0 1.67c2.2 0 4.27.86 5.82 2.42a8.2 8.2 0 0 1 2.42 5.82c0 4.54-3.7 8.24-8.25 8.24-1.52 0-3.01-.41-4.3-1.19l-.31-.18-3.12.82.83-3.04-.2-.32a8.17 8.17 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.24-8.24M8.53 7.33c-.17 0-.44.06-.67.31-.23.25-.88.86-.88 2.1 0 1.24.9 2.43 1.03 2.6.13.17 1.76 2.68 4.25 3.76.59.26 1.06.41 1.42.52.6.19 1.14.16 1.57.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.08.15-1.18-.06-.1-.23-.16-.48-.29-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.13-.17.25-.64.81-.79.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.24-1.47-1.38-1.72-.14-.25-.02-.38.11-.51.11-.11.25-.29.37-.43.12-.14.16-.25.25-.42.08-.16.04-.3-.02-.42-.06-.12-.56-1.35-.77-1.85-.2-.48-.41-.42-.56-.42-.14-.01-.31-.01-.48-.01"/></svg>
    </a>
    <button class="launcher-min" type="button" aria-expanded="true" aria-label="Minimise the chat button" title="Minimise the chat button">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 12h12"/></svg>
    </button>
    <button class="launcher-tab" type="button" aria-expanded="false" aria-label="Show the chat button" hidden>
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3C6.48 3 2 6.92 2 11.75c0 2.47 1.18 4.7 3.07 6.29-.2 1.32-.83 2.55-1.9 3.53a.5.5 0 0 0 .37.86c2.07-.06 3.8-.78 5.03-1.66.99.25 2.14.48 3.43.48 5.52 0 10-3.92 10-8.75S17.52 3 12 3"/></svg>
      <span>Chat</span>
    </button>
  </div>

  <!-- ProsperGenics coach chat (CoachOS tenant 'prospergenics'): takeover mode, the launcher
       orb is the trigger so the widget renders no floating button of its own -->
  <?php echo prospergenics_2026_coach_embed(); // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped in inc/coach-context.php ?>

  <script>
    const SLIDES = [
      { t:"Learn and get certified", d:"Turn knowledge into provable, useful skills.",                               img:"<?php echo esc_url( get_template_directory_uri() ); ?>/assets/sandra.webp",              pos:"90% 32%",    href:"/courses/" },
      { t:"Find value-creators", d:"Meet engineers, designers, researchers and entrepreneurs.", img:"<?php echo esc_url( get_template_directory_uri() ); ?>/assets/sjoerd-wide.webp",          pos:"80% 45%",    href:"/people/" },
      { t:"Expand your capacity", d:"A curated directory of online tools that make your life easier.",               img:"<?php echo esc_url( get_template_directory_uri() ); ?>/assets/programs-bg.webp",         pos:"center 45%", href:"/tools/" },
      { t:"Maximize your value", d:"Lets build and optimize your processes together.",                              img:"<?php echo esc_url( get_template_directory_uri() ); ?>/assets/maximize.webp",             pos:"center 32%", href:"/services/" },
      { t:"Our partners", d:"The companies and organisations we create value with.",                               img:"<?php echo esc_url( get_template_directory_uri() ); ?>/assets/value.webp",                pos:"center 55%", href:"/partners/" },
    ];
    // Showcase (audit UX-10): advances every 5s, but never under prefers-reduced-motion, never while
    // the pointer or keyboard focus is inside it (so the panel link can't change under the pointer),
    // and not again after any interaction (previewing a tab). The tabs are links: hovering or
    // focusing one previews its slide, activating it opens the section. No visible pause button:
    // Martien asked for it to be removed (meeting 26 Oct, card #6554).
    const showcase = document.querySelector('.showcase');
    const panel = document.getElementById('scPanel');
    const title = document.getElementById('scTitle');
    const desc  = document.getElementById('scDesc');
    const tabs  = Array.from(document.querySelectorAll('.sc-tab'));
    const scReduce = window.matchMedia('(prefers-reduced-motion: reduce)');
    let idx = 0, timer = null, stopped = scReduce.matches, hovering = false, focused = false;
    function show(i){
      idx = i; const s = SLIDES[i];
      tabs.forEach((t,j)=> t.classList.toggle('active', j===i));
      panel.style.backgroundImage = "url('" + s.img + "')";
      panel.style.backgroundPosition = s.pos;
      title.textContent = s.t; desc.textContent = s.d;
      panel.setAttribute('href', s.href);
    }
    function sync(){
      clearInterval(timer); timer = null;
      if (!stopped && !hovering && !focused) timer = setInterval(()=> show((idx+1)%SLIDES.length), 5000);
    }
    function stop(){ if (!stopped) { stopped = true; sync(); } }
    tabs.forEach((t,i)=>{
      t.addEventListener('mouseenter', ()=>{ show(i); stop(); });
      t.addEventListener('focus', ()=>{ show(i); stop(); });
    });
    showcase.addEventListener('mouseenter', ()=>{ hovering = true; sync(); });
    showcase.addEventListener('mouseleave', ()=>{ hovering = false; sync(); });
    showcase.addEventListener('focusin', ()=>{ focused = true; sync(); });
    showcase.addEventListener('focusout', (e)=>{ if (!showcase.contains(e.relatedTarget)) { focused = false; sync(); } });
    const onReduce = ()=>{ if (scReduce.matches) stop(); };
    if (scReduce.addEventListener) scReduce.addEventListener('change', onReduce); else if (scReduce.addListener) scReduce.addListener(onReduce);
    show(0); sync();

    // Tools showcase: hovering or focusing a tool shows its preview panel (no autoplay). A mouse
    // click or Enter opens the tool's page straight away; on a touch screen the first tap on
    // another tool previews it and the next tap (or "Explore") opens it. Below 981px the preview
    // is not shown and every tap simply follows the link.
    (function () {
      const root = document.querySelector('.tools');
      if (!root) return;
      const items = Array.prototype.slice.call(root.querySelectorAll('.tool-item'));
      const panels = Array.prototype.slice.call(root.querySelectorAll('.tool-panel'));
      const wide = window.matchMedia('(min-width: 981px)');
      const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
      let current = 0, tapPreview = false;
      function show(i) {
        if (i === current || !panels[i]) return;
        items[current].classList.remove('is-active');
        panels[current].hidden = true;
        current = i;
        items[i].classList.add('is-active');
        panels[i].hidden = false;
        panels[i].classList.remove('is-entering');
        if (!reduce.matches) { void panels[i].offsetWidth; panels[i].classList.add('is-entering'); }
      }
      items.forEach(function (it, i) {
        it.addEventListener('mouseenter', function () { show(i); });
        it.addEventListener('focus', function () { show(i); });
        // decide on pointerdown, before focus/mouseenter make this tool the current one
        it.addEventListener('pointerdown', function (e) { tapPreview = e.pointerType === 'touch' && i !== current && wide.matches; });
        it.addEventListener('click', function (e) {
          if (tapPreview && e.detail) { e.preventDefault(); show(i); }
          tapPreview = false;
        });
      });
    })();

    // Member stream pause/play (audit UX-10)
    (function () {
      const btn = document.getElementById('flowToggle');
      const flow = document.querySelector('.flow');
      if (!btn || !flow) return;
      btn.addEventListener('click', function () {
        const paused = flow.classList.toggle('is-paused');
        btn.classList.toggle('is-stopped', paused);
        btn.querySelector('.flow-toggle-label').textContent = paused ? 'Play the moving portraits' : 'Pause the moving portraits';
      });
    })();

    // Keyboard focus on a portrait card (#7225): the focused card can be far off screen (the track is
    // two card sets wide and only paused, not moved, by :focus-within). Slide the track with the
    // `translate` property, which adds to the paused animation's transform, until the card sits in
    // the middle of the screen; back to the stream's own position when focus leaves.
    (function () {
      const flow = document.querySelector('.flow');
      const track = flow && flow.querySelector('.flow-track');
      const voices = document.getElementById('voices');
      if (!track) return;
      let shift = 0;
      // focus can scroll the overflow-hidden strip itself sideways (card 7225, 390px): never leave it scrolled
      [voices, flow].forEach(function (el) { if (el) el.addEventListener('scroll', function () { if (el.scrollLeft) el.scrollLeft = 0; }); });
      flow.addEventListener('focusin', function (e) {
        const card = e.target.closest ? e.target.closest('.flow-card') : null;
        if (!card) return;
        const mid = document.documentElement.clientWidth / 2;
        // :focus-within also drops the strip's scroll-zoom and edge fade, which moves the card, so
        // measure again after that has been applied and correct, or on a phone the ring ends up
        // cut off at one edge (card 7225)
        function centre() {
          const r = card.getBoundingClientRect();
          shift += mid - (r.left + r.width / 2);
          track.style.translate = Math.round(shift) + 'px 0';
        }
        centre();
        window.requestAnimationFrame(function () { window.requestAnimationFrame(centre); });
        // focusing an off-screen link may have scrolled the page sideways (body is overflow-x: hidden)
        // (only when it did: any scroll call would cancel the browser's smooth vertical scroll to the card)
        window.requestAnimationFrame(function () {
          [document.documentElement, document.body, voices, flow].forEach(function (el) { if (el && el.scrollLeft) el.scrollLeft = 0; });
        });
      });
      flow.addEventListener('focusout', function (e) {
        if (e.relatedTarget && flow.contains(e.relatedTarget)) return;
        shift = 0;
        track.style.translate = '';
      });
    })();

    // ── Value test: five open questions, analysed by CoachOS (tenant prospergenics,
    //    context value-test). The answer format is fixed by the context prompt:
    //    first line = profile name, blank line, then the explanation.
    (function () {
      const QUESTIONS = [
        "What could you talk about for hours without getting tired?",
        "What do people around you keep asking your help with?",
        "What did you recently make, fix or organise that you were quietly proud of?",
        "If money did not matter for a year, how would you spend your days?",
        "What about the world annoys you so much that you would love to change it?"
      ];
      const API_BASE = "https://coaching.martiendejong.nl/coaching";
      const stage = document.getElementById('vtStage');
      const progress = document.getElementById('vtProgress');
      const questionEl = document.getElementById('vtQuestion');
      const answerEl = document.getElementById('vtAnswer');
      const backBtn = document.getElementById('vtBack');
      const nextBtn = document.getElementById('vtNext');
      const hintEl = document.getElementById('vtHint');
      const errorEl = document.getElementById('vtError');
      if (!stage) return;
      const answers = QUESTIONS.map(function () { return ''; });
      let step = 0;

      QUESTIONS.forEach(function () {
        const d = document.createElement('span');
        d.className = 'vt-dot';
        progress.appendChild(d);
      });

      function render(moveFocus) {
        const dots = progress.children;
        for (let i = 0; i < dots.length; i++) dots[i].classList.toggle('done', i <= step);
        questionEl.textContent = (step + 1) + '. ' + QUESTIONS[step];
        answerEl.value = answers[step];
        backBtn.style.visibility = step === 0 ? 'hidden' : 'visible';
        nextBtn.innerHTML = step === QUESTIONS.length - 1 ? 'Reveal my value <span class="arrow">&rarr;</span>' : 'Next <span class="arrow">&rarr;</span>';
        hintEl.textContent = (step + 1) + ' / ' + QUESTIONS.length;
        // only after the visitor pressed Next/Back: on page load focus stays at the top of the page
        if (moveFocus) answerEl.focus({ preventScroll: true });
      }

      backBtn.addEventListener('click', function () {
        answers[step] = answerEl.value;
        if (step > 0) { step--; render(true); }
      });

      nextBtn.addEventListener('click', function () {
        answers[step] = answerEl.value;
        if (step < QUESTIONS.length - 1) { step++; render(true); return; }
        finish();
      });

      function renderResult(text) {
        const br = text.indexOf('\n');
        const profile = br > 0 ? text.slice(0, br).trim() : 'The Alchemist';
        const rest = br > 0 ? text.slice(br).trim() : text;
        stage.innerHTML =
          '<div class="vt-profile"></div>' +
          '<div class="vt-result-text"></div>' +
          '<div class="vt-cta">' +
          '  <a class="btn-primary" href="/courses/">Start developing your value <span class="arrow">&rarr;</span></a>' +
          '  <span class="vt-cta-note">Your value is real. Our courses help you turn it into skills, income and impact - sign up and start today.</span>' +
          '</div>';
        stage.querySelector('.vt-profile').textContent = profile;
        stage.querySelector('.vt-result-text').textContent = rest;
      }

      // After the five questions: ask for an email address. The AI analysis only runs after
      // the visitor clicks the confirmation link (abuse brake + confirmed lead).
      function finish() {
        const compiled = "My answers to the value test:\n" + QUESTIONS.map(function (q, i) {
          return (i + 1) + '. ' + q + '\n- ' + (answers[i].trim() || '(no answer)');
        }).join('\n');
        stage.innerHTML =
          '<div class="vt-question">Almost there - where can we send your value profile?</div>' +
          '<div class="vt-field"><input type="email" class="vt-answer vt-email" id="vtEmail" aria-label="Your email address" placeholder="you@example.com" autocomplete="email"></div>' +
          '<div class="vt-nav">' +
          '  <button class="btn btn-primary" id="vtSend" type="button">Send my confirmation link <span class="arrow">&rarr;</span></button>' +
          '  <span class="vt-hint">One email, no spam. Your profile unlocks after you confirm.</span>' +
          '</div>' +
          '<p class="vt-privacy">We only use your email and answers to create and send your value profile. ' +
          'They are processed on our CoachOS platform. <a href="/privacy-policy/">Privacy policy</a></p>' +
          '<div class="vt-error" id="vtErr2" role="alert" style="display:none"></div>';
        const emailEl = document.getElementById('vtEmail');
        const sendBtn = document.getElementById('vtSend');
        const errEl = document.getElementById('vtErr2');
        emailEl.focus({ preventScroll: true });
        sendBtn.addEventListener('click', function () {
          const email = emailEl.value.trim();
          if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) {
            errEl.textContent = 'That email address does not look right yet.';
            errEl.style.display = 'block';
            return;
          }
          sendBtn.disabled = true;
          errEl.style.display = 'none';
          fetch(API_BASE + '/api/leadtest/aanvraag', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Tenant': 'prospergenics' },
            body: JSON.stringify({ email: email, antwoorden: compiled, contextSlug: 'value-test' })
          }).then(function (r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
          }).then(function () {
            stage.innerHTML =
              '<div class="vt-question">Check your inbox!</div>' +
              '<div class="vt-result-text">We sent a confirmation link to <strong></strong>. ' +
              'Click it and your personal value profile appears right here. (No mail? Check your spam folder.)</div>';
            stage.querySelector('strong').textContent = email;
          }).catch(function () {
            sendBtn.disabled = false;
            errEl.textContent = 'Sending the confirmation mail did not work. Please try again in a minute.';
            errEl.style.display = 'block';
          });
        });
      }

      // Returning from the confirmation mail: ?vt=<token> -> run the analysis and show the result.
      function confirmFlow(token) {
        stage.innerHTML = '<div class="vt-busy"><span class="l-blob"></span>Email confirmed - the alchemists are weighing your answers&hellip;</div>';
        setTimeout(function () { document.getElementById('value-test').scrollIntoView({ block: 'center' }); }, 300);
        fetch(API_BASE + '/api/leadtest/bevestig', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-Tenant': 'prospergenics' },
          body: JSON.stringify({ token: token })
        }).then(function (r) {
          if (!r.ok) throw new Error('HTTP ' + r.status);
          return r.json();
        }).then(function (data) {
          renderResult((data && data.resultaat) ? data.resultaat.trim() : '');
        }).catch(function () {
          stage.innerHTML = '<div class="vt-result-text">This confirmation link is not valid (anymore), or the alchemists are momentarily overwhelmed. Take the test again or try the link once more in a minute.</div>' +
            '<div class="vt-cta"><a class="btn-primary" href="/courses/">Explore the courses <span class="arrow">&rarr;</span></a></div>';
        });
        if (window.history && history.replaceState) {
          const url = new URL(window.location.href);
          url.searchParams.delete('vt');
          history.replaceState(null, '', url.toString());
        }
      }

      const vtToken = new URLSearchParams(window.location.search).get('vt');
      if (vtToken) { confirmFlow(vtToken); } else { render(); }
    })();

    // Parallax: set top = scrollY * 0.5 + 34px so the element moves at half scroll speed
    (function(){
      const photo = document.querySelector('.hero-top-photo');
      const showcasePanel = document.querySelector('.showcase-panel');
      const alchemyVisual = document.querySelector('.proof-visual');
      const alchemyScale = document.querySelector('.proof-visual .pv-scale');
      const voicesSec = document.querySelector('.voices');
      const alchemistPics = document.querySelectorAll('.fc-portrait img');
      // Generic scroll-zoom (house rule since 07-10): give any element data-scroll-scale="1.2"
      // and it grows to that factor while its parent section scrolls into view.
      // Optional: data-scroll-scale-from (start factor, default 1) and
      // data-scroll-scale-window (fraction of the viewport height over which the growth
      // runs, default 0.85 - smaller = finished at a lower scroll position).
      // Every new homepage section gets this attribute on its main visual block.
      const scrollScaled = Array.prototype.map.call(document.querySelectorAll('[data-scroll-scale]'), function (el) {
        // keep any CSS transform the element already has (e.g. the test panel's skew):
        // the inline scroll-zoom transform would otherwise replace it, which un-skews the
        // box while its counter-skewed content keeps leaning - instant accidental italics
        const basis = getComputedStyle(el).transform;
        return {
          el: el,
          base: (basis && basis !== 'none') ? basis + ' ' : '',
          target: parseFloat(el.getAttribute('data-scroll-scale')) || 1.2,
          from: parseFloat(el.getAttribute('data-scroll-scale-from')) || 1,
          window: parseFloat(el.getAttribute('data-scroll-scale-window')) || 0.85,
          anchor: el.closest('section') || el
        };
      });
      if (!photo || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      // photo-parallax + panel effects are desktop-only; scroll-scale grow-in runs on all sizes
      const mobile = window.matchMedia('(max-width: 980px)');
      function clearDesktopEffects() {
        photo.style.top = ''; photo.style.bottom = '';
        if (showcasePanel) { showcasePanel.style.marginTop = ''; showcasePanel.style.marginBottom = ''; showcasePanel.style.marginLeft = ''; showcasePanel.style.marginRight = ''; showcasePanel.style.transform = ''; }
        if (alchemyScale) { alchemyScale.style.transform = ''; }
        alchemistPics.forEach(function (im) { im.style.transform = ''; });
      }
      // the base transforms differ per breakpoint (the test panel's skew is off on mobile):
      // re-read them with the inline transform cleared whenever we cross back to desktop,
      // otherwise a page loaded at mobile width keeps base '' and the zoom strips the skew
      function recaptureBases() {
        scrollScaled.forEach(function (it) {
          it.el.style.transform = '';
          const t = getComputedStyle(it.el).transform;
          it.base = (t && t !== 'none') ? t + ' ' : '';
        });
      }
      mobile.addEventListener('change', function (e) { if (e.matches) { clearDesktopEffects(); } else { recaptureBases(); } update(); });
      let ticking = false;
      function update() {
        if (!mobile.matches) {
          const y = window.scrollY;
          // half scroll speed from the top of the hero: flush at the top, as the CSS (Martien, 4 Nov, #7228)
          photo.style.top = (y * 0.5) + 'px';
          // bottom edge slides from 0 to -100px over the first 500px of scroll
          photo.style.bottom = (Math.min(y, 500) / 500 * -100) + 'px';
          // showcase panel bulge: ramps up over the first 250px of scroll and stays; eases back only when scrolling up
          if (showcasePanel) {
            const t = Math.min(y / 250, 1);
            showcasePanel.style.marginTop = (20 * t) + 'px';
            showcasePanel.style.marginBottom = (-20 * t) + 'px';
            showcasePanel.style.marginLeft = (30 * t) + 'px';
            showcasePanel.style.marginRight = (-30 * t) + 'px';
            showcasePanel.style.transform = 'scale(' + (1 + 0.07 * t) + ')';
          }
          // alchemy picture: 0.8 while entering at the bottom of the viewport,
          // grows to full size while visibly scrolling up (done at ~35% viewport height)
          if (alchemyVisual && alchemyScale) {
            const vh = window.innerHeight;
            const top = alchemyVisual.getBoundingClientRect().top;
            const a = Math.min(1, Math.max(0, (vh * 0.9 - top) / (vh * 0.55)));
            alchemyScale.style.transform = 'scale(' + (0.8 + 0.2 * a) + ')';
          }
          // alchemist portraits zoom from 1 to 1.1 while the voices strip scrolls into view;
          // the growth spans ~85% of a viewport height of scrolling so it reads as scroll-driven
          // (the img scales inside the clipped portrait, so the slanted cut stays put)
          if (voicesSec && alchemistPics.length) {
            const vh2 = window.innerHeight;
            const vtop = voicesSec.getBoundingClientRect().top;
            const v = Math.min(1, Math.max(0, (vh2 - vtop) / (vh2 * 0.85)));
            const vs = 'scale(' + (1 + 0.1 * v) + ')';
            alchemistPics.forEach(function (im) { im.style.transform = vs; });
          }
        }
        // generic scroll-zoom for every [data-scroll-scale] block — runs on all screen sizes
        if (scrollScaled.length) {
          const vh3 = window.innerHeight;
          scrollScaled.forEach(function (it) {
            const st = it.anchor.getBoundingClientRect().top;
            const sp = Math.min(1, Math.max(0, (vh3 - st) / (vh3 * it.window)));
            it.el.style.transform = it.base + 'scale(' + (it.from + (it.target - it.from) * sp) + ')';
          });
        }
        ticking = false;
      }
      update();
      window.addEventListener('scroll', function() {
        if (!ticking) { requestAnimationFrame(update); ticking = true; }
      }, { passive: true });
    })();
  </script>

  <script>
    // scroll-fade:start (kept identical in index.html and site_chrome.py; tests/test-2026-scroll-fade.php)
    // Scroll top-fade: content fades out only in a thin band at the top of the viewport, i.e. the part
    // the reader has already scrolled past. Mask only: no greyscale or scaling of whole sections, never
    // on forms, the chat or whatever has focus, and off under prefers-reduced-motion.
    (function () {
      var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
      var items = Array.prototype.slice.call(document.querySelectorAll(
        'main > section:not(.hero) > *, main > section.hero > .hero-bottom, main > section.hero > .hero-top > .copy > .copy-inner'));
      if (!items.length) return;
      var skip = 'form, .launcher, .co-embed-root, [data-no-fade]';
      var ticking = false;
      function clear(el) { el.style.maskImage = ''; el.style.webkitMaskImage = ''; }
      function update() {
        ticking = false;
        var band = Math.min(window.innerHeight * 0.12, 96);
        var off = reduce.matches || window.scrollY < 40;
        var focused = document.activeElement;
        items.forEach(function (el) {
          var t = el.getBoundingClientRect().top;
          if (off || t >= 0 || el.matches(skip) || el.querySelector(skip) ||
              (focused && focused !== document.body && el.contains(focused))) { clear(el); return; }
          var g = 'linear-gradient(to bottom,transparent ' + (-t) + 'px,#000 ' + (band - t) + 'px)';
          el.style.maskImage = g; el.style.webkitMaskImage = g;
        });
      }
      function request() { if (!ticking) { ticking = true; requestAnimationFrame(update); } }
      window.addEventListener('scroll', request, { passive: true });
      window.addEventListener('resize', request, { passive: true });
      document.addEventListener('focusin', request);
      if (reduce.addEventListener) reduce.addEventListener('change', request);
      update();
    })();
    // scroll-fade:end
  </script>

  <script>
    // Chat launcher: full-size on desktop, compact on mobile — never changes on scroll.
    // Clicking .hero-bottom-cta (the "Not sure where to start?" block) also opens the chat.
    (function () {
      const launcher = document.querySelector('.launcher');
      const orb = document.querySelector('.launcher-orb');
      const cta = document.querySelector('.hero-bottom-cta');
      if (!launcher) return;
      const mobile = window.matchMedia('(max-width: 880px)');
      function update() {
        const compact = mobile.matches;
        launcher.classList.toggle('is-compact', compact);
        document.body.classList.toggle('launcher-compact', compact);
      }
      mobile.addEventListener('change', update);
      update();
      if (cta && orb) cta.addEventListener('click', () => orb.click());

      // Minimise (#7759): the badge tucks the launcher away into the "Chat" tab, the tab brings it back
      // (focus follows, so a keyboard user stays on the control); remembered for the browsing session.
      const minBtn = launcher.querySelector('.launcher-min');
      const tab = launcher.querySelector('.launcher-tab');
      const KEY = 'pg-launcher-minimised';
      function setMinimised(min, focus) {
        launcher.classList.toggle('is-minimised', min);
        if (tab) tab.hidden = !min;
        if (focus) (min ? tab : orb).focus();
      }
      function remember(min) {
        try { if (min) sessionStorage.setItem(KEY, '1'); else sessionStorage.removeItem(KEY); } catch (e) { /* storage blocked: this page only */ }
      }
      let stored = false;
      try { stored = sessionStorage.getItem(KEY) === '1'; } catch (e) { /* storage blocked */ }
      if (minBtn && tab) {
        setMinimised(stored, false);
        minBtn.addEventListener('click', () => { setMinimised(true, true); remember(true); });
        tab.addEventListener('click', () => { setMinimised(false, true); remember(false); });
      }

      // Phones: keep the chat panel above the on-screen keyboard (#8078). The keyboard shrinks the visual
      // viewport, not the layout viewport the fixed panel is placed in; the .co-embed-panel phone rule
      // reads these two values. Ignored while pinch-zoomed.
      // An iPhone also zooms the page in by itself when a text box has letters under 16px, as the chat's has
      // (CoachOS' own frame, out of reach of our CSS): the panel ran off the right edge, its close button
      // with it, also after typing. maximum-scale=1 stops only that; iOS ignores it for pinch zoom. Not on
      // Android, where it would take pinch zoom away.
      const viewport = document.querySelector('meta[name="viewport"]');
      if (viewport && /iPhone|iPad|iPod/.test(navigator.userAgent)) viewport.content += ', maximum-scale=1';
      const vv = window.visualViewport;
      if (vv) {
        const rootStyle = document.documentElement.style;
        const fit = () => {
          const zoomed = vv.scale > 1.05;
          rootStyle.setProperty('--co-kb', (zoomed ? 0 : Math.max(0, Math.round(window.innerHeight - vv.height - vv.offsetTop))) + 'px');
          rootStyle.setProperty('--co-vv-top', (zoomed ? 0 : Math.max(0, Math.round(vv.offsetTop))) + 'px');
        };
        vv.addEventListener('resize', fit);
        vv.addEventListener('scroll', fit);
        fit();
      }
    })();

  </script>
  <!-- site-chrome:js -->
  <script>
// Site header (wp/inc/site-chrome/site-chrome.js, shared by every page type): the mobile menu and
// the account menu (toggle; close on Esc, link click, outside click and resize), and on the
// homepage (.site-header--autohide) hidden until the visitor scrolls past the hero and back up.
(function () {
  var header = document.querySelector('.site-header');
  if (!header) return;
  function menu(btn, panel, labels) {
    if (!btn || !panel) return null;
    function setOpen(open, returnFocus) {
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (labels) btn.setAttribute('aria-label', open ? labels[1] : labels[0]);
      panel.hidden = !open;
      if (open) { header.classList.remove('is-hidden'); var first = panel.querySelector('a'); if (first) first.focus(); }
      else if (returnFocus) { btn.focus(); }
    }
    btn.addEventListener('click', function () { setOpen(btn.getAttribute('aria-expanded') !== 'true'); });
    panel.addEventListener('click', function (e) { if (e.target.closest('a')) setOpen(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) setOpen(false, true); });
    document.addEventListener('click', function (e) { if (!panel.hidden && !btn.contains(e.target) && !panel.contains(e.target)) setOpen(false); });
    return setOpen;
  }
  // Static pages (people, experts, community) are served without WordPress, so they show Log in /
  // Join. When WordPress's pg_member marker cookie says someone is logged in, swap in the member
  // links (#6486); each page they open checks the real login.
  var spot = header.querySelector('.nav-account[data-static]');
  if (spot && /(?:^|;\s*)pg_member=1(?:;|$)/.test(document.cookie)) {
    var mine = [['My profile', '/profile/'], ['My courses', '/courses/my/'], ['My articles', '/articles/mine/'], ['Settings', '/profile/settings/'], ['Log out', '/wp-login.php?action=logout']];
    var html = mine.map(function (l) { return '<a href="' + l[1] + '">' + l[0] + '</a>'; }).join('');
    spot.innerHTML = '<button class="nav-account-toggle" type="button" aria-expanded="false" aria-controls="account-menu">' +
      '<span class="nav-account-initial" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><circle cx="8" cy="5" r="3"/><path d="M2 15c0-3.3 2.7-5 6-5s6 1.7 6 5z"/></svg></span>' +
      '<span>My account</span></button><div class="nav-account-menu" id="account-menu" hidden>' + html + '</div>';
    var panelAccount = header.querySelector('.nav-panel-account');
    if (panelAccount) panelAccount.innerHTML = html;
  }
  var mobile = menu(header.querySelector('.nav-toggle'), document.getElementById('mobile-menu'), ['Open menu', 'Close menu']);
  var account = menu(header.querySelector('.nav-account-toggle'), document.getElementById('account-menu'), null);
  var wide = window.matchMedia('(min-width: 1181px)');
  function onWidth() {
    if (wide.matches && mobile) mobile(false);
    if (!wide.matches && account) account(false);
  }
  if (wide.addEventListener) wide.addEventListener('change', onWidth); else if (wide.addListener) wide.addListener(onWidth);

  if (!header.classList.contains('site-header--autohide')) return;
  // Homepage: the hero already shows the menu links, so the header stays hidden until the visitor
  // has scrolled past the hero and scrolls back up (Martien, 26 Oct). Scrolling down or back into
  // the hero hides it again. An open menu or keyboard focus inside it always keeps it visible.
  var hero = document.querySelector('main > section.hero');
  var lastY = window.scrollY || 0, ticking = false;
  function keyboardFocusInside() {
    try { return !!header.querySelector(':focus-visible'); } catch (e) { return false; }
  }
  function pastHero(y) {
    return hero ? y > hero.getBoundingClientRect().bottom + y - header.offsetHeight : y > header.offsetHeight;
  }
  function update() {
    ticking = false;
    var y = window.scrollY || 0;
    if (header.querySelector('[aria-expanded="true"]') || keyboardFocusInside()) {
      header.classList.remove('is-hidden');
    } else if (!pastHero(y) || y > lastY + 2) {
      header.classList.add('is-hidden');
    } else if (y < lastY - 2) {
      header.classList.remove('is-hidden');
    }
    lastY = y;
  }
  window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
  header.addEventListener('focusin', function () { header.classList.remove('is-hidden'); });
})();
  </script>
  <!-- /site-chrome:js -->
  <script>
    // Card 9235: images below the first screen load only when scrolled to (Chrome's own lazy loading
    // starts ~1250px early, which on a phone pulled in discover-alchemy before anyone got there).
    // data-lazy-src loads when the image is within 150px of the viewport; data-lazy-late (the chat
    // launcher photo, which is on screen from the start but is decoration until someone reaches for
    // it) waits for the first scroll, touch or key press, or 4 seconds.
    (function () {
      var imgs = Array.prototype.slice.call(document.querySelectorAll('img[data-lazy-src]'));
      function load(img) {
        var src = img.getAttribute('data-lazy-src');
        if (src) { img.removeAttribute('data-lazy-src'); img.src = src; }
      }
      var late = imgs.filter(function (i) { return i.hasAttribute('data-lazy-late'); });
      var near = imgs.filter(function (i) { return !i.hasAttribute('data-lazy-late'); });
      if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
          entries.forEach(function (e) { if (e.isIntersecting) { io.unobserve(e.target); load(e.target); } });
        }, { rootMargin: '0px 0px 150px 0px' });
        near.forEach(function (i) { io.observe(i); });
      } else {
        near.forEach(load);
      }
      if (late.length) {
        var done = false, events = ['scroll', 'pointerdown', 'touchstart', 'keydown'];
        var go = function () {
          if (done) return;
          done = true;
          events.forEach(function (ev) { window.removeEventListener(ev, go); });
          late.forEach(load);
        };
        events.forEach(function (ev) { window.addEventListener(ev, go, { passive: true }); });
        setTimeout(go, 4000);
      }
    })();
  </script>
<?php wp_footer(); ?>
</body>
</html>
