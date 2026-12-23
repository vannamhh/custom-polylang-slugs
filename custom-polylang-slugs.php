<?php
/**
 * Plugin Name: Custom Polylang Slugs
 * Plugin URI: https://github.com/vannamhh/custom-polylang-slugs
 * Description: Custom URL slugs for Polylang plugin
 * Version: 1.1.0
 * Author: Hoang Nam
 * Author URI: https://github.com/vannamhh
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: custom-polylang-slugs
 */

if (!defined('ABSPATH')) exit;

class Custom_Polylang_Slugs {
    private static $instance = null;
    private $slugs;
    private $option_name = 'custom_polylang_slugs_settings';
    
    /**
     * Post types to exclude from slug translation.
     * These are internal/system post types (e.g. Elementor) that should not
     * be processed by Polylang or have their slugs rewritten.
     */
    private $excluded_post_types = array(
        'elementor_library',
        'ae_global_templates',
        'e-landing-page',
        'elementor_font',
        'elementor_icons',
    );
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_init', array($this, 'check_polylang'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        
        if ($this->is_polylang_active()) {
            $this->init();
        }
    }
    
    private function init() {
        $this->slugs = get_option($this->option_name, array());
        
        add_filter('pll_get_post_types', array($this, 'add_cpt_translations'), 10, 2);
        add_filter('post_type_link', array($this, 'translate_cpt_slug'), 10, 2);
        add_action('registered_post_type', array($this, 'register_post_type_urls'), 10, 2);
        add_action('init', array($this, 'register_url_rewrites'), 999);
    }
    
    /**
     * Check if a post type should be excluded from slug translation.
     */
    private function is_excluded_post_type($post_type) {
        return in_array($post_type, $this->excluded_post_types, true);
    }
    
    public function add_admin_menu() {
        add_options_page(
            __('Custom Polylang Slugs', 'custom-polylang-slugs'),
            __('Custom Polylang Slugs', 'custom-polylang-slugs'),
            'manage_options',
            'custom-polylang-slugs',
            array($this, 'render_settings_page')
        );
    }
    
    public function register_settings() {
        register_setting(
            'custom_polylang_slugs',
            $this->option_name,
            array($this, 'sanitize_settings')
        );
    }
    
    public function sanitize_settings($input) {
        $sanitized = array();
        if (is_array($input)) {
            foreach ($input as $post_type => $translations) {
                if (is_array($translations)) {
                    foreach ($translations as $lang => $slug) {
                        $sanitized[$post_type][$lang] = sanitize_title($slug);
                    }
                }
            }
        }
        return $sanitized;
    }
    
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        $post_types = get_post_types(array('public' => true, '_builtin' => false), 'objects');
        // Filter out excluded post types from the settings page
        foreach ($this->excluded_post_types as $excluded) {
            unset($post_types[$excluded]);
        }
        $languages = pll_languages_list(array('fields' => 'slug'));
        $current_settings = get_option($this->option_name, array());
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields('custom_polylang_slugs');
                do_settings_sections('custom_polylang_slugs');
                ?>
                <table class="form-table" role="presentation">
                    <?php foreach ($post_types as $post_type): ?>
                    <tr>
                        <th scope="row"><?php echo esc_html($post_type->labels->name); ?></th>
                        <td>
                            <?php foreach ($languages as $lang): ?>
                            <p>
                                <label>
                                    <?php echo esc_html(strtoupper($lang)); ?>:
                                    <input type="text" 
                                           name="<?php echo esc_attr($this->option_name); ?>[<?php echo esc_attr($post_type->name); ?>][<?php echo esc_attr($lang); ?>]" 
                                           value="<?php echo esc_attr(isset($current_settings[$post_type->name][$lang]) ? $current_settings[$post_type->name][$lang] : $post_type->name); ?>"
                                           class="regular-text">
                                </label>
                            </p>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <?php submit_button(); ?>
            </form>
            <p class="description">
                <?php _e('After saving, please go to Settings > Permalinks and click "Save Changes" to update the URL structure.', 'custom-polylang-slugs'); ?>
            </p>
        </div>
        <?php
    }
    
    public function check_polylang() {
        if (!$this->is_polylang_active()) {
            add_action('admin_notices', array($this, 'polylang_missing_notice'));
            deactivate_plugins(plugin_basename(__FILE__));
            if (isset($_GET['activate'])) {
                unset($_GET['activate']);
            }
        }
    }
    
    public function polylang_missing_notice() {
        ?>
        <div class="error">
            <p><?php _e('Custom Polylang Slugs requires Polylang plugin to be installed and activated.', 'custom-polylang-slugs'); ?></p>
        </div>
        <?php
    }
    
    private function is_polylang_active() {
        return defined('POLYLANG_VERSION');
    }
    
    public function add_cpt_translations($post_types, $is_settings) {
        foreach ($this->slugs as $post_type => $translations) {
            if ($this->is_excluded_post_type($post_type)) {
                continue;
            }
            $post_types[$post_type] = $post_type;
        }
        return $post_types;
    }
    
    public function translate_cpt_slug($post_link, $post) {
        if (!empty($post->post_type) && isset($this->slugs[$post->post_type])) {
            if ($this->is_excluded_post_type($post->post_type)) {
                return $post_link;
            }
            
            $lang = pll_get_post_language($post->ID);
            if (!$lang) {
                $lang = pll_default_language();
            }
            
            if (isset($this->slugs[$post->post_type][$lang])) {
                $translated_slug = $this->slugs[$post->post_type][$lang];
                $post_link = str_replace("/{$post->post_type}/", "/{$translated_slug}/", $post_link);
            }
        }
        return $post_link;
    }

    public function register_post_type_urls($post_type, $args) {
        if (isset($this->slugs[$post_type])) {
            if ($this->is_excluded_post_type($post_type)) {
                return;
            }
            
            global $wp_post_types;
            
            // pll_current_language() may not be available during registered_post_type hook
            if (!function_exists('pll_current_language')) {
                return;
            }
            
            $lang = pll_current_language();
            
            if (!$lang && function_exists('pll_default_language')) {
                $lang = pll_default_language();
            }
            
            if (!$lang) {
                return;
            }

            if (isset($this->slugs[$post_type][$lang])) {
                $wp_post_types[$post_type]->rewrite['slug'] = $this->slugs[$post_type][$lang];
            }
        }
    }

    public function register_url_rewrites() {
        global $wp_rewrite;
        
        foreach ($this->slugs as $post_type => $translations) {
            if ($this->is_excluded_post_type($post_type)) {
                continue;
            }
            
            foreach ($translations as $lang => $translated_slug) {
                if ($lang === 'en') {
                    add_rewrite_rule(
                        'en/' . $translated_slug . '/([^/]+)/?$',
                        'index.php?post_type=' . $post_type . '&name=$matches[1]',
                        'top'
                    );
                    
                    add_rewrite_rule(
                        'en/' . $translated_slug . '/page/?([0-9]{1,})/?$',
                        'index.php?post_type=' . $post_type . '&paged=$matches[1]',
                        'top'
                    );
                }
            }
        }
    }
    
    public static function activate() {
        if (!get_option('custom_polylang_slugs_installed')) {
            $default_settings = array();
            update_option('custom_polylang_slugs_installed', true);
            add_option('custom_polylang_slugs_settings', $default_settings);
        }
        flush_rewrite_rules(false);
    }
    
    public static function uninstall() {
        delete_option('custom_polylang_slugs_installed');
        delete_option('custom_polylang_slugs_settings');
        flush_rewrite_rules(false);
    }
}

add_action('plugins_loaded', array('Custom_Polylang_Slugs', 'get_instance'));

register_activation_hook(__FILE__, array('Custom_Polylang_Slugs', 'activate'));
register_uninstall_hook(__FILE__, array('Custom_Polylang_Slugs', 'uninstall')); 