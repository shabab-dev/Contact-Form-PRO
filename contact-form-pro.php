<?php
/**
 * Plugin Name: Contact Form PRO
 * Description: A simple plugin for custom contact form.
 * Version: 1.0.0
 * Author: Shabab
 * Plugin URI: https://shabab.dev/
 * Author URI: https://shabab.dev/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: cfpro
*/

//prevent Direct Access
if( ! defined('ABSPATH')){
    exit;
}

define('CFPRO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('CFPRO_PLUGIN_PATH', plugin_dir_path(__FILE__));

class CfproInit{
    public function __construct()
    {
        $this-> includes();
        $this-> init();
        add_action('wp_enqueue_scripts',[$this,'load_scripts']);
        add_action('admin_enqueue_scripts',[$this,'load_admin_scripts']);
        add_action('admin_menu', [$this,'cfpro_register_menu']);
        add_filter("plugin_action_links_" . plugin_basename(__FILE__),[$this,'cfpro_custm_activation_page_function']);
    }

    public function includes(){
        require_once( CFPRO_PLUGIN_PATH .'includes/class-contact-form.php');
        require_once( CFPRO_PLUGIN_PATH .'includes/class-cpt.php');
        require_once( CFPRO_PLUGIN_PATH .'includes/class-restapi.php');
    }

    public function init(){
        new ContactForm();
        new Cpt();
        new RestAppi();
    }

    public function load_admin_scripts($hook_suffix){
        wp_enqueue_script('CFPRO-repeater-admin',CFPRO_PLUGIN_URL.'assets/js/repeater-script.js',[],time(),true);
        wp_enqueue_style('CFPRO-repeater-style',CFPRO_PLUGIN_URL.'assets/css/repeater-style.css',[], time(), 'all' );
        // Get the current screen object
        $screen = get_current_screen();
        $cpt_name = 'cfp_form';
        if ( 'edit.php' === $hook_suffix && $cpt_name === $screen->post_type ) {
            wp_enqueue_style('CFPRO-admin-style',CFPRO_PLUGIN_URL.'assets/css/admin-cpt-styles.css',[], time(), 'all' );
            wp_enqueue_script('CFPRO-admin',CFPRO_PLUGIN_URL.'assets/js/admin.js',[],time(),true);
        }
        if ( 'toplevel_page_cfpro-page' === $hook_suffix ) {
            wp_enqueue_style('CFPRO-admin-dashboard',CFPRO_PLUGIN_URL.'assets/css/admin-dashboard.css',[], time(), 'all' );
            wp_enqueue_script('CFPRO-chart',CFPRO_PLUGIN_URL.'assets/js/chart.js',[],time(),true);
            wp_enqueue_script('CFPRO-admin-dashboard',CFPRO_PLUGIN_URL.'assets/js/cfpro-dashboard.js',['CFPRO-chart'],time(),true);
        }


    }

    public function load_scripts(){
        wp_enqueue_style('CFPRO-style',CFPRO_PLUGIN_URL.'assets/css/frontend.css',[], time(), 'all' );
        wp_enqueue_script('CFPRO-main',CFPRO_PLUGIN_URL.'assets/js/main.js',[],time(),true);
        wp_enqueue_script('CFPRO-sweetalert',CFPRO_PLUGIN_URL.'assets/js/sweetalert2@11.js',[],time(),true);
        $contactNonce = wp_create_nonce('contact');
        $admin_ajax_url = admin_url('admin-ajax.php');
        wp_localize_script('CFPRO-main','cfpro',['ajax_url' => $admin_ajax_url , 'contactNonce' => $contactNonce]);
    }

    public function cfpro_register_menu(){
        add_menu_page(
            'Contact Form PRO',
            'Contact Form PRO',
            'manage_options',
            'cfpro-page',
            [$this,'cfp_main_page'],
            'dashicons-admin-generic',
            25
        );

        if (class_exists('Cpt')) {
            // CPT Forms
            add_submenu_page(
                'cfpro-page', // parent slug
                'Forms',
                'All Forms',
                'manage_options',
                'edit.php?post_type=cfp_form'
            );

            // CPT Submissions
            add_submenu_page(
                'cfpro-page',
                'Submissions',
                'Submissions',
                'manage_options',
                'edit.php?post_type=cfp_submission'
            );
        }

    }

    function cfp_main_page() {
        $response = wp_remote_get(home_url('/wp-json/cfp-data/v1/cfp'),[
            'timeout' => 15,
        ]);

        if(is_wp_error($response)){
            return [];
        }
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body,true);
        ?>
            <div class="form_box">
                <div class="form_box_header">
                    <h4><?php echo esc_html__('Hello! from Contact Form PRO.','cfpro'); ?> </h4>
                    <div id="ele-toast-notice"></div>
                </div>
                <div class="form_box_content">
                    <div class="form-wrapper">
                        <div class="form-widgets-grid" style="display:grid;grid-template-columns:repeat(2,1fr);gap:20px;">
                            <div class="grid-one" style="border:1px solid #dfdfdf; padding: 20px; width: 780px; min-height: 600px;">
                                <div class="dashboard-container">
                                    <div class="header-card glass-card">
                                        <h2>At a Glance</h2>
                                        <i class="dashicons dashicons-forms" aria-hidden="true"></i>
                                        <div class="button-groups">
                                            <a class="glass-button" href="<?php echo esc_url(admin_url('/edit.php?post_type=cfp_form')) ?>">All Forms</a>
                                            <a class="glass-button" href="<?php echo esc_url(admin_url('/post-new.php?post_type=cfp_form')) ?>">Create Form</a>
                                            <a class="glass-button" href="<?php echo esc_url(admin_url('/edit.php?post_type=cfp_submission')) ?>">Submissions</a>
                                        </div>
                                    </div>

                                    <div class="data-cards-grid">
                                        <div class="data-card glass-card">
                                            <h3>Submissions</h3>
                                            <div class="data-content">
                                                <i class="dashicons dashicons-book" aria-hidden="true"></i>
                                                <span class="data-number"><?php echo esc_html($data['total_submissions'] ?? 0 ); ?></span>
                                            </div>
                                        </div>

                                        <div class="data-card glass-card">
                                            <h3>Forms</h3>
                                            <div class="data-content">
                                                <i class="dashicons dashicons-admin-page" aria-hidden="true"></i>
                                                <span class="data-number"><?php echo esc_html($data['total_forms'] ?? 0 ); ?></span>
                                            </div>
                                        </div>

                                        <div class="data-card glass-card">
                                            <h3>Unique Leads</h3>
                                            <div class="data-content">
                                                <i class="dashicons dashicons-businessman" aria-hidden="true"></i>
                                                <span class="data-number"><?php echo esc_html($data['unique_leads'] ?? 0 ); ?></span>
                                            </div>
                                        </div>

                                        <div class="data-card glass-card">
                                            <h3>Todays</h3>
                                            <div class="data-content">
                                                <i class="dashicons dashicons-calendar-alt" aria-hidden="true"></i>
                                                <span class="data-number"><?php echo esc_html($data['today_entries'] ?? 0 ); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="grid-two" style="border:1px solid #dfdfdf; padding: 20px; width: 780px;">
                                <div class="cfp-chart-wrapper">
                                    <canvas id="chart-wrapper"></canvas>
                                    <div class="cfp-chart-overlay">Minimum Submission required for Chart View…</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php
    }

    /*Control pagee reedirect*/
    public function cfpro_custm_activation_page_function($links){
        $custom_link = [
            '<a href="'.admin_url('post-new.php?post_type=cfp_form').'">Create!!</a>'
        ];
        
        return array_merge($links,$custom_link);
    }

}

new CfproInit();