/**
 * Site Builder: headers, footers and content templates built in Elementor,
 * and where each shows.
 *
 * Not a registry panel. Templates are posts with their own routes, and every
 * change here is saved as it is made, so nothing on this panel joins the
 * screen's save bar.
 *
 * On a store, the sidebar also lists the WooCommerce templates PowerPack Pro
 * adds. They are locked: picking one says what it does and how to get it,
 * rather than leaving the reader to guess what the upgrade includes.
 */

import { __, sprintf } from '@wordpress/i18n';
import { Fragment, useState, useEffect } from '@wordpress/element';
import { Button, Notice } from '@wordpress/components';
import { Icon, layout, lock, pencil } from '@wordpress/icons';
import { dateI18n, getSettings } from '@wordpress/date';
import PanelHead from './PanelHead';
import SiteBuilderSkeleton from './SiteBuilderSkeleton';
import ToggleSwitch from './ToggleSwitch';
import TemplateNameField from './TemplateNameField';
import NewTemplateModal from './NewTemplateModal';
import DisplayRulesModal from './DisplayRulesModal';
import { TEMPLATE_TYPE_ICONS } from '../icons';
import { upgradeUrl } from '../upgrade';
import {
	fetchSiteTemplates,
	updateSiteTemplate,
	trashSiteTemplate,
	restoreSiteTemplate,
	duplicateSiteTemplate,
	dismissSiteNotice,
} from '../api';

/**
 * Types in the order the server lists them, headers first; within a type,
 * what wins most often first.
 *
 * @param {string[]} order Type slugs in display order.
 * @return {Function} Comparator for templates.
 */
const byTypeThenPriority = ( order ) => {
	const rank = ( type ) => ( order.includes( type ) ? order.indexOf( type ) : order.length );

	return ( a, b ) => rank( a.type ) - rank( b.type ) || b.priority - a.priority || a.title.localeCompare( b.title );
};

/*
 * The last template list this screen showed. Switching screens unmounts the
 * panel, and coming back to a blank spinner while the list reloads made a
 * screen change feel like a page load; the copy shows at once and the request
 * below refreshes it.
 */
let lastData = null;

// The sidebar item last picked, kept for the same reason.
let lastFilter = 'all';

/*
 * The sidebar's headings, shown only when there is more than one. Each also
 * filters to its own types. The store group holds the locked Pro types.
 */
const GROUPS = [
	{
		key: 'site',
		label: () => __( 'Site', 'powerpack-lite-for-elementor' ),
		emptyTitle: () => __( 'No headers or footers yet', 'powerpack-lite-for-elementor' ),
		emptyText: () => __( 'Headers and footers replace your theme’s on the pages you choose.', 'powerpack-lite-for-elementor' ),
	},
	{
		key: 'content',
		label: () => __( 'Content', 'powerpack-lite-for-elementor' ),
		emptyTitle: () => __( 'No content templates yet', 'powerpack-lite-for-elementor' ),
		emptyText: () =>
			__(
				'Content templates lay out single posts and pages, archives, search results and the 404 page.',
				'powerpack-lite-for-elementor'
			),
	},
	{
		key: 'woocommerce',
		label: () => __( 'WooCommerce', 'powerpack-lite-for-elementor' ),
	},
];

/**
 * Site Builder screen.
 *
 * The URL can also name a template, as 'template-{id}', which is where
 * leaving the editor comes back to: the list opens on its type with the
 * template in view, and on its display rules while it has none. 'new' opens
 * the Add New dialog.
 *
 * @param {Object} props               Props.
 * @param {string} props.initialFilter A type to open on, from the URL.
 * @return {JSX.Element} Panel.
 */
