<?php declare( strict_types=1 );

namespace Tiparna\QuoteRequests\Tests\Integration;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tiparna\QuoteRequests\Tests\Support\CreatesOffersTrait;
use Tiparna\QuoteRequests\Tests\Support\RecordsDeprecationsTrait;

#[CoversNothing]
final class DeprecatedApiTest extends TestCase {
	use CreatesOffersTrait;
	use RecordsDeprecationsTrait;

	public static function hook_tags(): array {
		return array(
			'plugin'          => array( 'dws_qrwc_get_hook_tag', array( 'quote', 'statuses' ), 'quote_requests_for_woocommerce/quote/statuses' ),
			'plugin-no-extra' => array( 'dws_qrwc_get_hook_tag', array( 'created_order_from_quote' ), 'quote_requests_for_woocommerce/created_order_from_quote' ),
			'plugin-unsafe'   => array( 'dws_qrwc_get_hook_tag', array( 'Some Name', array( 'A\\B', '' ) ), 'quote_requests_for_woocommerce/some_name/a_b' ),
			'component'       => array( 'dws_qrwc_get_component_hook_tag', array( 'account-actions', 'accepted_quote' ), 'quote_requests_for_woocommerce/account_actions/accepted_quote' ),
		);
	}

	public function test_the_v1_getters_answer_from_the_plugin_header(): void {
		$header = self::read_header();

		self::assertSame( tiparna_qrwc_get_plugin_name(), dws_qrwc_name() );
		self::assertSame( $header['Version'], dws_qrwc_version() );
		self::assertSame( TIPARNA_QRWC_FILE, dws_qrwc_path() );
		self::assertSame( $header['RequiresPHP'], dws_qrwc_min_php() );
		self::assertSame( $header['RequiresWP'], dws_qrwc_min_wp() );
		self::assertSame( array( 'Quote Requests for WooCommerce', $header['Version'] ), array( DWS_QRWC_NAME, DWS_QRWC_VERSION ) );
		self::assertSame(
			array(
				array( 'dws_qrwc_name', 'tiparna_qrwc_get_plugin_name()' ),
				array( 'dws_qrwc_version', 'tiparna_qrwc_get_plugin_version()' ),
				array( 'dws_qrwc_path', 'TIPARNA_QRWC_FILE' ),
				array( 'dws_qrwc_min_php', '' ),
				array( 'dws_qrwc_min_wp', '' ),
			),
			$this->deprecated
		);
	}

	// The shims build each name as v1 built it, so a name v1 normalized still matches the hook the plugin fires.
	#[DataProvider( 'hook_tags' )]
	public function test_a_v1_hook_tag_builds_as_v1_built_it( string $shim, array $arguments, string $expected ): void {
		self::assertSame( $expected, $shim( ...$arguments ) );
		self::assertSame( array( array( $shim, '' ) ), $this->deprecated );
	}

	#[DataProvider( 'storages' )]
	public function test_a_quote_is_found_by_its_object_its_post_and_its_id( bool $hpos, bool $sync ): void {
		$this->use_storage( $hpos, $sync );
		$quote = $this->create_quote();
		$order = $this->create_order();
		$post  = get_post( $quote->get_id() );
		self::assertInstanceOf( \WP_Post::class, $post ); // The order tables leave a placeholder there.

		foreach ( array( $quote, $post, $quote->get_id(), (string) $quote->get_id() ) as $value ) {
			self::assertTrue( dws_qrwc_is_quote( $value ) );
			self::assertSame( $quote->get_id(), dws_qrwc_get_quote( $value )?->get_id() );
		}

		foreach ( array( $order, $order->get_id(), 0, null, false, 'nothing' ) as $value ) {
			self::assertFalse( dws_qrwc_is_quote( $value ) );
			self::assertNull( dws_qrwc_get_quote( $value ) );
		}

		self::assertSame( array( 'dws_qrwc_is_quote', 'tiparna_qrwc_get_quote()' ), $this->deprecated[0] );
		self::assertSame( array( 'dws_qrwc_get_quote', 'tiparna_qrwc_get_quote()' ), $this->deprecated[1] );
	}

	// v1 only compared the type, so code that WooCommerce asks for an order's class could call it.
	public function test_asking_whether_an_id_is_a_quotes_builds_no_order(): void {
		$quote = $this->create_quote();
		$built = 0;
		$count = static function ( string $name ) use ( &$built ): string {
			++$built;
			return $name;
		};
		add_filter( 'woocommerce_order_class', $count );

		try {
			self::assertTrue( dws_qrwc_is_quote( $quote->get_id() ) );
		} finally {
			remove_filter( 'woocommerce_order_class', $count );
		}

		self::assertSame( 0, $built );
	}

