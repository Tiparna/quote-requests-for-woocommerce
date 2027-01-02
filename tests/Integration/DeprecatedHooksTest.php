<?php declare( strict_types=1 );

namespace Tiparna\QuoteRequests\Tests\Integration;

use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tiparna\QuoteRequests\Customer\AccountPages;
use Tiparna\QuoteRequests\Tests\Support\CreatesOffersTrait;
use Tiparna\QuoteRequests\Tests\Support\CreatesUsersTrait;
use Tiparna\QuoteRequests\Tests\Support\RecordsDeprecationsTrait;
use Tiparna\QuoteRequests\Tests\Support\RestoresOptionsTrait;
use Tiparna\QuoteRequests\Tests\Support\VisitsQuotesTrait;

#[CoversNothing]
final class DeprecatedHooksTest extends TestCase {
	use CreatesOffersTrait;
	use CreatesUsersTrait;
	use RecordsDeprecationsTrait;
	use RestoresOptionsTrait;
	use VisitsQuotesTrait;

	protected const string ROOT = 'quote_requests_for_woocommerce';

	protected const array OPTIONS = array( 'tiparna_qrwc_requests_enabled', 'tiparna_qrwc_requests_customers', 'tiparna_qrwc_requests_products' );

	protected array $hooked = array();

	#[Before]
	protected function take_requests(): void {
		update_option( 'tiparna_qrwc_requests_enabled', 'yes' );
		update_option( 'tiparna_qrwc_requests_customers', 'all' );
		update_option( 'tiparna_qrwc_requests_products', 'all' );
	}

	#[After]
	protected function unhook(): void {
		foreach ( $this->hooked as list( $hook, $callback ) ) {
			remove_filter( $hook, $callback );
		}

		$this->hooked = array();
	}

	protected function hook( string $name, callable $callback ): void {
		add_filter( $name, $callback, 10, 9 );
		$this->hooked[] = array( $name, $callback );
	}

	// The v1 hooks fire at the earliest priority, so every v1 listener runs before a v2 listener of any later one.
	public function test_the_v1_boot_hooks_fire_at_the_earliest_priority_with_the_failure(): void {
		$fired = array();
		$spy   = static function ( mixed $error = null ) use ( &$fired ): void {
			$fired[] = array( current_action(), $error );
		};
		$error = new \RuntimeException( 'Failed.' );
		add_action( 'dws_qrwc_initialization_failure', $spy );
		add_action( self::ROOT . '/boot/failed', $spy, PHP_INT_MIN + 1 );

		try {
			do_action( self::ROOT . '/boot/failed', $error );
		} finally {
			remove_action( 'dws_qrwc_initialization_failure', $spy );
			remove_action( self::ROOT . '/boot/failed', $spy, PHP_INT_MIN + 1 );
		}

		self::assertSame( array( array( 'dws_qrwc_initialization_failure', $error ), array( self::ROOT . '/boot/failed', $error ) ), $fired );
		self::assertSame( array( array( 'dws_qrwc_initialization_failure', self::ROOT . '/boot/failed' ) ), $this->deprecated );
		$relays = $GLOBALS['wp_filter'][ self::ROOT . '/boot/succeeded' ]->callbacks[ PHP_INT_MIN ] ?? array();
		self::assertCount( 1, $relays );
		$this->hook( 'dws_qrwc_initialized', $spy );
		\array_first( $relays )['function']();
		self::assertSame( array( 'dws_qrwc_initialized', null ), \array_last( $fired ) );
	}

	public static function answers(): array {
		return array(
			'accept' => array( 'accept', 'tiparna_qrwc_accept_quote', 'quote-waiting' ),
			'reject' => array( 'reject', 'tiparna_qrwc_reject_quote', 'quote-waiting' ),
			'cancel' => array( 'cancel', 'tiparna_qrwc_cancel_quote', 'quote-request' ),
		);
	}

