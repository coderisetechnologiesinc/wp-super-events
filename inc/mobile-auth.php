<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const SERVV_MOBILE_APP_ID = '3f6c1d2a-8e4b-4c7a-9b51-6d0e2f8a7c13';
const SERVV_MOBILE_AUTH_CALLBACK = 'servv-admin://auth-callback';

add_action('admin_enqueue_scripts', 'servv_mobile_auth_enqueue_styles');
add_filter('admin_body_class', 'servv_mobile_auth_body_class');

function servv_is_mobile_auth_page($hookSuffix = null)
{
    global $pagenow;
    $page = $hookSuffix ?? $pagenow;
    $appId = isset($_REQUEST['app_id']) ? sanitize_text_field(wp_unslash($_REQUEST['app_id'])) : '';
    $successUrl = isset($_REQUEST['success_url']) ? wp_unslash($_REQUEST['success_url']) : '';
    return $page === 'authorize-application.php'
        && $appId === SERVV_MOBILE_APP_ID
        && $successUrl === SERVV_MOBILE_AUTH_CALLBACK;
}

function servv_mobile_auth_enqueue_styles($hookSuffix)
{
    if (!servv_is_mobile_auth_page($hookSuffix)) {
        return;
    }
    wp_enqueue_style(
        'servv-ui-font',
        'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap',
        [],
        null
    );
    wp_enqueue_style(
        'servv-mobile-auth',
        plugins_url('mobile-auth.css', dirname(__DIR__).'/servv.php'),
        ['servv-ui-font'],
        SERVV_PLUGIN_VERSION
    );
}

function servv_mobile_auth_body_class($classes)
{
    return servv_is_mobile_auth_page() ? $classes.' servv-mobile-auth' : $classes;
}
