<?php
/**
 * The header for our theme.
 *
 * Holds everything up to the opening of the main content area.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="theme-color" content="#141414">
	<script>document.documentElement.classList.add('bsh-js');</script>
	<?php wp_head(); ?>
</head>

<body <?php body_class( 'bsh-site' ); ?>>
<?php wp_body_open(); ?>

<a class="screen-reader-text" href="#primary"><?php esc_html_e( 'Skip to content', 'bashaer' ); ?></a>

<?php get_template_part( 'template-parts/announcement-bar' ); ?>

<header id="bsh-header" class="bsh-header" data-bsh-header>
	<div class="bsh-container bsh-header-bar">

		<button
			type="button"
			class="bsh-icon-btn -ml-3 lg:hidden"
			aria-label="<?php esc_attr_e( 'Open menu', 'bashaer' ); ?>"
			aria-controls="bsh-drawer"
			aria-expanded="false"
			data-bsh-drawer-toggle
		>
			<?php bashaer_icon( 'menu' ); ?>
		</button>

		<a
			class="bsh-wordmark absolute inset-x-0 top-0 mx-auto w-max lg:static lg:inset-auto lg:mx-0 lg:w-auto"
			href="<?php echo esc_url( home_url( '/' ) ); ?>"
			rel="home"
		>
			<span class="screen-reader-text"><?php esc_html_e( 'Bashaer', 'bashaer' ); ?></span>
			<span class="bsh-logo-scene" aria-hidden="true">
				<span class="bsh-logo-card">
					<span class="bsh-logo-sizer"><?php echo esc_html( 'BASHAER' ); ?></span>
					<span class="bsh-logo-face bsh-logo-face-en" lang="en"><?php echo esc_html( 'BASHAER' ); ?></span>
				</span>
			</span>
		</a>

		<nav class="bsh-nav-wrap hidden lg:block" aria-label="<?php esc_attr_e( 'Primary', 'bashaer' ); ?>">
			<?php
			/*
			 * An assigned menu that renders no links (empty, or every item
			 * filtered out) must not leave the desktop bar with nowhere to
			 * browse. The category list is the same fallback the drawer uses.
			 */
			ob_start();
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'bsh-nav',
					'depth'          => 2,
					'fallback_cb'    => false,
					'echo'           => true,
				)
			);
			$bashaer_primary_menu = trim( (string) ob_get_clean() );

			if ( '' === trim( wp_strip_all_tags( $bashaer_primary_menu ) ) ) {
				bashaer_primary_menu_fallback(
					array(
						'menu_class' => 'bsh-nav',
					)
				);
			} else {
				echo $bashaer_primary_menu; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_nav_menu() escapes its markup.
			}
			?>
		</nav>

		<div class="bsh-header-search hidden lg:block">
			<?php get_template_part( 'template-parts/search-form-product' ); ?>
		</div>

		<div class="bsh-header-actions">
			<button
				type="button"
				class="bsh-icon-btn lg:hidden"
				aria-label="<?php esc_attr_e( 'Search', 'bashaer' ); ?>"
				aria-controls="bsh-search-panel"
				aria-expanded="false"
				data-bsh-search-toggle
			>
				<?php bashaer_icon( 'search' ); ?>
			</button>

			<a
				class="bsh-icon-btn hidden lg:inline-flex"
				href="<?php echo esc_url( bashaer_account_url() ); ?>"
				aria-label="<?php echo esc_attr( is_user_logged_in() ? __( 'My account', 'bashaer' ) : __( 'Sign in', 'bashaer' ) ); ?>"
			>
				<?php bashaer_icon( 'user', 'h-6 w-6' ); ?>
			</a>

			<button
				type="button"
				class="bsh-icon-btn relative hidden lg:inline-flex"
				data-bsh-saved-open
				aria-label="<?php esc_attr_e( 'Saved pairs', 'bashaer' ); ?>"
			>
				<?php bashaer_icon( 'heart', 'h-6 w-6' ); ?>
				<span class="bsh-saved-count" data-bsh-saved-count hidden aria-hidden="true"></span>
			</button>

			<a
				class="bsh-icon-btn relative -mr-3"
				href="<?php echo esc_url( bashaer_cart_url() ); ?>"
				aria-label="<?php esc_attr_e( 'Cart', 'bashaer' ); ?>"
				data-bsh-minicart-open
			>
				<?php
				bashaer_icon( 'cart' );
				bashaer_cart_count();
				?>
			</a>
		</div>
	</div>

	<div id="bsh-search-panel" class="bsh-search-panel lg:hidden" inert>
		<div class="bsh-container pb-3 pt-1">
			<?php get_template_part( 'template-parts/search-form-product' ); ?>
		</div>
	</div>
</header>

<?php get_template_part( 'template-parts/drawer-nav' ); ?>
