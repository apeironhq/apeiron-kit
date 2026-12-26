<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var array  $settings */
/** @var array  $cards */
/** @var array  $labels */
/** @var bool   $show_chip */
/** @var bool   $is_stack */
/** @var bool   $expands */
/** @var string $layout */
/** @var string $theme */
/** @var string $hint */
/** @var string $qr_help */
/** @var bool   $has_qr */
/** @var string $title_tag */
/** @var string $render_attributes */
/** @var array|null $confirm */
$title    = trim( (string) ( $settings['title'] ?? '' ) );
$subtitle = trim( (string) ( $settings['subtitle'] ?? '' ) );
$icons    = [ 'copy' => $settings['copy_icon'] ?? [], 'done' => $settings['copied_icon'] ?? [] ];
?>
<div <?php echo $render_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes render attributes ?>>
	<?php if ( '' !== $title || '' !== $subtitle ) : ?>
		<div class="apeiron-kartu-rekening__header">
			<?php if ( '' !== $title ) : ?>
				<<?php echo esc_html( $title_tag ); ?> class="apeiron-kartu-rekening__title"><?php echo esc_html( $title ); ?></<?php echo esc_html( $title_tag ); ?>>
			<?php endif; ?>
			<?php if ( '' !== $subtitle ) : ?>
				<p class="apeiron-kartu-rekening__subtitle"><?php echo nl2br( esc_html( $subtitle ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped before nl2br ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="apeiron-kartu-rekening__cards">
		<?php foreach ( $cards as $i => $card ) : ?>
			<?php
			$style = '--kr-index:' . (int) $i . ';';
			if ( '' !== $card['color'] ) {
				$style .= '--kr-brand:' . $card['color'] . ';';
			}
			?>
			<article class="apeiron-kartu-rekening__card<?php echo $card['is_qr'] ? ' apeiron-kartu-rekening__card--qr' : ''; ?><?php echo '' !== $card['id'] ? ' elementor-repeater-item-' . esc_attr( $card['id'] ) : ''; ?>" style="<?php echo esc_attr( $style ); ?>">
				<div class="apeiron-kartu-rekening__head">
					<span class="apeiron-kartu-rekening__card-title"><?php echo esc_html( $card['title'] ); ?></span>
					<?php if ( '' !== $card['logo'] ) : ?>
						<span class="apeiron-kartu-rekening__logo"><img src="<?php echo esc_url( $card['logo'] ); ?>" alt="<?php echo esc_attr( $card['bank'] ); ?>"<?php if ( $card['size'] ) : ?> width="<?php echo (int) $card['size'][0]; ?>" height="<?php echo (int) $card['size'][1]; ?>" style="--kr-logo-w:<?php echo (int) $card['size'][0]; ?>px;--kr-logo-h:<?php echo (int) $card['size'][1]; ?>px"<?php endif; ?><?php echo 'slide' === $layout ? '' : ' loading="lazy"'; // Off-screen slides would load their logo only once swiped in. ?> decoding="async"></span>
					<?php elseif ( '' !== $card['bank'] ) : ?>
						<span class="apeiron-kartu-rekening__logo apeiron-kartu-rekening__logo--text"><?php echo esc_html( $card['bank'] ); ?></span>
					<?php endif; ?>
				</div>

				<?php if ( $card['is_qr'] ) : ?>
				<?php $qr_alt = trim( __( 'Kode QRIS', 'apeiron-kit' ) . ' ' . $card['owner'] ); ?>
				<div class="apeiron-kartu-rekening__body apeiron-kartu-rekening__body--qr">
					<?php if ( $card['qr'] ) : ?>
						<button type="button" class="apeiron-kartu-rekening__qr" aria-label="<?php echo esc_attr( $labels['view'] ); ?>" data-qr="<?php echo esc_url( $card['qr']['url'] ); ?>" data-owner="<?php echo esc_attr( $card['owner'] ); ?>"><img src="<?php echo esc_url( $card['qr']['thumb'] ); ?>" alt="<?php echo esc_attr( $qr_alt ); ?>"<?php echo 'slide' === $layout ? '' : ' loading="lazy"'; ?> decoding="async"></button>
					<?php else : ?>
						<span class="apeiron-kartu-rekening__qr apeiron-kartu-rekening__qr--empty"><?php esc_html_e( 'Unggah Gambar QR', 'apeiron-kit' ); ?></span>
					<?php endif; ?>
					<div class="apeiron-kartu-rekening__qr-info">
						<div class="apeiron-kartu-rekening__owner">
							<?php if ( '' !== $card['owner'] ) : ?>
								<div class="apeiron-kartu-rekening__label"><?php echo esc_html( $labels['owner'] ); ?></div>
								<div class="apeiron-kartu-rekening__name"><?php echo esc_html( $card['owner'] ); ?></div>
							<?php endif; ?>
						</div>
						<?php if ( $card['qr'] ) : ?>
							<button type="button" class="apeiron-kartu-rekening__copy apeiron-kartu-rekening__view">
								<span class="apeiron-kartu-rekening__icon apeiron-kartu-rekening__icon--line" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M4 8V5a1 1 0 0 1 1-1h3m8 0h3a1 1 0 0 1 1 1v3m0 8v3a1 1 0 0 1-1 1h-3m-8 0H5a1 1 0 0 1-1-1v-3M8 12h8"/></svg></span>
								<span class="apeiron-kartu-rekening__copy-text"><?php echo esc_html( $labels['view'] ); ?></span>
							</button>
							<button type="button" class="apeiron-kartu-rekening__copy apeiron-kartu-rekening__save">
								<span class="apeiron-kartu-rekening__icon apeiron-kartu-rekening__icon--line" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M12 4v11m-5-4.5 5 4.5 5-4.5M5 20h14"/></svg></span>
								<span class="apeiron-kartu-rekening__copy-text"><?php echo esc_html( $labels['save'] ); ?></span>
							</button>
						<?php endif; ?>
					</div>
				</div>
				<?php else : ?>
				<div class="apeiron-kartu-rekening__body">
					<div class="apeiron-kartu-rekening__main">
						<div>
							<div class="apeiron-kartu-rekening__label apeiron-kartu-rekening__label--number"><?php echo esc_html( $card['label'] ); ?></div>
							<div class="apeiron-kartu-rekening__number"><?php echo esc_html( $card['number'] ); ?></div>
						</div>
						<?php if ( $show_chip ) : ?>
							<svg class="apeiron-kartu-rekening__chip" viewBox="0 0 38 28" aria-hidden="true" focusable="false"><rect width="38" height="28" rx="6"/><path d="M0 10h12M0 18h12M26 10h12M26 18h12M12 0v28M26 0v28M12 14h14"/></svg>
						<?php endif; ?>
					</div>
					<div class="apeiron-kartu-rekening__foot">
						<div class="apeiron-kartu-rekening__owner">
							<?php if ( '' !== $card['owner'] ) : ?>
								<div class="apeiron-kartu-rekening__label"><?php echo esc_html( $labels['owner'] ); ?></div>
								<div class="apeiron-kartu-rekening__name"><?php echo esc_html( $card['owner'] ); ?></div>
							<?php endif; ?>
						</div>
						<button type="button" class="apeiron-kartu-rekening__copy" data-copy="<?php echo esc_attr( $card['copy'] ); ?>" aria-label="<?php echo esc_attr( trim( $labels['copy'] . ' ' . $card['label'] . ' ' . $card['bank'] ) ); ?>">
							<span class="apeiron-kartu-rekening__icon apeiron-kartu-rekening__icon--copy" aria-hidden="true">
								<?php if ( ! empty( $icons['copy']['value'] ) ) : ?>
									<?php \Elementor\Icons_Manager::render_icon( $icons['copy'], [ 'aria-hidden' => 'true' ] ); ?>
								<?php else : ?>
									<svg viewBox="0 0 24 24" focusable="false"><rect x="2.5" y="2.5" width="13.5" height="13.5" rx="3.5" opacity=".45"/><rect x="8" y="8" width="13.5" height="13.5" rx="3.5"/></svg>
								<?php endif; ?>
							</span>
							<span class="apeiron-kartu-rekening__icon apeiron-kartu-rekening__icon--done" aria-hidden="true">
								<?php if ( ! empty( $icons['done']['value'] ) ) : ?>
									<?php \Elementor\Icons_Manager::render_icon( $icons['done'], [ 'aria-hidden' => 'true' ] ); ?>
								<?php else : ?>
									<svg viewBox="0 0 24 24" focusable="false"><circle cx="12" cy="12" r="10"/><path class="apeiron-kartu-rekening__tick" d="m7.6 12.4 3 3 5.8-6.2"/></svg>
								<?php endif; ?>
							</span>
							<span class="apeiron-kartu-rekening__copy-text"><?php echo esc_html( $labels['copy'] ); ?></span>
						</button>
					</div>
				</div>
				<?php endif; ?>
				<span class="apeiron-kartu-rekening__edge" aria-hidden="true"></span>
			</article>
		<?php endforeach; ?>
	</div>

	<?php if ( $is_stack || ( 'slide' === $layout && count( $cards ) > 1 ) ) : ?>
		<div class="apeiron-kartu-rekening__dots"<?php echo $is_stack ? ' hidden' : ''; ?>>
			<?php foreach ( $cards as $i => $card ) : ?>
				<button type="button" class="apeiron-kartu-rekening__dot" aria-label="<?php echo esc_attr( trim( sprintf( /* translators: %d: card number */ __( 'Kartu %d', 'apeiron-kit' ), $i + 1 ) . ' ' . $card['bank'] ) ); ?>"<?php echo 0 === $i ? ' aria-current="true"' : ''; ?>></button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( $expands ) : ?>
		<button type="button" class="apeiron-kartu-rekening__toggle" aria-expanded="false" data-open="<?php echo esc_attr( $labels['open'] ); ?>" data-close="<?php echo esc_attr( $labels['close'] ); ?>" hidden><?php echo esc_html( $labels['open'] ); ?></button>
	<?php endif; ?>
	<?php if ( '' !== $hint ) : ?>
		<p class="apeiron-kartu-rekening__hint"><?php echo esc_html( $hint ); ?></p>
	<?php endif; ?>
	<?php if ( $confirm ) : ?>
		<?php $question = trim( (string) ( $settings['confirm_question'] ?? '' ) ); ?>
		<div class="apeiron-kartu-rekening__confirm" data-confirm="<?php echo esc_attr( (string) wp_json_encode( $confirm ) ); ?>">
			<?php if ( '' !== $question ) : ?>
				<p class="apeiron-kartu-rekening__confirm-question"><?php echo esc_html( $question ); ?></p>
			<?php endif; ?>
			<button type="button" class="apeiron-kartu-rekening__confirm-button">
				<span class="apeiron-kartu-rekening__icon" aria-hidden="true">
					<?php if ( ! empty( $settings['confirm_icon']['value'] ) ) : ?>
						<?php \Elementor\Icons_Manager::render_icon( $settings['confirm_icon'], [ 'aria-hidden' => 'true' ] ); ?>
					<?php else : ?>
						<?php echo $this->whatsapp_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG ?>
					<?php endif; ?>
				</span>
				<span><?php echo esc_html( $confirm['title'] ); ?></span>
			</button>
			<?php if ( '' === $confirm['phone'] ) : ?>
				<p class="apeiron-kartu-rekening__confirm-question"><?php esc_html_e( 'Isi Nomor WhatsApp agar tombol ini tampil ke tamu.', 'apeiron-kit' ); ?></p>
			<?php endif; ?>
		</div>
		<?php require __DIR__ . '/konfirmasi-transfer.php'; ?>
	<?php endif; ?>
	<?php if ( $has_qr ) : ?>
		<dialog class="apeiron-kartu-rekening__sheet" aria-label="<?php esc_attr_e( 'Kode QRIS', 'apeiron-kit' ); ?>">
			<div class="apeiron-kartu-rekening__sheet-top">
				<img src="<?php echo esc_url( APEIRON_KIT_URL . 'assets/img/bank/qris.svg' ); ?>" alt="QRIS" width="70" height="26" loading="lazy">
				<button type="button" class="apeiron-kartu-rekening__close" aria-label="<?php esc_attr_e( 'Tutup', 'apeiron-kit' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
			</div>
			<img class="apeiron-kartu-rekening__sheet-qr" alt="<?php esc_attr_e( 'Kode QRIS', 'apeiron-kit' ); ?>">
			<p class="apeiron-kartu-rekening__sheet-name"></p>
			<button type="button" class="apeiron-kartu-rekening__sheet-save">
				<span class="apeiron-kartu-rekening__icon apeiron-kartu-rekening__icon--line" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M12 4v11m-5-4.5 5 4.5 5-4.5M5 20h14"/></svg></span>
				<span class="apeiron-kartu-rekening__copy-text"><?php echo esc_html( $labels['save'] ); ?></span>
			</button>
			<?php if ( '' !== $qr_help ) : ?>
				<p class="apeiron-kartu-rekening__sheet-help"><?php echo esc_html( $qr_help ); ?></p>
			<?php endif; ?>
		</dialog>
	<?php endif; ?>
	<div class="apeiron-kartu-rekening__status" role="status" aria-live="polite"></div>
</div>
