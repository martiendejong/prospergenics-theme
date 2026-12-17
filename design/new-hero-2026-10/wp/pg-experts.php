<?php
/**
 * Experts directory: main listing page at /experts/.
 * Served by experts/routes.php when pg_experts_page=directory.
 */
defined( 'ABSPATH' ) || exit;

$experts = prospergenics_experts_all();
$cats    = prospergenics_expert_categories();

add_filter( 'pre_get_document_title', function () {
	return 'Experts - ProsperGenics';
} );
add_filter( 'prospergenics_2026_route_meta', function () {
	return array(
		'title'       => 'Experts - ProsperGenics',
		'description' => 'Find an expert in the ProsperGenics community by category: AI agents, software, web design, training, business, art and security.',
		'path'        => '/experts/',
	);
} );

$itemlist = array(
	'@context'        => 'https://schema.org',
	'@type'           => 'ItemList',
	'name'            => 'ProsperGenics experts',
	'itemListElement' => array(),
);
$pos = 0;
foreach ( $experts as $expert ) {
	$itemlist['itemListElement'][] = array(
		'@type'    => 'ListItem',
		'position' => ++$pos,
		'url'      => $expert['url'],
		'name'     => $expert['name'],
	);
}
add_action( 'wp_head', function () use ( $itemlist ) {
	echo '<script type="application/ld+json">' . wp_json_encode( $itemlist, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>
";
} );

get_template_part( 'header' );
?>
<main id="main" class="pg-inner">
  <section class="l-hero l-hero--experts">
    <div class="wrap">
      <p class="eyebrow"><span class="dot"></span>Our experts</p>
      <h1>Experts who <span class="accent">build value.</span></h1>
      <p class="lede">Browse every expert in and around our community by category: AI agents, software, web design, training, business, art, and security experts with verified track records.</p>
      <p class="l-all">Looking for who helped keep us safe? <a href="<?php echo esc_url( home_url( '/security-researchers/' ) ); ?>">Meet our security researchers &rarr;</a></p>
    </div>
  </section>

  <?php echo wp_kses_post( prospergenics_experts_category_tabs() ); ?>

  <section class="l-list">
    <div class="wrap">
      <?php if ( $experts ) : ?>
        <div class="grid">
          <?php foreach ( $experts as $expert ) : ?>
            <?php echo wp_kses_post( prospergenics_expert_card( $expert ) ); ?>
          <?php endforeach; ?>
        </div>
      <?php else : ?>
        <p>No experts found. <a href="<?php echo esc_url( home_url( '/profile/expert/' ) ); ?>">Apply to be listed.</a></p>
      <?php endif; ?>
    </div>
  </section>

  <?php if ( ! is_user_logged_in() ) : ?>
  <section class="ep-cta">
    <div class="wrap">
      <h2>Are you an expert?</h2>
      <p>Join ProsperGenics and add yourself to the directory. Your profile shows your skills, experience and projects to potential clients and collaborators.</p>
      <p class="ep-cta-actions">
        <a class="btn btn-primary" href="<?php echo esc_url( home_url( '/join/' ) ); ?>">Join and apply</a>
        <a class="ep-cta-link" href="<?php echo esc_url( home_url( '/profile/security/' ) ); ?>">Security expert? Build your profile &rarr;</a>
      </p>
    </div>
  </section>
  <?php endif; ?>
</main>
<?php get_template_part( 'footer' ); ?>
