<?php

$root   = dirname( __DIR__ );
$plugin = file_get_contents( $root . '/oilpriceapi-widget.php' );
$readme = file_get_contents( $root . '/readme.txt' );
$block  = file_get_contents( $root . '/blocks/oil-price-widget/block.json' );

preg_match( '/^ \* Version: ([0-9.]+)$/m', $plugin, $plugin_version );
preg_match( '/^Stable tag: ([0-9.]+)$/m', $readme, $stable_tag );
preg_match( '/^ \* Text Domain: ([a-z0-9-]+)$/m', $plugin, $text_domain );

if ( empty( $plugin_version[1] ) || empty( $stable_tag[1] ) || $plugin_version[1] !== $stable_tag[1] ) {
    throw new RuntimeException( 'Plugin header and stable tag must match.' );
}

if ( empty( $text_domain[1] ) || 'oilpriceapi-widgets' !== $text_domain[1] ) {
    throw new RuntimeException( 'Text domain must match the approved WordPress.org slug.' );
}

$active_files = array(
    'oilpriceapi-widget.php',
    'admin/class-settings.php',
    'includes/class-shortcodes.php',
    'blocks/oil-price-widget/block.json',
    'blocks/oil-price-widget/index.js',
);

if ( false !== strpos( $plugin, 'page=oilpriceapi-widget\'' ) || false !== strpos( file_get_contents( $root . '/admin/class-settings.php' ), 'settings_page_oilpriceapi-widget\'' ) ) {
    throw new RuntimeException( 'Admin page links and hooks must use the approved plural slug.' );
}

$forbidden = array(
    '/\b(BRENT|WTI|NATGAS)\b/i'                      => 'encumbered or retired commodity selector',
    '/wp_(register|enqueue)_script\s*\(/'             => 'remote executable script loading',
    '#api\.oilpriceapi\.com/v1/prices/widget#i'       => 'legacy unscoped widget endpoint',
    '/data-commodities|\bcommodities\b/i'             => 'legacy commodity attribute',
    '/\b(real[- ]time|live)\s+(oil|diesel|fuel|price)/i' => 'unsupported freshness claim',
);

foreach ( $active_files as $relative ) {
    $contents = file_get_contents( $root . '/' . $relative );
    foreach ( $forbidden as $pattern => $description ) {
        if ( preg_match( $pattern, $contents ) ) {
            throw new RuntimeException( $relative . ' contains ' . $description . '.' );
        }
    }
}

$block_data = json_decode( $block, true, 512, JSON_THROW_ON_ERROR );

if ( $plugin_version[1] !== $block_data['version'] ) {
    throw new RuntimeException( 'Block version must match the plugin header.' );
}

if ( preg_match( '/^ \* Tested up to:/m', $plugin ) ) {
    throw new RuntimeException( 'Tested up to must be declared only in readme.txt.' );
}

// Every wp.* package the editor script reads must be a declared dependency, or
// WordPress loads the script before that global exists and the block never registers.
if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', $root . '/' );
}
if ( ! defined( 'OILPRICEAPI_WIDGET_VERSION' ) ) {
    define( 'OILPRICEAPI_WIDGET_VERSION', $plugin_version[1] );
}
$asset_file = $root . '/blocks/oil-price-widget/index.asset.php';
$asset      = is_file( $asset_file ) ? require $asset_file : array( 'dependencies' => array() );
preg_match_all( '/\bwp\.([a-zA-Z0-9]+)/', file_get_contents( $root . '/blocks/oil-price-widget/index.js' ), $globals_used );
foreach ( array_unique( $globals_used[1] ) as $package ) {
    $handle = 'wp-' . strtolower( preg_replace( '/([A-Z])/', '-$1', $package ) );
    if ( ! in_array( $handle, $asset['dependencies'], true ) ) {
        throw new RuntimeException( 'Editor script dependency is not declared: ' . $handle );
    }
}

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS )
);
foreach ( $iterator as $file ) {
    $path = $file->getPathname();
    if ( false !== strpos( $path, DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR ) || $file->getSize() > 1000000 ) {
        continue;
    }
    $contents = file_get_contents( $path );
    if ( false !== $contents && preg_match( '/\boil_[A-Za-z0-9_-]{24,}\b/', $contents ) ) {
        throw new RuntimeException( 'Potential OilPriceAPI credential in ' . substr( $path, strlen( $root ) + 1 ) );
    }
}

echo "PASS: version/text-domain sync, block JSON, active-surface claims, and credential scan\n";
