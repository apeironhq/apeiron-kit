<?php

namespace ApeironKit\Admin\Ajax;

use ApeironKit\Support\WdsBankList;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WdsBankHandler {

	public const NONCE_ACTION = 'apeiron_wds_bank';

	public function save(): void {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Tidak memiliki izin.', 'apeiron-kit' ) ], 403 );
		}
		if ( ! WdsBankList::module_active() ) {
			wp_send_json_error( [ 'message' => __( 'Modul Bank di WDS Engine belum menyala.', 'apeiron-kit' ) ] );
		}
		// Permintaan yang terpotong tidak boleh dianggap "sembunyikan semua bank".
		if ( ! isset( $_POST['banks'] ) || ! is_string( $_POST['banks'] ) ) {
			wp_send_json_error( [ 'message' => __( 'Data bank tidak lengkap.', 'apeiron-kit' ) ] );
		}

		$slugs = array_filter( array_map( 'sanitize_key', explode( ',', wp_unslash( $_POST['banks'] ) ) ) );
		if ( WdsBankList::save( $slugs ) ) {
			wp_send_json_error( [ 'message' => __( 'Sebagian bank gagal disimpan. Muat ulang halaman, lalu coba lagi.', 'apeiron-kit' ) ] );
		}

		wp_send_json_success( [ 'message' => __( 'Daftar bank tersimpan.', 'apeiron-kit' ) ] );
	}
}