	public function test_the_statuses_have_their_labels_with_and_without_the_prefix(): void {
		self::assertSame( array( 'wc-quote-request', 'wc-quote-waiting', 'wc-quote-expired', 'wc-quote-rejected', 'wc-quote-accepted', 'wc-quote-cancelled' ), \array_keys( dws_qrwc_get_quote_statuses() ) );
		self::assertSame( 'Waiting on customer', dws_qrwc_get_quote_statuses( false )['quote-waiting'] );
		self::assertSame( array( 'Expired', 'Expired', 'on-hold' ), array( dws_qrwc_get_quote_status_name( 'quote-expired' ), dws_qrwc_get_quote_status_name( 'wc-quote-expired' ), dws_qrwc_get_quote_status_name( 'wc-on-hold' ) ) );

		$add    = static fn ( array $statuses ): array => $statuses + array( 'wc-await-wc-sync' => 'Syncing' );
		add_filter( 'quote_requests_for_woocommerce/quote/statuses', $add );
		$labels = array( dws_qrwc_get_quote_status_name( 'wc-await-wc-sync' ), dws_qrwc_get_quote_statuses( false )['await-wc-sync'] ?? null );
		remove_filter( 'quote_requests_for_woocommerce/quote/statuses', $add );
		self::assertSame( array( 'Syncing', 'Syncing' ), $labels );
	}

	// v1 took null for an argument that was not given, and changed the quote that quote_id names.
	public function test_a_quote_is_created_as_v1_created_it_and_an_existing_one_left_alone(): void {
		$made = dws_qrwc_create_quote(
			array(
				'status'        => null,
				'customer_id'   => 1,
				'customer_note' => 'Please call first.',
				'created_via'   => null,
				'cart_hash'     => 'abc',
				'quote_id'      => 0,
			)
		);
		self::assertInstanceOf( \Tiparna_QRWC_Quote::class, $made );
		$this->orders[] = $made->get_id();
		self::assertSame( array( 'quote-request', 1, 'Please call first.' ), array( $made->get_status(), $made->get_customer_id(), $made->get_customer_note() ) );

		$refused = dws_qrwc_create_quote(
			array(
				'quote_id' => $made->get_id(),
				'status'   => 'quote-waiting',
			)
		);
		self::assertSame( 'error', $this->get_error_code( $refused ) );
		self::assertSame( 'quote-request', tiparna_qrwc_get_quote( $made->get_id() )?->get_status() );
		self::assertSame( array_fill( 0, 2, array( 'dws_qrwc_create_quote', 'tiparna_qrwc_create_quote()' ) ), $this->deprecated );
	}

	// v1 made the order from the object it was given, also from what had not been saved, and changed that object.
	#[DataProvider( 'storages' )]
	public function test_accepting_takes_the_quote_as_its_caller_holds_it( bool $hpos, bool $sync ): void {
		$this->use_storage( $hpos, $sync );
		$quote = $this->create_quote( 'quote-waiting' );
		$fee   = new \WC_Order_Item_Fee();
		$fee->set_name( 'Travel' );
		$fee->set_total( '5' );
		$quote->add_item( $fee );
		$quote->set_total( '25' );

		$order = dws_qrwc_accept_quote( $quote, false, 'By phone.' );

		self::assertInstanceOf( \WC_Order::class, $order );
		self::assertSame( array( '25.00', 2 ), array( $order->get_total(), \count( $order->get_items( 'fee' ) ) ) );
		self::assertSame( array( 'quote-accepted', $order->get_id() ), array( $quote->get_status(), $quote->get_accepted_order()?->get_id() ) );
		self::assertNotNull( $quote->get_date( 'accepted' ) );
		self::assertContains( 'By phone.', $this->get_notes( $quote ) );
		self::assertSame( array( array( 'dws_qrwc_accept_quote', 'tiparna_qrwc_accept_quote()' ) ), $this->deprecated );
	}

