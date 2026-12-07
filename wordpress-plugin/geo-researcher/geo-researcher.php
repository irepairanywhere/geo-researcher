<?php
/**
 * Plugin Name:       GEO Researcher: AI Search Visibility
 * Plugin URI:        https://github.com/irepairanywhere/geo-researcher
 * Description:       See which AI bots read your site and how many people ChatGPT, Perplexity, Gemini, Copilot and Claude send you. Control AI crawlers, check every post for AI search readiness, get a weekly email report.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Rocket Launch Media
 * Author URI:        https://rocketlaunchmedia.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       geo-researcher
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GEOR_VERSION', '1.1.0' );
define( 'GEOR_OPT', 'geor_settings' );

/**
 * AI crawlers we know about.
 * search = true means blocking it removes you from that engine's AI search answers.
 */
function geor_bots() {
	return array(
		'OAI-SearchBot'      => array( 'OpenAI', __( 'ChatGPT search index', 'geo-researcher' ), true ),
		'ChatGPT-User'       => array( 'OpenAI', __( 'Fetches pages for ChatGPT users and agents', 'geo-researcher' ), true ),
		'GPTBot'             => array( 'OpenAI', __( 'Model training only', 'geo-researcher' ), false ),
		'Claude-SearchBot'   => array( 'Anthropic', __( 'Claude search index', 'geo-researcher' ), true ),
		'Claude-User'        => array( 'Anthropic', __( 'Fetches pages for Claude users', 'geo-researcher' ), true ),
		'ClaudeBot'          => array( 'Anthropic', __( 'Model training only', 'geo-researcher' ), false ),
		'PerplexityBot'      => array( 'Perplexity', __( 'Perplexity search index', 'geo-researcher' ), true ),
		'Perplexity-User'    => array( 'Perplexity', __( 'Fetches pages for Perplexity users', 'geo-researcher' ), true ),
		'Google-Extended'    => array( 'Google', __( 'Gemini training and grounding opt-out (does not affect AI Overviews)', 'geo-researcher' ), false ),
		'Applebot-Extended'  => array( 'Apple', __( 'Apple Intelligence training opt-out', 'geo-researcher' ), false ),
		'CCBot'              => array( 'Common Crawl', __( 'Open crawl used for model training', 'geo-researcher' ), false ),
		'meta-externalagent' => array( 'Meta', __( 'Meta AI training and retrieval', 'geo-researcher' ), false ),
		'Bytespider'         => array( 'ByteDance', __( 'Model training', 'geo-researcher' ), false ),
		'Amazonbot'          => array( 'Amazon', __( 'Alexa and Amazon AI', 'geo-researcher' ), false ),
	);
}

/** User agent tokens we log visits for (includes search engines that feed AI answers). */
function geor_log_tokens() {
	return array_merge( array_keys( geor_bots() ), array( 'Googlebot', 'bingbot', 'Applebot', 'DuckAssistBot', 'MistralAI-User', 'cohere-ai' ) );
}

function geor_settings() {
	$defaults = array(
		'blocked'  => array(),
		'log'      => 1,
		'indexnow' => 0,
		'key'      => '',
		'refs'     => 1,
		'email'    => 0,
		'email_to' => '',
		'legal'    => 0,
	);
	$s = get_option( GEOR_OPT, array() );
	return wp_parse_args( is_array( $s ) ? $s : array(), $defaults );
}

/* ---------------------------------------------------------------------
 * Activation: visit log table + IndexNow key
 * ------------------------------------------------------------------- */

function geor_table() {
	global $wpdb;
	return esc_sql( $wpdb->prefix . 'geor_bot_hits' );
}

register_activation_hook( __FILE__, 'geor_activate' );
function geor_activate() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	$table   = geor_table();
	dbDelta(
		"CREATE TABLE {$table} (
			day date NOT NULL,
			bot varchar(40) NOT NULL,
			path varchar(191) NOT NULL,
			hits int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (day, bot, path),
			KEY bot (bot)
		) {$charset};"
	);
	$s = geor_settings();
	if ( empty( $s['key'] ) ) {
		$s['key'] = wp_generate_password( 32, false, false );
	}
	update_option( GEOR_OPT, $s );
	if ( ! wp_next_scheduled( 'geor_prune' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'geor_prune' );
	}
	if ( ! wp_next_scheduled( 'geor_weekly' ) ) {
		wp_schedule_event( strtotime( 'next monday 13:00 UTC' ), 'weekly', 'geor_weekly' );
	}
	update_option( 'geor_version', GEOR_VERSION, false );
}

/* Run activation again after an in-place upgrade (new cron events, same table). */
add_action( 'plugins_loaded', function () {
	if ( get_option( 'geor_version' ) !== GEOR_VERSION ) {
		geor_activate();
	}
} );

register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'geor_prune' );
	wp_clear_scheduled_hook( 'geor_weekly' );
} );

