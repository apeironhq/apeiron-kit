<?php

namespace ApeironKit\Admin\Tabs;

use ApeironKit\Admin\Ajax\WdsBankHandler;
use ApeironKit\Support\WdsBankList;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Pilih bank yang tampil di formulir WeddingSaas. */
class WdsBankTab extends AbstractTab {

	private const COMMON = [ 'bca', 'mandiri', 'bri', 'bni', 'bsi', 'btn', 'cimb-niaga', 'permata', 'danamon', 'seabank', 'jago', 'blu', 'dana', 'gopay', 'ovo', 'shopeepay', 'linkaja' ];

	public function get_slug(): string {
		return 'wds-bank';
	}

	public function get_title(): string {
		return __( 'Bank WeddingSaas', 'apeiron-kit' );
	}

	public function render(): void {
		$ready  = WdsBankList::module_active();
		$groups = [];
		$shown  = 0;
		if ( $ready ) {
			foreach ( WdsBankList::items() as $slug => $item ) {
				$groups[ $item['group'] ][ $slug ] = $item;
				$shown += $item['shown'] ? 1 : 0;
			}
		}
		?>
		<section class="apeiron-elements-section apeiron-wds-bank" data-wds-bank>
			<div class="apeiron-elements-toolbar">
				<div class="apeiron-wds-bank__heading">
					<h2 class="apeiron-elements-toolbar__title"><?php echo esc_html( $this->get_title() ); ?></h2>
					<p><?php esc_html_e( 'Nyalakan bank yang boleh dipilih pelanggan di formulir WeddingSaas.', 'apeiron-kit' ); ?></p>
				</div>
				<?php if ( $ready ) : ?>
					<span class="apeiron-wds-bank__stat"><strong data-wds-bank-count><?php echo (int) $shown; ?></strong> <?php esc_html_e( 'dipilih', 'apeiron-kit' ); ?></span>
					<span class="apeiron-elements-toolbar__spacer"></span>
					<span class="apeiron-wds-bank__status" role="status" data-wds-bank-feedback><?php esc_html_e( 'Tersimpan', 'apeiron-kit' ); ?></span>
					<button type="button" class="apeiron-btn apeiron-btn--primary" data-wds-bank-save><?php echo $this->get_save_icon_markup(); ?><span><?php esc_html_e( 'Simpan', 'apeiron-kit' ); ?></span></button>
				<?php endif; ?>
			</div>
			<?php if ( $ready ) : ?>
				<div class="apeiron-wds-bank__bar">
					<div class="apeiron-elements-toolbar__search">
						<input type="text" placeholder="<?php esc_attr_e( 'Cari bank...', 'apeiron-kit' ); ?>" aria-label="<?php esc_attr_e( 'Cari bank', 'apeiron-kit' ); ?>" autocomplete="off" data-wds-bank-search>
						<span class="dashicons dashicons-search apeiron-elements-toolbar__search-icon"></span>
					</div>
					<button type="button" class="apeiron-btn apeiron-btn--secondary" data-wds-bank-pick="common"><?php esc_html_e( 'Pilih yang umum', 'apeiron-kit' ); ?></button>
					<button type="button" class="apeiron-btn apeiron-btn--secondary" data-wds-bank-pick="all"><?php esc_html_e( 'Pilih semua', 'apeiron-kit' ); ?></button>
					<button type="button" class="apeiron-btn apeiron-btn--secondary" data-wds-bank-pick="none"><?php esc_html_e( 'Kosongkan', 'apeiron-kit' ); ?></button>
				</div>
			<?php endif; ?>
			<div class="apeiron-elements-content">
				<?php if ( ! $ready ) : ?>
					<p class="apeiron-wds-bank__notice"><?php echo esc_html( WdsBankList::wds_active() ? __( 'Nyalakan dulu modul Bank di WDS Engine, bagian Modules, lalu muat ulang halaman ini.', 'apeiron-kit' ) : __( 'Halaman ini memerlukan plugin WeddingSaas yang aktif.', 'apeiron-kit' ) ); ?></p>
				<?php else : ?>
					<?php foreach ( $groups as $group => $items ) : ?>
						<fieldset class="apeiron-wds-bank__group">
							<legend><?php echo esc_html( $group ); ?></legend>
							<div class="apeiron-wds-bank__grid">
								<?php foreach ( $items as $slug => $item ) : ?>
									<label class="apeiron-wds-bank__item">
										<span class="apeiron-wds-bank__logo"><img src="<?php echo esc_url( $item['logo'] ); ?>" alt="" loading="lazy"></span>
										<span class="apeiron-wds-bank__name"><?php echo esc_html( $item['name'] ); ?></span>
										<span class="apeiron-toggle">
											<input type="checkbox" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $item['shown'] ); ?><?php echo in_array( $slug, self::COMMON, true ) ? ' data-common' : ''; ?>>
											<span class="apeiron-toggle__slider"></span>
										</span>
									</label>
								<?php endforeach; ?>
							</div>
							<?php if ( isset( $items['qris'] ) ) : ?>
								<p class="apeiron-wds-bank__hint"><?php esc_html_e( 'QRIS memerlukan kolom unggah gambar QR di formulir pelanggan.', 'apeiron-kit' ); ?></p>
							<?php endif; ?>
						</fieldset>
					<?php endforeach; ?>
					<p class="apeiron-wds-bank__empty" data-wds-bank-empty hidden><?php esc_html_e( 'Bank tidak ditemukan.', 'apeiron-kit' ); ?></p>
					<p class="apeiron-wds-bank__hint"><?php esc_html_e( 'Bank yang dimatikan disimpan sebagai draf, tidak dihapus. Undangan yang sudah memakai bank itu tidak lagi menampilkan namanya sampai bank dinyalakan kembali. Bank buatan Anda sendiri yang tidak ada di daftar ini tidak berubah.', 'apeiron-kit' ); ?></p>
				<?php endif; ?>
			</div>
		</section>
		<?php
		$this->render_config_payload(
			'wds-bank',
			[
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( WdsBankHandler::NONCE_ACTION ),
				'i18n'    => [
					'dirty'  => __( 'Belum disimpan.', 'apeiron-kit' ),
					'saving' => __( 'Menyimpan...', 'apeiron-kit' ),
					'failed' => __( 'Gagal menyimpan. Coba lagi.', 'apeiron-kit' ),
				],
			]
		);
	}
}
