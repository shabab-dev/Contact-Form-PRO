<?php

class Cpt{
    function __construct(){
        add_action('init',[$this,'configure_cpts']);
		//configure wp custom metabox for cfp_form cpt
		add_action( 'add_meta_boxes',[$this,'cfp_add_design_style_metabox'] );
		//save cfp_form cpt meta data
		add_action( 'save_post_cfp_form', [$this, 'cfp_save_design_style'] );
		add_action( 'save_post_cfp_form', [$this, 'cfp_save_save_repeater_data'] );
		//add column and display function for cfp_submission cpt
        add_action('manage_cfp_form_posts_columns',[$this,'add_additional_columns_on_cfp_form']);
		add_action('manage_cfp_form_posts_custom_column', [$this, 'display_column_data_on_cfp_form'], 10, 2);


		//configure wp custom metabox for cfp_submission cpt
		add_action('add_meta_boxes',[$this,'submission_register_metabox']);
		//add column and display function for cfp_submission cpt
        add_action('manage_cfp_submission_posts_columns',[$this,'add_additional_columns']);
		add_action('manage_cfp_submission_posts_custom_column', [$this, 'display_column_data'], 10, 2);
		//enable pagination for cfp_submission post table
		add_filter('edit_cfp_submission_per_page', [$this,'enable_custom_pagination']);
		//defie sortable colum
		add_filter('manage_edit-cfp_submission_sortable_columns', [$this, 'sortable_columns']);
		add_action('pre_get_posts', [$this, 'sort_data']);
		//Add export button
        add_action('manage_posts_extra_tablenav',[$this, 'add_export_btn_on_gui']);
        //generate csv file
        add_action('admin_init',[$this,'generate_csv_data']);

    }

    public function configure_cpts(){

	/**
	 * Post Type: Forms.
	 */

	$labels = [
		"name" => esc_html__( "Forms", "cfpro" ),
		"singular_name" => esc_html__( "Form", "cfpro" ),
		'search_items' => __( 'Search on Forms', "cfpro" ),
		'add_new_item' => __( 'Add New Form', 'cfpro' ),
	];

	$args = [
		"label" => esc_html__( "Forms", "cfpro" ),
		"labels" => $labels,
		"description" => "",
		"public" => false,
		"publicly_queryable" => false,
		"show_ui" => true,
		"show_in_rest" => true,
		"rest_base" => "",
		"rest_controller_class" => "WP_REST_Posts_Controller",
		"rest_namespace" => "wp/v2",
		"has_archive" => false,
		"show_in_menu" => false,
		"show_in_nav_menus" => false,
		"delete_with_user" => false,
		"exclude_from_search" => false,
		"capability_type" => "post",
		"map_meta_cap" => true,
		"hierarchical" => false,
		"can_export" => false,
		"rewrite" => [ "slug" => "cfp_form", "with_front" => true ],
		"query_var" => true,
		"menu_icon" => "dashicons-admin-page",
		"supports" => [ "title" ],
		"show_in_graphql" => false,
	];

	register_post_type( "cfp_form", $args );

	//register post meta fields
	register_post_meta( 'cfp_form', 'meta_cfp_design_style', array(
        'type'              => 'string',
        'single'            => true,
        'sanitize_callback' => 'sanitize_text_field',
        'auth_callback'     => function() {
            return current_user_can( 'edit_posts' );
        }
    ) );

	/**
	 * Post Type: Submissions.
	 */

	$labels = [
		"name" => esc_html__( "Submissions", "cfpro" ),
		"singular_name" => esc_html__( "Submission", "cfpro" ),
		'search_items' => __( 'Search on Submission' )
	];

	$args = [
		"label" => esc_html__( "Submissions", "cfpro" ),
		"labels" => $labels,
		"description" => "",
		"public" => false,
		"publicly_queryable" => false,
		"show_ui" => true,
		"show_in_rest" => false,
		"rest_base" => "",
		"rest_controller_class" => "WP_REST_Posts_Controller",
		"rest_namespace" => "wp/v2",
		"has_archive" => false,
		"show_in_menu" => false,
		"show_in_nav_menus" => false,
		"delete_with_user" => false,
		"exclude_from_search" => false,
		"capability_type" => "post",
		'capabilities' => [
			'create_posts' => 'do_not_allow',
		],
		"map_meta_cap" => true,
		"hierarchical" => false,
		"can_export" => false,
		"rewrite" => [ "slug" => "cfp_submission", "with_front" => true ],
		"query_var" => true,
		"menu_icon" => "dashicons-editor-table",
		"supports" => [ "title","editor" ],
		"show_in_graphql" => false,
	];

	register_post_type( "cfp_submission", $args );

	//register post meta fields

    register_post_meta( 'cfp_submission', 'meta_submission_name', [
        'type' => 'string',
        'single' => true,
        'show_in_rest' => true,
    ]);

    register_post_meta( 'cfp_submission', 'meta_submission_email', [
        'type' => 'string',
        'single' => true,
        'show_in_rest' => true,
    ]);

    register_post_meta( 'cfp_submission', 'meta_form_id', [
        'type' => 'string',
        'single' => true,
        'show_in_rest' => true,
    ]);

    }

