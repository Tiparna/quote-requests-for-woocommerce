<?php declare( strict_types=1 );
/**
 * Keeps the names v1 gave its main functions and its constants, for code written against v1. The boot gives the quote's class the name it had.
 *
 * @since   2.0.0
 * @version 2.0.0
 *
 * @package Tiparna\QuoteRequests
 */

use Automattic\WooCommerce\Utilities\OrderUtil;
use Tiparna\QuoteRequests\Customer\QuotePage;
use Tiparna\QuoteRequests\Quotes\Answering;
use Tiparna\QuoteRequests\Quotes\OrderType;

defined( 'ABSPATH' ) || exit;

/**
 * The plugin's header values that v1's constants and getters returned, read once per request.
 *
 * @since   2.0.0
 * @version 2.0.0
 *
 * @var     array<string, string>
 */
$tiparna_qrwc_header = get_file_data(
	TIPARNA_QRWC_FILE,
	array(
		'Name'        => 'Plugin Name',
		'Version'     => 'Version',
		'RequiresWP'  => 'Requires at least',
		'RequiresPHP' => 'Requires PHP',
	)
);

/**
 * The plugin's untranslated name.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0 Use tiparna_qrwc_get_plugin_name().
 */
define( 'DWS_QRWC_NAME', $tiparna_qrwc_header['Name'] );

/**
 * The plugin's version.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0 Use tiparna_qrwc_get_plugin_version().
 */
define( 'DWS_QRWC_VERSION', $tiparna_qrwc_header['Version'] );

/**
 * The path of the plugin's main file.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0 Use TIPARNA_QRWC_FILE.
 */
define( 'DWS_QRWC_PATH', TIPARNA_QRWC_FILE );

/**
 * The oldest PHP version the plugin runs on.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0
 */
define( 'DWS_QRWC_MIN_PHP', $tiparna_qrwc_header['RequiresPHP'] );

/**
 * The oldest WordPress version the plugin runs on.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0
 */
define( 'DWS_QRWC_MIN_WP', $tiparna_qrwc_header['RequiresWP'] );

unset( $tiparna_qrwc_header );

/**
 * Returns the plugin's name, translated once init has fired.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0 Use tiparna_qrwc_get_plugin_name().
 *
 * @return      string
 */
function dws_qrwc_name(): string {
	_deprecated_function( __FUNCTION__, '2.0.0', 'tiparna_qrwc_get_plugin_name()' );
	return tiparna_qrwc_get_plugin_name();
}

/**
 * Returns the plugin's version.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0 Use tiparna_qrwc_get_plugin_version().
 *
 * @return      string
 */
function dws_qrwc_version(): string {
	_deprecated_function( __FUNCTION__, '2.0.0', 'tiparna_qrwc_get_plugin_version()' );
	return tiparna_qrwc_get_plugin_version();
}

/**
 * Returns the path of the plugin's main file.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0 Use TIPARNA_QRWC_FILE.
 *
 * @return      string
 */
function dws_qrwc_path(): string {
	_deprecated_function( __FUNCTION__, '2.0.0', 'TIPARNA_QRWC_FILE' );
	return DWS_QRWC_PATH;
}

/**
 * Returns the oldest PHP version the plugin runs on.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0
 *
 * @return      string
 */
function dws_qrwc_min_php(): string {
	_deprecated_function( __FUNCTION__, '2.0.0' );
	return DWS_QRWC_MIN_PHP;
}

/**
 * Returns the oldest WordPress version the plugin runs on.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0
 *
 * @return      string
 */
function dws_qrwc_min_wp(): string {
	_deprecated_function( __FUNCTION__, '2.0.0' );
	return DWS_QRWC_MIN_WP;
}

/**
 * Returns a hook name under the plugin's v1 root, its non-empty parts joined with slashes, in lower case, with spaces and backslashes as underscores, as v1 built it.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0
 *
 * @param       string               $name  The hook's name.
 * @param       string|array<string> $extra Optional. The name's further parts. Default is none.
 *
 * @return      string
 */
function dws_qrwc_get_hook_tag( string $name, mixed $extra = array() ): string {
	_deprecated_function( __FUNCTION__, '2.0.0' );
	return strtolower( str_replace( array( ' ', '\\' ), '_', implode( '/', array_filter( array_merge( array( 'quote_requests_for_woocommerce', $name ), (array) $extra ), 'boolval' ) ) ) );
}

/**
 * Returns a hook name under one of v1's components, as v1 built it.
 *
 * Its non-empty parts join with slashes, in lower case, with spaces and backslashes as underscores, under the component's id with dashes as underscores, which was the root of the hooks v1 fired for a customer's answers.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0
 *
 * @param       string               $component_id The v1 component's id.
 * @param       string               $name         The hook's name.
 * @param       string|array<string> $extra        Optional. The name's further parts. Default is none.
 *
 * @return      string
 */