/** Keep 120 days of visit counts. */
add_action( 'geor_prune', function () {
	global $wpdb;
	$table = geor_table();
	// Custom table owned by this plugin; the table name comes from $wpdb->prefix and is escaped in geor_table().
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE day < %s", gmdate( 'Y-m-d', time() - 120 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery,PluginCheck.Security.DirectDB.UnescapedDBParameter
} );

/* ---------------------------------------------------------------------
 * 1. AI bot visit log
 * ------------------------------------------------------------------- */

add_action( 'template_redirect', 'geor_log_visit', 1 );
add_action( 'do_robots', 'geor_log_visit', 1 );
function geor_log_visit() {
	$s = geor_settings();
	if ( empty( $s['log'] ) || is_admin() ) {
		return;
	}
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( '' === $ua ) {
		return;
	}
	$bot = '';
	foreach ( geor_log_tokens() as $token ) {
		if ( false !== stripos( $ua, $token ) ) {
			$bot = $token;
			break;
		}
	}
	if ( '' === $bot ) {
		return;
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	// Mark missing pages so bots that keep requesting dead URLs stand out (fix them with redirects).
	if ( function_exists( 'is_404' ) && did_action( 'template_redirect' ) && is_404() ) {
		$path = '[404] ' . $path;
	}
	$path = substr( $path, 0, 191 );
	global $wpdb;
	$table = geor_table();
	$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery,PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom table, name escaped in geor_table().
		$wpdb->prepare(
			"INSERT INTO {$table} (day, bot, path, hits) VALUES (%s, %s, %s, 1) ON DUPLICATE KEY UPDATE hits = hits + 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			gmdate( 'Y-m-d' ),
			$bot,
			$path ? $path : '/'
		)
	);
}

/* ---------------------------------------------------------------------
 * 1b. People sent by AI answers (referrals)
 * A tiny script reports a visit only when the visitor arrived from an AI
 * assistant. It works behind full-page caches. No cookies, no IPs, no IDs.
 * ------------------------------------------------------------------- */

/** AI assistants we count referrals from: label => host pattern. */
function geor_ref_engines() {
	return array(
		'ChatGPT'    => '(^|\.)(chatgpt\.com|chat\.openai\.com)$',
		'Perplexity' => '(^|\.)perplexity\.ai$',
		'Gemini'     => '(^|\.)gemini\.google\.com$',
		'Copilot'    => '(^|\.)copilot\.microsoft\.com$',
		'Claude'     => '(^|\.)claude\.ai$',
		'Meta AI'    => '(^|\.)meta\.ai$',
		'DeepSeek'   => '(^|\.)chat\.deepseek\.com$',
		'Grok'       => '(^|\.)grok\.com$',
	);
}

add_action( 'wp_enqueue_scripts', function () {
	$s = geor_settings();
	if ( empty( $s['refs'] ) || is_admin() ) {
		return;
	}
	$map = array();
	foreach ( geor_ref_engines() as $label => $re ) {
		$map[] = array( $label, $re );
	}
	$js = '(function(){try{var m=' . wp_json_encode( $map ) . ',u=new URL(location.href),q=(u.searchParams.get("utm_source")||"").toLowerCase(),h="";'
		. 'try{h=document.referrer?new URL(document.referrer).hostname:""}catch(e){}'
		. 'var e="";for(var i=0;i<m.length;i++){if(new RegExp(m[i][1]).test(h)||new RegExp(m[i][1]).test(q)){e=m[i][0];break}}'
		. 'if(!e)return;var k="geor_"+e+u.pathname;if(sessionStorage.getItem(k))return;sessionStorage.setItem(k,"1");'
		. 'var d=JSON.stringify({engine:e,path:u.pathname});'
		. 'if(navigator.sendBeacon){navigator.sendBeacon(' . wp_json_encode( esc_url_raw( rest_url( 'geor/v1/ref' ) ) ) . ',new Blob([d],{type:"text/plain"}))}'
		. '}catch(e){}})();';
	wp_register_script( 'geor-ref', false, array(), GEOR_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_enqueue_script( 'geor-ref' );
	wp_add_inline_script( 'geor-ref', $js );
} );

add_action( 'rest_api_init', function () {
	register_rest_route(
		'geor/v1',
		'/ref',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $req ) {
				$s = geor_settings();
				if ( empty( $s['refs'] ) ) {
					return new WP_REST_Response( null, 204 );
				}
				$data   = json_decode( (string) $req->get_body(), true );
				$engine = is_array( $data ) && isset( $data['engine'] ) ? sanitize_text_field( $data['engine'] ) : '';
				$path   = is_array( $data ) && isset( $data['path'] ) ? substr( (string) wp_parse_url( esc_url_raw( home_url( (string) $data['path'] ) ), PHP_URL_PATH ), 0, 191 ) : '';
				if ( ! isset( geor_ref_engines()[ $engine ] ) || '' === $path ) {
					return new WP_REST_Response( null, 204 );
				}
				// Cap at 2,000 referral rows a day so the endpoint cannot be used to flood the table.
				global $wpdb;
				$table = geor_table();
				$today = gmdate( 'Y-m-d' );
				$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE day = %s AND bot LIKE %s", $today, 'ref:%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter
				if ( $count >= 2000 ) {
					return new WP_REST_Response( null, 204 );
				}
				$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery,PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom table, name escaped in geor_table().
					$wpdb->prepare(
						"INSERT INTO {$table} (day, bot, path, hits) VALUES (%s, %s, %s, 1) ON DUPLICATE KEY UPDATE hits = hits + 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$today,
						'ref:' . $engine,
						$path
					)
				);
				return new WP_REST_Response( null, 204 );
			},
		)
	);
} );

