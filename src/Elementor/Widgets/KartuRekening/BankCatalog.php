<?php

declare( strict_types=1 );

namespace ApeironKit\Elementor\Widgets\KartuRekening;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bundled banks and e-wallets: name, group, brand colour, logo ratio and the other names they go by.
 * Slugs are persisted in Elementor data and match assets/img/bank/{slug}.svg, plus dark/ and white/ versions of each.
 */
final class BankCatalog {

	/** @var array<string,array{0:string,1:string,2:string,3:float|int,4:string}> */
	private const BANKS = [
		'qris' => [ 'QRIS', 'qr', '#2c323c', 2.71, '' ],
		'dana' => [ 'DANA', 'wallet', '#0067ad', 3.49, '' ],
		'gopay' => [ 'GoPay', 'wallet', '#006e87', 4.58, '' ],
		'ovo' => [ 'OVO', 'wallet', '#5827d4', 0.99, 'ovonew' ],
		'shopeepay' => [ 'ShopeePay', 'wallet', '#bd3818', 2.28, '' ],
		'linkaja' => [ 'LinkAja', 'wallet', '#c72023', 1.12, '' ],
		'i-saku' => [ 'i.saku', 'wallet', '#2c5ab2', 0.57, '' ],
		'astrapay' => [ 'AstraPay', 'wallet', '#0045e5', 1.01, '' ],
		'doku' => [ 'DOKU', 'wallet', '#c22119', 1, '' ],
		'pospay' => [ 'Pospay', 'wallet', '#a54a14', 4.8, '' ],
		'dipay' => [ 'Dipay', 'wallet', '#0063cc', 3.73, '' ],
		'paytren' => [ 'PayTren', 'wallet', '#b9380b', 3.95, '' ],
		'speedcash' => [ 'Speedcash', 'wallet', '#006aa6', 1.1, '' ],
		'yukk' => [ 'YUKK', 'wallet', '#c50278', 2.54, '' ],
		'jakone-pay' => [ 'JakOne Pay', 'wallet', '#9f4c20', 6.25, '' ],
		'bca' => [ 'BCA', 'bank', '#0060af', 3.19, 'centralasia cenaidja 014' ],
		'bri' => [ 'BRI', 'bank', '#0857c3', 1.96, 'brinew rakyatindonesia brinidja 002' ],
		'bni' => [ 'BNI', 'bank', '#005e6a', 3.41, 'negaraindonesia bninidja 009' ],
		'mandiri' => [ 'Mandiri', 'bank', '#003a70', 3.31, 'bmriidja 008' ],
		'bsi' => [ 'BSI', 'bank', '#00726e', 1.64, 'syariahindonesia bsmdidja 451' ],
		'btn' => [ 'BTN', 'bank', '#0156f0', 1.78, 'btnnew tabungannegara btanidja 200' ],
		'cimb-niaga' => [ 'CIMB Niaga', 'bank', '#790008', 1.03, 'bniaidja 022 cimb' ],
		'permata' => [ 'Permata', 'bank', '#005ae6', 4.05, 'permatabank permatabanknew bbbaidja 013' ],
		'danamon' => [ 'Danamon', 'bank', '#046148', 3.97, 'bdinidja 011 danamonindonesia' ],
		'panin' => [ 'Panin', 'bank', '#006ba9', 1.83, 'paninbank pinbidja 019' ],
		'ocbc' => [ 'OCBC', 'bank', '#c7090f', 1.02, 'ocbcnisp nispidja 028' ],
		'maybank' => [ 'Maybank', 'bank', '#2b2520', 1.41, '016 ibbkidja maybankindonesia' ],
		'bank-mega' => [ 'Bank Mega', 'bank', '#7c6304', 1.71, 'megaidja 426' ],
		'muamalat' => [ 'Muamalat', 'bank', '#420655', 3.31, 'mualamat muabidja 147 muamalatindonesia' ],
		'smbc' => [ 'SMBC', 'bank', '#134939', 2.26, 'smbcindonesia suniidja 213' ],
		'btpn-syariah' => [ 'BTPN Syariah', 'bank', '#9a5214', 1.74, '547 pubaidj1' ],
		'sinarmas' => [ 'Sinarmas', 'bank', '#cb191f', 4.44, 'sbjkidja 153' ],
		'kb-bukopin' => [ 'KB Bukopin', 'bank', '#885f0c', 6.82, 'bbukidja 441 kbindonesia' ],
		'uob' => [ 'UOB', 'bank', '#002469', 3.53, '023 bbijidja uobindonesia' ],
		'hsbc' => [ 'HSBC', 'bank', '#d00010', 3.7, 'hsbcidja 087 hsbcindonesia' ],
		'dbs' => [ 'DBS', 'bank', '#c9171e', 3.44, 'dbsbidja 046 dbsindonesia' ],
		'standard-chartered' => [ 'Standard Chartered', 'bank', '#0363c9', 2.55, '050 scblidjx standchard standardcharteredbank' ],
		'mayapada' => [ 'Mayapada', 'bank', '#a3271f', 1.24, '097 mayaidja' ],
		'mnc-bank' => [ 'MNC Bank', 'bank', '#79582d', 3.35, '485 bumiidja mncinternasional' ],
		'nobu' => [ 'Nobu', 'bank', '#cc0511', 2.72, '503 lfibidj1 nationalnobu' ],
		'sampoerna' => [ 'Sampoerna', 'bank', '#d00000', 0.94, 'sahabatsampoerna 523 sahmidja' ],
		'victoria' => [ 'Victoria', 'bank', '#d00000', 7.23, 'victidj1 566 victoriainternational' ],
		'maspion' => [ 'Maspion', 'bank', '#cb181f', 1.06, '157 masdidj1' ],
		'shinhan' => [ 'Shinhan', 'bank', '#00689d', 1, 'shinhanbank 152 meekidj1 shinhanindonesia' ],
		'woori-saudara' => [ 'Woori Saudara', 'bank', '#0068ac', 2.97, '212 bsdridja woorisaudaraindonesia1906' ],
		'mandiri-taspen' => [ 'Mandiri Taspen', 'bank', '#053364', 1.95, 'sihbidj1 564' ],
		'bca-syariah' => [ 'BCA Syariah', 'bank', '#006e78', 5.83, '536 bsyaidja' ],
		'mega-syariah' => [ 'Mega Syariah', 'bank', '#7c6304', 1.37, '506 butgidj1' ],
		'cimb-niaga-syariah' => [ 'CIMB Niaga Syariah', 'bank', '#6a1f1d', 4.05, 'synaidj1 cimbniagauus cimbniagaunitusahasyariah' ],
		'bsn' => [ 'BSN', 'bank', '#006747', 2.1, 'swagidj1 405 syariahnasional' ],
		'jago' => [ 'Jago', 'digital', '#895f15', 3.11, 'jagbidja 542' ],
		'seabank' => [ 'SeaBank', 'digital', '#ac4600', 3.14, 'sspiidja 535 seabankindonesia' ],
		'blu' => [ 'blu', 'digital', '#1c6f70', 2.26, 'blubca blubybcadigital' ],
		'neo-commerce' => [ 'Neo Commerce', 'digital', '#836200', 2.16, 'bnc 490 yudbidj1' ],
		'allo' => [ 'Allo', 'digital', '#836113', 1.12, '567 alobidja allobankindonesia' ],
		'superbank' => [ 'Superbank', 'digital', '#516e00', 1, 'famaidj1 562 superbankindonesia' ],
		'jenius' => [ 'Jenius', 'digital', '#006d93', 4.43, '' ],
		'krom' => [ 'Krom', 'digital', '#6936d3', 1, '459 bustidj1 krombankindonesia' ],
		'raya' => [ 'Raya', 'digital', '#a94200', 2.33, '494 agtbidja rayaindonesia' ],
		'aladin' => [ 'Aladin', 'digital', '#1b21cc', 2.26, '947 netbidja aladinsyariah' ],
		'saqu' => [ 'Saqu', 'digital', '#1751ec', 2.41, 'jsabidj1 472 saquindonesia' ],
		'line-bank' => [ 'LINE Bank', 'digital', '#037732', 2.94, 'linebankalt' ],
		'hibank' => [ 'hibank', 'digital', '#a94920', 2.07, 'hbniidja 553 hibankindonesia' ],
		'bjb' => [ 'bjb', 'regional', '#1b517e', 1.82, '110 jabarbanten pdjbidja pembangunandaerahjabardanbanten' ],
		'bjb-syariah' => [ 'bjb Syariah', 'regional', '#2b5e87', 1.37, '425 syjbidj1 jabarsyariah jabarbantensyariah' ],
		'bank-jakarta' => [ 'Bank Jakarta', 'regional', '#bb2e11', 3.87, '111 dkijakarta bdkiidj1 dki1 dki dkialt' ],
		'bank-jateng' => [ 'Bank Jateng', 'regional', '#2e3092', 2.17, 'bpdjateng 113 pdjgidj1 pembangunandaerahjawatengah' ],
		'bank-jatim' => [ 'Bank Jatim', 'regional', '#c7252a', 4.29, 'bpdjatim 114 pdjtidj1 pembangunandaerahjatim' ],
		'bpd-diy' => [ 'BPD DIY', 'regional', '#34368f', 5.26, '112 pdykidj1 pembangunandaerahdiy' ],
		'bpd-bali' => [ 'BPD Bali', 'regional', '#01764f', 1, '129 bali abalidbs pembangunandaerahbali' ],
		'bank-banten' => [ 'Bank Banten', 'regional', '#ca1c21', 5.34, 'bpdbanten 137 pdbbidj1 pembangunandaerahbanten' ],
		'bank-aceh' => [ 'Bank Aceh', 'regional', '#007543', 3.47, 'bpdaceh 116 syacidj1 acehsyariah' ],
		'bank-sumut' => [ 'Bank Sumut', 'regional', '#224192', 2.48, 'bpdsumut 117 pdsuidj1 pembangunandaerahsumut' ],
		'nagari' => [ 'Nagari', 'regional', '#526392', 2.96, '118 sumbar pdsbidj1' ],
		'brk-syariah' => [ 'BRK Syariah', 'regional', '#1f7333', 4.65, 'bpdriaukeprisyariah' ],
		'bank-jambi' => [ 'Bank Jambi', 'regional', '#b73136', 3.55, 'bpdjambi 115 pdjmidj1 pembangunandaerahjambi' ],
		'sumsel-babel' => [ 'Sumsel Babel', 'regional', '#2b65a9', 3.26, 'bpdsumselbabel 120 bsspidsp bpdsumseldanbabel' ],
		'bengkulu' => [ 'Bengkulu', 'regional', '#b63e14', 1.5, '133 pdbkidj1 bpdbengkulu' ],
		'lampung' => [ 'Lampung', 'regional', '#28317d', 3.53, '' ],
		'kalbar' => [ 'Kalbar', 'regional', '#00783b', 0.78, 'bpdkalbar 123 pdkbidj1 pembangunandaerahkalbar' ],
		'kalsel' => [ 'Kalsel', 'regional', '#4964ae', 3.3, 'bpdkalsel 122 pdksidj1 pembangunandaerahkalsel' ],
		'kalteng' => [ 'Kalteng', 'regional', '#c51c23', 4.84, 'bpdkalteng 125 pdkgidj1 bpdkalimantantengah' ],
		'kaltimtara' => [ 'Kaltimtara', 'regional', '#226aa0', 3.77, 'bpdkalimantantimur 124 kaltim pdktidj1 bpdkaltimtara pembangunandaerahkaltimdankaltara' ],
		'sulselbar' => [ 'Sulselbar', 'regional', '#173766', 1.59, 'bpdsulselbar 126 pdwsidja' ],
		'sulteng' => [ 'Sulteng', 'regional', '#095491', 4.23, 'bpdsulteng 134 pdwgidj1 bpdsulawesitengah' ],
		'sultra' => [ 'Sultra', 'regional', '#001244', 3.19, 'bpdsultra 135 pdwridj1 bpdsulawesitenggara' ],
		'sulutgo' => [ 'SulutGo', 'regional', '#014c8f', 6.25, 'bpdsulutgo 127 pdwuidj1 bpdsulut bpdsulutgorontalo' ],
		'ntb-syariah' => [ 'NTB Syariah', 'regional', '#007741', 2.99, 'bpdntbsyariah 128 ntb pdnbidj1 pembangunandaerahnusatenggarabaratsyariah' ],
		'ntt' => [ 'NTT', 'regional', '#28166f', 1.37, 'bpdntt 130 pdntidja pembangunandaerahntt' ],
		'maluku-malut' => [ 'Maluku Malut', 'regional', '#37489c', 3.9, 'bpdmalukumalut 131 maluku pdmlidj1 pembangunandaerahmalukudanmalukuutara' ],
		'papua' => [ 'Papua', 'regional', '#115588', 4.02, 'bpdpapua 132 pdijidj1 pembangunandaerahpapua' ],
	];

