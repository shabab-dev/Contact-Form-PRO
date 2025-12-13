<?php

class RestAppi{
    public function __construct()
    {
        add_action('rest_api_init',[$this,'register_routes']);
    }

    public function register_routes(){
        register_rest_route('cfp-data/v1','/cfp',[
            'method' => 'GET',
            'callback' => [$this, 'get_cfp_glance_data'],
            'permissio_callback' => '__retur_true'
        ]);

        register_rest_route('cfp-data/v1','/submissions',[
            'method' => 'GET',
            'callback' => [$this, 'get_total_entries_via_formid_data'],
            'permissio_callback' => '__retur_true'
        ]);
    }

    public function get_cfp_glance_data($request){
        global $wpdb;
        $data = [
            'total_submissions' => (int) $wpdb->get_var("
                SELECT COUNT(*) FROM {$wpdb->posts}
                WHERE post_type = 'cfp_submission'
                AND post_status = 'private'
            "),

            'total_forms' => (int) $wpdb->get_var("
                SELECT COUNT(*) FROM {$wpdb->posts}
                WHERE post_type = 'cfp_form'
                AND post_status = 'publish'
            "),

            'unique_leads' => (int) $wpdb->get_var("
                SELECT COUNT(DISTINCT pm.meta_value)
                FROM {$wpdb->postmeta} pm
                INNER JOIN {$wpdb->posts} p
                    ON pm.post_id = p.ID
                WHERE p.post_type = 'cfp_submission'
                AND p.post_status = 'private'
                AND pm.meta_key = 'meta_submission_email'
            "),

            'today_entries' => (int) $wpdb->get_var("
                SELECT COUNT(*)
                FROM {$wpdb->posts}
                WHERE post_type = 'cfp_submission'
                AND post_status = 'private'
                AND DATE(post_date) = CURDATE()
            ")
        ];

        return new WP_REST_Response($data,200);
    }

    public function get_total_entries_via_formid_data($request){
        global $wpdb;

        $results = $wpdb->get_results("
            SELECT pm.meta_value AS form_id, COUNT(*) AS total_submissions
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p
                ON pm.post_id = p.ID
            WHERE p.post_type = 'cfp_submission'
            AND p.post_status = 'private'
            AND pm.meta_key = 'meta_form_id'
            GROUP BY pm.meta_value
        ");

        $data =[
            'formid' => wp_list_pluck($results,'form_id'),
            'submissions' => wp_list_pluck($results,'total_submissions')
        ];
        return new WP_REST_Response($data,200);
    }

}