	// Metabox configured for cfp_form post type
	function cfp_add_design_style_metabox() {
		add_meta_box(
			'cfp_design_style',
			'Form Design Style',
			[$this,'cfp_design_style_metabox_cb'],
			'cfp_form',
			'normal',
			'default'
		);
		add_meta_box(
			'cfp_form_repeater_meta_box',
			'Add Prefered Form Fields',
			[$this,'custom_repeater_meta_box_html'],
			'cfp_form',
			'normal',
			'default'
    	);
	}

	//callbac ui function for style
	public function cfp_design_style_metabox_cb( $post ) {

		// Get saved value
		$value = get_post_meta( $post->ID, '_cfp_design_style', true );

		// If empty, set default = normal
		if ( empty( $value ) ) {
			$value = 'normal';
		}

		$options = array(
			'elegant' => esc_html__( "Elegant", "cfpro" ),
			'amazing' => esc_html__( "Amazing", "cfpro" ),
			'modern'  => esc_html__( "Modern", "cfpro" ),
			'minimal' => esc_html__( "Minimal", "cfpro" ),
			'normal'  => esc_html__( "Normal", "cfpro" ),
		);

		wp_nonce_field( 'cfp_save_design_style', 'cfp_design_style_nonce' );

		echo '<div style="margin-top:10px;display:flex;flex-direction:row;gap:10px">';

		foreach ( $options as $key => $label ) {
			printf(
				'<p><label><input type="radio" name="cfp_design_style" value="%s" %s> %s</label></p>',
				esc_attr( $key ),
				checked( $value, $key, false ),
				esc_html( $label )
			);
		}

		echo '</div>';
	}

	//generate form fields repeater UI
	public function custom_repeater_meta_box_html($post){
	wp_nonce_field('custom_repeater_nonce_action', 'custom_repeater_nonce');

    $stored = get_post_meta($post->ID, '_custom_repeater_data', true);

    // Default 3 rows only if no previous data exists
    if (!is_array($stored) || empty($stored)) {
        $stored = [
            [
                'label'    => 'Name',
                'type'     => 'text',
                'required' => 1,
            ],
            [
                'label'    => 'Email',
                'type'     => 'email',
                'required' => 1,
            ],
            [
                'label'    => 'Message',
                'type'     => 'textarea',
                'required' => 1,
            ],
        ];
    }
    ?>

    <div id="repeater-container">
        <?php foreach ($stored as $index => $field): ?>
            <?php
                $label    = $field['label'] ?? '';
                $type     = $field['type'] ?? 'text';
                $required = !empty($field['required']) ? 1 : 0;
            ?>

            <div class="repeater-row">

                <!-- Label -->
				<div class="field-type-label">
				<h4><?php echo esc_html__( "Add Label:", "cfpro" ); ?></h4>
                <input type="text"
                       name="repeater_data[<?php echo $index; ?>][label]"
                       value="<?php echo esc_attr($label); ?>"
                       placeholder="Label">
				</div>
                <!-- Radio field type -->
                <div class="field-type-options">
					<h4><?php echo esc_html__( "Definition Type:", "cfpro" ); ?></h4>
                    <?php
                    $types = ['text','email','url','number','textarea'];
                    foreach ($types as $t): ?>
                        <label>
                            <input type="radio"
                                   name="repeater_data[<?php echo $index; ?>][type]"
                                   value="<?php echo $t; ?>"
                                   <?php checked($type, $t); ?>>
                            <?php echo ucfirst($t); ?>
                        </label>
                    <?php endforeach; ?>
                </div>

                <!-- Required toggle -->
                <label style="margin-right:20px;">
                    <input type="checkbox"
                           name="repeater_data[<?php echo $index; ?>][required]"
                           value="1"
                           <?php checked($required, 1); ?>>
                    Required
                </label>

                <button type="button" class="remove-row">Remove</button>

            </div>
        <?php endforeach; ?>
    </div>

    <button type="button" id="add-row">Add Row</button>

    <!-- Row template -->
    <template id="repeater-row-template">
        <div class="repeater-row">
			<div class="field-type-label">
			<h4><?php echo esc_html__( "Add Label:", "cfpro" ); ?></h4>
            <input type="text"
                   name="repeater_data[__INDEX__][label]"
                   placeholder="Label">
			</div>
            <div class="field-type-options">
				<h4><?php echo esc_html__( "Definition Type:", "cfpro" ); ?></h4>
                <label><input type="radio" name="repeater_data[__INDEX__][type]" value="text" checked> Text</label>
                <label><input type="radio" name="repeater_data[__INDEX__][type]" value="email"> Email</label>
                <label><input type="radio" name="repeater_data[__INDEX__][type]" value="url"> URL</label>
                <label><input type="radio" name="repeater_data[__INDEX__][type]" value="number"> Number</label>
                <label><input type="radio" name="repeater_data[__INDEX__][type]" value="textarea"> Textarea</label>
            </div>

            <label style="margin-right:20px;">
                <input type="checkbox"
                       name="repeater_data[__INDEX__][required]"
                       value="1">
                Required
            </label>

            <button type="button" class="remove-row">Remove</button>
        </div>
    </template>

    <?php
	}

