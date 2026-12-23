<?php
/**
 * Form submission processor
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\PronamicForms
 */

declare(strict_types=1);

namespace Pronamic\PronamicForms;

use WP_Error;
use WP_Post;

/**
 * Form submission processor class
 *
 * @phpstan-import-type ParsedBlock from RenderFormBlockUpdater
 */
final class FormSubmissionProcessor {
	/**
	 * Maybe process form.
	 *
	 * Executed from the `render_block_data` filter.
	 *
	 * @link https://developer.wordpress.org/reference/classes/wp_block_type/__construct/
	 * @param ParsedBlock $parsed_block Parsed block.
	 * @return void
	 * @throws \Exception Throws an exception if the form cannot be saved as a submission post.
	 */
	public function maybe_process_form( $parsed_block ) {
		$option_date_format = \get_option( 'date_format' );
		$option_time_format = \get_option( 'time_format' );

		$date_format = \sprintf(
			/* translators: 1: date format, 2: time format */
			\_x( '%1$s %2$s', 'date time format', 'pronamic-forms' ),
			\is_string( $option_date_format ) ? $option_date_format : '',
			\is_string( $option_time_format ) ? $option_time_format : ''
		);

		$meta_input = [];

		$origin_post = \get_post();

		if ( $origin_post instanceof WP_Post ) {
			$meta_input['_pronamic_submission_origin_post_id']   = $origin_post->ID;
			$meta_input['_pronamic_submission_origin_title']     = \get_the_title( $origin_post );
			$meta_input['_pronamic_submission_origin_permalink'] = \get_permalink( $origin_post );
		}

		$http_host   = $this->get_server_value( 'HTTP_HOST' );
		$request_uri = $this->get_server_value( 'REQUEST_URI' );

		if ( null !== $http_host && null !== $request_uri ) {
			$url = ( \is_ssl() ? 'https://' : 'http://' ) . $http_host . $request_uri;

			$meta_input['_pronamic_submission_origin_url'] = $url;
		}

		$ip = $this->get_server_value( 'REMOTE_ADDR' );

		if ( null !== $ip ) {
			$meta_input['_pronamic_submission_ip_address'] = $ip;
		}

		$user_agent = $this->get_server_value( 'HTTP_USER_AGENT' );

		if ( null !== $user_agent ) {
			$meta_input['_pronamic_submission_user_agent'] = $user_agent;
		}

		$result = \wp_insert_post(
			[
				'post_content' => \wp_slash( \serialize_block( $parsed_block ) ),
				'post_title'   => \sprintf(
					/* translators: %s: formatted date */
					\__( 'Entry – %s', 'pronamic-forms' ),
					\wp_date( $date_format )
				),
				'post_status'  => 'private',
				'post_type'    => 'pronamic_submission',
				'meta_input'   => $meta_input,
			],
			true
		);

		if ( $result instanceof WP_Error ) {
			throw new \Exception( \esc_html( $result->get_error_message() ) );
		}

		\do_action( 'pronamic_forms_entry_inserted', $parsed_block, $result );
	}

	/**
	 * Get server value.
	 *
	 * @param string $key Key.
	 * @return string|null
	 */
	private function get_server_value( $key ) {
		if ( ! isset( $_SERVER[ $key ] ) || ! \is_string( $_SERVER[ $key ] ) ) {
			return null;
		}

		return \sanitize_text_field( \wp_unslash( $_SERVER[ $key ] ) );
	}
}
