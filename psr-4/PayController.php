<?php
/**
 * Pay controller
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\PronamicForms
 */

declare(strict_types=1);

namespace Pronamic\PronamicForms;

use Pronamic\WordPress\DateTime\DateTimeImmutable;
use Pronamic\WordPress\Money\Currencies;
use Pronamic\WordPress\Money\Currency;
use Pronamic\WordPress\Money\Money;
use Pronamic\WordPress\Money\Parser;
use Pronamic\WordPress\Pay\Customer;
use Pronamic\WordPress\Pay\Plugin as PronamicPayPlugin;
use Pronamic\WordPress\Pay\Payments\Payment;
use Pronamic\WordPress\Pay\Payments\PaymentLines;
use Pronamic\WordPress\Pay\Subscriptions\Subscription;
use Pronamic\WordPress\Pay\Subscriptions\SubscriptionInterval;
use Pronamic\WordPress\Pay\Subscriptions\SubscriptionPhase;

/**
 * Pay controller class
 *
 * @phpstan-import-type ParsedBlock from RenderFormBlockUpdater
 */
final class PayController {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup() {
		if ( ! \class_exists( Payment::class ) ) {
			return;
		}

		\add_action( 'pronamic_forms_entry_inserted', $this->process_payment( ... ), 10, 2 );

		\add_filter( 'pronamic_payment_source_description_pronamic_forms_entry', $this->payment_source_description( ... ) );
		\add_filter( 'pronamic_payment_source_url_pronamic_forms_entry', $this->payment_source_url( ... ), 10, 2 );

		\add_filter( 'pronamic_subscription_source_description_pronamic_forms_entry', $this->subscription_source_description( ... ) );
		\add_filter( 'pronamic_subscription_source_url_pronamic_forms_entry', $this->subscription_source_url( ... ), 10, 2 );
	}

	/**
	 * Process payment.
	 *
	 * @link https://developer.wordpress.org/reference/classes/wp_block_type/__construct/
	 * @param ParsedBlock $parsed_block  Parsed block.
	 * @param int         $entry_post_id Entry post ID.
	 * @return void
	 */
	private function process_payment( $parsed_block, $entry_post_id ) {
		$payment = new Payment();
		$payment->set_customer( new Customer() );

		$payment->source    = 'pronamic_forms_entry';
		$payment->source_id = $entry_post_id;

		$currency = $this->get_currency_via_block_recursive( $parsed_block );

		if ( null === $currency ) {
			$currency = Currencies::get_currency( 'EUR' );
		}

		$this->complement_payment_via_block_recursive( $payment, $currency, $parsed_block );

		if ( null !== $payment->lines ) {
			$payment->set_total_amount( $payment->lines->get_amount() );
		}

		$total = $payment->get_total_amount();

		if ( $total->is_zero() ) {
			return;
		}

		$this->complement_payment_subscriptions_via_block_recursive( $payment, $parsed_block );

		/* translators: %s: entry post ID. */
		$payment->set_description( \sprintf( \__( 'Form submission %s', 'pronamic-forms' ), $entry_post_id ) );

		$config_id = \get_option( 'pronamic_pay_config_id' );

		$gateway = PronamicPayPlugin::get_gateway( \is_numeric( $config_id ) ? (int) $config_id : 0 );

		if ( null === $gateway ) {
			\wp_die( 'No gateway.' );
		}

		try {
			$payment = PronamicPayPlugin::start_payment( $payment );
		} catch ( \Exception $e ) {
			PronamicPayPlugin::render_exception( $e );

			exit;
		}

		$gateway->redirect( $payment );

		exit;
	}

	/**
	 * Complement payment via block.
	 *
	 * @param Payment     $payment      Payment.
	 * @param Currency    $currency     Currency.
	 * @param ParsedBlock $parsed_block Parsed block.
	 * @return void
	 */
	private function complement_payment_via_block( $payment, $currency, $parsed_block ) {
		if ( null === $payment->lines ) {
			$payment->lines = new PaymentLines();
		}

		$block_name = $parsed_block['blockName'];
		$attributes = $parsed_block['attrs'];

		$this->complement_payment_lines_via_block( $payment, $currency, $parsed_block );

		if ( \array_key_exists( 'reference', $attributes ) ) {
			$reference = $attributes['reference'];

			if ( 'pronamic_pay_payment_method' === $reference ) {
				$checked = $attributes['checked'] ?? false;
				$value   = $attributes['value'] ?? '';

				if ( true === $checked && '' !== $value ) {
					$payment->set_payment_method( $value );
				}
			}

			if ( 'pronamic_payment_customer_email' === $reference ) {
				$value = $attributes['value'] ?? '';

				if ( \is_string( $value ) && false !== \is_email( $value ) ) {
					$payment->email = $value;
					$payment->get_customer()?->set_email( $value );
				}
			}
		}
	}