	//save mmetabox data for form cfp cpt
	function cfp_save_design_style( $post_id ) {

		// Verify nonce
		if ( ! isset( $_POST['cfp_design_style_nonce'] ) ||
			! wp_verify_nonce( $_POST['cfp_design_style_nonce'], 'cfp_save_design_style' ) ) {
			return;
		}

		// Prevent auto-save overwrite
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;

		// Permission check
		if ( ! current_user_can( 'edit_post', $post_id ) ) return;

		// Save value
		if ( isset($_POST['cfp_design_style']) ) {
			update_post_meta( $post_id, '_cfp_design_style', sanitize_text_field($_POST['cfp_design_style']) );
		}

	}

	//save repeater field data
	function cfp_save_save_repeater_data($post_id){
		if (!isset($_POST['custom_repeater_nonce']) || !wp_verify_nonce($_POST['custom_repeater_nonce'], 'custom_repeater_nonce_action')) {
        	return;
		}

		if (!current_user_can('edit_post', $post_id)) return;
		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

		if (isset($_POST['repeater_data']) && is_array($_POST['repeater_data'])) {

			$sanitized = [];

			foreach ($_POST['repeater_data'] as $row) {

				$label    = sanitize_text_field($row['label']);
				$type     = sanitize_text_field($row['type']);
				$required = isset($row['required']) ? 1 : 0;

				// Validate type
				if (!in_array($type, ['text','email','url','number','textarea'])) {
					$type = 'text';
				}

				// Skip empty rows
				if (empty($label)) continue;

				$sanitized[] = [
					'label'    => $label,
					'type'     => $type,
					'required' => $required,
				];
			}

			update_post_meta($post_id, '_custom_repeater_data', $sanitized);

		} else {
			delete_post_meta($post_id, '_custom_repeater_data');
		}
	}

	// Metabox configured for cfp_submission post type
	public function submission_register_metabox(){
		add_meta_box(
			'submission_details_metabox',
			'Submission Details',
			[$this,'submission_metabox_callback'],
			'cfp_submission',
			'normal',
			'default'
    	);
	}

	//callback ui function
	public function submission_metabox_callback($post){
		//wp_nonce_field();

		$form_id   = get_post_meta( $post->ID, 'meta_form_id', true );
		$name    = get_post_meta( $post->ID, 'meta_submission_name', true );
		$email   = get_post_meta( $post->ID, 'meta_submission_email', true );

		?>
			<p>
				<label><strong>Form ID</strong></label><br>
				<input type="text" name="submission_form_id" value="<?php echo esc_attr( $form_id ); ?>" class="widefat">
			</p>
			<p>
				<label><strong>Name</strong></label><br>
				<input type="text" name="submission_name" value="<?php echo esc_attr( $name ); ?>" class="widefat">
			</p>
			<p>
				<label><strong>Email</strong></label><br>
				<input type="email" name="submission_email" value="<?php echo esc_attr( $email ); ?>" class="widefat">
			</p>
		<?php
	}

