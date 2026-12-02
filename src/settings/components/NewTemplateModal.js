/**
 * Name a new template, pick its type, and open it in Elementor.
 *
 * The type is a set of radio buttons drawn as cards: one choice from a few,
 * which is what a radio group is, and the arrow keys move between them for
 * free.
 *
 * On a store, the WooCommerce types PowerPack Pro adds are shown below,
 * locked. They are plain text rather than disabled radios: a disabled control
 * is still announced as one, and these are not choices here, only a preview.
 *
 * It also asks where the template should show, starting on the place most
 * templates of the type go, such as Entire site for a header. A type that
 * often covers several places, such as Single for posts and pages, gets a
 * multi-select instead of the dropdown. A type that belongs on one page, such
 * as 404 Page, asks nothing: it goes there.
 *
 * A template given a place starts switched off and goes live when it is
 * published in Elementor, so the site never shows a half-designed header.
 * Exceptions are left to the Display rules dialog.
 */

import { __ } from '@wordpress/i18n';
import { useState, useEffect } from '@wordpress/element';
import { Button, FormTokenField, Modal, Notice, SelectControl, Spinner, TextControl } from '@wordpress/components';
import { Icon, layout } from '@wordpress/icons';
import { createSiteTemplate, fetchRuleOptions } from '../api';
import { TEMPLATE_TYPE_ICONS } from '../icons';
import { upgradeUrl } from '../upgrade';

/*
 * Rule options per type, kept for the visit: each takes a request that can
 * run to seconds on a slow host, and they do not change while the screen is
 * open.
 */
const placeOptions = {};

/**
 * The places a new template of a type can go, without the ones only Pro sets.
 *
 * @param {string} type Template type.
 * @return {Promise<Array|false>} Option groups, or false.
 */
const loadPlaces = ( type ) =>
	fetchRuleOptions( type )
		.then( ( response ) =>
			response.groups
				.map( ( group ) => ( { ...group, options: group.options.filter( ( option ) => ! option.pro ) } ) )
				.filter( ( group ) => group.options.length )
		)
		.catch( () => false );

