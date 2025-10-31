//custom  transfer contact form7 to  our api
add_action('wpcf7_mail_sent', 'send_cf7_data_to_custom_api');

function send_cf7_data_to_custom_api($contact_form) {
    $submission = WPCF7_Submission::get_instance();
    if (!$submission) {
        return;
    }

    $data = $submission->get_posted_data();

    // --- Get CF7 fields ---
    $name   = sanitize_text_field($data['your-name'] ?? '');
    $email  = sanitize_email($data['your-email'] ?? '');
    $phone  = sanitize_text_field($data['Phone-Number'] ?? '');

    // --- Get current page URL ---
    $current_url = '';
    if (method_exists($submission, 'get_meta')) {
        $current_url = $submission->get_meta('url');
    }
    if (empty($current_url)) {
        $current_url = home_url();
    }

    // --- API endpoint ---
    $api_url = 'https://book.praanavaidya.com/wp-json/custom/v1/form-submit';

    // --- Data to send (plain data version) ---
    $body = [
        'form_type'       => 'newsletter',
        'name'            => $name,
        'email'           => $email,
        'phone'           => $phone,
        'subscribed_from' => $current_url,
    ];

    // --- Send request ---
    $response = wp_remote_post($api_url, [
        'headers' => [
            'Content-Type' => 'application/json',
        ],
        'body'    => wp_json_encode($body),
        'timeout' => 20,
    ]);

    // --- Handle errors ---
    if (is_wp_error($response)) {
        error_log('CF7 → Custom API error: ' . $response->get_error_message());
    } else {
        $code = wp_remote_retrieve_response_code($response);
        if ($code !== 200) {
            error_log('CF7 → Custom API responded with HTTP ' . $code);
        }
    }
}
/**
 * Send Elementor form data to custom API after submission
 */
add_action('elementor_pro/forms/new_record', 'advaitlabs_send_elementor_form_to_api', 10, 2);

function advaitlabs_send_elementor_form_to_api($record, $handler) {
    // Make sure it's an Elementor form
    if ('form' !== $record->get_form_settings('form_type')) {
        return;
    }

    // Get form data
    $raw_fields = $record->get('fields');
    $form_data  = [];

    foreach ($raw_fields as $id => $field) {
        $form_data[$id] = sanitize_text_field($field['value']);
    }

    // Add useful metadata
    $form_data['page_source'] = esc_url($_SERVER['HTTP_REFERER'] ?? home_url());
    $form_data['form_name']   = sanitize_text_field($record->get_form_settings('form_name'));
    $form_data['site']        = home_url();

    // --- Prepare body for your API ---
    $body = [
        'form_type'       => 'elementor',
        'subscribed_from' => $form_data['page_source'],
        'fields'          => $form_data,
    ];

    // --- API endpoint ---
    $api_url = 'https://book.praanavaidya.com/wp-json/custom/v1/form-submit';

    // --- Send the data ---
    $response = wp_remote_post($api_url, [
        'headers' => [
            'Content-Type' => 'application/json',
        ],
        'body'    => wp_json_encode($body),
        'timeout' => 20,
    ]);

    // --- Optional: Log errors ---
    if (is_wp_error($response)) {
        error_log('Elementor → Custom API Error: ' . $response->get_error_message());
    } else {
        $status_code = wp_remote_retrieve_response_code($response);
        error_log('Elementor → Custom API HTTP Code: ' . $status_code);
    }
}