	//Add Custom column on cpt form table
	public function add_additional_columns_on_cfp_form($columns){
		unset($columns['date']);
		$columns['cfp_shortcode'] =__('Shortcode','cfpro');
		$columns['date'] = __('Date','cfpro');
		return $columns;
	}
	//function that gennerate data formet for custom column
	public function display_column_data_on_cfp_form($column, $post_id){
		if($column == 'cfp_shortcode'){
			echo '<div class="copy-text">
					<input type="text" class="text" value="[cfp_form id=\''.esc_attr($post_id).'\']" readonly>
					    <button type="button">
							<i class="dashicons dashicons-admin-page"></i>
						</button>
				  </div>';
		}
	}

	//Add Custom column on submission cpt table
	public function add_additional_columns($columns){
		unset($columns['date']);
		$columns['meta_submission_name'] = __('Name','cfpro');
		$columns['meta_submission_email'] = __('Email','cfpro');
		$columns['meta_form_id'] = __('Form ID','cfpro');
		$columns['date'] = __('Date','cfpro');
		return $columns;
	}

	//function that gennerate data formet for custom column
	public function display_column_data($column, $post_id) {
		if ($column == 'meta_submission_name') {
            echo esc_html(get_post_meta($post_id, 'meta_submission_name', true));
        }

        if ($column == 'meta_submission_email') {
            echo esc_html(get_post_meta($post_id, 'meta_submission_email', true));
        }

        if ($column == 'meta_form_id') {
            echo esc_html(get_post_meta($post_id, 'meta_form_id', true));
        }

    }

	//Display pagiation on submission cpt table
	public function enable_custom_pagination() {
		return 10;
	}

	//define sortable colummn
	public function sortable_columns(){
		$columns['meta_submission_name'] = "Name";
        $columns['meta_submission_email'] = "Email";
        $columns['meta_form_id'] = "Form ID";
        $columns['date'] = "Date";
        return $columns;
	}

	//sortable trigger for sortable colummn
    public function sort_data($query) {
        if (!is_admin() || !$query->is_main_query()) {
            return;
        }

        $orderby = $query->get('orderby');
        if ($orderby == 'meta_submission_name' || $orderby == 'meta_submission_email') {
            // $query->set('meta_key', 'submitter_email');
            $query->set('meta_key', $orderby);
            $query->set('orderby', 'meta_value');
        }

    }

	//fuctioon for add export button
    public function add_export_btn_on_gui($which) {
        //run for submission cpt
        if(get_current_screen()->post_type !== 'cfp_submission'){
            return;
        }
		$args = array( 'post_type' => 'cfp_submission' );
		$check_query = new WP_Query( $args );
        if ($which === 'top') {
			if(!$check_query->have_posts()){
				$style= 'display:none';
			}else{
				$style='';
			}
            $url = admin_url('edit.php?post_type=cfp_submission&export_csv=1');
            echo '<a class="button button-primary" style="'.$style.'" href="'.$url.'" >Export CSV</a>';
        }
    }


    //Generate csv file data
    public function generate_csv_data(){
        if (!isset($_GET['export_csv']) || $_GET['export_csv'] != 1) {
            return;
        }

        if (!current_user_can('manage_options')) {
            wp_die('Permission denied');
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=submissions.csv');
       
        $output = fopen('php://output','w');
        fputcsv($output, ['ID','Name','Email','Form ID','Content' ,'Date']);

        $query = new WP_Query([
            'post_type' => 'cfp_submission',
            'posts_per_page' => -1
        ]);

        foreach ($query->posts as $post) {
            fputcsv($output, [
                $post->ID,
                get_post_meta($post->ID, 'meta_submission_name', true),
                get_post_meta($post->ID, 'meta_submission_email', true),
                get_post_meta($post->ID, 'meta_form_id', true),
				$post->post_content,
                $post->post_date,
            ]);
        }

        fclose($output);
        exit;
    }

}