/** Which AI engine a bot token belongs to, for the bots vs people view. */
function geor_bot_engine( $bot ) {
	$map = array(
		'ChatGPT'    => array( 'OAI-SearchBot', 'ChatGPT-User', 'GPTBot' ),
		'Claude'     => array( 'Claude-SearchBot', 'Claude-User', 'ClaudeBot' ),
		'Perplexity' => array( 'PerplexityBot', 'Perplexity-User' ),
		'Gemini'     => array( 'Google-Extended' ),
		'Copilot'    => array( 'bingbot' ),
		'Meta AI'    => array( 'meta-externalagent' ),
	);
	foreach ( $map as $engine => $bots ) {
		if ( in_array( $bot, $bots, true ) ) {
			return $engine;
		}
	}
	return '';
}

/* ---------------------------------------------------------------------
 * 1c. Weekly email report and CSV export
 * ------------------------------------------------------------------- */

/** Totals for a date range: bots by engine, referrals by engine, top pages. */
function geor_summary( $days ) {
	global $wpdb;
	$table = geor_table();
	$since = gmdate( 'Y-m-d', time() - $days * DAY_IN_SECONDS );
	// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom table, name escaped in geor_table().
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT bot, SUM(hits) h FROM {$table} WHERE day >= %s GROUP BY bot", $since ) );
	$pages = $wpdb->get_results( $wpdb->prepare( "SELECT path, SUM(CASE WHEN LEFT(bot, 4) = 'ref:' THEN hits ELSE 0 END) people, SUM(CASE WHEN LEFT(bot, 4) <> 'ref:' AND bot NOT IN ('Googlebot','bingbot','Applebot') THEN hits ELSE 0 END) bots FROM {$table} WHERE day >= %s GROUP BY path HAVING people > 0 OR bots > 0 ORDER BY people DESC, bots DESC LIMIT 25", $since ) );
	// phpcs:enable
	$out = array(
		'engines' => array(),
		'pages'   => $pages,
		'bots'    => 0,
		'people'  => 0,
	);
	foreach ( $rows as $r ) {
		if ( 0 === strpos( $r->bot, 'ref:' ) ) {
			$e = substr( $r->bot, 4 );
			$out['engines'][ $e ]['people'] = ( isset( $out['engines'][ $e ]['people'] ) ? $out['engines'][ $e ]['people'] : 0 ) + (int) $r->h;
			$out['people'] += (int) $r->h;
		} else {
			$e = geor_bot_engine( $r->bot );
			if ( '' !== $e ) {
				$out['engines'][ $e ]['bots'] = ( isset( $out['engines'][ $e ]['bots'] ) ? $out['engines'][ $e ]['bots'] : 0 ) + (int) $r->h;
			}
			if ( ! in_array( $r->bot, array( 'Googlebot', 'bingbot', 'Applebot' ), true ) ) {
				$out['bots'] += (int) $r->h;
			}
		}
	}
	uasort( $out['engines'], function ( $a, $b ) {
		return ( isset( $b['people'] ) ? $b['people'] : 0 ) - ( isset( $a['people'] ) ? $a['people'] : 0 );
	} );
	return $out;
}

add_action( 'geor_weekly', function () {
	$s = geor_settings();
	if ( empty( $s['email'] ) ) {
		return;
	}
	$to = is_email( $s['email_to'] ) ? $s['email_to'] : get_option( 'admin_email' );
	$w  = geor_summary( 7 );
	$p  = geor_summary( 14 );
	$prev_people = $p['people'] - $w['people'];
	$lines   = array();
	/* translators: 1: site name. */
	$lines[] = sprintf( __( 'AI search report for %s, last 7 days', 'geo-researcher' ), get_bloginfo( 'name' ) );
	$lines[] = '';
	/* translators: 1: visits this week, 2: visits the week before. */
	$lines[] = sprintf( __( 'People sent by AI assistants: %1$d (previous 7 days: %2$d)', 'geo-researcher' ), $w['people'], $prev_people );
	/* translators: %d: number of visits. */
	$lines[] = sprintf( __( 'AI bot visits: %d', 'geo-researcher' ), $w['bots'] );
	$lines[] = '';
	foreach ( $w['engines'] as $e => $v ) {
		/* translators: 1: AI engine, 2: people, 3: bot visits. */
		$lines[] = sprintf( __( '%1$s: %2$d people, %3$d bot visits', 'geo-researcher' ), $e, isset( $v['people'] ) ? $v['people'] : 0, isset( $v['bots'] ) ? $v['bots'] : 0 );
	}
	$lines[] = '';
	$lines[] = __( 'Top pages:', 'geo-researcher' );
	foreach ( array_slice( $w['pages'], 0, 10 ) as $r ) {
		/* translators: 1: page path, 2: people, 3: bot visits. */
		$lines[] = sprintf( __( '%1$s  (%2$d people, %3$d bot visits)', 'geo-researcher' ), home_url( $r->path ), (int) $r->people, (int) $r->bots );
	}
	$lines[] = '';
	$lines[] = admin_url( 'tools.php?page=geo-researcher' );
	/* translators: %s: site name. */
	wp_mail( $to, sprintf( __( 'Weekly AI search report: %s', 'geo-researcher' ), get_bloginfo( 'name' ) ), implode( "\n", $lines ) );
} );

