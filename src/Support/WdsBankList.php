<?php

declare( strict_types=1 );

namespace ApeironKit\Support;

use ApeironKit\Elementor\Widgets\KartuRekening\BankCatalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Bank yang tampil di formulir WeddingSaas, disimpan WeddingSaas sebagai post "wds-bank". */
final class WdsBankList {

	private const POST_TYPE = 'wds-bank';

	public static function wds_active(): bool {
		return function_exists( 'wds_engine' );
	}

	/** Modul Bank di WDS Engine mendaftarkan post type ini. */
	public static function module_active(): bool {
		return post_type_exists( self::POST_TYPE );
	}

	/** @return array<string,array{name:string,group:string,logo:string,shown:bool}> */
	public static function items(): array {
		$posts = self::posts();
		$items = [];

		foreach ( BankCatalog::control_options() as $slug => $label ) {
			$slug = (string) $slug;
			$bank = BankCatalog::get( $slug );
			if ( ! $bank ) {
				continue;
			}
			$group          = explode( ' · ', explode( ' — ', $label )[1] ?? '' )[0];
			$items[ $slug ] = [
				'name'  => $bank['name'],
				'group' => $group,
				'logo'  => $bank['logo'],
				'shown' => ! empty( $posts[ $slug ]['publish'] ),
			];
		}

		return $items;
	}

	/**
	 * Tampilkan bank terpilih dan sembunyikan sisanya. Tidak ada yang dihapus: bank yang disembunyikan menjadi draf,
	 * dan bank buatan pemilik situs yang tidak dikenali tidak disentuh.
	 *
	 * @param string[] $slugs
	 *
	 * @return int Jumlah bank yang gagal disimpan.
	 */
	public static function save( array $slugs ): int {
		$posts  = self::posts();
		$failed = 0;

		foreach ( self::items() as $slug => $item ) {
			$show = in_array( $slug, $slugs, true );
			if ( $show === $item['shown'] ) {
				continue;
			}

			if ( ! $show ) {
				foreach ( $posts[ $slug ]['publish'] as $id ) {
					$failed += wp_update_post( [ 'ID' => $id, 'post_status' => 'draft' ] ) ? 0 : 1;
				}
			} elseif ( ! empty( $posts[ $slug ]['hidden'] ) ) {
				$failed += wp_update_post( [ 'ID' => $posts[ $slug ]['hidden'][0], 'post_status' => 'publish' ] ) ? 0 : 1;
			} else {
				$failed += wp_insert_post(
					[
						'post_type'   => self::POST_TYPE,
						'post_status' => 'publish',
						'post_title'  => $item['name'],
						'meta_input'  => [ '_link' => $item['logo'] ],
					]
				) ? 0 : 1;
			}
		}

		return $failed;
	}

	/** @return array<string,array<string,int[]>> ID post per slug bank, dipisah menurut tampil atau tersembunyi. */
	private static function posts(): array {
		$found = [];
		$posts = get_posts(
			[
				'post_type'   => self::POST_TYPE,
				'post_status' => [ 'publish', 'draft' ],
				'numberposts' => -1,
			]
		);

		foreach ( $posts as $post ) {
			$slug = BankCatalog::find( $post->post_title );
			if ( '' !== $slug ) {
				$found[ $slug ][ 'publish' === $post->post_status ? 'publish' : 'hidden' ][] = (int) $post->ID;
			}
		}

		return $found;
	}
}
