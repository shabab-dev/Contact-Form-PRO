<?php

class RestAppi{
    public function __construct()
    {
        add_action('rest_api_init',[$this,'register_routes']);
    }

    public function register_routes(){
        register_rest_route('cfp-data/v1','/cfp',[
            'method' => 'GET',
            'callback' => [$this, 'get_cfp_data'],
            'permissio_callback' => '__retur_true'
        ]);

        register_rest_route('cfp-data/v1','/submissions',[
            'method' => 'GET',
            'callback' => [$this, 'get_submissions_data'],
            'permissio_callback' => '__retur_true'
        ]);
    }

    public function get_cfp_data($request){
        $message = [
            'message' => 'Hello from CFP plugis rest class',
            'status' => 'success'
        ];
        return new WP_REST_Response($message,200);
    }

    public function get_submissions_data($request){
        $data =[];
        return new WP_REST_Response($data,200);
    }

}