add_action( 'admin_post_geor_csv', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'geo-researcher' ) );
	}
	check_admin_referer( 'geor_csv' );
	global $wpdb;
	$table = geor_table();
	$rows  = $wpdb->get_results( "SELECT day, bot, path, hits FROM {$table} ORDER BY day DESC, hits DESC", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=ai-visits-' . gmdate( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
	fputcsv( $out, array( 'day', 'type', 'source', 'path', 'visits' ) );
	foreach ( (array) $rows as $r ) {
		$ref = 0 === strpos( $r['bot'], 'ref:' );
		fputcsv( $out, array( $r['day'], $ref ? 'person' : 'bot', $ref ? substr( $r['bot'], 4 ) : $r['bot'], $r['path'], $r['hits'] ) );
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	exit;
} );

/* ---------------------------------------------------------------------
 * 2. AI crawler controls (virtual robots.txt)
 * ------------------------------------------------------------------- */

add_filter( 'robots_txt', 'geor_robots_txt', 20, 2 );
function geor_robots_txt( $output, $public ) {
	$s       = geor_settings();
	$blocked = array_intersect( (array) $s['blocked'], array_keys( geor_bots() ) );
	if ( ! $public || empty( $blocked ) ) {
		return $output;
	}
	$out = rtrim( $output ) . "\n\n# AI crawler rules from GEO Researcher\n";
	foreach ( $blocked as $bot ) {
		$out .= "User-agent: {$bot}\nDisallow: /\n\n";
	}
	return $out;
}

/* ---------------------------------------------------------------------
 * 3. IndexNow (Bing, Copilot and the engines that share its index)
 * ------------------------------------------------------------------- */

add_action( 'init', function () {
	$s = geor_settings();
	if ( empty( $s['indexnow'] ) || empty( $s['key'] ) ) {
		return;
	}
	$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
	if ( '/' . $s['key'] . '.txt' === $path ) {
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo esc_html( $s['key'] );
		exit;
	}
} );

add_action( 'transition_post_status', function ( $new, $old, $post ) {
	$s = geor_settings();
	if ( empty( $s['indexnow'] ) || empty( $s['key'] ) || 'publish' !== $new ) {
		return;
	}
	if ( wp_is_post_revision( $post ) || ! is_post_type_viewable( $post->post_type ) || ! empty( $post->post_password ) ) {
		return;
	}
	$url = get_permalink( $post );
	if ( ! $url ) {
		return;
	}
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	wp_remote_post(
		'https://api.indexnow.org/indexnow',
		array(
			'timeout'  => 5,
			'blocking' => false,
			'headers'  => array( 'Content-Type' => 'application/json; charset=utf-8' ),
			'body'     => wp_json_encode(
				array(
					'host'        => $host,
					'key'         => $s['key'],
					'keyLocation' => home_url( '/' . $s['key'] . '.txt' ),
					'urlList'     => array( $url ),
				)
			),
		)
	);
}, 10, 3 );

/* ---------------------------------------------------------------------
 * 4. Editor: AI search readiness checks
 * ------------------------------------------------------------------- */

add_action( 'add_meta_boxes', function () {
	foreach ( get_post_types( array( 'public' => true ), 'names' ) as $pt ) {
		if ( 'attachment' === $pt ) {
			continue;
		}
		add_meta_box( 'geor-readiness', __( 'AI search readiness', 'geo-researcher' ), 'geor_render_metabox', $pt, 'side', 'default' );
	}
} );

/**
 * Checks the saved content of a post. Returns score and checks.
 */
