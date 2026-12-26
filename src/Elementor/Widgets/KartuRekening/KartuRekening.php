<?php

declare( strict_types=1 );

namespace ApeironKit\Elementor\Widgets\KartuRekening;

use ApeironKit\Elementor\Widgets\BaseWidget;
use ApeironKit\Elementor\Widgets\KartuRekening\Concerns\RegistersContentControls;
use ApeironKit\Elementor\Widgets\KartuRekening\Concerns\RegistersStyleControls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bank accounts and e-wallets as payment cards: automatic logos, one-tap copy and three layouts.
 */
class KartuRekening extends BaseWidget {

	use RegistersContentControls;
	use RegistersStyleControls;

	private const LAYOUTS    = [ 'stack', 'list', 'slide' ];
	private const THEMES     = [ 'brand', 'dark', 'light', 'custom' ];
	private const LOGO_STYLES = [ 'plain', 'glass', 'solid' ];
	/** Logo file that stays readable directly on the card, per card theme. */
	private const THEME_LOGOS = [ 'dark' => 'logo_dark', 'light' => 'logo', 'brand' => 'logo_white', 'custom' => 'logo_white' ];
	private const TITLE_TAGS = [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ];

	public function get_name() {
		return 'apeiron-kartu-rekening';
	}

	public function get_title() {
		return __( 'Kartu Rekening', 'apeiron-kit' );
	}

	public function get_icon() {
		return 'apeiron-icon-bank-card';
	}

	public function get_keywords() {
		return [ 'rekening', 'bank', 'kartu', 'amplop', 'hadiah', 'gift', 'dana', 'gopay', 'ovo', 'shopeepay', 'qris', 'salin', 'undangan', 'apeiron' ];
	}

	public function get_style_depends() {
		$styles   = parent::get_style_depends();
		$styles[] = 'apeiron-kit-kartu-rekening';

		return $styles;
	}

	public function get_script_depends() {
		$scripts   = parent::get_script_depends();
		$scripts[] = 'apeiron-kit-kartu-rekening-js';

		return $scripts;
	}

