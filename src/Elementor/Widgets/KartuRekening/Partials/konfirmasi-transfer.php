<?php
/**
 * Sheet of "Konfirmasi Transfer", shared by the front end and the editor template.
 * What depends on the settings (texts, accounts, optional fields) is filled in by kartu-rekening.js from data-confirm.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<dialog class="apeiron-kartu-rekening__sheet apeiron-kartu-rekening__sheet--confirm">
	<form class="apeiron-kartu-rekening__form">
		<div class="apeiron-kartu-rekening__sheet-top">
			<p class="apeiron-kartu-rekening__sheet-name"></p>
			<button type="button" class="apeiron-kartu-rekening__close" aria-label="<?php esc_attr_e( 'Tutup', 'apeiron-kit' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
		</div>
		<label class="apeiron-kartu-rekening__field"><span data-text="name"></span>
			<input class="apeiron-kartu-rekening__input" type="text" name="nama" maxlength="80" autocomplete="name" required>
		</label>
		<fieldset class="apeiron-kartu-rekening__field">
			<legend data-text="account"></legend>
			<div class="apeiron-kartu-rekening__accounts"></div>
		</fieldset>
		<label class="apeiron-kartu-rekening__field"><span><span data-text="amount"></span> <small data-text="optional"></small></span>
			<input class="apeiron-kartu-rekening__input" type="text" name="nominal" maxlength="18" inputmode="numeric" autocomplete="off" placeholder="Rp">
		</label>
		<label class="apeiron-kartu-rekening__field"><span><span data-text="wish"></span> <small data-text="optional"></small></span>
			<textarea class="apeiron-kartu-rekening__input" name="ucapan" rows="3" maxlength="500"></textarea>
		</label>
		<button type="submit" class="apeiron-kartu-rekening__sheet-save"><span class="apeiron-kartu-rekening__icon" aria-hidden="true"><?php echo $this->whatsapp_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG ?></span><span data-text="send"></span></button>
		<p class="apeiron-kartu-rekening__sheet-help" data-text="note"></p>
	</form>
</dialog>
