<?php
/**
 * Courses track: one course, one card, in the visitor's language.
 *
 * Tutorials exist as a pair of courses, one English and one Dutch, tied together by a shared
 * group key (meta _pg_courses_group, e.g. "academy-26") and tagged with their language (meta
 * _pg_courses_lang, "en" or "nl"). The catalogue, /find/ and the other course lists show a group
 * once: the version in the visitor's language, or the English one when that language has none,
 * or the oldest one when there is no English either. Courses without a group are never touched.
 * Both versions stay reachable by their own URL, and each names the other as an hreflang
 * alternate.
 *
 * The visitor's language comes from the Simple Translation Manager plugin
 * (stm_get_current_language(), the /nl/ prefix, ?lang= or the visitor's cookie), or the site
 * locale when that plugin is not active.
 */

defined( 'ABSPATH' ) || exit;

const PROSPERGENICS_COURSES_LANG_META  = '_pg_courses_lang';
const PROSPERGENICS_COURSES_GROUP_META = '_pg_courses_group';

/**
 * The ids to hide so every translation group shows once. Pure.
 *
 * @param array[] $rows Published courses, oldest first: id, group (string, '' for none), lang.
 * @param string  $lang The visitor's language code.
 * @return int[]
 */
function prospergenics_courses_hidden_translation_ids( array $rows, $lang ) {
	$lang   = strtolower( (string) $lang );
	$groups = array();
	foreach ( $rows as $row ) {
		$group = isset( $row['group'] ) ? (string) $row['group'] : '';
		if ( '' !== $group ) {
			$groups[ $group ][] = array( 'id' => (int) $row['id'], 'lang' => strtolower( (string) ( $row['lang'] ?? '' ) ) );
		}
	}
	$hidden = array();
	foreach ( $groups as $members ) {
		if ( count( $members ) < 2 ) {
			continue;
		}
		$keep = null;
		foreach ( array( $lang, 'en' ) as $want ) {
			foreach ( $members as $m ) {
				if ( $m['lang'] === $want ) {
					$keep = $m['id'];
					break 2;
				}
			}
		}
		if ( null === $keep ) {
			$keep = $members[0]['id'];
		}
		foreach ( $members as $m ) {
			if ( $m['id'] !== $keep ) {
				$hidden[] = $m['id'];
			}
		}
	}
	sort( $hidden );
	return $hidden;
}

/** The visitor's language code ('en', 'nl', ...). */
function prospergenics_courses_visitor_language() {
	$lang = function_exists( 'stm_get_current_language' ) ? (string) stm_get_current_language() : substr( (string) get_locale(), 0, 2 );
	$lang = strtolower( preg_replace( '/[^a-z]/i', '', $lang ) );
	return '' === $lang ? 'en' : $lang;
}

/** Published courses that belong to a translation group, oldest first. */
function prospergenics_courses_translation_rows() {
	global $wpdb;
	$sql = $wpdb->prepare(
		"SELECT p.ID AS id, g.meta_value AS grp, l.meta_value AS lang
		   FROM {$wpdb->posts} p
		   JOIN {$wpdb->postmeta} g ON g.post_id = p.ID AND g.meta_key = %s AND g.meta_value <> ''
		   LEFT JOIN {$wpdb->postmeta} l ON l.post_id = p.ID AND l.meta_key = %s
		  WHERE p.post_type = 'pg_course' AND p.post_status = 'publish'
		  ORDER BY p.ID ASC",
		PROSPERGENICS_COURSES_GROUP_META,
		PROSPERGENICS_COURSES_LANG_META
	);
	$out = array();
	foreach ( (array) $wpdb->get_results( $sql, ARRAY_A ) as $r ) {
		$out[] = array( 'id' => (int) $r['id'], 'group' => (string) $r['grp'], 'lang' => (string) $r['lang'] );
	}
	return $out;
}

/**
 * Course ids to leave out of lists for this visitor. Cached per language; saving, trashing or
 * deleting a course clears it.
 *
 * @return int[]
 */