	#[DataProvider( 'answers' )]
	public function test_a_v1_filter_refuses_an_answer_with_its_reason_and_allows_none( string $answer, callable $send, string $status ): void {
		$hook = self::ROOT . "/quote/actions/can_$answer";
		$seen = array();
		$this->hook(
			$hook,
			static function ( mixed ...$args ) use ( &$seen ): \WP_Error {
				$seen = $args;
				return new \WP_Error( 'acme_closed', 'We are closed today.' );
			}
		);
		$quote = $this->create_quote( $status );

		$result = $send( $quote->get_id() );

		self::assertWPError( $result, 'tiparna_qrwc_answer_refused', 'We are closed today.' );
		self::assertSame( $status, tiparna_qrwc_get_quote( $quote->get_id() )?->get_status() );
		self::assertSame( array( true, $quote->get_id(), true ), array( $seen[0], $seen[1]->get_id(), $seen[2] ) );
		self::assertSame( array( array( $hook, self::ROOT . '/quote/can_change_status' ) ), $this->deprecated );

		wp_set_current_user( 1 );
		$send( $quote->get_id() );
		self::assertFalse( $seen[2] ); // A rule for customers, such as a limit on the amount, left staff alone.
		"dws_qrwc_{$answer}_quote"( $quote );
		self::assertTrue( $seen[2] );
		wp_set_current_user( 0 );
		"dws_qrwc_{$answer}_quote"( $quote, false ); // A scheduled job has no user, so v1's functions are told who answers.
		self::assertFalse( $seen[2] );

		$this->unhook();
		$this->hook( $hook, '__return_true' );
		self::assertWPError( $send( $this->create_quote( 'cancel' === $answer ? 'quote-accepted' : 'quote-request' )->get_id() ), 'tiparna_qrwc_answer_refused' );
	}

	// v1 merged these into the order's arguments, so a shop could hold every order from a quote until it was checked.
	public function test_the_v1_filter_of_the_orders_arguments_and_the_v1_action_get_the_order(): void {
		$seen = array();
		$this->hook(
			self::ROOT . '/create_order_from_quote_args',
			static function ( array $args, \WC_Order $quote, array $given, array $defaults ) use ( &$seen ): array {
				$seen = array( $args, $quote->get_id(), $given, $defaults );
				return array(
					'status'        => 'on-hold',
					'customer_note' => 'Checked first.',
					'total'         => '1',
				) + $args;
			}
		);
		$created = array();
		$this->hook(
			self::ROOT . '/created_order_from_quote',
			static function ( \WC_Order ...$orders ) use ( &$created ): void {
				$created = \array_map( static fn ( \WC_Order $order ): int => $order->get_id(), $orders );
			}
		);
		$this->hook( 'woocommerce_order_get_customer_note', static fn ( string $note ): string => "$note Delivery in 3 days." ); // For display, so it must not be stored.
		$quote = $this->create_offer();

		$order = tiparna_qrwc_accept_quote( $quote->get_id() );

		self::assertInstanceOf( \WC_Order::class, $order );
		self::assertSame( array( 'on-hold', 'Checked first.', 'quote', '333.33' ), array( $order->get_status(), $order->get_customer_note( 'edit' ), $order->get_created_via(), $order->get_total() ) );
		$defaults = array(
			'status'        => 'pending',
			'customer_id'   => 0,
			'customer_note' => 'Please call first.',
			'created_via'   => 'quote',
		);
		self::assertSame( array( $defaults, $quote->get_id(), $defaults, $defaults ), $seen );
		self::assertSame( array( $order->get_id(), $quote->get_id() ), $created );
		self::assertSame( array( array( self::ROOT . '/create_order_from_quote_args', self::ROOT . '/order_from_quote/before_save' ), array( self::ROOT . '/created_order_from_quote', self::ROOT . '/order_from_quote/created' ) ), $this->deprecated );
	}

	#[DataProvider( 'answers' )]
	public function test_an_answer_from_the_quotes_page_fires_its_v1_action( string $answer, callable $send, string $status ): void {
		$past  = array(
			'accept' => 'accepted',
			'reject' => 'rejected',
			'cancel' => 'cancelled',
		)[ $answer ];
		$hook  = self::ROOT . "/account_actions/{$past}_quote";
		$fired = array();
		$this->hook(
			$hook,
			static function ( mixed ...$args ) use ( &$fired ): void {
				$fired[] = $args;
			}
		);
		$quote = $this->create_offer( 0, $status );
		$quote->set_created_via( 'checkout' );
		$quote->save();

		$is_customer = null;
		$this->hook(
			self::ROOT . "/quote/actions/can_$answer",
			static function ( mixed $can, \WC_Order $quote, bool $by_customer ) use ( &$is_customer ): mixed {
				$is_customer = $by_customer;
				return $can;
			}
		);
		wp_set_current_user( 1 ); // Staff who answer on the customer's page answer as the customer.
		$form = $this->get_answer( $this->visit_with_key( $quote, 1 ), $answer );
		$url  = $this->send( $form, 1 );

		self::assertNotNull( $url );
		self::assertTrue( $is_customer );
		self::assertSame( $url, $this->send( $form, 1 ) );
		self::assertCount( 1, $fired ); // A second press leads on too, but is no second answer.
		self::assertSame( array( $quote->get_id(), "quote-$past" ), array( $fired[0][0]->get_id(), $fired[0][0]->get_status() ) );
		self::assertSame( 'accept' === $answer ? array( $url ) : array(), \array_slice( $fired[0], 1 ) );
		self::assertSame( array( self::ROOT . "/quote/actions/can_$answer", $hook ), \array_column( $this->deprecated, 0 ) );

		$send( $this->create_quote( $status )->get_id() ); // By other code, v1 did not fire it.
		self::assertCount( 1, $fired );
	}