	/** @var array<string,string>|null Normalised name => slug. */
	private static ?array $index = null;

	/**
	 * Options for an Elementor SELECT2 control. It has no groups, so the kind and bank code go in the label, where
	 * the search box finds them too.
	 *
	 * @return array<string,string>
	 */
	public static function control_options(): array {
		$labels  = [
			'qr'       => __( 'Kode QR', 'apeiron-kit' ),
			'bank'     => __( 'Bank', 'apeiron-kit' ),
			'wallet'   => __( 'Dompet Digital', 'apeiron-kit' ),
			'digital'  => __( 'Bank Digital', 'apeiron-kit' ),
			'regional' => __( 'Bank Daerah', 'apeiron-kit' ),
		];
		$options = [ 'custom' => __( 'Bank Lain (isi sendiri)', 'apeiron-kit' ) ];

		foreach ( $labels as $kind => $label ) {
			foreach ( self::BANKS as $slug => $bank ) {
				if ( $kind === $bank[1] ) {
					$code             = preg_match( '/\b\d{3}\b/', $bank[4], $match ) ? ' · ' . $match[0] : '';
					$options[ $slug ] = $bank[0] . ' — ' . $label . $code;
				}
			}
		}

		return $options;
	}

	/**
	 * @return array{name:string,wallet:bool,qr:bool,color:string,ratio:float,logo:string,logo_dark:string,logo_white:string}|null
	 */
	public static function get( string $slug ): ?array {
		if ( ! isset( self::BANKS[ $slug ] ) ) {
			return null;
		}
		$bank = self::BANKS[ $slug ];

		return [
			'name'   => $bank[0],
			'wallet' => 'wallet' === $bank[1],
			'qr'     => 'qr' === $bank[1],
			'color'  => $bank[2],
			'ratio'  => (float) $bank[3],
			'logo'   => APEIRON_KIT_URL . 'assets/img/bank/' . $slug . '.svg',
			'logo_dark'  => APEIRON_KIT_URL . 'assets/img/bank/dark/' . $slug . '.svg',
			'logo_white' => APEIRON_KIT_URL . 'assets/img/bank/white/' . $slug . '.svg',
		];
	}

