<?php

declare( strict_types=1 );

namespace ApeironKit\Elementor\Widgets\KartuRekening\Concerns;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait RegistersStyleControls {

	private function register_style_controls(): void {
		// The first section opens together with the tab, so it holds only light controls. Colour pickers are slower, and
		// every typography control loads the whole font list: keep two of those at most per section.
		$this->start_kr_style( 'section_style_card', __( 'Kartu', 'apeiron-kit' ) );
		$this->add_kr_slider( 'card_width', __( 'Lebar Maksimal', 'apeiron-kit' ), '--kr-width', 240, 560 );
		$this->add_kr_slider( 'card_radius', __( 'Radius Sudut', 'apeiron-kit' ), '--kr-radius', 0, 40 );
		$this->add_kr_slider( 'card_padding', __( 'Jarak Dalam', 'apeiron-kit' ), '--kr-pad', 12, 40 );
		$this->add_kr_slider( 'card_gap', __( 'Jarak Antar Kartu', 'apeiron-kit' ), '--kr-gap', 0, 48, [
			'relation' => 'or',
			'terms'    => [
				[ 'name' => 'layout', 'operator' => '!==', 'value' => 'stack' ],
				[ 'name' => 'stack_action', 'value' => 'expand' ],
			],
		] );
		$this->end_controls_section();

		$this->start_kr_style( 'section_style_colors', __( 'Warna Kartu', 'apeiron-kit' ) );
		$this->add_kr_color( 'card_bg_start', __( 'Warna Gradasi Awal', 'apeiron-kit' ), '--kr-bg-start' );
		$this->add_kr_color( 'card_bg_end', __( 'Warna Gradasi Akhir', 'apeiron-kit' ), '--kr-bg-end' );
		$this->add_kr_color( 'card_text', __( 'Warna Teks', 'apeiron-kit' ), '--kr-text' );
		$this->add_kr_color( 'card_label', __( 'Warna Label', 'apeiron-kit' ), '--kr-label' );
		$this->add_kr_color( 'card_pattern', __( 'Warna Motif Garis', 'apeiron-kit' ), '--kr-pattern', [ 'show_pattern' => 'yes' ] );
		$this->add_kr_color( 'chip_color', __( 'Warna Chip', 'apeiron-kit' ), '--kr-chip', [ 'show_chip' => 'yes' ] );
		$this->end_controls_section();

		$this->start_kr_style( 'section_style_header', __( 'Judul', 'apeiron-kit' ) );
		$this->add_kr_typography( 'title_typography', __( 'Tipografi Judul', 'apeiron-kit' ), 'title' );
		$this->add_kr_color( 'title_color', __( 'Warna Judul', 'apeiron-kit' ), '--kr-title' );
		$this->add_kr_typography( 'subtitle_typography', __( 'Tipografi Teks Pembuka', 'apeiron-kit' ), 'subtitle' );
		$this->add_kr_color( 'subtitle_color', __( 'Warna Teks Pembuka', 'apeiron-kit' ), '--kr-subtitle' );
		$this->add_responsive_control(
			'header_align',
			[
				'label'     => __( 'Perataan', 'apeiron-kit' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => [
					'left'   => [ 'title' => __( 'Kiri', 'apeiron-kit' ), 'icon' => 'eicon-text-align-left' ],
					'center' => [ 'title' => __( 'Tengah', 'apeiron-kit' ), 'icon' => 'eicon-text-align-center' ],
					'right'  => [ 'title' => __( 'Kanan', 'apeiron-kit' ), 'icon' => 'eicon-text-align-right' ],
				],
				'selectors' => [ '{{WRAPPER}} .apeiron-kartu-rekening .apeiron-kartu-rekening__header' => 'text-align: {{VALUE}};' ],
			]
		);
		$this->add_kr_slider( 'header_gap', __( 'Jarak ke Kartu', 'apeiron-kit' ), '--kr-header-gap', 0, 96 );
		$this->end_controls_section();

		$this->start_kr_style( 'section_style_number', __( 'Isi Kartu', 'apeiron-kit' ) );
		$this->add_kr_typography( 'number_typography', __( 'Tipografi Nomor', 'apeiron-kit' ), 'number' );
		$this->add_kr_typography( 'name_typography', __( 'Tipografi Nama', 'apeiron-kit' ), 'name' );
		$this->end_controls_section();

		$this->start_kr_style( 'section_style_text', __( 'Label Kartu', 'apeiron-kit' ) );
		$this->add_kr_typography( 'card_title_typography', __( 'Tipografi Judul Kartu', 'apeiron-kit' ), 'card-title' );
		$this->add_kr_typography( 'label_typography', __( 'Tipografi Label', 'apeiron-kit' ), 'label' );
		$this->end_controls_section();

		$this->start_kr_style( 'section_style_logo', __( 'Logo', 'apeiron-kit' ) );
		$this->add_control(
			'logo_style',
			[
				'label'       => __( 'Gaya Logo', 'apeiron-kit' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'plain',
				'options'     => [
					'plain' => __( 'Tanpa Kotak', 'apeiron-kit' ),
					'glass' => __( 'Kaca', 'apeiron-kit' ),
					'solid' => __( 'Kotak Warna', 'apeiron-kit' ),
				],
				'description' => __( 'Warna logo menyesuaikan kartunya. Kotak Warna memakai warna asli logo.', 'apeiron-kit' ),
			]
		);
		$this->add_kr_color( 'logo_bg', __( 'Warna Latar', 'apeiron-kit' ), '--kr-logo-bg', [ 'logo_style' => 'solid' ] );
		$this->add_kr_slider( 'logo_radius', __( 'Radius Sudut', 'apeiron-kit' ), '--kr-logo-radius', 0, 20, [ 'logo_style!' => 'plain' ] );
		$this->end_controls_section();

		$this->start_kr_style( 'section_style_button', __( 'Tombol Salin', 'apeiron-kit' ) );
		$this->add_kr_icon( 'copy_icon', __( 'Ikon Salin', 'apeiron-kit' ) );
		$this->add_kr_icon( 'copied_icon', __( 'Ikon Tersalin', 'apeiron-kit' ) );
		$this->add_kr_typography( 'button_typography', __( 'Tipografi', 'apeiron-kit' ), 'copy' );
		$this->add_kr_color( 'button_bg', __( 'Warna Latar', 'apeiron-kit' ), '--kr-btn-bg' );
		$this->add_kr_color( 'button_text', __( 'Warna Teks', 'apeiron-kit' ), '--kr-btn-text' );
		$this->add_kr_color( 'button_done', __( 'Warna Setelah Disalin', 'apeiron-kit' ), '--kr-done' );
		$this->add_kr_slider( 'button_radius', __( 'Radius Sudut', 'apeiron-kit' ), '--kr-btn-radius', 0, 30 );
		$this->end_controls_section();

		$this->start_kr_style( 'section_style_confirm', __( 'Konfirmasi Transfer', 'apeiron-kit' ), [ 'show_confirm' => 'yes' ] );
		$this->add_kr_icon( 'confirm_icon', __( 'Ikon Tombol', 'apeiron-kit' ) );
		$this->add_kr_slider( 'confirm_icon_size', __( 'Ukuran Ikon', 'apeiron-kit' ), '--kr-confirm-icon', 10, 40 );
		$this->add_kr_typography( 'confirm_typography', __( 'Tipografi Tombol', 'apeiron-kit' ), 'confirm-button' );
		$this->add_kr_color( 'confirm_bg', __( 'Warna Latar', 'apeiron-kit' ), '--kr-confirm-bg' );
		$this->add_kr_color( 'confirm_text', __( 'Warna Teks', 'apeiron-kit' ), '--kr-confirm-text' );
		$this->add_kr_color( 'confirm_question_color', __( 'Warna Teks di Atas Tombol', 'apeiron-kit' ), '--kr-confirm-question' );
		$this->add_kr_slider( 'confirm_radius', __( 'Radius Sudut', 'apeiron-kit' ), '--kr-confirm-radius', 0, 30 );
		$this->end_controls_section();

		$this->start_kr_style( 'section_style_form', __( 'Form Konfirmasi', 'apeiron-kit' ), [ 'show_confirm' => 'yes' ] );
		$this->add_kr_color( 'form_bg', __( 'Warna Latar', 'apeiron-kit' ), '--kr-form-bg' );
		$this->add_kr_typography( 'form_title_typography', __( 'Tipografi Judul', 'apeiron-kit' ), 'sheet--confirm .apeiron-kartu-rekening__sheet-name' );
		$this->add_kr_typography( 'form_label_typography', __( 'Tipografi Label', 'apeiron-kit' ), 'field' );
		$this->add_kr_color( 'form_text', __( 'Warna Judul & Label', 'apeiron-kit' ), '--kr-form-text' );
		$this->add_kr_color( 'form_muted', __( 'Warna Keterangan', 'apeiron-kit' ), '--kr-form-muted' );
		$this->add_kr_color( 'form_send_bg', __( 'Latar Tombol Kirim', 'apeiron-kit' ), '--kr-send-bg' );
		$this->add_kr_color( 'form_send_text', __( 'Teks Tombol Kirim', 'apeiron-kit' ), '--kr-send-text' );
		$this->end_controls_section();

		$this->start_kr_style( 'section_style_field', __( 'Kolom Form Konfirmasi', 'apeiron-kit' ), [ 'show_confirm' => 'yes' ] );
		$this->add_kr_typography( 'field_typography', __( 'Tipografi Isian', 'apeiron-kit' ), 'input' );
		$this->add_kr_color( 'field_text', __( 'Warna Teks', 'apeiron-kit' ), '--kr-field-text' );
		$this->add_kr_color( 'field_bg', __( 'Warna Latar', 'apeiron-kit' ), '--kr-field-bg' );
		$this->add_kr_color( 'field_border', __( 'Warna Garis', 'apeiron-kit' ), '--kr-field-border' );
		$this->add_kr_color( 'field_active', __( 'Warna Terpilih', 'apeiron-kit' ), '--kr-form-active' );
		$this->add_kr_slider( 'field_height', __( 'Tinggi Kolom', 'apeiron-kit' ), '--kr-field-height', 36, 90 );
		$this->add_kr_slider( 'field_wish_height', __( 'Tinggi Kolom Ucapan', 'apeiron-kit' ), '--kr-wish-height', 46, 300, [ 'confirm_wish' => 'yes' ] );
		$this->add_kr_slider( 'field_account_height', __( 'Tinggi Pilihan Rekening', 'apeiron-kit' ), '--kr-account-height', 64, 160 );
		$this->add_kr_slider( 'field_line', __( 'Tebal Garis', 'apeiron-kit' ), '--kr-field-line', 0, 4 );
		$this->add_kr_slider( 'field_radius', __( 'Radius Sudut', 'apeiron-kit' ), '--kr-field-radius', 0, 30 );
		$this->end_controls_section();

		$this->start_kr_style( 'section_style_hint', __( 'Navigasi', 'apeiron-kit' ), [ 'layout!' => 'list' ] );
		$this->add_kr_color( 'hint_color', __( 'Warna', 'apeiron-kit' ), '--kr-hint' );
		$this->end_controls_section();
	}

	private function start_kr_style( string $name, string $label, array $condition = [] ): void {
		$args = [ 'label' => $label, 'tab' => Controls_Manager::TAB_STYLE ];
		if ( $condition ) {
			$args['condition'] = $condition;
		}
		$this->start_controls_section( $name, $args );
	}

	private function add_kr_icon( string $name, string $label ): void {
		$this->add_control(
			$name,
			[
				'label'       => $label,
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
				'description' => __( 'Kosongkan untuk memakai ikon bawaan.', 'apeiron-kit' ),
			]
		);
	}

	private function add_kr_typography( string $name, string $label, string $element ): void {
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => $name,
				'label'    => $label,
				'exclude'  => [ 'word_spacing', 'text_decoration', 'font_style' ],
				'selector' => '{{WRAPPER}} .apeiron-kartu-rekening .apeiron-kartu-rekening__' . $element,
			]
		);
	}

	private function add_kr_color( string $name, string $label, string $variable, array $condition = [] ): void {
		$args = [
			'label'     => $label,
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .apeiron-kartu-rekening' => $variable . ': {{VALUE}};' ],
		];
		if ( $condition ) {
			$args['condition'] = $condition;
		}
		$this->add_control( $name, $args );
	}

	private function add_kr_slider( string $name, string $label, string $variable, int $min, int $max, array $condition = [] ): void {
		$args = [
			'label'      => $label,
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => $min, 'max' => $max ] ],
			'selectors'  => [ '{{WRAPPER}} .apeiron-kartu-rekening' => $variable . ': {{SIZE}}{{UNIT}};' ],
		];
		if ( $condition ) {
			$args[ isset( $condition['terms'] ) ? 'conditions' : 'condition' ] = $condition;
		}
		$this->add_responsive_control( $name, $args );
	}
}
