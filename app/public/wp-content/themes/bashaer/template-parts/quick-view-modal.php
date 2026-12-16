<?php
/**
 * Quick view dialog chrome.
 *
 * Empty until a product is fetched. Without JavaScript the whole tree stays
 * hidden and the product card's own link is the way in.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="bsh-qv-root" data-bsh-qv-root hidden>
	<div class="bsh-qv-backdrop" data-bsh-qv-dismiss tabindex="-1"></div>

	<div
		class="bsh-sheet bsh-qv-dialog"
		role="dialog"
		aria-modal="true"
		aria-label="<?php esc_attr_e( 'Product preview', 'bashaer' ); ?>"
		tabindex="-1"
		data-bsh-qv-dialog
	>
		<button
			type="button"
			class="bsh-qv-close"
			data-bsh-qv-dismiss
			aria-label="<?php esc_attr_e( 'Close', 'bashaer' ); ?>"
		>
			<?php bashaer_icon( 'close', 'h-5 w-5' ); ?>
		</button>

		<div class="bsh-qv-body" data-bsh-qv-body></div>
	</div>
</div>