	protected function register_widget_controls() {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render_widget() {
		$settings = (array) $this->get_settings_for_display();
		$theme    = $this->choice( $settings['theme'] ?? '', self::THEMES, 'brand' );
		$logo     = $this->choice( $settings['logo_style'] ?? '', self::LOGO_STYLES, 'plain' );
		$cards    = $this->collect_cards( $settings, 'solid' === $logo ? 'logo' : self::THEME_LOGOS[ $theme ] );

		if ( empty( $cards ) ) {
			return;
		}

		$layout    = $this->choice( $settings['layout'] ?? '', self::LAYOUTS, 'stack' );
		$title_tag = $this->choice( $settings['title_tag'] ?? '', self::TITLE_TAGS, 'h2' );
		$uid       = 'apeiron-kartu-rekening-' . $this->get_id();
		$show_chip = 'yes' === ( $settings['show_chip'] ?? 'yes' );
		$labels    = [
			'copy'   => $this->text( $settings, 'label_copy', __( 'Salin', 'apeiron-kit' ) ),
			'copied' => $this->text( $settings, 'label_copied', __( 'Tersalin', 'apeiron-kit' ) ),
			'owner'  => $this->text( $settings, 'label_owner', __( 'Atas Nama', 'apeiron-kit' ) ),
			'open'   => $this->text( $settings, 'label_expand', __( 'Lihat semua rekening', 'apeiron-kit' ) ),
			'close'  => $this->text( $settings, 'label_collapse', __( 'Tutup', 'apeiron-kit' ) ),
			'view'   => $this->text( $settings, 'label_view', __( 'Lihat QR', 'apeiron-kit' ) ),
			'save'   => $this->text( $settings, 'label_save', __( 'Simpan QR', 'apeiron-kit' ) ),
		];
		$is_stack  = 'stack' === $layout && count( $cards ) > 1;
		$expands   = $is_stack && 'expand' === ( $settings['stack_action'] ?? 'next' );
		$hint      = $is_stack && ! $expands ? trim( (string) ( $settings['stack_hint'] ?? '' ) ) : '';

		$qr_help   = trim( (string) ( $settings['qr_help'] ?? '' ) );
		$has_qr    = (bool) array_filter( array_column( $cards, 'qr' ) );
		$confirm   = $this->confirm_data( $settings, $cards );

		$this->add_render_attribute(
			'kartu_rekening',
			[
				'class'                       => [
					'apeiron-kartu-rekening',
					'apeiron-kartu-rekening--' . $layout,
					// Custom is the brand look with one colour for every card.
					'apeiron-kartu-rekening--' . ( 'custom' === $theme ? 'brand' : $theme ),
					'apeiron-kartu-rekening--logo-' . $logo,
					'yes' === ( $settings['show_pattern'] ?? 'yes' ) ? 'has-pattern' : '',
				],
				'id'                          => $uid,
				'data-apeiron-kartu-rekening' => $layout,
				'data-reveal'                 => 'yes' === ( $settings['reveal_animation'] ?? 'yes' ) && ! $this->is_elementor_editor_preview() ? 'yes' : 'no',
				'data-shine'                  => 'yes' === ( $settings['shine_effect'] ?? 'yes' ) ? 'yes' : 'no',
				'data-label-copied'           => $labels['copied'],
				'data-label-saved'            => __( 'Tersimpan', 'apeiron-kit' ),
				'data-label-failed'           => __( 'Gagal menyalin. Tekan lama nomornya untuk menyalin.', 'apeiron-kit' ),
			]
		);

		$render_attributes = $this->get_render_attribute_string( 'kartu_rekening' );

		require __DIR__ . '/Partials/kartu-rekening.php';
	}

	/**
	 * Draw the cards in the browser while editing, so every control shows at once instead of after a server round trip.
	 * Without a license or while disabled nothing is printed, and Elementor falls back to render() with its gates.
	 */
	protected function content_template() {
		if ( $this->is_widget_disabled() || ! $this->is_license_valid() ) {
			return;
		}

		$data = BankCatalog::editor_data() + [
			'themeLogos' => [ 'dark' => 'dark/', 'light' => '', 'brand' => 'white/', 'custom' => 'white/' ],
			'layouts'    => self::LAYOUTS,
			'logoStyles' => self::LOGO_STYLES,
			'titleTags'  => self::TITLE_TAGS,
			'text'       => [
				'label_copy'     => __( 'Salin', 'apeiron-kit' ),
				'label_copied'   => __( 'Tersalin', 'apeiron-kit' ),
				'label_owner'    => __( 'Atas Nama', 'apeiron-kit' ),
				'label_expand'   => __( 'Lihat semua rekening', 'apeiron-kit' ),
				'label_collapse' => __( 'Tutup', 'apeiron-kit' ),
				'label_view'     => __( 'Lihat QR', 'apeiron-kit' ),
				'label_save'     => __( 'Simpan QR', 'apeiron-kit' ),
				'label_account'  => __( 'Nomor Rekening', 'apeiron-kit' ),
				'label_wallet'   => __( 'Nomor HP', 'apeiron-kit' ),
				'confirm_button'  => __( 'Konfirmasi Transfer', 'apeiron-kit' ),
				'confirm_message' => $this->default_confirm_message(),
				'confirm_texts'   => $this->confirm_texts( [] ),
				/* translators: %d: card number */
				'card'           => __( 'Kartu %d', 'apeiron-kit' ),
				'qris'           => __( 'Kode QRIS', 'apeiron-kit' ),
			],
		];

		require __DIR__ . '/Partials/kartu-rekening-editor.php';
	}

	/**
	 * Rows without a number (or a QR image, for QRIS) are skipped, so a template can hold spare rows filled by Dynamic Tags.
	 *
	 * @param string $logo_file BankCatalog key of the logo version to use.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function collect_cards( array $settings, string $logo_file ): array {
		$rows          = is_array( $settings['accounts'] ?? null ) ? $settings['accounts'] : [];
		$group_digits  = 'yes' === ( $settings['group_digits'] ?? 'yes' );
		$label_account = $this->text( $settings, 'label_account', __( 'Nomor Rekening', 'apeiron-kit' ) );
		$label_wallet  = $this->text( $settings, 'label_wallet', __( 'Nomor HP', 'apeiron-kit' ) );
		$cards         = [];

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			// A tag that finds nothing must not fall back to the chosen bank: guests would transfer to the wrong one.
			$has_tag = ! empty( $row['__dynamic__']['bank_dynamic'] );
			$dynamic = $this->plain( $row['bank_dynamic'] ?? '' );
			$slug    = '' !== $dynamic || $has_tag ? BankCatalog::find( $dynamic ) : (string) ( $row['bank'] ?? '' );
			$bank    = BankCatalog::get( $slug );
			$is_qr   = $bank && $bank['qr'];
			$qr      = $is_qr ? $this->qr_image( $row['qr_image'] ?? null ) : null;
			$number  = $is_qr ? '' : $this->plain( $row['number'] ?? '' );
			// The editor keeps a QRIS card without an image, so there is something to see before the upload.
			if ( $is_qr ? ! $qr && ! $this->is_elementor_editor_preview() : '' === $number ) {
				continue;
			}

			// Separators are only for reading; banking apps want bare digits.
			$copy = preg_match( '/^\+?[\d\s.\-]+$/', $number ) ? (string) preg_replace( '/[\s.\-]/', '', $number ) : $number;
			if ( $group_digits && ctype_digit( $copy ) ) {
				$number = trim( chunk_split( $copy, 4, ' ' ) );
			}

			$name   = $bank ? $bank['name'] : ( '' !== $dynamic ? $dynamic : $this->plain( $row['bank_name'] ?? '' ) );
			$upload = is_array( $row['logo'] ?? null ) ? trim( (string) ( $row['logo']['url'] ?? '' ) ) : '';
			if ( ! $bank && BankCatalog::is_url( $dynamic ) ) {
				$name   = BankCatalog::file_label( $dynamic );
				$upload = '' !== $upload ? $upload : $dynamic;
			}

			$cards[] = [
				'id'     => sanitize_html_class( (string) ( $row['_id'] ?? '' ) ),
				'title'  => $this->plain( $row['card_title'] ?? '' ),
				'bank'   => $name,
				'logo'   => '' !== $upload ? $upload : ( $bank ? $bank[ $logo_file ] : '' ),
				'size'   => '' === $upload && $bank ? BankCatalog::logo_size( $bank['ratio'] ) : null,
				'plain'  => $bank ? $bank['logo'] : '',
				'color'  => $bank ? $bank['color'] : '',
				'label'  => $bank && $bank['wallet'] ? $label_wallet : $label_account,
				'number' => $number,
				'copy'   => $copy,
				'owner'  => $this->plain( $row['owner'] ?? '' ),
				'is_qr'  => $is_qr,
				'qr'     => $qr,
			];
		}

		return $cards;
	}

	/**
	 * Without a usable WhatsApp number guests get no button; the editor keeps it, with a note about the missing number.
	 *
	 * @return array<string,mixed>|null Read by kartu-rekening.js from data-confirm.
	 */
	private function confirm_data( array $settings, array $cards ): ?array {
		if ( 'yes' !== ( $settings['show_confirm'] ?? '' ) ) {
			return null;
		}

		// Also takes a wa.me link; 0812 and 812 become 62812, a number with another +country code stays as it is.
		$phone = (string) preg_replace( '/\?.*$|[^\d+]/s', '', $this->plain( $settings['confirm_phone'] ?? '' ) );
		$phone = (string) preg_replace( '/^(?:\+?62)?0+|^(?=8)/', '62', $phone );
		$phone = preg_match( '/^\+?(\d{9,15})$/', $phone, $match ) ? $match[1] : '';
		if ( '' === $phone && ! $this->is_elementor_editor_preview() ) {
			return null;
		}

		return [
			'phone'    => $phone,
			'title'    => $this->text( $settings, 'confirm_button', __( 'Konfirmasi Transfer', 'apeiron-kit' ) ),
			'message'  => $this->text( $settings, 'confirm_message', $this->default_confirm_message() ),
			'texts'    => $this->confirm_texts( $settings ),
			'nominal'  => 'yes' === ( $settings['confirm_amount'] ?? '' ),
			'ucapan'   => 'yes' === ( $settings['confirm_wish'] ?? '' ),
			'accounts' => array_map( static fn( array $card ): array => [ $card['bank'], $card['owner'], $card['plain'] ], $cards ),
		];
	}

	/**
	 * Texts inside the form, each a control named confirm_text_{key}. The last two may be emptied to hide them.
	 *
	 * @return array<string,string>
	 */
	private function confirm_texts( array $settings ): array {
		$texts = [
			'name'     => __( 'Nama', 'apeiron-kit' ),
			'account'  => __( 'Ditransfer ke', 'apeiron-kit' ),
			'amount'   => __( 'Nominal', 'apeiron-kit' ),
			'wish'     => __( 'Ucapan', 'apeiron-kit' ),
			'send'     => __( 'Kirim lewat WhatsApp', 'apeiron-kit' ),
			'optional' => __( '(boleh dikosongkan)', 'apeiron-kit' ),
			'note'     => __( 'Foto bukti transfer bisa Anda lampirkan di WhatsApp.', 'apeiron-kit' ),
		];
		foreach ( $texts as $key => $default ) {
			$value = $settings[ 'confirm_text_' . $key ] ?? null;
			if ( is_string( $value ) && ( '' !== trim( $value ) || in_array( $key, [ 'optional', 'note' ], true ) ) ) {
				$texts[ $key ] = trim( $value );
			}
		}

		return $texts;
	}

	private function whatsapp_icon(): string {
		return '<svg viewBox="0 0 24 24" focusable="false"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>';
	}

	private function default_confirm_message(): string {
		return __( "Halo, saya [nama] sudah transfer ke [rekening].\nNominal: [nominal]\nUcapan: [ucapan]", 'apeiron-kit' );
	}

	/**
	 * @param mixed $media Value of a MEDIA control.
	 *
	 * @return array{url:string,thumb:string}|null The original for scanning and saving, a lighter copy for the card.
	 */
	private function qr_image( $media ): ?array {
		$url = is_array( $media ) ? trim( (string) ( $media['url'] ?? '' ) ) : '';
		if ( '' === $url ) {
			return null;
		}
		$id    = absint( $media['id'] ?? 0 );
		$thumb = $id ? wp_get_attachment_image_url( $id, 'medium_large' ) : '';

		return [ 'url' => $url, 'thumb' => $thumb ? $thumb : $url ];
	}

	/** @param mixed $value */
	private function plain( $value ): string {
		return is_scalar( $value ) ? trim( html_entity_decode( wp_strip_all_tags( (string) $value ), ENT_QUOTES, 'UTF-8' ) ) : '';
	}

	private function text( array $settings, string $key, string $fallback ): string {
		$value = trim( (string) ( $settings[ $key ] ?? '' ) );

		return '' !== $value ? $value : $fallback;
	}

	private function choice( $value, array $allowed, string $fallback ): string {
		return is_string( $value ) && in_array( $value, $allowed, true ) ? $value : $fallback;
	}
}
