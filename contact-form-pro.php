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
            wp_enqueue_style('CFPRO-admin-style',CFPRO_PLUGIN_URL.'assets/css/admin-style.css',[], time(), 'all' );
            wp_enqueue_script('CFPRO-admin',CFPRO_PLUGIN_URL.'assets/js/admin.js',[],time(),true);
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
        ?>
            <h3><?php echo esc_html__('Hello! from Contact Form PRO.','cfpro');?></h3>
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