	/**
	 * Complement payment via block recursive.
	 *
	 * @param Payment     $payment      Payment.
	 * @param Currency    $currency     Currency.
	 * @param ParsedBlock $parsed_block Parsed block.
	 * @return void
	 */
	private function complement_payment_via_block_recursive( $payment, $currency, $parsed_block ) {
		$this->complement_payment_via_block( $payment, $currency, $parsed_block );

		foreach ( $parsed_block['innerBlocks'] as $inner_block ) {
			/**
			 * Inner blocks have the same structure as the parsed block.
			 *
			 * @var ParsedBlock $inner_block
			 */
			$this->complement_payment_via_block_recursive( $payment, $currency, $inner_block );
		}
	}

	/**
	 * Complement payment lines via block.
	 *
	 * @param Payment     $payment      Payment.
	 * @param Currency    $currency     Currency.
	 * @param ParsedBlock $parsed_block Parsed block.
	 * @return void
	 */
	public function complement_payment_lines_via_block( Payment $payment, $currency, $parsed_block ): void {
		$block_name = $parsed_block['blockName'];
		$attributes = $parsed_block['attrs'];

		$amount = $attributes['paymentAmount'] ?? null;

		$is_input = false;

		$reference = $attributes['reference'] ?? null;

		if ( 'pronamic-pay-amount' === $reference ) {
			$value = $attributes['value'] ?? null;

			if ( null !== $value && '' !== $value ) {
				$amount = $value;

				$is_input = true;
			}
		}

		// Check amount.
		if ( null === $amount ) {
			return;
		}

		// Check if option is checked.
		if (
			\in_array(
				$block_name,
				[
					'pronamic/form-checkbox-option',
					'pronamic/form-radio-option',
				],
				true
			)
				&&
			true !== ( $attributes['checked'] ?? false )
		) {
			return;
		}

		if ( null === $payment->lines ) {
			$payment->lines = new PaymentLines();
		}

		// Add line.
		$line = $payment->lines->new_line();

		$amount = $is_input ? $this->parse_amount( $amount, $currency ) : new Money( $amount, $currency );

		$line->set_quantity( 1 );
		$line->set_unit_price( $amount );
		$line->set_total_amount( $amount );
	}

	/**
	 * Parse amount entered by a visitor.
	 *
	 * The money parser ignores unknown characters, which can turn `25.00 euro` into 2500
	 * and `12abc34` into 1234. Only pass on values that are clearly an amount, so that
	 * visitors never pay a different amount than they entered.
	 *
	 * @param string   $value    Value, for example `25`, `25,00`, `25.00`, `1.250,00` or `€ 25,-`.
	 * @param Currency $currency Currency.
	 * @return Money
	 * @throws \InvalidArgumentException Throws an exception if the value is not an amount.
	 */
	private function parse_amount( $value, $currency ) {
		$value = \trim( $value );

		if ( 1 !== \preg_match( '/^(?:\p{Sc}\s*)?-?(?:\d{1,3}(?:[.,\s]\d{3})+|\d*)(?:[.,](?:\d{0,2}|-))?$/u', $value ) ) {
			throw new \InvalidArgumentException( 'The value is not a valid amount.' );
		}

		$parser = new Parser();

		return $parser->parse( $value, $currency );
	}

