<?php

declare( strict_types=1 );

namespace ApeironKit\Elementor\Widgets\DetailAcara;

use ApeironKit\Elementor\Widgets\BaseWidget;
use ApeironKit\Elementor\Widgets\DetailAcara\Concerns\RegistersContentControls;
use ApeironKit\Elementor\Widgets\DetailAcara\Concerns\RegistersStyleControls;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Event details as ticket cards: date stub, live status, add-to-calendar, directions and a tap-to-load map.
 */
class DetailAcara extends BaseWidget {

	use RegistersContentControls;
	use RegistersStyleControls;

	private const LAYOUTS    = [ 'tabs', 'stack', 'banner' ];
	private const TITLE_TAGS = [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p' ];
	private const TIMEZONES  = [
		'WIB'  => '+07:00',
		'WITA' => '+08:00',
		'WIT'  => '+09:00',
	];
	private const WEEKDAYS   = [ 'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu' ];
	private const MONTHS     = [ 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember' ];

	/** Assumed length of an event without an end time, for the live status and calendar entries. */
	private const DEFAULT_HOURS = 3;

	public function get_name() {
		return 'apeiron-detail-acara';
	}

	public function get_title() {
		return __( 'Detail Acara', 'apeiron-kit' );
	}

	public function get_icon() {
		return 'apeiron-icon-event';
	}

	public function get_keywords() {
		return [ 'acara', 'event', 'akad', 'resepsi', 'jadwal', 'lokasi', 'maps', 'kalender', 'undangan', 'apeiron' ];
	}

	public function get_style_depends() {
		$styles   = parent::get_style_depends();
		$styles[] = 'apeiron-kit-detail-acara';

		return $styles;
	}

	public function get_script_depends() {
		$scripts   = parent::get_script_depends();
		$scripts[] = 'apeiron-kit-detail-acara-js';

		return $scripts;
	}

	protected function register_widget_controls() {
		$this->register_content_controls();
		$this->register_style_controls();
	}

	protected function render_widget() {
		$settings  = (array) $this->get_settings_for_display();
		$is_editor = $this->is_elementor_editor_preview();
		$tz_label  = isset( self::TIMEZONES[ $settings['timezone'] ?? '' ] ) ? (string) $settings['timezone'] : 'WIB';
		$events    = $this->collect_events( $settings, $tz_label );

		if ( empty( $events ) ) {
			return;
		}

		$layout    = $this->choice( $settings['layout'] ?? '', self::LAYOUTS, 'tabs' );
		$title_tag = $this->choice( $settings['title_tag'] ?? '', self::TITLE_TAGS, 'h2' );
		$use_tabs  = 'tabs' === $layout && count( $events ) > 1;
		$uid       = 'apeiron-detail-acara-' . $this->get_id();
		$flags     = [
			'status'    => 'yes' === ( $settings['show_status'] ?? 'yes' ),
			'calendar'  => 'yes' === ( $settings['show_calendar'] ?? 'yes' ),
			'direction' => 'yes' === ( $settings['show_directions'] ?? 'yes' ),
			'map'       => 'yes' === ( $settings['show_map'] ?? 'yes' ),
			'copy'      => 'yes' === ( $settings['show_copy'] ?? 'yes' ),
		];
		$labels    = [
			'calendar'  => $this->text( $settings, 'label_calendar', __( 'Simpan ke Kalender', 'apeiron-kit' ) ),
			'direction' => $this->text( $settings, 'label_directions', __( 'Petunjuk Arah', 'apeiron-kit' ) ),
			'map'       => $this->text( $settings, 'label_map', __( 'Lihat Peta', 'apeiron-kit' ) ),
			'map_close' => $this->text( $settings, 'label_map_close', __( 'Tutup Peta', 'apeiron-kit' ) ),
			'copy'      => $this->text( $settings, 'label_copy', __( 'Salin Alamat', 'apeiron-kit' ) ),
		];

		$this->add_render_attribute(
			'detail_acara',
			[
				'class'                     => [ 'apeiron-detail-acara', 'apeiron-detail-acara--' . $layout ],
				'id'                        => $uid,
				'data-apeiron-detail-acara' => 'yes',
				'data-layout'               => $use_tabs ? 'tabs' : ( 'banner' === $layout ? 'banner' : 'stack' ),
				'data-tz-offset'            => (string) $this->offset_minutes( $tz_label ),
				'data-reveal'               => 'yes' === ( $settings['reveal_animation'] ?? 'yes' ) && ! $is_editor ? 'yes' : 'no',
				'data-count'                => 'yes' === ( $settings['count_animation'] ?? 'yes' ) ? 'yes' : 'no',
				'data-label-today'          => $this->text( $settings, 'status_today', __( 'Hari Ini', 'apeiron-kit' ) ),
				'data-label-tomorrow'       => $this->text( $settings, 'status_tomorrow', __( 'Besok', 'apeiron-kit' ) ),
				'data-label-days'           => $this->text( $settings, 'status_days', __( 'H-%d', 'apeiron-kit' ) ),
				'data-label-live'           => $this->text( $settings, 'status_live', __( 'Sedang Berlangsung', 'apeiron-kit' ) ),
				'data-label-done'           => $this->text( $settings, 'status_done', __( 'Telah Berlangsung', 'apeiron-kit' ) ),
				'data-label-copied'         => $this->text( $settings, 'label_copied', __( 'Alamat disalin', 'apeiron-kit' ) ),
				'data-label-map'            => $labels['map'],
				'data-label-map-close'      => $labels['map_close'],
			]
		);

		$render_attributes = $this->get_render_attribute_string( 'detail_acara' );

		require __DIR__ . '/Partials/detail-acara.php';
	}

	/**
	 * @return array<int,array<string,mixed>>
	 */
	private function collect_events( array $settings, string $tz_label ): array {
		$rows      = is_array( $settings['events'] ?? null ) ? $settings['events'] : [];
		$tz        = new \DateTimeZone( self::TIMEZONES[ $tz_label ] );
		$cal_title = trim( (string) ( $settings['calendar_title'] ?? '' ) );
		$done_text = $this->text( $settings, 'until_done_text', __( 'Selesai', 'apeiron-kit' ) );
		$events    = [];

		foreach ( $rows as $index => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$name    = trim( (string) ( $row['event_name'] ?? '' ) );
			$venue   = trim( (string) ( $row['venue'] ?? '' ) );
			$address = trim( (string) ( $row['address'] ?? '' ) );
			$start   = $this->parse_date( (string) ( $row['event_date'] ?? '' ), $tz );

			if ( '' === $name && null === $start && '' === $venue ) {
				continue;
			}

			$end        = null;
			$until_done = 'yes' === ( $row['until_done'] ?? '' );
			if ( $start && ! $until_done && preg_match( '/^([01]?\d|2[0-3])[:.]([0-5]\d)$/', trim( (string) ( $row['end_time'] ?? '' ) ), $m ) ) {
				$end = $start->setTime( (int) $m[1], (int) $m[2] );
				if ( $end <= $start ) {
					$end = $end->modify( '+1 day' );
				}
			}
			$assumed_end = $end ?: ( $start ? $start->modify( '+' . self::DEFAULT_HOURS . ' hours' ) : null );

			// One line: URL escaping drops encoded line breaks, which would glue address lines together.
			$query    = trim( (string) preg_replace( '/\s*\R\s*/', ', ', implode( ', ', array_filter( [ $venue, $address ] ) ) ) );
			$maps_url = trim( (string) ( $row['maps_url']['url'] ?? '' ) );
			$time     = '';
			if ( $start ) {
				$time = $start->format( 'H.i' );
				if ( $end ) {
					$time .= ' – ' . $end->format( 'H.i' ) . ' ' . $tz_label;
				} elseif ( $until_done ) {
					$time .= ' ' . $tz_label . ' – ' . $done_text;
				} else {
					$time .= ' ' . $tz_label;
				}
			}

			$summary = '' !== $cal_title && '' !== $name ? $name . ' – ' . $cal_title : ( '' !== $name ? $name : $cal_title );
			$details = trim( (string) ( $row['note'] ?? '' ) );

			$events[] = [
				'key'       => 'e' . $index,
				'name'      => $name,
				'icon'      => is_array( $row['event_icon'] ?? null ) ? $row['event_icon'] : [],
				'venue'     => $venue,
				'address'   => $address,
				'note'      => $details,
				'time'      => $time,
				'weekday'   => $start ? self::WEEKDAYS[ (int) $start->format( 'w' ) ] : '',
				'day'       => $start ? $start->format( 'd' ) : '',
				'month'     => $start ? self::MONTHS[ (int) $start->format( 'n' ) - 1 ] : '',
				'year'      => $start ? $start->format( 'Y' ) : '',
				'start_ms'  => $start ? $start->getTimestamp() * 1000 : 0,
				'end_ms'    => $assumed_end ? $assumed_end->getTimestamp() * 1000 : 0,
				'start_utc' => $start ? $this->utc_stamp( $start ) : '',
				'end_utc'   => $assumed_end ? $this->utc_stamp( $assumed_end ) : '',
				'summary'   => $summary,
				'google'    => $start ? $this->google_calendar_url( $summary, $start, $assumed_end, $query, $details ) : '',
				'maps'      => '' !== $maps_url ? $maps_url : ( '' !== $query ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $query ) : '' ),
				'direction' => '' !== $maps_url ? $maps_url : ( '' !== $query ? 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $query ) : '' ),
				'embed'     => '' !== $query ? 'https://maps.google.com/maps?q=' . rawurlencode( $query ) . '&z=16&hl=id&output=embed' : '',
				'location'  => $query,
			];
		}

		return $events;
	}

