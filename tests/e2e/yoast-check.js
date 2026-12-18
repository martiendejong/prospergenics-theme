/*
 * The theme's own pages with Yoast SEO active, as on production (the test site has no Yoast).
 *
 * /people/, /experts/, /companies/, /contact/ ... have no WordPress page behind them, so Yoast knows
 * nothing about them: on 17 Dec 2026 each of them was titled just "Prospergenics" on
 * prospergenics.com, without a description or a canonical. inc/seo.php hands Yoast the theme's text.
 * A stub cannot show whether Yoast takes it, so this asks a real one. Run by run.sh after the role matrix.
 */
const BASE = process.env.E2E_BASE;

const pages = [
  ['/people/', /^People - /],
  ['/experts/', /^Experts - /],
  ['/experts/lessy/', /^Finehas Lesiamon /],
  ['/experts/category/security/', /^Security Experts - /],
  ['/companies/', /^Companies - /],
  ['/security-researchers/', /^Security researchers /],
  ['/articles/', /^Articles /],
  ['/courses/', /^Courses /],
  ['/projects/', /^Projects /],
  ['/contact/', /^Contact /],
  ['/blog/', /^Blog /],
];

const all = (html, re) => [...html.matchAll(re)].map((m) => m[1]);

(async () => {
  let failed = 0;
  for (const [path, title] of pages) {
    const res = await fetch(BASE + path, { redirect: 'manual' });
    const html = await res.text();
    const head = html.slice(0, html.indexOf('</head>')).replace(/<script\b[\s\S]*?<\/script>/g, '');
    const titles = all(head, /<title[^>]*>([^<]*)<\/title>/g);
    const desc = all(head, /<meta name="description" content="([^"]*)"/g);
    const canonical = all(head, /<link rel="canonical" href="([^"]*)"/g);
    const og = (p) => all(head, new RegExp(`<meta property="og:${p}" content="([^"]*)"`, 'g'));
    const problems = [];
    if (res.status !== 200) problems.push(`status ${res.status}`);
    if (!head.includes('Yoast SEO')) problems.push('Yoast is not active');
    if (titles.length !== 1 || !title.test(titles[0]) || /Archive/.test(titles[0])) problems.push(`title ${JSON.stringify(titles)}`);
    if (desc.length !== 1 || desc[0].length < 40) problems.push(`description ${JSON.stringify(desc)}`);
    if (canonical.length !== 1 || canonical[0] !== BASE + path) problems.push(`canonical ${JSON.stringify(canonical)}`);
    if (og('title').length !== 1 || !title.test(og('title')[0])) problems.push(`og:title ${JSON.stringify(og('title'))}`);
    if (og('description').length !== 1) problems.push(`og:description ${JSON.stringify(og('description'))}`);
    if (og('image').length !== 1) problems.push(`og:image ${JSON.stringify(og('image'))}`);
    if (/noindex/.test(all(head, /<meta name=['"]robots['"] content=['"]([^'"]*)/g).join()) && !process.env.E2E_NOINDEX_OK) problems.push('noindex');
    if (problems.length) failed += 1;
    console.log(`${problems.length ? 'FAIL' : 'ok  '} ${path} ${problems.join('; ') || titles[0]}`);
  }
  console.log(failed ? `${failed} page(s) failed with Yoast active` : 'all pages keep their title, description and canonical with Yoast active');
  process.exit(failed ? 1 : 0);
})();
