<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var array  $settings */
/** @var array  $events */
/** @var array  $flags */
/** @var array  $labels */
/** @var bool   $use_tabs */
/** @var string $uid */
/** @var string $title_tag */
/** @var string $render_attributes */
$title    = trim( (string) ( $settings['title'] ?? '' ) );
$subtitle = trim( (string) ( $settings['subtitle'] ?? '' ) );
$icons    = [
	'clock'     => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M12 7.5V12l3 2" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>',
	'pin'       => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><circle cx="12" cy="10" r="2.4" fill="none" stroke="currentColor" stroke-width="1.7"/></svg>',
	'note'      => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3.5l1.9 5.1 5.1 1.9-5.1 1.9L12 17.5l-1.9-5.1L5 10.5l5.1-1.9z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M18.5 16.5l.7 1.8 1.8.7-1.8.7-.7 1.8-.7-1.8-1.8-.7 1.8-.7z" fill="currentColor"/></svg>',
	'calendar'  => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3.5" y="5" width="17" height="15.5" rx="3" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M3.5 10h17M8 3v4M16 3v4M12 13v4.5M9.75 15.25h4.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>',
	'direction' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20.5 3.5L3.5 10.6l7 2.4 2.4 7z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>',
	'map'       => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3.5 6.5l5.5-2 6 2 5.5-2v13l-5.5 2-6-2-5.5 2z M9 4.5v13M15 6.5v13" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>',
	'copy'      => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="8.5" y="8.5" width="11" height="11" rx="2.5" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M15.5 8.5V6a2.5 2.5 0 0 0-2.5-2.5H6A2.5 2.5 0 0 0 3.5 6v7A2.5 2.5 0 0 0 6 15.5h2.5" fill="none" stroke="currentColor" stroke-width="1.7"/></svg>',
	'google'    => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3.5" y="3.5" width="17" height="17" rx="3.5" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M8 9.5h8M8 13h8M8 16.5h5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>',
	'download'  => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 4v11m0 0l-4.5-4.5M12 15l4.5-4.5M5 19.5h14" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>',
];
$svg_allowed = [
	'svg'    => [ 'viewbox' => true, 'aria-hidden' => true, 'focusable' => true ],
	'path'   => [ 'd' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true ],
	'circle' => [ 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ],
	'rect'   => [ 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ],
];
$icon = static function ( string $name ) use ( $icons, $svg_allowed ): void {
	echo wp_kses( $icons[ $name ], $svg_allowed );
};
?>
<div <?php echo $render_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elementor escapes render attributes ?>>
	<?php if ( '' !== $title || '' !== $subtitle ) : ?>
		<div class="apeiron-detail-acara__header">
			<?php if ( '' !== $title ) : ?>
				<<?php echo esc_html( $title_tag ); ?> class="apeiron-detail-acara__title"><?php echo esc_html( $title ); ?></<?php echo esc_html( $title_tag ); ?>>
			<?php endif; ?>
			<?php if ( '' !== $subtitle ) : ?>
				<p class="apeiron-detail-acara__subtitle"><?php echo esc_html( $subtitle ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $use_tabs ) : ?>
		<div class="apeiron-detail-acara__tabs" role="tablist">
			<span class="apeiron-detail-acara__tab-indicator" aria-hidden="true"></span>
			<?php foreach ( $events as $i => $event ) : ?>
				<button type="button" class="apeiron-detail-acara__tab<?php echo 0 === $i ? ' is-active' : ''; ?>" role="tab" id="<?php echo esc_attr( $uid . '-tab-' . $event['key'] ); ?>" aria-controls="<?php echo esc_attr( $uid . '-' . $event['key'] ); ?>" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>" tabindex="<?php echo 0 === $i ? '0' : '-1'; ?>">
					<?php echo esc_html( '' !== $event['name'] ? $event['name'] : sprintf( /* translators: %d: event number */ __( 'Acara %d', 'apeiron-kit' ), $i + 1 ) ); ?>
				</button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="apeiron-detail-acara__events">
		<?php foreach ( $events as $i => $event ) : ?>
			<article
				class="apeiron-detail-acara__ticket<?php echo ! $use_tabs || 0 === $i ? ' is-active' : ''; ?>"
				id="<?php echo esc_attr( $uid . '-' . $event['key'] ); ?>"
				<?php if ( $use_tabs ) : ?>
					role="tabpanel" aria-labelledby="<?php echo esc_attr( $uid . '-tab-' . $event['key'] ); ?>" <?php echo 0 === $i ? '' : 'hidden'; ?>
				<?php endif; ?>
				data-start="<?php echo esc_attr( (string) $event['start_ms'] ); ?>"
				data-end="<?php echo esc_attr( (string) $event['end_ms'] ); ?>"
				data-start-utc="<?php echo esc_attr( $event['start_utc'] ); ?>"
				data-end-utc="<?php echo esc_attr( $event['end_utc'] ); ?>"
				data-summary="<?php echo esc_attr( $event['summary'] ); ?>"
				data-location="<?php echo esc_attr( $event['location'] ); ?>"
				data-details="<?php echo esc_attr( $event['note'] ); ?>"
				style="--da-index:<?php echo (int) $i; ?>"
			>
				<?php if ( 'banner' === $layout ) : ?>
					<span class="apeiron-detail-acara__binding" aria-hidden="true"><?php echo str_repeat( '<i></i>', 2 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup ?></span>
				<?php endif; ?>
				<div class="apeiron-detail-acara__stub">
					<?php if ( '' !== $event['day'] ) : ?>
						<span class="apeiron-detail-acara__weekday"><?php echo esc_html( $event['weekday'] ); ?></span>
						<span class="apeiron-detail-acara__day"><?php echo esc_html( $event['day'] ); ?></span>
						<span class="apeiron-detail-acara__month"><?php echo esc_html( $event['month'] ); ?></span>
						<span class="apeiron-detail-acara__year"><?php echo esc_html( $event['year'] ); ?></span>
					<?php else : ?>
						<span class="apeiron-detail-acara__weekday"><?php esc_html_e( 'Tanggal', 'apeiron-kit' ); ?></span>
						<span class="apeiron-detail-acara__day">—</span>
					<?php endif; ?>
				</div>
				<span class="apeiron-detail-acara__perf" aria-hidden="true"></span>

				<div class="apeiron-detail-acara__body">
					<div class="apeiron-detail-acara__top">
						<?php if ( '' !== $event['name'] ) : ?>
							<h3 class="apeiron-detail-acara__name">
								<?php if ( ! empty( $event['icon']['value'] ) ) : ?>
									<span class="apeiron-detail-acara__name-icon"><?php \Elementor\Icons_Manager::render_icon( $event['icon'], [ 'aria-hidden' => 'true' ] ); ?></span>
								<?php endif; ?>
								<?php echo esc_html( $event['name'] ); ?>
							</h3>
						<?php endif; ?>
						<?php if ( $flags['status'] && $event['start_ms'] ) : ?>
							<span class="apeiron-detail-acara__status" data-status hidden></span>
						<?php endif; ?>
					</div>

					<ul class="apeiron-detail-acara__meta">
						<?php if ( '' !== $event['time'] ) : ?>
							<li><span class="apeiron-detail-acara__meta-icon"><?php $icon( 'clock' ); ?></span><span><?php echo esc_html( $event['time'] ); ?></span></li>
						<?php endif; ?>
						<?php if ( '' !== $event['venue'] || '' !== $event['address'] ) : ?>
							<li>
								<span class="apeiron-detail-acara__meta-icon"><?php $icon( 'pin' ); ?></span>
								<span>
									<?php if ( '' !== $event['venue'] ) : ?>
										<strong class="apeiron-detail-acara__venue"><?php echo esc_html( $event['venue'] ); ?></strong>
									<?php endif; ?>
									<?php if ( '' !== $event['address'] ) : ?>
										<span class="apeiron-detail-acara__address"><?php echo nl2br( esc_html( $event['address'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped before nl2br ?></span>
									<?php endif; ?>
								</span>
							</li>
						<?php endif; ?>
						<?php if ( '' !== $event['note'] ) : ?>
							<li class="apeiron-detail-acara__note"><span class="apeiron-detail-acara__meta-icon"><?php $icon( 'note' ); ?></span><span><?php echo esc_html( $event['note'] ); ?></span></li>
						<?php endif; ?>
					</ul>

					<?php
					$has_calendar  = $flags['calendar'] && '' !== $event['google'];
					$has_direction = $flags['direction'] && '' !== $event['direction'];
					$has_map       = $flags['map'] && '' !== $event['embed'];
					$has_copy      = $flags['copy'] && '' !== $event['location'];
					?>
					<?php if ( $has_calendar || $has_direction || $has_map || $has_copy ) : ?>
						<div class="apeiron-detail-acara__actions">
							<?php if ( $has_calendar ) : ?>
								<div class="apeiron-detail-acara__calendar">
									<button type="button" class="apeiron-detail-acara__btn apeiron-detail-acara__btn--primary" data-action="calendar" aria-expanded="false" aria-haspopup="true">
										<?php $icon( 'calendar' ); ?><span><?php echo esc_html( $labels['calendar'] ); ?></span>
									</button>
									<div class="apeiron-detail-acara__menu" role="menu" hidden>
										<a class="apeiron-detail-acara__menu-item" role="menuitem" href="<?php echo esc_url( $event['google'] ); ?>" target="_blank" rel="noopener"><?php $icon( 'google' ); ?><span><?php esc_html_e( 'Google Calendar', 'apeiron-kit' ); ?></span></a>
										<button type="button" class="apeiron-detail-acara__menu-item" role="menuitem" data-action="ics"><?php $icon( 'download' ); ?><span><?php esc_html_e( 'iPhone / Outlook (.ics)', 'apeiron-kit' ); ?></span></button>
									</div>
								</div>
							<?php endif; ?>
							<?php if ( $has_direction ) : ?>
								<a class="apeiron-detail-acara__btn" href="<?php echo esc_url( $event['direction'] ); ?>" target="_blank" rel="noopener"><?php $icon( 'direction' ); ?><span><?php echo esc_html( $labels['direction'] ); ?></span></a>
							<?php endif; ?>
							<?php if ( $has_map ) : ?>
								<button type="button" class="apeiron-detail-acara__btn" data-action="map" aria-expanded="false" aria-controls="<?php echo esc_attr( $uid . '-map-' . $event['key'] ); ?>"><?php $icon( 'map' ); ?><span data-map-label><?php echo esc_html( $labels['map'] ); ?></span></button>
							<?php endif; ?>
							<?php if ( $has_copy ) : ?>
								<button type="button" class="apeiron-detail-acara__btn apeiron-detail-acara__btn--icon" data-action="copy" data-copy="<?php echo esc_attr( $event['location'] ); ?>" aria-label="<?php echo esc_attr( $labels['copy'] ); ?>" title="<?php echo esc_attr( $labels['copy'] ); ?>"><?php $icon( 'copy' ); ?></button>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php if ( $has_map ) : ?>
						<div class="apeiron-detail-acara__map" id="<?php echo esc_attr( $uid . '-map-' . $event['key'] ); ?>" data-src="<?php echo esc_url( $event['embed'] ); ?>" data-title="<?php echo esc_attr( $event['location'] ); ?>">
							<div class="apeiron-detail-acara__map-inner"></div>
						</div>
					<?php endif; ?>
				</div>
			</article>
		<?php endforeach; ?>
	</div>

	<?php if ( $use_tabs ) : ?>
		<div class="apeiron-detail-acara__dots" aria-hidden="true">
			<?php foreach ( $events as $i => $event ) : ?>
				<span class="apeiron-detail-acara__dot<?php echo 0 === $i ? ' is-active' : ''; ?>"></span>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="apeiron-detail-acara__toast" role="status" aria-live="polite"></div>
</div>