	public function test_the_account_list_takes_the_columns_and_actions_of_v1(): void {
		$owner = $this->create_user( 'grace', 'customer' );
		$quote = $this->create_offer( $owner );
		$this->hook( self::ROOT . '/account/quotes_list/columns', static fn ( array $columns ): array => $columns + array( 'PO Number' => 'Project' ) );
		$this->hook( dws_qrwc_get_hook_tag( 'account', array( 'quotes_list', 'columns', 'PO Number' ) ), static fn ( \WC_Order $quote ) => print 'Project of ' . (int) $quote->get_id() );
		$this->hook(
			self::ROOT . '/account/quotes_list/actions',
			static fn ( array $actions, \WC_Order $quote ): array => $actions + array(
				'call' => array(
					'url'  => "https://example.org/{$quote->get_id()}",
					'name' => 'Call us',
				),
			)
		);
		wp_set_current_user( $owner );

		\ob_start();
		$this->run_hooked( 'woocommerce_account_quotes_endpoint', AccountPages::class, '' );
		$page = self::parse( (string) \ob_get_clean() );

		self::assertSame( "Project of {$quote->get_id()}", self::text( $page->querySelector( '[data-title="Project"]' ) ) );
		self::assertSame( "https://example.org/{$quote->get_id()}", $page->querySelector( 'a.call' )?->getAttribute( 'href' ) );
		self::assertSame(
			array(
				array( 'dws_qrwc_get_hook_tag', '' ),
				array( self::ROOT . '/account/quotes_list/columns', self::ROOT . '/account/columns' ),
				array( self::ROOT . '/account/quotes_list/actions', self::ROOT . '/account/actions' ),
				array( self::ROOT . '/account/quotes_list/columns/po_number', self::ROOT . '/account/render_column' ),
			),
			$this->deprecated
		);
	}

	public function test_a_customers_number_goes_through_the_v1_filter_as_they_entered_it(): void {
		$quote = $this->create_offer();
		$this->hook( self::ROOT . '/quote_tracking_shortcode/quote_id', static fn ( string $number ): int => 'Q-7' === $number ? $quote->get_id() : 0 );

		self::assertStringContainsString( "#{$quote->get_order_number()}", self::text( $this->look_up( '#Q-7', 'grace@example.com' )->body ) );
		self::assertStringNotContainsString( "#{$quote->get_order_number()}", self::text( $this->look_up( (string) $quote->get_id(), 'grace@example.com' )->body ) );
		self::assertContains( array( self::ROOT . '/quote_tracking_shortcode/quote_id', self::ROOT . '/quote_lookup/quote_id' ), $this->deprecated );
	}

	public static function request_rules(): array {
		return array(
			'product'  => array( 'customer_request/is_valid_product', static fn ( int $product, int $user ): array => array( true, $product, false ) ),
			'customer' => array( 'customer_request/is_valid_customer', static fn ( int $product, int $user ): array => array( true, $user, $product, false ) ),
			'list'     => array( 'customer_request_list/can_add_product', static fn ( int $product, int $user ): array => array( true, $product, $user ) ),
		);
	}

