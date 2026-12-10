<?php
/**
 * Plugin Name:       W87 Viza
 * Plugin URI:        https://core.wolf1987.com/platform/
 * Description:       The W87 visual builder. Build pages live on the page with sections, columns and W87 elements; layouts are stored as [w87_*] shortcodes in the page content. Drafts save as you work and only Publish changes the live page. The W87 blocks from Viza 0.1 keep working in the block editor.
 * Version:           0.5.2
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Wolf 1987
 * Author URI:        https://wolf1987.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       w87-viza
 * W87 Product:       viza
 *
 * @package W87Viza
 */

defined( 'ABSPATH' ) || exit;

define( 'W87_VIZA_VERSION', '0.5.2' );
define( 'W87_VIZA_FILE', __FILE__ );
define( 'W87_VIZA_URL', plugin_dir_url( __FILE__ ) );
define( 'W87_VIZA_DIR', plugin_dir_path( __FILE__ ) );

require_once W87_VIZA_DIR . 'includes/class-w87-viza-format.php';
require_once W87_VIZA_DIR . 'includes/class-w87-viza-icons.php';
require_once W87_VIZA_DIR . 'includes/class-w87-viza-elements.php';
require_once W87_VIZA_DIR . 'includes/class-w87-viza-layouts.php';
require_once W87_VIZA_DIR . 'includes/class-w87-viza-form.php';
require_once W87_VIZA_DIR . 'includes/class-w87-viza-front.php';
require_once W87_VIZA_DIR . 'includes/class-w87-viza-builder.php';
require_once W87_VIZA_DIR . 'includes/class-w87-viza-blocks.php';

W87_Viza_Blocks::hooks();
W87_Viza_Form::hooks();
W87_Viza_Front::hooks();
W87_Viza_Builder::hooks();
add_action( 'init', array( 'W87_Viza_Elements', 'shortcodes' ) );