	// The order would otherwise take the amounts that the caller has just replaced.
	public function test_a_quote_whose_changes_cannot_be_saved_is_not_accepted(): void {
		$quote = $this->create_offer();
		$quote->set_customer_note( 'For 5 more.' );
		$fail = static fn () => throw new \RuntimeException( 'Disk full.' );
		add_action( 'woocommerce_before_order_object_save', $fail );

		try {
			$result = dws_qrwc_accept_quote( $quote );
		} finally {
			remove_action( 'woocommerce_before_order_object_save', $fail );
		}

		self::assertInstanceOf( \WP_Error::class, $result );
		self::assertSame( array( 'error', 'Disk full.' ), array( $result->get_error_code(), $result->get_error_message() ) );
		self::assertSame( 'quote-waiting', tiparna_qrwc_get_quote( $quote->get_id() )?->get_status() );
	}

	// v1's filter ran after the arguments were in, so a shop could hold every order whatever other code asked for.
	public function test_the_arguments_of_v1_hold_for_their_own_quote_and_its_filter_has_the_last_word(): void {
		$other = $this->create_offer();
		$next  = null;
		$then  = static function ( \WC_Order $order, \Tiparna_QRWC_Quote $quote ) use ( $other, &$next ): void {
			if ( $quote->get_id() !== $other->get_id() ) {
				$next = tiparna_qrwc_accept_quote( $other->get_id() );
			}
		};
		$seen  = array();
		$hold  = static function ( array $args ) use ( &$seen ): array {
			$seen[] = $args['status'];
			return array( 'status' => 'pending' === $args['status'] ? 'pending' : 'on-hold' ) + $args;
		};
		add_action( 'quote_requests_for_woocommerce/order_from_quote/created', $then, 10, 2 );
		add_filter( 'quote_requests_for_woocommerce/create_order_from_quote_args', $hold );

		try {
			$order = dws_qrwc_create_order_from_quote(
				$this->create_offer(),
				array(
					'status'      => 'processing',
					'customer_id' => 1,
				)
			);
		} finally {
			remove_filter( 'quote_requests_for_woocommerce/create_order_from_quote_args', $hold );
			remove_action( 'quote_requests_for_woocommerce/order_from_quote/created', $then );
		}

		self::assertInstanceOf( \WC_Order::class, $order );
		self::assertInstanceOf( \WC_Order::class, $next );
		self::assertSame( array( 'processing', 'pending' ), $seen );
		self::assertSame( array( 'on-hold', 1, 'pending', 0 ), array( $order->get_status(), $order->get_customer_id(), $next->get_status(), $next->get_customer_id() ) );
	}

	public function test_an_order_from_a_quote_takes_the_arguments_of_v1(): void {
		$quote = $this->create_offer();

		$order = dws_qrwc_create_order_from_quote(
			$quote,
			array(
				'status'        => 'on-hold',
				'customer_id'   => 1,
				'customer_note' => 'Call after noon.',
				'created_via'   => 'phone',
			)
		);

		self::assertInstanceOf( \WC_Order::class, $order );
		$order = wc_get_order( $order->get_id() );
		self::assertSame( array( 'on-hold', 1, 'Call after noon.', 'phone', '333.33' ), array( $order->get_status(), $order->get_customer_id(), $order->get_customer_note(), $order->get_created_via(), $order->get_total() ) );
		self::assertSame( 'quote-accepted', $quote->get_status() );
		self::assertSame( array( array( 'dws_qrwc_create_order_from_quote', 'tiparna_qrwc_accept_quote()' ) ), $this->deprecated );

		// What was asked for with a refused call is not kept for the next one.
		$quote   = $this->create_offer();
		$refuse  = static fn ( mixed $can, \WC_Order $quote, bool $is_customer ): \WP_Error => new \WP_Error( 'acme_closed', $is_customer ? 'You cannot do that.' : 'We are closed today.' );
		add_filter( 'quote_requests_for_woocommerce/quote/actions/can_accept', $refuse, 10, 3 );
		$refused = dws_qrwc_create_order_from_quote( $quote, array( 'status' => 'on-hold' ) );
		remove_filter( 'quote_requests_for_woocommerce/quote/actions/can_accept', $refuse );
		self::assertInstanceOf( \WP_Error::class, $refused );
		self::assertSame( array( 'dws_invalid_status', 'We are closed today.' ), array( $refused->get_error_code(), $refused->get_error_message() ) );
		$next = dws_qrwc_create_order_from_quote( $quote );
		self::assertInstanceOf( \WC_Order::class, $next );
		self::assertSame( array( 'pending', 0, 'quote' ), array( $next->get_status(), $next->get_customer_id(), $next->get_created_via() ) );
	}

