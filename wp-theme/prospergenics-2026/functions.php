<?php
/**
 * Prospergenics 2026 - intentionally minimal.
 * The front page and About templates are self-contained (inline CSS/JS) to preserve the
 * interactive front-end exactly as designed; inner pages share header.php/footer.php.
 */
add_action( 'after_setup_theme', function () {
    add_theme_support( 'automatic-feed-links' );
} );
// The templates carry their own <title>; keep WP/plugins from printing a second one.
remove_action( 'wp_head', '_wp_render_title_tag', 1 );

add_action( 'wp_head', function () {
    $uri = esc_url( get_template_directory_uri() );
    echo '<link rel="icon" type="image/png" sizes="32x32" href="' . $uri . '/assets/favicon-32x32.png">' . "\n";
    echo '<link rel="icon" type="image/png" sizes="16x16" href="' . $uri . '/assets/favicon-16x16.png">' . "\n";
    echo '<link rel="apple-touch-icon" sizes="180x180" href="' . $uri . '/assets/apple-touch-icon.png">' . "\n";
    echo '<link rel="shortcut icon" href="' . $uri . '/assets/favicon.ico">' . "\n";
}, 1 );

// First, so a fatal error in anything loaded after it is logged and emailed to staff (#6473).
require get_template_directory() . '/inc/ops-alerts.php';
require get_template_directory() . '/inc/page-cache.php';  // #7223 anonymous homepage page cache
// A signed request writes a database dump outside the web root for the deploy to fetch (#7232, #6473).
require get_template_directory() . '/inc/ops-backup.php';
require get_template_directory() . '/inc/security.php';
require get_template_directory() . '/inc/seo.php';
// The one site header + footer (menu in inc/site-chrome/nav.json), also put on jengo-listings
// pages; and the account side: admin bar for staff only, members kept out of wp-admin, login page.
require get_template_directory() . '/inc/site-chrome.php';
require get_template_directory() . '/inc/account.php';
require get_template_directory() . '/inc/avatars.php';     // one avatar (photo or initials), no Gravatar
require get_template_directory() . '/inc/coach-context.php'; // the homepage chat knows the team and who is logged in
require get_template_directory() . '/inc/tool-demos.php';    // #7218 "See it work" on /tools/<slug>/ from assets/tool-demos/<slug>/
require get_template_directory() . '/inc/lesson-editors.php'; // #7146 lesson examples with a <textarea> of their own, whole in their editor
require get_template_directory() . '/inc/seo-god-faq.php';    // #8077 the SEO God plugin's FAQ block in the theme's look (CSS only)

// Contact form: every enquiry is stored before any email is attempted, with spam flagged
// (never discarded) and the delivery result recorded. Ported from PR #20 for production.
require get_template_directory() . '/inc/spam-protection.php';
require get_template_directory() . '/inc/contact-messages-store.php';
require get_template_directory() . '/inc/contact-messages-admin.php';
require get_template_directory() . '/inc/contact-form-handler.php';
require get_template_directory() . '/inc/comment-spam-protection.php';
// page-contact.php shows the result next to the form; skip the handler's generic footer notice.
remove_action( 'wp_footer', 'prospergenics_contact_form_messages' );

/**
 * Serve page-contact.php at /contact/ even when WordPress has no "contact" page yet, so the
 * contact links in the header, footer and 404 page never lead nowhere.
 */
add_action( 'template_redirect', function () {
    if ( ! is_404() || 'contact' !== trim( (string) parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ), '/' ) ) {
        return;
    }
    global $wp_query;
    $wp_query->is_404 = false;
    status_header( 200 );
    add_filter( 'pre_get_document_title', function () { return 'Contact – ProsperGenics'; } );
    include get_template_directory() . '/page-contact.php';
    exit;
}, 20 );

// Legacy URL redirects (301, only for requests that would otherwise 404). Rules: inc/redirects.txt.
require get_template_directory() . '/inc/redirects.php';
// Sitemap entries for the static /people/, /experts/ and /community/ pages.
require get_template_directory() . '/inc/sitemap.php';
// IndexNow: virtual key file + URL submission on publish/update, production host only (task 3371).
require get_template_directory() . '/inc/indexnow.php';

// Prospergenics Platform features (JengoWork board "Prospergenics Platform"), one loader per
// track so the tracks can be built independently. See docs/PLATFORM-BUILD.md.
require get_template_directory() . '/inc/platform-search.php';   // #6393 /find/: people by skill, project or problem
require get_template_directory() . '/inc/platform-articles.php';
require get_template_directory() . '/inc/platform-profiles.php';
require get_template_directory() . '/inc/security-experts.php'; // security expert profiles, requests and MCP (needs experts + profiles, loaded below/above by hook time)
require get_template_directory() . '/inc/members-directory.php'; // #6516/#6517 /members/ cards from PROFILES (people.json)
require get_template_directory() . '/inc/services.php';          // #7219 /services/ cards and "What you get", from services.json (as on the homepage)
require get_template_directory() . '/inc/listings-pages.php';    // #6538 jengo-listings cards: the branded pattern, no letter tiles
require get_template_directory() . '/inc/platform-courses.php';
require get_template_directory() . '/inc/platform-roles.php';     // #6341 member / company / instructor / admin
require get_template_directory() . '/inc/company-admins.php';   // jw-9487 partner organisations with administrator accounts
require get_template_directory() . '/inc/platform-projects.php'; // #6388 portfolios: /projects/, contributions
// The staff area at /manage/ (card #6457): overview, members, contact messages, articles for review.
require get_template_directory() . '/inc/platform-manage.php';
// AI Experts Directory (#4891): /experts/, /experts/category/{slug}/, /experts/{slug}/, /profile/expert/
require get_template_directory() . '/inc/experts.php';
require get_template_directory() . '/inc/companies-directory.php'; // /companies/: partner organisations grouped by kind (jw-9487)
require get_template_directory() . '/inc/people-directory.php'; // /people/: everyone with a profile (team, experts, researchers, public member profiles)
