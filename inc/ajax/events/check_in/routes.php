<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action('rest_api_init', function () {
    register_rest_route(servv_plugin_get_config('plugin_api_namespace'), '/event/(?P<post_id>\d+)/tickets/check-in', [
        'methods' => 'POST',
        'callback' => 'servv_check_in_ticket',
        'permission_callback' => 'servv_validate_ajax_post_update_permissions',
        'args' => [
            'occurrence_id' => [
                'required' => false,
            ],
            'ticket_token' => [
                'required' => true,
                'type' => 'string',
                'minLength' => 1,
                'maxLength' => 256,
            ],
        ],
    ]);

    register_rest_route(servv_plugin_get_config('plugin_api_namespace'), '/event/(?P<post_id>\d+)/registrants/(?P<registrant_id>\d+)/check-in', [
        'methods' => 'PATCH',
        'callback' => 'servv_update_ticket_check_in',
        'permission_callback' => 'servv_validate_ajax_post_update_permissions',
        'args' => [
            'checked_in' => [
                'required' => true,
                'type' => 'boolean',
            ],
            'check_in_id' => [
                'required' => false,
                'type' => 'integer',
                'minimum' => 1,
            ],
        ],
    ]);

    register_rest_route(servv_plugin_get_config('plugin_api_namespace'), '/event/(?P<post_id>\d+)/registrants/(?P<registrant_id>\d+)/qr', [
        'methods' => 'POST',
        'callback' => 'servv_get_registrant_qr',
        'permission_callback' => 'servv_validate_ajax_post_update_permissions',
    ]);
});
