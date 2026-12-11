<?php

defined( 'ABSPATH' ) || exit;

final class Evo_Support_WooCommerce {

	const ID = 'woocommerce';

	const PRODUCTS = 'woocommerce/products';

	const FINISHED = array( 'completed', 'cancelled', 'refunded', 'failed' );

	const VOID = array( 'pending', 'cancelled', 'refunded', 'failed' );

	const OPEN_SHOWN = 3;

	const ITEMS_SHOWN = 3;

	const TWICE_WITHIN = DAY_IN_SECONDS;

	const REFUSED = 'evo_support_refused_code';

	const REQUESTS = 'support-requests';

	const REQUESTS_RULES = 'evo_support_account_rules';

	public static function init(): void {
		add_action( 'evo_support_integrations', array( __CLASS__, 'register' ) );

		add_action( 'woocommerce_new_product', array( __CLASS__, 'product_changed' ) );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'product_changed' ) );
		add_action( 'woocommerce_new_product_variation', array( __CLASS__, 'variation_changed' ) );
		add_action( 'woocommerce_update_product_variation', array( __CLASS__, 'variation_changed' ) );
		add_action( 'woocommerce_product_set_stock', array( __CLASS__, 'stock_changed' ) );
		add_action( 'woocommerce_variation_set_stock', array( __CLASS__, 'stock_changed' ) );
		add_action( 'woocommerce_product_set_stock_status', array( __CLASS__, 'product_changed' ) );
		add_action( 'woocommerce_variation_set_stock_status', array( __CLASS__, 'variation_changed' ) );
		add_action( 'trashed_post', array( __CLASS__, 'post_changed' ) );
		add_action( 'untrashed_post', array( __CLASS__, 'post_changed' ) );
		add_action( 'deleted_post', array( __CLASS__, 'post_changed' ), 10, 2 );

		add_filter( 'woocommerce_coupon_error', array( __CLASS__, 'coupon_refused' ), 10, 3 );
		add_filter( 'woocommerce_get_query_vars', array( __CLASS__, 'account_query_vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'account_menu' ) );
		add_filter( 'woocommerce_endpoint_' . self::REQUESTS . '_title', array( __CLASS__, 'account_title' ) );
		add_action( 'woocommerce_account_' . self::REQUESTS . '_endpoint', array( __CLASS__, 'account_requests' ) );
		add_action( 'init', array( __CLASS__, 'account_rules' ), 21 );
		add_action( 'woocommerce_applied_coupon', array( __CLASS__, 'coupon_applied' ) );
		add_filter( 'rest_request_after_callbacks', array( __CLASS__, 'store_api_coupon' ), 10, 3 );
	}

	public static function coupon_refused( $message, $error = 0, $coupon = null ) {
		if ( $coupon instanceof WC_Coupon && WC_Coupon::E_WC_COUPON_ALREADY_APPLIED !== (int) $error ) {
			self::keep_refused( (string) $coupon->get_code() );
		}

		return $message;
	}

	public static function coupon_applied(): void {
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->__unset( self::REFUSED );
		}
	}

	public static function store_api_coupon( $response, $handler = null, $request = null ) {
		if ( ! $request instanceof WP_REST_Request || ! preg_match( '#^/wc/store(/v\d+)?/cart/apply-coupon$#', (string) $request->get_route() ) ) {
			return $response;
		}

		$refused = is_wp_error( $response ) || ( $response instanceof WP_REST_Response && $response->get_status() >= 400 );
		if ( $refused && function_exists( 'wc_format_coupon_code' ) ) {
			self::keep_refused( (string) wc_format_coupon_code( (string) $request->get_param( 'code' ) ) );
		}

		return $response;
	}

	private static function keep_refused( string $code ): void {
		$code = trim( $code );
		if ( '' !== $code && function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( self::REFUSED, $code );
		}
	}

	public static function account_on(): bool {
		return self::active() && (bool) Evo_Support_Settings::get( 'requestsAccount' );
	}

	public static function account_query_vars( $vars ): array {
		$vars = (array) $vars;

		if ( self::account_on() ) {
			$vars[ self::REQUESTS ] = self::REQUESTS;
		}

		return $vars;
	}

	public static function account_rules(): void {
		$wanted = self::account_on() ? '1' : '0';

		if ( self::active() && get_option( self::REQUESTS_RULES, '' ) !== $wanted ) {
			update_option( self::REQUESTS_RULES, $wanted, true );
			flush_rewrite_rules( false );
		}
	}

	public static function account_menu( $items ): array {
		$items = (array) $items;

		if ( ! self::account_on() ) {
			return $items;
		}

		$logout = $items['customer-logout'] ?? null;
		unset( $items['customer-logout'] );
		$items[ self::REQUESTS ] = __( 'Support requests', 'evo-support' );
		if ( null !== $logout ) {
			$items['customer-logout'] = $logout;
		}

		return $items;
	}

	public static function account_title(): string {
		return __( 'Support requests', 'evo-support' );
	}

	public static function account_requests(): void {
		if ( ! self::account_on() ) {
			return;
		}

		Evo_Support_Requests::enqueue( 'account' );
		Evo_Support_Requests::print_host();
	}

	public static function active(): bool {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_orders' ) && function_exists( 'WC' );
	}

	public static function register(): void {
		if ( ! self::active() ) {
			return;
		}

		evo_support_register_integration(
			self::ID,
			array(
				'title'       => 'WooCommerce',
				'description' => __( 'Found on this site.', 'evo-support' ),
				'status'      => __( 'Active', 'evo-support' ),
				'rows'        => array(
					array(
						'key'         => 'wcPanel',
						'label'       => __( 'Orders and cart beside the chat', 'evo-support' ),
						'description' => __( 'The team sees what the visitor bought and what is in their cart.', 'evo-support' ),
						'controls'    => array( 'cards', 'account', 'orders', 'fill', 'cart' ),
					),
					array(
						'key'         => 'wcLookup',
						'label'       => __( 'The assistant looks up orders and stock', 'evo-support' ),
						'description' => __( 'Only the orders the visitor placed.', 'evo-support' ),
						'controls'    => array( 'tools' ),
					),
					array(
						'key'         => 'wcProducts',
						'label'       => __( 'Products in the knowledge base', 'evo-support' ),
						'description' => __( 'Names, descriptions and prices, kept current.', 'evo-support' ),
						'controls'    => array( 'knowledge' ),
					),
				),
				'cards'       => array( __CLASS__, 'cards' ),
				'account'     => array( __CLASS__, 'account' ),
				'orders'      => array( __CLASS__, 'order_count' ),
				'fill'        => array( __CLASS__, 'fill' ),
				'cart'        => array( __CLASS__, 'cart' ),
				'tools'       => self::tools(),
				'knowledge'   => array(
					'products' => array(
						'label'     => __( 'Products', 'evo-support' ),
						'hint'      => __( 'From WooCommerce', 'evo-support' ),
						'detail'    => array( __CLASS__, 'products_detail' ),
						'count'     => array( __CLASS__, 'product_count' ),
						'documents' => array( __CLASS__, 'product_documents' ),
						'document'  => array( __CLASS__, 'product_document' ),
					),
				),
				'conditions'  => array( __CLASS__, 'conditions' ),
				'pages'       => array(
					array(
						'value' => 'product',
						'label' => __( 'a product', 'evo-support' ),
						'is'    => 'is_product',
					),
					array(
						'value' => 'category',
						'label' => __( 'a category', 'evo-support' ),
						'is'    => 'is_product_category',
					),
					array(
						'value' => 'cart',
						'label' => __( 'the cart', 'evo-support' ),
						'is'    => 'is_cart',
					),
					array(
						'value' => 'checkout',
						'label' => __( 'the checkout', 'evo-support' ),
						'is'    => 'is_checkout',
					),
				),
				'facts'       => array( __CLASS__, 'facts' ),
				'fields'      => array(
					array(
						'kind'   => 'order',
						'label'  => __( 'Order, from WooCommerce', 'evo-support' ),
						'badge'  => __( 'Order', 'evo-support' ),
						'detail' => __( 'From WooCommerce', 'evo-support' ),
						'check'  => array( __CLASS__, 'form_order' ),
						'mine'   => array( __CLASS__, 'form_my_orders' ),
					),
					array(
						'kind'    => 'product',
						'label'   => __( 'Product, from WooCommerce', 'evo-support' ),
						'badge'   => __( 'Product', 'evo-support' ),
						'detail'  => __( 'From WooCommerce', 'evo-support' ),
						'choices' => array( __CLASS__, 'form_products' ),
						'check'   => array( __CLASS__, 'form_product' ),
					),
				),
			)
		);
	}

	public static function form_order( $value, array $who ) {
		$number = trim( ltrim( trim( sanitize_text_field( (string) $value ) ), '#' ) );
		if ( '' === $number ) {
			return array(
				'value' => '',
				'url'   => '',
			);
		}
		if ( strlen( $number ) > 40 || ! preg_match( '/^[\p{L}\p{N}._\/-]+$/u', $number ) ) {
			return new WP_Error( 'evo_support_form_order', __( 'An order number is the number in your order email, as #1094.', 'evo-support' ) );
		}

		$order = self::find_order(
			$number,
			array(
				'user'  => (int) ( $who['user'] ?? 0 ),
				'email' => strtolower( (string) ( $who['email'] ?? '' ) ),
			)
		);

		if ( ! $order ) {
			return array(
				'value' => '#' . $number,
				'url'   => '',
			);
		}

		$products = array();
		foreach ( $order->get_items() as $item ) {
			$name = html_entity_decode( wp_strip_all_tags( (string) $item->get_name() ), ENT_QUOTES );
			if ( '' !== $name && ! in_array( $name, $products, true ) && count( $products ) < 50 ) {
				$products[] = $name;
			}
		}

		return array(
			'value'    => self::number( $order ),
			'url'      => (string) $order->get_edit_order_url(),
			'total'    => (float) $order->get_total(),
			'state'    => preg_replace( '/^wc-/', '', (string) $order->get_status() ),
			'products' => $products,
		);
	}

	public static function form_products(): array {
		$ids = wc_get_products(
			array(
				'status'     => 'publish',
				'visibility' => 'visible',
				'limit'      => 200,
				'orderby'    => 'date',
				'order'      => 'DESC',
				'return'     => 'ids',
			)
		);

		$names = array();
		foreach ( (array) $ids as $id ) {
			$product = wc_get_product( (int) $id );
			if ( self::is_public( $product ) ) {
				$names[] = html_entity_decode( $product->get_name(), ENT_QUOTES );
			}
		}

		return array_values( array_unique( $names ) );
	}

	public static function form_product( $value ): array {
		$name = mb_substr( trim( sanitize_text_field( (string) $value ) ), 0, 200 );
		$url  = '';

		if ( '' !== $name ) {
			$found = get_posts(
				array(
					'post_type'   => 'product',
					'post_status' => 'publish',
					'title'       => $name,
					'numberposts' => 1,
					'fields'      => 'ids',
				)
			);
			$product = $found ? wc_get_product( (int) $found[0] ) : null;
			if ( self::is_public( $product ) ) {
				$url = admin_url( 'post.php?post=' . $product->get_id() . '&action=edit' );
			}
		}

		return array(
			'value' => $name,
			'url'   => $url,
		);
	}

	public static function cards( array $conversation, ?array $visitor, string $context = 'chat' ): ?array {
		$cart = $visitor ? Evo_Support_Integrations::cart_of( (int) $visitor['id'] ) : null;
		$rows = array();
		foreach ( $cart ? $cart['items'] : array() as $item ) {
			$rows[] = array(
				'label' => $item['name'],
				/* translators: %d: how many of a product are in the cart */
				'value' => sprintf( _x( '× %d', 'How many of a product are in the cart', 'evo-support' ), $item['qty'] ),
			);
		}

		if ( 'visitor' === $context ) {
			if ( empty( $rows ) ) {
				return null;
			}

			return array(
				'id'   => 'cart',
				'list' => array(
					/* translators: %s: what the cart is worth, as €33.50 */
					'title' => '' !== $cart['total'] ? sprintf( __( 'In the cart now, %s', 'evo-support' ), $cart['total'] ) : __( 'In the cart now', 'evo-support' ),
					'rows'  => $rows,
				),
			);
		}

		$who      = self::who( $visitor );
		$customer = self::customer( $who );
		$orders   = self::orders( $who, 20 );

		$typed = $visitor && (int) $visitor['user_id'] <= 0 && $customer['count'] > 0;

		$line = '';
		if ( $typed ) {
			/* translators: %s: this site, whose store has a customer with the email */
			$line = sprintf( __( 'A customer of %s has this email.', 'evo-support' ), Evo_Support_Mail::site_name() );
		} elseif ( $customer['count'] > 0 ) {
			$line = sprintf(
				/* translators: 1: the month a customer first ordered, as March 2025, 2: how many orders they placed */
				_n( 'Customer since %1$s, %2$d order', 'Customer since %1$s, %2$d orders', $customer['count'], 'evo-support' ),
				$customer['since'],
				$customer['count']
			);
		}

		$items = array();
		foreach ( self::shown( $orders ) as $order ) {
			$items[] = self::order_item( $order, $orders );
		}

		$card = array(
			'id'    => 'customer',
			'lines' => '' === $line ? array() : array( array( 'value' => $line ) ),
			'items' => $items,
		);

		if ( ! empty( $rows ) ) {
			$card['list'] = array(
				/* translators: %s: what the cart is worth, as €33.50 */
				'title' => '' !== $cart['total'] ? sprintf( __( 'In the cart now, %s', 'evo-support' ), $cart['total'] ) : __( 'In the cart now', 'evo-support' ),
				'rows'  => $rows,
			);
			$note = self::cart_note( $cart );
			if ( '' !== $note ) {
				$card['list']['note'] = $note;
			}
		}
		if ( empty( $orders ) ) {
			$card['empty'] = __( 'No orders yet', 'evo-support' );
		}
		if ( $typed ) {
			$card['note'] = sprintf(
				/* translators: %s: the visitor's first name */
				__( '%s is not signed in here, so the email is only what they typed. Check before you share order details.', 'evo-support' ),
				(string) strtok( Evo_Support_Visitors::name( $visitor ), ' ' )
			);
		}

		return $card;
	}

	public static function account( array $visitor ): string {
		$who = self::who( $visitor );

		if ( $who['user'] > 0 ) {
			$user = get_userdata( $who['user'] );
			if ( self::customer( $who )['count'] > 0 || ( $user && in_array( 'customer', (array) $user->roles, true ) ) ) {
				return __( 'Customer, signed in', 'evo-support' );
			}

			return '';
		}

		if ( '' !== $who['email'] && self::customer( $who )['count'] > 0 ) {
			return __( 'Guest, a customer by their email', 'evo-support' );
		}

		return '';
	}

	public static function order_count( array $visitor ): int {
		return self::customer( self::who( $visitor ) )['count'];
	}

	public static function fill( array $conversation, ?array $visitor ): array {
		$orders = self::orders( self::who( $visitor ), 50 );
		if ( empty( $orders ) ) {
			return array();
		}

		$texts = array();
		if ( ! empty( $conversation['id'] ) ) {
			$page = Evo_Support_Messages::page(
				(int) $conversation['id'],
				array(
					'team'  => true,
					'limit' => 100,
				)
			);
			foreach ( array_reverse( $page['messages'] ) as $message ) {
				if ( in_array( $message['kind'], array( 'text', 'email' ), true ) && '' !== (string) $message['text'] ) {
					$texts[] = (string) $message['text'];
				}
			}
		}

		foreach ( $texts as $text ) {
			foreach ( $orders as $order ) {
				$number = ltrim( (string) $order->get_order_number(), '#' );
				if ( '' !== $number && preg_match( '/(?<![\p{L}\p{N}])#?' . preg_quote( $number, '/' ) . '(?![\p{L}\p{N}])/u', $text ) ) {
					return array( 'order' => self::number( $order ) );
				}
			}
		}

		foreach ( $orders as $order ) {
			if ( ! in_array( $order->get_status(), self::FINISHED, true ) && 'pending' !== $order->get_status() ) {
				return array( 'order' => self::number( $order ) );
			}
		}

		return array();
	}

	public static function cart( ?array $visitor = null ): ?array {
		if ( ! self::active() || ! did_action( 'woocommerce_init' ) ) {
			return null;
		}

		if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
		if ( ! WC()->cart ) {
			return null;
		}

		$items = array();
		$value = 0.0;
		$tax   = WC()->cart->display_prices_including_tax();

		foreach ( WC()->cart->get_cart() as $line ) {
			$product = $line['data'] ?? null;
			if ( ! $product instanceof WC_Product ) {
				continue;
			}

			$qty     = max( 1, (int) $line['quantity'] );
			$items[] = array(
				'name' => self::options_after( (string) $product->get_title(), self::cart_options( (array) ( $line['variation'] ?? array() ) ) ),
				'qty'  => $qty,
			);

			$value += isset( $line['line_total'], $line['line_subtotal'] )
				? (float) $line['line_total'] + ( $tax ? (float) ( $line['line_tax'] ?? 0 ) : 0 )
				: (float) wc_get_price_to_display( $product, array( 'qty' => $qty ) );
		}

		$currency = get_woocommerce_currency();
		$value    = round( $value, wc_get_price_decimals() );
		$rates    = self::rates_chosen();
		$shipped = $value;
		foreach ( $rates as $rate ) {
			$shipped += (float) $rate->get_cost() + ( $tax ? array_sum( array_map( 'floatval', (array) $rate->get_taxes() ) ) : 0 );
		}

		$cart = array(
			'items'    => $items,
			'total'    => empty( $items ) ? '' : self::money( round( $shipped, wc_get_price_decimals() ), $currency ),
			'value'    => $value,
			'currency' => $currency,
		);

		$codes = array_values( array_filter( array_map( 'strval', (array) WC()->cart->get_applied_coupons() ) ) );
		if ( ! empty( $codes ) ) {
			$cart['codes'] = array_map( 'wc_strtoupper', $codes );
		}
		$refused = WC()->session ? trim( (string) WC()->session->get( self::REFUSED, '' ) ) : '';
		if ( '' !== $refused ) {
			$cart['refused'] = wc_strtoupper( $refused );
		}
		$shipping = self::shipping_chosen( $rates );
		if ( '' !== $shipping ) {
			$cart['shipping'] = $shipping;
		}

		return $cart;
	}

	private static function rates_chosen(): array {
		if ( ! WC()->session || ! function_exists( 'wc_shipping_enabled' ) || ! wc_shipping_enabled() ) {
			return array();
		}

		$rates = array();
		foreach ( (array) WC()->session->get( 'chosen_shipping_methods', array() ) as $package => $id ) {
			$found = WC()->session->get( 'shipping_for_package_' . $package );
			$rate  = is_array( $found ) && isset( $found['rates'][ $id ] ) ? $found['rates'][ $id ] : null;
			if ( $rate instanceof WC_Shipping_Rate ) {
				$rates[] = $rate;
			}
		}

		return $rates;
	}

	private static function shipping_chosen( array $rates ): string {
		$labels = array();
		foreach ( $rates as $rate ) {
			if ( '' !== trim( (string) $rate->get_label() ) ) {
				$labels[] = html_entity_decode( wp_strip_all_tags( (string) $rate->get_label() ), ENT_QUOTES, 'UTF-8' );
			}
		}

		return implode( ', ', array_unique( $labels ) );
	}

	public static function cart_note( array $cart ): string {
		$parts = array();
		$codes = (array) ( $cart['codes'] ?? array() );

		if ( ! empty( $codes ) ) {
			/* translators: %s: the discount codes applied to the cart, as GUJI10 */
			$parts[] = sprintf( _n( 'Code %s applied', 'Codes %s applied', count( $codes ), 'evo-support' ), implode( ', ', $codes ) );
		} elseif ( '' !== (string) ( $cart['refused'] ?? '' ) ) {
			/* translators: %s: the discount code the store refused, as GUJI 10 */
			$parts[] = sprintf( __( 'A code was refused: %s', 'evo-support' ), (string) $cart['refused'] );
		}
		if ( '' !== (string) ( $cart['shipping'] ?? '' ) ) {
			$parts[] = (string) $cart['shipping'];
		}

		return implode( ' · ', $parts );
	}

	public static function tools(): array {
		return array(
			array(
				'name'         => 'woocommerce_order',
				'lookup'       => 'orders',
				'lookup_label' => __( 'The orders of the visitor and their status', 'evo-support' ),
				'description'  => 'Looks up orders of the visitor in the store: status, items, total, shipping, tracking and the notes sent to them. With an order number it finds that one order, when it was placed from the account of the visitor or with the email the visitor gives. Without a number it lists the latest orders placed from the account of a signed-in visitor. It never shows an order of anyone else, so never guess a number or an email.',
				'parameters'   => array(
					'type'                 => 'object',
					'properties'           => array(
						'number' => array(
							'type'        => 'string',
							'description' => 'The order number as the visitor wrote it, with or without #. Leave it out to list the latest orders of a signed-in visitor.',
						),
						'email'  => array(
							'type'        => 'string',
							'description' => 'The email the order was placed with, as the visitor wrote it in the chat. Needed with a number when the visitor is not signed in and has not given their email.',
						),
					),
					'additionalProperties' => false,
				),
				'callback'     => array( __CLASS__, 'tool_order' ),
			),
			array(
				'name'         => 'woocommerce_product',
				'lookup'       => 'products',
				'lookup_label' => __( 'Products and their stock', 'evo-support' ),
				'description'  => 'Finds products of the store by name or words from it: the price, whether it is in stock, the options it comes in with the price and stock of each, a short description and the address of its page.',
				'parameters'   => array(
					'type'                 => 'object',
					'properties'           => array(
						'search' => array(
							'type'        => 'string',
							'description' => 'A product name or words from it, such as Ethiopia Guji.',
						),
					),
					'required'             => array( 'search' ),
					'additionalProperties' => false,
				),
				'callback'     => array( __CLASS__, 'tool_product' ),
			),
		);
	}

	public static function tool_order( array $args, array $conversation = array(), ?array $visitor = null ): array {
		$who    = self::who( $visitor );
		$number = ltrim( trim( sanitize_text_field( (string) ( $args['number'] ?? '' ) ) ), '#' );
		$email  = strtolower( sanitize_email( (string) ( $args['email'] ?? '' ) ) );

		if ( '' === $number ) {
			if ( $who['user'] <= 0 ) {
				return self::refusal( 'needs_number', 'The visitor is not signed in, so their orders are found by number alone. Ask for the order number, and the email it was placed with if they have not given it.' );
			}

			$account = array(
				'user'  => $who['user'],
				'email' => '',
			);
			$orders  = self::orders( $account, 5 );

			return array(
				'content' =>array(
					'orders' => array_map( array( __CLASS__, 'describe_order' ), $orders ),
				),
				'sources' => array_map( array( __CLASS__, 'order_source' ), $orders ),
			);
		}

		$proof = array(
			'user'  => $who['user'],
			'email' => is_email( $email ) ? $email : $who['email'],
		);
		if ( $proof['user'] <= 0 && '' === $proof['email'] ) {
			return self::refusal( 'needs_email', 'The visitor is not signed in and has given no email. Ask for the email the order was placed with, then look the order up again with it.' );
		}

		$order = self::find_order( $number, $proof );
		if ( ! $order ) {
			return self::refusal( 'not_found', 'No order with this number was placed from the account of the visitor or with that email. Ask them to check the number and the email it was placed with. Never guess.' );
		}

		return array(
			'content' =>array( 'order' => self::describe_order( $order ) ),
			'sources' => array( self::order_source( $order ) ),
		);
	}

	public static function tool_product( array $args ): array {
		$search = trim( sanitize_text_field( (string) ( $args['search'] ?? '' ) ) );
		if ( '' === $search ) {
			return self::refusal( 'needs_search', 'Give the name of a product, or words from it.' );
		}

		$store    = WC_Data_Store::load( 'product' );
		$found    = array();
		$sources  = array();
		$products = (array) $store->search_products( $search, '', false, false, 20 );

		foreach ( $products as $id ) {
			$product = wc_get_product( (int) $id );
			if ( ! self::is_public( $product ) ) {
				continue;
			}

			$found[]   = self::describe_product( $product );
			$sources[] = array(
				'label'   => $product->get_name(),
				'url'     => (string) get_permalink( $product->get_id() ),
				'teamUrl' => (string) get_edit_post_link( $product->get_id(), 'raw' ),
			);
			if ( count( $found ) >= 5 ) {
				break;
			}
		}

		if ( empty( $found ) ) {
			return self::refusal( 'not_found', 'No product of the store matches these words. Try other words, or say the store does not sell it.' );
		}

		return array(
			'content' =>array( 'products' => $found ),
			'sources' => $sources,
		);
	}

	public static function product_count(): int {
		$all    = wc_get_products(
			array(
				'status'   => 'publish',
				'limit'    => 1,
				'paginate' => true,
				'return'   => 'ids',
			)
		);
		$hidden = wc_get_products(
			array(
				'status'     => 'publish',
				'visibility' => 'hidden',
				'limit'      => 1,
				'paginate'   => true,
				'return'     => 'ids',
			)
		);

		return max( 0, (int) $all->total - (int) $hidden->total );
	}

	public static function products_detail( int $count ): string {
		/* translators: %s: how many products the store has */
		return sprintf( _n( 'All %s product, from WooCommerce', 'All %s products, from WooCommerce', $count, 'evo-support' ), number_format_i18n( $count ) );
	}

	public static function product_documents( int $page, int $per_page ): array {
		$result = wc_get_products(
			array(
				'status'   => 'publish',
				'limit'    => $per_page,
				'page'     => $page,
				'orderby'  => 'ID',
				'order'    => 'ASC',
				'paginate' => true,
			)
		);

		$documents = array();
		foreach ( (array) $result->products as $product ) {
			if ( self::is_public( $product ) ) {
				$documents[] = self::passage( $product );
			}
		}

		return array(
			'documents' => $documents,
			'more'      => $page < (int) $result->max_num_pages,
		);
	}

	public static function product_document( string $key ): ?array {
		if ( ! preg_match( '/^product:(\d+)$/', $key, $match ) ) {
			return null;
		}

		$product = wc_get_product( (int) $match[1] );

		return self::is_public( $product ) ? self::passage( $product ) : null;
	}

	public static function product_changed( $product ): void {
		$id = $product instanceof WC_Product ? $product->get_id() : (int) $product;

		if ( $id > 0 && Evo_Support_Integrations::enabled( self::ID, 'knowledge' ) ) {
			Evo_Support_Integrations::knowledge_changed( self::PRODUCTS, 'product:' . $id );
		}
	}

	public static function variation_changed( $variation ): void {
		$variation = $variation instanceof WC_Product ? $variation : wc_get_product( (int) $variation );

		if ( $variation instanceof WC_Product ) {
			self::product_changed( $variation->get_parent_id() > 0 ? $variation->get_parent_id() : $variation->get_id() );
		}
	}

	public static function stock_changed( $product ): void {
		if ( $product instanceof WC_Product ) {
			self::product_changed( $product->get_parent_id() > 0 ? $product->get_parent_id() : $product->get_id() );
		}
	}

	public static function post_changed( $id, $post = null ): void {
		$type = $post instanceof WP_Post ? $post->post_type : get_post_type( (int) $id );

		if ( 'product' === $type ) {
			self::product_changed( (int) $id );
		}
	}

	public static function conditions(): array {
		$symbol = self::active() ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '';
		$place  = (string) get_option( 'woocommerce_currency_pos', 'left' );
		$amount = array(
			'type'    => 'number',
			'label'   => __( 'Worth', 'evo-support' ),
			'unit'    => $symbol,
			'min'     => 0,
			'step'    => 1,
			'default' => 40,
		);
		if ( 0 === strpos( $place, 'left' ) ) {
			$amount['prefix'] = 'left_space' === $place ? $symbol . ' ' : $symbol;
		} else {
			$amount['suffix'] = 'right_space' === $place ? ' ' . $symbol : $symbol;
		}

		return array(
			array(
				'key'     => 'cart',
				'label'   => __( 'The cart is worth at least', 'evo-support' ),
				'control' => $amount,
				/* translators: %s: an amount of money, as €40 */
				'summary' => __( 'a cart of %s or more', 'evo-support' ),
				'fact'    => 'cart',
				'compare' => 'atLeast',
				'check'   => array( __CLASS__, 'check_cart' ),
			),
			array(
				'key'     => 'customer',
				'label'   => __( 'They are', 'evo-support' ),
				'control' => array(
					'type'    => 'select',
					'label'   => __( 'Who', 'evo-support' ),
					'default' => 'guest',
					'options' => array(
						array(
							'value' => 'signed',
							'label' => __( 'a signed-in customer', 'evo-support' ),
						),
						array(
							'value' => 'guest',
							'label' => __( 'a guest', 'evo-support' ),
						),
					),
				),
				'summary' => '%s',
				'fact'    => 'customer',
				'compare' => 'is',
				'check'   => array( __CLASS__, 'check_customer' ),
			),
		);
	}

	public static function facts(): array {
		$value = 0.0;
		if ( self::active() && WC()->cart ) {
			$cart  = self::cart();
			$value = $cart ? $cart['value'] : 0.0;
		}

		return array(
			'cart'     => $value,
			'customer' => is_user_logged_in() ? 'signed' : 'guest',
		);
	}

	public static function check_cart( $value, ?array $visitor = null ): bool {
		$cart = self::cart( $visitor );

		return null !== $cart && ! empty( $cart['items'] ) && $cart['value'] >= (float) $value;
	}

	public static function check_customer( $value, ?array $visitor = null ): bool {
		$signed = is_user_logged_in() || ( $visitor && (int) ( $visitor['user_id'] ?? 0 ) > 0 );

		return ( $signed ? 'signed' : 'guest' ) === (string) $value;
	}

	private static function who( ?array $visitor ): array {
		$user  = $visitor ? (int) ( $visitor['user_id'] ?? 0 ) : 0;
		$email = '';

		if ( $user > 0 ) {
			$account = get_userdata( $user );
			$user    = $account ? $user : 0;
			$email   = $account ? (string) $account->user_email : '';
		} elseif ( $visitor && is_email( (string) ( $visitor['email'] ?? '' ) ) ) {
			$email = (string) $visitor['email'];
		}

		return array(
			'user'  => $user,
			'email' => strtolower( $email ),
		);
	}

	private static function statuses(): array {
		$statuses = array();
		foreach ( array_keys( wc_get_order_statuses() ) as $status ) {
			$status = 0 === strpos( $status, 'wc-' ) ? substr( $status, 3 ) : $status;
			if ( 'checkout-draft' !== $status ) {
				$statuses[] = $status;
			}
		}

		return $statuses;
	}

	private static function orders( array $who, int $limit ): array {
		$customer = array_values( array_filter( array( $who['user'] > 0 ? $who['user'] : null, '' !== $who['email'] ? $who['email'] : null ) ) );
		if ( empty( $customer ) ) {
			return array();
		}

		$orders = array_values(
			array_filter(
				(array) wc_get_orders(
					array(
						'customer' => $customer,
						'type'     => 'shop_order',
						'status'   => self::statuses(),
						'limit'    => $limit,
						'orderby'  => 'date',
						'order'    => 'DESC',
					)
				),
				static function ( $order ) {
					return $order instanceof WC_Order;
				}
			)
		);

		usort(
			$orders,
			static function ( $a, $b ) {
				return array( self::placed( $b ), $b->get_id() ) <=> array( self::placed( $a ), $a->get_id() );
			}
		);

		return $orders;
	}

	private static function customer( array $who ): array {
		$customer = array_values( array_filter( array( $who['user'] > 0 ? $who['user'] : null, '' !== $who['email'] ? $who['email'] : null ) ) );
		if ( empty( $customer ) ) {
			return array(
				'count' => 0,
				'since' => '',
			);
		}

		$result = wc_get_orders(
			array(
				'customer' => $customer,
				'type'     => 'shop_order',
				'status'   => array_values( array_diff( self::statuses(), self::VOID ) ),
				'limit'    => 1,
				'paginate' => true,
				'orderby'  => 'date',
				'order'    => 'ASC',
			)
		);
		$first  = $result->orders[0] ?? null;

		return array(
			'count' => (int) $result->total,
			/* translators: the month a customer first ordered, a PHP date format: F the month, Y the year */
			'since' => $first instanceof WC_Order ? wc_format_datetime( $first->get_date_created(), _x( 'F Y', 'The month a customer first ordered', 'evo-support' ) ) : '',
		);
	}

	private static function shown( array $orders ): array {
		$going = array();
		$over  = null;

		foreach ( $orders as $order ) {
			if ( in_array( $order->get_status(), self::FINISHED, true ) ) {
				$over = $over ?? $order;
			} elseif ( count( $going ) < self::OPEN_SHOWN ) {
				$going[] = $order;
			}
		}

		return null === $over ? $going : array_merge( $going, array( $over ) );
	}

	private static function order_item( WC_Order $order, array $orders ): array {
		$status = $order->get_status();
		$tones  = array(
			'processing' => 'accent',
			'completed'  => 'success',
		);

		$item = array(
			/* translators: %s: an order number, as #1042 */
			'title' => sprintf( _x( 'Order %s', 'An order by its number', 'evo-support' ), self::number( $order ) ),
			'badge' => wc_get_order_status_name( $status ),
			'tone'  => $tones[ $status ] ?? 'grey',
			'lines' => self::order_lines( $order, self::ITEMS_SHOWN ),
			'note'  => self::twice( $order, $orders ),
			'total' => self::money( (float) $order->get_total(), $order->get_currency() ),
		);

		if ( current_user_can( 'edit_shop_orders' ) ) {
			$item['link'] = array(
				'label' => __( 'Open order', 'evo-support' ),
				'url'   => $order->get_edit_order_url(),
			);
		}

		return $item;
	}

	private static function order_lines( WC_Order $order, int $limit = 0 ): array {
		$lines = array();
		$items = array_values( $order->get_items( 'line_item' ) );

		foreach ( $items as $index => $item ) {
			if ( $limit > 0 && $index >= $limit ) {
				$more = count( $items ) - $limit;
				/* translators: %d: how many more items an order has */
				$lines[] = sprintf( _n( '%d more item', '%d more items', $more, 'evo-support' ), $more );
				break;
			}
			if ( $item instanceof WC_Order_Item_Product ) {
				$lines[] = self::item_line( $item );
			}
		}

		return $lines;
	}

	private static function item_line( WC_Order_Item_Product $item ): string {
		$options = self::item_options( $item );
		$name    = (string) $item->get_name();
		$suffix  = ' - ' . implode( ', ', $options );

		if ( ! empty( $options ) && strlen( $name ) > strlen( $suffix ) && substr( $name, -strlen( $suffix ) ) === $suffix ) {
			$name = substr( $name, 0, -strlen( $suffix ) );
		}

		$qty  = (int) $item->get_quantity();
		/* translators: 1: a product, 2: how many of it were ordered */
		$line = $qty > 1 ? sprintf( _x( '%1$s × %2$d', 'A product and how many of it were ordered', 'evo-support' ), $name, $qty ) : $name;

		return self::options_after( $line, $options, $name );
	}

	private static function item_options( WC_Order_Item_Product $item ): array {
		if ( ! $item->get_variation_id() ) {
			return array();
		}

		$keys      = array();
		$variation = $item->get_product();
		if ( $variation instanceof WC_Product_Variation ) {
			foreach ( array_keys( $variation->get_variation_attributes() ) as $key ) {
				$keys[] = substr( (string) $key, strlen( 'attribute_' ) );
			}
		}

		$options = array();
		foreach ( $item->get_meta_data() as $meta ) {
			$data  = $meta->get_data();
			$key   = (string) $data['key'];
			$value = $data['value'];
			if ( ! is_scalar( $value ) || '' === (string) $value || ( 0 !== strpos( $key, 'pa_' ) && ! in_array( $key, $keys, true ) ) ) {
				continue;
			}
			$options[] = self::option_name( $key, (string) $value );
		}

		return $options;
	}

	private static function cart_options( array $variation ): array {
		$options = array();

		foreach ( $variation as $key => $value ) {
			if ( is_scalar( $value ) && '' !== (string) $value ) {
				$options[] = self::option_name( substr( (string) $key, strlen( 'attribute_' ) ), (string) $value );
			}
		}

		return $options;
	}

	private static function option_name( string $key, string $value ): string {
		if ( taxonomy_exists( $key ) ) {
			$term = get_term_by( 'slug', $value, $key );
			if ( $term && ! is_wp_error( $term ) ) {
				return (string) $term->name;
			}
		}

		return $value;
	}

	private static function options_after( string $line, array $options, ?string $name = null ): string {
		$name  = $name ?? $line;
		$after = array();

		foreach ( $options as $option ) {
			if ( ! preg_match( '/(?<![\p{L}\p{N}])' . preg_quote( $option, '/' ) . '(?![\p{L}\p{N}])/iu', $name ) ) {
				$after[] = $option;
			}
		}

		return empty( $after ) ? $line : $line . ', ' . implode( ', ', $after );
	}

	private static function twice( WC_Order $order, array $orders ): string {
		if ( in_array( $order->get_status(), self::VOID, true ) ) {
			return '';
		}

		$signature = self::signature( $order );
		$at        = self::placed( $order );
		$before    = null;

		foreach ( $orders as $other ) {
			$gap = $at - self::placed( $other );
			if ( $other->get_id() === $order->get_id() || in_array( $other->get_status(), self::VOID, true ) || $gap < 0 || $gap > self::TWICE_WITHIN ) {
				continue;
			}
			if ( 0 === $gap && $other->get_id() > $order->get_id() ) {
				continue;
			}
			if ( '' !== $signature && self::signature( $other ) === $signature && ( null === $before || self::placed( $other ) > self::placed( $before ) ) ) {
				$before = $other;
			}
		}

		if ( null === $before ) {
			return '';
		}

		/* translators: 1: the earlier order, as #1042, 2: how long after it, as 4 minutes */
		return sprintf( __( 'The same as %1$s, placed %2$s after it', 'evo-support' ), self::number( $before ), self::span( $at - self::placed( $before ) ) );
	}

	private static function signature( WC_Order $order ): string {
		$items = array();
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( $item instanceof WC_Order_Item_Product ) {
				$items[] = $item->get_product_id() . ':' . $item->get_variation_id() . ':' . $item->get_quantity();
			}
		}
		sort( $items );

		return empty( $items ) ? '' : implode( ',', $items ) . '|' . wc_format_decimal( $order->get_total() ) . $order->get_currency();
	}

	private static function span( int $seconds ): string {
		if ( $seconds < HOUR_IN_SECONDS ) {
			$minutes = max( 1, (int) round( $seconds / MINUTE_IN_SECONDS ) );
			/* translators: %d: a number of minutes */
			return sprintf( _n( '%d minute', '%d minutes', $minutes, 'evo-support' ), $minutes );
		}

		$hours = max( 1, (int) round( $seconds / HOUR_IN_SECONDS ) );
		/* translators: %d: a number of hours */
		return sprintf( _n( '%d hour', '%d hours', $hours, 'evo-support' ), $hours );
	}

	private static function placed( WC_Order $order ): int {
		$date = $order->get_date_created();

		return $date ? $date->getTimestamp() : 0;
	}

	private static function number( WC_Order $order ): string {
		return '#' . ltrim( (string) $order->get_order_number(), '#' );
	}

	public static function form_my_orders(): array {
		$user = get_current_user_id();
		if ( $user <= 0 || ! function_exists( 'wc_get_orders' ) ) {
			return array();
		}

		$orders = wc_get_orders(
			array(
				'customer_id'  => $user,
				'date_created' => '>' . ( time() - 90 * DAY_IN_SECONDS ),
				'limit'        => 10,
				'orderby'      => 'date',
				'order'        => 'DESC',
				'type'         => 'shop_order',
			)
		);

		$out = array();
		foreach ( (array) $orders as $order ) {
			if ( ! $order instanceof WC_Order || in_array( $order->get_status(), array( 'checkout-draft', 'trash' ), true ) ) {
				continue;
			}
			$names = array();
			foreach ( $order->get_items() as $item ) {
				$name = html_entity_decode( wp_strip_all_tags( (string) $item->get_name() ), ENT_QUOTES );
				if ( '' !== $name && ! in_array( $name, $names, true ) ) {
					$names[] = $name;
				}
			}
			$more   = count( $names ) - 2;
			$things = $more > 0
				/* translators: 1: the first two products of an order, 2: how many more. */
				? sprintf( _n( '%1$s and %2$d more', '%1$s and %2$d more', $more, 'evo-support' ), implode( ', ', array_slice( $names, 0, 2 ) ), $more )
				: implode( _x( ' and ', 'Between the two products of an order in a form', 'evo-support' ), $names );
			$date   = $order->get_date_created();
			$when   = $date ? date_i18n( _x( 'j F', 'The date of an order in a form', 'evo-support' ), $date->getTimestamp() ) : '';
			$out[]  = array(
				'value' => self::number( $order ),
				'label' => self::number( $order ),
				'hint'  => trim( $when . ( '' !== $when && '' !== $things ? ', ' : '' ) . $things ),
				'end'   => self::money( (float) $order->get_total(), (string) $order->get_currency() ),
			);
		}

		return $out;
	}

	private static function money( float $amount, string $currency = '' ): string {
		return trim( html_entity_decode( wp_strip_all_tags( wc_price( $amount, '' !== $currency ? array( 'currency' => $currency ) : array() ) ), ENT_QUOTES, 'UTF-8' ) );
	}

	private static function find_order( string $number, array $who ): ?WC_Order {
		if ( ctype_digit( $number ) ) {
			$order = wc_get_order( (int) $number );
			if ( $order instanceof WC_Order && ltrim( (string) $order->get_order_number(), '#' ) === $number && self::owns( $order, $who ) ) {
				return $order;
			}
		}

		foreach ( self::orders( $who, 100 ) as $order ) {
			if ( ltrim( (string) $order->get_order_number(), '#' ) === $number && self::owns( $order, $who ) ) {
				return $order;
			}
		}

		return null;
	}

	private static function owns( WC_Order $order, array $who ): bool {
		if ( ! in_array( $order->get_status(), self::statuses(), true ) ) {
			return false;
		}

		if ( $who['user'] > 0 && (int) $order->get_customer_id() === $who['user'] ) {
			return true;
		}

		$billing = strtolower( (string) $order->get_billing_email() );

		return '' !== $who['email'] && '' !== $billing && hash_equals( $billing, $who['email'] );
	}

	public static function describe_order( WC_Order $order ): array {
		$out = array(
			'number' => self::number( $order ),
			'status' => wc_get_order_status_name( $order->get_status() ),
			'placed' => wc_format_datetime( $order->get_date_created() ),
			'items'  => self::order_lines( $order ),
			'total'  => self::money( (float) $order->get_total(), $order->get_currency() ),
		);

		if ( $order->get_date_paid() ) {
			$out['paid'] = wc_format_datetime( $order->get_date_paid() );
		}
		if ( $order->get_date_completed() ) {
			$out['completed'] = wc_format_datetime( $order->get_date_completed() );
		}
		if ( '' !== (string) $order->get_shipping_method() ) {
			$out['shipping'] = (string) $order->get_shipping_method();
		}
		if ( (float) $order->get_total_refunded() > 0 ) {
			$out['refunded'] = self::money( (float) $order->get_total_refunded(), $order->get_currency() );
		}

		$tracking = self::tracking( $order );
		if ( ! empty( $tracking ) ) {
			$out['tracking'] = $tracking;
		}

		$notes = array();
		foreach ( array_slice( (array) wc_get_order_notes( array( 'order_id' => $order->get_id(), 'type' => 'customer' ) ), 0, 3 ) as $note ) {
			$notes[] = trim( wp_strip_all_tags( (string) $note->content ) );
		}
		if ( ! empty( $notes ) ) {
			$out['notes'] = array_values( array_filter( $notes ) );
		}

		return $out;
	}

	public static function order_source( WC_Order $order ): array {
		return array(
			/* translators: %s: an order number, as #1042 */
			'label'   => sprintf( _x( 'Order %s', 'An order by its number', 'evo-support' ), self::number( $order ) ),
			'url'     => $order->get_customer_id() > 0 ? (string) $order->get_view_order_url() : '',
			'teamUrl' => (string) $order->get_edit_order_url(),
		);
	}

	private static function tracking( WC_Order $order ): array {
		$tracking = array();

		$features = 'Automattic\WooCommerce\Utilities\FeaturesUtil';
		if ( class_exists( $features ) && $features::feature_is_enabled( 'fulfillments' ) ) {
			try {
				$store = WC_Data_Store::load( 'order-fulfillment' );
				foreach ( (array) $store->read_fulfillments( WC_Order::class, (string) $order->get_id() ) as $fulfillment ) {
					if ( ! is_object( $fulfillment ) || ! method_exists( $fulfillment, 'get_tracking_number' ) || '' === (string) $fulfillment->get_tracking_number() ) {
						continue;
					}
					$utils      = 'Automattic\WooCommerce\Admin\Features\Fulfillments\FulfillmentUtils';
					$tracking[] = array(
						'number'   => (string) $fulfillment->get_tracking_number(),
						'provider' => class_exists( $utils ) && method_exists( $utils, 'resolve_provider_name' ) ? (string) $utils::resolve_provider_name( $fulfillment ) : (string) $fulfillment->get_shipment_provider(),
						'url'      => (string) $fulfillment->get_tracking_url(),
						'shipped'  => (string) $fulfillment->get_date_fulfilled(),
					);
				}
			} catch ( Throwable $error ) {
				unset( $error );
			}
		}

		foreach ( (array) $order->get_meta( '_wc_shipment_tracking_items' ) as $shipment ) {
			if ( ! is_array( $shipment ) || empty( $shipment['tracking_number'] ) ) {
				continue;
			}
			$tracking[] = array(
				'number'   => (string) $shipment['tracking_number'],
				'provider' => (string) ( ! empty( $shipment['custom_tracking_provider'] ) ? $shipment['custom_tracking_provider'] : ( $shipment['tracking_provider'] ?? '' ) ),
				'url'      => esc_url_raw( (string) ( $shipment['custom_tracking_link'] ?? '' ) ),
				'shipped'  => ! empty( $shipment['date_shipped'] ) && is_numeric( $shipment['date_shipped'] ) ? date_i18n( get_option( 'date_format' ), (int) $shipment['date_shipped'] ) : '',
			);
		}

		return array_values( (array) apply_filters( 'evo_support_woocommerce_tracking', $tracking, $order ) );
	}

	private static function refusal( string $error, string $message ): array {
		return array(
			'content' =>array(
				'error'   => $error,
				'message' => $message,
			),
			'sources' => array(),
		);
	}

	private static function is_public( $product ): bool {
		return $product instanceof WC_Product
			&& ! $product instanceof WC_Product_Variation
			&& 'publish' === $product->get_status()
			&& 'hidden' !== $product->get_catalog_visibility()
			&& '' === (string) get_post_field( 'post_password', $product->get_id() );
	}

	private static function describe_product( WC_Product $product ): array {
		$out = array(
			'name'  => $product->get_name(),
			'url'   => (string) get_permalink( $product->get_id() ),
			'price' => self::price( $product ),
			'stock' => self::stock( $product ),
		);

		$description = self::description( $product );
		if ( '' !== $description ) {
			$out['description'] = $description;
		}

		$options = self::variations( $product );
		if ( ! empty( $options ) ) {
			$out['options'] = $options;
		}

		return $out;
	}

	private static function passage( WC_Product $product ): array {
		$lines       = array( $product->get_name() );
		$description = self::description( $product );
		if ( '' !== $description ) {
			$lines[] = $description;
		}

		$price = self::price( $product );
		if ( '' !== $price ) {
			/* translators: %s: a price, as €14.50 */
			$lines[] = sprintf( __( 'Price: %s', 'evo-support' ), $price );
		}
		$lines[] = self::stock( $product );

		foreach ( self::variations( $product ) as $option ) {
			/* translators: 1: an option of a product, as 1 kg, 2: its price, 3: its stock */
			$lines[] = sprintf( _x( '%1$s: %2$s, %3$s', 'An option of a product with its price and stock', 'evo-support' ), $option['option'], $option['price'], $option['stock'] );
		}

		$modified = $product->get_date_modified();

		return array(
			'key'     => 'product:' . $product->get_id(),
			'title'   => $product->get_name(),
			'label'   => $product->get_name(),
			'url'     => (string) get_permalink( $product->get_id() ),
			'text'    => implode( "\n", $lines ),
			'updated' => $modified ? $modified->getTimestamp() * 1000 : 0,
		);
	}

	private static function description( WC_Product $product ): string {
		$plain = static function ( string $html ): string {
			return trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( strip_shortcodes( $html ) ), ENT_QUOTES, 'UTF-8' ) ) );
		};

		$short = $plain( (string) $product->get_short_description() );

		return '' !== $short ? $short : wp_trim_words( $plain( (string) $product->get_description() ), 60, '…' );
	}

	private static function variations( WC_Product $product ): array {
		if ( ! $product->is_type( 'variable' ) ) {
			return array();
		}

		$out = array();
		foreach ( array_slice( $product->get_children(), 0, 30 ) as $id ) {
			$variation = wc_get_product( $id );
			if ( ! $variation instanceof WC_Product_Variation || 'publish' !== $variation->get_status() ) {
				continue;
			}
			$out[] = array(
				'option' => trim( wp_strip_all_tags( wc_get_formatted_variation( $variation, true, false, false ) ) ),
				'price'  => self::price( $variation ),
				'stock'  => self::stock( $variation ),
			);
		}

		return $out;
	}

	private static function price( WC_Product $product ): string {
		if ( $product instanceof WC_Product_Variable ) {
			$least = $product->get_variation_price( 'min', true );
			$most  = $product->get_variation_price( 'max', true );
			if ( '' === (string) $least ) {
				return '';
			}

			/* translators: 1: the lowest price, 2: the highest price */
			return (float) $least === (float) $most ? self::money( (float) $least ) : sprintf( _x( '%1$s to %2$s', 'A range of prices', 'evo-support' ), self::money( (float) $least ), self::money( (float) $most ) );
		}

		if ( '' === (string) $product->get_price() ) {
			return '';
		}

		$price = self::money( (float) wc_get_price_to_display( $product ) );
		if ( $product->is_on_sale() && '' !== (string) $product->get_regular_price() ) {
			/* translators: 1: the price now, 2: the price before the sale */
			return sprintf( _x( '%1$s, on sale from %2$s', 'A price on sale', 'evo-support' ), $price, self::money( (float) wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) ) );
		}

		return $price;
	}

	private static function stock( WC_Product $product ): string {
		if ( ! $product->is_in_stock() ) {
			return __( 'Out of stock', 'evo-support' );
		}
		if ( 'onbackorder' === $product->get_stock_status() ) {
			return __( 'On backorder', 'evo-support' );
		}
		if ( $product->managing_stock() && function_exists( 'wc_format_stock_for_display' ) ) {
			$shown = trim( wp_strip_all_tags( (string) wc_format_stock_for_display( $product ) ) );
			if ( '' !== $shown ) {
				return $shown;
			}
		}

		return __( 'In stock', 'evo-support' );
	}
}

add_action( 'evo_support_boot', array( 'Evo_Support_WooCommerce', 'init' ) );
