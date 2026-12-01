<?php
/**
 * Guided switch when the scanned installation still needs an account or coverage.
 *
 * @package Afterware
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$afterware_needs_claim = 'coverage' !== $data['setup'];
?>
<div class="afterware-card afterware-card--action">
	<h2><?php echo $afterware_needs_claim ? esc_html__( 'Connect your site to switch this plugin', 'afterware' ) : esc_html__( 'Enable updates for this site', 'afterware' ); ?></h2>
	<p><strong><?php echo esc_html( home_url() ); ?></strong></p>
	<?php if ( $afterware_needs_claim ) : ?>
		<p><?php esc_html_e( 'Sign in or create a free Afterware account. We’ll use this installation’s address and connection code for you. You can review the subscription before paying.', 'afterware' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" target="_blank" rel="noopener">
			<?php wp_nonce_field( 'afterware_switch_setup', '_wpnonce_afterware_switch_setup' ); ?>
			<input type="hidden" name="action" value="afterware_switch_setup" />
			<input type="hidden" name="step" value="connect" />
			<input type="hidden" name="slug" value="<?php echo esc_attr( $data['slug'] ); ?>" />
			<button class="button button-primary" type="submit"><?php esc_html_e( 'Connect this site to Afterware', 'afterware' ); ?></button>
		</form>
	<?php else : ?>
		<p><?php esc_html_e( 'Your site is connected. Use a seat from your subscription, or choose a plan for this website.', 'afterware' ); ?></p>
		<a class="button button-primary" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( 'https://app.afterware.io/app/sites/' . rawurlencode( (string) \Afterware\Options::get( \Afterware\Options::SITE_ID ) ) . '/setup' ); ?>"><?php esc_html_e( 'Set up updates for this site', 'afterware' ); ?></a>
	<?php endif; ?>
	<p><?php esc_html_e( 'When you’re finished, come back here to check coverage and review the switch.', 'afterware' ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'afterware_switch_setup', '_wpnonce_afterware_switch_setup' ); ?>
		<input type="hidden" name="action" value="afterware_switch_setup" />
		<input type="hidden" name="slug" value="<?php echo esc_attr( $data['slug'] ); ?>" />
		<button class="button" type="submit"><?php esc_html_e( 'Check connection and coverage', 'afterware' ); ?></button>
	</form>
</div>
