<?php
/**
 * /companies/: partner organisations, grouped by kind (inc/companies-directory.php).
 */
defined( 'ABSPATH' ) || exit;

$posts   = get_posts( array( 'post_type' => 'pg_company_profile', 'post_status' => 'publish', 'posts_per_page' => 200, 'orderby' => 'title', 'order' => 'ASC' ) );
$groups  = prospergenics_companies_grouped( $posts );
$kinds   = pgc_kinds();

add_filter( 'pre_get_document_title', function () {
	return 'Companies - ProsperGenics';
} );
add_filter( 'prospergenics_2026_route_meta', function () {
	return array(
		'title'       => 'Companies - ProsperGenics',
		'description' => 'Partners and other organisations that work with the ProsperGenics community. Open one to see what they build and who works there.',
		'path'        => '/companies/',
	);
} );

$itemlist = array( '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Organisations of ProsperGenics', 'itemListElement' => array() );
$pos = 0;
foreach ( $groups as $cards ) {
	foreach ( $cards as $c ) {
		$itemlist['itemListElement'][] = array( '@type' => 'ListItem', 'position' => ++$pos, 'url' => $c['url'], 'name' => $c['name'] );
	}
}
add_action( 'wp_head', function () use ( $itemlist ) {
	echo '<script type="application/ld+json">' . wp_json_encode( $itemlist, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
} );

get_template_part( 'header' );
?>
<main id="main" class="pg-inner pg-companies">
  <section class="l-hero l-hero--experts">
    <div class="wrap">
      <p class="eyebrow"><span class="dot"></span>Companies of ProsperGenics</p>
      <h1>The organisations that <span class="accent">build with us.</span></h1>
      <p class="lede">Partners and other organisations that work with the ProsperGenics community. Open one to see what they build and who works there.</p>
      <p class="l-all">Looking for a person? <a href="<?php echo esc_url( home_url( '/people/' ) ); ?>">Meet the people &rarr;</a></p>
      <?php if ( count( $groups ) > 1 ) : ?>
        <nav class="experts-cats" aria-label="Jump to">
          <?php foreach ( $groups as $k => $cards ) : ?>
            <a class="ecat" href="#<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $kinds[ $k ][0] ); ?></a>
          <?php endforeach; ?>
        </nav>
      <?php endif; ?>
    </div>
  </section>

  <section class="l-list">
    <div class="wrap">
      <?php if ( ! $groups ) : ?>
        <p class="l-none">No organisations are listed yet.</p>
      <?php endif; ?>
      <?php foreach ( $groups as $k => $cards ) : ?>
        <h2 id="<?php echo esc_attr( $k ); ?>" class="pgc-group"><?php echo esc_html( $kinds[ $k ][0] ); ?></h2>
        <div class="grid">
          <?php foreach ( $cards as $c ) : ?>
            <?php echo wp_kses_post( prospergenics_expert_card( $c ) ); ?>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</main>
<style>
  .pg-companies .pgc-group { font-family: 'Gabarito', sans-serif; font-weight: 800; font-size: clamp(22px, 2.6vw, 28px); margin: 40px 0 18px; scroll-margin-top: 90px; }
  .pg-companies .pgc-group:first-child { margin-top: 8px; }
</style>
<?php get_template_part( 'footer' ); ?>
