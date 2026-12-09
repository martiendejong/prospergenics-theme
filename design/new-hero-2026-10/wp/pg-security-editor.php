<?php
/**
 * Security expert editor at /profile/security/ (served by inc/security-experts/routes.php).
 * The UI is assets/security-editor.js; it talks to prospergenics/v1/security/*.
 */
defined( 'ABSPATH' ) || exit;

if ( ! is_user_logged_in() ) {
	wp_safe_redirect( wp_login_url( home_url( '/profile/security/' ) ) );
	exit;
}

$user_id = get_current_user_id();
$profile = pgse_get_working_profile( $user_id );
$kind    = pgse_kind( $user_id ); // 'researcher' = a credited reporter's credit page; 'expert' = the expert editor
$slug    = pgse_slug_for_user( $user_id );
$config  = array(
	'rest'       => esc_url_raw( rest_url( 'prospergenics/v1/security/' ) ),
	'nonce'      => wp_create_nonce( 'wp_rest' ),
	'profileUrl' => $slug ? ( 'researcher' === $kind ? pgr_profile_url( $slug ) : home_url( '/experts/' . $slug . '/' ) ) : '',
	'kind'       => $kind,
	'changes'    => pgse_changes_state( $user_id ),
	'contact'    => 'researcher' === $kind && pgr_contact_active( $user_id ),
	'status'     => pgse_status( $user_id ),
	'mcpUrl'     => esc_url_raw( rest_url( 'prospergenics/v1/security/mcp' ) ),
	'limits'     => pgse_limits(),
	'severities' => PGSE_SEVERITIES,
	'missing'    => pgse_missing_for_review( $profile, $kind ),
);

add_filter( 'pre_get_document_title', function () {
	return 'researcher' === pgse_kind( get_current_user_id() ) ? 'Your credit page - ProsperGenics' : 'Your security expert profile - ProsperGenics';
} );

$ver = static function ( $file ) {
	$path = get_template_directory() . '/assets/' . $file;
	return file_exists( $path ) ? filemtime( $path ) : '1';
};

get_template_part( 'header' );
?>
<link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() . '/assets/security-expert.css?ver=' . $ver( 'security-expert.css' ) ); ?>" />
<link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() . '/assets/security-editor.css?ver=' . $ver( 'security-editor.css' ) ); ?>" />
<main id="main" class="pg-inner sed-page">
  <div class="sed-wrap">
    <div id="sed-app" aria-live="polite"><p class="sed-loading">Loading your profile&hellip;</p></div>
    <noscript><p>The profile editor needs JavaScript.</p></noscript>
  </div>
</main>
<script>window.PGSE_EDITOR = <?php echo wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ); ?>;</script>
<script src="<?php echo esc_url( get_template_directory_uri() . '/assets/security-editor.js?ver=' . $ver( 'security-editor.js' ) ); ?>" defer></script>
<?php get_template_part( 'footer' ); ?>