function prospergenics_courses_hidden_for_visitor() {
	$lang   = prospergenics_courses_visitor_language();
	$key    = 'pg_courses_hidden_' . $lang;
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$hidden = prospergenics_courses_hidden_translation_ids( prospergenics_courses_translation_rows(), $lang );
	set_transient( $key, $hidden, HOUR_IN_SECONDS );
	return $hidden;
}

/** Forget the cached lists (all languages). */
function prospergenics_courses_forget_hidden() {
	global $wpdb;
	$like = $wpdb->esc_like( '_transient_pg_courses_hidden_' ) . '%';
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like, $wpdb->esc_like( '_transient_timeout_pg_courses_hidden_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}
foreach ( array( 'save_post_pg_course', 'trashed_post', 'untrashed_post', 'deleted_post' ) as $prospergenics_courses_hook ) {
	add_action( $prospergenics_courses_hook, 'prospergenics_courses_forget_hidden' );
}
unset( $prospergenics_courses_hook );
add_action( 'updated_post_meta', function ( $mid, $post_id, $key ) {
	if ( PROSPERGENICS_COURSES_GROUP_META === $key || PROSPERGENICS_COURSES_LANG_META === $key ) {
		prospergenics_courses_forget_hidden();
	}
}, 10, 3 );
add_action( 'added_post_meta', function ( $mid, $post_id, $key ) {
	if ( PROSPERGENICS_COURSES_GROUP_META === $key || PROSPERGENICS_COURSES_LANG_META === $key ) {
		prospergenics_courses_forget_hidden();
	}
}, 10, 3 );

/** The catalogue (/courses/) lists each translation group once. */
add_action( 'pre_get_posts', function ( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'pg_course' ) ) {
		return;
	}
	$hidden = prospergenics_courses_hidden_for_visitor();
	if ( $hidden ) {
		$query->set( 'post__not_in', array_values( array_unique( array_merge( (array) $query->get( 'post__not_in' ), $hidden ) ) ) );
	}
} );

/** /find/ results: drop the translations the visitor does not need. */
function prospergenics_courses_drop_translations( array $posts ) {
	$hidden = array_flip( prospergenics_courses_hidden_for_visitor() );
	if ( ! $hidden ) {
		return $posts;
	}
	return array_values( array_filter( $posts, function ( $p ) use ( $hidden ) {
		return ! ( isset( $p->post_type, $p->ID ) && 'pg_course' === $p->post_type && isset( $hidden[ (int) $p->ID ] ) );
	} ) );
}

/** The other-language versions of a course: language => id (published only). */
function prospergenics_courses_siblings( $course_id ) {
	$group = (string) get_post_meta( (int) $course_id, PROSPERGENICS_COURSES_GROUP_META, true );
	if ( '' === $group ) {
		return array();
	}
	$out = array();
	foreach ( prospergenics_courses_translation_rows() as $r ) {
		if ( $r['group'] === $group && $r['id'] !== (int) $course_id && '' !== $r['lang'] ) {
			$out[ $r['lang'] ] = $r['id'];
		}
	}
	return $out;
}

/** hreflang alternates between the language versions of one course. */
add_action( 'wp_head', function () {
	if ( ! is_singular( 'pg_course' ) ) {
		return;
	}
	$id   = (int) get_queried_object_id();
	$sibs = prospergenics_courses_siblings( $id );
	if ( ! $sibs ) {
		return;
	}
	$self = (string) get_post_meta( $id, PROSPERGENICS_COURSES_LANG_META, true );
	if ( '' !== $self ) {
		echo '<link rel="alternate" hreflang="' . esc_attr( $self ) . '" href="' . esc_url( get_permalink( $id ) ) . '" />' . "\n";
	}
	foreach ( $sibs as $lang => $sid ) {
		echo '<link rel="alternate" hreflang="' . esc_attr( $lang ) . '" href="' . esc_url( get_permalink( $sid ) ) . '" />' . "\n";
	}
}, 5 );
