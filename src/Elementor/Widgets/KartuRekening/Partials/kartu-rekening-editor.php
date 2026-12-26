<?php
/**
 * Editor twin of kartu-rekening.php, as an Underscore template. Keep the two in step.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var array $data */
?>
<#
var kr = <?php echo wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON inside a script template ?>;
var str = function ( value ) { return 'string' === typeof value || 'number' === typeof value ? String( value ).trim() : ''; };
var esc = function ( value ) { return _.escape( value ).replace( /&amp;(#\d+|#x[\da-f]+|[a-z]\w*);/gi, '&$1;' ); };
var plain = function ( value ) {
	value = str( value );
	if ( ! /[<&]/.test( value ) ) { return value; }
	var body = new DOMParser().parseFromString( value, 'text/html' ).body;
	body.querySelectorAll( 'script,style' ).forEach( function ( node ) { node.remove(); } );
	return body.textContent.trim();
};
var text = function ( key ) { return str( settings[ key ] ) || kr.text[ key ]; };
var choice = function ( value, allowed ) { return -1 !== allowed.indexOf( value ) ? value : allowed[0]; };
var isUrl = function ( value ) { return /^(https?:)?\/\//i.test( value ); };
var fileLabel = function ( url ) {
	var name = url.replace( /[?#].*$/, '' ).split( '/' ).pop();
	try { name = decodeURIComponent( name ); } catch ( error ) {}
	return name.replace( /\.[^.]*$/, '' ).replace( /([-_ ](\d+x\d+|scaled|\d{1,2}))+$/i, '' ).replace( /^(logo|icon|ikon)[-_ ]+|[-_ ]+(logo|icon|ikon)$/gi, '' ).replace( /[-_]/g, ' ' ).trim();
};
var find = function ( value ) {
	var key = ( isUrl( value ) ? fileLabel( value ) : value ).toLowerCase().replace( /[^a-z0-9]/g, '' ).replace( /^(pt)?(bank)?(?=.)/, '' ).replace( /(.)(perserotbk|persero|tbk|bank)$/, '$1' );
	return key && _.has( kr.index, key ) ? kr.index[ key ] : '';
};

var theme = _.has( kr.themeLogos, settings.theme ) ? settings.theme : 'brand';
var layout = choice( settings.layout, kr.layouts );
var logoStyle = choice( settings.logo_style, kr.logoStyles );
var logoBase = kr.base + ( 'solid' === logoStyle ? '' : kr.themeLogos[ theme ] );
var titleTag = -1 !== kr.titleTags.indexOf( settings.title_tag ) ? settings.title_tag : 'h2';
var cards = [];

_.each( settings.accounts, function ( row ) {
	var dynamic = plain( row.bank_dynamic );
	var hasTag = !! ( row.__dynamic__ && row.__dynamic__.bank_dynamic );
	var slug = dynamic || hasTag ? find( dynamic ) : row.bank;
	var bank = _.has( kr.banks, slug ) ? kr.banks[ slug ] : null;
	var isQr = !! bank && 'qr' === bank[1];
	var number = isQr ? '' : plain( row.number );
	if ( ! isQr && ! number ) { return; }

	var copy = /^\+?[\d\s.\-]+$/.test( number ) ? number.replace( /[\s.\-]/g, '' ) : number;
	if ( 'yes' === settings.group_digits && /^\d+$/.test( copy ) ) { number = copy.replace( /(\d{4})(?=\d)/g, '$1 ' ); }

	var name = bank ? bank[0] : ( dynamic || plain( row.bank_name ) );
	var upload = row.logo ? str( row.logo.url ) : '';
	if ( ! bank && isUrl( dynamic ) ) {
		name = fileLabel( dynamic );
		upload = upload || dynamic;
	}

	cards.push( {
		id: str( row._id ).replace( /[^\w-]/g, '' ),
		title: plain( row.card_title ),
		bank: name,
		logo: upload || ( bank ? logoBase + slug + '.svg' : '' ),
		size: ! upload && bank ? [ bank[3], bank[4] ] : null,
		plain: bank ? kr.base + slug + '.svg' : '',
		color: bank ? bank[2] : '',
		label: text( bank && 'wallet' === bank[1] ? 'label_wallet' : 'label_account' ),
		number: number,
		copy: copy,
		owner: plain( row.owner ),
		isQr: isQr,
		qr: isQr && row.qr_image ? str( row.qr_image.url ) : ''
	} );
} );

if ( cards.length ) {
	var isStack = 'stack' === layout && cards.length > 1;
	// Drawn already stacked: every change redraws the widget, and waiting for the script would flash the plain list.
	var stackStyle = function ( i ) {
		return isStack ? '--kr-order:' + i + ';--kr-place:' + Math.min( i, 3 ) + ';z-index:' + ( cards.length - i ) + ';' + ( i > 3 ? 'opacity:0;' : '' ) : '';
	};
	var expands = isStack && 'expand' === settings.stack_action;
	var hint = isStack && ! expands ? str( settings.stack_hint ) : '';
	var title = str( settings.title );
	var subtitle = str( settings.subtitle );
	var qrHelp = str( settings.qr_help );
	var question = str( settings.confirm_question );
	var phone = plain( settings.confirm_phone ).replace( /\?[^]*$|[^\d+]/g, '' ).replace( /^(?:\+?62)?0+|^(?=8)/, '62' );
	var confirm = 'yes' === settings.show_confirm ? {
		phone: /^\+?\d{9,15}$/.test( phone ) ? phone.replace( '+', '' ) : '',
		title: text( 'confirm_button' ),
		message: text( 'confirm_message' ),
		texts: _.mapObject( kr.text.confirm_texts, function ( fallback, key ) {
			var value = settings[ 'confirm_text_' + key ];
			return 'string' === typeof value && ( value.trim() || 'optional' === key || 'note' === key ) ? value.trim() : fallback;
		} ),
		nominal: 'yes' === settings.confirm_amount,
		ucapan: 'yes' === settings.confirm_wish,
		accounts: cards.map( function ( card ) { return [ card.bank, card.owner, card.plain ]; } )
	} : null;
	var icon = function ( value, fallback ) {
		if ( ! value || ! value.value ) { return fallback; }
		var drawn = elementor.helpers.renderIcon( view, value, { 'aria-hidden': 'true' }, 'i', 'object' );
		return drawn && drawn.rendered && drawn.value ? drawn.value : '';
	};
	var copyIcon = icon( settings.copy_icon, '<svg viewBox="0 0 24 24" focusable="false"><rect x="2.5" y="2.5" width="13.5" height="13.5" rx="3.5" opacity=".45"/><rect x="8" y="8" width="13.5" height="13.5" rx="3.5"/></svg>' );
	var doneIcon = icon( settings.copied_icon, '<svg viewBox="0 0 24 24" focusable="false"><circle cx="12" cy="12" r="10"/><path class="apeiron-kartu-rekening__tick" d="m7.6 12.4 3 3 5.8-6.2"/></svg>' );
	var saveIcon = '<span class="apeiron-kartu-rekening__icon apeiron-kartu-rekening__icon--line" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M12 4v11m-5-4.5 5 4.5 5-4.5M5 20h14"/></svg></span>';
#>
<div class="apeiron-kartu-rekening apeiron-kartu-rekening--{{ layout }} apeiron-kartu-rekening--{{ 'custom' === theme ? 'brand' : theme }} apeiron-kartu-rekening--logo-{{ logoStyle }} {{ 'yes' === settings.show_pattern ? 'has-pattern' : '' }}{{ isStack ? ' is-stacked' : '' }}" id="apeiron-kartu-rekening-{{ view.getID() }}" data-apeiron-kartu-rekening="{{ layout }}" data-reveal="no" data-shine="{{ 'yes' === settings.shine_effect ? 'yes' : 'no' }}" data-label-copied="{{{ esc( text( 'label_copied' ) ) }}}" data-label-saved="<?php esc_attr_e( 'Tersimpan', 'apeiron-kit' ); ?>" data-label-failed="<?php esc_attr_e( 'Gagal menyalin. Tekan lama nomornya untuk menyalin.', 'apeiron-kit' ); ?>">
	<# if ( title || subtitle ) { #>
		<div class="apeiron-kartu-rekening__header">
			<# if ( title ) { #>
				<{{ titleTag }} class="apeiron-kartu-rekening__title">{{{ esc( title ) }}}</{{ titleTag }}>
			<# } #>
			<# if ( subtitle ) { #>
				<p class="apeiron-kartu-rekening__subtitle">{{{ esc( subtitle ).replace( /\r?\n/g, '<br />\n' ) }}}</p>
			<# } #>
		</div>
	<# } #>

	<div class="apeiron-kartu-rekening__cards"<# if ( isStack ) { #> style="--kr-behind:{{ Math.min( cards.length - 1, 3 ) }};--kr-last:{{ cards.length - 1 }}"<# } #>>
		<# _.each( cards, function ( card, i ) { #>
			<article class="apeiron-kartu-rekening__card{{ card.isQr ? ' apeiron-kartu-rekening__card--qr' : '' }}{{ isStack && 0 === i ? ' is-open' : '' }}{{ card.id ? ' elementor-repeater-item-' + card.id : '' }}" style="--kr-index:{{ i }};{{ card.color ? '--kr-brand:' + card.color + ';' : '' }}{{ stackStyle( i ) }}">
				<div class="apeiron-kartu-rekening__head">
					<span class="apeiron-kartu-rekening__card-title">{{{ esc( card.title ) }}}</span>
					<# if ( card.logo ) { #>
						<span class="apeiron-kartu-rekening__logo"><img src="{{ card.logo }}" alt="{{{ esc( card.bank ) }}}"<# if ( card.size ) { #> width="{{ card.size[0] }}" height="{{ card.size[1] }}" style="--kr-logo-w:{{ card.size[0] }}px;--kr-logo-h:{{ card.size[1] }}px"<# } #> decoding="sync"></span>
					<# } else if ( card.bank ) { #>
						<span class="apeiron-kartu-rekening__logo apeiron-kartu-rekening__logo--text">{{{ esc( card.bank ) }}}</span>
					<# } #>
				</div>

				<# if ( card.isQr ) { #>
				<div class="apeiron-kartu-rekening__body apeiron-kartu-rekening__body--qr">
					<# if ( card.qr ) { #>
						<button type="button" class="apeiron-kartu-rekening__qr" aria-label="{{{ esc( text( 'label_view' ) ) }}}" data-qr="{{ card.qr }}" data-owner="{{{ esc( card.owner ) }}}"><img src="{{ card.qr }}" alt="{{{ esc( ( kr.text.qris + ' ' + card.owner ).trim() ) }}}" decoding="sync"></button>
					<# } else { #>
						<span class="apeiron-kartu-rekening__qr apeiron-kartu-rekening__qr--empty"><?php esc_html_e( 'Unggah Gambar QR', 'apeiron-kit' ); ?></span>
					<# } #>
					<div class="apeiron-kartu-rekening__qr-info">
						<div class="apeiron-kartu-rekening__owner">
							<# if ( card.owner ) { #>
								<div class="apeiron-kartu-rekening__label">{{{ esc( text( 'label_owner' ) ) }}}</div>
								<div class="apeiron-kartu-rekening__name">{{{ esc( card.owner ) }}}</div>
							<# } #>
						</div>
						<# if ( card.qr ) { #>
							<button type="button" class="apeiron-kartu-rekening__copy apeiron-kartu-rekening__view">
								<span class="apeiron-kartu-rekening__icon apeiron-kartu-rekening__icon--line" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M4 8V5a1 1 0 0 1 1-1h3m8 0h3a1 1 0 0 1 1 1v3m0 8v3a1 1 0 0 1-1 1h-3m-8 0H5a1 1 0 0 1-1-1v-3M8 12h8"/></svg></span>
								<span class="apeiron-kartu-rekening__copy-text">{{{ esc( text( 'label_view' ) ) }}}</span>
							</button>
							<button type="button" class="apeiron-kartu-rekening__copy apeiron-kartu-rekening__save">
								{{{ saveIcon }}}
								<span class="apeiron-kartu-rekening__copy-text">{{{ esc( text( 'label_save' ) ) }}}</span>
							</button>
						<# } #>
					</div>
				</div>
				<# } else { #>
				<div class="apeiron-kartu-rekening__body">
					<div class="apeiron-kartu-rekening__main">
						<div>
							<div class="apeiron-kartu-rekening__label apeiron-kartu-rekening__label--number">{{{ esc( card.label ) }}}</div>
							<div class="apeiron-kartu-rekening__number">{{{ esc( card.number ) }}}</div>
						</div>
						<# if ( 'yes' === settings.show_chip ) { #>
							<svg class="apeiron-kartu-rekening__chip" viewBox="0 0 38 28" aria-hidden="true" focusable="false"><rect width="38" height="28" rx="6"/><path d="M0 10h12M0 18h12M26 10h12M26 18h12M12 0v28M26 0v28M12 14h14"/></svg>
						<# } #>
					</div>
					<div class="apeiron-kartu-rekening__foot">
						<div class="apeiron-kartu-rekening__owner">
							<# if ( card.owner ) { #>
								<div class="apeiron-kartu-rekening__label">{{{ esc( text( 'label_owner' ) ) }}}</div>
								<div class="apeiron-kartu-rekening__name">{{{ esc( card.owner ) }}}</div>
							<# } #>
						</div>
						<button type="button" class="apeiron-kartu-rekening__copy" data-copy="{{{ esc( card.copy ) }}}" aria-label="{{{ esc( ( text( 'label_copy' ) + ' ' + card.label + ' ' + card.bank ).trim() ) }}}">
							<span class="apeiron-kartu-rekening__icon apeiron-kartu-rekening__icon--copy" aria-hidden="true">{{{ copyIcon }}}</span>
							<span class="apeiron-kartu-rekening__icon apeiron-kartu-rekening__icon--done" aria-hidden="true">{{{ doneIcon }}}</span>
							<span class="apeiron-kartu-rekening__copy-text">{{{ esc( text( 'label_copy' ) ) }}}</span>
						</button>
					</div>
				</div>
				<# } #>
				<span class="apeiron-kartu-rekening__edge" aria-hidden="true"></span>
			</article>
		<# } ); #>
	</div>

	<# if ( isStack || ( 'slide' === layout && cards.length > 1 ) ) { #>
		<div class="apeiron-kartu-rekening__dots"{{ expands ? ' hidden' : '' }}>
			<# _.each( cards, function ( card, i ) { #>
				<button type="button" class="apeiron-kartu-rekening__dot" aria-label="{{{ esc( ( kr.text.card.replace( '%d', i + 1 ) + ' ' + card.bank ).trim() ) }}}"{{{ 0 === i ? ' aria-current="true"' : '' }}}></button>
			<# } ); #>
		</div>
	<# } #>

	<# if ( expands ) { #>
		<button type="button" class="apeiron-kartu-rekening__toggle" aria-expanded="false" data-open="{{{ esc( text( 'label_expand' ) ) }}}" data-close="{{{ esc( text( 'label_collapse' ) ) }}}">{{{ esc( text( 'label_expand' ) ) }}}</button>
	<# } #>
	<# if ( hint ) { #>
		<p class="apeiron-kartu-rekening__hint">{{{ esc( hint ) }}}</p>
	<# } #>
	<# if ( confirm ) { #>
		<div class="apeiron-kartu-rekening__confirm" data-confirm="{{ JSON.stringify( confirm ) }}">
			<# if ( question ) { #>
				<p class="apeiron-kartu-rekening__confirm-question">{{{ esc( question ) }}}</p>
			<# } #>
			<button type="button" class="apeiron-kartu-rekening__confirm-button">
				<span class="apeiron-kartu-rekening__icon" aria-hidden="true">{{{ icon( settings.confirm_icon, '<?php echo $this->whatsapp_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG ?>' ) }}}</span>
				<span>{{{ esc( confirm.title ) }}}</span>
			</button>
			<# if ( ! confirm.phone ) { #>
				<p class="apeiron-kartu-rekening__confirm-question"><?php esc_html_e( 'Isi Nomor WhatsApp agar tombol ini tampil ke tamu.', 'apeiron-kit' ); ?></p>
			<# } #>
		</div>
		<?php require __DIR__ . '/konfirmasi-transfer.php'; ?>
	<# } #>
	<# if ( _.some( cards, function ( card ) { return card.qr; } ) ) { #>
		<dialog class="apeiron-kartu-rekening__sheet" aria-label="{{{ esc( kr.text.qris ) }}}">
			<div class="apeiron-kartu-rekening__sheet-top">
				<img src="{{ kr.base }}qris.svg" alt="QRIS" width="70" height="26" loading="lazy">
				<button type="button" class="apeiron-kartu-rekening__close" aria-label="<?php esc_attr_e( 'Tutup', 'apeiron-kit' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
			</div>
			<img class="apeiron-kartu-rekening__sheet-qr" alt="{{{ esc( kr.text.qris ) }}}">
			<p class="apeiron-kartu-rekening__sheet-name"></p>
			<button type="button" class="apeiron-kartu-rekening__sheet-save">
				{{{ saveIcon }}}
				<span class="apeiron-kartu-rekening__copy-text">{{{ esc( text( 'label_save' ) ) }}}</span>
			</button>
			<# if ( qrHelp ) { #>
				<p class="apeiron-kartu-rekening__sheet-help">{{{ esc( qrHelp ) }}}</p>
			<# } #>
		</dialog>
	<# } #>
	<div class="apeiron-kartu-rekening__status" role="status" aria-live="polite"></div>
</div>
<# } #>
