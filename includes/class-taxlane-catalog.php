<?php
/**
 * Fetches and caches the embeddable-calculators.json catalog (tax-lane#2705,
 * https://taxlane.ng/embeddable-calculators.json) that drives the
 * shortcode's `type` validation and the settings page's calculator list.
 *
 * TaxLane_Shortcode::render() only ever calls get_cached()/find() -- it
 * never makes a network request at page-render time, so a visitor's page
 * load can't be slowed down or broken by taxlane.ng being slow or
 * unreachable (per the spec's "already-placed shortcodes keep rendering
 * ... regardless of live catalog fetch state"). The cache is populated by
 * refresh(), called only from plugin activation, the daily WP-Cron event
 * it schedules, and the settings page's "Refresh calculator list" button.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TaxLane_Catalog {

	const ENDPOINT_URL = 'https://taxlane.ng/embeddable-calculators.json';
	const CACHE_OPTION = 'taxlane_calculators_catalog';
	const CRON_HOOK     = 'taxlane_calculators_daily_refresh';

	/**
	 * The last successfully fetched catalog. Never touches the network --
	 * safe to call on every front-end page load. Defaults to an empty
	 * catalog (not an error) when nothing has ever been fetched
	 * successfully yet, e.g. right after activation before the first
	 * fetch completes.
	 *
	 * @return array{calculators: array<int, array{id: string, path: string, title: string, locales?: array<int, string>}>, updatedAt: ?string, fetchedAt: ?int}
	 */
	public static function get_cached() {
		$cached = get_option( self::CACHE_OPTION, array() );

		if ( ! is_array( $cached ) || empty( $cached['calculators'] ) || ! is_array( $cached['calculators'] ) ) {
			return array(
				'calculators' => array(),
				'updatedAt'   => null,
				'fetchedAt'   => null,
			);
		}

		return array(
			'calculators' => $cached['calculators'],
			'updatedAt'   => isset( $cached['updatedAt'] ) ? $cached['updatedAt'] : null,
			'fetchedAt'   => isset( $cached['fetchedAt'] ) ? $cached['fetchedAt'] : null,
		);
	}

	/**
	 * Looks up a single calculator by the shortcode's `type` id.
	 *
	 * @param string $id
	 * @return array{id: string, path: string, title: string, locales?: array<int, string>}|null
	 */
	public static function find( $id ) {
		if ( '' === $id ) {
			return null;
		}

		foreach ( self::get_cached()['calculators'] as $calculator ) {
			if ( isset( $calculator['id'] ) && $calculator['id'] === $id ) {
				return $calculator;
			}
		}

		return null;
	}

	/**
	 * Fetches a fresh catalog from taxlane.ng and, only on success,
	 * overwrites the cache. On any failure (network error, non-200, or an
	 * unexpected JSON shape) the existing cache is left completely
	 * untouched, so the settings page and already-placed shortcodes both
	 * keep serving the last known-good list.
	 *
	 * @return true|WP_Error
	 */
	public static function refresh() {
		$response = wp_remote_get(
			self::ENDPOINT_URL,
			array(
				'timeout' => 10,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return new WP_Error(
				'taxlane_catalog_http_error',
				/* translators: %d: the HTTP status code the catalog endpoint returned. */
				sprintf( __( 'TaxLane catalog endpoint returned HTTP %d.', 'taxlane-calculators' ), $code )
			);
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! self::is_valid_catalog( $data ) ) {
			return new WP_Error(
				'taxlane_catalog_invalid_shape',
				__( 'TaxLane catalog endpoint returned an unexpected response shape.', 'taxlane-calculators' )
			);
		}

		update_option(
			self::CACHE_OPTION,
			array(
				'calculators' => $data['calculators'],
				'updatedAt'   => $data['updatedAt'],
				'fetchedAt'   => time(),
			),
			false
		);

		return true;
	}

	/**
	 * @param mixed $data
	 * @return bool
	 */
	private static function is_valid_catalog( $data ) {
		if ( ! is_array( $data ) || ! isset( $data['calculators'] ) || ! is_array( $data['calculators'] ) ) {
			return false;
		}

		foreach ( $data['calculators'] as $entry ) {
			if ( ! is_array( $entry )
				|| ! isset( $entry['id'], $entry['path'], $entry['title'] )
				|| ! is_string( $entry['id'] )
				|| ! is_string( $entry['path'] )
				|| ! is_string( $entry['title'] )
			) {
				return false;
			}

			// `locales` is optional (tax-lane#2836) -- an older catalog
			// fetched before this field existed is still a valid catalog,
			// just one `TaxLane_Shortcode` treats as English-only (see
			// resolve_locale_path()'s fallback). When present, every entry
			// must be a string.
			if ( isset( $entry['locales'] ) ) {
				if ( ! is_array( $entry['locales'] ) ) {
					return false;
				}
				foreach ( $entry['locales'] as $locale ) {
					if ( ! is_string( $locale ) ) {
						return false;
					}
				}
			}
		}

		return true;
	}
}
