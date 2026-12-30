<?php
/**
 * Settings management and UI
 *
 * @since 0.2.0
 */
namespace wpCloud\StatelessMedia {

  if( !class_exists( 'wpCloud\StatelessMedia\Settings' ) ) {

    final class Settings extends \UDX\Settings {

      const DEFAULT_CACHE_CONTROL = 'public, max-age=36000, must-revalidate';
      const SETUP_MESSAGE_KEY = 'finish-setup';

      /**
       * @var false|null|string
       */
      public $setup_wizard_ui = null;

      /**
       * @var Array
       */
      public $wildcards = array();

      /**
       * @var false|null|string
       */
      public $stateless_settings = null;

      /**
       * @var string
       */
      private $plugin_file = '';

      /**
       * Instance of
       *  - ud_get_stateless_media
       *  - wpCloud\StatelessMedia\Bootstrap
       * @var false|null|string
       */
      public $bootstrap = null;

      private $settings = array(
        'mode'                   => array('WP_STATELESS_MEDIA_MODE', 'ephemeral'),
        'body_rewrite'           => array('WP_STATELESS_MEDIA_BODY_REWRITE', 'false'),
        'body_rewrite_types'     => array('WP_STATELESS_MEDIA_BODY_REWRITE_TYPES', 'jpg jpeg png gif pdf'),
        'bucket'                 => array('WP_STATELESS_MEDIA_BUCKET', ''),
        'root_dir'               => array('WP_STATELESS_MEDIA_ROOT_DIR', ['/%date_year/date_month%/', '/sites/%site_id%/%date_year/date_month%/']),
        'key_json'               => array('WP_STATELESS_MEDIA_JSON_KEY', ''),
        'cache_control'          => array('WP_STATELESS_MEDIA_CACHE_CONTROL', ''),
        'delete_remote'          => array('WP_STATELESS_MEDIA_DELETE_REMOTE', 'true'),
        'custom_domain'          => array('WP_STATELESS_MEDIA_CUSTOM_DOMAIN', ''),
        'organize_media'         => array('', 'true'),
        'hashify_file_name'      => array(['WP_STATELESS_MEDIA_HASH_FILENAME' => 'WP_STATELESS_MEDIA_CACHE_BUSTING'], 'false'),
        'dynamic_image_support'  => array(['WP_STATELESS_MEDIA_ON_FLY' => 'WP_STATELESS_DYNAMIC_IMAGE_SUPPORT'], 'false'),
        'status_email_type'      => array('', 'true'),
        'status_email_address'   => array('', ''),
        'use_postmeta'           => array('WP_STATELESS_POSTMETA', ['false', '']),
        'use_api_siteurl'        => array('WP_STATELESS_API_SITEURL', ['WP_HOME', '']),
      );

      private $network_only_settings = array(
        'hide_settings_panel'   => array('WP_STATELESS_MEDIA_HIDE_SETTINGS_PANEL', false),
        'hide_setup_assistant'  => array('WP_STATELESS_MEDIA_HIDE_SETUP_ASSISTANT', false),
      );

      private $strings = array(
        'network' => 'Currently configured via Network Settings.',
        'constant' => 'Currently configured via a constant.',
        'environment' => 'Currently configured via an environment variable.',
      );

      /**
       *
       * Settings constructor.
       * @param null $bootstrap
       */
      public function __construct($bootstrap = null) {
        $this->bootstrap = $bootstrap ? $bootstrap : ud_get_stateless_media();

        // Defile the main plugin file
        $realpath = realpath( __DIR__ . '/../..');
        $this->plugin_file = basename( $realpath ) . '/wp-stateless-media.php';

        /* Add 'Settings' link for SM plugin on plugins page. */
        $_basename = plugin_basename( $this->bootstrap->boot_file );

        parent::__construct( array(
          'store'       => 'options',
          'format'      => 'json',
          'data'        => array(
            'sm' => array()
          )
        ));

        add_action('activated_plugin', array( $this, 'check_setup' ));
        add_action('admin_notices', array( $this, 'documentation_message' ), 1);
        add_action('admin_notices', array( $this, 'plaintext_key_notice' ), 2);
        add_action('network_admin_notices', array( $this, 'plaintext_key_notice' ), 2);
        add_action('admin_post_stateless_encrypt_key_json', array( $this, 'handle_encrypt_key_json' ));

        // Setting sm variable
        $this->refresh();

        $this->set('page_url.stateless_setup', $this->bootstrap->get_settings_page_url('?page=stateless-connect'));
        $this->set('page_url.stateless_settings', $this->bootstrap->get_settings_page_url('?page=stateless-settings'));

        /** Register options */
        add_action( 'init', array( $this, 'init' ), 3 );

        // additional links on plugins page
        add_filter( 'plugin_action_links', array( $this, 'plugin_action_links' ), 10, 2);
        add_filter( 'network_admin_plugin_action_links', array( $this, 'plugin_action_links' ), 10, 2);
        add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );

        // apply wildcard to root dir.
        add_filter( 'wp_stateless_handle_root_dir', array( $this, 'root_dir_wildcards' ), 10, 3);

        // Parse root dir by wildcards
        add_filter( 'wp_stateless_unhandle_root_dir', array( $this, 'parse_root_dir_wildcards' ), 10, 3);

        // Settings page content
        add_action('wp_stateless_settings_tab_content', array($this, 'settings_tab_content'));
        add_action('wp_stateless_processing_tab_content', array($this, 'processing_tab_content'));
        add_action('wp_stateless_about_tab_content', array($this, 'about_tab_content'));
      }

      /**
       * Init
       */
      public function init(){
        $site_url = parse_url( site_url() );
        $site_url['path'] = isset($site_url['path']) ? $site_url['path'] : '';
        $this->wildcards = array(
          'sites'         => [
            'sites',
            __("sites", $this->bootstrap->domain),
            __("Sites uses for multisite.", $this->bootstrap->domain),
          ],
          '%site_id%'         => [
            get_current_blog_id(),
            __("site id", $this->bootstrap->domain),
            __("Site ID, for example 1.", $this->bootstrap->domain),
          ],
          '%site_url%'        => [
            trim( $site_url['host'] . $site_url['path'], '/ ' ),
            __("site url", $this->bootstrap->domain),
            __("Site URL, for example example.com/site-1.", $this->bootstrap->domain),
          ],
          '%site_url_host%'   => [
            trim( $site_url['host'], '/ ' ),
            __("host name", $this->bootstrap->domain),
            __("Host name, for example example.com.", $this->bootstrap->domain),
          ],
          '%site_url_path%'   => [
            trim( $site_url['path'], '/ ' ),
            __("site path", $this->bootstrap->domain),
            __("Site path, for example site-1.", $this->bootstrap->domain),
          ],
          '%date_year/date_month%' => [
            date('Y').'/'.date('m'),
            __("year and monthnum", $this->bootstrap->domain),
            __("The year of the post, four digits, for example 2004. Month of the year, for example 05", $this->bootstrap->domain),
            "\d{4}\/\d{2}"
          ]
        );

        $this->save_media_settings();

        add_action('admin_menu', array( $this, 'admin_menu' ));

        /**
         * Manage specific Network Settings
         */
        if( is_network_admin() ) {
          add_action( 'network_admin_menu', array( $this, 'network_admin_menu' ));
        }
      }

      /**
       * Refresh settings
       */
      public function refresh() {
        $this->set( "sm.readonly", []);
        $google_app_key_file = getenv('GOOGLE_APPLICATION_CREDENTIALS') ?: getenv('GOOGLE_APPLICATION_CREDENTIALS');

        foreach ($this->settings as $option => $array) {
          $value    = '';
          $_option  = 'sm_' . $option;
          $constant = $array[0]; // Constant name
          $default  = is_array($array[1]) ? $array[1] : array($array[1], $array[1]); // Default value

          // Getting settings
          $value = get_option($_option, $default[0]);

          if ($option == 'body_rewrite_types' && empty($value) && !is_multisite()) {
            $value = $default[0];
          }

          if ($option == 'hashify_file_name' && in_array($this->get("sm.mode"), array( 'stateless', 'ephemeral' ) )) {
            $value = true;
          }

          // If constant is set then override by constant
          if(is_array($constant)){
            foreach($constant as $old_const => $new_const){
              if(defined($new_const)){
                $value = constant($new_const);
                $this->set( "sm.readonly.{$option}", "constant" );
                break;
              }
              if(is_string($old_const) && defined($old_const)){
                $value = constant($old_const);
                $this->bootstrap->errors->add( array(
                  'key' => $new_const,
                  'title' => sprintf( __( "%s: Deprecated Notice (%s)", $this->bootstrap->domain ), $this->bootstrap->name, $new_const ),
                  'message' => sprintf(__("<i>%s</i> constant is deprecated, please use <i>%s</i> instead.", $this->bootstrap->domain), $old_const, $new_const),
                ), 'notice' );
                $this->set( "sm.readonly.{$option}", "constant" );
                break;
              }
            }
          }
          elseif(defined($constant)){
            $value = constant($constant);
            $this->set( "sm.readonly.{$option}", "constant" );
          }

          // Getting network settings
          if(is_multisite() && $option != 'organize_media' && !$this->get( "sm.readonly.{$option}")){

            $network = get_site_option( $_option, $default[1] );
            // If network settings available then override by network settings.
            if($network || is_network_admin()){
              $value = $network;
              if(!is_network_admin())
                $this->set( "sm.readonly.{$option}", "network" );
            }

          }

          if ($option === 'key_json') {
            $readonly_source = $this->get("sm.readonly.key_json");
            if ($readonly_source === 'constant') {
              $this->set('sm.key_json_status', empty($value) ? 'empty' : 'constant');
            } else {
              $decrypt_status = 'empty';
              $value = Key_Crypto::decrypt($value, $decrypt_status);
              $this->set('sm.key_json_status', $decrypt_status);

              if ($decrypt_status === 'decrypt_failed' || $decrypt_status === 'missing_key') {
                $this->bootstrap->errors->add(array(
                  'key' => 'sm_key_json_decrypt_failed',
                  'classes' => array('notice-error'),
                  'capability' => is_network_admin() ? 'manage_network_options' : 'manage_options',
                  'title' => __('WP-Stateless: Stored Service Account Key Could Not Be Decrypted', $this->bootstrap->domain),
                  'message' => __('Your encrypted Google Cloud service account key could not be decrypted because the WordPress security salts in wp-config.php changed or are missing. Your stored option was left intact and existing media URLs will keep serving; reconnect with Stateless Connect or paste a replacement Service Account JSON key in Settings.', $this->bootstrap->domain),
                  'dismiss' => false,
                ), 'warning');
              }
            }
          }

          // Converting to string true false for angular.
          if(is_bool($value)){
            $value = $value === true ? "true" : "false";
          }

          $this->set( "sm.$option", $value);
        }

        // Network only settings, to hide settings page
        foreach ($this->network_only_settings as $option => $array) {
          $value    = '';
          $_option  = 'sm_' . $option;
          $constant = $array[0]; // Constant name
          $default  = $array[1]; // Default value

          // If constant is set then override by constant
          if(is_array($constant)){
            foreach($constant as $old_const => $new_const){
              if(defined($new_const)){
                $value = constant($new_const);
                break;
              }
              if(is_string($old_const) && defined($old_const)){
                $value = constant($old_const);
                trigger_error(__(sprintf("<i>%s</i> constant is deprecated, please use <i>%s</i> instead.", $old_const, $new_const)), E_USER_WARNING);
                break;
              }
            }
          }
          elseif(defined($constant)){
            $value = constant($constant);
          }
          // Getting network settings
          elseif(is_multisite()){
            $value = get_site_option( $_option, $default );
          }

          // Converting to string true false for angular.
          if(is_bool($value)){
            $value = $value === true ? "true" : "false";
          }

          $this->set( "sm.$option", $value);
        }

        /**
         * JSON key file path
         */
        /* Use constant value for JSON key file path, if set. */
        if (defined('WP_STATELESS_MEDIA_KEY_FILE_PATH') || $google_app_key_file !== false) {
          /* Maybe fix the path to p12 file. */
          $key_file_path = (defined('WP_STATELESS_MEDIA_KEY_FILE_PATH')) ? WP_STATELESS_MEDIA_KEY_FILE_PATH : $google_app_key_file;

          if( !empty( $key_file_path ) ) {
            $upload_dir = wp_upload_dir();
            /* Check if file exists */
            switch( true ) {
              /* Determine if default path is correct */
              case (file_exists($key_file_path)):
                /* Path is correct. Do nothing */
                break;
              /* Look using WP root. */
              case (file_exists( ABSPATH . $key_file_path ) ):
                $key_file_path = ABSPATH . $key_file_path;
                break;
              /* Look in wp-content dir */
              case (file_exists( WP_CONTENT_DIR . $key_file_path ) ):
                $key_file_path = WP_CONTENT_DIR . $key_file_path;
                break;
              /* Look in uploads dir */
              case (file_exists( wp_normalize_path( $upload_dir[ 'basedir' ] ) . '/' . $key_file_path ) ):
                $key_file_path = wp_normalize_path( $upload_dir[ 'basedir' ] ) . '/' . $key_file_path;
                break;
              /* Look using Plugin root */
              case (file_exists($this->bootstrap->path( $key_file_path, 'dir') ) ):
                $key_file_path = $this->bootstrap->path( $key_file_path, 'dir' );
                break;

            }
            if(is_readable($key_file_path)) {
              $key_file_contents = file_get_contents($key_file_path);
              $decoded_key_file  = json_decode((string) $key_file_contents, true);
              $is_adc_federated  = Utility::use_adc()
                && !defined('WP_STATELESS_MEDIA_KEY_FILE_PATH')
                && (!is_array($decoded_key_file) || empty($decoded_key_file['private_key']));

              if ($is_adc_federated) {
                $this->set('sm.adc_key_file_path', $key_file_path);
              } else {
                $this->set( 'sm.key_json', $key_file_contents );
                if(defined('WP_STATELESS_MEDIA_KEY_FILE_PATH'))
                  $this->set( "sm.readonly.key_json", "constant" );
                else
                  $this->set("sm.readonly.key_json", "environment");
              }
            }
          }
        }

        $this->set( 'sm.strings', $this->strings );

        do_action('wp_stateless_settings_refresh', $this);
      }

      /**
       * Remove settings
       * @param bool $network
       */
      public function reset($network = false) {
        foreach ($this->settings as $option => $array) {
          if($option == 'organize_media')
            continue;
          $_option = 'sm_' . $option;

          if($network && current_user_can('manage_network')){
            delete_site_option($_option);
            delete_option($_option);
          }
          else{
            delete_option($_option);
          }
        }

        foreach ($this->network_only_settings as $option => $array) {
          $_option = 'sm_' . $option;
          if($network && current_user_can('manage_network')){
            delete_site_option($_option);
            delete_option($_option);
          }
        }

        $this->set('sm', []);
        $this->refresh();
      }

      /**
       * Replacing wildcards with real values
       * @param $root_dir
       * @param bool $regex
       * @param array $current_values
       * @return mixed|null|string|string[]
       *
       */
      public function root_dir_wildcards( $root_dir, $regex = false, $current_values = [] ) {

        $not_allowed_char = '/[^A-Za-z0-9\/_.\.\-]/';
        $wildcards = apply_filters('wp_stateless_root_dir_wildcard', $this->wildcards);

        if($regex){
          $root_dir = preg_quote($root_dir);
          $not_allowed_char = '/[^A-Za-z0-9\/_.\.\-\\\\{}]/';
        }

        if ( is_array( $wildcards ) && !empty( $wildcards ) ) {
          foreach ($wildcards as $wildcard => $values) {
            if (!empty($wildcard)) {
              $replace = $values[0];
              if($regex){
                $replace = isset($values[3]) ? $values[3] : preg_quote($values[0]);
              }
              if ( isset($current_values[$wildcard]) ) {
                $replace = $current_values[$wildcard];
              }
              $root_dir = str_replace($wildcard, $replace, $root_dir);
            }
          }
        }

        //removing all special chars except slash
        $root_dir = preg_replace($not_allowed_char, '', $root_dir);
        $root_dir = preg_replace('/(\/+)/', '/', $root_dir);
        $root_dir = trim( $root_dir, '/ ' ); // Remove any forward slash and empty space.

        return $root_dir;
      }


      /**
       * Parse path by wildcards and return array ('wildcard' => 'value')
       * The perpose of this filter is to return Y/M or other dynamic fields from the file path.
       * For now only Y/M is dynamic. We will get it via using regex.
       * @param $path
       * @return array
       */
      public function parse_root_dir_wildcards( $path ) {
        $result = [];

        /**
         * removing GS host from path
         */
        $gs_url =  $this->bootstrap->get_gs_host();
        if( 0 === strpos( $path, $gs_url . '/' ) ) {
          $path = substr( $path, strlen( $gs_url . '/' ) );
        }

        /**
         * removing filename and last slash
         */
        $path = untrailingslashit( str_replace(basename($path), '', $path) );
        $wildcards = apply_filters('wp_stateless_root_dir_wildcard', $this->wildcards);

        /**
         * Checking if a wildcard have regex field in it.
         * Then return the matching value using regex.
         */
        foreach ($wildcards as $key => $value) {
          if(isset($value[3])){
            if(preg_match("@" . $value[3] . "@", $path, $matches)){
              $result[$key] = $matches[0];
            }
          }
        }

        return $result;
      }

      /**
       * Add menu options
       */
      public function admin_menu() {
        $key_json = $this->get('sm.key_json');
        if($this->get('sm.hide_setup_assistant') != 'true' && empty($key_json) ){
          // #152
          // $this->setup_wizard_ui = add_media_page( __( 'Stateless Setup', $this->bootstrap->domain ), __( 'Stateless Setup', $this->bootstrap->domain ), 'manage_options', 'stateless-setup', array($this, 'setup_wizard_interface') );
        }

        if($this->get('sm.hide_settings_panel') != 'true'){
          $this->stateless_settings = add_media_page( __( 'Stateless Settings', $this->bootstrap->domain ), __( 'Stateless Settings', $this->bootstrap->domain ), 'manage_options', 'stateless-settings', array($this, 'settings_interface') );
        }
      }

      /**
       * Add menu options
       * @param $slug
       */
      public function network_admin_menu($slug) {
        // #152
        // $this->setup_wizard_ui = add_submenu_page( 'settings.php', __( 'Stateless Setup', $this->bootstrap->domain ), __( 'Stateless Setup', $this->bootstrap->domain ), 'manage_options', 'stateless-setup', array($this, 'setup_wizard_interface') );
        $this->stateless_settings = add_submenu_page( 'settings.php', __( 'Stateless Settings', $this->bootstrap->domain ), __( 'Stateless Settings', $this->bootstrap->domain ), 'manage_options', 'stateless-settings', array($this, 'settings_interface') );
      }

      /**
       * Draw interface
       */
      public function settings_interface() {
        $tab = isset($_GET['tab']) && !empty($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'stless_settings_tab';

        include $this->bootstrap->path( '/static/views/settings_interface.php', 'dir' );
      }

      /**
       * Render About tab content
       */
      public function about_tab_content() {
        include $this->bootstrap->path( '/static/views/about-tab.php', 'dir' );
      }

      /**
       * Draw interface
       */
      public function regenerate_interface() {
        include $this->bootstrap->path( '/static/views/regenerate_interface.php', 'dir' );
      }

      /**
       * Draw interface
       */
      public function setup_wizard_interface() {
        include ud_get_stateless_media()->path( '/static/views/setup_wizard_interface.php', 'dir' );
      }

      /**
       * Handles saving SM data.
       *
       * @author alim@UD
       */
      public function save_media_settings(){
        if(isset($_POST['action']) && $_POST['action'] == 'stateless_settings' && isset($_POST['_smnonce']) && wp_verify_nonce( $_POST['_smnonce'], 'wp-stateless-settings' )){
          $required_cap = is_network_admin() ? 'manage_network_options' : 'manage_options';
          if ( !current_user_can($required_cap) ) {
            return;
          }

          $raw_settings = isset($_POST['sm']) && is_array($_POST['sm']) ? $_POST['sm'] : array();
          $settings = apply_filters('stateless::settings::save', $raw_settings);
          $root_dir_value = false;
          $clear_key_json = !empty($_POST['sm_clear_key_json']);
          $allowed_keys = array_keys(is_network_admin() ? ($this->settings + $this->network_only_settings) : $this->settings);

          foreach ( $settings as $name => $value ) {
            if ( !in_array($name, $allowed_keys, true) ) {
              continue;
            }

            $option = 'sm_'. $name;

            if ($name === 'key_json') {
              $value = trim(wp_unslash((string) $value));
              if ($clear_key_json) {
                $value = '';
              } elseif ($value === '') {
                $existing = is_network_admin() ? get_site_option($option, '') : get_option($option, '');
                if (!empty($existing)) {
                  continue;
                }
              } else {
                $value = Key_Crypto::encrypt($value);
              }
            } else {
              /**
               * Sanitize POST data
               */
              if (!is_array($value)) {
                $value = sanitize_text_field(wp_unslash($value));
              }
              /**
               * root_dir settings
               */
              if ( 'root_dir' == $name && is_array($value) ) {
                $default_wildcards  = is_array($this->wildcards) ? $this->wildcards : array();
                $filtered_wildcards = apply_filters('wp_stateless_root_dir_wildcard', $default_wildcards);
                $wildcards          = $default_wildcards + (is_array($filtered_wildcards) ? $filtered_wildcards : array());
                $value = array_map(function ($segment) use ($wildcards) {
                  if (!is_string($segment)) {
                    return '';
                  }
                  if (array_key_exists($segment, $wildcards)) {
                    return $segment;
                  }
                  return sanitize_text_field($segment);
                }, wp_unslash($value));
                //managed in WP-Stateless settings (via Bucket Folder control)
                if ( in_array('%date_year/date_month%', $value, true)) {
                  update_option( 'uploads_use_yearmonth_folders', '1'  );
                } else {
                  update_option( 'uploads_use_yearmonth_folders', '0'  );
                }

                /**
                 * preparing path from tags
                 */
                $value = implode('/', $value);
                $root_dir_value = true;
              }

              if($name == 'organize_media'){
                $option = 'uploads_use_yearmonth_folders';
              }

              // Be sure to cleanup values before saving
              $value = trim($value);
            }

            if(is_network_admin()){
              update_site_option( $option, $value );
            }
            else{
              update_option( $option, $value );
            }
          }

          if ($clear_key_json && !array_key_exists('key_json', $settings)) {
            if (is_network_admin()) {
              update_site_option('sm_key_json', '');
            } else {
              update_option('sm_key_json', '');
            }
          }

          if ( !$root_dir_value ) {
            if(is_network_admin()){
              update_site_option( 'sm_root_dir', '' );
            }
            else{
              update_option( 'sm_root_dir', '' );
            }
          }

          $this->bootstrap->flush_transients();
          $this->refresh();
        }
      }

      /**
       * Wrapper for setting value.
       * @param string $key
       * @param bool $value
       * @param bool $bypass_validation
       * @return \UDX\Settings
       */
      public function set( $key = '', $value = false, $bypass_validation = false ) {
        return parent::set( $key, $value, $bypass_validation );
      }

      /**
       * Outputs 'Compatibility' tab content on the settings page.
       * 
       */
      public function settings_tab_content() {
        $wildcards = apply_filters('wp_stateless_root_dir_wildcard', $this->wildcards);
        $wildcard_year_month = '%date_year/date_month%';
        $root_dir = $this->get( 'sm.root_dir' );

        $use_year_month = (strpos($root_dir, $wildcard_year_month) !== false) ?: false;

        /**
         * removing year/month wildcard
         */
        if ($use_year_month) {
          $root_dir = str_replace($wildcard_year_month, '%YM%', $root_dir);
        }

        /**
         * preparing array with wildcards
         */
        $root_dir_values = explode('/', $root_dir);

        /**
         * adding year/month wildcard
         */
        if ($use_year_month) {
          if ( !empty($root_dir_values) ) {
            foreach( $root_dir_values as $k=>$root_dir_value ) {
              if ( $root_dir_value == '%YM%' ) {
                $root_dir_values[$k] = $wildcard_year_month;
              }
            }
          } else {
            $root_dir_values[] = $wildcard_year_month;
          }
        }

        /**
         * first slash
         */
        array_unshift($root_dir_values , '/');

        /**
         * removing empty values
         */
        $root_dir_values = array_filter($root_dir_values);

        foreach ($root_dir_values as $k => $v) {
          $root_dir_values[$k] = trim($v);
        }

        /**
         * merging user's wildcards with default values
         */
        $wildcards = array_keys($wildcards);

        if (!empty($root_dir_values)) {
          $wildcards = array_unique( array_merge($root_dir_values, $wildcards) );
        }

        $sm = (object)$this->get('sm');

        include ud_get_stateless_media()->path('static/views/settings-tab.php', 'dir');
      }
      
      /**
       * Outputs 'Sync' tab content on the settings page.
       * 
       */
      public function processing_tab_content() {
        // Drop non-public properties
        $processes = json_encode(Utility::get_available_sync_classes());
        $processes = json_decode($processes, true);

        $processes = Helper::array_of_objects($processes);

        include ud_get_stateless_media()->path('static/views/processing_interface.php', 'dir');
      }

      /**
       * Getter for settings
       *
       * @param string|bool $key
       * @param mixed $default
       * @return mixed
       */
      public function get( $key = false, $default = false ) {
        $value = parent::get( $key, $default );

        if ( $key === 'sm' && is_array($value) ) {
          foreach ( $value as $key => $val ) {
            $value[$key] = apply_filters("wp_stateless_get_setting_$key", $val, $default);
          }
        } else if ( is_string($key) ) {
          $key = str_replace('sm.', '', $key);
          $value = apply_filters("wp_stateless_get_setting_$key", $value, $default);
        }

        return $value;
      }

      /**
       * Override Cache Control
       * 
       * @param $value
       * @return mixed
       */
      public function override_cache_control($value) {
        if ( !empty($value) && $value !== self::DEFAULT_CACHE_CONTROL ) {
          return $value;
        }
        
        $cache_control = trim($this->get('sm.cache_control'));

        return empty($cache_control) ? self::DEFAULT_CACHE_CONTROL : $cache_control;
      }

      /**
       * Add 'Settings' on Plugins page
       * 
       * @param array $actions
       * @param string $file
       * 
       * @return array
       */
      public function plugin_action_links($actions, $file) {
        if ( $file !== $this->plugin_file ) {
          return $actions;
        }

        $configured = ($this->get('sm.key_json') || Utility::use_adc()) && $this->get('sm.bucket');
        $connect_hidden = GoogleConnect::hidden_for_site() && !GoogleConnect::instance()->network_scope();
        if (defined('WP_STATELESS_MEDIA_HIDE_SETUP_ASSISTANT') && WP_STATELESS_MEDIA_HIDE_SETUP_ASSISTANT == true) $connect_hidden = true;
        $use_settings = $configured || $connect_hidden;
        $url = $use_settings
          ? ud_get_stateless_media()->get_settings_page_url('?page=stateless-settings')
          : GoogleConnect::instance()->page_url();

        $settings = [
          'settings' => sprintf( '<a href="%s">%s</a>', esc_url($url), $use_settings ? __('Settings', ud_get_stateless_media()->domain) : __('Connect', ud_get_stateless_media()->domain) ),
        ];

        $actions['addons'] = sprintf( '<a href="%s" style="color: #f05323" target="_blank">%s</a>', ud_get_stateless_media()->get_docs_page_url('addons/'), __('Addons', ud_get_stateless_media()->domain) );

        return $settings + $actions;
      }

      /**
       * Add link to docs on Plugins page
       * 
       * @param $meta
       * @param $file
       * 
       * @return array
       */
      public function plugin_row_meta($meta, $file) {
        if ( $file !== $this->plugin_file ) {
          return $meta;
        }

        $meta['documentation'] = sprintf( '<a href="%s" target="_blank">%s</a>', ud_get_stateless_media()->get_docs_page_url('docs/'), __('Documentation', ud_get_stateless_media()->domain) );

        return $meta;
      }

      /**
       * Upon plugin activation check if configuration is complete and show setup message if needed
       */
      public function check_setup() {
        if ( json_decode($this->get('sm.key_json')) || (Utility::use_adc() && $this->get('sm.bucket')) ) {
          return;
        }

        delete_option('dismissed_notice_' . self::SETUP_MESSAGE_KEY);
      }

      /**
       * Check if configuration is complete and show setup message if needed
       */
      public function documentation_message() {
        if ( json_decode($this->get('sm.key_json')) || (Utility::use_adc() && $this->get('sm.bucket')) ) {
          return;
        }
        // Stateless Connect is where the notice sends people; do not show it there.
        if ( isset($_GET['page']) && $_GET['page'] === 'stateless-connect' ) {
          return;
        }

        $connect_url = sprintf(
          '<a class="button button-primary" style="margin:0 8px 0 4px;vertical-align:baseline" href="%s">%s</a>',
          esc_url(admin_url('upload.php?page=stateless-connect')),
          __('Connect Google Cloud', ud_get_stateless_media()->domain),
        );

        $documentation_url = sprintf(
          '<a href="%s" target="_blank">%s</a>',
          $this->bootstrap->get_docs_page_url('/setup/'),
          __('the setup manual', ud_get_stateless_media()->domain),
        );

        if ( GoogleConnect::hidden_for_site() ) {
          // The network hid the setup assistant from site admins; point at the manual only.
          $message = sprintf(
            __('WP-Stateless is active but not connected to Google Cloud yet. Follow %s to configure it.', ud_get_stateless_media()->domain),
            $documentation_url,
          );
        } else {
          $message = sprintf(
            __(
              'WP-Stateless is active but not connected to Google Cloud yet. %1$s to sign in with Google and have the bucket created for you, or follow %2$s to configure it by hand.',
              ud_get_stateless_media()->domain,
            ),
            $connect_url,
            $documentation_url,
          );
        }

        $this->bootstrap->errors->add([
          'title' => __('WP-Stateless: Finish Setup', ud_get_stateless_media()->domain),
          'message' => $message,
          'key' => self::SETUP_MESSAGE_KEY,
        ], 'message');
      }

      /**
       * Build the nonce-protected URL for the one-click "Encrypt GCP Key Now" action.
       *
       * @param bool $is_network
       * @return string
       */
      public function get_encrypt_key_action_url($is_network = false) {
        $args = array(
          'action'   => 'stateless_encrypt_key_json',
          '_wpnonce' => wp_create_nonce('stateless_encrypt_key_json'),
        );
        if ($is_network) {
          $args['network'] = '1';
        }
        return add_query_arg($args, admin_url('admin-post.php'));
      }

      /**
       * Show an opt-in admin notice when an upgraded site still has a plaintext sm_key_json
       * in wp_options, or a confirmation notice right after encrypting it.
       */
      public function plaintext_key_notice() {
        $is_network = is_network_admin();
        $required_cap = $is_network ? 'manage_network_options' : 'manage_options';
        if (!current_user_can($required_cap)) {
          return;
        }

        if (isset($_GET['sm_key_encrypted']) && $_GET['sm_key_encrypted'] === '1') {
          $source_label = Key_Crypto::get_key_source_label();
          echo '<div class="notice notice-success is-dismissible"><p><strong>' .
            esc_html__('WP-Stateless:', $this->bootstrap->domain) . '</strong> ' .
            sprintf(
              esc_html__('Your Google Cloud Service Account key is now encrypted at rest in the database using %s from wp-config.php.', $this->bootstrap->domain),
              '<code>' . esc_html($source_label) . '</code>'
            ) .
            '</p></div>';
          return;
        }

        if ($this->get('sm.key_json_status') !== 'plaintext') {
          return;
        }
        if (!empty($this->get('sm.readonly.key_json'))) {
          return;
        }
        if (!json_decode((string) $this->get('sm.key_json'))) {
          return;
        }

        if (!Key_Crypto::can_encrypt()) {
          $this->bootstrap->errors->add(array(
            'title' => __('WP-Stateless: Encryption Key Material Needed in wp-config.php', $this->bootstrap->domain),
            'message' => __('Your Google Cloud Service Account key is currently stored in plaintext in the WordPress database because wp-config.php does not define usable WordPress security keys (LOGGED_IN_KEY / AUTH_KEY) or WP_STATELESS_ENCRYPTION_KEY, or PHP lacks libsodium/OpenSSL AES-256-GCM. Define unique security keys in wp-config.php to enable at-rest encryption.', $this->bootstrap->domain),
            'key' => 'encrypt-key-json-missing-salts',
            'capability' => $required_cap,
          ), 'notice');
          return;
        }

        $source_label = Key_Crypto::get_key_source_label();
        $message = sprintf(
          __('Your Google Cloud Service Account key is currently stored in plaintext in the WordPress database. Click <strong>Encrypt GCP Key</strong> to encrypt it at rest using %1$s from <code>wp-config.php</code> so database backups and SQL dumps alone cannot expose your credentials. If those <code>wp-config.php</code> keys ever change (for example after a salt shuffle or migrating to a new server), you will simply need to reconnect with Google or re-paste your key.', $this->bootstrap->domain),
          '<code>' . esc_html($source_label) . '</code>'
        );

        $this->bootstrap->errors->add(array(
          'title' => __('WP-Stateless: Encrypt Your Google Cloud Key', $this->bootstrap->domain),
          'message' => $message,
          'key' => 'encrypt-key-json',
          'capability' => $required_cap,
          'button' => __('Encrypt GCP Key', $this->bootstrap->domain),
          'button_link' => $this->get_encrypt_key_action_url($is_network),
        ), 'notice');
      }

      /**
       * One-click authorized handler to encrypt an existing plaintext sm_key_json in place.
       */
      public function handle_encrypt_key_json() {
        $is_network = !empty($_REQUEST['network']) && is_multisite();
        $required_cap = $is_network ? 'manage_network_options' : 'manage_options';

        if (!current_user_can($required_cap)) {
          wp_die(esc_html__('You are not allowed to do this action.', $this->bootstrap->domain), 403);
        }

        check_admin_referer('stateless_encrypt_key_json');

        global $wpdb;
        $network_id = ($is_network && function_exists('get_current_network_id')) ? (int) get_current_network_id() : 1;

        if ($is_network) {
          wp_cache_delete("{$network_id}:sm_key_json", 'site-options');
          $stored = get_site_option('sm_key_json', '');
        } else {
          wp_cache_delete('sm_key_json', 'options');
          wp_cache_delete('alloptions', 'options');
          $stored = get_option('sm_key_json', '');
        }

        $encrypted_ok = false;

        if (is_string($stored) && $stored !== '' && !Key_Crypto::is_encrypted($stored) && Key_Crypto::can_encrypt()) {
          $encrypted   = Key_Crypto::encrypt($stored);
          $stored_hash = hash('sha256', $stored);
          if (Key_Crypto::is_encrypted($encrypted)) {
            $prev_suppress = $wpdb->suppress_errors(true);
            try {
              $is_sqlite = (defined('DB_ENGINE') && DB_ENGINE === 'sqlite') || (class_exists('WP_SQLite_DB') && $wpdb instanceof \WP_SQLite_DB);
              if ($is_network) {
                $updated = $is_sqlite
                  ? $this->transactional_cas_encrypt($wpdb, true, $network_id, $stored, $encrypted)
                  : $wpdb->query($wpdb->prepare(
                    "UPDATE {$wpdb->sitemeta} SET meta_value = %s WHERE site_id = %d AND meta_key = %s AND SHA2(meta_value, 256) = %s",
                    $encrypted,
                    $network_id,
                    'sm_key_json',
                    $stored_hash
                  ));
                if ((int) $updated > 0) {
                  wp_cache_delete("{$network_id}:sm_key_json", 'site-options');
                  $encrypted_ok = true;
                }
              } else {
                $updated = $is_sqlite
                  ? $this->transactional_cas_encrypt($wpdb, false, $network_id, $stored, $encrypted)
                  : $wpdb->query($wpdb->prepare(
                    "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND SHA2(option_value, 256) = %s",
                    $encrypted,
                    'sm_key_json',
                    $stored_hash
                  ));
                if ((int) $updated > 0) {
                  wp_cache_delete('sm_key_json', 'options');
                  wp_cache_delete('alloptions', 'options');
                  wp_cache_delete('notoptions', 'options');
                  $encrypted_ok = true;
                }
              }
            } finally {
              $wpdb->suppress_errors($prev_suppress);
            }

            if ($encrypted_ok) {
              delete_option('dismissed_notice_encrypt-key-json');
              $this->bootstrap->flush_transients();
              $this->refresh();
            }
          }
        }

        $redirect = $is_network
          ? network_admin_url('settings.php?page=stateless-settings')
          : admin_url('upload.php?page=stateless-settings');
        if ($encrypted_ok) {
          $redirect = add_query_arg('sm_key_encrypted', '1', $redirect);
        }
        wp_safe_redirect($redirect);
        exit;
      }

      /**
       * SQLite atomic compare-and-swap (SQLite lacks MySQL's SHA2()).
       * Acquires an exclusive write lock (BEGIN IMMEDIATE) before reading candidate rows,
       * verifies each row's value in PHP via hash_equals() so plaintext never enters SQL,
       * and updates only matching primary-key IDs.
       *
       * @param \wpdb  $wpdb
       * @param bool   $is_network
       * @param int    $network_id
       * @param string $expected_plaintext
       * @param string $encrypted
       * @return int Number of updated rows.
       */
      private function transactional_cas_encrypt($wpdb, $is_network, $network_id, $expected_plaintext, $encrypted) {
        if ($wpdb->query('BEGIN IMMEDIATE') === false) {
          return 0;
        }
        try {
          $updated_total = 0;
          if ($is_network) {
            $rows = $wpdb->get_results($wpdb->prepare(
              "SELECT meta_id, meta_value FROM {$wpdb->sitemeta} WHERE site_id = %d AND meta_key = %s",
              $network_id,
              'sm_key_json'
            ));
            if (is_array($rows)) {
              foreach ($rows as $row) {
                if (isset($row->meta_id, $row->meta_value) && is_string($row->meta_value) && hash_equals($expected_plaintext, $row->meta_value)) {
                  $res = $wpdb->query($wpdb->prepare(
                    "UPDATE {$wpdb->sitemeta} SET meta_value = %s WHERE meta_id = %d",
                    $encrypted,
                    (int) $row->meta_id
                  ));
                  if ($res === false) {
                    $wpdb->query('ROLLBACK');
                    return 0;
                  }
                  $updated_total += (int) $res;
                }
              }
            }
          } else {
            $rows = $wpdb->get_results($wpdb->prepare(
              "SELECT option_id, option_value FROM {$wpdb->options} WHERE option_name = %s",
              'sm_key_json'
            ));
            if (is_array($rows)) {
              foreach ($rows as $row) {
                if (isset($row->option_id, $row->option_value) && is_string($row->option_value) && hash_equals($expected_plaintext, $row->option_value)) {
                  $res = $wpdb->query($wpdb->prepare(
                    "UPDATE {$wpdb->options} SET option_value = %s WHERE option_id = %d",
                    $encrypted,
                    (int) $row->option_id
                  ));
                  if ($res === false) {
                    $wpdb->query('ROLLBACK');
                    return 0;
                  }
                  $updated_total += (int) $res;
                }
              }
            }
          }
          if ($updated_total === 0) {
            $wpdb->query('ROLLBACK');
            return 0;
          }
          if ($wpdb->query('COMMIT') === false) {
            $wpdb->query('ROLLBACK');
            return 0;
          }
          return $updated_total;
        } catch (\Throwable $e) {
          $wpdb->query('ROLLBACK');
          return 0;
        }
      }
    }

  }

}