	/**
	 * Resolve free text (a Dynamic Tag or a glossary value/label such as "bca", "Bank Central Asia" or "014") to a slug.
	 */
	public static function find( string $text ): string {
		$key = self::normalise( self::is_url( $text ) ? self::file_label( $text ) : $text );
		if ( '' === $key ) {
			return '';
		}

		self::build_index();

		return self::$index[ $key ] ?? '';
	}

	/** WeddingSaas sends the logo link instead of the bank name for its fourth account. */
	public static function is_url( string $text ): bool {
		return 1 === preg_match( '#^(https?:)?//#i', $text );
	}

	/** ".../Logo-BCA-300x100.png" gives "BCA". */
	public static function file_label( string $url ): string {
		$name = pathinfo( rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) ), PATHINFO_FILENAME );
		$name = (string) preg_replace( '/([-_ ](\d+x\d+|scaled|\d{1,2}))+$/i', '', $name );
		$name = (string) preg_replace( '/^(logo|icon|ikon)[-_ ]+|[-_ ]+(logo|icon|ikon)$/i', '', $name );

		return trim( str_replace( [ '-', '_' ], ' ', $name ) );
	}

	/**
	 * Everything the editor needs to draw a card without asking the server.
	 *
	 * @return array{base:string,banks:array<string,array{0:string,1:string,2:string,3:int,4:int}>,index:array<string,string>} Banks as name, kind, colour, logo width and height.
	 */
	public static function editor_data(): array {
		self::build_index();
		$banks = [];
		foreach ( self::BANKS as $slug => $bank ) {
			$banks[ $slug ] = array_merge( [ $bank[0], $bank[1], $bank[2] ], self::logo_size( (float) $bank[3] ) );
		}

		return [ 'base' => APEIRON_KIT_URL . 'assets/img/bank/', 'banks' => $banks, 'index' => self::$index ];
	}

	/**
	 * Give square and wide logos the same visual weight inside a 92 x 28 box.
	 *
	 * @return array{0:int,1:int} Width and height in px.
	 */
	public static function logo_size( float $ratio ): array {
		$height = min( 28.0, sqrt( 1500 / $ratio ), 92 / $ratio );

		return [ (int) round( $height * $ratio ), (int) round( $height ) ];
	}

	private static function build_index(): void {
		if ( null === self::$index ) {
			self::$index = [];
			// Names first, so another bank's alias can never take them.
			foreach ( self::BANKS as $slug => $bank ) {
				self::$index += [ self::normalise( $slug ) => $slug, self::normalise( $bank[0] ) => $slug ];
			}
			foreach ( self::BANKS as $slug => $bank ) {
				foreach ( array_filter( explode( ' ', $bank[4] ) ) as $alias ) {
					self::$index += [ self::normalise( $alias ) => $slug ];
				}
			}
		}
	}

	private static function normalise( string $text ): string {
		$text = (string) preg_replace( '/[^a-z0-9]/', '', strtolower( $text ) );
		$text = (string) preg_replace( '/^(pt)?(bank)?(?=.)/', '', $text );

		return (string) preg_replace( '/(?<=.)(perserotbk|persero|tbk|bank)$/', '', $text );
	}
}
