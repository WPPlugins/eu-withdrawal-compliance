<?php
/**
 * Settings page using the Settings API.
 *
 * @package AyudaWP_EU_Withdrawal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add the settings page as a submenu of the withdrawal CPT top-level menu.
 *
 * The plugin always exposes a top-level "Withdrawals" menu (registered by
 * the CPT itself) and hangs the settings page below it. The same menu
 * layout is used whether WooCommerce is active or not so admins always
 * find the plugin in the same place.
 */
function ayudawp_euw_register_settings_page() {

	add_submenu_page(
		'edit.php?post_type=ayudawp_withdrawal',
		__( 'EU Withdrawal settings', 'eu-withdrawal-compliance' ),
		__( 'Settings', 'eu-withdrawal-compliance' ),
		'manage_options',
		'ayudawp-euw-settings',
		'ayudawp_euw_settings_page_html'
	);
}
add_action( 'admin_menu', 'ayudawp_euw_register_settings_page' );

/**
 * Register settings, sections and fields.
 */
function ayudawp_euw_register_settings() {

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_notify_email',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_email',
			'default'           => get_option( 'admin_email' ),
		)
	);

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_page_id',
		array(
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
			'default'           => 0,
		)
	);

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_grace_days',
		array(
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
			'default'           => 0,
		)
	);

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_deadline_basis',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'ayudawp_euw_sanitize_deadline_basis',
			'default'           => 'order_date',
		)
	);

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_allowed_statuses',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'ayudawp_euw_sanitize_allowed_statuses',
			'default'           => array( 'processing', 'completed' ),
		)
	);

	add_settings_section(
		'ayudawp_euw_main_section',
		__( 'General', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_settings_section_callback',
		'ayudawp-euw-settings'
	);

	add_settings_field(
		'ayudawp_euw_notify_email',
		__( 'Notification email', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_field_email_callback',
		'ayudawp-euw-settings',
		'ayudawp_euw_main_section'
	);

	add_settings_field(
		'ayudawp_euw_page_id',
		__( 'Withdrawal page', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_field_page_callback',
		'ayudawp-euw-settings',
		'ayudawp_euw_main_section'
	);

	add_settings_section(
		'ayudawp_euw_eligibility_section',
		__( 'Eligible order statuses', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_eligibility_section_callback',
		'ayudawp-euw-settings'
	);

	add_settings_field(
		'ayudawp_euw_allowed_statuses',
		__( 'Show withdrawal option for', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_field_allowed_statuses_callback',
		'ayudawp-euw-settings',
		'ayudawp_euw_eligibility_section'
	);

	add_settings_section(
		'ayudawp_euw_deadline_section',
		__( 'Withdrawal deadline', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_deadline_section_callback',
		'ayudawp-euw-settings'
	);

	add_settings_field(
		'ayudawp_euw_deadline_basis',
		__( 'Calculate deadline from', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_field_deadline_basis_callback',
		'ayudawp-euw-settings',
		'ayudawp_euw_deadline_section'
	);

	add_settings_field(
		'ayudawp_euw_grace_days',
		__( 'Grace days', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_field_grace_days_callback',
		'ayudawp-euw-settings',
		'ayudawp_euw_deadline_section'
	);

	add_settings_section(
		'ayudawp_euw_exclusions_section',
		__( 'Article 16 exclusions', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_exclusions_section_callback',
		'ayudawp-euw-settings'
	);

	// Checkout consent settings (Art. 16(m) and Art. 14(4)(a)).
	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_consent_a_enabled',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'ayudawp_euw_sanitize_yes_no',
			'default'           => 'yes',
		)
	);

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_consent_a_text',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wp_kses_post',
			'default'           => '',
		)
	);

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_consent_b_enabled',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'ayudawp_euw_sanitize_yes_no',
			'default'           => 'yes',
		)
	);

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_consent_b_text',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wp_kses_post',
			'default'           => '',
		)
	);

	// Annex I.B settings.
	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_annex_b_enabled',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'ayudawp_euw_sanitize_yes_no',
			'default'           => 'yes',
		)
	);

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_trader_address',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_textarea_field',
			'default'           => '',
		)
	);

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_trader_phone',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => '',
		)
	);

	// Excluded-product notice settings.
	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_excluded_notice_enabled',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'ayudawp_euw_sanitize_yes_no',
			'default'           => 'yes',
		)
	);

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_excluded_notice_title_art16m_digital',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => '',
		)
	);

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_excluded_notice_body_art16m_digital',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wp_kses_post',
			'default'           => '',
		)
	);

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_excluded_notice_title_art16l_accommodation',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => '',
		)
	);

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_excluded_notice_body_art16l_accommodation',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wp_kses_post',
			'default'           => '',
		)
	);

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_excluded_notice_title_art16_other',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => '',
		)
	);

	register_setting(
		'ayudawp_euw_settings_group',
		'ayudawp_euw_excluded_notice_body_art16_other',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wp_kses_post',
			'default'           => '',
		)
	);

	// New sections (rendered after the existing General/Eligibility/Deadline/Exclusions sections).
	add_settings_section(
		'ayudawp_euw_consent_section',
		__( 'Checkout consent', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_consent_section_callback',
		'ayudawp-euw-settings'
	);

	add_settings_field(
		'ayudawp_euw_consent_a_enabled',
		__( 'Digital content consent', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_field_consent_a_callback',
		'ayudawp-euw-settings',
		'ayudawp_euw_consent_section'
	);

	add_settings_field(
		'ayudawp_euw_consent_b_enabled',
		__( 'Service-start consent', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_field_consent_b_callback',
		'ayudawp-euw-settings',
		'ayudawp_euw_consent_section'
	);

	add_settings_section(
		'ayudawp_euw_annex_b_section',
		__( 'Model withdrawal form', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_annex_b_section_callback',
		'ayudawp-euw-settings'
	);

	add_settings_field(
		'ayudawp_euw_annex_b_enabled',
		__( 'Show model form', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_field_annex_b_enabled_callback',
		'ayudawp-euw-settings',
		'ayudawp_euw_annex_b_section'
	);

	add_settings_field(
		'ayudawp_euw_trader_address',
		__( 'Trader postal address', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_field_trader_address_callback',
		'ayudawp-euw-settings',
		'ayudawp_euw_annex_b_section'
	);

	add_settings_field(
		'ayudawp_euw_trader_phone',
		__( 'Trader phone (optional)', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_field_trader_phone_callback',
		'ayudawp-euw-settings',
		'ayudawp_euw_annex_b_section'
	);

	add_settings_section(
		'ayudawp_euw_excluded_notice_section',
		__( 'Excluded products notice', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_excluded_notice_section_callback',
		'ayudawp-euw-settings'
	);

	add_settings_field(
		'ayudawp_euw_excluded_notice_enabled',
		__( 'Show notice on excluded products', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_field_excluded_notice_enabled_callback',
		'ayudawp-euw-settings',
		'ayudawp_euw_excluded_notice_section'
	);

	add_settings_field(
		'ayudawp_euw_excluded_notice_digital',
		__( 'Notice for digital content (Art. 16(m))', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_field_excluded_notice_digital_callback',
		'ayudawp-euw-settings',
		'ayudawp_euw_excluded_notice_section'
	);

	add_settings_field(
		'ayudawp_euw_excluded_notice_accommodation',
		__( 'Notice for dated services (Art. 16(l))', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_field_excluded_notice_accommodation_callback',
		'ayudawp-euw-settings',
		'ayudawp_euw_excluded_notice_section'
	);

	add_settings_field(
		'ayudawp_euw_excluded_notice_other',
		__( 'Notice for other Article 16 exceptions', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_field_excluded_notice_other_callback',
		'ayudawp-euw-settings',
		'ayudawp_euw_excluded_notice_section'
	);

	add_settings_section(
		'ayudawp_euw_link_visibility_section',
		__( 'Withdrawal link visibility', 'eu-withdrawal-compliance' ),
		'ayudawp_euw_link_visibility_section_callback',
		'ayudawp-euw-settings'
	);
}
add_action( 'admin_init', 'ayudawp_euw_register_settings' );

/**
 * Sanitize an option that only accepts the literal values "yes" or "no".
 *
 * @param mixed $value Submitted value.
 * @return string Either 'yes' or 'no'.
 */
function ayudawp_euw_sanitize_yes_no( $value ) {

	return 'yes' === $value ? 'yes' : 'no';
}

/**
 * Section description.
 */
function ayudawp_euw_settings_section_callback() {

	echo '<p>' . esc_html__( 'Configure where notifications are sent and which page hosts the withdrawal form.', 'eu-withdrawal-compliance' ) . '</p>';
}

/**
 * Email field callback.
 */
function ayudawp_euw_field_email_callback() {

	$value = get_option( 'ayudawp_euw_notify_email', get_option( 'admin_email' ) );

	printf(
		'<input type="email" name="ayudawp_euw_notify_email" value="%s" class="regular-text">',
		esc_attr( $value )
	);

	echo '<p class="description">' . wp_kses( __( '<strong>Recommended.</strong> Address that receives a notification each time a customer submits a withdrawal request. Defaults to the site admin email if left empty.', 'eu-withdrawal-compliance' ), array( 'strong' => array() ) ) . '</p>';
}

/**
 * Page selector field callback.
 */
function ayudawp_euw_field_page_callback() {

	$selected = (int) get_option( 'ayudawp_euw_page_id', 0 );

	echo wp_kses(
		wp_dropdown_pages(
			array(
				'name'              => 'ayudawp_euw_page_id',
				'show_option_none'  => __( '— Select a page —', 'eu-withdrawal-compliance' ),
				'option_none_value' => '0',
				'selected'          => $selected,
				'echo'              => 0,
			)
		),
		array(
			'select' => array(
				'name'  => true,
				'id'    => true,
				'class' => true,
			),
			'option' => array(
				'class'    => true,
				'value'    => true,
				'selected' => true,
			),
		)
	);

	echo '<p class="description">' . wp_kses( __( '<strong>Mandatory.</strong> Page where the withdrawal form is published. Make sure it includes the <code>[ayudawp_withdrawal_form]</code> shortcode. The plugin creates one automatically on activation.', 'eu-withdrawal-compliance' ), array( 'strong' => array(), 'code' => array() ) ) . '</p>';
}

/**
 * Eligibility section description.
 */
function ayudawp_euw_eligibility_section_callback() {

	echo '<p>' . esc_html__( 'Pick the WooCommerce order statuses for which the withdrawal button and email notice should be offered. The choice applies to both the "My Account" button and the notice injected into transactional emails. Unchecking every status disables the prompt without disabling the plugin.', 'eu-withdrawal-compliance' ) . '</p>';
}

/**
 * Sanitize the allowed statuses option.
 *
 * Accepts both prefixed (`wc-processing`) and unprefixed (`processing`) keys
 * and stores the unprefixed form, aligned with `WC_Order::get_status()`.
 *
 * @param mixed $value Submitted value.
 * @return array<int, string>
 */
function ayudawp_euw_sanitize_allowed_statuses( $value ) {

	if ( ! is_array( $value ) ) {
		return array();
	}

	$valid_keys = function_exists( 'wc_get_order_statuses' )
		? array_map(
			static function ( $key ) {
				return 0 === strpos( $key, 'wc-' ) ? substr( $key, 3 ) : $key;
			},
			array_keys( wc_get_order_statuses() )
		)
		: array();

	$normalized = array();

	foreach ( $value as $candidate ) {

		$candidate = sanitize_key( (string) $candidate );

		if ( 0 === strpos( $candidate, 'wc-' ) ) {
			$candidate = substr( $candidate, 3 );
		}

		if ( '' === $candidate ) {
			continue;
		}

		if ( ! empty( $valid_keys ) && ! in_array( $candidate, $valid_keys, true ) ) {
			continue;
		}

		$normalized[ $candidate ] = $candidate;
	}

	return array_values( $normalized );
}

/**
 * Allowed statuses checkbox list callback.
 */
function ayudawp_euw_field_allowed_statuses_callback() {

	if ( ! function_exists( 'wc_get_order_statuses' ) ) {
		echo '<p class="description">' . esc_html__( 'WooCommerce is not active, so there are no order statuses to choose from.', 'eu-withdrawal-compliance' ) . '</p>';
		return;
	}

	$statuses = wc_get_order_statuses();
	$selected = (array) get_option( 'ayudawp_euw_allowed_statuses', array( 'processing', 'completed' ) );

	echo '<fieldset>';
	echo '<legend class="screen-reader-text">' . esc_html__( 'Order statuses eligible for withdrawal', 'eu-withdrawal-compliance' ) . '</legend>';

	foreach ( $statuses as $key => $label ) {

		$slug = 0 === strpos( $key, 'wc-' ) ? substr( $key, 3 ) : $key;

		printf(
			'<label style="display:block; margin-bottom:4px;"><input type="checkbox" name="ayudawp_euw_allowed_statuses[]" value="%1$s" %2$s> %3$s (<code>%1$s</code>)</label>',
			esc_attr( $slug ),
			checked( in_array( $slug, $selected, true ), true, false ),
			esc_html( $label )
		);
	}

	echo '</fieldset>';

	echo '<p class="description">' . wp_kses( __( '<strong>Recommended.</strong> Defaults to Processing and Completed. Plugins that register additional statuses (e.g. shipping plugins) appear here automatically.', 'eu-withdrawal-compliance' ), array( 'strong' => array() ) ) . '</p>';
}

/**
 * Deadline section description.
 */
function ayudawp_euw_deadline_section_callback() {

	echo '<p>' . esc_html__( 'EU Directive 2011/83 sets a 14-day withdrawal period. The plugin no longer auto-rejects requests based on this date: because the period legally runs from delivery (which the shop cannot detect automatically), requests that look past the window are flagged in the admin notification for manual review instead of being blocked. These settings tune that advisory calculation.', 'eu-withdrawal-compliance' ) . '</p>';
}

/**
 * Sanitize the deadline basis option to one of the allowed values.
 *
 * @param mixed $value Submitted value.
 * @return string Allowed key, falling back to 'order_date'.
 */
function ayudawp_euw_sanitize_deadline_basis( $value ) {

	$value   = sanitize_key( (string) $value );
	$allowed = array( 'order_date', 'completion_date' );

	return in_array( $value, $allowed, true ) ? $value : 'order_date';
}

/**
 * Deadline basis selector callback.
 */
function ayudawp_euw_field_deadline_basis_callback() {

	$value = get_option( 'ayudawp_euw_deadline_basis', 'order_date' );

	$options = array(
		'order_date'      => __( 'Order date (when the customer placed the order)', 'eu-withdrawal-compliance' ),
		'completion_date' => __( 'Completion date (when the WooCommerce order was marked as completed)', 'eu-withdrawal-compliance' ),
	);

	echo '<select name="ayudawp_euw_deadline_basis" id="ayudawp_euw_deadline_basis">';
	foreach ( $options as $key => $label ) {
		printf(
			'<option value="%1$s" %2$s>%3$s</option>',
			esc_attr( $key ),
			selected( $value, $key, false ),
			esc_html( $label )
		);
	}
	echo '</select>';

	echo '<p class="description">' . wp_kses( __( '<strong>Recommended.</strong> Pick the date used to compute the advisory deadline flag shown to the admin. If you choose Completion date but the order is not yet completed, the plugin falls back to the order date.', 'eu-withdrawal-compliance' ), array( 'strong' => array() ) ) . '</p>';
}

/**
 * Grace days numeric field callback.
 */
function ayudawp_euw_field_grace_days_callback() {

	$value = (int) get_option( 'ayudawp_euw_grace_days', 0 );

	printf(
		'<input type="number" name="ayudawp_euw_grace_days" id="ayudawp_euw_grace_days" value="%d" min="0" max="365" step="1" class="small-text"> %s',
		(int) $value,
		esc_html__( 'days', 'eu-withdrawal-compliance' )
	);

	echo '<p class="description">' . wp_kses( __( '<strong>Optional.</strong> Extra days added on top of the 14-day minimum when computing the advisory deadline flag. Useful when you offer a longer return window than required.', 'eu-withdrawal-compliance' ), array( 'strong' => array() ) ) . '</p>';
}

/**
 * Article 16 exclusions section — informational block.
 *
 * Article 16 of EU Directive 2011/83 lets traders exempt certain goods or
 * services from the right of withdrawal. Since 1.5.0, that flag is set per
 * product (and inherited from product categories) via the "Withdrawal
 * status" dropdown — no longer from a global list in this settings page.
 * The two buttons below are short-cuts to those two screens; we never
 * managed exclusions in two places at the same time on purpose, so this
 * section is intentionally informational only.
 *
 * Existing values from the pre-1.5.0 chip picker are migrated to the new
 * per-category term meta by `ayudawp_euw_migrate_excluded_categories_option()`,
 * so upgrading does not lose any configuration.
 */
function ayudawp_euw_exclusions_section_callback() {

	echo '<p>' . esc_html__( 'Article 16 of EU Directive 2011/83 lists categories of goods exempted from the right of withdrawal: custom-made products, perishable goods, sealed digital content opened by the consumer, hygiene-sealed items, etc. Withdrawal requests on orders containing excluded items are flagged for manual review — never auto-rejected, since a partial withdrawal over the rest of the order can still be valid.', 'eu-withdrawal-compliance' ) . '</p>';

	echo '<p>' . wp_kses(
		__( 'Each product (and product category) now carries its own <strong>Withdrawal status</strong> dropdown that controls both the Article 16 exclusion and the matching checkout consent in one place. Set the status on a category to apply it to every product underneath; override on a specific product when needed.', 'eu-withdrawal-compliance' ),
		array( 'strong' => array() )
	) . '</p>';

	if ( ! class_exists( 'WooCommerce' ) ) {

		echo '<p class="description">' . esc_html__( 'WooCommerce is not active, so there are no product categories or products to configure yet.', 'eu-withdrawal-compliance' ) . '</p>';

		return;
	}

	$categories_url = admin_url( 'edit-tags.php?taxonomy=product_cat&post_type=product' );
	$products_url   = admin_url( 'edit.php?post_type=product' );
	?>
	<p>
		<a href="<?php echo esc_url( $categories_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary">
			<?php esc_html_e( 'Open product categories', 'eu-withdrawal-compliance' ); ?>
			<span class="dashicons dashicons-external" aria-hidden="true" style="font-size:14px;line-height:1.4;vertical-align:middle;margin-left:4px;"></span>
		</a>
		<a href="<?php echo esc_url( $products_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary">
			<?php esc_html_e( 'Open products list', 'eu-withdrawal-compliance' ); ?>
			<span class="dashicons dashicons-external" aria-hidden="true" style="font-size:14px;line-height:1.4;vertical-align:middle;margin-left:4px;"></span>
		</a>
	</p>
	<p class="description">
		<?php esc_html_e( 'Edit a category or a product, look for the "Withdrawal status" dropdown, pick the status that fits and save. Categories from previous versions of the plugin have been migrated automatically.', 'eu-withdrawal-compliance' ); ?>
	</p>
	<?php
}

/**
 * Checkout consent section description.
 */
function ayudawp_euw_consent_section_callback() {

	echo '<p>' . esc_html__( 'These two checkboxes can be injected at the WooCommerce checkout for products (or product categories) that you flag in the product editor. They cover the two checkout-time consents the EU consumer-rights regime expects when you want to apply specific exceptions to the right of withdrawal.', 'eu-withdrawal-compliance' ) . '</p>';

	echo '<p>' . esc_html__( 'The fields are independent from the Article 16 exclusion flag — tick the corresponding consent type in the product or category edit screen for every item where you want the checkbox to appear at checkout.', 'eu-withdrawal-compliance' ) . '</p>';

	if ( class_exists( 'WooCommerce' ) && ayudawp_euw_checkout_uses_block() ) {

		echo '<p><strong>' . esc_html__( 'Heads up:', 'eu-withdrawal-compliance' ) . '</strong> ';
		echo esc_html__( 'your checkout page uses the WooCommerce Checkout block. This version of the plugin injects the consents only into the classic shortcode checkout. To use them in v1.5.0, replace the Checkout block with the [woocommerce_checkout] shortcode in the checkout page. Block-based checkout support is planned for a future release.', 'eu-withdrawal-compliance' );
		echo '</p>';
	}
}

/**
 * Detect whether the configured WooCommerce checkout page uses the block.
 *
 * @return bool
 */
function ayudawp_euw_checkout_uses_block() {

	if ( ! function_exists( 'wc_get_page_id' ) || ! function_exists( 'has_block' ) ) {
		return false;
	}

	$checkout_page_id = wc_get_page_id( 'checkout' );

	if ( $checkout_page_id <= 0 ) {
		return false;
	}

	$page = get_post( $checkout_page_id );

	if ( ! $page ) {
		return false;
	}

	return has_block( 'woocommerce/checkout', $page );
}

/**
 * Type A consent field callback (mandatory, digital content).
 */
function ayudawp_euw_field_consent_a_callback() {

	if ( ! class_exists( 'WooCommerce' ) ) {
		echo '<p class="description">' . esc_html__( 'WooCommerce is not active, so checkout consents cannot be injected.', 'eu-withdrawal-compliance' ) . '</p>';
		return;
	}

	$enabled = get_option( 'ayudawp_euw_consent_a_enabled', 'yes' );
	$text    = (string) get_option( 'ayudawp_euw_consent_a_text', '' );

	if ( '' === trim( $text ) && function_exists( 'ayudawp_euw_consent_a_default_text' ) ) {
		$text = ayudawp_euw_consent_a_default_text();
	}

	?>
	<fieldset>
		<label>
			<input type="checkbox" name="ayudawp_euw_consent_a_enabled" value="yes" <?php checked( 'yes', $enabled ); ?>>
			<?php esc_html_e( 'Enable globally', 'eu-withdrawal-compliance' ); ?>
		</label>
		<p class="description">
			<?php
			echo wp_kses(
				__( '<strong>Mandatory if you sell digital content.</strong> Required for online courses, downloads, software, eBooks and paid memberships when you want to rely on the Article 16(m) exception of Directive 2011/83/EU (Art. 103.m TRLGDCU in Spain). Without this checkbox accepted and recorded, the consumer keeps the 14-day withdrawal right even after accessing the content. Otherwise <strong>Optional</strong>. When in doubt, consult a lawyer.', 'eu-withdrawal-compliance' ),
				array( 'strong' => array() )
			);
			?>
		</p>
		<p>
			<label for="ayudawp_euw_consent_a_text"><strong><?php esc_html_e( 'Checkbox text shown at checkout', 'eu-withdrawal-compliance' ); ?></strong></label>
			<textarea name="ayudawp_euw_consent_a_text" id="ayudawp_euw_consent_a_text" rows="3" class="large-text"><?php echo esc_textarea( $text ); ?></textarea>
		</p>
		<p class="description">
			<?php esc_html_e( 'Leave empty to fall back to the bundled default. Basic HTML allowed: links, strong, em.', 'eu-withdrawal-compliance' ); ?>
		</p>
	</fieldset>
	<?php
}

/**
 * Type B consent field callback (optional, service started early).
 */
function ayudawp_euw_field_consent_b_callback() {

	if ( ! class_exists( 'WooCommerce' ) ) {
		echo '<p class="description">' . esc_html__( 'WooCommerce is not active, so checkout consents cannot be injected.', 'eu-withdrawal-compliance' ) . '</p>';
		return;
	}

	$enabled = get_option( 'ayudawp_euw_consent_b_enabled', 'yes' );
	$text    = (string) get_option( 'ayudawp_euw_consent_b_text', '' );

	if ( '' === trim( $text ) && function_exists( 'ayudawp_euw_consent_b_default_text' ) ) {
		$text = ayudawp_euw_consent_b_default_text();
	}

	?>
	<fieldset>
		<label>
			<input type="checkbox" name="ayudawp_euw_consent_b_enabled" value="yes" <?php checked( 'yes', $enabled ); ?>>
			<?php esc_html_e( 'Enable globally', 'eu-withdrawal-compliance' ); ?>
		</label>
		<p class="description">
			<?php
			echo wp_kses(
				__( '<strong>Optional.</strong> Useful for ongoing services (maintenance plans, consultancy, SaaS, subscriptions). Backed by Article 14(4)(a) of Directive 2011/83/EU (Art. 108.3 TRLGDCU in Spain). With this checkbox accepted and recorded, you may charge a pro-rated amount for the work done if the customer withdraws within the 14-day window. Without it, an early withdrawal forces a full refund regardless of the work already delivered.', 'eu-withdrawal-compliance' ),
				array( 'strong' => array() )
			);
			?>
		</p>
		<p>
			<label for="ayudawp_euw_consent_b_text"><strong><?php esc_html_e( 'Checkbox text shown at checkout', 'eu-withdrawal-compliance' ); ?></strong></label>
			<textarea name="ayudawp_euw_consent_b_text" id="ayudawp_euw_consent_b_text" rows="3" class="large-text"><?php echo esc_textarea( $text ); ?></textarea>
		</p>
		<p class="description">
			<?php esc_html_e( 'Leave empty to fall back to the bundled default. Basic HTML allowed: links, strong, em.', 'eu-withdrawal-compliance' ); ?>
		</p>
	</fieldset>
	<?php
}

/**
 * Annex I.B section description.
 */
function ayudawp_euw_annex_b_section_callback() {

	echo '<p>' . esc_html__( 'Annex I.B of Directive 2011/83/EU defines a standard model withdrawal form (Anexo B in the Spanish TRLGDCU). Providing it is part of the pre-contractual information obligations of Art. 6(1)(h) — the online function from Directive 2023/2673 complements but does not replace this requirement. Enable the block to expose the model right below the public withdrawal form, with a printable view available from the same page.', 'eu-withdrawal-compliance' ) . '</p>';
}

/**
 * Annex I.B enabled field callback.
 */
function ayudawp_euw_field_annex_b_enabled_callback() {

	$enabled = get_option( 'ayudawp_euw_annex_b_enabled', 'yes' );

	?>
	<label>
		<input type="checkbox" name="ayudawp_euw_annex_b_enabled" value="yes" <?php checked( 'yes', $enabled ); ?>>
		<?php esc_html_e( 'Display the model form below the public withdrawal form', 'eu-withdrawal-compliance' ); ?>
	</label>
	<p class="description">
		<?php
		echo wp_kses(
			__( '<strong>Recommended.</strong> Providing the model withdrawal form is a pre-contractual information obligation under Art. 6(1)(h) of Directive 2011/83/EU. The model is generated from the shop name, address and notification email so it works out of the box.', 'eu-withdrawal-compliance' ),
			array( 'strong' => array() )
		);
		?>
	</p>
	<?php
}

/**
 * Trader postal address field callback.
 *
 * Free-text address shown in the Annex I.B model form as the destination the
 * consumer sends the withdrawal to. When empty, the model falls back to the
 * WooCommerce store address (if WooCommerce is active); on non-WooCommerce
 * sites there is no fallback, so this field is the only way to provide the
 * address that Annex I.B requires.
 */
function ayudawp_euw_field_trader_address_callback() {

	$value = (string) get_option( 'ayudawp_euw_trader_address', '' );

	printf(
		'<textarea name="ayudawp_euw_trader_address" id="ayudawp_euw_trader_address" rows="4" class="large-text" placeholder="%1$s">%2$s</textarea>',
		esc_attr__( 'Acme Ltd., 123 Example Street, 28001 Madrid, Spain', 'eu-withdrawal-compliance' ),
		esc_textarea( $value )
	);

	if ( class_exists( 'WooCommerce' ) ) {
		echo '<p class="description">' . wp_kses( __( '<strong>Recommended.</strong> Postal address the consumer sends the withdrawal to, shown in the Annex I.B model form. Leave empty to use your WooCommerce store address, or fill it in to override it (for example, a dedicated returns address).', 'eu-withdrawal-compliance' ), array( 'strong' => array() ) ) . '</p>';
	} else {
		echo '<p class="description">' . wp_kses( __( '<strong>Required for the model form.</strong> Postal address the consumer sends the withdrawal to. Annex I.B of Directive 2011/83/EU requires the trader’s full address. Without WooCommerce there is no store address to fall back on, so enter it here or the form will show a placeholder instead.', 'eu-withdrawal-compliance' ), array( 'strong' => array() ) ) . '</p>';
	}
}

/**
 * Trader phone field callback.
 */
function ayudawp_euw_field_trader_phone_callback() {

	$value = (string) get_option( 'ayudawp_euw_trader_phone', '' );

	printf(
		'<input type="text" name="ayudawp_euw_trader_phone" value="%s" class="regular-text">',
		esc_attr( $value )
	);

	echo '<p class="description">' . wp_kses( __( '<strong>Optional.</strong> Annex I.B includes a phone line in the trader address block — leave empty if you only want email contact.', 'eu-withdrawal-compliance' ), array( 'strong' => array() ) ) . '</p>';
}

/**
 * Excluded-notice section description.
 */
function ayudawp_euw_excluded_notice_section_callback() {

	echo '<p>' . esc_html__( 'Surface a visible warning on the public product page whenever the product is flagged as excluded from the right of withdrawal (directly or by category inheritance). Reinforces informed consent and reduces post-purchase complaints, but is not legally required as such — it complements the Article 16 exclusions you already manage above.', 'eu-withdrawal-compliance' ) . '</p>';
}

/**
 * Excluded-notice enabled field callback.
 */
function ayudawp_euw_field_excluded_notice_enabled_callback() {

	if ( ! class_exists( 'WooCommerce' ) ) {
		echo '<p class="description">' . esc_html__( 'WooCommerce is not active, so there are no product pages where the notice could be rendered.', 'eu-withdrawal-compliance' ) . '</p>';
		return;
	}

	$enabled = get_option( 'ayudawp_euw_excluded_notice_enabled', 'yes' );

	?>
	<label>
		<input type="checkbox" name="ayudawp_euw_excluded_notice_enabled" value="yes" <?php checked( 'yes', $enabled ); ?>>
		<?php esc_html_e( 'Show the notice on excluded product pages', 'eu-withdrawal-compliance' ); ?>
	</label>
	<p class="description">
		<?php
		echo wp_kses(
			__( '<strong>Recommended.</strong> Renders between price and add-to-cart button on the single product page when the product is marked as excluded. Reinforces informed consent before the purchase.', 'eu-withdrawal-compliance' ),
			array( 'strong' => array() )
		);
		?>
	</p>
	<?php
}

/**
 * Render the title+body editor for a given excluded-notice status.
 *
 * Outputs the input + textarea pair and a single description so the admin
 * sees one cohesive editor per status (digital content, Article 16(l) dated
 * services or other Article 16 exception). Reused by the three status-specific
 * callbacks below.
 *
 * @param string $status One of 'art16m_digital', 'art16l_accommodation' or 'art16_other'.
 */
function ayudawp_euw_render_excluded_notice_status_editor( $status ) {

	if ( ! class_exists( 'WooCommerce' ) ) {
		echo '<p class="description">' . esc_html__( 'WooCommerce is not active, so there are no product pages where the notice could be rendered.', 'eu-withdrawal-compliance' ) . '</p>';
		return;
	}

	if ( ! ayudawp_euw_is_excluded_status( $status ) ) {
		return;
	}

	$title_option = 'ayudawp_euw_excluded_notice_title_' . $status;
	$body_option  = 'ayudawp_euw_excluded_notice_body_' . $status;

	$title = (string) get_option( $title_option, '' );
	if ( '' === trim( $title ) && function_exists( 'ayudawp_euw_excluded_notice_title' ) ) {
		$title = ayudawp_euw_excluded_notice_title( $status );
	}

	$body = (string) get_option( $body_option, '' );
	if ( '' === trim( $body ) && function_exists( 'ayudawp_euw_excluded_notice_body' ) ) {
		$body = ayudawp_euw_excluded_notice_body( $status );
	}
	?>
	<p>
		<label for="<?php echo esc_attr( $title_option ); ?>"><strong><?php esc_html_e( 'Title', 'eu-withdrawal-compliance' ); ?></strong></label>
		<br>
		<input type="text" name="<?php echo esc_attr( $title_option ); ?>" id="<?php echo esc_attr( $title_option ); ?>" value="<?php echo esc_attr( $title ); ?>" class="regular-text">
	</p>
	<p>
		<label for="<?php echo esc_attr( $body_option ); ?>"><strong><?php esc_html_e( 'Body', 'eu-withdrawal-compliance' ); ?></strong></label>
		<br>
		<textarea name="<?php echo esc_attr( $body_option ); ?>" id="<?php echo esc_attr( $body_option ); ?>" rows="3" class="large-text"><?php echo esc_textarea( $body ); ?></textarea>
	</p>
	<p class="description">
		<?php
		echo wp_kses(
			__( '<strong>Optional.</strong> Leave any field empty to fall back to the bundled default. The body supports basic HTML (links, strong, em) and the <code>{withdrawal_page_link}</code> placeholder, which expands to a link to the configured withdrawal page.', 'eu-withdrawal-compliance' ),
			array(
				'strong' => array(),
				'code'   => array(),
			)
		);
		?>
	</p>
	<?php
}

/**
 * Excluded-notice digital-content editor callback.
 */
function ayudawp_euw_field_excluded_notice_digital_callback() {

	ayudawp_euw_render_excluded_notice_status_editor( 'art16m_digital' );
}

/**
 * Excluded-notice dated-services (Art. 16(l)) editor callback.
 */
function ayudawp_euw_field_excluded_notice_accommodation_callback() {

	ayudawp_euw_render_excluded_notice_status_editor( 'art16l_accommodation' );
}

/**
 * Excluded-notice other-Article-16 editor callback.
 */
function ayudawp_euw_field_excluded_notice_other_callback() {

	ayudawp_euw_render_excluded_notice_status_editor( 'art16_other' );
}

/**
 * Withdrawal link visibility section description and how-to.
 *
 * Pure documentation: no fields to register — the section explains how to
 * link the withdrawal page from the footer using the three available paths
 * (classic menus, block-theme editor, shortcode).
 */
function ayudawp_euw_link_visibility_section_callback() {

	echo '<p>' . esc_html__( 'Article 11a introduced by Directive 2023/2673 requires the online withdrawal function to be clearly identifiable and accessible throughout the withdrawal period. The standard practice is a permanent link in the site footer (next to the privacy policy and terms of service). The plugin never injects anything automatically — pick whichever of the three routes below fits your theme.', 'eu-withdrawal-compliance' ) . '</p>';

	echo '<ol class="ayudawp-euw-link-howto">';

	echo '<li><strong>' . esc_html__( 'Classic themes (Appearance → Menus)', 'eu-withdrawal-compliance' ) . '</strong><br>';
	echo esc_html__( 'Open the menu assigned to your footer, add the "Right of withdrawal" page from the left column and save. The link will appear in the footer alongside the rest of the menu items.', 'eu-withdrawal-compliance' );
	echo '</li>';

	echo '<li><strong>' . esc_html__( 'Block themes (Appearance → Editor)', 'eu-withdrawal-compliance' ) . '</strong><br>';
	echo esc_html__( 'Open the Editor, edit the Footer template part, insert a Navigation or Page List block and link it to the "Right of withdrawal" page. Save the template.', 'eu-withdrawal-compliance' );
	echo '</li>';

	echo '<li><strong>' . esc_html__( 'Shortcode', 'eu-withdrawal-compliance' ) . '</strong><br>';
	echo esc_html__( 'Use the following shortcode anywhere a shortcode is accepted (text widgets, classic-editor pages, the "Shortcode" block in block themes):', 'eu-withdrawal-compliance' );
	echo ' <code>[ayudawp_withdrawal_link]</code><br>';
	echo esc_html__( 'Optional attributes:', 'eu-withdrawal-compliance' );
	echo ' <code>text="Withdrawal"</code>, <code>class="my-footer-link"</code>.';
	echo '</li>';

	echo '</ol>';
}

/**
 * Render the legal disclaimer block shown right before the Save button.
 *
 * Rendered once on the settings page (not as a WP notice) so it reads as a
 * sober reminder rather than an alarm. Uses the section dashicon in neutral
 * grey so it does not compete with form fields above.
 */
function ayudawp_euw_render_legal_disclaimer() {

	?>
	<div class="ayudawp-euw-legal-disclaimer" role="note">
		<p class="ayudawp-euw-legal-disclaimer__title">
			<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
			<?php esc_html_e( 'Legal note', 'eu-withdrawal-compliance' ); ?>
		</p>
		<p class="ayudawp-euw-legal-disclaimer__body">
			<?php
			esc_html_e(
				'This plugin provides optional technical tools to help comply with the EU withdrawal right (Directive 2011/83/EU as amended by Directive 2023/2673). It does not guarantee legal compliance. The correct configuration depends on your business model, catalog and jurisdiction. For your specific case, consult a lawyer specialised in consumer law.',
				'eu-withdrawal-compliance'
			);
			?>
		</p>
	</div>
	<?php
}

/**
 * Render the settings page.
 */
function ayudawp_euw_settings_page_html() {

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

		<?php
		$page_id = (int) get_option( 'ayudawp_euw_page_id', 0 );

		if ( $page_id && get_post( $page_id ) ) {
			$page_url = get_permalink( $page_id );
			printf(
				'<p>%1$s <a href="%2$s" target="_blank" rel="noopener nofollow">%3$s</a></p>',
				esc_html__( 'Withdrawal form public URL:', 'eu-withdrawal-compliance' ),
				esc_url( $page_url ),
				esc_html( $page_url )
			);
		}
		?>

		<form action="options.php" method="post">
			<?php
			settings_fields( 'ayudawp_euw_settings_group' );
			do_settings_sections( 'ayudawp-euw-settings' );
			ayudawp_euw_render_legal_disclaimer();
			submit_button( __( 'Save changes', 'eu-withdrawal-compliance' ) );
			?>
		</form>

		<hr>

		<h2><?php esc_html_e( 'How to use this plugin', 'eu-withdrawal-compliance' ); ?></h2>

		<p><?php esc_html_e( 'You can place the withdrawal form anywhere on your site using the following shortcode:', 'eu-withdrawal-compliance' ); ?></p>
		<p><code>[ayudawp_withdrawal_form]</code></p>

		<?php if ( function_exists( 'wc_get_account_endpoint_url' ) ) : ?>
			<p>
				<?php
				$endpoint_url = wc_get_account_endpoint_url( 'withdrawal' );
				printf(
					/* translators: %s: WooCommerce My Account withdrawal endpoint URL. */
					esc_html__( 'WooCommerce customers can also access the form from their account at: %s', 'eu-withdrawal-compliance' ),
					'<a href="' . esc_url( $endpoint_url ) . '" target="_blank" rel="noopener"><code>' . esc_html( $endpoint_url ) . '</code></a>'
				);
				?>
			</p>
		<?php endif; ?>

		<p>
			<?php
			esc_html_e(
				'For maximum visibility, link the withdrawal page from your footer next to your privacy policy and terms of service. Customers must be able to find it within a couple of clicks from any page on the site.',
				'eu-withdrawal-compliance'
			);
			?>
		</p>

		<hr>

		<h2><?php esc_html_e( 'About the EU withdrawal function', 'eu-withdrawal-compliance' ); ?></h2>
		<p>
			<?php
			echo wp_kses(
				__( 'This plugin implements the digital withdrawal function required by <a href="https://eur-lex.europa.eu/eli/dir/2023/2673/oj" target="_blank" rel="noopener">EU Directive 2023/2673</a>, applicable to all EU online retailers from June 19, 2026.', 'eu-withdrawal-compliance' ),
				array(
					'a' => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
				)
			);
			?>
		</p>

		<?php
		// Promotional banner with rotating AyudaWP plugins and services.
		if ( class_exists( 'Ayudawp_Euw_Promo_Banner' ) ) {
			$promo_banner = new Ayudawp_Euw_Promo_Banner( 'eu-withdrawal-compliance', 'aeuw' );
			$promo_banner->render( 'horizontal' );
		}
		?>
	</div>
	<?php
}
