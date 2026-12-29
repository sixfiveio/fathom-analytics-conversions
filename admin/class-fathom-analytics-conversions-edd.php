<?php
/**
 * The Easy Digital Downloads-specific functionality of the plugin.
 *
 * @link       https://www.fathomconversions.com
 * @since      1.2.2
 *
 * @package    Fathom_Analytics_Conversions
 * @subpackage Fathom_Analytics_Conversions/edd
 */

/**
 * The Easy Digital Downloads-specific functionality of the plugin.
 *
 * Sends an event with the order total when a customer reaches the
 * confirmation or receipt page after checkout. Requires EDD 3.0 or later.
 *
 * @package    Fathom_Analytics_Conversions
 * @subpackage Fathom_Analytics_Conversions/edd
 */
class Fathom_Analytics_Conversions_EDD {

	/**
	 * Order meta key that marks an order as already sent to Fathom.
	 *
	 * @since    1.2.2
	 */
	const TRACKED_META_KEY = '_fac_tracked';

	/**
	 * The ID of this plugin.
	 *
	 * @var      string $plugin_name The ID of this plugin.
	 * @since    1.2.2
	 * @access   private
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @var      string $version The current version of this plugin.
	 * @since    1.2.2
	 * @access   private
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @param string $plugin_name The name of this plugin.
	 * @param string $version The version of this plugin.
	 *
	 * @since    1.2.2
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;

		// Fires in the receipt shortcode and in the confirmation and receipt blocks.
		add_action( 'edd_order_receipt_before_table', array( $this, 'fac_edd_order_receipt' ) );
	}

	/**
	 * Track the order shown on the confirmation or receipt page.
	 *
	 * @param \EDD\Orders\Order $order The order being shown.
	 *
	 * @since    1.2.2
	 */
	public function fac_edd_order_receipt( $order ) {
		// Check these first, so an order is not marked as tracked when no event is sent.
		if ( ! is_fac_fathom_analytic_active() || fac_fathom_is_excluded_from_tracking() ) {
			return;
		}

		if ( ! $this->is_new_purchase( $order ) || edd_get_order_meta( $order->id, self::TRACKED_META_KEY, true ) ) {
			return;
		}

		$event_title = apply_filters( 'fac_edd_order_title', __( 'EDD Order', 'fathom-analytics-conversions' ) );
		if ( empty( $event_title ) ) {
			return;
		}

		edd_update_order_meta( $order->id, self::TRACKED_META_KEY, 1 );

		$value = (int) round( (float) $order->total * 100 );
		add_action(
			'wp_footer',
			function () use ( $event_title, $value ) {
				fac_track_conversion( $event_title, $value );
			}
		);
	}

	/**
	 * Check whether the order is the one this visitor has just paid for.
	 *
	 * Receipts can be reopened at any time from the order history or an email,
	 * and by shop staff. Those views are not conversions.
	 *
	 * @param \EDD\Orders\Order $order The order being shown.
	 *
	 * @return bool
	 * @since    1.2.2
	 */
	private function is_new_purchase( $order ) {
		if ( 'complete' !== $order->status ) {
			return false;
		}

		// EDD stores order dates in UTC.
		if ( strtotime( $order->date_created . ' UTC' ) < time() - DAY_IN_SECONDS ) {
			return false;
		}

		$session = edd_get_purchase_session();

		return ! empty( $session['purchase_key'] ) && $session['purchase_key'] === $order->payment_key;
	}
}
