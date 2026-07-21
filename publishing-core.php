<?php
/**
 * Plugin Name: RAPHA Publishing Core
 * Plugin URI:  https://rapha-publishing.com
 * Description: Framework et noyau métier pour la plateforme d'édition RAPHA Publishing Suite.
 * Version:     1.0.0-alpha
 * Author:      RAPHA Publishing Suite
 * Author URI:  https://rapha-publishing.com
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: rapha-publishing
 * Domain Path: /resources/languages
 */

if (!defined('ABSPATH')) {
    exit;
}

// === DÉFINIR LES CONSTANTES D'ABORD ===
define('RAPHA_PUBLISHING_PATH', plugin_dir_path(__FILE__));
define('RAPHA_PUBLISHING_URL', plugin_dir_url(__FILE__));
define('RAPHA_PUBLISHING_VERSION', '1.0.0-alpha');

// === CHARGER L'AUTOLOADER ===
require_once RAPHA_PUBLISHING_PATH . 'src/Support/Autoloader.php';

// === DÉMARRER LE PLUGIN ===
require_once RAPHA_PUBLISHING_PATH . 'bootstrap.php';