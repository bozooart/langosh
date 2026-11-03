<?php
/**
 * Postavke → Langosh → Tekstovi teme: every text the theme and the chosen plugins pass to
 * __(), _e(), esc_html__(), _x(), _n()…, found by reading their PHP files, with a field
 * per language. Fields show the text the site shows now (the code in the default language,
 * the .mo file in the others); only what is changed is stored (see inc/gettext.php).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Themes and active plugins whose texts can be edited: id => name, domain, dir, kind.
 */
function langosh_gettext_sources() {
	$sources = array();

	foreach ( array_unique( array( get_template_directory(), get_stylesheet_directory() ) ) as $dir ) {
		$theme = wp_get_theme( basename( $dir ) );

		$sources[ 'theme:' . basename( $dir ) ] = array(
			'name'   => $theme->get( 'Name' ) . ' (tema)',
			'domain' => $theme->get( 'TextDomain' ) ? $theme->get( 'TextDomain' ) : basename( $dir ),
			'dir'    => $dir,
			'kind'   => 'themes',
		);
	}

	if ( ! function_exists( 'get_plugin_data' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	foreach ( (array) get_option( 'active_plugins' ) as $file ) {
		$folder = dirname( $file );

		if ( '.' === $folder || 'langosh' === $folder || ! is_file( WP_PLUGIN_DIR . '/' . $file ) ) {
			continue;
		}

		$data = get_plugin_data( WP_PLUGIN_DIR . '/' . $file, false, false );

		$sources[ 'plugin:' . $folder ] = array(
			'name'   => $data['Name'],
			'domain' => $data['TextDomain'] ? $data['TextDomain'] : $folder,
			'dir'    => WP_PLUGIN_DIR . '/' . $folder,
			'kind'   => 'plugins',
		);
	}

	return $sources;
}

/**
 * Sources chosen on the screen; themes until something else is chosen.
 */
function langosh_gettext_chosen() {
	$sources = langosh_gettext_sources();
	$chosen  = Langosh::settings();
	$chosen  = isset( $chosen['gettext'] ) ? (array) $chosen['gettext'] : array_keys( array_filter( $sources, fn( $source ) => 'themes' === $source['kind'] ) );

	return array_intersect_key( $sources, array_flip( $chosen ) );
}

/**
 * Value of a PHP string literal as written in the code, or null when it holds variables.
 */
function langosh_php_string( $literal ) {
	$quote = $literal[0];
	$body  = substr( $literal, 1, -1 );

	if ( "'" === $quote ) {
		return strtr(
			$body,
			array(
				'\\\\' => '\\',
				"\\'"  => "'",
			)
		);
	}

	return false === strpos( $body, '$' ) ? stripcslashes( $body ) : null;
}

/**
 * Every translatable text of a domain in the PHP files of a folder.
 *
 * @return array key => text, context, plural (the singular of a plural form), files
 */
function langosh_gettext_scan( $dir, $domain ) {
	// Argument roles: t = text, p = plural, c = context, d = domain, null = anything else.
	$functions = array(
		'__'          => array( 't', 'd' ),
		'_e'          => array( 't', 'd' ),
		'esc_html__'  => array( 't', 'd' ),
		'esc_html_e'  => array( 't', 'd' ),
		'esc_attr__'  => array( 't', 'd' ),
		'esc_attr_e'  => array( 't', 'd' ),
		'_x'          => array( 't', 'c', 'd' ),
		'_ex'         => array( 't', 'c', 'd' ),
		'esc_html_x'  => array( 't', 'c', 'd' ),
		'esc_attr_x'  => array( 't', 'c', 'd' ),
		'_n'          => array( 't', 'p', null, 'd' ),
		'_nx'         => array( 't', 'p', null, 'c', 'd' ),
		'_n_noop'     => array( 't', 'p', 'd' ),
		'_nx_noop'    => array( 't', 'p', 'c', 'd' ),
	);
	$skip      = array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT );
	$found     = array();
	$files     = new RecursiveIteratorIterator(
		new RecursiveCallbackFilterIterator(
			new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
			fn( $file ) => $file->isDir() ? ! in_array( $file->getFilename(), array( 'node_modules', 'vendor', 'tests', '.git' ), true ) : 'php' === $file->getExtension()
		)
	);

	foreach ( $files as $file ) {
		$tokens = token_get_all( (string) file_get_contents( $file->getPathname() ) );
		$count  = count( $tokens );
		$rel    = str_replace( '\\', '/', substr( $file->getPathname(), strlen( $dir ) + 1 ) );

		for ( $i = 0; $i < $count; $i++ ) {
			if ( ! is_array( $tokens[ $i ] ) || T_STRING !== $tokens[ $i ][0] || ! isset( $functions[ $tokens[ $i ][1] ] ) ) {
				continue;
			}

			// A method or a declaration of the same name is not the WordPress function.
			for ( $j = $i - 1; $j >= 0 && is_array( $tokens[ $j ] ) && in_array( $tokens[ $j ][0], $skip, true ); $j-- );
			if ( $j >= 0 && is_array( $tokens[ $j ] ) && in_array( $tokens[ $j ][0], array( T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION ), true ) ) {
				continue;
			}

			for ( $j = $i + 1; $j < $count && is_array( $tokens[ $j ] ) && in_array( $tokens[ $j ][0], $skip, true ); $j++ );
			if ( $j >= $count || '(' !== $tokens[ $j ] ) {
				continue;
			}

			// Arguments: the value of each one that is a single string literal, false otherwise.
			$args    = array();
			$current = null;
			$depth   = 0;

			for ( $j++; $j < $count; $j++ ) {
				$token = $tokens[ $j ];

				if ( is_array( $token ) ) {
					if ( in_array( $token[0], $skip, true ) ) {
						continue;
					}
					$current = 0 === $depth && null === $current && T_CONSTANT_ENCAPSED_STRING === $token[0] ? langosh_php_string( $token[1] ) : false;
					continue;
				}
				if ( in_array( $token, array( '(', '[', '{' ), true ) ) {
					++$depth;
					$current = false;
				} elseif ( in_array( $token, array( ')', ']', '}' ), true ) ) {
					if ( 0 === $depth-- ) {
						$args[] = $current;
						break;
					}
				} elseif ( ',' === $token && 0 === $depth ) {
					$args[]  = $current;
					$current = null;
				} elseif ( 0 === $depth ) {
					$current = false;
				}
			}

			$call = array();
			foreach ( $functions[ $tokens[ $i ][1] ] as $n => $role ) {
				if ( $role ) {
					$call[ $role ] = isset( $args[ $n ] ) ? $args[ $n ] : false;
				}
			}

			if ( ! is_string( $call['t'] ) || '' === $call['t'] || $domain !== $call['d'] || ( isset( $call['c'] ) && ! is_string( $call['c'] ) ) ) {
				continue;
			}

			$context = isset( $call['c'] ) ? $call['c'] : '';
			$key     = Langosh_Gettext::key( $call['t'], $context );
			$forms   = array( $key => $call['t'] );

			if ( isset( $call['p'] ) && is_string( $call['p'] ) ) {
				$forms[ $key . "\x00n" ] = $call['p'];
			}

			foreach ( $forms as $form => $text ) {
				if ( ! isset( $found[ $form ] ) ) {
					$found[ $form ] = array(
						'text'    => $text,
						'context' => $context,
						'plural'  => $form !== $key ? $key : '',
						'files'   => array(),
					);
				}
				$found[ $form ]['files'][ $rel ] = true;
			}
		}
	}

	return $found;
}

/**
 * Translations of a domain in a locale from its .mo (or .l10n.php) file: key => text,
 * plural forms under "key\x00n".
 */
function langosh_gettext_file( $source, $locale ) {
	$domain = $source['domain'];
	$paths  = 'themes' === $source['kind']
		? array( $source['dir'] . '/languages/' . $locale, WP_LANG_DIR . '/themes/' . $domain . '-' . $locale )
		: array( WP_LANG_DIR . '/plugins/' . $domain . '-' . $locale, $source['dir'] . '/languages/' . $domain . '-' . $locale, $source['dir'] . '/lang/' . $domain . '-' . $locale );
	$texts  = array();

	foreach ( $paths as $path ) {
		if ( is_file( $path . '.l10n.php' ) ) {
			$data = include $path . '.l10n.php';

			foreach ( isset( $data['messages'] ) ? (array) $data['messages'] : array() as $key => $value ) {
				$forms         = explode( "\0", (string) $value );
				$key           = explode( "\0", (string) $key )[0];
				$texts[ $key ] = $forms[0];
				if ( isset( $forms[1] ) ) {
					$texts[ $key . "\x00n" ] = $forms[1];
				}
			}
			return $texts;
		}

		if ( is_file( $path . '.mo' ) ) {
			require_once ABSPATH . WPINC . '/pomo/mo.php';

			$mo = new MO();
			$mo->import_from_file( $path . '.mo' );

			foreach ( $mo->entries as $key => $entry ) {
				$key           = explode( "\0", (string) $key )[0];
				$texts[ $key ] = isset( $entry->translations[0] ) ? $entry->translations[0] : '';
				if ( isset( $entry->translations[1] ) ) {
					$texts[ $key . "\x00n" ] = $entry->translations[1];
				}
			}
			return $texts;
		}
	}

	return $texts;
}

/**
 * What each language shows now for every text of a source: language => key => text.
 */
function langosh_gettext_current( $source, $found ) {
	$stored = Langosh_Gettext::all();
	$shown  = array();

	foreach ( Langosh::languages() as $code => $language ) {
		$file = $code === Langosh::default_lang() ? array() : langosh_gettext_file( $source, $language['locale'] );

		foreach ( $found as $key => $entry ) {
			if ( isset( $stored[ $code ][ $source['domain'] ][ $key ] ) ) {
				$shown[ $code ][ $key ] = $stored[ $code ][ $source['domain'] ][ $key ];
			} elseif ( $code === Langosh::default_lang() ) {
				$shown[ $code ][ $key ] = $entry['text'];
			} else {
				$shown[ $code ][ $key ] = isset( $file[ $key ] ) ? $file[ $key ] : '';
			}
		}
	}

	return $shown;
}

function langosh_gettext_field( $key ) {
	return substr( md5( $key ), 0, 12 );
}

/**
 * Stores the fields that differ from the code or the .mo file; a field set back to that
 * text, or emptied, drops what was stored.
 */
function langosh_gettext_save( $source_id, $values ) {
	$sources = langosh_gettext_chosen();

	if ( ! isset( $sources[ $source_id ] ) ) {
		return;
	}

	$source = $sources[ $source_id ];
	$domain = $source['domain'];
	$found  = langosh_gettext_scan( $source['dir'], $domain );
	$keys   = array();
	$all    = Langosh_Gettext::all();

	foreach ( array_keys( $found ) as $key ) {
		$keys[ langosh_gettext_field( $key ) ] = $key;
	}

	foreach ( Langosh::languages() as $code => $language ) {
		if ( empty( $values[ $code ] ) ) {
			continue;
		}

		$file = $code === Langosh::default_lang() ? array() : langosh_gettext_file( $source, $language['locale'] );

		foreach ( (array) $values[ $code ] as $field => $value ) {
			if ( ! isset( $keys[ $field ] ) ) {
				continue;
			}

			$key   = $keys[ $field ];
			$value = trim( current_user_can( 'unfiltered_html' ) ? (string) $value : wp_kses_post( (string) $value ) );
			$plain = $code === Langosh::default_lang() ? $found[ $key ]['text'] : ( isset( $file[ $key ] ) ? $file[ $key ] : '' );

			if ( '' === $value || $value === $plain ) {
				unset( $all[ $code ][ $domain ][ $key ] );
			} else {
				$all[ $code ][ $domain ][ $key ] = $value;
			}
		}
	}

	foreach ( $all as $code => $domains ) {
		$all[ $code ] = array_filter( $domains );
	}

	Langosh_Gettext::save( array_filter( $all ) );
}

function langosh_tab_teme() {
	$sources = langosh_gettext_sources();
	$chosen  = langosh_gettext_chosen();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$id = isset( $_GET['izvor'] ) ? sanitize_text_field( wp_unslash( $_GET['izvor'] ) ) : (string) key( $chosen );

	echo '<p>Svi tekstovi koje tema i odabrani dodaci ispisuju funkcijama <code>__()</code>, <code>esc_html_e()</code>, <code>_x()</code>, <code>_n()</code>… – gumbi, natpisi, poruke obrazaca. Polja pokazuju tekst koji se sada prikazuje: u zadanom jeziku onaj iz koda, u ostalima prijevod iz <code>.mo</code> datoteke. Promijenjeni tekst ima prednost; vraćen na izvorni ili obrisan, ponovno dolazi iz koda ili datoteke.</p>';

	if ( $chosen ) {
		echo '<p>';
		foreach ( $chosen as $source_id => $source ) {
			printf( '<a class="button%s" href="%s">%s</a> ', $source_id === $id ? ' button-primary' : '', esc_url( admin_url( 'options-general.php?page=langosh&tab=teme&izvor=' . rawurlencode( $source_id ) ) ), esc_html( $source['name'] ) );
		}
		echo '</p>';
	}

	if ( isset( $chosen[ $id ] ) ) {
		$source    = $chosen[ $id ];
		$found     = langosh_gettext_scan( $source['dir'], $source['domain'] );
		$shown     = langosh_gettext_current( $source, $found );
		$stored    = Langosh_Gettext::all();
		$languages = Langosh::languages();
		$files     = array();

		foreach ( $found as $entry ) {
			$files += $entry['files'];
		}
		ksort( $files );

		echo '<input type="hidden" name="izvor" value="' . esc_attr( $id ) . '">';
		echo '<p><input type="search" id="langosh-find" class="regular-text" placeholder="Traži tekst…"> <select id="langosh-file"><option value="">Sve datoteke</option>';
		foreach ( array_keys( $files ) as $file ) {
			echo '<option>' . esc_html( $file ) . '</option>';
		}
		echo '</select> <label><input type="checkbox" id="langosh-edited"> samo promijenjeni</label> <span class="description">' . esc_html( sprintf( 'Tekstova: %d · domena %s', count( $found ), $source['domain'] ) ) . '</span></p>';

		echo '<table class="widefat striped" id="langosh-texts"><thead><tr>';
		foreach ( $languages as $language ) {
			echo '<th>' . esc_html( $language['name'] ) . '</th>';
		}
		echo '</tr></thead><tbody>';

		foreach ( $found as $key => $entry ) {
			$field  = langosh_gettext_field( $key );
			$long   = strlen( $entry['text'] ) > 70 || false !== strpos( $entry['text'], "\n" );
			$edited = false;
			$cells  = '';

			foreach ( $languages as $code => $language ) {
				$name    = 'gt[' . $code . '][' . $field . ']';
				$value   = isset( $shown[ $code ][ $key ] ) ? $shown[ $code ][ $key ] : '';
				$mine    = isset( $stored[ $code ][ $source['domain'] ][ $key ] );
				$edited  = $edited || $mine;
				$cells  .= '<td>' . ( $long
					? '<textarea name="' . esc_attr( $name ) . '" rows="3" style="width:100%">' . esc_textarea( $value ) . '</textarea>'
					: '<input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" style="width:100%">' );
				$cells  .= $mine ? '<span class="description">promijenjeno</span>' : '';
				$cells  .= '</td>';
			}

			$note = array( implode( ', ', array_keys( $entry['files'] ) ) );
			if ( $entry['context'] ) {
				array_unshift( $note, 'kontekst: ' . $entry['context'] );
			}
			if ( $entry['plural'] ) {
				array_unshift( $note, 'množina' );
			}

			printf(
				'<tr data-files="%s"%s>%s</tr><tr class="langosh-src" data-files="%1$s"%2$s><td colspan="%d" style="padding-top:0;border-top:0"><span class="description">%s</span></td></tr>',
				esc_attr( '|' . implode( '|', array_keys( $entry['files'] ) ) . '|' ),
				$edited ? ' data-edited="1"' : '',
				$cells, // phpcs:ignore WordPress.Security.EscapeOutput
				count( $languages ),
				esc_html( implode( ' · ', $note ) )
			);
		}

		echo '</tbody></table>';
		submit_button( 'Spremi tekstove' );
	}

	echo '<h2>Izvori tekstova</h2><p>Tema i dodaci čiji se tekstovi uređuju ovdje. Veliki dodaci (WooCommerce, ACF) imaju tisuće tekstova – uključiti samo one čiji se tekstovi vide na stranici.</p><fieldset>';
	foreach ( $sources as $source_id => $source ) {
		printf( '<label style="display:block;margin:.3em 0"><input type="checkbox" name="sources[]" value="%s"%s> %s <code>%s</code></label>', esc_attr( $source_id ), checked( isset( $chosen[ $source_id ] ), true, false ), esc_html( $source['name'] ), esc_html( $source['domain'] ) );
	}
	echo '</fieldset><input type="hidden" name="sources_sent" value="1">';
	submit_button( 'Spremi izvore', 'secondary', 'save_sources' );

	?>
	<script>
	( function () {
		var table = document.getElementById( 'langosh-texts' );
		if ( ! table ) {
			return;
		}
		var find = document.getElementById( 'langosh-find' ), file = document.getElementById( 'langosh-file' ), edited = document.getElementById( 'langosh-edited' );
		function filter() {
			var q = find.value.toLowerCase(), f = file.value, rows = table.tBodies[0].rows;
			for ( var i = 0; i < rows.length; i += 2 ) {
				var text = '', fields = rows[ i ].querySelectorAll( 'input, textarea' );
				for ( var j = 0; j < fields.length; j++ ) {
					text += fields[ j ].value.toLowerCase() + ' ';
				}
				var show = ( ! q || -1 !== text.indexOf( q ) ) && ( ! f || -1 !== rows[ i ].dataset.files.indexOf( '|' + f + '|' ) ) && ( ! edited.checked || rows[ i ].dataset.edited );
				rows[ i ].style.display = rows[ i + 1 ].style.display = show ? '' : 'none';
			}
		}
		find.addEventListener( 'input', filter );
		file.addEventListener( 'change', filter );
		edited.addEventListener( 'change', filter );
		find.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault();
			}
		} );
		// Only changed fields are sent, so a long list stays under PHP's max_input_vars.
		table.closest( 'form' ).addEventListener( 'submit', function () {
			var fields = table.querySelectorAll( 'input, textarea' );
			for ( var i = 0; i < fields.length; i++ ) {
				if ( fields[ i ].value === fields[ i ].defaultValue ) {
					fields[ i ].disabled = true;
				}
			}
		} );
	} () );
	</script>
	<?php
}