function geor_check_post( $post ) {
	ob_start();
	$html = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	ob_end_clean();
	$html = (string) $html;
	$text  = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $html ) ) );
	$words = '' === $text ? 0 : count( preg_split( '/\s+/u', $text ) );
	$checks = array();
	$add    = function ( $label, $status, $detail, $weight, $fix ) use ( &$checks ) {
		$checks[] = compact( 'label', 'status', 'detail', 'weight', 'fix' );
	};

	// Prefer the SEO title from Yoast or Rank Math when set; that is what search engines show.
	$title  = get_the_title( $post );
	$source = __( 'post title', 'geo-researcher' );
	foreach ( array( '_yoast_wpseo_title' => 'Yoast', 'rank_math_title' => 'Rank Math' ) as $key => $plugin ) {
		$seo = (string) get_post_meta( $post->ID, $key, true );
		if ( '' !== $seo && false === strpos( $seo, '%%' ) && false === strpos( $seo, '%' ) ) {
			$title  = $seo;
			/* translators: %s: SEO plugin name, for example Yoast. */
			$source = sprintf( __( '%s SEO title', 'geo-researcher' ), $plugin );
			break;
		}
	}
	$tl = function_exists( 'mb_strlen' ) ? mb_strlen( $title ) : strlen( $title );
	$add( __( 'Title', 'geo-researcher' ), ( $tl >= 25 && $tl <= 70 ) ? 'pass' : 'warn', sprintf( '%1$d chars, %2$s', $tl, $source ), 6, __( 'Aim for 30 to 65 characters in the words buyers search with.', 'geo-researcher' ) );

	$first = '';
	if ( preg_match_all( '#<p[^>]*>(.*?)</p>#is', $html, $m ) ) {
		foreach ( $m[1] as $p ) {
			$t = trim( wp_strip_all_tags( $p ) );
			if ( strlen( $t ) >= 60 ) {
				$first = $t;
				break;
			}
		}
	}
	$fw = $first ? count( preg_split( '/\s+/u', $first ) ) : 0;
	$af = $first && $fw <= 80 && preg_match( '/\b(is|are|costs?|means|takes|requires|can|should|will|\d)\b/i', $first );
	$add( __( 'Answer-first opening', 'geo-researcher' ), $af ? 'pass' : 'warn', $first ? sprintf( '%d words', $fw ) : __( 'none', 'geo-researcher' ), 8, __( 'Open with a 1 to 3 sentence direct answer before any story or pitch.', 'geo-researcher' ) );

	preg_match_all( '#<h[23][^>]*>(.*?)</h[23]>#is', $html, $hm );
	$heads = array_map( 'wp_strip_all_tags', $hm[1] );
	$qs    = array_filter( $heads, function ( $h ) {
		return preg_match( '/\?\s*$|^\s*(how|what|why|when|where|who|which|can|do|does|is|are|should|will)\b/i', $h );
	} );
	$add( __( 'Section headings', 'geo-researcher' ), count( $heads ) >= 2 ? 'pass' : 'warn', sprintf( '%d H2/H3', count( $heads ) ), 6, __( 'Break the page into sections, one question each.', 'geo-researcher' ) );
	$add( __( 'Question-style headings', 'geo-researcher' ), count( $qs ) >= 2 ? 'pass' : 'warn', (string) count( $qs ), 6, __( 'Phrase some H2s as the questions buyers ask.', 'geo-researcher' ) );

	$add( __( 'Depth', 'geo-researcher' ), $words >= 300 ? 'pass' : ( $words >= 120 ? 'warn' : 'fail' ), sprintf( '%d words', $words ), 8, __( 'Add specific, substantive text.', 'geo-researcher' ) );

	$lists = preg_match_all( '#<(ul|ol|table)\b#i', $html );
	$add( __( 'Lists or tables', 'geo-researcher' ), $lists ? 'pass' : 'warn', (string) $lists, 5, __( 'Add a list of steps or a comparison table that answers can quote.', 'geo-researcher' ) );

	// Count concrete figures: money, percentages, durations and counts. Plain years (1990-2039) do not count.
	preg_match_all( '/\$\s?\d[\d,.]*|\b\d[\d,.]*\s?(%|percent|x\b|days?|weeks?|months?|years?|hours?|minutes?)|\b\d{1,3}(,\d{3})+\b|\b(?!19\d\d\b|20[0-3]\d\b)\d{2,}\b/iu', $text, $nm );
	$nums = count( $nm[0] );
	$want = max( 3, (int) floor( $words / 300 ) );
	$add( __( 'Real numbers', 'geo-researcher' ), $nums >= $want ? 'pass' : 'warn', sprintf( '%1$d figures (aim for %2$d+)', $nums, $want ), 6, __( 'Add prices, timelines, counts and outcomes. Specifics get cited.', 'geo-researcher' ) );

	$days = (int) floor( ( time() - get_post_modified_time( 'U', true, $post ) ) / DAY_IN_SECONDS );
	/* translators: %d: number of days since the post was last modified. */
	$fresh = sprintf( __( 'updated %d days ago', 'geo-researcher' ), $days );
	$add( __( 'Freshness', 'geo-researcher' ), $days <= 365 ? 'pass' : 'warn', $fresh, 5, __( 'Review and genuinely update the content.', 'geo-researcher' ) );

	$robots_no = '0' === (string) get_option( 'blog_public' );
	$add( __( 'Search engines allowed', 'geo-researcher' ), $robots_no ? 'fail' : 'pass', $robots_no ? __( 'Site is set to discourage search engines', 'geo-researcher' ) : __( 'yes', 'geo-researcher' ), 10, __( 'Settings > Reading: uncheck "Discourage search engines".', 'geo-researcher' ) );

	// Law firm checks: on when the setting is on.
	$s = geor_settings();
	if ( ! empty( $s['legal'] ) ) {
		$faq = preg_match( '#<details\b|FAQPage|frequently asked|<h[23][^>]*>[^<]*(faq)#i', $html ) || count( $qs ) >= 3;
		$add( __( 'FAQ for client questions', 'geo-researcher' ), $faq ? 'pass' : 'warn', $faq ? __( 'found', 'geo-researcher' ) : __( 'none', 'geo-researcher' ), 5, __( 'Answer the questions clients ask: cost, timeline, eligibility, what happens next.', 'geo-researcher' ) );
		$cta = preg_match( '/\b(free consultation|schedule a consultation|book a consultation|case evaluation|call (us|our office)|contact (us|our office))\b/i', $text );
		$add( __( 'Consultation call to action', 'geo-researcher' ), $cta ? 'pass' : 'warn', $cta ? __( 'found', 'geo-researcher' ) : __( 'none', 'geo-researcher' ), 3, __( 'Close with a clear next step: a consultation link or phone number.', 'geo-researcher' ) );
		$exp = preg_match( '/\b(attorney|lawyer|esq\.?)\b.{0,80}\b(years|licensed|admitted|bar|board certified|reviewed)\b|\breviewed by\b/i', $text );
		$add( __( 'Lawyer expertise shown', 'geo-researcher' ), $exp ? 'pass' : 'warn', $exp ? __( 'found', 'geo-researcher' ) : __( 'not found', 'geo-researcher' ), 4, __( 'Name the attorney who wrote or reviewed it, with licensing and years of practice.', 'geo-researcher' ) );
		$jur = preg_match( '/\b(in|across) (the state of )?[A-Z][a-z]+( [A-Z][a-z]+)?\b|\b(USCIS|county|court|state law|federal law)\b/', $text );
		$add( __( 'Jurisdiction named', 'geo-researcher' ), $jur ? 'pass' : 'warn', $jur ? __( 'found', 'geo-researcher' ) : __( 'not found', 'geo-researcher' ), 3, __( 'Say which state, court or agency the advice applies to. AI answers favor specific, local facts.', 'geo-researcher' ) );
	}

	$total = 0;
	$got   = 0;
	foreach ( $checks as $c ) {
		$total += $c['weight'];
		$got   += 'pass' === $c['status'] ? $c['weight'] : ( 'warn' === $c['status'] ? $c['weight'] / 2 : 0 );
	}
	return array(
		'score'  => $total ? (int) round( $got / $total * 100 ) : 0,
		'checks' => $checks,
	);
}