function dws_qrwc_get_component_hook_tag( string $component_id, string $name, mixed $extra = array() ): string {
	_deprecated_function( __FUNCTION__, '2.0.0' );
	return strtolower( str_replace( array( ' ', '\\' ), '_', implode( '/', array_filter( array_merge( array( 'quote_requests_for_woocommerce', str_replace( '-', '_', $component_id ), $name ), (array) $extra ), 'boolval' ) ) ) );
}

/**
 * Returns whether a value is a quote, its post or its id, which nothing is until the plugin has booted.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0 Use tiparna_qrwc_get_quote().
 *
 * @param       mixed $quote The value.
 *
 * @return      bool
 */
function dws_qrwc_is_quote( mixed $quote ): bool {
	_deprecated_function( __FUNCTION__, '2.0.0', 'tiparna_qrwc_get_quote()' );
	$id = $quote instanceof WP_Post ? $quote->ID : $quote;
	return $quote instanceof Tiparna_QRWC_Quote
		|| ( is_numeric( $id ) && 0 !== did_action( 'quote_requests_for_woocommerce/boot/succeeded' ) && OrderType::NAME === OrderUtil::get_order_type( (int) $id ) );
}

/**
 * Returns a quote, or null when the value names none or the plugin has not booted.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0 Use tiparna_qrwc_get_quote().
 *
 * @param       mixed $the_quote The quote, its post or its id.
 *
 * @return      Tiparna_QRWC_Quote|null
 */
function dws_qrwc_get_quote( mixed $the_quote ): ?Tiparna_QRWC_Quote {
	_deprecated_function( __FUNCTION__, '2.0.0', 'tiparna_qrwc_get_quote()' );
	return tiparna_qrwc_get_quote( $the_quote );
}

/**
 * Returns the labels of the statuses a quote can have, by status.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0
 *
 * @param       bool $include_wc Optional. Whether the statuses keep their 'wc-' prefix. Default is true.
 *
 * @return      array<string, string>
 */
function dws_qrwc_get_quote_statuses( bool $include_wc = true ): array {
	_deprecated_function( __FUNCTION__, '2.0.0' );
	$statuses = OrderType::get_statuses();

	return $include_wc ? $statuses : array_combine( (array) preg_replace( '/^wc-/', '', array_keys( $statuses ) ), $statuses );
}

/**
 * Returns the label of a quote's status, or the status itself where no quote can have it.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0
 *
 * @param       string $status The status, with or without its 'wc-' prefix.
 *
 * @return      string
 */
function dws_qrwc_get_quote_status_name( string $status ): string {
	_deprecated_function( __FUNCTION__, '2.0.0' );
	$status = (string) preg_replace( '/^wc-/', '', $status );

	return OrderType::get_statuses()[ "wc-$status" ] ?? $status;
}

/**
 * Creates a quote and returns it, or an error when it could not be created or the arguments name a quote that exists already, which v1 changed.
 *
 * The quote is a request at once, where v1 told the shop and the customer of one when its status changed to quote-request. Code that creates a customer's own request passes 'checkout' as its created_via, which lists it in their account, and fires quote_requests_for_woocommerce/quote/requested once the items are on it, which sends the emails.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0 Use tiparna_qrwc_create_quote().
 *
 * @phpstan-param array{quote_id?: int|null, status?: string|null, customer_id?: int|null, customer_note?: string|null, created_via?: string|null} $args
 *
 * @param       array<string, mixed> $args Optional. The quote's status, customer_id, customer_note and created_via, where null is as good as absent. Default is none.
 *
 * @return      Tiparna_QRWC_Quote|WP_Error
 */
function dws_qrwc_create_quote( array $args = array() ): Tiparna_QRWC_Quote|WP_Error {
	_deprecated_function( __FUNCTION__, '2.0.0', 'tiparna_qrwc_create_quote()' );
	$args = array_filter( $args, static fn ( mixed $value ): bool => ! is_null( $value ) );
	if ( 0 !== absint( $args['quote_id'] ?? 0 ) ) {
		return new WP_Error( 'error', __( 'A quote that exists already cannot be created again. Change it through its own methods.', 'quote-requests-for-woocommerce' ) );
	}

	return tiparna_qrwc_create_quote( $args );
}

/**
 * Accepts a quote that waits for its customer and returns the order made from it, where v1 made the order of any quote and left the quote's status as it was.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0 Use tiparna_qrwc_accept_quote().
 *
 * @param       Tiparna_QRWC_Quote   $quote The quote.
 * @param       array<string, mixed> $args  Optional. The order's status, customer_id, customer_note and created_via, where they differ from what it takes over. Default is none.
 *
 * @return      WC_Order|WP_Error
 */
