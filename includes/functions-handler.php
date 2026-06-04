<?php
/**
 * Form submission handler.
 *
 * @package AyudaWP_EU_Withdrawal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Collect and sanitize the withdrawal form fields from the request.
 *
 * The caller is responsible for verifying the nonce before invoking this.
 *
 * @return array Sanitized field values.
 */
function ayudawp_euw_collect_form_data() {

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce is verified by the caller before this runs.
	$data = array(
		'name'    => isset( $_POST['ayudawp_euw_name'] ) ? sanitize_text_field( wp_unslash( $_POST['ayudawp_euw_name'] ) ) : '',
		'email'   => isset( $_POST['ayudawp_euw_email'] ) ? sanitize_email( wp_unslash( $_POST['ayudawp_euw_email'] ) ) : '',
		'order'   => isset( $_POST['ayudawp_euw_order'] ) ? sanitize_text_field( wp_unslash( $_POST['ayudawp_euw_order'] ) ) : '',
		'date'    => isset( $_POST['ayudawp_euw_date'] ) ? sanitize_text_field( wp_unslash( $_POST['ayudawp_euw_date'] ) ) : '',
		'scope'   => isset( $_POST['ayudawp_euw_scope'] ) ? sanitize_key( wp_unslash( $_POST['ayudawp_euw_scope'] ) ) : 'full',
		'details' => isset( $_POST['ayudawp_euw_details'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ayudawp_euw_details'] ) ) : '',
		'privacy' => isset( $_POST['ayudawp_euw_privacy'] ) ? '1' : '',
	);
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	if ( ! in_array( $data['scope'], array( 'full', 'partial' ), true ) ) {
		$data['scope'] = 'full';
	}

	return $data;
}

/**
 * Validate a collected submission.
 *
 * On failure it redirects back with an error code and exits. On success it
 * returns the WooCommerce validation result so the caller can reuse it.
 *
 * @param array $data Sanitized values from ayudawp_euw_collect_form_data().
 * @return array WC validation result: array( 'valid', 'order_id', 'error' ).
 */
function ayudawp_euw_validate_submission( $data ) {

	if ( empty( $data['name'] ) || empty( $data['email'] ) || empty( $data['order'] ) || empty( $data['privacy'] ) ) {
		ayudawp_euw_redirect_with_error( 'fields', $data );
	}

	if ( ! is_email( $data['email'] ) ) {
		ayudawp_euw_redirect_with_error( 'email', $data );
	}

	$wc_validation = ayudawp_euw_validate_wc_order( $data['order'], $data['email'] );

	if ( false === $wc_validation['valid'] ) {
		ayudawp_euw_redirect_with_error( $wc_validation['error'], $data );
	}

	return $wc_validation;
}

/**
 * Step 1: validate the declaration and show the confirmation screen.
 *
 * The request is NOT registered here. Article 11a(3) of Directive 2011/83/EU
 * requires the consumer to confirm the decision through a dedicated
 * confirmation function before the withdrawal is submitted, to prevent its
 * unintended exercise. We stash the validated declaration in a short-lived,
 * single-use transient and redirect to the confirmation screen. Keeping the
 * data server-side (not in the URL or in editable hidden fields) guarantees
 * that what is registered on confirmation is exactly what was validated here.
 *
 * Hooked to admin-post.php for both logged-in and guest users.
 */
function ayudawp_euw_handle_review() {

	// 1. Verify nonce.
	if ( ! isset( $_POST['ayudawp_euw_nonce'] ) ) {
		ayudawp_euw_redirect_with_error( 'nonce' );
		exit;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['ayudawp_euw_nonce'] ) );

	if ( ! wp_verify_nonce( $nonce, 'ayudawp_euw_review_action' ) ) {
		ayudawp_euw_redirect_with_error( 'nonce' );
		exit;
	}

	// 2. Honeypot: if filled, treat as spam.
	if ( ! empty( $_POST['ayudawp_euw_website'] ) ) {
		ayudawp_euw_redirect_with_error( 'spam' );
	}

	// 3. Collect and validate the declaration.
	$data = ayudawp_euw_collect_form_data();

	ayudawp_euw_validate_submission( $data );

	// 4. Stash the validated declaration and send the consumer to confirm it.
	$token = wp_generate_password( 40, false );
	set_transient( 'ayudawp_euw_pending_' . $token, $data, 15 * MINUTE_IN_SECONDS );

	$referer = wp_get_referer();
	$url     = $referer ? $referer : home_url();
	$url     = remove_query_arg( array( 'ayudawp_euw_error', 'ayudawp_euw_sent' ), $url );
	$url     = add_query_arg( 'ayudawp_euw_confirm', $token, $url );

	wp_safe_redirect( $url );
	exit;
}
add_action( 'admin_post_ayudawp_euw_review', 'ayudawp_euw_handle_review' );
add_action( 'admin_post_nopriv_ayudawp_euw_review', 'ayudawp_euw_handle_review' );

/**
 * Step 2: register the withdrawal once the consumer confirms.
 *
 * Triggered by the "confirm withdrawal" function (Article 11a(3)). Recovers
 * the validated declaration from the single-use transient, re-validates it
 * (the order could have changed status during the confirmation window),
 * registers the request and sends the durable-medium acknowledgement.
 *
 * Hooked to admin-post.php for both logged-in and guest users.
 */
function ayudawp_euw_handle_confirm() {

	// 1. Verify the confirmation nonce.
	if ( ! isset( $_POST['ayudawp_euw_confirm_nonce'] ) ) {
		ayudawp_euw_redirect_with_error( 'nonce' );
		exit;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['ayudawp_euw_confirm_nonce'] ) );

	if ( ! wp_verify_nonce( $nonce, 'ayudawp_euw_confirm_action' ) ) {
		ayudawp_euw_redirect_with_error( 'nonce' );
		exit;
	}

	// 2. Recover and immediately consume the pending declaration (single use).
	$token = isset( $_POST['ayudawp_euw_token'] ) ? sanitize_text_field( wp_unslash( $_POST['ayudawp_euw_token'] ) ) : '';
	$data  = $token ? get_transient( 'ayudawp_euw_pending_' . $token ) : false;

	if ( ! is_array( $data ) ) {
		ayudawp_euw_redirect_with_error( 'session' );
	}

	delete_transient( 'ayudawp_euw_pending_' . $token );

	// 3. Re-validate: the order may have changed status during the window.
	$wc_validation = ayudawp_euw_validate_submission( $data );

	// 4. Store the withdrawal request as a CPT entry.
	$post_id = wp_insert_post(
		array(
			'post_type'    => 'ayudawp_withdrawal',
			'post_status'  => 'publish',
			'post_title'   => sprintf(
				/* translators: 1: order number, 2: customer name. */
				__( 'Order %1$s — %2$s', 'eu-withdrawal-compliance' ),
				$data['order'],
				$data['name']
			),
			'post_content' => $data['details'],
		),
		true
	);

	if ( is_wp_error( $post_id ) || ! $post_id ) {
		ayudawp_euw_redirect_with_error( 'general' );
	}

	// 5. Save metadata.
	update_post_meta( $post_id, '_ayudawp_euw_name', $data['name'] );
	update_post_meta( $post_id, '_ayudawp_euw_email', $data['email'] );
	update_post_meta( $post_id, '_ayudawp_euw_order', $data['order'] );
	update_post_meta( $post_id, '_ayudawp_euw_order_date', $data['date'] );
	update_post_meta( $post_id, '_ayudawp_euw_scope', $data['scope'] );
	update_post_meta( $post_id, '_ayudawp_euw_ip', ayudawp_euw_get_user_ip() );
	update_post_meta( $post_id, '_ayudawp_euw_user_agent', isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '' );
	update_post_meta( $post_id, '_ayudawp_euw_status', 'pending' );

	// The acknowledgement records the exact date and time of submission
	// (Article 11a(4)). That is the moment the consumer confirms, i.e. now.
	// The SHA-256 hash lets the customer verify later, from the same fields,
	// that the stored request was not altered.
	$submitted_at = current_time( 'mysql', true );
	update_post_meta( $post_id, '_ayudawp_euw_submitted_at', $submitted_at );

	$receipt_hash = ayudawp_euw_compute_receipt_hash( $post_id, $data['name'], $data['email'], $data['order'], $data['scope'], $data['date'], $submitted_at );
	update_post_meta( $post_id, '_ayudawp_euw_receipt_hash', $receipt_hash );

	$excluded_items = array();
	$deadline_ts    = 0;

	if ( $wc_validation['order_id'] ) {
		update_post_meta( $post_id, '_ayudawp_euw_wc_order_id', $wc_validation['order_id'] );
		ayudawp_euw_add_wc_order_note( $wc_validation['order_id'], $post_id, $data['scope'], $data['details'] );

		// Flag any items in the order that fall under Article 16 exceptions
		// so the admin reviews the request manually. Never auto-rejected.
		$excluded_items = ayudawp_euw_get_excluded_items_in_order( $wc_validation['order_id'] );

		if ( ! empty( $excluded_items ) ) {
			update_post_meta( $post_id, '_ayudawp_euw_excluded_items', $excluded_items );
		}

		// Approximate deadline (from order/completion date) for the advisory
		// flag in the admin email. The real period runs from delivery, which
		// we cannot detect, so this only warns; it never blocks the request.
		if ( function_exists( 'wc_get_order' ) ) {
			$deadline_order = wc_get_order( $wc_validation['order_id'] );

			if ( $deadline_order ) {
				$deadline_ts = ayudawp_euw_get_order_deadline_timestamp( $deadline_order );
			}
		}
	}

	// 6. Send notifications. The customer email is the durable-medium
	// acknowledgement of receipt (Article 11a(4)); record whether it was
	// accepted for delivery as proof the trader fulfilled that duty.
	$receipt_sent = ayudawp_euw_send_customer_email( $data['email'], $data['name'], $data['order'], $data['scope'], $receipt_hash, $submitted_at, $data['details'], $data['date'] );

	update_post_meta( $post_id, '_ayudawp_euw_receipt_sent', $receipt_sent ? '1' : '0' );

	if ( $receipt_sent ) {
		update_post_meta( $post_id, '_ayudawp_euw_receipt_sent_at', current_time( 'mysql', true ) );
	}

	ayudawp_euw_send_admin_email( $post_id, $data['name'], $data['email'], $data['order'], $data['scope'], $data['details'], $excluded_items, $deadline_ts );

	/**
	 * Fires after a withdrawal request has been processed.
	 *
	 * @param int   $post_id Withdrawal CPT ID.
	 * @param array $data    Submission data.
	 */
	do_action(
		'ayudawp_euw_after_submission',
		$post_id,
		array(
			'name'    => $data['name'],
			'email'   => $data['email'],
			'order'   => $data['order'],
			'scope'   => $data['scope'],
			'details' => $data['details'],
		)
	);

	// 7. Redirect back to the form page with success flag.
	ayudawp_euw_redirect_with_success();
}
add_action( 'admin_post_ayudawp_euw_confirm', 'ayudawp_euw_handle_confirm' );
add_action( 'admin_post_nopriv_ayudawp_euw_confirm', 'ayudawp_euw_handle_confirm' );

