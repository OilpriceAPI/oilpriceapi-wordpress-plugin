<?php
/**
 * Editor script dependencies. Without this file WordPress loads index.js
 * before the wp.* globals it reads, and the block never registers.
 *
 * @package OilPriceAPI_Widget
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'dependencies' => array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
    'version'      => OILPRICEAPI_WIDGET_VERSION,
);
