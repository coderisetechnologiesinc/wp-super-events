<?php

if (!defined('ABSPATH')) {
    exit;
}

function servv_check_in_ticket($request)
{
    $body = $request->get_json_params();
    if (!isset($body['ticket_token']) || !is_string($body['ticket_token']) || $body['ticket_token'] === '') {
        return new WP_Error('servv_ticket_token', 'Send ticket_token in the JSON request body.', ['status' => 400]);
    }
    $data = ['ticket_token' => $body['ticket_token']];
    $occurrenceId = $request->get_param('occurrence_id');
    if ($occurrenceId !== null) {
        $data['occurrence_id'] = $occurrenceId;
    }
    return servv_send_ticket_check_in($request, $data);
}

function servv_update_ticket_check_in($request)
{
    $path = $request->get_url_params();
    $data = [
        'registrant_pk_id' => (int) $path['registrant_id'],
        'undo' => !rest_sanitize_boolean($request->get_param('checked_in')),
    ];
    if ($data['undo']) {
        $checkInId = (int) $request->get_param('check_in_id');
        if ($checkInId <= 0) {
            return new WP_Error('servv_check_in_id', 'Send the check_in_id to undo a check-in.', ['status' => 400]);
        }
        $data['check_in_id'] = $checkInId;
    }
    return servv_send_ticket_check_in($request, $data);
}

function servv_send_ticket_check_in($request, $data)
{
    $postId = (int) $request['post_id'];
    if ((get_post_meta($postId, 'servv_event_location_type', true) ?: 'offline') !== 'offline') {
        return new WP_Error('servv_event_selection', 'Check-in is available for offline events.', ['status' => 400]);
    }
    $data['event_id'] = (int) get_post_meta($postId, 'servv_event_id', true);
    if ($data['event_id'] <= 0) {
        return new WP_Error('servv_event_selection', 'Invalid event post.', ['status' => 404]);
    }
    try {
        $result = servvSendApiRequest('/wordpress/tickets/check-in', $data, 'POST');
        if (!is_array($result) || !isset($result['status'])) {
            return new WP_Error('servv_ticket_check_in_failed', 'Invalid check-in response.', ['status' => 502]);
        }
        return new WP_REST_Response($result, 200, ['Cache-Control' => 'no-store']);
    } catch (Exception $e) {
        $status = $e->getCode();
        return new WP_Error('servv_ticket_check_in_failed', 'Check-in request failed.', [
            'status' => $status >= 400 && $status < 500 ? $status : 502,
        ]);
    }
}

function servv_get_registrant_qr($request)
{
    $postId = (int) $request['post_id'];
    $eventId = (int) get_post_meta($postId, 'servv_event_id', true);
    if ($eventId <= 0 || (get_post_meta($postId, 'servv_event_location_type', true) ?: 'offline') !== 'offline') {
        return new WP_Error('servv_registrant_qr', 'Registrant QR is unavailable.', ['status' => 404]);
    }

    $path = $request->get_url_params();
    $registrantId = (int) $path['registrant_id'];
    try {
        $result = servvSendApiRequest('/offline/meetings/'.$eventId.'/registrants/'.$registrantId.'/qr', [], 'POST');
        if (empty($result['ticket_token'])) {
            return new WP_Error('servv_registrant_qr', 'Invalid QR response.', ['status' => 502]);
        }
        return new WP_REST_Response($result, 200, ['Cache-Control' => 'no-store']);
    } catch (Exception $e) {
        $status = $e->getCode();
        return new WP_Error('servv_registrant_qr', 'Registrant QR is unavailable.', [
            'status' => $status >= 400 && $status < 500 ? $status : 502,
        ]);
    }
}