export default function SiteBuilderPanel( { initialFilter = '' } ) {
	const cameFrom = /^template-(\d+)$/.exec( initialFilter );
	const isView = !! cameFrom || 'new' === initialFilter;

	const [ data, setData ] = useState( lastData );
	const [ error, setError ] = useState( null );
	const [ filter, setFilter ] = useState( isView ? lastFilter : initialFilter || lastFilter );
	const [ busy, setBusy ] = useState( {} );

	// False while closed, else the type the dialog starts on ('' for the first).
	const [ creating, setCreating ] = useState( 'new' === initialFilter ? '' : false );
	const [ editingRules, setEditingRules ] = useState( null );
	// The template last moved to the trash, which its notice can bring back.
	const [ trashed, setTrashed ] = useState( null );
	const [ restoring, setRestoring ] = useState( false );

	// The template whose name is being edited, and where focus goes when that ends.
	const [ renaming, setRenaming ] = useState( null );
	const [ returnFocus, setReturnFocus ] = useState( null );

	// The template the URL named, to bring into view once the list is in.
	const [ arrival, setArrival ] = useState( null );

	/*
	 * Held back for a moment, as on the Elements screen: a list that comes
	 * straight back would otherwise flash a skeleton for a single frame.
	 */
	const [ showSkeleton, setShowSkeleton ] = useState( false );

	useEffect( () => {
		const timer = setTimeout( () => setShowSkeleton( true ), 150 );

		return () => clearTimeout( timer );
	}, [] );

	useEffect( () => {
		fetchSiteTemplates()
			.then( ( response ) => {
				setData( response );

				// From the fresh list, not a cached one: it may be a template made a moment ago.
				const template = cameFrom && response.templates.find( ( item ) => String( item.id ) === cameFrom[ 1 ] );

				if ( template ) {
					setFilter( template.type );
					setArrival( template );
				}
			} )
			.catch( ( err ) => setError( err.message ) );
	}, [] ); // eslint-disable-line react-hooks/exhaustive-deps

	/*
	 * Focus first, then the rules: the dialog hands focus back to whatever
	 * had it when it opened, so closing it lands on the template's row.
	 */
	useEffect( () => {
		if ( ! arrival || ! data ) {
			return;
		}

		const link = document.querySelector( `[data-template="${ arrival.id }"] .pp-sb-name` );

		if ( link ) {
			link.scrollIntoView( { block: 'center' } );
			link.focus( { preventScroll: true } );
		}

		const definition = data.types.find( ( item ) => item.value === arrival.type );

		if ( definition && ! definition.fixedRule && ! arrival.rules.include.length ) {
			setEditingRules( arrival );
		}

		setArrival( null );
	}, [ arrival, data ] );

	// After the render: the field has to be gone, and the row may have moved under its new name.
	useEffect( () => {
		if ( returnFocus ) {
			const target = document.querySelector( returnFocus );

			if ( target ) {
				target.focus();
			}

			setReturnFocus( null );
		}
	}, [ returnFocus ] );

	useEffect( () => {
		lastData = data;
	}, [ data ] );

	useEffect( () => {
		lastFilter = filter;
	}, [ filter ] );

	if ( ! data && ! error ) {
		return showSkeleton ? <SiteBuilderSkeleton filter={ filter } /> : null;
	}

	if ( ! data ) {
		return (
			<>
				<PanelHead title={ __( 'Site Builder', 'powerpack-lite-for-elementor' ) } />
				<div className="pp-panel-body">
					<Notice status="error" isDismissible={ false }>
						{ error }
					</Notice>
				</div>
			</>
		);
	}

	const proTypes = data.proTypes || [];
	const allTypes = [ ...data.types, ...proTypes ];
	const isLocked = ( type ) => proTypes.some( ( item ) => item.value === type );
	const typeOf = ( type ) => allTypes.find( ( item ) => item.value === type ) || {};
	const typeLabel = ( type ) => typeOf( type ).label || type;

	const replace = ( template ) =>
		setData( ( previous ) => ( {
			...previous,
			templates: previous.templates.some( ( item ) => item.id === template.id )
				? previous.templates.map( ( item ) => ( item.id === template.id ? template : item ) )
				: [ ...previous.templates, template ],
		} ) );

	/**
	 * Run a write for one template, keeping its row disabled meanwhile.
	 *
	 * @param {number}   id   Template ID.
	 * @param {Function} task Returns the request promise.
	 * @return {Promise} Settles once the row is usable again.
	 */
	const run = ( id, task ) => {
		setBusy( ( previous ) => ( { ...previous, [ id ]: true } ) );
		setError( null );

		return task()
			.catch( ( err ) => setError( err.message ) )
			.finally( () => setBusy( ( previous ) => ( { ...previous, [ id ]: false } ) ) );
	};

	const toggleActive = ( template, active ) =>
		run( template.id, () => updateSiteTemplate( template.id, { active } ).then( replace ) );

	// The new name shows at once, and goes back if the save is refused.
	const rename = ( template, title ) => {
		replace( { ...template, title } );

		return run( template.id, () =>
			updateSiteTemplate( template.id, { title } )
				.then( replace )
				.catch( ( err ) => {
					replace( template );
					throw err;
				} )
		);
	};

	const duplicate = ( template ) =>
		run( template.id, () => duplicateSiteTemplate( template.id ).then( replace ) );

	const trash = ( template ) =>
		run( template.id, () =>
			trashSiteTemplate( template.id ).then( () => {
				setData( ( previous ) => ( {
					...previous,
					templates: previous.templates.filter( ( item ) => item.id !== template.id ),
				} ) );
				setTrashed( template );

				// The row and its Trash button are gone; the way back is the nearest place for focus.
				setReturnFocus( '.pp-sb-undo' );
			} )
		);

	const undoTrash = () => {
		setRestoring( true );
		setError( null );

		restoreSiteTemplate( trashed.id )
			.then( ( template ) => {
				replace( template );
				setTrashed( null );
				setReturnFocus( `[data-template="${ template.id }"] .pp-sb-name` );
			} )
			.catch( ( err ) => setError( err.message ) )
			.finally( () => setRestoring( false ) );
	};

	const dismiss = ( notice, key ) => {
		setData( ( previous ) => ( {
			...previous,
			notices: { ...previous.notices, [ key ]: [] },
		} ) );
		dismissSiteNotice( notice ).catch( () => {} );
	};

	const templates = [ ...data.templates ].sort( byTypeThenPriority( data.types.map( ( type ) => type.value ) ) );

	// A type the server no longer lists belongs to no group, so it shows under All alone.
	const groupOf = ( type ) => {
		const definition = allTypes.find( ( item ) => item.value === type );

		return definition ? definition.group || 'site' : '';
	};

	const groups = GROUPS.map( ( group ) => ( {
		...group,
		types: allTypes.filter( ( type ) => groupOf( type.value ) === group.key ),
	} ) ).filter( ( group ) => group.types.length );

	// Headings only when there is more than one.
	const grouped = groups.length > 1;

	// The URL or a previous visit may name a type this site no longer has.
	const activeGroup = grouped ? groups.find( ( group ) => group.key === filter ) : null;
	const activeType = allTypes.find( ( type ) => type.value === filter ) || null;

	// The store group and its types are Pro's: picking one shows what they are.
	const lockedView = ( activeType && isLocked( activeType.value ) ) || ( activeGroup && 'woocommerce' === activeGroup.key );

	const matches = ( template ) => {
		if ( activeType ) {
			return template.type === activeType.value;
		}

		return activeGroup ? groupOf( template.type ) === activeGroup.key : true;
	};

	const shown = templates.filter( matches );
	const count = ( type ) => templates.filter( ( item ) => item.type === type ).length;
	const groupCount = ( group ) => templates.filter( ( item ) => groupOf( item.type ) === group.key ).length;

	// What Add New starts on: the type in view, else the first of the group in view, if this edition has it.
	let newType = '';

	if ( activeType && ! isLocked( activeType.value ) ) {
		newType = activeType.value;
	} else if ( activeGroup && 'woocommerce' !== activeGroup.key ) {
		newType = activeGroup.types[ 0 ].value;
	}

	/*
	 * Types carry the icon from their card in the Add New dialog; All and the
	 * group headings have none, which keeps the headings reading as headings.
	 */
	const typeIcon = ( type ) => TEMPLATE_TYPE_ICONS[ type ] || layout;

	const navItem = ( key, label, total, modifier = '', icon = null, locked = false ) => {
		const isActive = key === ( activeType || activeGroup ? filter : 'all' );

		return (
			<button
				type="button"
				key={ key }
				className={ `pp-category-nav-item${ modifier }${ locked ? ' is-locked' : '' }${ isActive ? ' is-active' : '' }` }
				aria-current={ isActive ? 'true' : undefined }
				onClick={ () => setFilter( key ) }
			>
				{ icon && <Icon className="pp-sb-nav-icon" icon={ icon } size={ 20 } /> }
				<span className="pp-category-nav-name">{ label }</span>
				{ locked ? (
					<span className="pp-sb-pro">{ __( 'Pro', 'powerpack-lite-for-elementor' ) }</span>
				) : (
					<span className="pp-category-nav-count">{ total }</span>
				) }
			</button>
		);
	};

	const elementorProTypes = data.notices.elementorPro || [];
	const dateFormat = getSettings().formats.date;

	/**
	 * What PowerPack Pro adds to the store, for a locked type or the store group.
	 *
	 * @return {JSX.Element} The offer.
	 */
	const renderLocked = () => {
		const single = activeType && isLocked( activeType.value ) ? activeType : null;

		return (
			<div className="pp-site-builder-empty pp-sb-locked">
				<Icon className="pp-sb-empty-icon" icon={ single ? typeIcon( single.value ) : lock } size={ 40 } />
				<h3>
					{ single
						? sprintf(
								/* translators: %s: template type, e.g. "Cart" */
								__( '%s templates are part of PowerPack Pro', 'powerpack-lite-for-elementor' ),
								single.label
						  )
						: __( 'Store templates are part of PowerPack Pro', 'powerpack-lite-for-elementor' ) }
				</h3>
				<p>
					{ single
						? single.description
						: __(
								'Design your product pages, shop, cart, checkout and account pages in Elementor, and choose which products or categories each one is for.',
								'powerpack-lite-for-elementor'
						  ) }
				</p>
				<a
					className="pp-locked-offer-button"
					href={ upgradeUrl( 'site-builder-store' ) }
					target="_blank"
					rel="noopener noreferrer"
				>
					{ __( 'Upgrade to Pro', 'powerpack-lite-for-elementor' ) }
				</a>
			</div>
		);
	};

	/**
	 * What to show when the item picked in the sidebar has no templates.
	 *
	 * @return {JSX.Element} Empty state.
	 */
	const renderEmpty = () => {
		let title = __( 'No templates yet', 'powerpack-lite-for-elementor' );
		let text = __(
			'Create a header, footer or post layout, design it in Elementor, then pick the pages it replaces your theme’s on.',
			'powerpack-lite-for-elementor'
		);
		let action = __( 'Add New Template', 'powerpack-lite-for-elementor' );

		if ( activeType ) {
			/* translators: %s: template type, e.g. "Header" */
			title = sprintf( __( 'No %s templates yet', 'powerpack-lite-for-elementor' ), activeType.label );
			text = activeType.description;
			/* translators: %s: template type, e.g. "Header" */
			action = sprintf( __( 'Add %s Template', 'powerpack-lite-for-elementor' ), activeType.label );
		} else if ( activeGroup && activeGroup.emptyTitle ) {
			title = activeGroup.emptyTitle();
			text = activeGroup.emptyText();
		}

		return (
			<div className="pp-site-builder-empty">
				{ activeType && <Icon className="pp-sb-empty-icon" icon={ typeIcon( activeType.value ) } size={ 40 } /> }
				<h3>{ title }</h3>
				{ text && <p>{ text }</p> }
				<Button variant="primary" onClick={ () => setCreating( newType ) }>
					{ action }
				</Button>
			</div>
		);
	};

	return (
		<>
			<PanelHead
				title={ __( 'Site Builder', 'powerpack-lite-for-elementor' ) }
				aside={
					<Button variant="primary" onClick={ () => setCreating( newType ) }>
						{ __( 'Add New Template', 'powerpack-lite-for-elementor' ) }
					</Button>
				}
			/>

			<div className="pp-panel-body pp-panel-body--split pp-site-builder">
				<nav className="pp-category-nav pp-sb-nav" aria-label={ __( 'Template types', 'powerpack-lite-for-elementor' ) }>
					{ navItem( 'all', __( 'All templates', 'powerpack-lite-for-elementor' ), templates.length ) }
					{ groups.map( ( group ) => {
						const lockedGroup = 'woocommerce' === group.key;

						return (
							<Fragment key={ group.key }>
								{ grouped &&
									navItem( group.key, group.label(), groupCount( group ), ' is-group', null, lockedGroup ) }
								{ group.types.map( ( type ) =>
									navItem(
										type.value,
										type.plural,
										count( type.value ),
										grouped ? ' is-child' : '',
										typeIcon( type.value ),
										isLocked( type.value )
									)
								) }
							</Fragment>
						);
					} ) }
				</nav>

				<div className="pp-panel-main">
					{ error && (
						<Notice status="error" onRemove={ () => setError( null ) }>
							{ error }
						</Notice>
					) }

					{ elementorProTypes.length > 0 && (
						<Notice status="warning" onRemove={ () => dismiss( 'elementor_pro', 'elementorPro' ) }>
							<strong>
								{ sprintf(
									/* translators: %s: list of template types, e.g. "Header, Footer" */
									__( 'Elementor Pro Theme Builder also has templates for: %s', 'powerpack-lite-for-elementor' ),
									elementorProTypes.map( typeLabel ).join( ', ' )
								) }
							</strong>
							<br />
							{ __(
								'Wherever an Elementor Pro template applies, PowerPack steps aside so a page never gets two. Your templates still show everywhere else.',
								'powerpack-lite-for-elementor'
							) }
						</Notice>
					) }

					{ trashed && (
						<Notice status="success" onRemove={ () => setTrashed( null ) }>
							{ sprintf(
								/* translators: %s: template title */
								__( '“%s” moved to the trash.', 'powerpack-lite-for-elementor' ),
								trashed.title
							) }{ ' ' }
							<Button
								variant="link"
								className="pp-sb-undo"
								disabled={ restoring }
								accessibleWhenDisabled
								onClick={ undoTrash }
							>
								{ __( 'Undo', 'powerpack-lite-for-elementor' ) }
							</Button>
							<span className="pp-sb-notice-sep" aria-hidden="true">
								·
							</span>
							<a href="edit.php?post_status=trash&post_type=pp_template">
								{ __( 'View trash', 'powerpack-lite-for-elementor' ) }
							</a>
						</Notice>
					) }

					{ lockedView && renderLocked() }

					{ ! lockedView && shown.length === 0 && renderEmpty() }

					{ ! lockedView && shown.length > 0 && (
						<div className="pp-site-builder-table-wrap">
							<table className="pp-site-builder-table">
								<thead>
									<tr>
										<th scope="col">{ __( 'Template', 'powerpack-lite-for-elementor' ) }</th>
										{ /* One type in view: the sidebar already says which. */ }
										{ ! activeType && <th scope="col">{ __( 'Type', 'powerpack-lite-for-elementor' ) }</th> }
										<th scope="col">{ __( 'Display on', 'powerpack-lite-for-elementor' ) }</th>
										<th scope="col">{ __( 'Status', 'powerpack-lite-for-elementor' ) }</th>
										<th scope="col">{ __( 'Modified', 'powerpack-lite-for-elementor' ) }</th>
									</tr>
								</thead>
								<tbody>
									{ shown.map( ( template ) => {
										const isBusy = !! busy[ template.id ];
										const describe = ( rules ) => rules.map( ( rule ) => template.labels[ rule ] || rule ).join( ', ' );

										return (
											<tr key={ template.id } data-template={ template.id } className={ isBusy ? 'is-busy' : undefined }>
												<td className="pp-sb-title">
													{ renaming === template.id ? (
														<TemplateNameField
															title={ template.title }
															onSave={ ( title ) => {
																rename( template, title );
																setRenaming( null );
															} }
															onClose={ ( focusOn ) => {
																setRenaming( null );
																setReturnFocus( focusOn && `[data-template="${ template.id }"] ${ focusOn }` );
															} }
														/>
													) : (
														<>
															<a className="pp-sb-name" href={ template.editUrl }>
																{ template.title || __( '(no title)', 'powerpack-lite-for-elementor' ) }
															</a>
															<Button
																className="pp-sb-rename"
																icon={ pencil }
																iconSize={ 16 }
																disabled={ isBusy }
																label={ sprintf(
																	/* translators: %s: template title */
																	__( 'Rename “%s”', 'powerpack-lite-for-elementor' ),
																	template.title
																) }
																onClick={ () => setRenaming( template.id ) }
															/>
														</>
													) }
													{ template.behaviour.length > 0 && (
														<p className="pp-sb-behaviour">{ template.behaviour.join( ' · ' ) }</p>
													) }
													{ template.sourceMissing && (
														<p className="pp-sb-warning">
															{ __( 'The page this template showed has been deleted.', 'powerpack-lite-for-elementor' ) }
														</p>
													) }
													<div className="pp-sb-actions">
														<a href={ template.editUrl }>{ __( 'Edit with Elementor', 'powerpack-lite-for-elementor' ) }</a>
														<Button variant="link" disabled={ isBusy } onClick={ () => setEditingRules( template ) }>
															{ __( 'Display rules', 'powerpack-lite-for-elementor' ) }
														</Button>
														<Button variant="link" disabled={ isBusy } onClick={ () => duplicate( template ) }>
															{ __( 'Duplicate', 'powerpack-lite-for-elementor' ) }
														</Button>
														<Button
															variant="link"
															isDestructive
															disabled={ isBusy }
															onClick={ () => trash( template ) }
														>
															{ __( 'Trash', 'powerpack-lite-for-elementor' ) }
														</Button>
													</div>
												</td>
												{ ! activeType && (
													<td>
														<span className={ `pp-sb-type is-${ template.type }` }>
															{ typeLabel( template.type ) }
														</span>
													</td>
												) }
												<td className="pp-sb-rules">
													{ template.rules.include.length ? (
														<>
															<span>{ describe( template.rules.include ) }</span>
															{ template.rules.exclude.length > 0 && (
																<span className="pp-sb-except">
																	{ sprintf(
																		/* translators: %s: list of excluded locations */
																		__( 'Except: %s', 'powerpack-lite-for-elementor' ),
																		describe( template.rules.exclude )
																	) }
																</span>
															) }
														</>
													) : (
														<>
															<span className="pp-sb-nowhere">{ __( 'Not shown anywhere', 'powerpack-lite-for-elementor' ) }</span>
															<Button variant="link" onClick={ () => setEditingRules( template ) }>
																{ __( 'Set display rules', 'powerpack-lite-for-elementor' ) }
															</Button>
														</>
													) }
												</td>
												<td>
													<div className="pp-sb-status">
														<ToggleSwitch
															checked={ template.active }
															disabled={ isBusy }
															label={ sprintf(
																/* translators: %s: template title */
																__( 'Show “%s” on the site', 'powerpack-lite-for-elementor' ),
																template.title
															) }
															onChange={ ( active ) => toggleActive( template, active ) }
														/>
														<span className={ template.active ? 'is-active' : undefined }>
															{ template.active
																? __( 'Active', 'powerpack-lite-for-elementor' )
																: __( 'Inactive', 'powerpack-lite-for-elementor' ) }
														</span>
													</div>
												</td>
												<td>{ dateI18n( dateFormat, template.modified ) }</td>
											</tr>
										);
									} ) }
								</tbody>
							</table>
						</div>
					) }

					{ ! lockedView && shown.length > 1 && (
						<p className="pp-site-builder-foot">
							{ __(
								'When two templates match the same page, the more specific rule wins, then the most recently modified template.',
								'powerpack-lite-for-elementor'
							) }{ ' ' }
							<a href={ upgradeUrl( 'site-builder-priority' ) } target="_blank" rel="noopener noreferrer">
								{ __( 'Set a priority with PowerPack Pro', 'powerpack-lite-for-elementor' ) }
							</a>
						</p>
					) }
				</div>
			</div>

			{ false !== creating && (
				<NewTemplateModal
					types={ data.types }
					proTypes={ proTypes }
					initialType={ creating }
					onClose={ () => setCreating( false ) }
				/>
			) }

			{ editingRules && (
				<DisplayRulesModal
					template={ editingRules }
					typeLabel={ typeLabel( editingRules.type ) }
					fixedRule={ typeOf( editingRules.type ).fixedRule }
					onClose={ () => setEditingRules( null ) }
					onSaved={ ( template ) => {
						replace( template );
						setEditingRules( null );
					} }
				/>
			) }
		</>
	);
}