/**
 * Get the visitor IP address respecting common proxies.
 *
 * @return string IP address or empty string.
 */
function ayudawp_euw_get_user_ip() {

	$keys = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );

	foreach ( $keys as $key ) {
		if ( ! empty( $_SERVER[ $key ] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );

			// X-Forwarded-For can be a comma-separated list.
			if ( false !== strpos( $ip, ',' ) ) {
				$parts = explode( ',', $ip );
				$ip    = trim( $parts[0] );
			}

			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}
	}

	return '';
}

/**
 * Redirect back to the previous page with an error code.
 *
 * When the collected submission is passed in, its values are stashed in a
 * short-lived, single-use transient and a recovery token is added to the URL,
 * so the form can be re-rendered with what the customer already typed instead
 * of an empty form. The privacy consent is deliberately never preserved: the
 * consumer must actively re-accept it on each attempt.
 *
 * @param string $code Error code.
 * @param array  $data Optional collected submission to preserve across the redirect.
 */
function ayudawp_euw_redirect_with_error( $code, $data = array() ) {

	$referer = wp_get_referer();
	$url     = $referer ? $referer : home_url();

	// Drop the confirmation/edit tokens so an error raised during step 2 lands
	// back on the form (showing the error) instead of the confirmation screen,
	// and clear any stale recovery token before we add a fresh one.
	$url = remove_query_arg( array( 'ayudawp_euw_confirm', 'ayudawp_euw_edit', 'ayudawp_euw_recover' ), $url );

	$args = array(
		'ayudawp_euw_error' => $code,
		'_wpnonce'          => wp_create_nonce( 'ayudawp_euw_form_feedback' ),
	);

	if ( ! empty( $data ) && is_array( $data ) ) {
		$recover = array(
			'name'    => isset( $data['name'] ) ? $data['name'] : '',
			'email'   => isset( $data['email'] ) ? $data['email'] : '',
			'order'   => isset( $data['order'] ) ? $data['order'] : '',
			'date'    => isset( $data['date'] ) ? $data['date'] : '',
			'scope'   => isset( $data['scope'] ) ? $data['scope'] : '',
			'details' => isset( $data['details'] ) ? $data['details'] : '',
		);

		$recover_token = wp_generate_password( 20, false );
		set_transient( 'ayudawp_euw_recover_' . $recover_token, $recover, 5 * MINUTE_IN_SECONDS );
		$args['ayudawp_euw_recover'] = $recover_token;
	}

	$url = add_query_arg( $args, $url );

	wp_safe_redirect( $url );
	exit;
}

