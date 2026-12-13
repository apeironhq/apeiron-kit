<?php

declare( strict_types=1 );

namespace ApeironKit\Elementor\Widgets\DetailAcara\Concerns;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait RegistersStyleControls {

	/** Typography fields an invitation never needs; leaving them out keeps the editor panel light. */
	private static $DA_TYPO_EXCLUDE_LIST = [ 'word_spacing', 'text_decoration', 'font_style' ];

	private function register_style_controls(): void {
		// Two classes deep so Style settings always beat the widget's own layout rules.
		$root = '{{WRAPPER}} .apeiron-detail-acara .apeiron-detail-acara';

		// Judul.
		$this->start_controls_section(
			'section_style_header',
			[ 'label' => __( 'Judul', 'apeiron-kit' ), 'tab' => Controls_Manager::TAB_STYLE ]
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[ 'name' => 'title_typography', 'exclude' => self::$DA_TYPO_EXCLUDE_LIST, 'label' => __( 'Tipografi Judul', 'apeiron-kit' ), 'selector' => $root . '__title' ]
		);
		$this->add_da_color( 'title_color', __( 'Warna Judul', 'apeiron-kit' ), '--da-title' );
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[ 'name' => 'subtitle_typography', 'exclude' => self::$DA_TYPO_EXCLUDE_LIST, 'label' => __( 'Tipografi Teks Pembuka', 'apeiron-kit' ), 'selector' => $root . '__subtitle' ]
		);
		$this->add_da_color( 'subtitle_color', __( 'Warna Teks Pembuka', 'apeiron-kit' ), '--da-subtitle' );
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
				'selectors' => [ $root . '__header' => 'text-align: {{VALUE}};' ],
			]
		);
		$this->add_da_slider( 'header_gap', __( 'Jarak ke Kartu', 'apeiron-kit' ), '--da-header-gap', 0, 96 );
		$this->end_controls_section();

		// Tab.
		$this->start_controls_section(
			'section_style_tabs',
			[ 'label' => __( 'Tab', 'apeiron-kit' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => [ 'layout' => 'tabs' ] ]
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[ 'name' => 'tab_typography', 'exclude' => self::$DA_TYPO_EXCLUDE_LIST, 'label' => __( 'Tipografi', 'apeiron-kit' ), 'selector' => $root . '__tab' ]
		);
		$this->add_da_color( 'tab_track', __( 'Warna Latar', 'apeiron-kit' ), '--da-tab-track' );
		$this->add_da_color( 'tab_text', __( 'Warna Teks', 'apeiron-kit' ), '--da-tab-text' );
		$this->add_da_color( 'tab_active_bg', __( 'Warna Latar Aktif', 'apeiron-kit' ), '--da-tab-active-bg' );
		$this->add_da_color( 'tab_active_text', __( 'Warna Teks Aktif', 'apeiron-kit' ), '--da-tab-active-text' );
		$this->add_da_color( 'dot_color', __( 'Warna Titik Geser', 'apeiron-kit' ), '--da-dot' );
		$this->add_da_color( 'dot_active_color', __( 'Warna Titik Geser Aktif', 'apeiron-kit' ), '--da-dot-active' );
		$this->end_controls_section();

		// Kartu.
		$this->start_controls_section(
			'section_style_card',
			[ 'label' => __( 'Kartu', 'apeiron-kit' ), 'tab' => Controls_Manager::TAB_STYLE ]
		);
		$this->add_da_color( 'card_bg', __( 'Warna Latar', 'apeiron-kit' ), '--da-card-bg' );
		$this->add_da_color( 'card_border', __( 'Warna Garis Tepi', 'apeiron-kit' ), '--da-card-border' );
		$this->add_da_slider( 'card_radius', __( 'Radius Sudut', 'apeiron-kit' ), '--da-radius', 0, 48 );
		$events = '{{WRAPPER}} .apeiron-detail-acara .apeiron-detail-acara__events';
		$this->add_responsive_control(
			'banner_pad',
			[
				'label'      => __( 'Jarak Dalam', 'apeiron-kit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 8, 'max' => 48 ] ],
				'selectors'  => [ $events => '--da-pad: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->add_responsive_control(
			'section_space',
			[
				'label'      => __( 'Jarak Antar Bagian', 'apeiron-kit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 4, 'max' => 40 ] ],
				'selectors'  => [ $events => '--da-space: {{SIZE}}{{UNIT}};' ],
			]
		);
		$this->add_da_slider( 'notch_size', __( 'Lekuk Tiket', 'apeiron-kit' ), '--da-notch', 0, 20, [ 'layout!' => 'banner' ] );
		$this->add_responsive_control(
			'card_gap',
			[
				'label'      => __( 'Jarak Antar Kartu', 'apeiron-kit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 0, 'max' => 64 ] ],
				'selectors'  => [
					'{{WRAPPER}} .apeiron-detail-acara' => '--da-gap: {{SIZE}}{{UNIT}};',
					// Kartu Kalender sets its own gap per width; this overrides all of them.
					'{{WRAPPER}} .apeiron-detail-acara--banner .apeiron-detail-acara__events' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);
		$this->end_controls_section();

		// Potongan tanggal.
		$this->start_controls_section(
			'section_style_stub',
			[ 'label' => __( 'Tanggal', 'apeiron-kit' ), 'tab' => Controls_Manager::TAB_STYLE ]
		);
		$this->add_da_color( 'stub_bg', __( 'Warna Latar', 'apeiron-kit' ), '--da-stub-bg', [ 'layout!' => 'banner' ] );
		$this->add_da_color( 'stub_text', __( 'Warna Teks', 'apeiron-kit' ), '--da-stub-text', [ 'layout!' => 'banner' ] );
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[ 'name' => 'day_typography', 'exclude' => self::$DA_TYPO_EXCLUDE_LIST, 'label' => __( 'Tipografi Angka', 'apeiron-kit' ), 'selector' => $root . '__day' ]
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'date_label_typography',
				'exclude'  => self::$DA_TYPO_EXCLUDE_LIST,
				'label'    => __( 'Tipografi Hari & Bulan', 'apeiron-kit' ),
				'selector' => $root . '__weekday, ' . $root . '__month, ' . $root . '__year',
			]
		);
		$this->end_controls_section();

		// Isi.
		$this->start_controls_section(
			'section_style_body',
			[ 'label' => __( 'Isi', 'apeiron-kit' ), 'tab' => Controls_Manager::TAB_STYLE ]
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[ 'name' => 'name_typography', 'exclude' => self::$DA_TYPO_EXCLUDE_LIST, 'label' => __( 'Tipografi Nama', 'apeiron-kit' ), 'selector' => $root . '__name' ]
		);
		$this->add_da_color( 'name_color', __( 'Warna Nama', 'apeiron-kit' ), '--da-name' );
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[ 'name' => 'meta_typography', 'exclude' => self::$DA_TYPO_EXCLUDE_LIST, 'label' => __( 'Tipografi Detail', 'apeiron-kit' ), 'selector' => $root . '__meta' ]
		);
		$this->add_da_color( 'text_color', __( 'Warna Teks', 'apeiron-kit' ), '--da-text' );
		$this->add_da_color( 'muted_color', __( 'Warna Teks Sekunder', 'apeiron-kit' ), '--da-muted' );
		$this->add_da_color( 'accent_color', __( 'Warna Ikon & Aksen', 'apeiron-kit' ), '--da-accent' );
		$this->add_da_color( 'icon_bg', __( 'Warna Latar Ikon', 'apeiron-kit' ), '--da-icon-bg' );
		$this->add_responsive_control(
			'map_height',
			[
				'label'      => __( 'Tinggi Peta', 'apeiron-kit' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [ 'px' => [ 'min' => 160, 'max' => 600 ] ],
				'selectors'  => [ $root . '__map iframe' => 'height: {{SIZE}}{{UNIT}};' ],
				'separator'  => 'before',
			]
		);
		$this->end_controls_section();

		// Tombol.
		$this->start_controls_section(
			'section_style_buttons',
			[ 'label' => __( 'Tombol', 'apeiron-kit' ), 'tab' => Controls_Manager::TAB_STYLE ]
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[ 'name' => 'button_typography', 'exclude' => self::$DA_TYPO_EXCLUDE_LIST, 'label' => __( 'Tipografi', 'apeiron-kit' ), 'selector' => $root . '__btn' ]
		);
		$this->add_da_slider( 'button_radius', __( 'Radius Sudut', 'apeiron-kit' ), '--da-btn-radius', 0, 40 );
		$this->add_da_heading( 'heading_button_primary', __( 'Tombol Utama', 'apeiron-kit' ) );
		$this->add_da_color( 'button_bg', __( 'Warna Latar', 'apeiron-kit' ), '--da-btn-bg' );
		$this->add_da_color( 'button_bg_hover', __( 'Warna Latar (Hover)', 'apeiron-kit' ), '--da-btn-bg-hover' );
		$this->add_da_color( 'button_text', __( 'Warna Teks', 'apeiron-kit' ), '--da-btn-text' );
		$this->add_da_heading( 'heading_button_soft', __( 'Tombol Lain', 'apeiron-kit' ) );
		$this->add_da_color( 'button_soft_bg', __( 'Warna Latar', 'apeiron-kit' ), '--da-btn-soft-bg' );
		$this->add_da_color( 'button_soft_bg_hover', __( 'Warna Latar (Hover)', 'apeiron-kit' ), '--da-btn-soft-bg-hover' );
		$this->add_da_color( 'button_soft_text', __( 'Warna Teks', 'apeiron-kit' ), '--da-btn-soft-text' );
		$this->add_da_color( 'button_border', __( 'Warna Garis', 'apeiron-kit' ), '--da-btn-border' );
		$this->add_da_heading( 'heading_toast', __( 'Notifikasi Alamat Disalin', 'apeiron-kit' ) );
		$this->add_da_color( 'toast_bg', __( 'Warna Latar', 'apeiron-kit' ), '--da-toast-bg' );
		$this->add_da_color( 'toast_text', __( 'Warna Teks', 'apeiron-kit' ), '--da-toast-text' );
		$this->end_controls_section();

		// Kartu Kalender.
		$this->start_controls_section(
			'section_style_banner',
			[ 'label' => __( 'Kartu Kalender', 'apeiron-kit' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => [ 'layout' => 'banner' ] ]
		);
		$this->add_da_color( 'banner_bg', __( 'Warna Strip', 'apeiron-kit' ), '--da-banner-bg' );
		$this->add_da_color( 'banner_text', __( 'Warna Teks Strip', 'apeiron-kit' ), '--da-banner-text' );
		$this->add_da_color( 'banner_day', __( 'Warna Angka Tanggal', 'apeiron-kit' ), '--da-banner-day' );
		$this->add_da_color( 'banner_ring', __( 'Warna Cincin', 'apeiron-kit' ), '--da-ring' );
		$this->add_da_color( 'banner_hole', __( 'Warna Lubang', 'apeiron-kit' ), '--da-hole' );
		$this->end_controls_section();

		// Status.
		$this->start_controls_section(
			'section_style_status',
			[ 'label' => __( 'Status', 'apeiron-kit' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => [ 'show_status' => 'yes' ] ]
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[ 'name' => 'status_typography', 'exclude' => self::$DA_TYPO_EXCLUDE_LIST, 'label' => __( 'Tipografi', 'apeiron-kit' ), 'selector' => $root . '__status' ]
		);
		$this->add_da_color( 'status_text', __( 'Warna Akan Datang', 'apeiron-kit' ), '--da-status-text' );
		$this->add_da_color( 'status_live_color', __( 'Warna Berlangsung', 'apeiron-kit' ), '--da-live' );
		$this->add_da_color( 'status_done_color', __( 'Warna Selesai', 'apeiron-kit' ), '--da-done' );
		$this->end_controls_section();
	}

	private function add_da_color( string $name, string $label, string $variable, array $condition = [] ): void {
		$args = [
			'label'     => $label,
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .apeiron-detail-acara' => $variable . ': {{VALUE}};' ],
		];
		if ( $condition ) {
			$args['condition'] = $condition;
		}
		$this->add_control( $name, $args );
	}

	private function add_da_slider( string $name, string $label, string $variable, int $min, int $max, array $condition = [] ): void {
		$args = [
			'label'      => $label,
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => $min, 'max' => $max ] ],
			'selectors'  => [ '{{WRAPPER}} .apeiron-detail-acara' => $variable . ': {{SIZE}}{{UNIT}};' ],
		];
		if ( $condition ) {
			$args['condition'] = $condition;
		}
		$this->add_responsive_control( $name, $args );
	}

	private function add_da_heading( string $name, string $label ): void {
		$this->add_control( $name, [ 'label' => $label, 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] );
	}
}
