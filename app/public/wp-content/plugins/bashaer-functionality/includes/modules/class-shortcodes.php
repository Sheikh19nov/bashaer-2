<?php
/**
 * Plugin shortcodes.
 *
 * @package Bashaer
 */

namespace Bashaer\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Registers wholesale shortcodes. [bashaer_categories] stays in category-grid.php.
 */
class Shortcodes {

	/**
	 * Register hooks. No work on construction.
	 */
	public function hooks() {
		add_action( 'init', array( $this, 'register' ) );
	}

	/**
	 * Register shortcodes.
	 */
	public function register() {
		add_shortcode( 'bashaer_wholesale_dashboard', array( $this, 'render_dashboard' ) );
		add_shortcode( 'bashaer_wholesale_login', array( $this, 'render_login' ) );
	}

	/**
	 * Wholesale portal dashboard.
	 *
	 * @param array  $atts    Shortcode attributes.
	 * @param string $content Enclosed content.
	 * @return string
	 */
	public function render_dashboard( $atts = array(), $content = '' ) {
		unset( $atts, $content );

		$register = Wholesale_Registration::register_url();
		$terms    = Wholesale_Registration::terms_url();
		$lots     = Wholesale_Registration::lots_url();
		$approved = function_exists( 'bashaer_can_view_wholesale' ) && bashaer_can_view_wholesale();

		ob_start();
		?>
		<div class="bsh-wholesale-hub">
			<p><?php esc_html_e( 'Wholesale is for shops buying original leftover pairs. Apply once. We review the application within one business day.', 'bashaer' ); ?></p>
			<?php if ( $approved ) : ?>
				<p><a class="bsh-btn" href="<?php echo esc_url( $lots ); ?>"><?php esc_html_e( 'View today’s lots', 'bashaer' ); ?></a></p>
			<?php else : ?>
				<p><a class="bsh-btn" href="<?php echo esc_url( $register ); ?>"><?php esc_html_e( 'Apply for wholesale', 'bashaer' ); ?></a></p>
			<?php endif; ?>
			<p><a href="<?php echo esc_url( $terms ); ?>"><?php esc_html_e( 'Wholesale terms', 'bashaer' ); ?></a></p>
		</div>
		<?php

		return (string) ob_get_clean();
	}

	/**
	 * Wholesale login form.
	 *
	 * @param array  $atts    Shortcode attributes.
	 * @param string $content Enclosed content.
	 * @return string
	 */
	public function render_login( $atts = array(), $content = '' ) {
		unset( $atts, $content );
		return '';
	}
}
