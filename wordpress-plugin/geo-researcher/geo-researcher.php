<?php
/**
 * Plugin Name:       GEO Researcher: AI Search Visibility
 * Plugin URI:        https://github.com/irepairanywhere/geo-researcher
 * Description:       See which AI bots visit your site, control which ones may crawl it, check every post for AI search readiness in the editor, and ping IndexNow on publish.
 * Version:           1.0.2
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

define( 'GEOR_VERSION', '1.0.2' );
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
}

register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'geor_prune' );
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
	$path = substr( (string) wp_parse_url( $uri, PHP_URL_PATH ), 0, 191 );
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
	$by_bot   = $wpdb->get_results( $wpdb->prepare( "SELECT bot, SUM(hits) h, COUNT(DISTINCT path) p, MAX(day) last FROM {$table} WHERE day >= %s GROUP BY bot ORDER BY h DESC", $since ) );
	$by_path  = $wpdb->get_results( $wpdb->prepare( "SELECT path, SUM(hits) h, GROUP_CONCAT(DISTINCT bot ORDER BY bot SEPARATOR ', ') bots FROM {$table} WHERE day >= %s AND bot NOT IN ('Googlebot','bingbot','Applebot') GROUP BY path ORDER BY h DESC LIMIT 25", $since ) );
	// phpcs:enable
	$physical = file_exists( ABSPATH . 'robots.txt' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'AI Search Visibility', 'geo-researcher' ); ?></h1>
		<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'geo-researcher' ); ?></p></div>
		<?php endif; ?>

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