	/**
	 * Elementor's date picker stores "Y-m-d H:i". Dynamic tags may hand over other formats
	 * (ACF "Ymd" / "d/m/Y", a post date such as "June 12, 2027", Indonesian month names),
	 * so those are accepted too; day-first is assumed for slashed dates.
	 */
	private function parse_date( string $value, \DateTimeZone $tz ): ?\DateTimeImmutable {
		$value = trim( wp_strip_all_tags( $value ) );
		if ( '' === $value ) {
			return null;
		}
		$formats = [ 'Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d', 'Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Ymd', 'YmdHis', 'd/m/Y H:i', 'd/m/Y', 'd-m-Y H:i', 'd-m-Y', 'd.m.Y H:i', 'd.m.Y' ];
		foreach ( $formats as $format ) {
			$date = \DateTimeImmutable::createFromFormat( '!' . $format, $value, $tz );
			if ( $date && $date->format( $format ) === $value ) {
				return $date;
			}
		}

		// Free-form text: translate Indonesian month/day names, then let PHP parse it.
		$english = str_ireplace(
			[ 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember', 'Agu', 'Okt', 'Des', 'pukul', 'WIB', 'WITA', 'WIT' ],
			[ 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December', 'Aug', 'Oct', 'Dec', '', '', '', '' ],
			$value
		);
		$english = trim( (string) preg_replace( '/^(Minggu|Senin|Selasa|Rabu|Kamis|Jumat|Jum\'at|Sabtu)\s*,?\s*/i', '', $english ) );
		$english = (string) preg_replace( '/(\d{1,2})\.(\d{2})(?!\d)/', '$1:$2', $english );
		if ( '' === $english || ! preg_match( '/\d/', $english ) ) {
			return null;
		}
		try {
			return new \DateTimeImmutable( $english, $tz );
		} catch ( \Exception $e ) {
			return null;
		}
	}

	private function utc_stamp( \DateTimeImmutable $date ): string {
		return $date->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Ymd\THis\Z' );
	}

	private function google_calendar_url( string $summary, \DateTimeImmutable $start, ?\DateTimeImmutable $end, string $location, string $details ): string {
		$end = $end ?: $start->modify( '+' . self::DEFAULT_HOURS . ' hours' );

		return 'https://calendar.google.com/calendar/render?' . http_build_query(
			[
				'action'   => 'TEMPLATE',
				'text'     => $summary,
				'dates'    => $this->utc_stamp( $start ) . '/' . $this->utc_stamp( $end ),
				'location' => $location,
				'details'  => $details,
			],
			'',
			'&',
			PHP_QUERY_RFC3986
		);
	}

	private function offset_minutes( string $tz_label ): int {
		$offset = self::TIMEZONES[ $tz_label ];

		return ( '-' === $offset[0] ? -1 : 1 ) * ( (int) substr( $offset, 1, 2 ) * 60 + (int) substr( $offset, 4, 2 ) );
	}

	private function text( array $settings, string $key, string $fallback ): string {
		$value = trim( (string) ( $settings[ $key ] ?? '' ) );

		return '' !== $value ? $value : $fallback;
	}

	private function choice( $value, array $allowed, string $fallback ): string {
		return is_string( $value ) && in_array( $value, $allowed, true ) ? $value : $fallback;
	}
}
