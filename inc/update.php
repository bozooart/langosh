<?php
/**
 * Updates from GitHub: the plugin screen offers the latest release of the repository named
 * in the "Update URI" header, the same way it does for plugins from wordpress.org.
 *
 * A release is a tag "v1.5.0" with the asset langosh.zip (built by .github/workflows/release.yml).
 * Without that asset the source archive of the tag is used and its folder renamed.
 */

defined( 'ABSPATH' ) || exit;

const LANGOSH_REPO = 'bozooart/langosh';

/**
 * Latest release, cached: GitHub allows 60 anonymous requests an hour per server address.
 *
 * @return array{version: string, package: string, url: string, notes: string, date: string}|null
 */
function langosh_latest_release() {
	$cached = get_site_transient( 'langosh_release' );

	if ( is_array( $cached ) ) {
		return $cached ? $cached : null;
	}

	$response = wp_remote_get(
		'https://api.github.com/repos/' . LANGOSH_REPO . '/releases/latest',
		array(
			'timeout' => 10,
			'headers' => array( 'Accept' => 'application/vnd.github+json' ),
		)
	);
	$data = 200 === wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;

	if ( ! is_array( $data ) || empty( $data['tag_name'] ) ) {
		set_site_transient( 'langosh_release', array(), 30 * MINUTE_IN_SECONDS ); // try again soon, not on every request

		return null;
	}

	$package = (string) ( $data['zipball_url'] ?? '' );

	foreach ( (array) ( $data['assets'] ?? array() ) as $asset ) {
		if ( 'langosh.zip' === ( $asset['name'] ?? '' ) ) {
			$package = (string) $asset['browser_download_url'];
		}
	}

	$release = array(
		'version' => ltrim( (string) $data['tag_name'], 'vV' ),
		'package' => $package,
		'url'     => (string) ( $data['html_url'] ?? 'https://github.com/' . LANGOSH_REPO ),
		'notes'   => (string) ( $data['body'] ?? '' ),
		'date'    => (string) ( $data['published_at'] ?? '' ),
	);

	set_site_transient( 'langosh_release', $release, 6 * HOUR_IN_SECONDS );

	return $release;
}

// WordPress asks this filter because of the "Update URI: https://github.com/…" header.
add_filter(
	'update_plugins_github.com',
	function ( $update, $plugin_data, $plugin_file ) {
		if ( plugin_basename( LANGOSH_FILE ) !== $plugin_file ) {
			return $update;
		}

		$release = langosh_latest_release();

		if ( ! $release || ! $release['package'] ) {
			return $update;
		}

		return array(
			'id'      => 'https://github.com/' . LANGOSH_REPO,
			'slug'    => 'langosh',
			'version' => $release['version'],
			'url'     => $release['url'],
			'package' => $release['package'],
		);
	},
	10,
	3
);

// "Check again" on the updates screen asks GitHub again as well.
add_action(
	'load-update-core.php',
	function () {
		if ( isset( $_GET['force-check'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			delete_site_transient( 'langosh_release' );
		}
	}
);

// The "View details" window.
add_filter(
	'plugins_api',
	function ( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || 'langosh' !== ( $args->slug ?? '' ) ) {
			return $result;
		}

		$release = langosh_latest_release();
		$plugin  = get_file_data( LANGOSH_FILE, array( 'requires' => 'Requires at least', 'requires_php' => 'Requires PHP', 'description' => 'Description' ) );
		$notes   = $release ? $release['notes'] : '';

		// Release notes are a short Markdown list.
		$notes = esc_html( $notes );
		$notes = preg_replace( '~`([^`]+)`~', '<code>$1</code>', $notes );
		$notes = preg_replace( '~\*\*([^*]+)\*\*~', '<strong>$1</strong>', $notes );
		$notes = preg_replace( '~^[-*] (.+)$~m', '<li>$1</li>', $notes );
		$notes = preg_replace( '~(<li>.*</li>)~s', '<ul>$1</ul>', $notes, 1 );

		return (object) array(
			'name'          => 'Langosh',
			'slug'          => 'langosh',
			'version'       => $release ? $release['version'] : LANGOSH_VERSION,
			'author'        => '<a href="https://github.com/bozooart">BozooArt</a>',
			'homepage'      => 'https://github.com/' . LANGOSH_REPO,
			'requires'      => $plugin['requires'],
			'requires_php'  => $plugin['requires_php'],
			'last_updated'  => $release ? $release['date'] : '',
			'download_link' => $release ? $release['package'] : '',
			'sections'      => array(
				'description' => wpautop( esc_html( $plugin['description'] ) ),
				'changelog'   => $notes ? $notes : '<p><a href="https://github.com/' . LANGOSH_REPO . '/blob/main/CHANGELOG.md">CHANGELOG.md</a></p>',
			),
		);
	},
	10,
	3
);

// The source archive of a tag unpacks as "bozooart-langosh-<hash>": the folder has to stay "langosh".
add_filter(
	'upgrader_source_selection',
	function ( $source, $remote_source, $upgrader, $extra = array() ) {
		global $wp_filesystem;

		if ( plugin_basename( LANGOSH_FILE ) !== ( $extra['plugin'] ?? '' ) || is_wp_error( $source ) ) {
			return $source;
		}

		$wanted = trailingslashit( $remote_source ) . dirname( plugin_basename( LANGOSH_FILE ) ) . '/';

		if ( trailingslashit( $source ) === $wanted || ! $wp_filesystem ) {
			return $source;
		}

		return $wp_filesystem->move( $source, $wanted, true ) ? $wanted : new WP_Error( 'langosh_rename', 'Mapu nadogradnje nije moguće preimenovati u „langosh”.' );
	},
	10,
	4
);
