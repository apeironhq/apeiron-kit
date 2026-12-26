<?php

declare( strict_types=1 );

namespace ApeironKit\Elementor\Widgets\KartuRekening\Concerns;

use ApeironKit\Elementor\Widgets\KartuRekening\BankCatalog;
use Elementor\Controls_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Control IDs are persisted Elementor data. */
trait RegistersContentControls {

	private function register_content_controls(): void {
		$this->register_account_controls();
		$this->register_header_controls();
		$this->register_display_controls();
		$this->register_confirm_controls();
		$this->register_label_controls();
	}

	private function register_account_controls(): void {
		$this->start_controls_section(
			'section_accounts',
			[ 'label' => __( 'Rekening', 'apeiron-kit' ) ]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'bank',
			[
				'label'          => __( 'Bank / Dompet Digital', 'apeiron-kit' ),
				'type'           => Controls_Manager::SELECT2,
				'default'        => 'bca',
				'options'        => BankCatalog::control_options(),
				'select2options' => [ 'allowClear' => false ],
				'label_block'    => true,
				'description'    => __( 'Ketik nama atau kode bank untuk mencari. Logo dan warna muncul otomatis.', 'apeiron-kit' ),
			]
		);

		$repeater->add_control(
			'bank_name',
			[
				'label'       => __( 'Nama Bank', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'condition'   => [ 'bank' => 'custom' ],
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'number',
			[
				'label'       => __( 'Nomor Rekening / HP', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '1234567890',
				'label_block' => true,
				'description' => __( 'Kartu tidak ditampilkan bila nomor kosong.', 'apeiron-kit' ),
				'dynamic'     => [ 'active' => true ],
				'conditions'  => $this->bank_condition( '!==' ),
			]
		);

		$repeater->add_control(
			'qr_image',
			[
				'label'       => __( 'Gambar QR', 'apeiron-kit' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'Unggah gambar QRIS Anda, dipotong pas di kotak QR-nya. Kartu tidak ditampilkan ke tamu bila kosong.', 'apeiron-kit' ),
				'dynamic'     => [ 'active' => true ],
				'conditions'  => $this->bank_condition( '===' ),
			]
		);

		$repeater->add_control(
			'owner',
			[
				'label'       => __( 'Nama Pemilik', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Nama Pemilik', 'apeiron-kit' ),
				'label_block' => true,
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'card_title',
			[
				'label'       => __( 'Judul Kartu', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Gift Card', 'apeiron-kit' ),
				'label_block' => true,
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'bank_dynamic',
			[
				'label'       => __( 'Bank dari Dynamic Tag', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'separator'   => 'before',
				'description' => __( 'Opsional. Bila terisi, menggantikan pilihan bank di atas. Bisa memakai nilai atau label Glossaries, nama bank, atau kode bank, misalnya: bca, Bank Mandiri, 014.', 'apeiron-kit' ),
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'logo',
			[
				'label'       => __( 'Logo Custom', 'apeiron-kit' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'Opsional. Menggantikan logo otomatis.', 'apeiron-kit' ),
				'dynamic'     => [ 'active' => true ],
			]
		);

		$repeater->add_control(
			'card_color',
			[
				'label'       => __( 'Warna Custom', 'apeiron-kit' ),
				'type'        => Controls_Manager::COLOR,
				'description' => __( 'Opsional. Hanya untuk kartu ini, menggantikan Warna Kartu di bagian Tampilan.', 'apeiron-kit' ),
				'selectors'   => [ '{{WRAPPER}} .apeiron-kartu-rekening {{CURRENT_ITEM}}' => '--kr-brand: {{VALUE}} !important; --kr-own: {{VALUE}};' ],
			]
		);

		$this->add_control(
			'accounts',
			[
				'label'       => __( 'Daftar Rekening', 'apeiron-kit' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => '{{{ bank_dynamic || ( "custom" === bank ? bank_name : bank.toUpperCase().replace( /-/g, " " ) ) }}} – {{{ owner }}}',
				'default'     => [
					[ 'bank' => 'bca', 'number' => '3772454765', 'owner' => 'Cinta Setiaputri', 'card_title' => __( 'Gift Card', 'apeiron-kit' ) ],
					[ 'bank' => 'bsi', 'number' => '7214323546', 'owner' => 'Rangga Iman Aziz', 'card_title' => __( 'Gift Card', 'apeiron-kit' ) ],
					[ 'bank' => 'mandiri', 'number' => '1310012345678', 'owner' => 'Cinta Setiaputri', 'card_title' => __( 'Gift Card', 'apeiron-kit' ) ],
					[ 'bank' => 'dana', 'number' => '081234567890', 'owner' => 'Rangga Iman Aziz', 'card_title' => __( 'Gift Card', 'apeiron-kit' ) ],
				],
			]
		);

		$this->end_controls_section();
	}

	private function register_header_controls(): void {
		$this->start_controls_section(
			'section_header',
			[ 'label' => __( 'Judul', 'apeiron-kit' ) ]
		);

		$this->add_control(
			'title',
			[
				'label'       => __( 'Judul', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Kirim Hadiah', 'apeiron-kit' ),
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
				'default' => __( 'Doa Anda sudah sangat berarti. Bila ingin memberi tanda kasih, silakan melalui rekening berikut.', 'apeiron-kit' ),
				'dynamic' => [ 'active' => true ],
			]
		);

		$this->end_controls_section();
	}

	private function register_display_controls(): void {
		$this->start_controls_section(
			'section_display',
			[ 'label' => __( 'Tampilan', 'apeiron-kit' ) ]
		);

		$this->add_control(
			'layout',
			[
				'label'       => __( 'Tata Letak', 'apeiron-kit' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'stack',
				'options'     => [
					'stack' => __( 'Tumpukan', 'apeiron-kit' ),
					'list'  => __( 'Daftar', 'apeiron-kit' ),
					'slide' => __( 'Geser', 'apeiron-kit' ),
				],
				'description' => __( 'Tumpukan menampilkan satu kartu terbuka; kartu lain mengintip di belakangnya. Daftar menjadi dua kolom di layar lebar.', 'apeiron-kit' ),
			]
		);

		$this->add_control(
			'stack_action',
			[
				'label'       => __( 'Saat Kartu Diklik', 'apeiron-kit' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'next',
				'options'     => [
					'next'   => __( 'Ganti Satu per Satu', 'apeiron-kit' ),
					'expand' => __( 'Buka Semua ke Bawah', 'apeiron-kit' ),
				],
				'label_block' => true,
				'condition'   => [ 'layout' => 'stack' ],
			]
		);

		$this->add_control(
			'theme',
			[
				'label'   => __( 'Warna Kartu', 'apeiron-kit' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'brand',
				'options' => [
					'brand'  => __( 'Warna Bank', 'apeiron-kit' ),
					'dark'   => __( 'Hitam', 'apeiron-kit' ),
					'light'  => __( 'Terang', 'apeiron-kit' ),
					'custom' => __( 'Custom', 'apeiron-kit' ),
				],
			]
		);

		$this->add_control(
			'theme_color',
			[
				'label'       => __( 'Warna Custom', 'apeiron-kit' ),
				'type'        => Controls_Manager::COLOR,
				'default'     => '#083c57',
				'description' => __( 'Untuk semua kartu. Bila memakai warna muda, ubah juga Warna Teks di Style → Warna Kartu.', 'apeiron-kit' ),
				'condition'   => [ 'theme' => 'custom' ],
				'selectors'   => [ '{{WRAPPER}} .apeiron-kartu-rekening' => '--kr-bg-start: {{VALUE}}; --kr-bg-end: {{VALUE}};' ],
			]
		);

		$this->add_kr_switch( 'group_digits', __( 'Pisahkan per 4 Angka', 'apeiron-kit' ), __( 'Hanya tampilan; nomor yang disalin tetap tanpa spasi.', 'apeiron-kit' ) );
		$this->add_kr_switch( 'show_chip', __( 'Tampilkan Chip', 'apeiron-kit' ) );
		$this->add_kr_switch( 'show_pattern', __( 'Tampilkan Motif Garis', 'apeiron-kit' ) );
		$this->add_kr_icon( 'copy_icon', __( 'Ikon Salin', 'apeiron-kit' ) );
		$this->add_kr_icon( 'copied_icon', __( 'Ikon Tersalin', 'apeiron-kit' ) );
		$this->add_kr_switch( 'shine_effect', __( 'Efek Kilau', 'apeiron-kit' ), __( 'Kilau halus melintas di kartu setiap 5 detik.', 'apeiron-kit' ) );
		$this->add_kr_switch( 'reveal_animation', __( 'Animasi Muncul', 'apeiron-kit' ), __( 'Tidak diputar di editor.', 'apeiron-kit' ) );

		$this->end_controls_section();
	}

	private function register_confirm_controls(): void {
		$this->start_controls_section(
			'section_confirm',
			[ 'label' => __( 'Konfirmasi Transfer', 'apeiron-kit' ) ]
		);

		$when_on = [ 'condition' => [ 'show_confirm' => 'yes' ] ];

		$this->add_kr_switch( 'show_confirm', __( 'Tampilkan Konfirmasi', 'apeiron-kit' ), __( 'Tombol di bawah kartu agar tamu mengabari lewat WhatsApp setelah transfer. Data tidak disimpan di situs.', 'apeiron-kit' ), [ 'default' => '' ] );
		$this->add_control(
			'confirm_phone',
			[
				'label'       => __( 'Nomor WhatsApp Penerima', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '081234567890',
				'label_block' => true,
				'description' => __( 'Tombol tidak ditampilkan ke tamu bila nomor kosong.', 'apeiron-kit' ),
				'dynamic'     => [ 'active' => true ],
			] + $when_on
		);
		$this->add_control(
			'confirm_question',
			[
				'label'       => __( 'Teks di Atas Tombol', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Sudah transfer?', 'apeiron-kit' ),
				'label_block' => true,
				'dynamic'     => [ 'active' => true ],
			] + $when_on
		);
		$this->add_control(
			'confirm_button',
			[
				'label'       => __( 'Teks Tombol', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Konfirmasi Transfer', 'apeiron-kit' ),
				'label_block' => true,
				'description' => __( 'Juga menjadi judul formulirnya.', 'apeiron-kit' ),
				'dynamic'     => [ 'active' => true ],
			] + $when_on
		);
		$this->add_kr_icon( 'confirm_icon', __( 'Ikon Tombol', 'apeiron-kit' ), $when_on );
		$this->add_kr_switch( 'confirm_amount', __( 'Tanyakan Nominal', 'apeiron-kit' ), '', [ 'default' => '' ] + $when_on );
		$this->add_kr_switch( 'confirm_wish', __( 'Tanyakan Ucapan', 'apeiron-kit' ), '', $when_on );
		$this->add_control(
			'confirm_message',
			[
				'label'       => __( 'Isi Pesan', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXTAREA,
				'rows'        => 5,
				'default'     => $this->default_confirm_message(),
				'description' => __( 'Token: [nama], [rekening], [nominal], [ucapan]. Baris yang isiannya kosong tidak ikut dikirim.', 'apeiron-kit' ),
			] + $when_on
		);

		$this->add_control( 'confirm_texts_heading', [ 'label' => __( 'Teks Form', 'apeiron-kit' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ] + $when_on );
		$texts = $this->confirm_texts( [] );
		foreach ( [
			'name'     => __( 'Label Nama', 'apeiron-kit' ),
			'account'  => __( 'Label Rekening Tujuan', 'apeiron-kit' ),
			'amount'   => __( 'Label Nominal', 'apeiron-kit' ),
			'wish'     => __( 'Label Ucapan', 'apeiron-kit' ),
			'optional' => __( 'Keterangan Tidak Wajib', 'apeiron-kit' ),
			'send'     => __( 'Teks Tombol Kirim', 'apeiron-kit' ),
			'note'     => __( 'Keterangan di Bawah Tombol', 'apeiron-kit' ),
		] as $key => $label ) {
			$condition = [ 'show_confirm' => 'yes' ];
			if ( 'amount' === $key || 'wish' === $key ) {
				$condition[ 'confirm_' . $key ] = 'yes';
			}
			$this->add_control(
				'confirm_text_' . $key,
				[
					'label'       => $label,
					'type'        => Controls_Manager::TEXT,
					'default'     => $texts[ $key ],
					'label_block' => true,
					'dynamic'     => [ 'active' => true ],
					'condition'   => $condition,
				]
			);
		}

		$this->end_controls_section();
	}

	private function register_label_controls(): void {
		$this->start_controls_section(
			'section_labels',
			[ 'label' => __( 'Teks Label', 'apeiron-kit' ) ]
		);

		$labels = [
			'label_account' => [ __( 'Label Nomor Rekening', 'apeiron-kit' ), __( 'Nomor Rekening', 'apeiron-kit' ) ],
			'label_wallet'  => [ __( 'Label Nomor Dompet Digital', 'apeiron-kit' ), __( 'Nomor HP', 'apeiron-kit' ) ],
			'label_owner'   => [ __( 'Label Nama Pemilik', 'apeiron-kit' ), __( 'Atas Nama', 'apeiron-kit' ) ],
			'label_copy'    => [ __( 'Teks Tombol Salin', 'apeiron-kit' ), __( 'Salin', 'apeiron-kit' ) ],
			'label_copied'  => [ __( 'Teks Setelah Disalin', 'apeiron-kit' ), __( 'Tersalin', 'apeiron-kit' ) ],
		];
		foreach ( $labels as $name => $label ) {
			$this->add_control(
				$name,
				[
					'label'       => $label[0],
					'type'        => Controls_Manager::TEXT,
					'default'     => $label[1],
					'label_block' => true,
					'dynamic'     => [ 'active' => true ],
				]
			);
		}

		foreach ( [
			'label_view' => [ __( 'Teks Tombol Lihat QR', 'apeiron-kit' ), __( 'Lihat QR', 'apeiron-kit' ) ],
			'label_save' => [ __( 'Teks Tombol Simpan QR', 'apeiron-kit' ), __( 'Simpan QR', 'apeiron-kit' ) ],
			'qr_help'    => [ __( 'Petunjuk QRIS', 'apeiron-kit' ), __( 'Buka aplikasi bank atau dompet digital, pilih Scan QR, lalu ambil gambar ini dari galeri.', 'apeiron-kit' ) ],
		] as $name => $label ) {
			$this->add_control(
				$name,
				[
					'label'       => $label[0],
					'type'        => 'qr_help' === $name ? Controls_Manager::TEXTAREA : Controls_Manager::TEXT,
					'default'     => $label[1],
					'label_block' => true,
					'dynamic'     => [ 'active' => true ],
				]
			);
		}

		$this->add_control(
			'stack_hint',
			[
				'label'       => __( 'Teks Petunjuk', 'apeiron-kit' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Geser atau ketuk untuk kartu berikutnya', 'apeiron-kit' ),
				'label_block' => true,
				'condition'   => [ 'layout' => 'stack', 'stack_action' => 'next' ],
				'dynamic'     => [ 'active' => true ],
			]
		);

		foreach ( [
			'label_expand'   => [ __( 'Teks Tombol Buka Semua', 'apeiron-kit' ), __( 'Lihat semua rekening', 'apeiron-kit' ) ],
			'label_collapse' => [ __( 'Teks Tombol Tutup', 'apeiron-kit' ), __( 'Tutup', 'apeiron-kit' ) ],
		] as $name => $label ) {
			$this->add_control(
				$name,
				[
					'label'       => $label[0],
					'type'        => Controls_Manager::TEXT,
					'default'     => $label[1],
					'label_block' => true,
					'condition'   => [ 'layout' => 'stack', 'stack_action' => 'expand' ],
					'dynamic'     => [ 'active' => true ],
				]
			);
		}

		$this->end_controls_section();
	}

	/** QRIS or not; "Bank dari Dynamic Tag" can turn a row into either, so both fields stay visible with it. */
	private function bank_condition( string $operator ): array {
		return [
			'relation' => 'or',
			'terms'    => [
				[ 'name' => 'bank', 'operator' => $operator, 'value' => 'qris' ],
				[ 'name' => 'bank_dynamic', 'operator' => '!==', 'value' => '' ],
			],
		];
	}

	private function add_kr_switch( string $name, string $label, string $description = '', array $args = [] ): void {
		$this->add_control(
			$name,
			$args + [
				'label'        => $label,
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Ya', 'apeiron-kit' ),
				'label_off'    => __( 'Tidak', 'apeiron-kit' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => $description,
			]
		);
	}
}
