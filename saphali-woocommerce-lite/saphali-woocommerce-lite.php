<?php 
/*
Plugin Name: Saphali Woocommerce Lite
Plugin URI: http://saphali.com/saphali-woocommerce-plugin-wordpress
Description: Saphali Woocommerce Lite - это бесплатный вордпресс плагин, который добавляет набор дополнений к интернет-магазину на Woocommerce.
Version: 2.0.4
Author: Saphali
Author URI: http://saphali.com/
Text Domain: saphali-woocommerce-lite
Domain Path: /languages
WC requires at least: 1.6.6
WC tested up to: 11.1
*/


/*

  This program is free software; you can redistribute it and/or modify
  it under the terms of the GNU General Public License, version 2, as
  published by the Free Software Foundation.

  This program is distributed in the hope that it will be useful,
  but WITHOUT ANY WARRANTY; without even the implied warranty of
  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
  GNU General Public License for more details.

  You should have received a copy of the GNU General Public License
  along with this program; if not, write to the Free Software

 */
use Automattic\WooCommerce\Utilities\FeaturesUtil;
use Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils;

/* Add a custom payment class to woocommerce
  ------------------------------------------------------------ */
  if ( ! defined( 'ABSPATH' ) ) {
	exit; // Don't access directly.
  };

  define('SAPHALI_LITE_SYMBOL', 1 );
  
  // Подключение валюты и локализации
 define('SAPHALI_PLUGIN_DIR_URL',plugin_dir_url(__FILE__));
 define('SAPHALI_LITE_VERSION', '2.0.4' );
 define('SAPHALI_PLUGIN_DIR_PATH',plugin_dir_path(__FILE__));
 class saphali_lite {
 var $email_order_id;
 var $fieldss;
 var $fields_valid = array();
 var $unuque = array();
 var $locale_tmp;
 var $column_count_saphali;
 protected $keys;
 protected $checkout_type;
 protected $handling_wp_error = false;
 protected $conditional_shipping_methods = array();

 protected static $_instance = null;
    /**
     * Main saphali_lite Instance.
     *
     * @since 1.0.0
     * @static
     * @see SaphWooManageFields()
     * @return saphali_lite - Main instance.
     */
    public static function instance()
    {
        if (is_null(self::$_instance)) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }
	function __construct() {
		add_action('before_woocommerce_init', array($this,'woocommerce_init'), 9);
		if ( version_compare( WOOCOMMERCE_VERSION, '2.2.0', '<' ) || version_compare( WOOCOMMERCE_VERSION, '2.5.0', '>' ) ) {
			add_action( 'init', array($this,'load_plugin_textdomain') );
		}	else {
			add_action( 'init', array($this,'load_plugin_textdomain_th') );
		}
		
		if ( version_compare( WOOCOMMERCE_VERSION, '2.1.0', '<' ) )  add_action('admin_menu', array($this,'woocommerce_saphali_admin_menu_s_l'), 9);
		else add_action('admin_menu', array($this,'woocommerce_saphali_admin_menu_s_l'), 10);
		
		add_action( 'woocommerce_thankyou',                     array( $this, 'order_pickup_location' ), 20 );
		add_action( 'woocommerce_view_order',                   array( $this, 'order_pickup_location' ), 20 );
		
		add_action( 'woocommerce_after_template_part',          array( $this, 'email_pickup_location' ), 10, 4 );
		
		// add_action( 'woocommerce_admin_order_totals_after_shipping', array( $this, 'woocommerce_admin_order_totals_after_shipping' ), 1 );
		add_action( 'woocommerce_order_status_pending_to_processing_notification', array( $this, 'store_order_id' ), 1 );
		add_action( 'woocommerce_order_status_pending_to_completed_notification',  array( $this, 'store_order_id' ), 1 );
		add_action( 'woocommerce_order_status_pending_to_on-hold_notification',    array( $this, 'store_order_id' ), 1 );
		add_action( 'woocommerce_order_status_failed_to_processing_notification',  array( $this, 'store_order_id' ), 1 );
		add_action( 'woocommerce_order_status_failed_to_completed_notification',   array( $this, 'store_order_id' ), 1 );
		add_action( 'woocommerce_order_status_completed_notification',             array( $this, 'store_order_id' ), 1 );
		add_action( 'woocommerce_new_customer_note_notification',                  array( $this, 'store_order_id' ), 1 );
		add_action( 'wp_head', array( $this, 'generator' ) );
		add_filter( 'woocommerce_order_formatted_billing_address',  array($this,'formatted_billing_address') , 10 , 2); 
		add_filter( 'woocommerce_order_formatted_shipping_address',  array($this,'formatted_shipping_address') , 10 , 2); 
		
		if( !( isset($_GET['page']) && $_GET['page'] === 'woocommerce_saphali_s_l' ) ) {
			// Hook in
			
			add_filter( 'woocommerce_checkout_fields' , array($this,'saphali_custom_override_checkout_fields') );
			add_filter( 'woocommerce_checkout_fields', array( $this, 'apply_conditional_checkout_field_requirements' ), PHP_INT_MAX );
			add_filter( 'wp' , array($this,'wp') );

			add_filter( 'woocommerce_billing_fields',  array($this,'saphali_custom_billing_fields'), 10, 1 );
			add_filter( 'woocommerce_shipping_fields',  array($this,'saphali_custom_shipping_fields'), 10, 1 );
			add_filter( 'woocommerce_default_address_fields',  array($this,'woocommerce_default_address_fields'), 10, 2 );
			//add_filter( 'woocommerce_get_country_locale',  array($this,'woocommerce_get_country_locale'), 10, 1 );
			add_action('admin_init', array($this,'woocommerce_customer_meta_fields_action'), 20);
			add_action( 'personal_options_update', array($this,'woocommerce_save_customer_meta_fields_saphali') );
			add_action( 'edit_user_profile_update', array($this,'woocommerce_save_customer_meta_fields_saphali') );
			/* add_action( 'woocommerce_admin_order_data_after_billing_address', array($this,'woocommerce_admin_order_data_after_billing_address_s') );
			add_action( 'woocommerce_admin_order_data_after_shipping_address', array($this,'woocommerce_admin_order_data_after_shipping_address_s') ); */
			add_action( 'woocommerce_admin_order_data_after_order_details', array($this,'woocommerce_admin_order_data_after_order_details_s') );
			if ( ! version_compare( WOOCOMMERCE_VERSION, '3.0.0', '<' ) ) {
				$billing_data = $this->woocommerce_get_customer_meta_fields_saphali();
			
				if(isset($billing_data["billing"]) && is_array($billing_data["billing"])) {
					foreach ( $billing_data["billing"] as $key => $field ) {
						// var_dump($field["type"]);
						if (isset($field['show']) && !$field['show']) continue;

						$field_name = '_'.$key;
						$this->fields_valid[] = $field;
						add_filter('woocommerce_order_get_'. $field_name,  function($fild) {
							$field = array_shift($this->fields_valid);
							if( $fild && isset($field["type"]) && in_array($field["type"] , array('select', 'radio')) && isset($field["options"][$fild]) ) {
								$fild = $field["options"][$fild];
							}
							return $fild;
						});	
					}
				}
			}
		}
		add_filter( 'woocommerce_currencies',  array($this,'add_inr_currency') , 11);
		add_filter( 'woocommerce_currency_symbol',  array($this,'add_inr_currency_symbol') , 1, 2 ); 
		if ( !version_compare( WOOCOMMERCE_VERSION, '3.0.0', '<' ) )
		add_action( 'woocommerce_checkout_create_order',   array( $this, 'checkout_create_order' ), 99, 2 );
		else
			add_action( 'woocommerce_checkout_update_order_meta',   array( $this, 'checkout_update_order_meta' ), 99, 2 );
		$this->column_count_saphali = absint( get_option( 'column_count_saphali', 0 ) );
		if(!empty($this->column_count_saphali)) {
			global $woocommerce_loop;
			$woocommerce_loop['columns'] = $this->column_count_saphali; 
			add_action("wp_head", array($this,'print_script_columns'), 10, 1);
			add_filter("loop_shop_columns", array($this, 'print_columns'), 10, 1);
			add_filter("woocommerce_output_related_products_args", array($this, 'related_print_columns'), 10, 1);
		}
		if(is_admin()) {
			add_filter( 'woocommerce_admin_billing_fields', array($this,'woocommerce_admin_billing_fields'), 10, 1 );
			add_filter( 'woocommerce_admin_shipping_fields', array($this,'woocommerce_admin_shipping_fields'), 10, 1 );
		}
		add_filter( 'woocommerce_checkout_posted_data', array($this,'woocommerce_checkout_posted_data'), PHP_INT_MAX, 1 );
		add_action("wp_enqueue_scripts", array($this,'wp_enqueue_scripts') );
		if( version_compare( WOOCOMMERCE_VERSION, '3.0.0', '<' ) )
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'after_checkout_validation' ), PHP_INT_MAX );
		else
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'after_checkout_validation' ), PHP_INT_MAX, 2 );

		// blocks
		// add_filter( 'woocommerce_default_address_fields', array($this, 'custom_validate_customer_address'), 10, 2 );
		add_action('wp_error_added', array($this, 'wp_error_added'), 10, 4);
		// do_action( 'wp_error_added', $code, $message, $data, $this );
	}
	/**
	 * Return configured method IDs, excluding the special "all methods" value.
	 *
	 * @param mixed $methods Saved payment or shipping method setting.
	 * @return array
	 */
	protected function normalize_checkout_methods( $methods ) {
		$result = array();

		foreach ( (array) $methods as $method ) {
			if ( ! is_scalar( $method ) ) {
				continue;
			}

			$method = trim( (string) $method );
			if ( '' === $method || '0' === $method ) {
				continue;
			}

			$result[] = $method;
		}

		return array_values( array_unique( $result ) );
	}

	/**
	 * Get checkout data sent by both the final checkout request and update_checkout.
	 *
	 * @return array
	 */
	protected function get_checkout_request_data() {
		$request_data = array();

		// update_checkout sends the serialized form in post_data.
		if ( isset( $_POST['post_data'] ) && is_string( $_POST['post_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			parse_str( wp_unslash( $_POST['post_data'] ), $request_data ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}

		foreach ( array( 'payment_method', 'shipping_method' ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				$request_data[ $key ] = wc_clean( wp_unslash( $_POST[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			}
		}

		return $request_data;
	}

	/**
	 * Resolve the methods selected in either the classic checkout or Checkout Blocks.
	 *
	 * @param array $data Sanitized checkout data when available.
	 * @return array
	 */
	public function get_selected_checkout_methods( $data = array() ) {
		$request_data = $this->get_checkout_request_data();
		$data         = is_array( $data ) ? array_merge( $request_data, $data ) : $request_data;
		$payment     = '';
		$shipping    = array();

		if ( isset( $data['payment_method'] ) && is_scalar( $data['payment_method'] ) ) {
			$payment = trim( (string) $data['payment_method'] );
		}

		if ( isset( $data['shipping_method'] ) ) {
			$shipping = $this->normalize_checkout_methods( $data['shipping_method'] );
		}

		if ( function_exists( 'WC' ) && WC() && WC()->session ) {
			if ( '' === $payment ) {
				$session_payment = WC()->session->get( 'chosen_payment_method', '' );
				if ( is_scalar( $session_payment ) ) {
					$payment = trim( (string) $session_payment );
				}
			}

			if ( empty( $shipping ) ) {
				$shipping = $this->normalize_checkout_methods(
					WC()->session->get( 'chosen_shipping_methods', array() )
				);
			}
		}

		return array(
			'payment_method'  => $payment,
			'shipping_method' => $shipping,
		);
	}

	/**
	 * Test a selected shipping rate against method IDs saved by the settings UI.
	 *
	 * The UI stores a method ID (for example local_pickup), while WooCommerce
	 * normally stores a rate ID (for example local_pickup:4).
	 *
	 * @param array $selected Selected rate IDs.
	 * @param array $allowed  Configured method IDs.
	 * @return bool
	 */
	protected function selected_shipping_method_matches( $selected, $allowed ) {
		foreach ( $selected as $selected_method ) {
			$selected_base = preg_replace( '/:.*$/', '', $selected_method );

			foreach ( $allowed as $allowed_method ) {
				$allowed_base = preg_replace( '/:.*$/', '', $allowed_method );
				if ( $selected_method === $allowed_method || $selected_base === $allowed_base ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Escape a literal for a JSON Schema pattern.
	 *
	 * preg_quote() cannot be used here because it also escapes hyphens. That
	 * produces an invalid regular expression when Checkout Blocks compile the
	 * schema with JavaScript's Unicode flag.
	 *
	 * @param string $value Literal value.
	 * @return string
	 */
	protected function escape_json_schema_pattern( $value ) {
		return strtr(
			(string) $value,
			array(
				'\\' => '\\\\',
				'.'  => '\\.',
				'^'  => '\\^',
				'$'  => '\\$',
				'|'  => '\\|',
				'('  => '\\(',
				')'  => '\\)',
				'['  => '\\[',
				']'  => '\\]',
				'{'  => '\\{',
				'}'  => '\\}',
				'*'  => '\\*',
				'+'  => '\\+',
				'?'  => '\\?',
			)
		);
	}

	/**
	 * Whether a conditional checkout field belongs to the current method selection.
	 *
	 * Payment and shipping conditions are combined with AND. The value "0" means
	 * that the corresponding method does not restrict the field.
	 *
	 * @param array $field Saved field settings.
	 * @param array $data  Sanitized classic checkout data when available.
	 * @return bool
	 */
	public function is_checkout_field_active( $field, $data = array() ) {
		if ( ! is_array( $field ) ) {
			return true;
		}

		$allowed_payment  = $this->normalize_checkout_methods(
			isset( $field['payment_method'] ) ? $field['payment_method'] : array()
		);
		$allowed_shipping = $this->normalize_checkout_methods(
			isset( $field['shipping_method'] ) ? $field['shipping_method'] : array()
		);

		if ( empty( $allowed_payment ) && empty( $allowed_shipping ) ) {
			return true;
		}

		$selected = $this->get_selected_checkout_methods( $data );

		if (
			! empty( $allowed_payment )
			&& (
				'' === $selected['payment_method']
				|| ! in_array( $selected['payment_method'], $allowed_payment, true )
			)
		) {
			return false;
		}

		if (
			! empty( $allowed_shipping )
			&& ! $this->selected_shipping_method_matches( $selected['shipping_method'], $allowed_shipping )
		) {
			return false;
		}

		return true;
	}

	/**
	 * Whether WooCommerce is processing the final classic checkout submission.
	 *
	 * The regular checkout page must keep the configured required marker so that
	 * a field still appears as required when JavaScript reveals it. During the
	 * final request, however, an inactive field must be made optional before core
	 * validation runs.
	 *
	 * @return bool
	 */
	protected function is_classic_checkout_submission() {
		if ( empty( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return false;
		}

		if (
			isset( $_POST['woocommerce-process-checkout-nonce'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			|| isset( $_POST['_wpnonce'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
		) {
			return true;
		}

		if ( isset( $_REQUEST['wc-ajax'] ) && is_scalar( $_REQUEST['wc-ajax'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return 'checkout' === sanitize_key( wp_unslash( (string) $_REQUEST['wc-ajax'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		return false;
	}

	/**
	 * Disable required validation for fields hidden by the submitted methods.
	 *
	 * This runs after all checkout-field filters. Keeping the field definition in
	 * place is important: WooCommerce and shipping extensions may legitimately
	 * expect standard address keys to exist while the order is being created.
	 *
	 * @param array $fields Checkout fields.
	 * @return array
	 */
	public function apply_conditional_checkout_field_requirements( $fields ) {
		if ( ! $this->is_classic_checkout_submission() || ! is_array( $fields ) ) {
			return $fields;
		}

		if ( ! isset( $this->fieldss ) ) {
			$this->fieldss = get_option( 'woocommerce_saphali_filds_filters' );
		}

		if ( ! is_array( $this->fieldss ) ) {
			return $fields;
		}

		foreach ( array( 'billing', 'shipping', 'order' ) as $type ) {
			if (
				empty( $this->fieldss[ $type ] )
				|| ! is_array( $this->fieldss[ $type ] )
				|| empty( $fields[ $type ] )
				|| ! is_array( $fields[ $type ] )
			) {
				continue;
			}

			foreach ( $this->fieldss[ $type ] as $key => $field ) {
				if (
					isset( $fields[ $type ][ $key ] )
					&& is_array( $fields[ $type ][ $key ] )
					&& ! $this->is_checkout_field_active( $field )
				) {
					$fields[ $type ][ $key ]['required'] = false;
				}
			}
		}

		return $fields;
	}

	/**
	 * Build WooCommerce's JSON Schema condition for an additional Checkout Block field.
	 *
	 * Conditional field schemas are supported by WooCommerce 9.9 and later.
	 * Core address fields are handled by wp_error_added(), because WooCommerce does
	 * not expose conditional schemas for those fields.
	 *
	 * @param array $field Saved field settings.
	 * @return array Empty when the field is not conditional.
	 */
	public function get_checkout_field_condition_schema( $field ) {
		if ( ! is_array( $field ) ) {
			return array();
		}

		$allowed_payment  = $this->normalize_checkout_methods(
			isset( $field['payment_method'] ) ? $field['payment_method'] : array()
		);
		$allowed_shipping = $this->normalize_checkout_methods(
			isset( $field['shipping_method'] ) ? $field['shipping_method'] : array()
		);
		$properties       = array();
		$required         = array();

		if ( ! empty( $allowed_shipping ) ) {
			$shipping_schemas = array();
			foreach ( $allowed_shipping as $method ) {
				$method_base        = preg_replace( '/:.*$/', '', $method );
				$shipping_schemas[] = array(
					'pattern' => '^' . $this->escape_json_schema_pattern( $method_base ) . '(?::.*)?$',
				);
			}

			$properties['cart'] = array(
				'type'       => 'object',
				'properties' => array(
					'shipping_rates' => array(
						'type'     => 'array',
						'contains' => array( 'anyOf' => $shipping_schemas ),
					),
				),
				'required'   => array( 'shipping_rates' ),
			);
			$required[] = 'cart';
		}

		if ( ! empty( $allowed_payment ) ) {
			$properties['checkout'] = array(
				'type'       => 'object',
				'properties' => array(
					'payment_method' => array( 'enum' => $allowed_payment ),
				),
				'required'   => array( 'payment_method' ),
			);
			$required[] = 'checkout';
		}

		if ( empty( $properties ) ) {
			return array();
		}

		return array(
			'type'       => 'object',
			'properties' => $properties,
			'required'   => $required,
		);
	}

	/**
	 * Remove only the error that has just triggered wp_error_added().
	 *
	 * WP_Error::remove() removes every message sharing a code. Store API address
	 * errors use one code for the whole address, so the remaining messages and
	 * their data must be restored.
	 *
	 * @param string   $code     Error code.
	 * @param WP_Error $wp_error Error object.
	 */
	protected function remove_last_wp_error( $code, $wp_error ) {
		$messages = $wp_error->get_error_messages( $code );
		if ( empty( $messages ) ) {
			return;
		}

		array_pop( $messages );
		$data = method_exists( $wp_error, 'get_all_error_data' )
			? $wp_error->get_all_error_data( $code )
			: array();
		if ( ! empty( $data ) ) {
			array_pop( $data );
		}

		$this->handling_wp_error = true;
		$wp_error->remove( $code );
		foreach ( $messages as $index => $existing_message ) {
			$wp_error->add(
				$code,
				$existing_message,
				isset( $data[ $index ] ) ? $data[ $index ] : ''
			);
		}
		$this->handling_wp_error = false;
	}

	/**
	 * Find the saved field represented by a WooCommerce validation error.
	 *
	 * @param string $code       Error code.
	 * @param mixed  $error_data Error data.
	 * @return array|null
	 */
	protected function get_field_from_validation_error( $code, $error_data ) {
		$block_fields = get_option( 'woocommerce_saphali_fields_blocks', array() );

		// Store API's final address validation uses billing/shipping as its code
		// and the unprefixed address field key as error data.
		if (
			in_array( $code, array( 'billing', 'shipping' ), true )
			&& is_scalar( $error_data )
		) {
			$field_key = $code . '_' . (string) $error_data;
			$deleted   = isset( $block_fields['extra']['dellete_fields'] )
				? (array) $block_fields['extra']['dellete_fields']
				: array();

			if ( in_array( $field_key, $deleted, true ) ) {
				return array( 'deleted' => true );
			}

			if ( isset( $block_fields[ $code ][ $field_key ] ) ) {
				return $block_fields[ $code ][ $field_key ];
			}
		}

		$field_key = '';
		if ( is_array( $error_data ) ) {
			if ( isset( $error_data['id'] ) && is_scalar( $error_data['id'] ) ) {
				$field_key = (string) $error_data['id'];
			} elseif ( isset( $error_data['key'] ) && is_scalar( $error_data['key'] ) ) {
				$field_key = (string) $error_data['key'];
			}
		}

		// Classic checkout errors carry the full billing_/shipping_ field ID.
		if ( preg_match( '/^(billing|shipping|order)_/', $field_key, $matches ) ) {
			$classic_fields = get_option( 'woocommerce_saphali_filds_filters', array() );
			if ( isset( $classic_fields[ $matches[1] ][ $field_key ] ) ) {
				return $classic_fields[ $matches[1] ][ $field_key ];
			}
		}

		// Additional Checkout Block fields use the registered saphali/... ID.
		if ( 0 === strpos( $field_key, 'saphali/' ) && is_array( $block_fields ) ) {
			foreach ( array( 'billing', 'shipping', 'order' ) as $group ) {
				if ( empty( $block_fields[ $group ] ) || ! is_array( $block_fields[ $group ] ) ) {
					continue;
				}

				foreach ( $block_fields[ $group ] as $saved_key => $field ) {
					$registered_key = 'saphali/' . preg_replace( '/^' . preg_quote( $group, '/' ) . '_/', '', $saved_key );
					if ( $registered_key === $field_key ) {
						return $field;
					}
				}
			}
		}

		return null;
	}

	/**
	 * Suppress required-field errors only when Saphali has hidden that exact field.
	 *
	 * @param string   $code       Error code.
	 * @param string   $message    Error message.
	 * @param mixed    $error_data Error data supplied by WooCommerce.
	 * @param WP_Error $wp_error   Error object.
	 */
	function wp_error_added( $code, $message, $error_data, $wp_error ) {
		if ( $this->handling_wp_error || ! is_wp_error( $wp_error ) ) {
			return;
		}

		$field = $this->get_field_from_validation_error( $code, $error_data );
		if ( null === $field ) {
			return;
		}

		$is_required_error = in_array( $code, array( 'billing', 'shipping' ), true )
			|| '_required' === substr( (string) $code, -9 );
		$should_ignore = ! empty( $field['deleted'] )
			|| ( isset( $field['public'] ) && ! $field['public'] )
			|| ! $this->is_checkout_field_active( $field )
			|| ( $is_required_error && empty( $field['required'] ) );

		if ( $should_ignore ) {
			$this->remove_last_wp_error( $code, $wp_error );
		}
	}
	function custom_validate_customer_address( $address, $context = '' ) {
		// Удаляем валидацию для first_name
		// error_log(__FUNCTION__ . " " . __LINE__ . " | \n {$context} => " . var_export($address, true) );
		
	
		return $address;
	}
	public function remove_no_valid_filds( $key, $value, $errors ) {
		if ( ! is_wp_error( $errors ) ) {
			return false;
		}

		foreach ( array( $key . '_required', $key . '_validation' ) as $code ) {
			if ( in_array( $code, $errors->get_error_codes(), true ) ) {
				$errors->remove( $code );
			}
		}

		return true;
	}

	public function woocommerce_checkout_posted_data( $data ) {
		$this->conditional_shipping_methods = array();

		if ( ! isset( $this->fieldss ) ) {
			$this->fieldss = get_option( 'woocommerce_saphali_filds_filters' );
		}

		if ( ! is_array( $this->fieldss ) ) {
			return $data;
		}

		$billing_country_was_inactive = false;
		$inactive_shipping_condition = false;

		foreach ( array( 'billing', 'shipping', 'order' ) as $type ) {
			if ( empty( $this->fieldss[ $type ] ) || ! is_array( $this->fieldss[ $type ] ) ) {
				continue;
			}

			foreach ( $this->fieldss[ $type ] as $key => $field ) {
				if (
					array_key_exists( $key, $data )
					&& ! $this->is_checkout_field_active( $field, $data )
				) {
					if ( ! empty( $this->normalize_checkout_methods( $field['shipping_method'] ?? array() ) ) ) {
						$inactive_shipping_condition = true;
					}

					// A country is also part of WooCommerce's shipping destination.
					// An empty country overwrites the customer's existing country before
					// rates are recalculated. Preserve the pre-2.0.3 omission semantics
					// for inactive country fields only.
					if ( in_array( $key, array( 'billing_country', 'shipping_country' ), true ) ) {
						unset( $data[ $key ] );
						if ( 'billing_country' === $key ) {
							$billing_country_was_inactive = true;
						}
					} else {
						$data[ $key ] = '';
					}
				}
			}
		}

		// Classic checkout copies billing fields into shipping when there is no
		// separate address. Neither an empty country nor a stale hidden billing
		// country mirrored into shipping should overwrite the session country.
		if ( empty( $data['ship_to_different_address'] ) && ! array_key_exists( 'billing_country', $data )
			&& isset( $data['shipping_country'] ) && ( $billing_country_was_inactive || '' === $data['shipping_country'] ) ) {
			unset( $data['shipping_country'] );
		}

		// If we relaxed fields based on submitted shipping methods, verify the
		// same rates are actually chosen after WooCommerce recalculates them.
		// Otherwise a stale or forged rate could suppress delivery validation.
		if ( $inactive_shipping_condition && $this->is_classic_checkout_submission()
			&& function_exists( 'WC' ) && WC() && isset( WC()->cart, WC()->session )
			&& is_callable( array( WC(), 'shipping' ) ) && WC()->cart->needs_shipping() ) {
			$selected = ! empty( $data['shipping_method'] ) && is_array( $data['shipping_method'] )
				? $data['shipping_method']
				: WC()->session->get( 'chosen_shipping_methods', array() );
			if ( is_array( $selected ) ) {
				$this->conditional_shipping_methods = $selected;
			}
		}

		// Do not invent a billing or delivery address. If both countries were
		// intentionally omitted, a new guest may need the store's country for
		// WooCommerce's pickup-only shipping validation.
		if ( ! array_key_exists( 'billing_country', $data ) && ! array_key_exists( 'shipping_country', $data ) ) {
			$data = $this->maybe_set_pickup_shipping_country( $data );
		}

		return $data;
	}

	/**
	 * Supply a shipping country for a guest with omitted country fields only
	 * when every current package has a previously listed local pickup rate.
	 * WooCommerce still recalculates rates and validates the resulting choice.
	 */
	protected function maybe_set_pickup_shipping_country( $data ) {
		if ( ! $this->is_classic_checkout_submission() || ! function_exists( 'WC' ) || ! WC()
			|| ! isset( WC()->customer, WC()->countries, WC()->cart, WC()->session )
			|| ! is_callable( array( WC()->cart, 'get_shipping_packages' ) )
			|| ! WC()->cart->needs_shipping()
			|| '' !== (string) WC()->customer->get_shipping_country()
			|| empty( $data['shipping_method'] ) || ! is_array( $data['shipping_method'] ) ) {
			return $data;
		}

		$packages = WC()->cart->get_shipping_packages();
		$selected = $data['shipping_method'];
		$listed = WC()->session->get( 'previous_shipping_methods', array() );
		$pickup_ids = (array) apply_filters( 'woocommerce_local_pickup_methods', array( 'local_pickup', 'legacy_local_pickup' ) );

		if ( ! is_array( $packages ) || empty( $packages ) || ! is_array( $listed )
			|| count( $packages ) !== count( $selected ) ) {
			return $data;
		}

		foreach ( $packages as $package_key => $package ) {
			if ( ! isset( $selected[ $package_key ], $listed[ $package_key ] )
				|| ! is_string( $selected[ $package_key ] ) || ! is_array( $listed[ $package_key ] )
				|| ! in_array( $selected[ $package_key ], $listed[ $package_key ], true )
				|| ! in_array( explode( ':', $selected[ $package_key ], 2 )[0], $pickup_ids, true ) ) {
				return $data;
			}
		}

		$country = WC()->countries->get_base_country();
		$allowed = WC()->countries->get_shipping_countries();
		if ( ! is_string( $country ) || '' === $country || ! is_array( $allowed ) || ! isset( $allowed[ $country ] ) ) {
			return $data;
		}

		$data['shipping_country'] = $country;
		$this->conditional_shipping_methods = $selected;
		return $data;
	}

	/**
	 * Final safety net for validation added outside the checkout-fields filter.
	 *
	 * Core validation sees inactive fields as non-required. Removing the exact
	 * per-field code here also covers extensions that add their own validation error
	 * later in the checkout flow, without inspecting translated messages.
	 *
	 * @param array          $data   Posted checkout data.
	 * @param WP_Error|array $errors Checkout errors.
	 */
	public function after_checkout_validation( $data, $errors = array() ) {
		if ( ! is_wp_error( $errors ) ) {
			return;
		}

		// A rate can disappear when WooCommerce recalculates the destination.
		// Never silently switch to a method for which fields were not validated.
		if ( ! empty( $this->conditional_shipping_methods ) ) {
			$chosen = WC()->session->get( 'chosen_shipping_methods', array() );
			$packages = WC()->shipping()->get_packages();
			$valid = is_array( $chosen ) && is_array( $packages )
				&& count( $packages ) === count( $this->conditional_shipping_methods );
			foreach ( $this->conditional_shipping_methods as $package_key => $rate_id ) {
				if ( ! $valid || ! is_string( $rate_id ) || ! isset( $chosen[ $package_key ], $packages[ $package_key ]['rates'][ $rate_id ] )
					|| $chosen[ $package_key ] !== $rate_id ) {
					$valid = false;
					break;
				}
			}
			if ( ! $valid ) {
				$errors->add( 'saphali_conditional_shipping_method', __( 'No shipping method has been selected. Please double check your address, or contact us if you need any help.', 'woocommerce' ) );
			}
		}

		if ( ! isset( $this->fieldss ) ) {
			$this->fieldss = get_option( 'woocommerce_saphali_filds_filters' );
		}

		if ( ! is_array( $this->fieldss ) ) {
			return;
		}

		foreach ( array( 'billing', 'shipping', 'order' ) as $type ) {
			if ( empty( $this->fieldss[ $type ] ) || ! is_array( $this->fieldss[ $type ] ) ) {
				continue;
			}

			foreach ( $this->fieldss[ $type ] as $key => $field ) {
				if ( ! $this->is_checkout_field_active( $field, $data ) ) {
					$this->remove_no_valid_filds( $key, $field, $errors );
				}
			}
		}
	}
	function comp_woocomerce_mess_error ($m) {
		if( version_compare( WOOCOMMERCE_VERSION, '2.1', '<' ) ) {
			global $woocommerce;
			$woocommerce->add_error( $m );
		} else {
			wc_add_notice( $m, 'error' );
		}
	}
	function wp_enqueue_scripts() {
		if(!function_exists('is_cart')) return;
		if( !(is_cart() || is_checkout()) ) return;
		
		if($this->get_checkout_type() === 'block') return;
		// Подключаем скрипты
		$asset_file = plugin_dir_path(__FILE__) . 'build/classic/frontend-classic.asset.php';
		if (file_exists($asset_file)) {
			$asset_info = include $asset_file;
			wp_register_script(
				'saphali-woocommerce-lite-frontend-classic',
				plugins_url('build/classic/frontend-classic.js', __FILE__),
				$asset_info['dependencies'] + ['jquery'],
				$asset_info['version'],
				true
			); 
			if(! isset($this->fieldss) )
			$this->fieldss = get_option('woocommerce_saphali_filds_filters');
			$fieldss = $this->fieldss;
			
			foreach(array('billing', 'shipping') as  $type) {
				if(isset($fieldss[$type]) && is_array($fieldss[$type])) {
					foreach($fieldss[$type] as $key => $value) {
						if(isset($value['payment_method'])) {
							$pm_k_remove = array();
							if(is_array($value['payment_method']))
							foreach($value['payment_method'] as $k => $v) {
								if($v === '0') {
									$pm_k_remove[] = $k;
								}
							}
							foreach($pm_k_remove as $k_remove) {
								unset($value['payment_method'][$k_remove]);
							}
						}
						if(isset($value['payment_method']) && !empty($value['payment_method'])) {
							$keys[ $key ] = $value['payment_method'];
						}
						if(isset($value['shipping_method'])) {
							$pm_k_remove = array();
							if(is_array($value['shipping_method']))
							foreach($value['shipping_method'] as $k => $v) {
								if($v === '0') {
									$pm_k_remove[] = $k;
								}
							}
							foreach($pm_k_remove as $k_remove) {
								unset($value['shipping_method'][$k_remove]);
							}
						}
						if(isset($value['shipping_method']) && !empty($value['shipping_method'])) {
							$skeys[ $key ] = $value['shipping_method'];
						}
					}
				}
			}
			wp_localize_script(
				'saphali-woocommerce-lite-frontend-classic', // saphaliWoocommerceLiteSettings.saphaliKeys`
				'saphaliWoocommerceLiteSettings', // saphaliWoocommerceLiteSettings.saphaliKeys
				array(
					'keys' => isset($keys) ? $keys : array(),
					'skeys' => isset($skeys) ? $skeys : array(),
				) // Массив с ключами
			);
			wp_enqueue_script('saphali-woocommerce-lite-frontend-classic');
		}
	}
	function formatted_billing_address($address, $order) {
		if( !version_compare( WOOCOMMERCE_VERSION, '3.0', '<' ) ) return $address;
		$billing_data = $this->woocommerce_get_customer_meta_fields_saphali();
		foreach ( array("billing") as $type )
		{
			if ( isset($billing_data[$type]) && is_array($billing_data[$type]))
			{
				foreach ( $billing_data[$type] as $key => $field ) {
					
					if (isset($field['public']) && $field['public'] ) {
						$id = method_exists($order, 'get_id') ? $order->get_id() : $order->id;
						
						$address[str_replace($type . '_', '', $key)] = get_post_meta( $id, '_' . $key, true );
						if(!empty($address[str_replace($type . '_', '', $key)]) && ( strpos($key, 'new_fild') !== false) && (isset($this->unuque) && !in_array($key, $this->unuque) )) {
							$this->unuque[] = $key;
							echo  '<label><strong>'. esc_html( $field['label'] ). ':</strong></label> ' . esc_html( $address[str_replace($type . '_', '', $key)] ).'<br />';	
						}
					}
				}
			}
		}
		return($address);
	}
	function formatted_shipping_address($address, $order) {
		if( !version_compare( WOOCOMMERCE_VERSION, '3.0', '<' ) ) return $address;
		$billing_data = $this->woocommerce_get_customer_meta_fields_saphali();
		if(isset($billing_data["order"]) && is_array($billing_data["order"])) {
			foreach ( $billing_data["order"] as $key => $field ) {
				if (isset($field['show']) && !$field['show'] || $key == 'order_comments') continue;
				$id = method_exists($order, 'get_id') ? $order->get_id() : $order->id;
				$address[ str_replace('order_', '', $key) ] = get_post_meta( $id, '_' . $key, true );
				if( !empty($address[ str_replace('order_', '', $key) ]) && ( strpos($key, 'new_fild') === false) && (isset($this->unuque) && !in_array($key, $this->unuque) ) ) {
					$this->unuque[] = $key;
					echo  '<label><strong>'. esc_html( $field['label'] ). ':</strong></label> ' . esc_html( $address[ str_replace('order_', '', $key) ] ) . '<br />';
				}
			}
		}
		foreach ( array( "shipping") as $type )
		{
			if ( isset($billing_data[$type]) && is_array($billing_data[$type]))
			{
				foreach ( $billing_data[$type] as $key => $field ) {
					
					if (isset($field['public']) && $field['public'] ) {
						$id = method_exists($order, 'get_id') ? $order->get_id() : $order->id;
					
						$address[str_replace($type . '_', '', $key)] = get_post_meta( $id, '_' . $key, true );
						$this->unuque[] = $key;
						if(!empty($address[str_replace($type . '_', '', $key)]) && ( strpos($key, 'new_fild') === false) && (isset($this->unuque) && !in_array($key, $this->unuque) ))
						echo  '<label><strong>'. esc_html( $field['label'] ). ':</strong></label> ' . esc_html( $address[str_replace($type . '_', '', $key)] ).'<br />';	
						
					}
				}
			}
		}
		return($address);
	}
	function woocommerce_admin_billing_fields($billing_fields) {
		if ( !version_compare( WOOCOMMERCE_VERSION, '2.1.0', '<' ) ) {
			$billing_data = $this->woocommerce_get_customer_meta_fields_saphali();
			if(isset($billing_data["billing"]) && is_array($billing_data["billing"])) {
				foreach ( $billing_data["billing"] as $key => $field ) {
					$key = str_replace('billing_', '', $key);
					if (isset($field['show']) && !$field['show'] || $key == 'order_comments') continue;
					if( strpos($key, 'new_fild') === false)
					$billing_fields[$key] = array(
						'label' =>  $field['label'],
						'show'	=> false
					);
					else
					$billing_fields[$key] = array(
						'label' =>  $field['label'],
						'show'	=> true
					);
				}
			}
		}
		return $billing_fields;
	}
	function woocommerce_admin_shipping_fields($shipping_fields) {
		if ( !version_compare( WOOCOMMERCE_VERSION, '2.1.0', '<' ) ) {
			$shipping_data = $this->woocommerce_get_customer_meta_fields_saphali();
			if(isset($shipping_data["shipping"]) && is_array($shipping_data["shipping"])) {
				foreach ( $shipping_data["shipping"] as $key => $field ) {
					$key = str_replace('shipping_', '', $key);
					if (isset($field['show']) && !$field['show'] || $key == 'order_comments') continue;
					if( strpos($key, 'new_fild') === false)
					 $shipping_fields[$key] = array(
						'label' =>  $field['label'],
						'show'	=> false
					);
					else
					 $shipping_fields[$key] = array(
						'label' =>  $field['label'],
						'show'	=> true
					);
				}
			}
		}
		return $shipping_fields;
	}
	
	public function wp( ) {
		if(function_exists('wc_edit_address_i18n')){
			global $wp;
			if(isset($wp->query_vars['edit-address']))
			add_filter( 'woocommerce_'.wc_edit_address_i18n( sanitize_key( $wp->query_vars['edit-address'] ), true ) .'_fields',  array($this,'saphali_custom_edit_address_fields'), 10, 1 );
		}
	}
	public function checkout_create_order( $order, $data ) {
		$billing_data = $this->woocommerce_get_customer_meta_fields_saphali();

		if ( ! is_array( $billing_data ) || ! is_array( $data ) ) {
			return;
		}

		foreach ( array( 'billing', 'shipping', 'order' ) as $type ) {
			if ( empty( $billing_data[ $type ] ) || ! is_array( $billing_data[ $type ] ) ) {
				continue;
			}

			foreach ( $billing_data[ $type ] as $key => $field ) {
				if (
					( isset( $field['show'] ) && ! $field['show'] )
					|| 'order_comments' === $key
					|| ! $this->is_checkout_field_active( $field, $data )
					|| ( 'order' !== $type && empty( $field['public'] ) )
				) {
					continue;
				}

				if ( array_key_exists( $key, $data ) && is_scalar( $data[ $key ] ) ) {
					$value = (string) $data[ $key ];
				} elseif ( isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					$value = (string) wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
				} else {
					continue;
				}

				$order->update_meta_data( '_' . $key, sanitize_text_field( $value ) );
			}
		}
	}
	public function checkout_update_order_meta( $order_id, $posted ) {
		if ( !version_compare( WOOCOMMERCE_VERSION, '2.1.0', '<' ) &&  version_compare( WOOCOMMERCE_VERSION, '3.0.0', '<' ) ) {
			$billing_data = $this->woocommerce_get_customer_meta_fields_saphali();
			if(is_array($billing_data["order"])) {
				foreach ( $billing_data["order"] as $key => $field ) {
					if (isset($field['show']) && !$field['show'] || $key == 'order_comments') continue;
					if ( isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ) {
						$value = sanitize_text_field( wp_unslash( (string) $_POST[ $key ] ) );
						if ( '' !== $value ) {
							update_post_meta( $order_id, '_' . $key, $value );
						}
					}
				}
			}
			foreach ( array("billing", "shipping") as $type )
			{
				if ( isset($billing_data[$type]) && is_array($billing_data[$type]))
				{
					foreach ( $billing_data[$type] as $key => $field ) {
						if ( isset( $field['public'] ) && $field['public'] && isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ) {
							$value = sanitize_text_field( wp_unslash( (string) $_POST[ $key ] ) );
							if ( '' !== $value ) {
								update_post_meta( $order_id, '_' . $key, $value );
							}
						}
					}
				}
			}
		}
	}
	public function woocommerce_admin_order_totals_after_shipping($id) {
		if( apply_filters( 'woocommerce_currency', get_option('woocommerce_currency') ) == 'RUB' ) {
		?>
	<script type="text/javascript">
	jQuery( function($){
		$('#woocommerce-order-totals').on( 'change', '#_order_tax, #_order_shipping_tax, #_cart_discount, #_order_discount', function() {

			var $this =  $(this);
			var fields = $this.closest('.totals').find('input');
			var total = 0;

			fields.each(function(){
				if ( $(this).val() )
					total = total + parseFloat( $(this).val() );
			});

			var formatted_total = accounting.formatMoney( total, {
				symbol 		: woocommerce_writepanel_params.currency_format_symbol,
				decimal 	: woocommerce_writepanel_params.currency_format_decimal_sep,
				thousand	: woocommerce_writepanel_params.currency_format_thousand_sep,
				precision 	: woocommerce_writepanel_params.currency_format_num_decimals,
				format		: woocommerce_writepanel_params.currency_format
			} );
			$this.closest('.totals_group').find('span.inline_total').html( formatted_total );
			
		} );
		setTimeout(function() {$('span.inline_total').closest('.totals_group').find('input').change();}, 100);
	});
	</script>
		<?php
		}
	}
	public function woocommerce_init() {
		// HPOS compatibility declaration.
		if ( class_exists( FeaturesUtil::class ) ) {
			FeaturesUtil::declare_compatibility( 'custom_order_tables', plugin_basename( __FILE__ ), true );
		}
	}
	public function load_plugin_textdomain() {
		load_plugin_textdomain( 'woocommerce',  false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
		// load_textdomain('saphali-woocommerce-lite', WP_PLUGIN_DIR . '/saphali-woocommerce-lite/languages/saphali-woocommerce-lite-'.get_locale().'.mo');
		load_plugin_textdomain( 'saphali-woocommerce-lite',  false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}
	public function load_plugin_textdomain_th() {
		load_plugin_textdomain( 'saphali-woocommerce-lite',  false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}
	public function woocommerce_default_address_fields($locale, $context = '') {
		if($this->get_checkout_type() === 'block') {
			
			// return $this->custom_validate_customer_address($locale, $context); 
		}
		$fieldss = get_option('woocommerce_saphali_filds_locate');
		if(is_array($fieldss)) {
			foreach($fieldss as $_k => $_v) {
				$_fieldss[$_k] = $_v;
				if(isset($_v['label'])) {
					$_fieldss[$_k]['label'] = __( $_v['label'], 'woocommerce');
				}
				if(isset($_v['order'])) {
					$_fieldss[$_k]["priority"] = $_v['order']+10;
					$_fieldss[$_k]["order"] = $_v['order']+10;
				}
				if(isset($_v['placeholder'])) {
					$_fieldss[$_k]['placeholder'] = __( $_v['placeholder'], 'woocommerce');
				}
			}
			$locale = $_fieldss;			
		}

		return $locale;
	}
	public function woocommerce_get_country_locale($locale) {
		
		return $locale;	
	}
	public function generator() {
		echo "\n\n" . '<!-- Saphali Lite Version -->' . "\n" . '<meta name="generator" content="Saphali Lite ' . esc_attr( SAPHALI_LITE_VERSION ) . '" />' . "\n\n";
	}
	function woocommerce_customer_meta_fields_action() {
		add_action( 'show_user_profile', array($this,'woocommerce_customer_meta_fields_s') );
		add_action( 'edit_user_profile', array($this,'woocommerce_customer_meta_fields_s') );
	}
	function woocommerce_customer_meta_fields_s( $user ) {
		if ( ! current_user_can( 'manage_woocommerce' ) )
			return;

		$show_fields = $this->woocommerce_get_customer_meta_fields_saphali();
		if(!empty($show_fields["billing"])) {
			 $show_field["billing"]['title'] = __('Customer Billing Address', 'woocommerce');
			 $show_field["billing"]['fields'] = $show_fields["billing"];
		}
		if(!empty($show_fields["shipping"])) {
			 $show_field["shipping"]['title'] = __('Customer Shipping Address', 'woocommerce');
			 $show_field["shipping"]['fields'] = $show_fields["shipping"];
		}
		if(is_array($show_field)) {
		$count = 0; echo '<fieldset>';
		foreach( $show_field as $fieldset ) :
		if(!$count) echo '<h2>Дополнительные поля</h2>'; 
		$count++;
			?>
			<h3><?php echo esc_html( $fieldset['title'] ); ?></h3>
			<table class="form-table">
				<?php
				foreach( $fieldset['fields'] as $key => $field ) :
					?>
					<tr>
						<th><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
						<td>
							<input type="text" name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( get_user_meta( $user->ID, $key, true ) ); ?>" class="regular-text" /><br/>
							<span class="description"><?php echo isset( $field['description'] ) ? esc_html( $field['description'] ) : ''; ?></span>
						</td>
					</tr>
					<?php
				endforeach;
				?>
			</table>
			<?php
		endforeach; 
		echo '</fieldset>';
		}
	}
	function woocommerce_saphali_admin_menu_s_l() {
		add_submenu_page('woocommerce',  __('Настройки Saphali WC Lite', 'woocommerce'), __('Saphali WC Lite', 'woocommerce') , 'manage_woocommerce', 'woocommerce_saphali_s_l', array($this,'woocommerce_saphali_page_s_l'));
	}
	function add_inr_currency( $currencies ) {
		$currencies['UAH'] = __( 'Ukrainian hryvnia', 'saphali-woocommerce-lite' );
		$currencies['RUR'] = __( 'Russian ruble', 'saphali-woocommerce-lite' );
		if( version_compare( WOOCOMMERCE_VERSION, '2.5.2', '<' ) || SAPHALI_LITE_SYMBOL )
		$currencies['RUB'] = __( 'Russian ruble', 'saphali-woocommerce-lite' );
		$currencies['BYN'] = sprintf(__( 'Belarusian ruble%s', 'saphali-woocommerce-lite' ), __(' (new)', 'saphali-woocommerce-lite'));
		$currencies['BYR'] = sprintf(__( 'Belarusian ruble%s', 'saphali-woocommerce-lite' ), '');
		$currencies['AMD'] = __( 'Armenian dram  (Դրամ)', 'saphali-woocommerce-lite' );
		$currencies['KGS'] = __( 'Киргизский сом', 'saphali-woocommerce-lite' );
		$currencies['KZT'] = __( 'Казахстанский тенге ', 'saphali-woocommerce-lite' );
		$currencies['UZS'] = __( 'Узбекский сум', 'saphali-woocommerce-lite' );
		$currencies['LTL'] = __( 'Lithuanian Litas', 'saphali-woocommerce-lite' );
		return $currencies;
	}
	function add_inr_currency_symbol( $symbol , $currency ) {
		if(empty($currency))
		$currency = get_option( 'woocommerce_currency' );
		if(isset($currency)) {
			if( version_compare( WOOCOMMERCE_VERSION, '2.5.2', '<' ) || SAPHALI_LITE_SYMBOL )
			switch( $currency ) {
				case 'UAH': $symbol = '&#x433;&#x440;&#x43D;.'; break;
				// case 'RUB': if( is_admin() ) $symbol = '&#x440;&#x443;&#x431;.'; else $symbol = '<span class=rur >&#x440;<span>&#x443;&#x431;.</span></span>'; break;
				case 'RUR': $symbol = '&#x440;&#x443;&#x431;.'; break;
				case 'BYN': $symbol = '&#x440;&#x443;&#x431;.'; break;
				case 'BYR': $symbol = '&#x440;&#x443;&#x431;.'; break;
				case 'AMD': $symbol = '&#x534;'; break;
				case 'KGS': $symbol = 'сом'; break;
				case 'KZT': $symbol = '&#x20B8;'; break;
				case 'UZS': $symbol = '&#x441;&#x45E;&#x43C;'; break;
				case 'LTL': $symbol = 'lt.'; break;
			}
			else 
			switch( $currency ) {
				case 'UAH': $symbol = '&#x433;&#x440;&#x43D;.'; break;
				case 'RUR': $symbol = '&#x440;&#x443;&#x431;.'; break;
				case 'BYN': $symbol = '&#x440;&#x443;&#x431;.'; break;
				case 'BYR': $symbol = '&#x440;&#x443;&#x431;.'; break;
				case 'AMD': $symbol = '&#x534;'; break;
				case 'KGS': $symbol = 'сом'; break;
				case 'KZT': $symbol = '&#x20B8;'; break;
				case 'UZS': $symbol = '&#x441;&#x45E;&#x43C;'; break;
				case 'LTL': $symbol = 'lt.'; break;
			}
		}
		return $symbol;
	}
	function admin_enqueue_scripts_page_saphali() {
		global $woocommerce;
		$plugin_url = plugins_url( basename( plugin_dir_path(__FILE__) ), basename( __FILE__ ) );
		if( isset($_GET['page']) && $_GET['page'] == 'woocommerce_saphali_s_l' ) {
			wp_enqueue_script( 'tablednd', $plugin_url. '/js/jquery.tablednd.0.5.js', array('jquery'), $woocommerce->version );
			$get_keys = $this->get_keys_method_checkout();
			$scr = $this->get_checkout_type() === 'block' ? SAPHALI_PLUGIN_DIR_URL . 'js/saphali-admin-block.js' : SAPHALI_PLUGIN_DIR_URL . 'js/saphali-admin.js';
			wp_register_script(
				'saphali-admin-settings-page',
				$scr,
				array('tablednd'),
				SAPHALI_LITE_VERSION,
				true
			);

			wp_localize_script(
                'saphali-admin-settings-page',
                'saphaliSettings', // saphaliSettings.add2
                array(
                    'delete' => __('Удалить', 'saphali-woocommerce-lite'),
                    'add' => __('Добавить', 'saphali-woocommerce-lite'),
                    'add2' => __('Добавить еще', 'saphali-woocommerce-lite'),
                    'all' => __('Все', 'saphali-woocommerce-lite'),
					'saphaliKeys' => $get_keys['keys'],
					'saphaliSkeys' => $get_keys['skeys'],
                ) // Массив с ключами
            );
			wp_enqueue_script( 'saphali-admin-settings-page' );

            wp_enqueue_style('saphali-admin-style', $plugin_url. '/css/saphali-admin.css', array(), '1.0');
		}
	}
	function get_keys_method_checkout() {
        global $woocommerce;
		if(isset($this->keys)) return $this->keys;
        $keys = $skeys = array();
        foreach ($woocommerce->payment_gateways->payment_gateways() as $gateway) {
            // if ($gateway->enabled != 'yes') continue;
            $keys[$gateway->id] = $gateway->title;
        }
        foreach ($woocommerce->shipping->get_shipping_methods() as $act_id => $shipping) {
            // if ($shipping->enabled == 'no') continue;
            $skeys[$act_id] = $shipping->title ? $shipping->title : $shipping->method_title;
        }
        $this->keys = array(
            'keys' => $keys,
            'skeys' => $skeys,
        );
		return $this->keys;
    }
	function woocommerce_saphali_page_s_l () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'saphali-woocommerce-lite' ), '', array( 'response' => 403 ) );
		}

		if ( $this->get_checkout_type() === 'block' ) {
			// Block settings have a separate nonce checked when saving/resetting.
			require_once (SAPHALI_PLUGIN_DIR_PATH . 'admin/admin-page-block.php');
		} else {
			// Check intent before any classic settings file can process a POST.
			if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
				check_admin_referer( 'fields-nonce', '_wpnonce' );
			}
			require_once (SAPHALI_PLUGIN_DIR_PATH . 'admin/admin-page.php');
		}
	}
	public function get_checkout_type() {
		// CartCheckoutUtils::is_checkout_block_default()

		if(isset($this->checkout_type)) return $this->checkout_type;
        // Получаем ID страницы чекаута
		if(class_exists('CartCheckoutUtils')) {
			if(CartCheckoutUtils::is_checkout_block_default()) {
				$this->checkout_type = 'block';
				return $this->checkout_type;
			}
		}
        $checkout_page_id = wc_get_page_id( 'checkout' );

        if ( ! $checkout_page_id || $checkout_page_id <= 0 ) {
			$this->checkout_type = 'unknown';
            return $this->checkout_type;
        }

        // Получаем содержимое страницы чекаута
        $checkout_page_content = get_post_field( 'post_content', $checkout_page_id );

        if ( ! $checkout_page_content ) {
			$this->checkout_type = 'unknown';
			return $this->checkout_type;
        }

        // Проверяем на наличие шорткода [woocommerce_checkout]
        if ( has_shortcode( $checkout_page_content, 'woocommerce_checkout' ) ) {
			$this->checkout_type = 'classic';
			return $this->checkout_type;
        }

        // Проверяем, есть ли блоки WooCommerce
        if ( function_exists( 'has_blocks' ) && has_blocks( $checkout_page_id ) ) {
            $blocks = parse_blocks( $checkout_page_content );
			
			if ( $this->find_checkout_block( $blocks ) ) {
				$this->checkout_type = 'block';
				return $this->checkout_type;
			}
        }
		$this->checkout_type = 'unknown';
        return $this->checkout_type;
    }
	function find_checkout_block($blocks) {
		if ( ! is_array( $blocks ) ) {
			return false;
		}
	
		foreach ( $blocks as $block ) {
			// Проверяем, существует ли ключ 'blockName' и содержит ли он нужную подстроку.
			if ( isset( $block['blockName'] ) && strpos( $block['blockName'], 'woocommerce/checkout' ) !== false ) {
				return true;
			}
			// Если в блоке есть вложенные блоки, рекурсивно ищем среди них.
			if ( isset( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) && ! empty( $block['innerBlocks'] ) ) {
				if ( $this->find_checkout_block( $block['innerBlocks'] ) ) {
					return true;
				}
			}
		}
		return false;
	}
	function woocommerce_get_customer_meta_fields_saph_ed() {
		$show_fields = apply_filters('woocommerce_customer_meta_fields', array(
			'billing' => array(
				'title' => __('Customer Billing Address', 'woocommerce'),
				'fields' => array(
					'billing_first_name' => array(
							'label' => __('First name', 'woocommerce'),
							'description' => ''
						),
					'billing_last_name' => array(
							'label' => __('Last name', 'woocommerce'),
							'description' => ''
						),
					'billing_company' => array(
							'label' => __('Company', 'woocommerce'),
							'description' => ''
						),
					'billing_address_1' => array(
							'label' => __('Address 1', 'woocommerce'),
							'description' => ''
						),
					'billing_address_2' => array(
							'label' => __('Address 2', 'woocommerce'),
							'description' => ''
						),
					'billing_city' => array(
							'label' => __('Town / City', 'woocommerce'),
							'description' => ''
						),
					'billing_postcode' => array(
							'label' => __('Postcode / ZIP', 'woocommerce'),
							'description' => ''
						),
					'billing_state' => array(
							'label' => __('State / County', 'woocommerce'),
							'description' => __('Country or state code', 'woocommerce'),
						),
					'billing_country' => array(
							'label' => __('Country', 'woocommerce'),
							'description' => __('2 letter Country code', 'woocommerce'),
						),
					'billing_phone' => array(
							'label' => __('Telephone', 'woocommerce'),
							'description' => ''
						),
					'billing_email' => array(
							'label' => __('Email', 'woocommerce'),
							'description' => ''
						)
				)
			),
			'shipping' => array(
				'title' => __('Customer Shipping Address', 'woocommerce'),
				'fields' => array(
					'shipping_first_name' => array(
							'label' => __('First name', 'woocommerce'),
							'description' => ''
						),
					'shipping_last_name' => array(
							'label' => __('Last name', 'woocommerce'),
							'description' => ''
						),
					'shipping_company' => array(
							'label' => __('Company', 'woocommerce'),
							'description' => ''
						),
					'shipping_address_1' => array(
							'label' => __('Address 1', 'woocommerce'),
							'description' => ''
						),
					'shipping_address_2' => array(
							'label' => __('Address 2', 'woocommerce'),
							'description' => ''
						),
					'shipping_city' => array(
							'label' => __('City', 'woocommerce'),
							'description' => ''
						),
					'shipping_postcode' => array(
							'label' => __('Postcode', 'woocommerce'),
							'description' => ''
						),
					'shipping_state' => array(
							'label' => __('State/County', 'woocommerce'),
							'description' => __('State/County or state code', 'woocommerce')
						),
					'shipping_country' => array(
							'label' => __('Country', 'woocommerce'),
							'description' => __('2 letter Country code', 'woocommerce')
						)
				)
			)
		));
		return $show_fields;
	}
	function woocommerce_get_customer_meta_fields_saphali() {
		if ( ! isset( $this->fieldss ) ) {
			$this->fieldss = get_option( 'woocommerce_saphali_filds_filters' );
		}

		if ( ! is_array( $this->fieldss ) ) {
			return array();
		}

		$core_fields = $this->woocommerce_get_customer_meta_fields_saph_ed();
		$result      = array();

		foreach ( array( 'billing', 'shipping', 'order' ) as $type ) {
			if ( empty( $this->fieldss[ $type ] ) || ! is_array( $this->fieldss[ $type ] ) ) {
				continue;
			}

			foreach ( $this->fieldss[ $type ] as $key => $field ) {
				if ( isset( $core_fields[ $type ]['fields'][ $key ] ) || ! is_array( $field ) ) {
					continue;
				}

				foreach ( $field as $property => $value ) {
					if ( 'on' === $value ) {
						$field[ $property ] = true;
					} elseif ( in_array( $property, array( 'public', 'clear', 'required' ), true ) ) {
						$field[ $property ] = true === $value || 1 === $value || '1' === $value;
					}
				}

				$result[ $type ][ $key ] = $field;
			}
		}

		return $result;
	}
	function woocommerce_save_customer_meta_fields_saphali( $user_id ) {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_user', $user_id ) )
			return;

		$show_fields = $this->woocommerce_get_customer_meta_fields_saphali();
		if(!empty($show_fields["billing"])) {
			 $save_fields["billing"]['title'] = __('Customer Billing Address', 'woocommerce');
			 $save_fields["billing"]['fields'] = $show_fields["billing"];
		}
		if(!empty($show_fields["shipping"])) {
			 $save_fields["shipping"]['title'] = __('Customer Shipping Address', 'woocommerce');
			 $save_fields["shipping"]['fields'] = $show_fields["shipping"];
		}
		/* if(!empty($show_fields["order"])) {
			 $save_fields["order"]['title'] = __('Дополнительные поля', 'woocommerce');
			 $save_fields["order"]['fields'] = $show_fields["order"];
		} */
		if(isset($save_fields) && is_array($save_fields))
		foreach( $save_fields as $fieldset )
			foreach( $fieldset['fields'] as $key => $field )
				if ( isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) )
					update_user_meta( $user_id, $key, sanitize_text_field( wp_unslash( (string) $_POST[ $key ] ) ) );
	}
	function woocommerce_admin_order_data_after_billing_address_s($order) {
		$billing_data = $this->woocommerce_get_customer_meta_fields_saphali();
		
		echo '<div class="address">';
		if(is_array($billing_data["billing"])) {
		foreach ( $billing_data["billing"] as $key => $field ) : if (isset($field['show']) && !$field['show']) continue;

			 $field_name = '_'.$key;
			if ( version_compare( WOOCOMMERCE_VERSION, '2.1.0', '<' ) ) 
			$value_fild = @$order->order_custom_fields[$field_name][0];
			elseif ( version_compare( WOOCOMMERCE_VERSION, '3.0', '<' ) ) 
			$value_fild = $order->__get( $key );
			else $value_fild = $order->get_meta( '_' . $key );
			if( $value_fild && isset($field["type"]) && in_array($field["type"] , array('select', 'radio')) && isset($field["options"][$value_fild]) ) {
				$value_fild = $field["options"][$value_fild];
			}
			if ( $value_fild && !empty($field['label']) ) echo '<p><strong>'.esc_html( $field['label'] ).':</strong> '.esc_html( $value_fild ).'</p>';
			
			endforeach;
		}
		echo '</div>';
	}
	function woocommerce_admin_order_data_after_shipping_address_s($order) {
		$billing_data = $this->woocommerce_get_customer_meta_fields_saphali();
		echo '<div class="address">';
		if(is_array($billing_data["shipping"])) {
		foreach ( $billing_data["shipping"] as $key => $field ) : if (isset($field['show']) && !$field['show']) continue;

			 $field_name = '_'.$key;

			if ( version_compare( WOOCOMMERCE_VERSION, '2.1.0', '<' ) ) 
			$value_fild = @$order->order_custom_fields[$field_name][0];
			elseif ( version_compare( WOOCOMMERCE_VERSION, '3.0', '<' ) ) 
			$value_fild = $order->__get( $key );
			else $value_fild = $order->get_meta( '_' . $key );
			if ( $value_fild && !empty($field['label']) ) echo '<p><strong>'.esc_html( $field['label'] ).':</strong> '.esc_html( $value_fild ).'</p>';
			
			endforeach;
		}
		echo '</div>';
	}
	function woocommerce_admin_order_data_after_order_details_s($order) {
		$billing_data = $this->woocommerce_get_customer_meta_fields_saphali();
		echo '<div class="address">';
		if(isset($billing_data["order"]) && is_array($billing_data["order"])) {
		foreach ( $billing_data["order"] as $key => $field ) : if (isset($field['show']) && !$field['show']) continue;

			 $field_name = '_'.$key;
			if ( version_compare( WOOCOMMERCE_VERSION, '2.1.0', '<' ) ) 
			$value_fild = @$order->order_custom_fields[$field_name][0];
			elseif ( version_compare( WOOCOMMERCE_VERSION, '3.0', '<' ) ) 
			$value_fild = $order->__get( $key );
			else $value_fild = $order->get_meta( '_' . $key );
			if ( $value_fild && !empty($field['label']) ) 

			echo '<div class="form-field form-field-wide"><label>'. esc_html( $field['label'] ). ':</label> ' . esc_html( $value_fild ).'</div>';
			
			endforeach;
		}
		echo '</div>';
		
	}
	function saphali_custom_override_checkout_fields( $fields ) {
		
		if(! isset($this->fieldss) )
			$this->fieldss = get_option('woocommerce_saphali_filds_filters');
		$fieldss = $this->fieldss;
		
		if(isset($fieldss["billing"]["billing_city"]) && isset($fields["billing"]["billing_city"]["type"]) && $fields["billing"]["billing_city"]["type"] == 'select') {
			if(isset($fieldss["billing"]["billing_city"]["order"]))
			$fields["billing"]["billing_city"]["order"] =  $fieldss["billing"]["billing_city"]["order"];
			$fieldss["billing"]["billing_city"] = $fields["billing"]["billing_city"];
		}
		if(is_array($fieldss)) {
			$fields["billing"] = $fieldss["billing"];
			$fields["shipping"] = $fieldss["shipping"];
			$fields["order"] = $fieldss["order"];
		}
		foreach(array("billing", "shipping", "order") as $v)
		foreach($fields[$v] as $key => $value) {
			if(isset($fields[$v][$key]["order"]))
			$fields[$v][$key]["priority"] = $value["order"]+10;
			if(isset($fields[$v][$key]["label"]))
			$fields[$v][$key]["label"] = __($value["label"], 'woocommerce');
			if(isset($fields[$v][$key]["placeholder"]))
			$fields[$v][$key]["placeholder"] = __( __($value["placeholder"], 'saphali-woocommerce-lite'), 'woocommerce');
		}
		 return $fields;
	}
	function saphali_custom_edit_address_fields( $fields ) {
		global $wp;
		if(! isset($this->fieldss) )
			$this->fieldss = get_option('woocommerce_saphali_filds_filters');
		$fieldss = $this->fieldss;
		if(isset($fieldss["billing"]["billing_city"]) && isset($fields["billing"]["billing_city"]["type"]) && $fields["billing"]["billing_city"]["type"] == 'select') {
			if(isset($fieldss["billing"]["billing_city"]["order"]))
			$fields["billing"]["billing_city"]["order"] =  $fieldss["billing"]["billing_city"]["order"];
			$fieldss["billing"]["billing_city"] = $fields["billing"]["billing_city"];
		}
		$__fields = $_a_ = array();
		if(is_array($fieldss))
 		$_fields = $fieldss["billing"];
		if( isset($_fields) && is_array($_fields) )
		foreach($_fields as $key => $value) {
			if(str_replace( 'billing_','', $key ) != 'email')
			$__fields[wc_edit_address_i18n( sanitize_key( $wp->query_vars['edit-address'] ), true ) . '_' . str_replace( 'billing_','', $key ) ] = $value;
		}
		if(isset($fields["billing"]))
			foreach($__fields as $k => $_v) {
				
				if(isset($fields["billing"][$k]))
				$_a_[$k] = array_diff($__fields[$k], $fields["billing"][$k]);
				elseif(isset($fields[$k]))
				$_a_[$k] = array_diff($__fields[$k], $fields[$k]);
			}
		
		if(is_array($_a_) && is_array($fields) ) $fields = (array)$fields + (array)$_a_;
		$v = 'billing';
		foreach($fields as $key => $value) {
			if(isset($fields[$v][$key]["order"]))
			$fields[$v][$key]["priority"] = $value["order"]+10;
			if(isset($fields[$v][$key]["label"]))
			$fields[$v][$key]["label"] = __($value["label"], 'woocommerce');
			if(isset($fields[$v][$key]["placeholder"]))
			$fields[$v][$key]["placeholder"] = __($value["placeholder"], 'woocommerce');

			if(isset($fields[$key]["order"]))
			$fields[$key]["priority"] = $value["order"]+10;
			if(isset($fields[$key]["label"]))
			$fields[$key]["label"] = __($value["label"], 'woocommerce');
			if(isset($fields[$key]["placeholder"]))
			$fields[$key]["placeholder"] = __($value["placeholder"], 'woocommerce');
		}
		return $fields;
	}
	function saphali_custom_billing_fields( $fields ) {
		
		if(! isset($this->fieldss) )
			$this->fieldss = get_option('woocommerce_saphali_filds_filters');
		$fieldss = $this->fieldss;
		if(isset($fieldss["billing"]["billing_city"]) && isset($fields["billing_city"]["type"]) && $fields["billing_city"]["type"] == 'select') {
			if(isset($fieldss["billing"]["billing_city"]["order"]))
			$fields["billing_city"]["order"] =  $fieldss["billing"]["billing_city"]["order"];
			$fieldss["billing"]["billing_city"] = $fields["billing_city"];
		}
	
		if(is_array($fieldss))
 		$fields = $fieldss["billing"];
		$v = 'billing';
		foreach($fields as $key => $value) {
			if(isset($fields[$v][$key]["order"]))
			$fields[$v][$key]["priority"] = $value["order"]+10;
			elseif(isset($fields[$key]["order"]))
				$fields[$key]["priority"] = $value["order"]+10;
			if(isset($fields[$key]["label"]))
			$fields[$key]["label"] = __($value["label"], 'woocommerce');
			if(isset($fields[$key]["placeholder"]))
			$fields[$key]["placeholder"] = __($value["placeholder"], 'woocommerce');
			
		}
		// var_dump($fields["billing_city"]);
		return $fields;
	}
	function saphali_custom_shipping_fields( $fields ) {
		if(! isset($this->fieldss) )
			$this->fieldss = get_option('woocommerce_saphali_filds_filters');
		$fieldss = $this->fieldss;
		if(is_array($fieldss))
		$fields = $fieldss["shipping"];
		$v = 'shipping';
		foreach($fields as $key => $value) {
			if(isset($fields[$v][$key]["order"]))
			$fields[$v][$key]["priority"] = $value["order"]+10;
			elseif(isset($fields[$key]["order"]))
				$fields[$key]["priority"] = $value["order"]+10;
			if(isset($fields[$key]["label"]))
			$fields[$key]["label"] = __($value["label"], 'woocommerce');
			if(isset($fields[$key]["placeholder"]))
			$fields[$key]["placeholder"] = __($value["placeholder"], 'woocommerce');
		}
		return $fields;
	}
	public function store_order_id( $arg ) {
		if ( is_int( $arg ) ) $this->email_order_id = $arg;
		elseif ( is_array( $arg ) && array_key_exists( 'order_id', $arg ) ) $this->email_order_id = $arg['order_id'];
	}
	public function email_pickup_location( $template_name, $template_path, $located, $args = array() ) {
		global $_shipping_data, $_billing_data;
		if($template_name == 'emails/email-addresses.php' && isset($args["order"]) && is_object($args["order"]) ) {
			$id = method_exists($args["order"], 'get_id') ? $args["order"]->get_id() : $args["order"]->id;
			$this->email_order_id  = $id;
		}
		
		if ( $template_name == 'emails/email-addresses.php' && $this->email_order_id ) {

			$order = new WC_Order( $this->email_order_id );

			$billing_data = $this->woocommerce_get_customer_meta_fields_saphali();
			if ( ! is_array( $billing_data ) ) {
				return;
			}
			echo '<div class="address">';

			if ( ! empty( $billing_data['billing'] ) && is_array( $billing_data['billing'] ) && empty( $_billing_data ) ) {
				foreach ( $billing_data["billing"] as $key => $field ) : if (isset($field['show']) && !$field['show']) continue;
					$field_name = '_'.$key;
					if ( version_compare( WOOCOMMERCE_VERSION, '2.1.0', '<' ) ) 
					$value_fild = @$order->order_custom_fields[$field_name][0];
					elseif ( version_compare( WOOCOMMERCE_VERSION, '3.0', '<' ) ) 
					$value_fild = $order->__get( $key );
					else $value_fild = $order->get_meta( '_' . $key );
					if( $value_fild && isset($field["type"]) && in_array($field["type"] , array('select', 'radio')) && isset($field["options"][$value_fild]) ) {
						$value_fild = $field["options"][$value_fild];
					}
					if ( $value_fild && !empty($field['label']) ) 
					echo '<div class="form-field form-field-wide"><label><strong>'. esc_html( $field['label'] ). ':</strong></label> ' . esc_html( $value_fild ).'</div>';
				endforeach;
			}
			if ( ! empty( $billing_data['shipping'] ) && is_array( $billing_data['shipping'] ) && empty( $_shipping_data ) ) {
				foreach ( $billing_data["shipping"] as $key => $field ) : if (isset($field['show']) && !$field['show']) continue;
					$field_name = '_'.$key;
					if ( version_compare( WOOCOMMERCE_VERSION, '2.1.0', '<' ) ) 
					$value_fild = @$order->order_custom_fields[$field_name][0];
					elseif ( version_compare( WOOCOMMERCE_VERSION, '3.0', '<' ) ) 
					$value_fild = $order->__get( $key );
					else $value_fild = $order->get_meta( '_' . $key );
					if ( $value_fild  && !empty($field['label'])) 
					echo '<div class="form-field form-field-wide"><label><strong>'. esc_html( $field['label'] ). ':</strong></label> ' . esc_html( $value_fild ).'</div>';
				endforeach;
			}
			if ( ! empty( $billing_data['order'] ) && is_array( $billing_data['order'] ) ) {
			foreach ( $billing_data["order"] as $key => $field ) : if (isset($field['show']) && !$field['show']) continue;

				 $field_name = '_'.$key;
				if ( version_compare( WOOCOMMERCE_VERSION, '2.1.0', '<' ) ) 
					$value_fild = @$order->order_custom_fields[$field_name][0];
				elseif ( version_compare( WOOCOMMERCE_VERSION, '3.0', '<' ) ) 
					$value_fild = $order->__get( $key );
				else 
					$value_fild = $order->get_meta( '_' . $key );
				if ( $value_fild && !empty($field['label']) ) 

				echo '<div class="form-field form-field-wide"><label><strong>'. esc_html( $field['label'] ). ':</strong></label> ' . esc_html( $value_fild ).'</div>';
				
			endforeach;
			}
			echo '</div>';
		}
	}
	/* function formatted_billing_address($address, $order) {
		global $billing_data, $_billing_data;
		if( empty($billing_data) )
			$billing_data = $this->woocommerce_get_customer_meta_fields_saphali();
		if(is_array($billing_data["billing"])) {
			$_billing_data = true;
			$no_fild = array ('_billing_booking_delivery_t', '_billing_booking_delivery');
			foreach ( $billing_data["billing"] as $key => $field ) : if (isset($field['show']) && !$field['show'] ) continue;
				
				$field_name = '_'.$key;
				
				if(in_array($field_name, $no_fild)) continue;
				if ( version_compare( WOOCOMMERCE_VERSION, '2.1.0', '<' ) ) 
					$value_fild = @$order->order_custom_fields[$field_name][0];
				else
					$value_fild = $order->__get( $key );
				if ( $value_fild  && !empty($field['label'])) 
				echo  '<label><strong>'. $field['label']. ':</strong></label> ' . $value_fild.'<br />';
			endforeach;
		}
		return $address;
	} 
	function formatted_shipping_address($address, $order) {
	global $billing_data, $_shipping_data;
	if( empty($billing_data) )
		$billing_data = $this->woocommerce_get_customer_meta_fields_saphali();
		if(is_array($billing_data["shipping"])) {
			$_shipping_data = true;
			foreach ( $billing_data["shipping"] as $key => $field ) : if (isset($field['show']) && !$field['show']) continue;
				$field_name = '_'.$key;
				if ( version_compare( WOOCOMMERCE_VERSION, '2.1.0', '<' ) ) 
					$value_fild = @$order->order_custom_fields[$field_name][0];
				else
					$value_fild = $order->__get( $key );
				if ( $value_fild  && !empty($field['label'])) {
					echo  '<label><strong>'. $field['label']. ':</strong></label> ' . $value_fild.'<br />';
					$address[$key] = $value_fild;
				}
			endforeach;
		}
		return $address;
	}*/
	function order_pickup_location($order_id) {
		global $_billing_data, $_shipping_data;
		$order = new WC_Order( $order_id );
		
		if ( is_object($order) ) {

			$billing_data = $this->woocommerce_get_customer_meta_fields_saphali();

			echo '<div class="address">';

			if(isset($billing_data["billing"]) && is_array($billing_data["billing"]) && !$_billing_data) {
				foreach ( $billing_data["billing"] as $key => $field ) : if (isset($field['show']) && !$field['show']) continue;
					$field_name = '_'.$key;
					if ( version_compare( WOOCOMMERCE_VERSION, '2.1.0', '<' ) ) 
					$value_fild = @$order->order_custom_fields[$field_name][0];
					elseif ( version_compare( WOOCOMMERCE_VERSION, '3.0', '<' ) ) 
					$value_fild = $order->__get( $key );
					else $value_fild = $order->get_meta( '_' . $key );
					if( $value_fild && isset($field["type"]) && in_array($field["type"] , array('select', 'radio')) && isset($field["options"][$value_fild]) ) {
						$value_fild = $field["options"][$value_fild];
					}
					if ( $value_fild  && !empty($field['label'])) 
					echo '<div class="form-field form-field-wide"><label><strong>'. esc_html( $field['label'] ). ':</strong></label> ' . esc_html( $value_fild ).'</div>';
				endforeach;
			}
			if(isset($billing_data["shipping"]) && is_array($billing_data["shipping"]) && !$_shipping_data) {
				foreach ( $billing_data["shipping"] as $key => $field ) : if (isset($field['show']) && !$field['show']) continue;
					$field_name = '_'.$key;
					if ( version_compare( WOOCOMMERCE_VERSION, '2.1.0', '<' ) ) 
					$value_fild = @$order->order_custom_fields[$field_name][0];
					elseif ( version_compare( WOOCOMMERCE_VERSION, '3.0', '<' ) ) 
					$value_fild = $order->__get( $key );
					else $value_fild = $order->get_meta( '_' . $key );
					if ( $value_fild  && !empty($field['label']) ) 
					echo '<div class="form-field form-field-wide"><label><strong>'. esc_html( $field['label'] ). ':</strong></label> ' . esc_html( $value_fild ).'</div>';
				endforeach;
			}
			if(isset($billing_data["order"]) && is_array($billing_data["order"]) ) {
				foreach ( $billing_data["order"] as $key => $field ) : if (isset($field['show']) && !$field['show']) continue;
					$field_name = '_'.$key;
					if ( version_compare( WOOCOMMERCE_VERSION, '2.1.0', '<' ) ) 
					$value_fild = @$order->order_custom_fields[$field_name][0];
					elseif ( version_compare( WOOCOMMERCE_VERSION, '3.0', '<' ) ) 
					$value_fild = $order->__get( $key );
					else $value_fild = $order->get_meta( '_' . $key );
					if ( $value_fild && !empty($field['label']) ) 
					echo '<div class="form-field form-field-wide"><label><strong>'. esc_html( $field['label'] ). ':</strong></label> ' . esc_html( $value_fild ).'</div>';
				endforeach;
			}
			echo '</div>';
		}
	}
	function print_columns ($columns) {
		return $this->column_count_saphali;
	}
	function related_print_columns ($columns) {
		if( isset($columns['columns']) ) {
			$columns['columns'] = $this->column_count_saphali;
			$columns['posts_per_page'] = $this->column_count_saphali;
		}
		
		return $columns;
	}
	function print_script_columns($woocommerce_loop) {
		global $woocommerce_loop;
		if($woocommerce_loop['columns'] > 0 && $woocommerce_loop['columns'] != 4) {
		?>
		<style type='text/css'>
		.woocommerce ul.products li.product {
			width:<?php if($woocommerce_loop['columns'] <= 3 ) echo floor(100/$woocommerce_loop['columns'] - $woocommerce_loop['columns']); elseif($woocommerce_loop['columns'] > 3 )echo floor(100/$woocommerce_loop['columns'] - 4);?>%;
		}
		</style>
		<?php
		}
	}
 }

add_action('plugins_loaded', 'woocommerce_lang_s_l', 0);
if ( ! function_exists( 'woocommerce_lang_s_l' ) ) {
	function woocommerce_lang_s_l() {
		if ( ! defined( 'WOOCOMMERCE_VERSION' ) )
			return;
		if ( !version_compare( WOOCOMMERCE_VERSION, '8.5.0', '<' ) && ! defined( 'WC_BLOCKS_IS_FEATURE_PLUGIN' ) ) {
			define( 'WC_BLOCKS_IS_FEATURE_PLUGIN', true );
		}
		$lite = SaphWooManageFields();
		if( is_admin() )
			add_action( 'admin_enqueue_scripts',  array( $lite, 'admin_enqueue_scripts_page_saphali' ) );
	}
}
function SaphWooManageFields()
{
    return saphali_lite::instance();
}
//END

require_once (SAPHALI_PLUGIN_DIR_PATH . 'address-block-editor.php'); 

register_activation_hook( __FILE__, 'saphali_woo_lite_install' );

function saphali_woo_lite_install() {
	$filds_finish_filter = get_option('woocommerce_saphali_filds_filters');
	if($filds_finish_filter) {
		foreach($filds_finish_filter['billing'] as $k_f => $v_f) {
			$new_key = str_replace('billing_', '' , $k_f);
			if(in_array($new_key, array('country', 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode' ) )) {
				$locate[$new_key] = $v_f;
				if( isset($locate[$new_key]['clear']) && $locate[$new_key]['clear'] == 'on') $locate[$new_key]['clear'] = true;
				if( isset($locate[$new_key]['required']) && $locate[$new_key]['required'] == 'on') $locate[$new_key]['required'] = true;
			} elseif(in_array(str_replace('shipping_', '' , $k_f), array('country', 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode' ) )) {
				$locate[$new_key] = $filds_finish_filter['shipping'][$k_f];
				if( isset($locate[$new_key]['clear']) && $locate[$new_key]['clear'] == 'on') $locate[$new_key]['clear'] = true;
				if( isset($locate[$new_key]['required']) && $locate[$new_key]['required'] == 'on') $locate[$new_key]['required'] = true;
			}
			
		}
		update_option('woocommerce_saphali_filds_locate',$locate);
	}
}