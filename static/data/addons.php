<?php

if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

/**
 * Returns the list of addons plugins.
 *
 * ID of the addon is a slug for Addon page on https://stateless.ci/addons/
 */

return [

  'buddyboss' => [
    'title'           => 'BuddyBoss Platform',
    'plugin_files'    => ['buddyboss-platform/bp-loader.php'],
    'addon_file'      => 'wp-stateless-buddyboss-platform-addon/wp-stateless-buddyboss-addon.php',
    'icon'            => '',
    'repo'            => 'udx/wp-stateless-buddyboss-addon',
    'wp'              => 'https://wordpress.org/plugins/wp-stateless-buddyboss-platform-addon/',
    'hubspot_id'      => '151481399845',
  ],

  'elementor' => [
    'title'           => 'Elementor Website Builder',
    'plugin_files'    => ['elementor/elementor.php'],
    'addon_file'      => 'wp-stateless-elementor-website-builder-addon/wp-stateless-elementor-addon.php',
    'icon'            => '',
    'repo'            => 'udx/wp-stateless-elementor-website-builder-addon',
    'wp'              => 'https://wordpress.org/plugins/wp-stateless-elementor-website-builder-addon/',
    'hubspot_id'      => '151481399819',
  ],

  'woocommerce' => [
    'title'           => 'WooCommerce',
    'plugin_files'    => ['woocommerce/woocommerce.php'],
    'addon_file'      => 'wp-stateless-woocommerce-addon/wp-stateless-woocommerce-addon.php',
    'icon'            => '',
    'repo'            => 'udx/wp-stateless-woocommerce-addon',
    'wp'              => 'https://wordpress.org/plugins/wp-stateless-woocommerce-addon/',
    'hubspot_id'      => '151478251047',
  ],

  'gravity-forms' => [
    'title'           => 'Gravity Forms',
    'plugin_files'    => ['gravityforms/gravityforms.php'],
    'addon_file'      => 'wp-stateless-gravity-forms-addon/wp-stateless-gravity-forms-addon.php',
    'icon'            => '',
    'repo'            => 'udx/wp-stateless-gravity-forms-addon',
    'wp'              => 'https://wordpress.org/plugins/wp-stateless-gravity-forms-addon/',
    'hubspot_id'      => '151481399808',
  ],

  'gravity-forms-signature' => [
    'title'           => 'Gravity Forms Signature',
    'plugin_files'    => ['gravityformssignature/signature.php'],
    'addon_file'      => 'wp-stateless-gravity-forms-signature-addon/wp-stateless-gravity-forms-signature-addon.php',
    'icon'            => '',
    'repo'            => 'udx/wp-stateless-gravity-forms-signature-addon',
    'wp'              => 'https://wordpress.org/plugins/wp-stateless-gravity-forms-signature-addon/',
    'hubspot_id'      => '151481399724',
  ],

  'divi' => [
    'title'           => 'Divi Theme',
    'theme_name'      => 'Divi',
    'addon_file'      => 'wp-stateless-divi-theme-addon/wp-stateless-divi-theme-addon.php',
    'icon'            => '',
    'repo'            => 'udx/wp-stateless-divi-theme-addon',
    'wp'              => 'https://wordpress.org/plugins/wp-stateless-divi-theme-addon/',
    'hubspot_id'      => '151478250935',
  ],

  'siteorigin-css' => [
    'title'           => 'SiteOrigin CSS',
    'plugin_files'    => ['so-css/so-css.php'],
    'addon_file'      => 'wp-stateless-siteorigin-css-addon/wp-stateless-siteorigin-css-addon.php',
    'icon'            => '',
    'repo'            => 'udx/wp-stateless-siteorigin-css-addon',
    'wp'              => 'https://wordpress.org/plugins/wp-stateless-siteorigin-css-addon/',
    'hubspot_id'      => '151480507684',
  ],

  'siteorigin-widgets-bundle' => [
    'title'           => 'SiteOrigin Widgets Bundle',
    'plugin_files'    => ['so-widgets-bundle/so-widgets-bundle.php'],
    'addon_file'      => 'wp-stateless-siteorigin-widgets-bundle-addon/wp-stateless-siteorigin-widgets-bundle-addon.php',
    'icon'            => '',
    'repo'            => 'udx/wp-stateless-siteorigin-widgets-bundle-addon',
    'wp'              => 'https://wordpress.org/plugins/wp-stateless-siteorigin-widgets-bundle-addon/',
    'hubspot_id'      => '151480507657',
  ],

  'wpforms' => [
    'title'           => 'WPForms',
    'plugin_files'    => ['wpforms-lite/wpforms.php', 'wpforms/wpforms.php'],
    'addon_file'      => 'wp-stateless-wpforms-addon/wp-stateless-wpforms-addon.php',
    'icon'            => '',
    'repo'            => 'udx/wp-stateless-wpforms-addon',
    'wp'              => 'https://wordpress.org/plugins/wp-stateless-wpforms-addon/',
    'hubspot_id'      => '151481399840',
  ],

  'edd' => [
    'title'           => 'Easy Digital Downloads',
    'plugin_files'    => ['easy-digital-downloads/easy-digital-downloads.php'],
    'addon_file'      => 'wp-stateless-easy-digital-downloads-addon/wp-stateless-easy-digital-downloads-addon.php',
    'icon'            => '',
    'repo'            => 'udx/wp-stateless-easy-digital-downloads-addon',
    'wp'              => 'https://wordpress.org/plugins/wp-stateless-easy-digital-downloads-addon/',
    'hubspot_id'      => '151481399833',
  ],

  'lite-speed-cache' => [
    'title'           => 'LiteSpeed Cache',
    'plugin_files'    => ['litespeed-cache/litespeed-cache.php'],
    'addon_file'      => 'wp-stateless-litespeed-cache-addon/wp-stateless-litespeed-cache-addon.php',
    'icon'            => '',
    'repo'            => 'udx/wp-stateless-litespeed-cache-addon',
    'wp'              => 'https://wordpress.org/plugins/wp-stateless-litespeed-cache-addon/',
    'hubspot_id'      => '151480507763',
  ],

  'buddypress' => [
    'title'           => 'BuddyPress',
    'plugin_files'    => ['buddypress/bp-loader.php'],
    'addon_file'      => 'wp-stateless-buddypress-addon/wp-stateless-buddypress-addon.php',
    'icon'            => '',
    'repo'            => 'udx/wp-stateless-buddypress-addon',
    'wp'              => 'https://wordpress.org/plugins/wp-stateless-buddypress-addon/',
    'hubspot_id'      => '151478250924',
  ],

  'polylang' => [
    'title'           => 'PolyLang Pro',
    'plugin_files'    => ['polylang-pro/polylang.php'],
    'addon_file'      => 'wp-stateless-polylang-pro-addon/wp-stateless-polylang-pro-addon.php',
    'icon'            => '',
    'repo'            => 'udx/wp-stateless-polylang-pro-addon',
    'wp'              => 'https://wordpress.org/plugins/wp-stateless-polylang-pro-addon/',
    'hubspot_id'      => '151478250876',
  ],

  'simple-local-avatars' => [
    'title'           => 'Simple Local Avatars',
    'plugin_files'    => ['simple-local-avatars/simple-local-avatars.php'],
    'addon_file'      => 'wp-stateless-simple-local-avatars-addon/wp-stateless-simple-local-avatars-addon.php',
    'icon'            => '',
    'repo'            => 'udx/wp-stateless-simple-local-avatars-addon',
    'wp'              => 'https://wordpress.org/plugins/wp-stateless-simple-local-avatars-addon/',
    'hubspot_id'      => '151480507697',
  ],

  'woo-extra-product-options' => [
    'title'           => 'WooCommerce Extra Product Options Addon',
    'plugin_files'    => ['woocommerce-tm-extra-product-options/tm-woo-extra-product-options.php'],
    'addon_file'      => 'wp-stateless-woocommerce-extra-product-options-addon/wp-stateless-woo-extra-product-options-addon.php',
    'icon'            => '',
    'repo'            => 'udx/wp-stateless-woocommerce-extra-product-options-addon',
    'wp'              => 'https://wordpress.org/plugins/wp-stateless-woocommerce-extra-product-options-addon/',
    'hubspot_id'      => '151478251017',
  ],

];