function geor_render_metabox( $post ) {
	if ( 'auto-draft' === $post->post_status ) {
		echo '<p>' . esc_html__( 'Save a draft to see AI search readiness.', 'geo-researcher' ) . '</p>';
		return;
	}
	$r     = geor_check_post( $post );
	$color = $r['score'] >= 85 ? '#1a7f37' : ( $r['score'] >= 65 ? '#9a6700' : '#cf222e' );
	echo '<p style="font-size:28px;font-weight:700;margin:4px 0;color:' . esc_attr( $color ) . '">' . (int) $r['score'] . '<span style="font-size:13px;color:#646970;font-weight:400">/100</span></p>';
	echo '<ul style="margin:0">';
	foreach ( $r['checks'] as $c ) {
		$icon = 'pass' === $c['status'] ? '✓' : ( 'warn' === $c['status'] ? '!' : '✗' );
		echo '<li style="margin:0 0 6px"><strong>' . esc_html( $icon . ' ' . $c['label'] ) . '</strong> <span style="color:#646970">(' . esc_html( $c['detail'] ) . ')</span>';
		if ( 'pass' !== $c['status'] ) {
			echo '<br><span style="color:#50575e">' . esc_html( $c['fix'] ) . '</span>';
		}
		echo '</li>';
	}
	echo '</ul><p style="color:#646970">' . esc_html__( 'Updates when you save. Ranking in normal search and mentions on other sites still decide most AI citations.', 'geo-researcher' ) . '</p>';
}

/* ---------------------------------------------------------------------
 * 5. Admin page: dashboard + settings
 * ------------------------------------------------------------------- */

add_action( 'admin_menu', function () {
	add_management_page( __( 'AI Search Visibility', 'geo-researcher' ), __( 'AI Search Visibility', 'geo-researcher' ), 'manage_options', 'geo-researcher', 'geor_admin_page' );
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'tools.php?page=geo-researcher' ) ) . '">' . esc_html__( 'Dashboard', 'geo-researcher' ) . '</a>' );
	return $links;
} );

