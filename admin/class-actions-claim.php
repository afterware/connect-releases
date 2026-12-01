<?php
/**
 * The explicit account-claim action.
 *
 * @package Afterware
 */

namespace Afterware\Admin;

use Afterware\Claim_Code;
use Afterware\Notices;
use Afterware\Api_Client;
use Afterware\Manifest_Cache;
use Afterware\Options;
use Afterware\Report;
use Afterware\Switch_Guard;

/** Shares Actions' nonce and redirect plumbing. */
trait Actions_Claim {
	/** Refreshes this installation before offering account setup or a paid switch. */
	public static function switch_setup() {
		self::guard( 'switch_setup' );
		$slug = sanitize_key( self::post_field( 'slug' ) );
		$args = array( 'slug' => $slug );
		if ( ! current_user_can( 'update_plugins' ) || is_wp_error( Switch_Guard::may_manage_plugins() ) ) {
			self::back( Admin::PAGE . '-plugin', 'not-allowed', $args );
		}
		$client = new Api_Client( AFTERWARE_API_BASE, Options::get( Options::SITE_KEY ) );
		$report = $client->report();
		if ( is_wp_error( $report ) || ! isset( $report['site']['claimed'], $report['site']['plan'], $report['site']['site_id'] )
			|| Options::get( Options::SITE_ID ) !== $report['site']['site_id'] || ! is_bool( $report['site']['claimed'] ) ) {
			Notices::add( 'switch-setup', 'error', __( 'We could not check this site’s connection. Try again in a moment.', 'afterware' ) );
			self::back( Admin::PAGE . '-plugin', '', $args );
		}
		Report::store( $report );
		if ( $report['site']['claimed'] && 'connect' === self::post_field( 'step' ) && 'free' === $report['site']['plan'] ) {
			self::open_setup( '/app/sites/' . rawurlencode( $report['site']['site_id'] ) . '/setup' );
		}
		if ( 'free' !== $report['site']['plan'] ) {
			Manifest_Cache::get( $slug );
		} elseif ( ! $report['site']['claimed'] && 'connect' === self::post_field( 'step' ) ) {
			$claim = Claim_Code::peek();
			if ( null === $claim ) {
				$result = Claim_Code::request();
				if ( is_wp_error( $result ) ) {
					Notices::add( 'switch-setup', 'error', $result->get_error_message() );
				}
				$claim = Claim_Code::peek();
			}
			if ( null !== $claim ) {
				self::open_setup( '/connect-site#' . rawurlencode( $claim['code'] ) );
			}
		}
		self::back( Admin::PAGE . '-plugin', '', $args );
	}

	/**
	 * Opens a fixed application destination. A connection code travels only in the fragment.
	 *
	 * @param string $path Locally constructed application path.
	 */
	private static function open_setup( $path ) {
		nocache_headers();
		if ( ! headers_sent() ) {
			header( 'Referrer-Policy: no-referrer' );
		}
		wp_redirect( 'https://app.afterware.io' . $path, 303 ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Fixed trusted application origin.
		exit;
	}

	/**
	 * Issues a code only after the nonce and plugin-management checks.
	 *
	 * @return void
	 */
	public static function claim_code() {
		self::guard( 'claim_code' );
		$result = Claim_Code::request();
		if ( is_wp_error( $result ) ) {
			Notices::add( 'claim', 'error', $result->get_error_message() );
		}
		self::back( Admin::PAGE . '-settings' );
	}
}