	// A shop whose code kept a product out of requests would offer it after the update without these.
	#[DataProvider( 'request_rules' )]
	public function test_a_v1_filter_on_who_may_request_what_is_asked_before_the_present_one( string $leaf, callable $expected ): void {
		$hook    = self::ROOT . "/$leaf";
		$seen    = array();
		$product = $this->create_product( 5 );
		$this->hook(
			$hook,
			static function ( mixed ...$args ) use ( &$seen ): bool {
				$seen = \array_map( static fn ( mixed $arg ): mixed => $arg instanceof \WC_Product ? $arg->get_id() : $arg, $args );
				return false;
			}
		);

		self::assertFalse( tiparna_qrwc_can_request_product( $product, 1 ) );
		self::assertSame( $expected( $product->get_id(), 1 ), $seen );
		self::assertSame( array( array( $hook, self::ROOT . '/request/can_request_product' ) ), $this->deprecated );

		$this->hook( self::ROOT . '/request/can_request_product', '__return_true' );
		self::assertTrue( tiparna_qrwc_can_request_product( $product, 1 ) );
	}

	// v1 asked about the product, which has the categories and the id that a shop's code looks for.
	#[DataProvider( 'request_rules' )]
	public function test_a_v1_filter_gets_the_product_of_a_variation( string $leaf, callable $expected ): void {
		$product   = $this->create_variable_product();
		$variation = wc_get_product( $product->get_children()[0] );
		self::assertInstanceOf( \WC_Product_Variation::class, $variation );
		$seen = array();
		$this->hook(
			self::ROOT . "/$leaf",
			static function ( mixed ...$args ) use ( &$seen ): bool {
				$seen = \array_map( static fn ( mixed $arg ): mixed => $arg instanceof \WC_Product ? $arg->get_id() : $arg, $args );
				return true;
			}
		);

		self::assertTrue( tiparna_qrwc_can_request_product( $variation, 1 ) );
		self::assertSame( $expected( $product->get_id(), 1 ), $seen );
	}

	public function test_v1_filters_allow_a_product_and_a_customer_the_settings_leave_out(): void {
		update_option( 'tiparna_qrwc_requests_products', 'groups' );
		update_option( 'tiparna_qrwc_requests_customers', 'logged_in' );
		$product = $this->create_product( 5 );

		self::assertFalse( tiparna_qrwc_can_request_product( $product, 0 ) );
		$this->hook( self::ROOT . '/customer_request/is_valid_product', '__return_true' );
		self::assertFalse( tiparna_qrwc_can_request_product( $product, 0 ) );
		$this->hook( self::ROOT . '/customer_request/is_valid_customer', '__return_true' );
		self::assertTrue( tiparna_qrwc_can_request_product( $product, 0 ) );
	}

	public function test_a_quotes_v1_filters_run_before_those_of_woocommerce(): void {
		$quote = $this->create_quote();
		$this->hook( self::ROOT . '/quote/is_editable', static fn ( bool $is_editable, \WC_Order $quote ): bool => ! $is_editable && 0 < $quote->get_id() );
		$this->hook( self::ROOT . '/quote/get_view_url', static fn ( string $url, \WC_Order $quote ): string => "https://example.org/{$quote->get_id()}" );
		$this->hook( 'woocommerce_get_view_order_url', static fn ( string $url ): string => "$url?wc" );

		self::assertFalse( $quote->is_editable() );
		self::assertSame( "https://example.org/{$quote->get_id()}?wc", $quote->get_view_order_url() );
		self::assertSame( array( array( self::ROOT . '/quote/is_editable', 'wc_order_is_editable' ), array( self::ROOT . '/quote/get_view_url', 'woocommerce_get_view_order_url' ) ), $this->deprecated );
	}

	// v1's own address led to the account, which a guest has none of, so shops sent them to the one it recommended.
	public function test_the_v1_filter_of_a_quotes_address_can_return_the_recommended_one(): void {
		$quote = $this->create_offer();
		$url   = $quote->get_view_order_url();
		$calls = 0;
		$this->hook(
			self::ROOT . '/quote/get_view_url',
			static function ( string $address, \Tiparna_QRWC_Quote $quote ) use ( &$calls ): string {
				self::assertLessThan( 4, ++$calls );
				return dws_qrwc_get_recommended_quote_tracking_url( $quote );
			}
		);

		self::assertSame( $url, $quote->get_view_order_url() );
		self::assertSame( 1, $calls );
	}

	protected static function assertWPError( mixed $result, string $code, ?string $message = null ): void { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid -- Named as PHPUnit's own assertions.
		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( $code, $result->get_error_code() );
		! \is_null( $message ) && self::assertSame( $message, $result->get_error_message() );
	}
}
