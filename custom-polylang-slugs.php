<?php
/**
 * Plugin Name: Custom Polylang Slugs
 * Plugin URI: https://github.com/vannamhh/custom-polylang-slugs
 * Description: Custom URL slugs for Polylang plugin
 * Version: 1.2.0
 * Author: Hoang Nam
 * Author URI: https://github.com/vannamhh
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: custom-polylang-slugs
 */

if (!defined('ABSPATH')) exit;

class Custom_Polylang_Slugs {
    const VERSION = '1.2.0';
    
    /**
     * Marks the rewrite rules added by this plugin. It is not a public query
     * var, so WordPress drops it before running the query.
     */
    const RULE_MARKER = 'custom_polylang_slug';
    
    private static $instance = null;
    private $slugs;
    private $option_name = 'custom_polylang_slugs_settings';
    
    /**
     * URL slugs the post types were registered with, keyed by post type.
     */
    private $registered_slugs = array();
    
    private $hide_own_rules = false;
    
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
        add_filter('pll_get_archive_url', array($this, 'translate_archive_url'), 10, 2);
        // After Polylang (priority 10) has added the language prefixes.
        add_filter('rewrite_rules_array', array($this, 'add_translated_rules'), 20);
        add_filter('option_rewrite_rules', array($this, 'filter_own_rules'));
        add_filter('request', array($this, 'prefer_existing_content'));
        add_action('wp_loaded', array($this, 'refresh_rules_after_update'), 20);
    }
    
    /**
     * Check if a post type should be excluded from slug translation.
     */
    private function is_excluded_post_type($post_type) {
        return in_array($post_type, $this->excluded_post_types, true);
    }
    
    private function get_registered_slug($post_type) {
        return isset($this->registered_slugs[$post_type]) ? $this->registered_slugs[$post_type] : $post_type;
    }
    
    /**
     * Get the slug to use in links.
     *
     * The settings page of version 1.1.0 and older saved the post type name for
     * every field left untouched, so that value means "no custom slug".
     */
    private function get_slug($post_type, $lang) {
        $slug = isset($this->slugs[$post_type][$lang]) ? $this->slugs[$post_type][$lang] : '';
        
        if ('' === $slug || $slug === $post_type) {
            return $this->get_registered_slug($post_type);
        }
        return $slug;
    }
    
    /**
     * Replace the first occurrence of a slug in the path of a URL.
     */
    private function replace_slug($url, $from, $to) {
        $home = home_url();
        $offset = strpos($url, $home) === 0 ? strlen($home) : 0;
        $path = preg_replace('#/' . preg_quote($from, '#') . '(?=[/?]|$)#i', '/' . $to, substr($url, $offset), 1);
        
        return substr($url, 0, $offset) . $path;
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
                                           value="<?php echo esc_attr($this->get_slug($post_type->name, $lang)); ?>"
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
            
            $post_link = $this->replace_slug(
                $post_link,
                $this->get_registered_slug($post->post_type),
                $this->get_slug($post->post_type, $lang)
            );
        }
        return $post_link;
    }
    
    /**
     * Translate the slug when Polylang links an archive to another language.
     */
    public function translate_archive_url($url, $language) {
        $post_type = get_query_var('post_type');
        
        if (!is_string($post_type) || !isset($this->slugs[$post_type]) || !is_post_type_archive() || $this->is_excluded_post_type($post_type)) {
            return $url;
        }
        
        // An archive with its own slug does not use the slug of the post type
        if (get_post_type_object($post_type)->has_archive === true) {
            $url = $this->replace_slug(
                $url,
                $this->get_slug($post_type, pll_current_language()),
                $this->get_slug($post_type, $language->slug)
            );
        }
        return $url;
    }

    public function register_post_type_urls($post_type, $args) {
        if (isset($this->slugs[$post_type])) {
            if ($this->is_excluded_post_type($post_type)) {
                return;
            }
            
            global $wp_post_types;
            
            // Post types registered without pretty permalinks have no slug to translate
            if (empty($wp_post_types[$post_type]->rewrite['slug'])) {
                return;
            }
            $this->registered_slugs[$post_type] = trim($wp_post_types[$post_type]->rewrite['slug'], '/');
            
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

            // Used by get_post_type_archive_link()
            $wp_post_types[$post_type]->rewrite['slug'] = $this->get_slug($post_type, $lang);
        }
    }

    /**
     * Copy the rules of each post type, replacing the registered slug with the
     * slug of each language. Copying keeps the language prefixes set by Polylang.
     */
    public function add_translated_rules($rules) {
        global $wp_rewrite;
        
        if (!is_array($rules) || !function_exists('PLL') || !pll_default_language()) {
            return $rules;
        }
        
        $languages = pll_languages_list(array('fields' => 'slug'));
        // Without a language code in the path, a rule serves the default language
        // only, unless the language is set by the domain or by the content.
        $unprefixed = (int) PLL()->options['force_lang'] === 1 ? array(pll_default_language()) : $languages;
        $front = str_replace($wp_rewrite->root, '', ltrim($wp_rewrite->front, '/'));
        $new_rules = array();
        
        foreach ($this->slugs as $post_type => $translations) {
            $object = get_post_type_object($post_type);
            if (!$object || !isset($this->registered_slugs[$post_type]) || $this->is_excluded_post_type($post_type)) {
                continue;
            }
            
            $registered_slug = $this->registered_slugs[$post_type];
            $path_pattern = '#^\^?((?:index\.php/)?(?:language/)?)(\(([^()]+)\)/)?((?:' . preg_quote($front, '#') . ')?)' . preg_quote($registered_slug, '#') . '(?=[/(])#';
            $query_pattern = '#[?&](?:post_type=' . $post_type . '(?:&|$)|attachment=' . ($object->query_var ? '|' . preg_quote($object->query_var, '#') . '=' : '') . ')#';
            
            foreach ($rules as $regex => $query) {
                if (!is_string($query) || !preg_match($path_pattern, $regex, $parts) || !preg_match($query_pattern, $query)) {
                    continue;
                }
                
                list($match, $root, $prefix, $prefix_languages, $rule_front) = $parts;
                $rest = substr($regex, strlen($match));
                $is_archive = strpos($query, 'post_type=') !== false && strpos($query, 'name=') === false;
                
                foreach ($prefix ? array_intersect(explode('|', $prefix_languages), $languages) : $unprefixed as $lang) {
                    if (empty($translations[$lang]) || $translations[$lang] === $registered_slug) {
                        continue;
                    }
                    
                    // Non-Latin slugs are saved URL-encoded, but rules are matched against the decoded URL
                    $path = $rule_front . preg_quote(urldecode($translations[$lang]), '#') . $rest;
                    
                    // Leave the URL to another archive that already uses it
                    $existing = $root . $prefix . $path;
                    if ($is_archive && isset($rules[$existing])) {
                        $new_rules[$existing] = $rules[$existing];
                        continue;
                    }
                    
                    $query_with_marker = $query . '&' . self::RULE_MARKER . '=' . $post_type;
                    // The leading ^ keeps these rules from replacing an existing rule for the same URL
                    $new_rules['^' . $root . ($prefix ? "($lang)/" : '') . $path] = $query_with_marker;
                    
                    // Version 1.1.0 opened posts under the language code even when links hide it
                    if (!$prefix && !$is_archive) {
                        $new_rules['^' . $root . $lang . '/' . $path] = $query_with_marker;
                    }
                }
            }
        }
        
        return $new_rules + $rules;
    }
    
    /**
     * Leave out the rules added by this plugin while looking for other content.
     */
    public function filter_own_rules($rules) {
        if (!$this->hide_own_rules || !is_array($rules)) {
            return $rules;
        }
        
        return array_filter($rules, function ($query) {
            return !is_string($query) || strpos($query, self::RULE_MARKER . '=') === false;
        });
    }
    
    /**
     * Keep serving a page or post that already lives at a translated URL, such as
     * a page used as the archive, unless the URL matches a post of the post type.
     */
    public function prefer_existing_content($query_vars) {
        global $wp;
        
        if (!preg_match('#(?:^|&)' . self::RULE_MARKER . '=([^&]+)#', (string) $wp->matched_query, $matches)) {
            return $query_vars;
        }
        
        $post_type = $matches[1];
        if (!empty($query_vars['name']) && get_page_by_path($query_vars['name'], OBJECT, $post_type)) {
            return $query_vars;
        }
        
        $this->hide_own_rules = true;
        $post_id = url_to_postid(home_url($wp->request));
        $this->hide_own_rules = false;
        
        // url_to_postid() does not return the page that lists the blog posts
        $posts_page = (int) get_option('page_for_posts');
        if (!$post_id && $posts_page && untrailingslashit(get_permalink($posts_page)) === home_url(preg_replace('#/page/\d+$#', '', $wp->request))) {
            $post_id = $posts_page;
        }
        
        if (!$post_id) {
            return $query_vars;
        }
        
        $post = get_post($post_id);
        unset($query_vars['post_type'], $query_vars['name'], $query_vars['attachment']);
        unset($query_vars[get_post_type_object($post_type)->query_var]);
        
        if ($post->post_type === 'page') {
            $query_vars['page_id'] = $post_id;
        } else {
            $query_vars['post_type'] = $post->post_type;
            $query_vars['p'] = $post_id;
        }
        
        // Page number of content split with <!--nextpage-->
        if (empty($query_vars['paged']) && preg_match('#/(\d+)$#', $wp->request, $matches) && $matches[1] !== $post->post_name) {
            $query_vars['page'] = $matches[1];
        }
        return $query_vars;
    }
    
    /**
     * Refresh the rewrite rules once per version. Replacing the plugin files does
     * not run the activation hook.
     */
    public function refresh_rules_after_update() {
        if (get_option('custom_polylang_slugs_version') === self::VERSION || !function_exists('pll_default_language') || !pll_default_language()) {
            return;
        }
        
        update_option('custom_polylang_slugs_version', self::VERSION);
        flush_rewrite_rules(false);
    }
    
    public static function activate() {
        if (!get_option('custom_polylang_slugs_installed')) {
            $default_settings = array();
            update_option('custom_polylang_slugs_installed', true);
            add_option('custom_polylang_slugs_settings', $default_settings);
        }
        // This plugin's rules are not available yet, so refresh them on the next request
        delete_option('custom_polylang_slugs_version');
        flush_rewrite_rules(false);
    }
    
    public static function uninstall() {
        delete_option('custom_polylang_slugs_installed');
        delete_option('custom_polylang_slugs_settings');
        delete_option('custom_polylang_slugs_version');
        flush_rewrite_rules(false);
    }
}

add_action('plugins_loaded', array('Custom_Polylang_Slugs', 'get_instance'));

register_activation_hook(__FILE__, array('Custom_Polylang_Slugs', 'activate'));
register_uninstall_hook(__FILE__, array('Custom_Polylang_Slugs', 'uninstall')); 