<?php
/**
 * Saved pairs dialog. The product ids live in localStorage.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;
?>
<dialog
	id="bsh-saved"
	class="bsh-minicart"
	aria-labelledby="bsh-saved-title"
	data-bsh-saved
	data-url="<?php echo esc_url( rest_url( 'bashaer/v1/saved' ) ); ?>"
	data-shop-url="<?php echo esc_url( bashaer_shop_url() ); ?>"
>
	<div class="bsh-minicart-bar">
		<h2 id="bsh-saved-title" class="bsh-minicart-title"><?php esc_html_e( 'Saved pairs', 'bashaer' ); ?></h2>
		<button type="button" class="bsh-icon-btn -mr-2" data-bsh-saved-close>
			<?php bashaer_icon( 'close', 'h-6 w-6', __( 'Close saved pairs', 'bashaer' ) ); ?>
		</button>
	</div>

	<div class="bsh-minicart-body" data-bsh-saved-body>
		<p class="bsh-minicart-empty"><?php esc_html_e( 'No saved pairs yet.', 'bashaer' ); ?></p>
	</div>
</dialog>