function dws_qrwc_create_order_from_quote( Tiparna_QRWC_Quote $quote, array $args = array() ): WC_Order|WP_Error {
	_deprecated_function( __FUNCTION__, '2.0.0', 'tiparna_qrwc_accept_quote()' );
	$set_props = static function ( WC_Order $order, Tiparna_QRWC_Quote $accepted ) use ( $quote, $args ): void {
		if ( $accepted->get_id() === $quote->get_id() ) { // A listener can accept another quote meanwhile.
			$order->set_props( array_intersect_key( $args, array_flip( array( 'status', 'customer_id', 'customer_note', 'created_via' ) ) ) );
		}
	};
	add_action( 'quote_requests_for_woocommerce/order_from_quote/before_save', $set_props, PHP_INT_MIN, 2 );
	try {
		return Answering::answer_as_v1( $quote, OrderType::STATUS_WAITING, tiparna_qrwc_accept_quote( ... ), false, null );
	} finally {
		remove_action( 'quote_requests_for_woocommerce/order_from_quote/before_save', $set_props, PHP_INT_MIN );
	}
}

/**
 * Accepts a quote and returns the order made from it.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0 Use tiparna_qrwc_accept_quote().
 *
 * @param       Tiparna_QRWC_Quote $quote           The quote.
 * @param       bool               $customer_action Optional. Whether the customer answers, rather than staff in their place. Default is true.
 * @param       string|null        $note            Optional. A note to leave on the quote. Default is none.
 *
 * @return      WC_Order|WP_Error
 */
function dws_qrwc_accept_quote( Tiparna_QRWC_Quote $quote, bool $customer_action = true, ?string $note = null ): WC_Order|WP_Error {
	_deprecated_function( __FUNCTION__, '2.0.0', 'tiparna_qrwc_accept_quote()' );
	return Answering::answer_as_v1( $quote, OrderType::STATUS_WAITING, tiparna_qrwc_accept_quote( ... ), $customer_action, $note );
}

/**
 * Rejects a quote.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0 Use tiparna_qrwc_reject_quote().
 *
 * @param       Tiparna_QRWC_Quote $quote           The quote.
 * @param       bool               $customer_action Optional. Whether the customer answers, rather than staff in their place. Default is true.
 * @param       string|null        $note            Optional. A note to leave on the quote. Default is none.
 *
 * @return      true|WP_Error
 */
function dws_qrwc_reject_quote( Tiparna_QRWC_Quote $quote, bool $customer_action = true, ?string $note = null ): true|WP_Error {
	_deprecated_function( __FUNCTION__, '2.0.0', 'tiparna_qrwc_reject_quote()' );
	return Answering::answer_as_v1( $quote, OrderType::STATUS_WAITING, tiparna_qrwc_reject_quote( ... ), $customer_action, $note );
}

/**
 * Cancels a quote that is still a request, as v1 did, while its replacement also takes back an offer.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0 Use tiparna_qrwc_cancel_quote().
 *
 * @param       Tiparna_QRWC_Quote $quote           The quote.
 * @param       bool               $customer_action Optional. Whether the customer answers, rather than staff in their place. Default is true.
 * @param       string|null        $note            Optional. A note to leave on the quote. Default is none.
 *
 * @return      true|WP_Error
 */
function dws_qrwc_cancel_quote( Tiparna_QRWC_Quote $quote, bool $customer_action = true, ?string $note = null ): true|WP_Error {
	_deprecated_function( __FUNCTION__, '2.0.0', 'tiparna_qrwc_cancel_quote()' );
	return Answering::answer_as_v1( $quote, OrderType::STATUS_REQUEST, tiparna_qrwc_cancel_quote( ... ), $customer_action, $note );
}

/**
 * Returns the address at which a quote's customer sees it, or an empty string where the shop has no page for quotes.
 *
 * @api
 *
 * @since       1.0.0
 * @version     2.0.0
 * @deprecated  2.0.0 Use Tiparna_QRWC_Quote::get_view_order_url().
 *
 * @param       Tiparna_QRWC_Quote $quote The quote.
 *
 * @return      string
 */
function dws_qrwc_get_recommended_quote_tracking_url( Tiparna_QRWC_Quote $quote ): string {
	_deprecated_function( __FUNCTION__, '2.0.0', 'Tiparna_QRWC_Quote::get_view_order_url()' );
	return QuotePage::get_url( $quote ); // Without the filters of the quote's own method, since v1's listeners there call this function.
}