add_action( 'admin_post_geor_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'geo-researcher' ) );
	}
	check_admin_referer( 'geor_save' );
	$s            = geor_settings();
	$posted       = isset( $_POST['blocked'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['blocked'] ) ) : array();
	$s['blocked'] = array_values( array_intersect( $posted, array_keys( geor_bots() ) ) );
	$s['log']     = empty( $_POST['log'] ) ? 0 : 1;
	$s['indexnow'] = empty( $_POST['indexnow'] ) ? 0 : 1;
	$s['refs']     = empty( $_POST['refs'] ) ? 0 : 1;
	$s['email']    = empty( $_POST['email'] ) ? 0 : 1;
	$s['legal']    = empty( $_POST['legal'] ) ? 0 : 1;
	$s['email_to'] = isset( $_POST['email_to'] ) ? sanitize_email( wp_unslash( $_POST['email_to'] ) ) : '';
	if ( empty( $s['key'] ) ) {
		$s['key'] = wp_generate_password( 32, false, false );
	}
	update_option( GEOR_OPT, $s );
	wp_safe_redirect( add_query_arg( 'updated', '1', admin_url( 'tools.php?page=geo-researcher' ) ) );
	exit;
} );

function geor_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	global $wpdb;
	$s     = geor_settings();
	$table = geor_table();
	$since = gmdate( 'Y-m-d', time() - 30 * DAY_IN_SECONDS );
	// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom table, name escaped in geor_table().
	$by_bot   = $wpdb->get_results( $wpdb->prepare( "SELECT bot, SUM(hits) h, COUNT(DISTINCT path) p, MAX(day) last FROM {$table} WHERE day >= %s AND LEFT(bot, 4) <> 'ref:' GROUP BY bot ORDER BY h DESC", $since ) );
	$by_path  = $wpdb->get_results( $wpdb->prepare( "SELECT path, SUM(hits) h, GROUP_CONCAT(DISTINCT bot ORDER BY bot SEPARATOR ', ') bots FROM {$table} WHERE day >= %s AND LEFT(bot, 4) <> 'ref:' AND bot NOT IN ('Googlebot','bingbot','Applebot') GROUP BY path ORDER BY h DESC LIMIT 25", $since ) );
	// phpcs:enable
	$physical = file_exists( ABSPATH . 'robots.txt' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'AI Search Visibility', 'geo-researcher' ); ?></h1>
		<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'geo-researcher' ); ?></p></div>
		<?php endif; ?>

		<?php $sum = geor_summary( 30 ); ?>
		<h2><?php esc_html_e( 'AI engines: bots vs people, last 30 days', 'geo-researcher' ); ?></h2>
		<p><?php esc_html_e( 'Bot visits show an engine is reading you. People are visitors who clicked through from that AI assistant. Bots without people means you are read but not recommended.', 'geo-researcher' ); ?></p>
		<?php if ( empty( $sum['engines'] ) ) : ?>
			<p><?php esc_html_e( 'Nothing logged yet. Referral counting starts now; check back in a few days.', 'geo-researcher' ); ?></p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:820px">
				<thead><tr><th><?php esc_html_e( 'AI engine', 'geo-researcher' ); ?></th><th><?php esc_html_e( 'Bot visits', 'geo-researcher' ); ?></th><th><?php esc_html_e( 'People sent to you', 'geo-researcher' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $sum['engines'] as $e => $v ) : ?>
					<tr><td><?php echo esc_html( $e ); ?></td><td><?php echo (int) ( isset( $v['bots'] ) ? $v['bots'] : 0 ); ?></td><td><strong><?php echo (int) ( isset( $v['people'] ) ? $v['people'] : 0 ); ?></strong></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<h3><?php esc_html_e( 'Pages that get people from AI', 'geo-researcher' ); ?></h3>
			<table class="widefat striped" style="max-width:820px">
				<thead><tr><th><?php esc_html_e( 'Page', 'geo-researcher' ); ?></th><th><?php esc_html_e( 'People from AI', 'geo-researcher' ); ?></th><th><?php esc_html_e( 'AI bot visits', 'geo-researcher' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( array_slice( $sum['pages'], 0, 15 ) as $r ) : ?>
					<tr><td><a href="<?php echo esc_url( home_url( $r->path ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $r->path ); ?></a></td><td><?php echo (int) $r->people; ?></td><td><?php echo (int) $r->bots; ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:10px">
			<input type="hidden" name="action" value="geor_csv">
			<?php wp_nonce_field( 'geor_csv' ); ?>
			<?php submit_button( __( 'Download CSV (all data, 120 days)', 'geo-researcher' ), 'secondary', 'submit', false ); ?>
		</form>

		<h2><?php esc_html_e( 'AI bot visits, last 30 days', 'geo-researcher' ); ?></h2>
		<?php if ( ! $s['log'] ) : ?>
			<p><?php esc_html_e( 'Logging is off. Turn it on below.', 'geo-researcher' ); ?></p>
		<?php elseif ( empty( $by_bot ) ) : ?>
			<p><?php esc_html_e( 'No AI bot visits logged yet. Pages served from a full-page cache may not be counted until the cache refreshes.', 'geo-researcher' ); ?></p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:820px">
				<thead><tr><th><?php esc_html_e( 'Bot', 'geo-researcher' ); ?></th><th><?php esc_html_e( 'Visits', 'geo-researcher' ); ?></th><th><?php esc_html_e( 'Pages', 'geo-researcher' ); ?></th><th><?php esc_html_e( 'Last seen', 'geo-researcher' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $by_bot as $r ) : ?>
					<tr><td><?php echo esc_html( $r->bot ); ?></td><td><?php echo (int) $r->h; ?></td><td><?php echo (int) $r->p; ?></td><td><?php echo esc_html( $r->last ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<h3><?php esc_html_e( 'Pages AI bots read most', 'geo-researcher' ); ?></h3>
			<table class="widefat striped" style="max-width:820px">
				<thead><tr><th><?php esc_html_e( 'Page', 'geo-researcher' ); ?></th><th><?php esc_html_e( 'Visits', 'geo-researcher' ); ?></th><th><?php esc_html_e( 'Bots', 'geo-researcher' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $by_path as $r ) : ?>
					<tr><td><a href="<?php echo esc_url( home_url( $r->path ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $r->path ); ?></a></td><td><?php echo (int) $r->h; ?></td><td><?php echo esc_html( $r->bots ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="geor_save">
			<?php wp_nonce_field( 'geor_save' ); ?>

			<h2><?php esc_html_e( 'Which AI bots may crawl this site', 'geo-researcher' ); ?></h2>
			<p><?php esc_html_e( 'Checked = blocked in robots.txt. Blocking a search bot removes you from that AI engine\'s answers. Blocking training-only bots does not.', 'geo-researcher' ); ?></p>
			<?php if ( $physical ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'A physical robots.txt file exists in your site root, so WordPress cannot add these rules. Edit that file instead, or delete it to let this plugin manage AI bot rules.', 'geo-researcher' ); ?></p></div>
			<?php endif; ?>
			<table class="widefat striped" style="max-width:820px">
				<thead><tr><th><?php esc_html_e( 'Block', 'geo-researcher' ); ?></th><th><?php esc_html_e( 'Bot', 'geo-researcher' ); ?></th><th><?php esc_html_e( 'Owner', 'geo-researcher' ); ?></th><th><?php esc_html_e( 'What it does', 'geo-researcher' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( geor_bots() as $bot => $info ) : ?>
					<tr>
						<td><input type="checkbox" name="blocked[]" value="<?php echo esc_attr( $bot ); ?>" <?php checked( in_array( $bot, (array) $s['blocked'], true ) ); ?>></td>
						<td><code><?php echo esc_html( $bot ); ?></code></td>
						<td><?php echo esc_html( $info[0] ); ?></td>
						<td><?php echo esc_html( $info[1] ); ?><?php echo $info[2] ? ' <strong style="color:#cf222e">' . esc_html__( '(blocking hurts AI visibility)', 'geo-researcher' ) . '</strong>' : ''; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p><a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View your robots.txt', 'geo-researcher' ); ?></a>. <?php esc_html_e( 'A firewall or CDN (for example Cloudflare bot blocking) can still block bots that robots.txt allows.', 'geo-researcher' ); ?></p>

			<h2><?php esc_html_e( 'Options', 'geo-researcher' ); ?></h2>
			<p><label><input type="checkbox" name="log" value="1" <?php checked( $s['log'] ); ?>> <?php esc_html_e( 'Log AI bot visits (counts per day, bot and page; no IP addresses; kept 120 days)', 'geo-researcher' ); ?></label></p>
			<p><label><input type="checkbox" name="refs" value="1" <?php checked( $s['refs'] ); ?>> <?php esc_html_e( 'Count people sent by AI assistants (ChatGPT, Perplexity, Gemini, Copilot, Claude and others). A tiny script runs only on visits that come from an AI assistant; no cookies, no IP addresses.', 'geo-researcher' ); ?></label></p>
			<p><label><input type="checkbox" name="email" value="1" <?php checked( $s['email'] ); ?>> <?php esc_html_e( 'Email me a weekly AI search report (Mondays) to', 'geo-researcher' ); ?></label>
				<input type="email" name="email_to" value="<?php echo esc_attr( $s['email_to'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" class="regular-text"></p>
			<p><label><input type="checkbox" name="legal" value="1" <?php checked( $s['legal'] ); ?>> <?php esc_html_e( 'This is a law firm site: add legal checks to the editor box (FAQ, consultation CTA, lawyer expertise, jurisdiction)', 'geo-researcher' ); ?></label></p>
			<p><label><input type="checkbox" name="indexnow" value="1" <?php checked( $s['indexnow'] ); ?>> <?php esc_html_e( 'Ping IndexNow when a post is published or updated (Bing, Copilot and engines that share its index). Leave off if your SEO plugin already does this.', 'geo-researcher' ); ?></label></p>
			<?php submit_button(); ?>
		</form>

		<p style="color:#646970"><?php
			printf(
				/* translators: %s: link */
				esc_html__( 'Free and open source. Playbooks for ChatGPT, Google AI, Perplexity, Gemini, Claude and Copilot: %s', 'geo-researcher' ),
				'<a href="https://github.com/irepairanywhere/geo-researcher" target="_blank" rel="noopener">GEO Researcher</a>'
			);
		?></p>
	</div>
	<?php
}