	public function test_rejecting_and_cancelling_keep_to_the_statuses_of_v1(): void {
		$waiting = $this->create_quote( 'quote-waiting' );
		$request = $this->create_quote();

		foreach ( array( dws_qrwc_cancel_quote( $waiting ), dws_qrwc_reject_quote( $request ), dws_qrwc_accept_quote( $request ), dws_qrwc_create_order_from_quote( $request ) ) as $refused ) {
			self::assertSame( 'dws_invalid_status', $this->get_error_code( $refused ) );
		}

		self::assertTrue( dws_qrwc_reject_quote( $waiting, true, 'Too late.' ) );
		wp_set_current_user( 1 );
		self::assertTrue( dws_qrwc_cancel_quote( $request, false, 'They called.' ) );
		wp_set_current_user( 0 );
		self::assertSame( array( 'quote-rejected', 'quote-cancelled' ), array( $waiting->get_status(), $request->get_status() ) );

		$accepted = $this->create_offer();
		self::assertInstanceOf( \WC_Order::class, dws_qrwc_accept_quote( $accepted ) );
		foreach ( array( dws_qrwc_reject_quote( $waiting, true, 'Again.' ), dws_qrwc_cancel_quote( $request, true, 'Again.' ), dws_qrwc_accept_quote( $accepted, true, 'Again.' ), dws_qrwc_create_order_from_quote( $accepted ) ) as $again ) {
			self::assertSame( 'dws_invalid_status', $this->get_error_code( $again ) );
		}

		self::assertNotContains( 'Again.', \array_merge( $this->get_notes( $waiting ), $this->get_notes( $request ), $this->get_notes( $accepted ) ) );
		self::assertSame( 'system', \array_column( wc_get_order_notes( array( 'order_id' => $waiting->get_id() ) ), 'added_by', 'content' )['Too late.'] ?? null );
		self::assertSame( get_userdata( 1 )->display_name, \array_column( wc_get_order_notes( array( 'order_id' => $request->get_id() ) ), 'added_by', 'content' )['They called.'] ?? null );
		self::assertSame( array( 'dws_qrwc_cancel_quote', 'tiparna_qrwc_cancel_quote()' ), $this->deprecated[0] );
		self::assertSame( array( 'dws_qrwc_reject_quote', 'tiparna_qrwc_reject_quote()' ), $this->deprecated[1] );
	}

	// Code written against v1 type-hints the model and tests for it under v1's name.
	public function test_the_model_answers_to_v1s_name_and_methods(): void {
		self::assertSame( \Tiparna_QRWC_Quote::class, new \ReflectionClass( 'DWS_Quote' )->getName() );
		$quote = $this->create_quote( 'quote-rejected' );
		$url   = $quote->get_view_order_url();
		self::assertNotSame( '', $url );

		self::assertSame( $quote->get_order_number(), $quote->get_quote_number() );
		self::assertSame( $quote->get_order_key(), $quote->get_quote_key() );
		self::assertSame( array( $url, $url, $url, $url, $url ), array( $quote->get_view_quote_url(), $quote->get_accept_quote_url(), $quote->get_reject_quote_url( 'https://example.org' ), $quote->get_cancel_quote_url(), dws_qrwc_get_recommended_quote_tracking_url( $quote ) ) );
		self::assertEquals( $quote->get_date( 'rejected' ), $quote->get_date_rejected() );
		self::assertEquals( $quote->get_date( 'rejected' ), $quote->get_date( 'date_rejected' ) );
		self::assertNotNull( $quote->get_date_rejected() );
		self::assertSame( array( null, null, null ), array( $quote->get_date_accepted(), $quote->get_date_expired(), $quote->get_date_cancelled() ) );
		self::assertSame( array( 'Tiparna_QRWC_Quote::get_quote_number', 'WC_Order::get_order_number()' ), $this->deprecated[0] );
		self::assertCount( 12, $this->deprecated );
	}

	protected function get_notes( \WC_Order $order ): array {
		return \array_column( wc_get_order_notes( array( 'order_id' => $order->get_id() ) ), 'content' );
	}

	protected static function read_header(): array {
		return get_file_data(
			TIPARNA_QRWC_FILE,
			array(
				'Version'     => 'Version',
				'RequiresWP'  => 'Requires at least',
				'RequiresPHP' => 'Requires PHP',
			)
		);
	}
}
