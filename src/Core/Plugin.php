<?php

namespace ApeironKit\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ApeironKit\Admin\SettingsPage;
use ApeironKit\Elementor\WidgetManager;
use ApeironKit\Rest\CommentsController;
use ApeironKit\Rest\FormOrderController;
use ApeironKit\Rest\DaftarHadiahController;
use ApeironKit\Support\AssetManager;
use ApeironKit\Support\CommentDockSettingsStore;
use ApeironKit\Support\FormOrderOutbox;
use ApeironKit\Support\LegacyContentCleanup;
use ApeironKit\Support\StickerManager;
use ApeironKit\Support\WidgetUsageIndex;

class Plugin {
	public const SETTINGS_AJAX_ACTIONS = [
		'dashboard_tab'         => 'apeiron_load_dashboard_tab',
		'social_proof_save'     => 'apeiron_save_social_proof',
		'social_proof_delete'   => 'apeiron_delete_social_proof_entry',
		'social_proof_upload'   => 'apeiron_upload_client_photo',
		'social_proof_export'   => 'apeiron_export_social_proof_backup',
		'social_proof_validate' => 'apeiron_validate_social_proof_backup',
		'social_proof_import'   => 'apeiron_import_social_proof_backup',
		'widget_toggle'         => 'apeiron_toggle_widget',
		'widget_bulk_toggle'    => 'apeiron_bulk_toggle_widgets',
		'widget_usage'          => 'apeiron_check_widget_usage',
		'ucapan_tamu_save'      => 'apeiron_save_ucapan_tamu',
		'form_order_save'       => 'apeiron_save_form_order',
		'form_order_test'       => 'apeiron_test_form_order',
		'daftar_hadiah_save'    => 'apeiron_save_daftar_hadiah',
		'daftar_hadiah_test'    => 'apeiron_test_daftar_hadiah',
		'daftar_hadiah_catalogs' => 'apeiron_load_daftar_hadiah_catalogs',
		'daftar_hadiah_sync'    => 'apeiron_sync_daftar_hadiah',
		'daftar_hadiah_reservations' => 'apeiron_read_daftar_hadiah_reservations',
		'wds_bank_save'         => 'apeiron_save_wds_bank',
	];

	private const LICENSE_AJAX_ACTIONS = [
		'apeiron_activate_license',
		'apeiron_deactivate_license',
		'apeiron_check_license',
		'apeiron_save_server_config',
		'apeiron_test_server_connection',
	];

	private Requirements $requirements;
	private ?AssetManager $assets = null;
	private ?SettingsPage $settings = null;

	public function __construct() {
		$this->requirements = new Requirements();
	}

	/** Muat dependensi admin hanya saat diperlukan. */
	private function settings(): SettingsPage {
		if ( null === $this->settings ) {
			$this->settings = new SettingsPage();
		}

		return $this->settings;
	}

	public function boot(): void {
		// Daftarkan hook Elementor hanya jika persyaratan terpenuhi.
		if ( ! $this->requirements->passes() ) {
			$this->requirements->register_notice();
			return;
		}

		( new WidgetManager() )->register();
		CommentDockSettingsStore::register();
		// Kirim ulang Form Order yang tertunda (WP-Cron) & tombol admin "Kirim ulang sekarang".
		FormOrderOutbox::register();

		add_action( 'init', [ $this, 'init' ] );
		add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );
		add_action( 'pre_get_posts', [ $this, 'skip_unset_wds_bank' ] );
	}

	/**
	 * WeddingSaas mencari nama bank dari tautan logonya. Tanpa tautan, WordPress mengabaikan syarat itu dan
	 * memberi bank pertama (BCA), sehingga tamu melihat bank yang tidak pernah dipilih.
	 *
	 * @param \WP_Query $query
	 */
	public function skip_unset_wds_bank( $query ): void {
		if ( 'wds-bank' === $query->get( 'post_type' ) && '_link' === $query->get( 'meta_key' ) && empty( $query->get( 'meta_value' ) ) ) {
			$query->set( 'post__in', [ 0 ] );
		}
	}

	public function init(): void {
		if ( is_admin() || wp_doing_ajax() ) {
			( new WidgetUsageIndex() )->register();
		}

		if ( $this->should_register_license_manager() ) {
			LicenseManager::instance()->register();
		}
		$this->register_asset_bootstrap_hooks();

		if ( wp_doing_ajax() && in_array( $this->request_action(), [ 'apeiron_upload_sticker', 'apeiron_delete_sticker' ], true ) ) {
			( new StickerManager() )->register();
		}

		if ( ( is_admin() && ! wp_doing_ajax() )
			|| ( wp_doing_ajax() && in_array( $this->request_action(), self::SETTINGS_AJAX_ACTIONS, true ) )
		) {
			$this->settings()->register();
		}

		if ( is_admin() && ! wp_doing_ajax() ) {
			( new LegacyContentCleanup() )->register();
		}
	}

	/** Daftarkan rute hanya pada permintaan REST. */
	public function register_rest_routes(): void {
		( new CommentsController() )->register_routes();
		( new FormOrderController() )->register_routes();
		( new DaftarHadiahController() )->register_routes();
	}

	/** Daftarkan aset hanya saat hook terkait dapat berjalan. */
	private function register_asset_bootstrap_hooks(): void {
		if ( $this->is_rest_request() || wp_doing_cron() ) {
			return;
		}

		add_action( 'wp_head', [ $this, 'register_assets' ], 0 );
		add_action( 'wp_enqueue_scripts', [ $this, 'register_assets' ], 0 );
		add_action( 'elementor/editor/after_enqueue_scripts', [ $this, 'register_assets' ], 0 );

		if ( wp_doing_ajax() && 'heartbeat' === $this->request_action() ) {
			$this->register_assets();
		}
	}

	/** Muat pengelola aset saat dibutuhkan. */
	public function register_assets(): void {
		if ( null !== $this->assets || ! $this->should_register_assets() ) {
			return;
		}

		$this->assets = new AssetManager();
		$this->assets->register();
	}

	private function should_register_assets(): bool {
		if ( $this->is_rest_request() || wp_doing_cron() ) {
			return false;
		}

		if ( ! wp_doing_ajax() || 'heartbeat' === $this->request_action() ) {
			return true;
		}

		return doing_action( 'wp_head' )
			|| doing_action( 'wp_enqueue_scripts' )
			|| doing_action( 'elementor/editor/after_enqueue_scripts' );
	}

	private function is_rest_request(): bool {
		if ( function_exists( 'wp_is_serving_rest_request' ) ) {
			return wp_is_serving_rest_request();
		}

		return defined( 'REST_REQUEST' ) && REST_REQUEST;
	}

	private function request_action(): string {
		$action = $_REQUEST['action'] ?? '';

		return is_string( $action ) ? wp_unslash( $action ) : '';
	}

	private function should_register_license_manager(): bool {
		// Halaman depan ikut mendaftar agar cadangan pemeriksaan lisensi berjalan saat WP-Cron mati.
		if ( ! wp_doing_ajax() ) {
			return true;
		}

		return wp_doing_ajax()
			&& in_array( $this->request_action(), self::LICENSE_AJAX_ACTIONS, true );
	}
}

