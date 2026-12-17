<?php
/**
 * /people/: everyone with a profile, in one list (inc/people-directory.php).
 * Served by template_redirect when pg_people_page=list.
 */
defined( 'ABSPATH' ) || exit;

$people = prospergenics_people_all();

add_filter( 'pre_get_document_title', function () {
	return 'People - ProsperGenics';
} );
add_filter( 'prospergenics_2026_route_meta', function () {
	return array(
		'title'       => 'People - ProsperGenics',
		'description' => 'Everyone with a profile on ProsperGenics: the founders and team, experts, security researchers and members. Read their story and what they contribute.',
		'path'        => '/people/',
	);
} );

$itemlist = array(
	'@context'        => 'https://schema.org',
	'@type'           => 'ItemList',
	'name'            => 'People of ProsperGenics',
	'itemListElement' => array(),
);
$pos = 0;
foreach ( $people as $p ) {
	$itemlist['itemListElement'][] = array(
		'@type'    => 'ListItem',
		'position' => ++$pos,
		'url'      => $p['url'],
		'name'     => $p['name'],
	);
}
add_action( 'wp_head', function () use ( $itemlist ) {
	echo '<script type="application/ld+json">' . wp_json_encode( $itemlist, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
} );

// the filter chips: only the kinds that have somebody
$kinds = array();
foreach ( $people as $p ) {
	foreach ( (array) $p['kinds'] as $k ) {
		$kinds[ $k ] = true;
	}
}
$chips = array(
	'team'       => 'Team',
	'expert'     => 'Experts',
	'security'   => 'Security',
	'researcher' => 'Security researchers',
	'member'     => 'Members',
);

get_template_part( 'header' );
?>
<main id="main" class="pg-inner pg-people">
  <section class="l-hero l-hero--experts">
    <div class="wrap">
      <p class="eyebrow"><span class="dot"></span>People of ProsperGenics</p>
      <h1>The people who <span class="accent">create value.</span></h1>
      <p class="lede">Everyone with a profile on ProsperGenics: the founders and team, experts, security researchers and members. Open a profile to read their story and what they contribute.</p>
      <p class="l-all">Looking for a specialist? <a href="<?php echo esc_url( home_url( '/experts/' ) ); ?>">Browse our experts &rarr;</a><br />Looking for who helped keep us safe? <a href="<?php echo esc_url( home_url( '/security-researchers/' ) ); ?>">Meet our security researchers &rarr;</a></p>
      <form class="l-search" role="search" onsubmit="return false">
        <label class="sr-only" for="pf-keyword">Search people</label>
        <input id="pf-keyword" type="search" name="keyword" placeholder="Search by name, role or expertise" autocomplete="off" />
      </form>
      <nav class="experts-cats pf-kinds" aria-label="Show">
        <button type="button" class="ecat ecat-active" data-kind="">All</button>
        <?php foreach ( $chips as $k => $label ) : ?>
          <?php if ( isset( $kinds[ $k ] ) ) : ?>
            <button type="button" class="ecat" data-kind="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></button>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>
      <p class="l-none" id="pf-none" hidden>No people found. Try another word.</p>
    </div>
  </section>

  <section class="l-list">
    <div class="wrap">
      <div class="grid">
        <?php foreach ( $people as $p ) : ?>
          <?php echo wp_kses_post( prospergenics_expert_card( $p ) ); ?>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</main>
<script>
(function () {
  var box = document.getElementById('pf-keyword'), none = document.getElementById('pf-none');
  var kind = '';
  function apply() {
    var words = box.value.toLowerCase().split(/\s+/).filter(Boolean), shown = 0;
    [].slice.call(document.querySelectorAll('.l-list .pcard')).forEach(function (c) {
      var hay = c.textContent.toLowerCase();
      var ok = words.every(function (w) { return hay.indexOf(w) > -1; });
      if (ok && kind) { ok = (' ' + (c.getAttribute('data-kinds') || '') + ' ').indexOf(' ' + kind + ' ') > -1; }
      c.style.display = ok ? '' : 'none';
      if (ok) { shown++; }
    });
    none.hidden = shown > 0;
  }
  try { var k = new URLSearchParams(location.search).get('keyword'); if (k) { box.value = k; } } catch (e) {}
  box.addEventListener('input', apply);
  box.addEventListener('search', apply);
  [].slice.call(document.querySelectorAll('.pf-kinds .ecat')).forEach(function (b) {
    b.addEventListener('click', function () {
      kind = b.getAttribute('data-kind') || '';
      [].slice.call(document.querySelectorAll('.pf-kinds .ecat')).forEach(function (x) { x.classList.toggle('ecat-active', x === b); });
      apply();
    });
  });
  apply();
})();
</script>
<?php get_template_part( 'footer' ); ?>
