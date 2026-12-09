<?php
/**
 * Security experts: the public profile page (markup) and the engagement request form.
 * Styles: assets/security-expert.css (all classes prefixed se-).
 */

defined( 'ABSPATH' ) || exit;

/** The focus radar as inline SVG (pure; same drawing as the design preview). */
function pgse_radar_svg( array $items, $size = 340 ) {
	$n = count( $items );
	if ( $n < 3 ) {
		return '';
	}
	$cx = $cy = $size / 2;
	$R  = $size / 2 - 58;
	$pt = function ( $i, $r ) use ( $cx, $cy, $n ) {
		$a = -M_PI / 2 + 2 * M_PI * $i / $n;
		return array( $cx + $r * cos( $a ), $cy + $r * sin( $a ) );
	};
	$f    = function ( $p ) { return sprintf( '%.1f,%.1f', $p[0], $p[1] ); };
	$grid = '';
	foreach ( array( .25, .5, .75, 1 ) as $k ) {
		$pts = array();
		for ( $i = 0; $i < $n; $i++ ) {
			$pts[] = $f( $pt( $i, $R * $k ) );
		}
		$grid .= '<polygon points="' . implode( ' ', $pts ) . '" class="se-rg"/>';
	}
	$axes = $poly = $dots = $labels = '';
	$ppts = array();
	foreach ( array_values( $items ) as $i => $it ) {
		$e     = $pt( $i, $R );
		$axes .= sprintf( '<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" class="se-rg"/>', $cx, $cy, $e[0], $e[1] );
		$p     = $pt( $i, $R * $it['value'] / 100 );
		$ppts[] = $f( $p );
		$dots .= sprintf( '<circle cx="%.1f" cy="%.1f" r="4.5" class="se-rd"/>', $p[0], $p[1] );
		$l     = $pt( $i, $R + 26 );
		$anc   = abs( $l[0] - $cx ) < 8 ? 'middle' : ( $l[0] > $cx ? 'start' : 'end' );
		$labels .= sprintf( '<text x="%.1f" y="%.1f" text-anchor="%s" class="se-rl">%s<tspan x="%.1f" dy="15" class="se-rv">%d</tspan></text>', $l[0], $l[1] - 4, $anc, esc_html( $it['name'] ), $l[0], $it['value'] );
	}
	$alt = esc_attr( 'Focus areas: ' . implode( ', ', array_map( function ( $i ) { return $i['name'] . ' ' . $i['value']; }, $items ) ) );
	return '<svg class="se-radar" viewBox="-40 0 ' . ( $size + 80 ) . ' ' . $size . '" role="img" aria-label="' . $alt . '">' . $grid . $axes
		. '<polygon points="' . implode( ' ', $ppts ) . '" class="se-rp"/>' . $dots . $labels . '</svg>';
}

