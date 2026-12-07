<?php

define( 'ABSPATH', __DIR__ . '/' );
define( 'TAXLANE_CALCULATORS_VERSION', '1.0.0-test' );
define( 'TAXLANE_CALCULATORS_URL', 'http://example.test/wp-content/plugins/taxlane-calculators/' );

require_once __DIR__ . '/wp-stubs.php';

require_once dirname( __DIR__ ) . '/includes/class-taxlane-catalog.php';
require_once dirname( __DIR__ ) . '/includes/class-taxlane-multilingual.php';
require_once dirname( __DIR__ ) . '/includes/class-taxlane-shortcode.php';
require_once dirname( __DIR__ ) . '/includes/template-tags.php';
require_once dirname( __DIR__ ) . '/includes/class-taxlane-settings-page.php';
require_once dirname( __DIR__ ) . '/includes/class-taxlane-block.php';
require_once dirname( __DIR__ ) . '/includes/class-taxlane-block-patterns.php';
require_once dirname( __DIR__ ) . '/includes/class-taxlane-embed-handler.php';
