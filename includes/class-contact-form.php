<?php

class ContactForm{
    public function __construct()
    {
        add_shortcode('cfp_form', [$this,'render_pro_form']);
        //wp ajax handelar remaining for frontend form submission.
        add_action('wp_ajax_cfp_frnt_submission',[$this,'process_frm_data']);
        add_action('wp_ajax_nopriv_cfp_frnt_submission',[$this,'process_frm_data']);
    }

     /**
     * Shortcode Renderer
     * Usage: [cfp_form id="POST_ID"]
     */
    public function render_pro_form($atts){
        $atts = shortcode_atts([
                'id' => ''
            ], $atts);

        $post_id = intval($atts['id']);
        if(!$post_id){
            return "<p>Form Not Found!</p>";
        }

        // Design style (normal by default)
        $design_style = get_post_meta($post_id, '_cfp_design_style', true);
        if(!$design_style){ $design_style = 'normal'; }

        // Repeater fields
        $repeater = get_post_meta($post_id, '_custom_repeater_data', true);
        if(!is_array($repeater)){
            return "<p>No fields found for this form!</p>";
        }

        ob_start();
        ?>
        <form id="cfpro-form"
                class="<?php echo esc_attr($design_style); ?>"
                data-form-id="<?php echo esc_attr($post_id); ?>">

                <input type="hidden" name="form_id" value="<?php echo esc_attr($post_id); ?>">

                <?php foreach($repeater as $row):

                    $label    = esc_html($row['label']);
                    $type     = esc_attr($row['type']);
                    $required = !empty($row['required']) ? 'required' : '';
                    $name     = sanitize_title($label);

                ?>

                    <label><?php echo $label; ?></label>

                    <?php if($type === 'textarea'): ?>
                        <textarea name="<?php echo $name; ?>" <?php echo $required; ?>></textarea>
                    <?php else: ?>
                        <input type="<?php echo $type; ?>"
                            name="<?php echo $name; ?>"
                            <?php echo $required; ?>>
                    <?php endif; ?>

                <?php endforeach; ?>

                <button type="submit">Submit</button>

            </form>
            <div id="cfpro-form-result" class="<?php echo esc_attr($design_style); ?>"></div>
        <?php
        return ob_get_clean();
    }

public function process_frm_data(){

    if(!wp_verify_nonce($_POST['nonce'], 'contact')){
        wp_send_json_error('Security verification failed.');
    }

    $form_id = intval($_POST['form_id']);
    if(!$form_id){
        wp_send_json_error('Invalid form reference.');
    }

    // Get repeater data
    $repeater = get_post_meta($form_id, '_custom_repeater_data', true);
    if(!is_array($repeater)){
        wp_send_json_error('Form configuration missing.');
    }

    $body_content = "";
    $meta_name    = "";
    $meta_email   = "";

    // Loop through dynamic fields
    foreach($repeater as $row){

        $label    = sanitize_text_field($row['label']);
        $name     = sanitize_title($label);
        $required = !empty($row['required']);

        // Required field check
        if($required && empty($_POST[$name])){
            wp_send_json_error("Please fill required field: $label");
        }

        // Collect value
        $value = isset($_POST[$name]) ? sanitize_text_field($_POST[$name]) : '';

        if(strtolower($label) === 'name'){
            $meta_name = $value;
        }
        elseif(strtolower($label) === 'email'){
            $meta_email = $value;
        }
        else{
            $body_content .= "$label: $value\n";
        }

    }

    // Prepare submission post data
    $post_data = [
        'post_title'   => "Submission from $meta_name",
        'post_status'  => 'private',
        'post_type'    => 'cfp_submission',
        'post_content' => $body_content
    ];

    $post_id = wp_insert_post($post_data);

    if(!$post_id){
        wp_send_json_error('Submission failed.');
    }

    // Save special mapped meta
    if(!empty($meta_name)){
        update_post_meta($post_id, 'meta_submission_name', $meta_name);
    }

    if(!empty($meta_email)){
        update_post_meta($post_id, 'meta_submission_email', $meta_email);
    }

    // Save form reference
    update_post_meta($post_id, 'meta_form_id', $form_id);

    wp_send_json_success('Form submitted successfully!');
}


}