function pgse_shield_svg() {
	return '<svg class="se-shield" viewBox="0 0 48 48" role="img" aria-label="Verified by ProsperGenics"><path d="M24 3 6 10v13c0 11 7.6 19.4 18 22 10.4-2.6 18-11 18-22V10L24 3z" fill="#0f3d28"/><path d="M24 3 6 10v13c0 11 7.6 19.4 18 22V3z" fill="#1a7a46"/><path d="M16 24l6 6 11-12" fill="none" stroke="#86e0a6" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

/** schema.org Person for the page (pure). */
function pgse_jsonld( array $e ) {
	$d = array(
		'@context'    => 'https://schema.org', '@type' => 'Person', 'name' => $e['name'], 'jobTitle' => $e['headline'],
		'url'         => $e['url'], 'knowsAbout' => array_column( $e['radar'], 'name' ),
		'memberOf'    => array( '@type' => 'Organization', 'name' => 'ProsperGenics', 'url' => home_url( '/' ) ),
	);
	if ( 'researcher' === ( isset( $e['kind'] ) ? $e['kind'] : 'expert' ) ) {
		// A credited researcher is not a member of ProsperGenics and not "verified": name, credit line, page, links the person gave. Never an email address.
		unset( $d['memberOf'] );
		if ( ! $d['knowsAbout'] ) {
			unset( $d['knowsAbout'] );
		}
		if ( ! empty( $e['links'] ) ) {
			$d['sameAs'] = array_column( $e['links'], 'url' );
		}
		if ( $e['photo'] ) {
			$d['image'] = $e['photo'];
		}
		return $d;
	}
	if ( $e['verified'] && $e['certs'] ) {
		$d['hasCredential'] = array_column( array_filter( $e['certs'], function ( $c ) { return ! empty( $c['verified'] ); } ), 'name' );
	}
	if ( $e['photo'] ) {
		$d['image'] = $e['photo'];
	}
	return $d;
}

/** The request form (with the site's spam fields). $state = array( 'errors' => [], 'sent' => bool, 'old' => [] ). */
function pgse_request_form_html( array $e, array $state = array() ) {
	if ( 'researcher' === ( isset( $e['kind'] ) ? $e['kind'] : 'expert' ) ) {
		return pgr_contact_form_html( $e, $state ); // contact OFF returns '': no form, no heading, no claim
	}
	$errors = isset( $state['errors'] ) ? $state['errors'] : array();
	$old    = isset( $state['old'] ) ? $state['old'] : array();
	$o      = function ( $k ) use ( $old ) { return isset( $old[ $k ] ) ? esc_attr( $old[ $k ] ) : ''; };
	$html   = '<div class="se-req" id="request"><h2>Request an <span class="se-accent">engagement</span></h2>';
	if ( empty( $e['accepting'] ) ) {
		return $html . '<p class="se-closed">' . esc_html( $e['name'] ) . ' is not taking new requests right now.</p></div>';
	}
	$html .= '<p class="se-hint">Tell ' . esc_html( $e['name'] ) . ' what you need. The request goes to this expert only; your details are not published and are never sold or shared with anyone else.</p>';
	if ( ! empty( $state['sent'] ) ) {
		return $html . '<div class="se-ok">Thank you. Your request has been sent. ' . esc_html( $e['name'] ) . ' will answer by email.</div></div>';
	}
	$html .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '#request">';
	if ( $errors ) {
		$html .= '<div class="se-errs"><ul>' . implode( '', array_map( function ( $m ) { return '<li>' . esc_html( $m ) . '</li>'; }, $errors ) ) . '</ul></div>';
	}
	$html .= '<input type="hidden" name="action" value="pgse_request" /><input type="hidden" name="expert" value="' . (int) $e['user_id'] . '" />'
		. wp_nonce_field( 'pgse_request', '_pgse_nonce', true, false ) . prospergenics_spam_protection_fields()
		. '<div><label for="se-name">Your name</label><input id="se-name" type="text" name="name" required maxlength="80" value="' . $o( 'name' ) . '" /></div>'
		. '<div><label for="se-email">Email</label><input id="se-email" type="email" name="email" required maxlength="120" value="' . $o( 'email' ) . '" /></div>'
		. '<div><label for="se-company">Company (optional)</label><input id="se-company" type="text" name="company" maxlength="100" value="' . $o( 'company' ) . '" /></div>'
		. '<div><label for="se-type">What are you looking for?</label><select id="se-type" name="type"><option value="">Not sure yet</option>';
	foreach ( $e['engagements'] as $en ) {
		$html .= '<option value="' . esc_attr( $en['title'] ) . '"' . ( isset( $old['type'] ) && $old['type'] === $en['title'] ? ' selected' : '' ) . '>' . esc_html( $en['title'] ) . '</option>';
	}
	$html .= '</select></div>'
		. '<div class="se-full"><label for="se-time">Timeframe (optional)</label><input id="se-time" type="text" name="timeframe" maxlength="60" placeholder="e.g. start in February" value="' . $o( 'timeframe' ) . '" /></div>'
		. '<div class="se-full"><label for="se-msg">What do you need?</label><textarea id="se-msg" name="message" required maxlength="2000">' . ( isset( $old['message'] ) ? esc_textarea( $old['message'] ) : '' ) . '</textarea></div>'
		. '<div class="se-full se-consent"><label><input type="checkbox" name="consent" value="1" required /> I agree that my request is shared with ' . esc_html( $e['name'] ) . ' so they can reply.</label></div>'
		. '<div class="se-full"><button class="se-btn se-btn-primary" type="submit">Send request</button></div></form></div>';
	return $html;
}

/** The whole profile body. $state is passed to the request form. */
function pgse_profile_html( array $e, array $state = array() ) {
	$res   = 'researcher' === ( isset( $e['kind'] ) ? $e['kind'] : 'expert' ); // a credited researcher: a credit page, not an expert's sales page
	$name  = esc_html( $e['name'] );
	$ver   = ! $res && ! empty( $e['verified'] );
	$photo = $e['photo']
		? '<img src="' . esc_url( $e['photo'] ) . '" alt="' . esc_attr( $e['name'] ) . '" style="width:100%;height:100%;object-fit:cover" />'
		: ( $res
			? '<img src="' . esc_url( pgr_avatar_url() ) . '" alt="' . esc_attr( PGR_AVATAR_ALT ) . '" width="300" height="330" style="width:100%;height:100%;object-fit:cover" />'
			: esc_html( mb_strtoupper( mb_substr( $e['name'], 0, 1 ) ) ) );
	$lang  = $e['languages'] ? '<span><b>Languages:</b> ' . esc_html( implode( ' · ', $e['languages'] ) ) . '</span>' : '';
	$areas = $res && ! empty( $e['areas'] ) ? $e['areas'] : array();
	$cd    = $res ? pgr_credit_defaults() : array();
	$meta  = ( $res && ! empty( $e['handle'] ) ? '<span><b>Handle:</b> ' . esc_html( $e['handle'] ) . '</span>' : '' )
		. ( $areas ? '<span><b>Credited:</b> ' . esc_html( $cd['when'] ) . '</span><span><b>Product:</b> ' . esc_html( $cd['product'] ) . '</span>' : '' )
		. ( $e['location'] ? '<span><b>Based:</b> ' . esc_html( $e['location'] ) . '</span>' : '' ) . $lang
		. ( $e['available'] ? '<span><b>Status:</b> ' . esc_html( $e['available'] ) . '</span>' : '' );

	$h  = '<div class="se-page"><section class="se-s-hero"><div class="se-wrap">'
		. '<div class="se-p-portrait' . ( $e['photo'] || $res ? '' : ' se-p-initial' ) . '">' . $photo . ( $ver ? pgse_shield_svg() : '' ) . '</div><div>'
		. ( ! empty( $e['example'] ) ? '<span class="se-ribbon">Example profile · fictional data</span><br />' : '' )
		. ( $res
			// The label is the same words as the credit line sometimes ("Independent Security Researcher"): then it is shown once.
			? ( false !== stripos( $e['headline'], 'security researcher' ) ? '' : '<p class="se-eyebrow"><span class="se-dot"></span>Security researcher</p>' )
			: '<p class="se-eyebrow"><span class="se-dot"></span>Security expert' . ( $ver ? ' · Verified' : '' ) . '</p>' )
		. '<h1>' . $name . '</h1><p class="se-p-role">' . esc_html( $e['headline'] ) . '</p>'
		. ( $e['quote'] ? '<blockquote class="se-p-quote">"' . esc_html( $e['quote'] ) . '"</blockquote>' : '' )
		. ( $meta ? '<p class="se-meta-line">' . $meta . '</p>' : '' )
		. ( $res
			? ( ! empty( $e['contact'] ) ? '<div class="se-cta-row"><a class="se-btn se-btn-primary" href="#request">Get in touch</a></div>' : '' )
			: '<div class="se-cta-row">' . ( $e['accepting'] ? '<a class="se-btn se-btn-primary" href="#request">Request an engagement</a>' : '' )
				. ( $e['disclosures'] ? '<a class="se-btn se-btn-ghost" href="#disclosures">See track record</a>' : '' ) . '</div>' )
		. '</div></div></section>';

	if ( $areas && ! $e['stats'] ) {
		// True counts only: how many findings the person is credited for, and when we were told.
		$n  = count( $areas );
		$h .= '<section class="se-stats se-stats-narrow"><div class="se-wrap"><ul><li><strong>' . (int) $n . '</strong><span>' . ( 1 === $n ? 'credited finding' : 'credited findings' ) . '</span></li>'
			. '<li><strong>' . esc_html( $cd['when'] ) . '</strong><span>when we were told</span></li></ul></div></section>';
	}
	if ( $e['stats'] ) {
		$h .= '<section class="se-stats"><div class="se-wrap"><ul>';
		foreach ( $e['stats'] as $s ) {
			$h .= '<li><strong>' . esc_html( $s['value'] ) . '</strong><span>' . esc_html( $s['label'] ) . '</span></li>';
		}
		$h .= '</ul></div></section>';
	}

	$h .= '<section><div class="se-wrap">';
	if ( $e['story'] ) {
		$h .= '<div class="se-pv-block"><h2>' . 'The <span class="se-accent">story</span>' . '</h2><div class="se-prose' . ( $res ? ' se-balance' : '' ) . '"><p>' . nl2br( esc_html( $e['story'] ) ) . '</p></div></div>';
	}
	if ( $res && ( ! empty( $e['bio'] ) || ! empty( $e['links'] ) ) ) {
		// Only what the person gave us.
		$h .= '<div class="se-pv-block"><h2><span class="se-accent">About</span></h2><div class="se-prose">'
			. ( ! empty( $e['bio'] ) ? '<p>' . nl2br( esc_html( $e['bio'] ) ) . '</p>' : '' );
		if ( ! empty( $e['links'] ) ) {
			$h .= '<ul class="se-links">';
			foreach ( $e['links'] as $l ) {
				$h .= '<li><a href="' . esc_url( $l['url'] ) . '" rel="noopener noreferrer nofollow ugc" target="_blank">' . esc_html( $l['label'] ) . '</a></li>';
			}
			$h .= '</ul>';
		}
		$h .= '</div></div>';
	}
	if ( $areas ) {
		$h .= '<div class="se-pv-block" id="credits"><h2>Credited <span class="se-accent">for</span></h2><ul class="se-log">';
		foreach ( $areas as $a ) {
			$h .= '<li><span class="se-yr">' . esc_html( $cd['year'] ) . '</span><h3>' . esc_html( $a['title'] )
				. ( ! empty( $a['critical'] ) ? '<span class="se-sev se-crit">Critical</span>' : '' )
				. '<span class="se-self-tag se-ok">fixed</span></h3></li>';
		}
		$h .= '</ul></div>';
	}
	if ( $e['focus'] || count( $e['radar'] ) >= 3 ) {
		$h .= '<div class="se-pv-block"><h2>Where the expertise <span class="se-accent">is deepest</span></h2><div class="se-two"><ul class="se-focus se-cards">';
		foreach ( $e['focus'] as $i => $f ) {
			$h .= '<li class="se-card" data-n="' . ( $i + 1 ) . '"><h3>' . esc_html( $f['title'] ) . '</h3><p>' . esc_html( $f['text'] ) . '</p></li>';
		}
		$h .= '</ul>' . pgse_radar_svg( $e['radar'] ) . '</div></div>';
	}
	if ( $e['certs'] ) {
		$h .= '<div class="se-pv-block"><h2>Certi<span class="se-accent">fications</span></h2><div class="se-certs">';
		foreach ( $e['certs'] as $c ) {
			$h .= '<div class="se-cert"><i>' . esc_html( mb_substr( $c['name'], 0, 5 ) ) . '</i><div><b>' . esc_html( $c['name'] ) . '</b><small>' . esc_html( $c['issuer'] )
				. ( ! empty( $c['verified'] ) ? '<span class="se-self-tag se-ok">verified</span>' : '<span class="se-self-tag">self-declared</span>' ) . '</small></div></div>';
		}
		$h .= '</div></div>';
	}
	if ( $e['disclosures'] ) {
		$h .= '<div class="se-pv-block" id="disclosures"><h2>Track <span class="se-accent">record</span></h2><ul class="se-log">';
		$cls = array( 'Critical' => 'crit', 'High' => 'high', 'Medium' => 'med', 'Low' => 'med' );
		foreach ( $e['disclosures'] as $d ) {
			$h .= '<li>' . ( $d['year'] ? '<span class="se-yr">' . esc_html( $d['year'] ) . '</span>' : '' ) . '<h3>' . esc_html( $d['title'] )
				. '<span class="se-sev se-' . $cls[ $d['severity'] ] . '">' . esc_html( $d['severity'] ) . '</span>'
				. ( ! empty( $d['verified'] ) ? '<span class="se-self-tag se-ok">verified</span>' : '<span class="se-self-tag">self-declared</span>' ) . '</h3>'
				. ( $d['text'] ? '<p>' . esc_html( $d['text'] ) . '</p>' : '' ) . '</li>';
		}
		$h .= '</ul></div>';
	}
	if ( $e['engagements'] ) {
		$h .= '<div class="se-pv-block"><h2>How to <span class="se-accent">work together</span></h2><div class="se-eng">';
		foreach ( $e['engagements'] as $en ) {
			$h .= '<div class="se-card"><h3>' . esc_html( $en['title'] ) . '</h3>' . ( $en['when'] ? '<div class="se-when">' . esc_html( $en['when'] ) . '</div>' : '' ) . '<p>' . esc_html( $en['text'] ) . '</p></div>';
		}
		$h .= '</div></div>';
	}
	$h .= pgse_request_form_html( $e, $state );
	if ( $e['pgp'] && $res ) {
		$h .= '<div class="se-pv-block"><h2>PGP <span class="se-accent">fingerprint</span></h2><div class="se-term"><span class="se-v">' . esc_html( $e['pgp'] ) . '</span></div></div>';
	} elseif ( $e['pgp'] ) {
		$h .= '<div class="se-secure"><div><h2>Secure contact</h2><p>Vulnerability reports and sensitive details go over an encrypted channel. Requests are brokered by ProsperGenics, so you always know who you are talking to.</p></div>'
			. '<div class="se-term"><span class="se-k">pgp&nbsp;fingerprint</span><br /><span class="se-v">' . esc_html( $e['pgp'] ) . '</span></div></div>';
	}
	$h .= $res
		? '<p class="se-back2"><a class="se-back" href="' . esc_url( pgr_index_url() ) . '">&larr; All security researchers</a></p></div></section></div>'
		: '<p class="se-back2"><a class="se-back" href="' . esc_url( home_url( '/experts/category/security/' ) ) . '">&larr; All security experts</a></p></div></section></div>';
	return $h;
}

/**
 * Researcher contact form. Contact OFF (the default) returns '': no form, no heading, no claim.
 * The text says what really happens: ProsperGenics relays the message, and keeps a copy.
 */
function pgr_contact_form_html( array $e, array $state = array() ) {
	if ( empty( $e['contact'] ) ) {
		return '';
	}
	$errors = isset( $state['errors'] ) ? $state['errors'] : array();
	$old    = isset( $state['old'] ) ? $state['old'] : array();
	$o      = function ( $k ) use ( $old ) { return isset( $old[ $k ] ) ? esc_attr( $old[ $k ] ) : ''; };
	$name   = esc_html( $e['name'] );
	$html   = '<div class="se-req" id="request"><h2>Get in <span class="se-accent">touch</span></h2>'
		. '<p class="se-hint">Write to ' . $name . ' through ProsperGenics. We send your message from info@prospergenics.com to the email address of ' . $name . ', and nobody else receives it. Your email address is shared with ' . $name . ' so they can reply to you. Nothing is published, and your details are never sold.</p>'
		. '<details class="se-keep"><summary>What we keep</summary><ul>'
		. '<li>Once the mail server has accepted your message, we delete the message and your address from our records. We keep only the time, the delivery status and a technical message id, for 12 months.</li>'
		. '<li>If delivery fails, we keep your message and address for up to 30 days, so the ProsperGenics team can try again or forward it. After that it is deleted.</li>'
		. '<li>To stop abuse we keep a one-way fingerprint of your email address for one day and of your network address for one hour. We do not keep the addresses themselves for this.</li>'
		. '<li>If something on the form is wrong, what you typed is held for 10 minutes to fill the form in again.</li></ul></details>';
	if ( ! empty( $state['sent'] ) ) {
		$failed = isset( $state['sent_status'] ) && 'failed' === $state['sent_status'];
		return $html . ( $failed
			? '<div class="se-errs" role="status">We could not hand your message to the mail server just now. It was saved for the ProsperGenics team, who will try again or pass it on (kept for at most 30 days). You can also try again later.</div></div>'
			: '<div class="se-ok" role="status">Your message was handed to the mail server and is on its way to ' . $name . '. "Sent" here means the mail server accepted it; it does not mean it was delivered or read. ' . $name . ' decides whether and how to answer.</div></div>' );
	}
	$html .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '#request">';
	if ( $errors ) {
		$html .= '<div class="se-errs"><ul>' . implode( '', array_map( function ( $m ) { return '<li>' . esc_html( $m ) . '</li>'; }, $errors ) ) . '</ul></div>';
	}
	if ( ! empty( $state['flagged'] ) ) { // a shared guard flagged the message: say so, and let a human send it anyway
		$html .= '<div class="se-errs" role="alert"><strong>' . esc_html( $state['flagged'] ) . '</strong><br /><label style="margin-top:8px"><input type="checkbox" name="pgr_confirm_send" value="1" required /> This is not spam, send it anyway.</label></div>';
	}
	ob_start();
	do_action( 'pgr_contact_form_guard', $e ); // the shared guard can add its hidden fields or challenge here
	$guard = ob_get_clean();
	return $html . '<input type="hidden" name="action" value="pgse_request" /><input type="hidden" name="expert" value="' . (int) $e['user_id'] . '" />' . $guard
		. wp_nonce_field( 'pgse_request', '_pgse_nonce', true, false ) . prospergenics_spam_protection_fields()
		. '<div><label for="se-name">Your name</label><input id="se-name" type="text" name="name" required maxlength="80" value="' . $o( 'name' ) . '" /></div>'
		. '<div><label for="se-email">Your email</label><input id="se-email" type="email" name="email" required maxlength="120" value="' . $o( 'email' ) . '" /></div>'
		. '<div class="se-full"><label for="se-company">Company (optional)</label><input id="se-company" type="text" name="company" maxlength="100" value="' . $o( 'company' ) . '" /></div>'
		. '<div class="se-full"><label for="se-msg">Your message</label><textarea id="se-msg" name="message" required maxlength="2000">' . ( isset( $old['message'] ) ? esc_textarea( $old['message'] ) : '' ) . '</textarea></div>'
		. '<div class="se-full se-consent"><label><input type="checkbox" name="consent" value="1" required /> I agree that my message and email address are shared with ' . esc_html( $e['name'] ) . '.</label></div>'
		. '<div class="se-full"><button class="se-btn se-btn-primary" type="submit">Send message</button></div></form></div>';
}
