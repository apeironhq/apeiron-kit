<?php

declare( strict_types=1 );

namespace ApeironKit\Elementor\Widgets\DetailAcara\Concerns;

use Elementor\Controls_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait RegistersContentControls {

	private function register_content_controls(): void {
		$this->register_event_controls();
		$this->register_display_controls();
		$this->register_label_controls();
	}

	private function register_event_controls(): void {
		$this->start_controls_section(
			'section_events',
			[ 'label' => __( 'Detail Acara', 'apeiron-kit' ) ]
		);

		$this->add_control(
			'title',
			[
				'label'       => __( 'Judul', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Rangkaian Acara', 'apeiron-kit' ),
				'label_block' => true,
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'title_tag',
			[
				'label'   => __( 'Tag HTML Judul', 'apeiron-kit' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => [ 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'p' => 'p' ],
			]
		);

		$this->add_control(
			'subtitle',
			[
				'label'   => __( 'Teks Pembuka', 'apeiron-kit' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 3,
				'default' => __( 'Merupakan suatu kehormatan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir.', 'apeiron-kit' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'event_name',
			[
				'label'       => __( 'Nama Acara', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Akad Nikah', 'apeiron-kit' ),
				'label_block' => true,
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'event_icon',
			[
				'label'       => __( 'Ikon', 'apeiron-kit' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			]
		);

		$repeater->add_control(
			'event_date',
			[
				'label'          => __( 'Tanggal & Jam Mulai', 'apeiron-kit' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => [ 'enableTime' => true, 'time_24hr' => true ],
				'label_block'    => true,
				'dynamic'        => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'until_done',
			[
				'label'        => __( 'Sampai Selesai', 'apeiron-kit' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Ya', 'apeiron-kit' ),
				'label_off'    => __( 'Tidak', 'apeiron-kit' ),
				'return_value' => 'yes',
				'default'      => '',
			]
		);

		$repeater->add_control(
			'end_time',
			[
				'label'       => __( 'Jam Selesai', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '10:00',
				'description' => __( 'Format 24 jam, misalnya 10:00. Kosongkan bila tidak ditentukan.', 'apeiron-kit' ),
				'condition'   => [ 'until_done!' => 'yes' ],
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'venue',
			[
				'label'       => __( 'Nama Tempat', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Masjid Agung Al-Ikhlas', 'apeiron-kit' ),
				'label_block' => true,
				'separator'   => 'before',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'address',
			[
				'label'   => __( 'Alamat', 'apeiron-kit' ),
				'type'    => Controls_Manager::TEXTAREA,
				'rows'    => 2,
				'default' => __( 'Jl. Merdeka No. 10, Bandung, Jawa Barat', 'apeiron-kit' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'maps_url',
			[
				'label'       => __( 'Link Google Maps', 'apeiron-kit' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://maps.app.goo.gl/…',
				'options'     => false,
				'description' => __( 'Opsional. Bila kosong, peta dan petunjuk arah memakai nama tempat dan alamat.', 'apeiron-kit' ),
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'note',
			[
				'label'       => __( 'Catatan', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Dress code: Sage & Krem', 'apeiron-kit' ),
				'label_block' => true,
				'separator'   => 'before',
				'dynamic'     => [ 'active' => true ],
			]
		);

		$this->add_control(
			'events',
			[
				'label'       => __( 'Daftar Acara', 'apeiron-kit' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ event_name }}}',
				'separator'   => 'before',
				'default'     => [
					[
						'event_name' => __( 'Akad Nikah', 'apeiron-kit' ),
						'event_date' => '2027-06-12 08:00',
						'end_time'   => '10:00',
						'venue'      => __( 'Masjid Agung Al-Ikhlas', 'apeiron-kit' ),
						'address'    => __( 'Jl. Merdeka No. 10, Bandung, Jawa Barat', 'apeiron-kit' ),
						'note'       => __( 'Mohon hadir 30 menit sebelum acara dimulai.', 'apeiron-kit' ),
					],
					[
						'event_name' => __( 'Resepsi', 'apeiron-kit' ),
						'event_date' => '2027-06-12 11:00',
						'until_done' => 'yes',
						'venue'      => __( 'Gedung Sate Ballroom', 'apeiron-kit' ),
						'address'    => __( 'Jl. Diponegoro No. 22, Bandung, Jawa Barat', 'apeiron-kit' ),
						'note'       => __( 'Dress code: Sage & Krem', 'apeiron-kit' ),
					],
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_display_controls(): void {
		$this->start_controls_section(
			'section_display',
			[ 'label' => __( 'Tampilan & Fitur', 'apeiron-kit' ) ]
		);

		$this->add_control(
			'layout',
			[
				'label'       => __( 'Tata Letak', 'apeiron-kit' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'tabs',
				'options'     => [
					'tabs'  => __( 'Tab Interaktif', 'apeiron-kit' ),
					'stack'    => __( 'Daftar Kartu', 'apeiron-kit' ),
					'banner'   => __( 'Kartu Kalender', 'apeiron-kit' ),
				],
				'description' => __( 'Tab Interaktif menampilkan satu acara sekaligus; geser kartu di HP untuk berpindah acara. Kartu Kalender menampilkan tiap acara seperti lembar kalender meja dengan nama dan tanggal di bagian atas.', 'apeiron-kit' ),
			]
		);

		$this->add_control(
			'timezone',
			[
				'label'   => __( 'Zona Waktu', 'apeiron-kit' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'WIB',
				'options' => [
					'WIB'  => __( 'WIB (UTC+7)', 'apeiron-kit' ),
					'WITA' => __( 'WITA (UTC+8)', 'apeiron-kit' ),
					'WIT'  => __( 'WIT (UTC+9)', 'apeiron-kit' ),
				],
			]
		);

		$this->add_control(
			'calendar_title',
			[
				'label'       => __( 'Judul di Kalender', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Pernikahan Kami', 'apeiron-kit' ),
				'label_block' => true,
				'description' => __( 'Ditambahkan setelah nama acara saat tamu menyimpan ke kalender, misalnya "Akad Nikah – Pernikahan Rina & Dimas".', 'apeiron-kit' ),
				'dynamic'     => [ 'active' => true ],
			]
		);

		$switches = [
			'show_status'      => [ __( 'Status Otomatis (H-, Hari Ini, Berlangsung)', 'apeiron-kit' ), 'before' ],
			'show_calendar'    => [ __( 'Tombol Simpan ke Kalender', 'apeiron-kit' ), '' ],
			'show_directions'  => [ __( 'Tombol Petunjuk Arah', 'apeiron-kit' ), '' ],
			'show_map'         => [ __( 'Tombol Lihat Peta', 'apeiron-kit' ), '' ],
			'show_copy'        => [ __( 'Tombol Salin Alamat', 'apeiron-kit' ), '' ],
			'reveal_animation' => [ __( 'Animasi Muncul saat Digulir', 'apeiron-kit' ), '' ],
			'count_animation'  => [ __( 'Animasi Hitung Tanggal', 'apeiron-kit' ), '' ],
		];
		foreach ( $switches as $name => [ $label, $separator ] ) {
			$args = [
				'label'        => $label,
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Ya', 'apeiron-kit' ),
				'label_off'    => __( 'Tidak', 'apeiron-kit' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			];
			if ( '' !== $separator ) {
				$args['separator'] = $separator;
			}
			if ( 'count_animation' === $name ) {
				$args['condition'] = [ 'layout' => 'banner' ];
			}
			$this->add_control( $name, $args );
		}

		$this->end_controls_section();
	}

	private function register_label_controls(): void {
		$this->start_controls_section(
			'section_labels',
			[ 'label' => __( 'Teks Tombol & Status', 'apeiron-kit' ) ]
		);

		$labels = [
			'label_calendar'   => [ __( 'Simpan ke Kalender', 'apeiron-kit' ), __( 'Simpan ke Kalender', 'apeiron-kit' ) ],
			'label_directions' => [ __( 'Petunjuk Arah', 'apeiron-kit' ), __( 'Petunjuk Arah', 'apeiron-kit' ) ],
			'label_map'        => [ __( 'Lihat Peta', 'apeiron-kit' ), __( 'Lihat Peta', 'apeiron-kit' ) ],
			'label_map_close'  => [ __( 'Tutup Peta', 'apeiron-kit' ), __( 'Tutup Peta', 'apeiron-kit' ) ],
			'label_copy'       => [ __( 'Salin Alamat', 'apeiron-kit' ), __( 'Salin Alamat', 'apeiron-kit' ) ],
			'label_copied'     => [ __( 'Pesan Setelah Disalin', 'apeiron-kit' ), __( 'Alamat disalin', 'apeiron-kit' ) ],
			'until_done_text'  => [ __( 'Teks "Sampai Selesai"', 'apeiron-kit' ), __( 'Selesai', 'apeiron-kit' ) ],
			'status_days'      => [ __( 'Status Hitung Hari (%d = jumlah hari)', 'apeiron-kit' ), __( 'H-%d', 'apeiron-kit' ) ],
			'status_tomorrow'  => [ __( 'Status Besok', 'apeiron-kit' ), __( 'Besok', 'apeiron-kit' ) ],
			'status_today'     => [ __( 'Status Hari Ini', 'apeiron-kit' ), __( 'Hari Ini', 'apeiron-kit' ) ],
			'status_live'      => [ __( 'Status Berlangsung', 'apeiron-kit' ), __( 'Sedang Berlangsung', 'apeiron-kit' ) ],
			'status_done'      => [ __( 'Status Selesai', 'apeiron-kit' ), __( 'Telah Berlangsung', 'apeiron-kit' ) ],
		];
		foreach ( $labels as $name => [ $label, $default ] ) {
			$this->add_control(
				$name,
				[
					'label'       => $label,
					'type'        => Controls_Manager::TEXT,
					'default'     => $default,
					'label_block' => true,
					'dynamic'     => [ 'active' => true ],
				]
			);
		}

		$this->end_controls_section();
	}
}
