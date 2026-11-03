<?php
/**
 * Texts of the theme and plugins written with __(), _e(), esc_html__(), _x(), _n()…
 * edited on Postavke → Langosh → Tekstovi teme, in every language including the default
 * one, so no text on the site needs a code change.
 *
 * A text edited there wins over the .mo file of its language; a text left as it is keeps
 * coming from the .mo file (or the code, in the default language). Only the edited texts
 * are stored, in one autoloaded option: language => text domain => key => text, where a
 * key is the source text, "context\x04text" for _x(), and "…\x00n" for the plural of _n().
 */

defined( 'ABSPATH' ) || exit;

final class Langosh_Gettext {

	private static $texts = null;

	/**
	 * @return array language => domain => key => text
	 */
	public static function all() {
		if ( null === self::$texts ) {
			$all         = get_option( 'langosh_gettext' );
			self::$texts = is_array( $all ) ? $all : array();
		}

		return self::$texts;
	}

	public static function save( $all ) {
		self::$texts = null;
		update_option( 'langosh_gettext', $all, true );
	}

	/**
	 * Hooks only the domains that have an edited text, through the per-domain filters, so
	 * every other text of WordPress is translated without passing through Langosh.
	 */
	public static function init() {
		$domains = array();

		foreach ( self::all() as $texts ) {
			$domains += (array) $texts;
		}

		foreach ( array_keys( $domains ) as $domain ) {
			add_filter( 'gettext_' . $domain, array( __CLASS__, 'gettext' ), 20, 3 );
			add_filter( 'gettext_with_context_' . $domain, array( __CLASS__, 'gettext_with_context' ), 20, 4 );
			add_filter( 'ngettext_' . $domain, array( __CLASS__, 'ngettext' ), 20, 5 );
			add_filter( 'ngettext_with_context_' . $domain, array( __CLASS__, 'ngettext_with_context' ), 20, 6 );
		}
	}

	public static function key( $text, $context = '' ) {
		return '' === (string) $context ? (string) $text : $context . "\x04" . $text;
	}

	/**
	 * Edited text of a key in the language of the page, or null. Admin screens keep the
	 * texts of their own language.
	 */
	private static function find( $domain, $key ) {
		if ( ! Langosh::$front ) {
			return null;
		}

		$all  = self::all();
		$lang = Langosh::current();

		return isset( $all[ $lang ][ $domain ][ $key ] ) && '' !== (string) $all[ $lang ][ $domain ][ $key ] ? $all[ $lang ][ $domain ][ $key ] : null;
	}

	public static function gettext( $translation, $text, $domain ) {
		$found = self::find( $domain, $text );
		return null === $found ? $translation : $found;
	}

	public static function gettext_with_context( $translation, $text, $context, $domain ) {
		$found = self::find( $domain, self::key( $text, $context ) );
		return null === $found ? $translation : $found;
	}

	public static function ngettext( $translation, $single, $plural, $number, $domain ) {
		return self::ngettext_with_context( $translation, $single, $plural, $number, '', $domain );
	}

	public static function ngettext_with_context( $translation, $single, $plural, $number, $context, $domain ) {
		$key   = self::key( $single, $context );
		$found = self::find( $domain, 1 === (int) $number ? $key : $key . "\x00n" );
		return null === $found ? $translation : $found;
	}
}

