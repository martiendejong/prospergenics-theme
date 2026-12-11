<?php
defined('ABSPATH') || exit;
// /companies/<slug>/ (jw-9487): a partner organisation, from its pg_company_profile post and its
// details (inc/company-admins.php). The administrators edit it in wp-admin; staff publish it.
$pgc_post   = get_queried_object();
$pgc_f      = pgc_fields($pgc_post->ID);
$pgc_url    = get_permalink($pgc_post);
$pgc_people = array();
if (function_exists('prospergenics_2026_people') && $pgc_f['people']) {
    $pgc_all = (array) prospergenics_2026_people(); // keyed by slug
    foreach ($pgc_f['people'] as $pgc_slug) {
        if (isset($pgc_all[$pgc_slug])) {
            $pgc_people[] = array_merge(array('slug' => $pgc_slug), $pgc_all[$pgc_slug]);
        }
    }
}
$pgc_ld = array(
    '@context'    => 'https://schema.org',
    '@type'       => 'Organization',
    'name'        => get_the_title($pgc_post),
    'url'         => $pgc_url,
    'description' => wp_strip_all_tags($pgc_post->post_content),
    'knowsAbout'  => array_values($pgc_f['expertises']),
);
if ('' !== $pgc_f['website']) {
    $pgc_ld['sameAs'] = array($pgc_f['website']);
}
if ('' !== $pgc_f['location']) {
    $pgc_ld['address'] = array('@type' => 'PostalAddress', 'addressLocality' => $pgc_f['location']);
}
add_action('wp_head', function () use ($pgc_ld) {
    echo '<script type="application/ld+json">' . wp_json_encode($pgc_ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
});
get_header();
?>
<div class="pgp-root pgc-root">
  <div class="post-hero">
    <div class="post-hero-inner">
      <div class="ph-eyebrow"><span class="dot"></span>Partner company</div>
      <?php
      // Logo: assets/logo-<slug>.svg|png|webp in the theme, when the organisation has one.
      foreach (array('svg', 'png', 'webp') as $pgc_ext) {
          $pgc_logo_rel = '/assets/logo-' . sanitize_file_name($pgc_post->post_name) . '.' . $pgc_ext;
          if (file_exists(get_template_directory() . $pgc_logo_rel)) {
              echo '<img class="pgc-logo" src="' . esc_url(get_template_directory_uri() . $pgc_logo_rel) . '" alt="' . esc_attr(get_the_title($pgc_post) . ' logo') . '" width="64" height="64">';
              break;
          }
      }
      ?>
      <h1><?php echo esc_html(get_the_title($pgc_post)); ?></h1>
      <?php if ('' !== $pgc_f['tagline']) : ?><p class="ph-excerpt"><?php echo esc_html($pgc_f['tagline']); ?></p><?php endif; ?>
    </div>
  </div>

  <div class="pgj-wrap">
    <p class="post-back"><a href="<?php echo esc_url(home_url('/experts/')); ?>">Back to the experts</a></p>

    <?php if ('' !== trim($pgc_post->post_content)) : ?>
      <section class="pgp-section" aria-labelledby="pgc-about-h">
        <h2 id="pgc-about-h">About <?php echo esc_html(get_the_title($pgc_post)); ?></h2>
        <div class="pgp-about"><?php echo wpautop(esc_html($pgc_post->post_content)); ?></div>
      </section>
    <?php endif; ?>

    <?php if ($pgc_f['offerings']) : ?>
      <section class="pgp-section" aria-labelledby="pgc-build-h">
        <h2 id="pgc-build-h">What they build</h2>
        <ul class="pgc-cards">
          <?php foreach ($pgc_f['offerings'] as $pgc_o) : ?>
            <li class="pgc-card"><h3><?php echo esc_html($pgc_o['title']); ?></h3>
              <?php if ('' !== $pgc_o['desc']) : ?><p><?php echo esc_html($pgc_o['desc']); ?></p><?php endif; ?></li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>

    <?php if ($pgc_f['expertises']) : ?>
      <section class="pgp-section" aria-labelledby="pgc-exp-h">
        <h2 id="pgc-exp-h">Expertise</h2>
        <ul class="pgj-skills"><?php foreach ($pgc_f['expertises'] as $pgc_e) : ?><li><?php echo esc_html($pgc_e); ?></li><?php endforeach; ?></ul>
      </section>
    <?php endif; ?>

    <?php if ('' !== $pgc_f['location'] || '' !== $pgc_f['website']) : ?>
      <section class="pgp-section" aria-labelledby="pgc-know-h">
        <h2 id="pgc-know-h">Good to know</h2>
        <ul class="pgc-cards">
          <?php if ('' !== $pgc_f['location']) : ?><li class="pgc-card"><h3>Based in</h3><p><?php echo esc_html($pgc_f['location']); ?></p></li><?php endif; ?>
          <?php if ('' !== $pgc_f['website']) : ?><li class="pgc-card"><h3>Website</h3><p><a href="<?php echo esc_url($pgc_f['website']); ?>" rel="noopener"><?php echo esc_html(preg_replace('#^https?://(www\.)?#i', '', rtrim($pgc_f['website'], '/'))); ?></a></p></li><?php endif; ?>
        </ul>
      </section>
    <?php endif; ?>

    <?php if ($pgc_people) : ?>
      <section class="pgp-section" aria-labelledby="pgc-people-h">
        <h2 id="pgc-people-h">People at <?php echo esc_html(get_the_title($pgc_post)); ?></h2>
        <ul class="pgc-cards">
          <?php foreach ($pgc_people as $pgc_p) : ?>
            <li class="pgc-card"><h3><a href="<?php echo esc_url(home_url('/people/' . $pgc_p['slug'] . '/')); ?>"><?php echo esc_html($pgc_p['name']); ?></a></h3>
              <p><?php echo esc_html($pgc_p['role']); ?></p></li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>

    <?php if (is_user_logged_in() && current_user_can('edit_post', $pgc_post->ID)) : ?>
      <p class="post-back"><a href="<?php echo esc_url(get_edit_post_link($pgc_post->ID)); ?>">Edit this organisation</a></p>
    <?php endif; ?>
  </div>
</div>
<style>
  .pgc-logo { display: block; width: 64px; height: 64px; border-radius: 14px; margin: 0 0 16px; background: #fff; }
  .pgc-cards { list-style: none; display: grid; gap: 14px; padding: 0; margin: 0; }
  .pgc-card { background: #fff; border: 1px solid var(--line, #dfe8e2); border-radius: 18px; padding: 18px 22px; max-width: 720px; }
  .pgc-card h3 { font-weight: 700; font-size: 17px; margin: 0; }
  .pgc-card p { margin: 8px 0 0; line-height: 1.6; }
</style>
<?php get_footer(); ?>
