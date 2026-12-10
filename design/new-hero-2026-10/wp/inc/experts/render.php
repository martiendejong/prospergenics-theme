<?php
/**
 * Expert directory markup helpers (task #4891).
 */

defined( 'ABSPATH' ) || exit;

/** One expert card as HTML. */
function prospergenics_expert_card( array $expert ) {
	$url  = esc_url( $expert['url'] );
	$name = esc_html( $expert['name'] );
	$role = esc_html( $expert['role'] );
	$slug = $expert['slug'];

	if ( ! empty( $expert['photo_url'] ) ) {
		$alt   = isset( $expert['photo_alt'] ) ? esc_attr( $expert['photo_alt'] ) : $name;
		$style = isset( $expert['photo_style'] ) ? ' style="' . esc_attr( $expert['photo_style'] ) . '"' : '';
		$media = '<div class="pc-media"><img src="' . esc_url( $expert['photo_url'] ) . '" alt="' . $alt . '"' . $style . ' loading="lazy" /></div>';
	} elseif ( ! empty( $expert['img'] ) ) {
		$src   = esc_url( get_template_directory_uri() . '/assets/' . $expert['img'] );
		$pos   = esc_attr( $expert['pos'] );
		$media = '<div class="pc-media"><img src="' . $src . '" alt="' . $name . '" style="object-position:' . $pos . '" loading="lazy" /></div>';
	} else {
		$pat   = abs( crc32( $slug ) ) % 3 + 1;
		$media = '<div class="pc-media pc-nophoto"><span class="pg-pattern pg-pattern--' . $pat . '" aria-hidden="true"></span></div>';
	}

	$chips = '';
	foreach ( array_slice( $expert['expertises'], 0, isset( $expert['max_chips'] ) ? (int) $expert['max_chips'] : 3 ) as $e ) {
		$chips .= '<span class="chip">' . esc_html( is_array( $e ) ? ( isset( $e['name'] ) ? $e['name'] : '' ) : (string) $e ) . '</span>';
	}

	$quote = ! empty( $expert['quote'] ) ? '<p class="pc-line">' . esc_html( $expert['quote'] ) . '</p>' : '';

	$cls   = isset( $expert['card_class'] ) ? ' ' . esc_attr( $expert['card_class'] ) : '';
	$badge = ! empty( $expert['badge'] ) ? '<span class="contact-badge">' . esc_html( $expert['badge'] ) . '</span>' : '';

	$kind_label = ! empty( $expert['kind_label'] ) ? '<div class="pc-kind">' . esc_html( $expert['kind_label'] ) . '</div>' : '';
	$data_kinds = ! empty( $expert['kinds'] ) ? ' data-kinds="' . esc_attr( implode( ' ', (array) $expert['kinds'] ) ) . '"' : '';

	return '<a class="pcard' . $cls . '" href="' . $url . '"' . $data_kinds . '>'
		. $media
		. $badge
		. '<div class="pc-body">'
		. $kind_label
		. '<h2>' . $name . '</h2>'
		. '<div class="pc-role">' . $role . '</div>'
		. $quote
		. ( $chips ? '<div class="chips">' . $chips . '</div>' : '' )
		. '</div>'
		. '</a>';
}

/** Category navigation tabs. */
function prospergenics_experts_category_tabs( $active_category = '' ) {
	$cats = prospergenics_expert_categories();
	$html = '<nav class="experts-cats" aria-label="Browse by category">';
	$html .= '<a class="ecat' . ( '' === $active_category ? ' ecat-active' : '' ) . '" href="' . esc_url( home_url( '/experts/' ) ) . '">All</a>';
	foreach ( $cats as $cat ) {
		$active = $cat['slug'] === $active_category ? ' ecat-active' : '';
		$html  .= '<a class="ecat' . $active . '" href="' . esc_url( home_url( '/experts/category/' . $cat['slug'] . '/' ) ) . '">' . esc_html( $cat['label'] ) . '</a>';
	}
	$html .= '</nav>';
	return $html;
}

/** Full expert profile body HTML. */
function prospergenics_expert_profile_html( array $expert ) {
	$name = esc_html( $expert['name'] );
	$role = esc_html( $expert['role'] );
	$slug = $expert['slug'];

	if ( ! empty( $expert['img'] ) ) {
		$src      = esc_url( get_template_directory_uri() . '/assets/' . $expert['img'] );
		$pos      = esc_attr( $expert['pos'] );
		$portrait = '<img src="' . $src . '" alt="' . $name . '" style="object-position:' . $pos . '" />';
	} else {
		$pat      = abs( crc32( $slug ) ) % 3 + 1;
		$portrait = '<span class="pg-pattern pg-pattern--' . $pat . '" aria-hidden="true"></span>';
	}

	$bio = ! empty( $expert['bio'] ) ? '<p>' . nl2br( esc_html( $expert['bio'] ) ) . '</p>' : '';
	if ( ! $bio && ! empty( $expert['quote'] ) ) {
		$bio = '<p>' . esc_html( $expert['quote'] ) . '</p>';
	}

	$skills_html = '';
	if ( ! empty( $expert['expertises'] ) ) {
		$skills_html = '<section class="ep-skills"><h2>Expertise</h2><div class="chips">';
		foreach ( $expert['expertises'] as $e ) {
			$label        = is_array( $e ) ? ( isset( $e['name'] ) ? $e['name'] : '' ) : (string) $e;
			$skills_html .= '<span class="chip">' . esc_html( $label ) . '</span>';
		}
		$skills_html .= '</div></section>';
	}

	$links_html = '';
	if ( ! empty( $expert['links'] ) ) {
		$links_html = '<section class="ep-links"><h2>Links</h2><ul>';
		foreach ( (array) $expert['links'] as $link ) {
			if ( empty( $link['url'] ) ) {
				continue;
			}
			$label       = ! empty( $link['label'] ) ? esc_html( $link['label'] ) : esc_html( $link['url'] );
			$links_html .= '<li><a href="' . esc_url( $link['url'] ) . '" rel="noopener noreferrer">' . $label . '</a></li>';
		}
		$links_html .= '</ul></section>';
	}

	$trainings     = ! empty( $expert['trainings'] ) ? (array) $expert['trainings'] : array();
	$trainings_html = '<section class="ep-trainings"><h2>Education &amp; training</h2><ul class="cards">';
	if ( $trainings ) {
		foreach ( $trainings as $t ) {
			$t_title = esc_html( is_array( $t ) ? ( isset( $t['title'] ) ? $t['title'] : '' ) : (string) $t );
			$t_desc  = is_array( $t ) && ! empty( $t['description'] ) ? '<p>' . esc_html( $t['description'] ) . '</p>' : '';
			$trainings_html .= '<li class="card"><h3>' . $t_title . '</h3>' . $t_desc . '</li>';
		}
	} else {
		$trainings_html .= '<li class="card"><p>This part of the story is still being written.</p></li>';
	}
	$trainings_html .= '</ul></section>';

	return '<div class="ep-wrap">'
		. '<div class="ep-portrait">' . $portrait . '</div>'
		. '<div class="ep-body">'
		. '<h1>' . $name . '</h1>'
		. '<div class="ep-role">' . $role . '</div>'
		. ( $bio ? '<section class="ep-bio">' . $bio . '</section>' : '' )
		. $skills_html
		. $links_html
		. $trainings_html
		. '</div>'
		. '</div>';
}
