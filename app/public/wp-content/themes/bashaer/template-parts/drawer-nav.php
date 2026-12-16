<?php
/**
 * Slide-in drawer navigation.
 *
 * Closed state is carried by the inert attribute rather than display:none so the
 * panel can transition, while staying out of the tab order and the
 * accessibility tree until it opens. Sub-menus collapse into accordions once
 * nav.js is running.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

?>
<div id="bsh-drawer-backdrop" class="bsh-backdrop lg:hidden" data-bsh-drawer-close aria-hidden="true"></div>

<div
	id="bsh-drawer"
	class="bsh-drawer lg:hidden"
	role="dialog"
	aria-modal="true"
	aria-label="<?php esc_attr_e( 'Site menu', 'bashaer' ); ?>"
	inert
>
	<div class="bsh-drawer-head">
		<a class="bsh-drawer-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<span>BASHAER</span>
		</a>

		<button
			type="button"
			class="bsh-icon-btn -mr-3"
			aria-label="<?php esc_attr_e( 'Close menu', 'bashaer' ); ?>"
			data-bsh-drawer-close
		>
			<?php bashaer_icon( 'close' ); ?>
		</button>
	</div>

	<nav class="bsh-drawer-nav" aria-label="<?php esc_attr_e( 'Mobile', 'bashaer' ); ?>">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => has_nav_menu( 'drawer' ) ? 'drawer' : 'primary',
				'container'      => false,
				'menu_class'     => 'bsh-drawer-menu',
				'depth'          => 2,
				'fallback_cb'    => 'bashaer_drawer_menu_fallback',
			)
		);
		?>
	</nav>

	<div class="bsh-drawer-foot">
		<div class="bsh-drawer-quick">
			<a class="bsh-drawer-tile" href="<?php echo esc_url( bashaer_account_url() ); ?>">
				<?php bashaer_icon( 'user', 'h-5 w-5' ); ?>
				<span>
					<?php
					if ( is_user_logged_in() ) {
						esc_html_e( 'My account', 'bashaer' );
					} else {
						esc_html_e( 'Sign in', 'bashaer' );
					}
					?>
				</span>
			</a>

			<button type="button" class="bsh-drawer-tile" data-bsh-saved-open>
				<?php bashaer_icon( 'heart', 'h-5 w-5' ); ?>
				<span><?php esc_html_e( 'Saved pairs', 'bashaer' ); ?></span>
			</button>
		</div>

		<?php if ( function_exists( 'bashaer_can_view_wholesale' ) && bashaer_can_view_wholesale() ) : ?>
			<a class="bsh-drawer-link" href="<?php echo esc_url( bashaer_wholesale_url() ); ?>">
				<?php esc_html_e( 'Wholesale portal', 'bashaer' ); ?>
				<?php bashaer_icon( 'arrow', 'h-4 w-4' ); ?>
			</a>
		<?php elseif ( ! is_user_logged_in() ) : ?>
			<a class="bsh-drawer-link" href="<?php echo esc_url( function_exists( 'bashaer_wholesale_register_url' ) ? bashaer_wholesale_register_url() : home_url( '/wholesale-register/' ) ); ?>">
				<?php esc_html_e( 'Apply for wholesale', 'bashaer' ); ?>
				<?php bashaer_icon( 'arrow', 'h-4 w-4' ); ?>
			</a>
		<?php endif; ?>

		<a class="bsh-drawer-help" href="<?php echo esc_url( bashaer_whatsapp_url() ); ?>" target="_blank" rel="noopener noreferrer">
			<span class="bsh-drawer-help-icon"><?php bashaer_icon( 'whatsapp', 'h-5 w-5' ); ?></span>
			<span>
				<span class="block text-sm font-semibold text-ink"><?php esc_html_e( 'Need help choosing?', 'bashaer' ); ?></span>
				<span class="block text-xs text-muted"><?php esc_html_e( 'Chat with us on WhatsApp', 'bashaer' ); ?></span>
			</span>
		</a>
	</div>
</div>
