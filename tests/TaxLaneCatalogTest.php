<?php

use PHPUnit\Framework\TestCase;

final class TaxLaneCatalogTest extends TestCase {

	protected function setUp(): void {
		taxlane_wp_test_reset();
	}

	public function test_get_cached_defaults_to_empty_catalog_when_never_fetched(): void {
		$cached = TaxLane_Catalog::get_cached();

		self::assertSame( array(), $cached['calculators'] );
		self::assertNull( $cached['updatedAt'] );
		self::assertNull( $cached['fetchedAt'] );
	}

	public function test_find_returns_null_when_catalog_is_empty(): void {
		self::assertNull( TaxLane_Catalog::find( 'paye' ) );
	}

	public function test_refresh_success_populates_cache_and_find_locates_entries(): void {
		$GLOBALS['taxlane_wp_test']['http_response'] = array(
			'response' => array( 'code' => 200 ),
			'body'      => json_encode(
				array(
					'updatedAt'   => '2026-10-06',
					'calculators' => array(
						array( 'id' => 'paye', 'path' => '/calculator/paye', 'title' => 'Nigeria PAYE Calculator 2026 — TaxLane' ),
						array( 'id' => 'lagos-land-use-charge', 'path' => '/calculator/lagos-land-use-charge', 'title' => 'Lagos Land Use Charge — TaxLane' ),
					),
				)
			),
		);

		$result = TaxLane_Catalog::refresh();

		self::assertTrue( $result );

		$paye = TaxLane_Catalog::find( 'paye' );
		self::assertNotNull( $paye );
		self::assertSame( '/calculator/paye', $paye['path'] );

		$luc = TaxLane_Catalog::find( 'lagos-land-use-charge' );
		self::assertNotNull( $luc );
		self::assertSame( 'Lagos Land Use Charge — TaxLane', $luc['title'] );

		self::assertSame( '2026-10-06', TaxLane_Catalog::get_cached()['updatedAt'] );
	}

	public function test_refresh_network_error_leaves_existing_cache_untouched(): void {
		$GLOBALS['taxlane_wp_test']['options']['taxlane_calculators_catalog'] = array(
			'calculators' => array( array( 'id' => 'paye', 'path' => '/calculator/paye', 'title' => 'Cached PAYE' ) ),
			'updatedAt'   => '2026-01-01',
			'fetchedAt'   => 1,
		);
		$GLOBALS['taxlane_wp_test']['http_response'] = new WP_Error( 'http_request_failed', 'Could not resolve host' );

		$result = TaxLane_Catalog::refresh();

		self::assertInstanceOf( WP_Error::class, $result );
		self::assertSame( 'Cached PAYE', TaxLane_Catalog::find( 'paye' )['title'] );
	}

	public function test_refresh_non_200_response_leaves_existing_cache_untouched(): void {
		$GLOBALS['taxlane_wp_test']['options']['taxlane_calculators_catalog'] = array(
			'calculators' => array( array( 'id' => 'paye', 'path' => '/calculator/paye', 'title' => 'Cached PAYE' ) ),
			'updatedAt'   => '2026-01-01',
			'fetchedAt'   => 1,
		);
		$GLOBALS['taxlane_wp_test']['http_response'] = array(
			'response' => array( 'code' => 500 ),
			'body'      => '',
		);

		$result = TaxLane_Catalog::refresh();

		self::assertInstanceOf( WP_Error::class, $result );
		self::assertNotNull( TaxLane_Catalog::find( 'paye' ) );
	}

	public function test_refresh_rejects_unexpected_shape_and_leaves_cache_untouched(): void {
		$GLOBALS['taxlane_wp_test']['options']['taxlane_calculators_catalog'] = array(
			'calculators' => array( array( 'id' => 'paye', 'path' => '/calculator/paye', 'title' => 'Cached PAYE' ) ),
			'updatedAt'   => '2026-01-01',
			'fetchedAt'   => 1,
		);
		$GLOBALS['taxlane_wp_test']['http_response'] = array(
			'response' => array( 'code' => 200 ),
			'body'      => json_encode( array( 'calculators' => array( array( 'id' => 'paye' ) ) ) ), // missing path/title
		);

		$result = TaxLane_Catalog::refresh();

		self::assertInstanceOf( WP_Error::class, $result );
		self::assertSame( 'Cached PAYE', TaxLane_Catalog::find( 'paye' )['title'] );
	}

	// tax-lane#2836 -- the catalog's new `locales` field.
	public function test_refresh_accepts_an_entry_with_a_locales_field(): void {
		$GLOBALS['taxlane_wp_test']['http_response'] = array(
			'response' => array( 'code' => 200 ),
			'body'      => json_encode(
				array(
					'updatedAt'   => '2026-10-10',
					'calculators' => array(
						array(
							'id'      => 'paye',
							'path'    => '/calculator/paye',
							'title'   => 'Nigeria PAYE Calculator 2026 — TaxLane',
							'locales' => array( 'en', 'pcm', 'ha', 'yo', 'ig' ),
						),
					),
				)
			),
		);

		$result = TaxLane_Catalog::refresh();

		self::assertTrue( $result );
		self::assertSame( array( 'en', 'pcm', 'ha', 'yo', 'ig' ), TaxLane_Catalog::find( 'paye' )['locales'] );
	}

	public function test_refresh_rejects_a_non_array_locales_field(): void {
		$GLOBALS['taxlane_wp_test']['http_response'] = array(
			'response' => array( 'code' => 200 ),
			'body'      => json_encode(
				array(
					'updatedAt'   => '2026-10-10',
					'calculators' => array(
						array( 'id' => 'paye', 'path' => '/calculator/paye', 'title' => 'PAYE', 'locales' => 'en' ),
					),
				)
			),
		);

		$result = TaxLane_Catalog::refresh();

		self::assertInstanceOf( WP_Error::class, $result );
	}

	public function test_refresh_accepts_an_entry_with_no_locales_field_at_all(): void {
		$GLOBALS['taxlane_wp_test']['http_response'] = array(
			'response' => array( 'code' => 200 ),
			'body'      => json_encode(
				array(
					'updatedAt'   => '2026-10-10',
					'calculators' => array(
						array( 'id' => 'paye', 'path' => '/calculator/paye', 'title' => 'PAYE' ),
					),
				)
			),
		);

		$result = TaxLane_Catalog::refresh();

		self::assertTrue( $result );
		self::assertArrayNotHasKey( 'locales', TaxLane_Catalog::find( 'paye' ) );
	}
}