export default function NewTemplateModal( { types, proTypes = [], initialType = '', onClose } ) {
	const [ title, setTitle ] = useState( '' );
	const [ type, setType ] = useState( () => {
		if ( types.some( ( item ) => item.value === initialType ) ) {
			return initialType;
		}

		return types[ 0 ] ? types[ 0 ].value : '';
	} );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState( null );

	const [ ruleOptions, setRuleOptions ] = useState( () => ( { ...placeOptions } ) );

	// Where each type should show, once changed from its default; empty for nowhere yet.
	const [ places, setPlaces ] = useState( {} );

	const selected = types.find( ( item ) => item.value === type );
	const asksPlace = !! selected && ! selected.fixedRule;

	// Every type at once, so switching between them never waits.
	useEffect( () => {
		let live = true;

		types
			.filter( ( item ) => ! item.fixedRule && undefined === placeOptions[ item.value ] )
			.forEach( ( item ) =>
				loadPlaces( item.value ).then( ( groups ) => {
					// A failure is not kept, so the next time the dialog opens it asks again.
					if ( groups ) {
						placeOptions[ item.value ] = groups;
					}

					if ( live ) {
						setRuleOptions( ( previous ) => ( { ...previous, [ item.value ]: groups } ) );
					}
				} )
			);

		return () => {
			live = false;
		};
	}, [] ); // eslint-disable-line react-hooks/exhaustive-deps

	const groupsForType = ruleOptions[ type ];
	const offered = groupsForType ? groupsForType.flatMap( ( group ) => group.options.map( ( option ) => option.value ) ) : [];
	const suggested = selected && offered.includes( selected.defaultRule ) ? [ selected.defaultRule ] : [];

	// A Single template often covers several post types, so it takes a list; other types take one place.
	const multiple = !! selected && !! selected.multiplePlaces;

	let chosen = [];

	if ( asksPlace && groupsForType ) {
		chosen = undefined !== places[ type ] ? places[ type ] : suggested;
	}

	const choose = ( next ) => setPlaces( ( previous ) => ( { ...previous, [ type ]: next } ) );

	const flatOptions = groupsForType ? groupsForType.flatMap( ( group ) => group.options ) : [];

	/*
	 * The multi-select works in visible names, so each place needs one of its
	 * own. Two plugins can both call a post type "Templates": those get the
	 * rule after them.
	 */
	const tokenFor = ( option ) =>
		flatOptions.filter( ( other ) => other.label === option.label ).length > 1
			? `${ option.label } (${ option.value })`
			: option.label;

	const tokens = flatOptions.map( ( option ) => ( { token: tokenFor( option ), value: option.value } ) );

	const chooseTokens = ( next ) =>
		choose(
			next
				.map( ( item ) => ( 'string' === typeof item ? item : item.value ) )
				.map( ( token ) => tokens.find( ( item ) => item.token === token ) )
				.filter( Boolean )
				.map( ( item ) => item.value )
		);

	// Places that are allowed but easy to regret, such as every page for a Single template.
	const placeWarnings = flatOptions
		.filter( ( option ) => option.warning && chosen.includes( option.value ) )
		.map( ( option ) => option.warning );

	const groups = [
		{ key: 'site', label: __( 'Site', 'powerpack-lite-for-elementor' ) },
		{ key: 'content', label: __( 'Content', 'powerpack-lite-for-elementor' ) },
	]
		.map( ( group ) => ( { ...group, types: types.filter( ( item ) => ( item.group || 'site' ) === group.key ) } ) )
		.filter( ( group ) => group.types.length );

	// Headings once there is more than one group, the locked store one included.
	const grouped = groups.length > 1 || proTypes.length > 0;

	const create = ( event ) => {
		event.preventDefault();
		setSaving( true );
		setError( null );

		createSiteTemplate( type, title.trim(), chosen.length ? { include: chosen, exclude: [] } : null )
			.then( ( template ) => {
				// Stays in the saving state: the page is about to change.
				window.location.href = template.editUrl;
			} )
			.catch( ( err ) => {
				setError( err.message );
				setSaving( false );
			} );
	};

	return (
		<Modal
			title={ __( 'Add New Template', 'powerpack-lite-for-elementor' ) }
			onRequestClose={ onClose }
			className="pp-sb-modal"
			size="medium"
		>
			<form onSubmit={ create }>
				{ error && (
					<Notice status="error" isDismissible={ false }>
						{ error }
					</Notice>
				) }

				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Template name', 'powerpack-lite-for-elementor' ) }
					value={ title }
					placeholder={ __( 'e.g. Main Header', 'powerpack-lite-for-elementor' ) }
					onChange={ setTitle }
				/>

				{ /*
				  * One radio group across the headings, so the arrow keys still
				  * move through every type. The headings only sort the cards.
				  */ }
				<fieldset className="pp-sb-types">
					<legend>{ __( 'Type', 'powerpack-lite-for-elementor' ) }</legend>
					{ groups.map( ( group ) => (
						<div key={ group.key } className="pp-sb-type-group">
							{ grouped && <h3 className="pp-sb-type-group-title">{ group.label }</h3> }
							<div className="pp-sb-type-cards">
								{ group.types.map( ( item ) => (
									<label
										key={ item.value }
										className={ `pp-sb-type-card${ type === item.value ? ' is-selected' : '' }` }
									>
										<input
											type="radio"
											name="pp-sb-type"
											value={ item.value }
											checked={ type === item.value }
											onChange={ () => setType( item.value ) }
										/>
										<Icon
											className="pp-sb-type-icon"
											icon={ TEMPLATE_TYPE_ICONS[ item.value ] || layout }
											size={ 24 }
										/>
										<span>{ item.label }</span>
									</label>
								) ) }
							</div>
						</div>
					) ) }
				</fieldset>

				{ proTypes.length > 0 && (
					<div className="pp-sb-type-group is-locked">
						<h3 className="pp-sb-type-group-title">
							{ __( 'WooCommerce', 'powerpack-lite-for-elementor' ) }{ ' ' }
							<span className="pp-sb-pro">{ __( 'Pro', 'powerpack-lite-for-elementor' ) }</span>
						</h3>
						<ul className="pp-sb-type-cards">
							{ proTypes.map( ( item ) => (
								<li key={ item.value } className="pp-sb-type-card is-locked">
									<Icon
										className="pp-sb-type-icon"
										icon={ TEMPLATE_TYPE_ICONS[ item.value ] || layout }
										size={ 24 }
									/>
									<span>{ item.label }</span>
								</li>
							) ) }
						</ul>
						<p className="pp-sb-modal-note">
							{ __( 'Store templates for product pages, the shop, cart, checkout and account pages.', 'powerpack-lite-for-elementor' ) }{ ' ' }
							<a href={ upgradeUrl( 'site-builder-new' ) } target="_blank" rel="noopener noreferrer">
								{ __( 'Upgrade to Pro', 'powerpack-lite-for-elementor' ) }
							</a>
						</p>
					</div>
				) }

				{ asksPlace && multiple && undefined === groupsForType && (
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Where should it show?', 'powerpack-lite-for-elementor' ) }
						value=""
						disabled
						options={ [ { value: '', label: __( 'Loading…', 'powerpack-lite-for-elementor' ) } ] }
						onChange={ () => {} }
					/>
				) }

				{ asksPlace && multiple && false === groupsForType && (
					<p className="pp-sb-modal-note">
						{ __(
							'The places could not be loaded. Create the template, then set them in Display rules.',
							'powerpack-lite-for-elementor'
						) }
					</p>
				) }

				{ asksPlace && multiple && groupsForType && (
					<FormTokenField
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						__experimentalExpandOnFocus
						__experimentalShowHowTo={ false }
						className="pp-sb-places"
						label={ __( 'Where should it show?', 'powerpack-lite-for-elementor' ) }
						placeholder={ chosen.length ? '' : __( 'Choose post types', 'powerpack-lite-for-elementor' ) }
						value={ tokens.filter( ( item ) => chosen.includes( item.value ) ).map( ( item ) => item.token ) }
						suggestions={ tokens.map( ( item ) => item.token ) }
						maxSuggestions={ tokens.length }
						__experimentalValidateInput={ ( token ) => tokens.some( ( item ) => item.token === token ) }
						onChange={ chooseTokens }
					/>
				) }

				{ asksPlace && ! multiple && (
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Where should it show?', 'powerpack-lite-for-elementor' ) }
						value={ chosen[ 0 ] || '' }
						disabled={ ! groupsForType }
						onChange={ ( next ) => choose( next ? [ next ] : [] ) }
					>
						{ undefined === groupsForType && <option value="">{ __( 'Loading…', 'powerpack-lite-for-elementor' ) }</option> }
						{ undefined !== groupsForType && <option value="">{ __( 'Nowhere yet', 'powerpack-lite-for-elementor' ) }</option> }
						{ ( groupsForType || [] ).map( ( group ) => (
							<optgroup key={ group.label } label={ group.label }>
								{ group.options.map( ( option ) => (
									<option key={ option.value } value={ option.value }>
										{ option.label }
									</option>
								) ) }
							</optgroup>
						) ) }
					</SelectControl>
				) }

				{ placeWarnings.map( ( warning ) => (
					<Notice key={ warning } status="warning" isDismissible={ false } className="pp-sb-rule-warning">
						{ warning }
					</Notice>
				) ) }

				<p className="pp-sb-modal-note">
					{ selected &&
						selected.fixedRule &&
						__(
							'This template starts switched off, so the page stays as it is until you turn the template on.',
							'powerpack-lite-for-elementor'
						) }
					{ asksPlace &&
						chosen.length > 0 &&
						__(
							'It goes live when you publish it in Elementor. Add exceptions later, in Display rules.',
							'powerpack-lite-for-elementor'
						) }
					{ asksPlace &&
						! chosen.length &&
						__(
							'It shows nowhere until you give it display rules, so your site stays as it is.',
							'powerpack-lite-for-elementor'
						) }
				</p>

				<div className="pp-sb-modal-actions">
					<Button variant="tertiary" onClick={ onClose } disabled={ saving }>
						{ __( 'Cancel', 'powerpack-lite-for-elementor' ) }
					</Button>
					<Button
						variant="primary"
						type="submit"
						disabled={ saving || ! type || ( asksPlace && undefined === groupsForType ) }
					>
						{ saving ? <Spinner /> : __( 'Create and edit with Elementor', 'powerpack-lite-for-elementor' ) }
					</Button>
				</div>
			</form>
		</Modal>
	);
}
