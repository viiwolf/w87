<?php
/**
 * W87 Kit: shared settings framework and admin design system for W87 products.
 *
 * Source of record: packages/w87-kit in the W87 repository. Each product
 * carries its own copy, made by tools/kit.sh, with the namespace W87\Lumi\Kit
 * renamed to W87\<Product>\Kit and the text domain set to the product's. So
 * two products can ship different Kit versions on one site without touching
 * each other, and no product ever needs another plugin installed.
 *
 * @package W87\Lumi\Kit
 */

namespace W87\Lumi\Kit;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.1.0';

require_once __DIR__ . '/src/Settings.php';
require_once __DIR__ . '/src/Admin/Assets.php';
require_once __DIR__ . '/src/Admin/PageSearch.php';
require_once __DIR__ . '/src/Admin/Ui.php';