	/**
	 * Complement payment subscriptions via block.
	 *
	 * @param Payment     $payment      Payment.
	 * @param ParsedBlock $parsed_block Parsed block.
	 * @return void
	 */
	private function complement_payment_subscriptions_via_block( $payment, $parsed_block ) {
		$block_name = $parsed_block['blockName'];
		$attributes = $parsed_block['attrs'];

		/**
		 * For the checkbox field, only the inner blocks affect the payment.
		 */
		if ( 'pronamic/form-checkbox-field' === $block_name ) {
			return;
		}

		/**
		 * For the radio field, only the inner blocks affect the payment.
		 */
		if ( 'pronamic/form-radio-field' === $block_name ) {
			return;
		}

		if ( \array_key_exists( 'reference', $attributes ) ) {
			$reference = $attributes['reference'];

			if ( 'pronamic_pay_subscription_frequency' === $reference ) {
				$checked = $attributes['checked'] ?? false;
				$value   = $attributes['value'] ?? '';

				$interval = null;

				switch ( $value ) {
					case 'monthly':
						$interval = new SubscriptionInterval( 'P1M' );

						break;
					case 'yearly':
						$interval = new SubscriptionInterval( 'P1Y' );

						break;
				}

				if ( true === $checked && null !== $interval ) {
					$subscription = new Subscription();

					$subscription->set_lines( $payment->get_lines() );

					$phase = new SubscriptionPhase(
						$subscription,
						new DateTimeImmutable(),
						$interval,
						$payment->get_total_amount()
					);

					$subscription->add_phase( $phase );

					$period = $subscription->new_period();

					if ( null !== $period ) {
						$payment->add_period( $period );
					}
				}
			}
		}
	}

	/**
	 * Complement payment subscriptions via block recursive.
	 *
	 * @param Payment     $payment      Payment.
	 * @param ParsedBlock $parsed_block Parsed block.
	 * @return void
	 */
	private function complement_payment_subscriptions_via_block_recursive( $payment, $parsed_block ) {
		$this->complement_payment_subscriptions_via_block( $payment, $parsed_block );

		foreach ( $parsed_block['innerBlocks'] as $inner_block ) {
			/**
			 * Inner blocks have the same structure as the parsed block.
			 *
			 * @var ParsedBlock $inner_block
			 */
			$this->complement_payment_subscriptions_via_block_recursive( $payment, $inner_block );
		}
	}

	/**
	 * Get currency.
	 *
	 * @param ParsedBlock $parsed_block Parsed block.
	 * @return Currency|null
	 */
	private function get_currency_via_block_recursive( $parsed_block ) {
		$currency = $this->get_currency_via_block( $parsed_block );

		if ( null !== $currency ) {
			return $currency;
		}

		foreach ( $parsed_block['innerBlocks'] as $inner_block ) {
			/**
			 * Inner blocks have the same structure as the parsed block.
			 *
			 * @var ParsedBlock $inner_block
			 */
			$currency = $this->get_currency_via_block_recursive( $inner_block );

			if ( null !== $currency ) {
				return $currency;
			}
		}

		return null;
	}

	/**
	 * Get currency.
	 *
	 * @param ParsedBlock $parsed_block Parsed block.
	 * @return Currency|null
	 */
	private function get_currency_via_block( $parsed_block ) {
		$attributes = $parsed_block['attrs'];

		if ( ! \array_key_exists( 'reference', $attributes ) ) {
			return null;
		}

		$reference = $attributes['reference'];

		if ( 'pronamic-pay-currency' !== $reference ) {
			return null;
		}

		if ( ! \array_key_exists( 'value', $attributes ) ) {
			return null;
		}

		$currency_code = $attributes['value'];

		return Currencies::get_currency( $currency_code );
	}

	/**
	 * Payment source description.
	 *
	 * @return string
	 */
	private function payment_source_description() {
		return \__( 'Pronamic Forms Entry', 'pronamic-forms' );
	}

	/**
	 * Payment source URL.
	 *
	 * @param string  $url     URL.
	 * @param Payment $payment The payment to create the source URL for.
	 *
	 * @return string
	 */
	private function payment_source_url( $url, Payment $payment ) {
		$url = \add_query_arg(
			[
				'post'   => $payment->source_id,
				'action' => 'edit',
			],
			\admin_url( 'post.php' )
		);

		return $url;
	}

	/**
	 * Source description.
	 *
	 * @return string
	 */
	private function subscription_source_description() {
		return \__( 'Pronamic Forms Entry', 'pronamic-forms' );
	}

	/**
	 * Subscription source URL.
	 *
	 * @param string       $url          URL.
	 * @param Subscription $subscription The subscription to create the source URL for.
	 *
	 * @return string
	 */
	private function subscription_source_url( $url, Subscription $subscription ) {
		$url = \add_query_arg(
			[
				'post'   => $subscription->source_id,
				'action' => 'edit',
			],
			\admin_url( 'post.php' )
		);

		return $url;
	}
}