/**
 * Redirect back to the previous page with success flag.
 */
function ayudawp_euw_redirect_with_success() {

	$referer = wp_get_referer();
	$url     = $referer ? $referer : home_url();

	$url = remove_query_arg( array( 'ayudawp_euw_error', 'ayudawp_euw_confirm' ), $url );
	$url = add_query_arg(
		array(
			'ayudawp_euw_sent' => '1',
			'_wpnonce'         => wp_create_nonce( 'ayudawp_euw_form_feedback' ),
		),
		$url
	);

	wp_safe_redirect( $url );
	exit;
}

/**
 * Compute the SHA-256 receipt hash for a withdrawal request.
 *
 * The same input always produces the same output, so this can be re-run from
 * the stored meta fields to verify that the original submission was not
 * tampered with.
 *
 * @param int    $post_id      Withdrawal CPT ID.
 * @param string $name         Customer name.
 * @param string $email        Customer email.
 * @param string $order        Order reference.
 * @param string $scope        Withdrawal scope (full|partial).
 * @param string $date         Order date as submitted by the customer.
 * @param string $submitted_at GMT timestamp (Y-m-d H:i:s) the request was registered.
 * @return string Lowercase 64-char SHA-256 hex digest.
 */
function ayudawp_euw_compute_receipt_hash( $post_id, $name, $email, $order, $scope, $date, $submitted_at ) {

	$payload = implode(
		'|',
		array(
			(string) absint( $post_id ),
			$name,
			$email,
			$order,
			$scope,
			$date,
			$submitted_at,
		)
	);

	return hash( 'sha256', $payload );
}

/**
 * Format a stored GMT timestamp for display in the site's timezone.
 *
 * Used for the acknowledgement email, the admin detail metabox and the CSV
 * export so submission and resolution times read consistently.
 *
 * @param string $gmt GMT datetime in MySQL format (Y-m-d H:i:s), or empty.
 * @return string Localised datetime with timezone abbreviation, or empty string.
 */
function ayudawp_euw_format_datetime( $gmt ) {

	if ( empty( $gmt ) ) {
		return '';
	}

	$timestamp = strtotime( $gmt . ' UTC' );

	if ( ! $timestamp ) {
		return '';
	}

	return wp_date( 'Y-m-d H:i T', $timestamp );
}
