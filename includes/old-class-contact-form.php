<?php

class ContactForm{
    public function __construct()
    {
        add_shortcode('cfp_form', [$this,'render_pro_form']);
        //wp ajax handelar remaining for frontend form submission.
        add_action('wp_ajax_cfp_frnt_submission',[$this,'process_frm_data']);
        add_action('wp_ajax_nopriv_cfp_frnt_submission',[$this,'process_frm_data']);
    }

    public function render_pro_form(){

        ob_start();
        ?>
            <form id="cfpro-form">
                <label for="subject">Subject:</label>
                <input type="text" id="subject" name="subject" required><br>
                <label for="name">Name:</label>
                <input type="text" id="name" name="name" required><br>
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required><br>
                <label for="message">Message:</label>
                <textarea id="message" name="message" required></textarea><br>
                <button type="submit">Send Message</button>
            </form>
            <div id="cfpro-form-result"></div>
        <?php
        return ob_get_clean();
    }

    function process_frm_data(){
        //check_ajax_referer('contact','nonce');
        
        $nonce = sanitize_text_field($_POST['nonce']);
        if(!wp_verify_nonce($nonce,'contact')){
            wp_send_json_error('Nonce verification failed');
            return;
        }
        $subject = sanitize_text_field($_POST['subject']);
        $name = sanitize_text_field($_POST['name']);
        $email = sanitize_text_field($_POST['email']);
        $message = sanitize_text_field($_POST['message']);

        if(empty($subject) || empty($name) || empty($email) || empty($message)){
            wp_send_json_error('All Fields are required');
        }

        $post_data = [
            'post_title' => "Form submited from {$name}",
            'post_status' => 'private',
            'post_type' => 'cfp_submission'
        ];

        $post_id = wp_insert_post($post_data);

        if($post_id){
            update_post_meta($post_id, 'meta_submission_subject', $subject);
            update_post_meta($post_id, 'meta_submission_name', $name);
            update_post_meta($post_id, 'meta_submission_email', $email);
            update_post_meta($post_id, 'meta_submission_message', $message);

            wp_send_json_success('Message insert Successfully');
        }else{
            wp_send_json_error('Message insert faild');
        }
    }

}