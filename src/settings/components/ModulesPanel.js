/**
 * The widget library.
 *
 * Enabled state is edited here but submitted like any other setting: the value
 * of 'pp_elementor_modules' is always the COMPLETE list of enabled widget
 * names. Searching and filtering narrow what is on screen, never what is
 * submitted — which is what made the old screen's filter views hazardous.
 */

import { __, sprintf } from '@wordpress/i18n';
import { useState, useEffect, useMemo, useRef } from '@wordpress/element';
import { Notice, Button } from '@wordpress/components';
import { Icon } from '@wordpress/icons';
import { fetchModules, fetchModuleUsage } from '../api';
import { LINK_ICONS } from '../icons';
import { deriveEnabled, allWidgetNames } from '../enabled-modules';
import ToggleSwitch from './ToggleSwitch';
import PanelHead from './PanelHead';
import Section from './Section';
import ModulesSkeleton from './ModulesSkeleton';

const boot = window.ppSettingsBootstrap || {};

const KEY = 'pp_elementor_modules';

/**
 * Whether a widget is missing credentials it cannot work without.
 *
 * Only the credentials a widget genuinely needs count — flagging optional ones
 * would put a standing warning on a correctly configured site, which teaches
 * people to ignore it. The server decides which is which; this only reads the
 * answer.
 *
 * @param {Object} widget Widget from the catalogue.
 * @return {boolean} Whether to say so on the card.
 */
const needsSetup = ( widget ) =>
	!! widget.integration && widget.integration.required && ! widget.integration.configured;

/**
 * The integration control in a card header.
 *
 * Two shapes, because the two states are not equally interesting. A widget
 * still waiting for a key it cannot work without says so in words and in
 * amber, sitting alongside anything else worth reading. One that has its key
 * needs no announcement and shrinks to a cog — still there to be clicked when
 * someone wants to change the key, but not competing with the widget's own
 * name for attention.
 *
 * Never colour alone: the state that matters carries the word "Setup", and the
 * quiet state is a different shape rather than the same shape in a duller
 * grey.
 *
 * @param {Object}   props        Props.
 * @param {Object}   props.widget Widget from the catalogue.
 * @param {Function} props.onOpen Opens this widget's Integration section.
 * @return {JSX.Element} The control.
 */
function SetupFlag( { widget, onOpen } ) {
	const needed = needsSetup( widget );

	/*
	 * Says which widget, because a button reached on its own — by tab, or by a
	 * screen reader listing the buttons on the page — is otherwise one of
	 * several identical "Setup"s. The tooltip beside it does not need the
	 * name: anyone who can see the tooltip can see which card it is pinned to.
	 */
	const label = sprintf(
		needed
			? /* translators: %s: widget name. */
			  __( '%s: setup needed', 'powerpack-lite-for-elementor' )
			: /* translators: %s: widget name. */
			  __( '%s: integration settings', 'powerpack-lite-for-elementor' ),
		widget.title
	);

	const tip = needed
		? __( 'Setup needed', 'powerpack-lite-for-elementor' )
		: __( 'Integration settings', 'powerpack-lite-for-elementor' );

	return (
		<button
			type="button"
			className={ `pp-module-setup${ needed ? ' is-needed' : '' }` }
			/*
			 * No title attribute alongside the tooltip below, or a hover draws
			 * both. The one dropped is the native one: it never appears on
			 * keyboard focus, waits a second or two before it does appear, and
			 * cannot be styled to match the sidebar's.
			 */
			aria-label={ label }
			onClick={ onOpen }
		>
			<Icon icon={ LINK_ICONS.setup } size={ needed ? 12 : 16 } />
			{ needed && (
				<span className="pp-module-setup-text">
					{ __( 'Setup', 'powerpack-lite-for-elementor' ) }
				</span>
			) }

			{ /*
			  * Hidden from assistive technology, because aria-label above is
			  * already the button's name and a tooltip repeating it would be
			  * read out twice. This is the sighted half of the same message —
			  * which is why it may be the shorter wording.
			  */ }
			<span className="pp-module-setup-tip" aria-hidden="true">
				{ tip }
			</span>
		</button>
	);
}

const FILTERS = [
	{ id: 'all', label: () => __( 'All', 'powerpack-lite-for-elementor' ) },
	{ id: 'used', label: () => __( 'Used on this site', 'powerpack-lite-for-elementor' ) },
	{ id: 'notused', label: () => __( 'Not used', 'powerpack-lite-for-elementor' ) },
];

/**
 * Filters that need the usage scan before they can answer.
 *
 * These stay clickable while the scan runs: a greyed-out button with no
 * visible reason reads as broken, so picking one early shows what is
 * happening in place of the list instead.
 */
const NEEDS_USAGE = [ 'used', 'notused' ];

/**
 * The filter asked for in the URL, if any.
 *
 * The unused-widgets notice links here with `show=notused`, so it can hand
 * someone straight to the widgets it is talking about instead of dropping them
 * on the full list. Anything the filter list does not offer is ignored, as is
 * `all`, which is where the panel starts anyway.
 *
 * @return {?string} Filter id, or null for none.
 */
const requestedFilter = () => {
	try {
		const show = new URLSearchParams( window.location.search ).get( 'show' );

		return 'all' !== show && FILTERS.some( ( { id } ) => id === show ) ? show : null;
	} catch ( e ) {
		return null;
	}
};

export default function ModulesPanel( {
	settings,
	changes,
	onChange,
	panels = [],
	onNavigate,
} ) {
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( null );
	const [ search, setSearch ] = useState( '' );
	const [ filter, setFilter ] = useState( () => requestedFilter() || 'all' );
	const [ usage, setUsage ] = useState( null );
	const [ usageAttempt, setUsageAttempt ] = useState( 0 );
	const [ activeCategory, setActiveCategory ] = useState( null );
	const sectionRefs = useRef( {} );

	/*
	 * The catalogue is preloaded with the page, so it usually resolves on the
	 * first microtask — a placeholder shown unconditionally is on screen for a
	 * single frame and reads as a flicker. Holding it back means it only
	 * appears when there is actually a wait to cover.
	 */
	const [ showSkeleton, setShowSkeleton ] = useState( false );

	useEffect( () => {
		const timer = setTimeout( () => setShowSkeleton( true ), 150 );

		return () => clearTimeout( timer );
	}, [] );

	useEffect( () => {
		let cancelled = false;

		fetchModules()
			.then( ( result ) => ! cancelled && setData( result ) )
			.catch( ( err ) => ! cancelled && setError( err.message ) );

		return () => {
			cancelled = true;
		};
	}, [] );

	/*
	 * Separate from the catalogue and not awaited: classifying usage reads
	 * every Elementor document, so the catalogue must not wait for it. Keyed
	 * on the attempt so Try again can run it a second time after a failure.
	 */
	useEffect( () => {
		let cancelled = false;

		setUsage( null );

		fetchModuleUsage()
			.then( ( result ) => ! cancelled && setUsage( result ) )
			.catch( () => ! cancelled && setUsage( { available: false, used: [], notUsed: [] } ) );

		return () => {
			cancelled = true;
		};
	}, [ usageAttempt ] );

	const isDirty = Object.prototype.hasOwnProperty.call( changes, KEY );

	/**
	 * The authoritative enabled set.
	 *
	 * Order matters here — see enabled-modules.js. The catalogue is fetched
	 * once on mount, so after a save its flags are stale; the saved value has
	 * to win or the switches keep showing the pre-save state.
	 */
	const enabled = useMemo(
		() =>
			deriveEnabled( {
				isDirty,
				edited: changes[ KEY ],
				saved: settings[ KEY ],
				categories: data?.categories,
			} ),
		[ isDirty, changes, settings, data ]
	);

	const allNames = useMemo( () => allWidgetNames( data?.categories ), [ data ] );

	/*
	 * The free edition lists the paid widgets so the library reads as one
	 * library. They are searchable and grouped like any other, but every count
	 * and bulk action has to ignore them: "43/46" and "Activate All" are
	 * promises about what can be switched, and the server would drop the rest
	 * on save anyway.
	 */
	const switchable = useMemo(
		() =>
			( data?.categories || [] ).flatMap( ( category ) =>
				( category.widgets || [] )
					.filter( ( widget ) => ! widget.isPro )
					.map( ( widget ) => widget.name )
			),
		[ data ]
	);
	const usedSet = useMemo( () => new Set( usage?.used || [] ), [ usage ] );
	const usageReady = !! usage?.available;
	const usagePending = null === usage;

	// A usage view picked, or asked for in the URL, before the scan can answer
	// it. Nothing is listed until it can: "Used" would be empty and "Not used"
	// would be everything.
	const awaitingUsage = NEEDS_USAGE.includes( filter ) && ! usageReady;
	const term = search.trim().toLowerCase();

	/*
	 * Derived above the loading and error returns, because the scroll spy
	 * effect below has to run on every render — hooks cannot be conditional.
	 */
	const categories = useMemo( () => {
		if ( awaitingUsage ) {
			return [];
		}

		const matches = ( widget ) => {
			if ( term && ! widget.title.toLowerCase().includes( term ) ) {
				return false;
			}

			if ( 'used' === filter ) {
				return usedSet.has( widget.name );
			}

			if ( 'notused' === filter ) {
				return ! usedSet.has( widget.name );
			}

			return true;
		};

		return ( data?.categories || [] )
			.map( ( category ) => ( {
				...category,
				widgets: category.widgets.filter( matches ),
			} ) )
			.filter( ( category ) => category.widgets.length > 0 );
	}, [ data, term, filter, usedSet, awaitingUsage ] );

	/*
	 * What the bulk buttons act on.
	 *
	 * The toolbar's "All" means the list sitting underneath it, not the
	 * catalogue: these buttons share a row with the filters, so someone who has
	 * narrowed the library to what is not in use and then presses Deactivate
	 * All is asking about those. Acting on all of them instead is a surprise
	 * that can only be undone one switch at a time. The per-category buttons
	 * further down have always worked this way.
	 *
	 * With nothing narrowing the view this is the same set as `switchable`.
	 */
	const shownSwitchable = useMemo(
		() =>
			categories.flatMap( ( category ) =>
				category.widgets
					.filter( ( widget ) => ! widget.isPro )
					.map( ( widget ) => widget.name )
			),
		[ categories ]
	);

	const slugKey = categories.map( ( category ) => category.slug ).join( '|' );

	/**
	 * Track which category is in view, so the side list can follow the scroll.
	 *
	 * The top margin clears the sticky toolbar and the bottom one keeps the
	 * band near the top of the viewport, so the highlight changes when a
	 * heading reaches the top rather than when it merely enters the screen.
	 */
	useEffect( () => {
		const slugs = slugKey ? slugKey.split( '|' ) : [];

		if ( ! slugs.length || 'undefined' === typeof IntersectionObserver ) {
			return undefined;
		}

		const visible = new Set();

		const atBottom = () =>
			window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;

		/*
		 * Topmost wins, so scrolling up highlights the section coming back into
		 * view rather than the one leaving. Except at the bottom of the page:
		 * the last categories can never scroll up to the band's top, so there
		 * the lowest one in the band wins, and a click on the last category
		 * lights it rather than the one above.
		 */
		const update = () => {
			const inBand = slugs.filter( ( slug ) => visible.has( slug ) );
			const pick = atBottom() ? inBand[ inBand.length - 1 ] : inBand[ 0 ];

			if ( pick ) {
				setActiveCategory( pick );
			}
		};

		const observer = new IntersectionObserver(
			( entries ) => {
				entries.forEach( ( entry ) => {
					const slug = entry.target.dataset.ppSlug;

					if ( entry.isIntersecting ) {
						visible.add( slug );
					} else {
						visible.delete( slug );
					}
				} );

				update();
			},
			{ rootMargin: '-140px 0px -55% 0px', threshold: 0 }
		);

		slugs.forEach( ( slug ) => {
			const node = sectionRefs.current[ slug ];

			if ( node ) {
				observer.observe( node );
			}
		} );

		// Reaching the bottom changes nothing in the band, so the observer stays quiet; this notices it.
		let frame = 0;

		const onScroll = () => {
			if ( frame ) {
				return;
			}

			frame = window.requestAnimationFrame( () => {
				frame = 0;

				if ( atBottom() ) {
					update();
				}
			} );
		};

		window.addEventListener( 'scroll', onScroll, { passive: true } );

		return () => {
			observer.disconnect();
			window.removeEventListener( 'scroll', onScroll );
			window.cancelAnimationFrame( frame );
		};
	}, [ slugKey ] );

	/*
	 * The Integration panel may be switched off by a white label install, and
	 * the server only describes a widget's credentials to someone allowed to
	 * read them — so a link is offered only when there is somewhere to send
	 * them and something for them to do when they arrive.
	 */
	const canReachIntegration = panels.includes( 'integration' ) && !! onNavigate;

	const commit = ( set ) => onChange( KEY, Array.from( set ) );

	const toggle = ( name, on ) => {
		const next = new Set( enabled );

		if ( on ) {
			next.add( name );
		} else {
			next.delete( name );
		}

		commit( next );
	};

	const toggleMany = ( names, on ) => {
		const next = new Set( enabled );

		names.forEach( ( name ) => ( on ? next.add( name ) : next.delete( name ) ) );
		commit( next );
	};

	/**
	 * Scroll to a category.
	 *
	 * Done with refs rather than href anchors: the shell uses location.hash for
	 * panel routing, so a category anchor would knock the user to another tab.
	 */
	const scrollTo = ( slug ) => {
		sectionRefs.current[ slug ]?.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		setActiveCategory( slug );
	};

	const clearFilters = () => {
		setSearch( '' );
		setFilter( 'all' );
	};

	if ( error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ error }
			</Notice>
		);
	}

	/*
	 * A skeleton rather than a spinner: this panel is the landing screen, and
	 * the catalogue is large enough that a centred spinner reads as a stall.
	 * Laying out the shape it is about to take also stops the page jumping
	 * when the data arrives.
	 */
	if ( ! data ) {
		return showSkeleton ? <ModulesSkeleton /> : null;
	}

	const shownCount = categories.reduce( ( total, c ) => total + c.widgets.length, 0 );
	const isFiltered = !! term || 'all' !== filter;

	/*
	 * The bulk buttons name what they act on. A view alone has a name of its
	 * own, which says what the click does: "Deactivate Unused" is the clean-up
	 * the Not used view is for, and "Deactivate Used" owns up to switching off
	 * widgets that pages rely on. A search narrows any view to a set with no
	 * name, so with one the buttons say Shown, the only word that stays true.
	 * Whole strings, so each reads naturally in translation.
	 */
	const bulkLabels = {
		all: [ __( 'Activate All', 'powerpack-lite-for-elementor' ), __( 'Deactivate All', 'powerpack-lite-for-elementor' ) ],
		used: [ __( 'Activate Used', 'powerpack-lite-for-elementor' ), __( 'Deactivate Used', 'powerpack-lite-for-elementor' ) ],
		notused: [ __( 'Activate Unused', 'powerpack-lite-for-elementor' ), __( 'Deactivate Unused', 'powerpack-lite-for-elementor' ) ],
	};
	const [ activateLabel, deactivateLabel ] =
		! term && bulkLabels[ filter ]
			? bulkLabels[ filter ]
			: [ __( 'Activate Shown', 'powerpack-lite-for-elementor' ), __( 'Deactivate Shown', 'powerpack-lite-for-elementor' ) ];

	const filterCount = ( id ) => {
		if ( 'all' === id ) {
			return switchable.length;
		}

		if ( ! usageReady ) {
			return null;
		}

		return 'used' === id ? usedSet.size : switchable.length - usedSet.size;
	};

	/**
	 * A category's widget names, and how many of them are on.
	 *
	 * Counted against what is currently shown, so the numbers agree with the
	 * rows underneath them while a filter is active.
	 *
	 * @param {Object} category Category.
	 * @return {Object} names and on.
	 */
	const tally = ( category ) => {
		const names = category.widgets
			.filter( ( widget ) => ! widget.isPro )
			.map( ( widget ) => widget.name );

		return { names, on: names.filter( ( name ) => enabled.has( name ) ).length };
	};

	return (
		<>
			<PanelHead title={ __( 'Elements', 'powerpack-lite-for-elementor' ) } />

			<div className="pp-panel-body pp-panel-body--split">
				<nav className="pp-category-nav" aria-label={ __( 'Widget categories', 'powerpack-lite-for-elementor' ) }>
					{ categories.map( ( category ) => {
						const { names, on } = tally( category );
						const isActive = activeCategory === category.slug;

						return (
							<button
								type="button"
								key={ category.slug }
								className={ `pp-category-nav-item${ isActive ? ' is-active' : '' }` }
								aria-current={ isActive ? 'true' : undefined }
								onClick={ () => scrollTo( category.slug ) }
							>
								<span className="pp-category-nav-name">
									{ category.shortName || category.name }
								</span>
								{ /*
								  * A group of nothing but paid widgets has no
								  * count to give: "0/0" reads as a category
								  * where everything is switched off.
								  */ }
								{ names.length > 0 && (
									<span className="pp-category-nav-count">
										{ on }/{ names.length }
									</span>
								) }
							</button>
						);
					} ) }

					{ ! categories.length && (
						<p className="pp-category-nav-empty">
							{ __( 'No matching categories.', 'powerpack-lite-for-elementor' ) }
						</p>
					) }
				</nav>

				<div className="pp-panel-main">
					<div className="pp-toolbar">
						<div className="pp-search">
							<span className="dashicons dashicons-search" aria-hidden="true" />
							<input
								type="search"
								className="pp-search-input"
								value={ search }
								placeholder={ sprintf(
									/* translators: %d: total number of widgets. */
									__( 'Search %d widgets', 'powerpack-lite-for-elementor' ),
									allNames.length
								) }
								aria-label={ __( 'Search widgets', 'powerpack-lite-for-elementor' ) }
								autoComplete="off"
								onChange={ ( event ) => setSearch( event.target.value ) }
							/>
							{ search && (
								<button
									type="button"
									className="pp-search-clear"
									aria-label={ __( 'Clear search', 'powerpack-lite-for-elementor' ) }
									onClick={ () => setSearch( '' ) }
								>
									<span className="dashicons dashicons-no-alt" aria-hidden="true" />
								</button>
							) }
						</div>

						<div
							className="pp-seg"
							role="group"
							aria-label={ __( 'Filter widgets by use', 'powerpack-lite-for-elementor' ) }
						>
							{ FILTERS.map( ( item ) => {
								const count = filterCount( item.id );
								const scanning = NEEDS_USAGE.includes( item.id ) && usagePending;

								return (
									<button
										type="button"
										key={ item.id }
										className={ `pp-seg-btn${ filter === item.id ? ' is-active' : '' }` }
										aria-pressed={ filter === item.id }
										title={
											scanning
												? __( 'Checking which widgets your pages use…', 'powerpack-lite-for-elementor' )
												: undefined
										}
										onClick={ () => setFilter( item.id ) }
									>
										{ item.label() }
										{ null !== count && <span className="pp-seg-n">{ count }</span> }
										{ scanning && <span className="pp-seg-pending" aria-hidden="true" /> }
									</button>
								);
							} ) }
						</div>

						{ /*
						  * The wording follows the scope (see bulkLabels). While
						  * a filter or a search is narrowing the library, "All"
						  * would be a promise about the whole catalogue that the
						  * button no longer keeps. The difference is invisible
						  * afterwards too, because the widgets it did not touch
						  * are the ones off screen.
						  */ }
						<div className="pp-toolbar-actions">
							<Button
								variant="tertiary"
								disabled={ ! shownSwitchable.length }
								onClick={ () => toggleMany( shownSwitchable, true ) }
							>
								{ activateLabel }
							</Button>
							<Button
								variant="tertiary"
								disabled={ ! shownSwitchable.length }
								onClick={ () => toggleMany( shownSwitchable, false ) }
							>
								{ deactivateLabel }
							</Button>
						</div>
					</div>

					{ isFiltered && ! awaitingUsage && (
						<p className="pp-filter-summary">
							{ sprintf(
								/* translators: 1: matching widgets, 2: total widgets. */
								__( 'Showing %1$d of %2$d widgets.', 'powerpack-lite-for-elementor' ),
								shownCount,
								allNames.length
							) }{ ' ' }
							<Button variant="link" onClick={ clearFilters }>
								{ __( 'Clear filters', 'powerpack-lite-for-elementor' ) }
							</Button>
						</p>
					) }

					{ /*
					  * A live region, so a screen reader hears the wait and
					  * then the outcome without having to go looking for it.
					  */ }
					{ awaitingUsage && (
						<div className="pp-empty" role="status">
							{ usagePending ? (
								<>
									<div className="pp-empty-mark" aria-hidden="true">
										<span className="pp-seg-pending" />
									</div>
									<div className="pp-empty-title">
										{ __( 'Checking which widgets your pages use', 'powerpack-lite-for-elementor' ) }
									</div>
									<p className="pp-empty-desc">
										{ __(
											'PowerPack is looking through your Elementor pages. The list will appear here as soon as it is ready.',
											'powerpack-lite-for-elementor'
										) }
									</p>
								</>
							) : (
								<>
									<div className="pp-empty-mark" aria-hidden="true">
										<span className="dashicons dashicons-warning" />
									</div>
									<div className="pp-empty-title">
										{ __( 'Widget usage could not be checked', 'powerpack-lite-for-elementor' ) }
									</div>
									<p className="pp-empty-desc">
										{ __(
											'Make sure Elementor is active, then try again. You can still browse and switch widgets from the All view.',
											'powerpack-lite-for-elementor'
										) }
									</p>
									<div className="pp-empty-actions">
										<Button
											variant="secondary"
											onClick={ () => setUsageAttempt( ( n ) => n + 1 ) }
										>
											{ __( 'Try again', 'powerpack-lite-for-elementor' ) }
										</Button>
										<Button variant="tertiary" onClick={ clearFilters }>
											{ __( 'Show all widgets', 'powerpack-lite-for-elementor' ) }
										</Button>
									</div>
								</>
							) }
						</div>
					) }

					{ ! categories.length && ! awaitingUsage && (
						<div className="pp-empty">
							<div className="pp-empty-mark" aria-hidden="true">
								<span className="dashicons dashicons-search" />
							</div>
							<div className="pp-empty-title">
								{ term
									? sprintf(
											/* translators: %s: search term. */
											__( 'No widget matches “%s”', 'powerpack-lite-for-elementor' ),
											search.trim()
									  )
									: __( 'Nothing to show', 'powerpack-lite-for-elementor' ) }
							</div>
							<p className="pp-empty-desc">
								{ 'notused' === filter
									? __( 'Every widget is in use somewhere on this site.', 'powerpack-lite-for-elementor' )
									: __(
											'Try a shorter word, or have a look at the Extensions panel. Some features add controls to elements you already use instead of adding a widget.',
											'powerpack-lite-for-elementor'
									  ) }
							</p>
							<Button variant="secondary" onClick={ clearFilters }>
								{ __( 'Clear filters', 'powerpack-lite-for-elementor' ) }
							</Button>
						</div>
					) }

					{ categories.map( ( category ) => {
						const { names, on } = tally( category );
						const allOn = names.length > 0 && on === names.length;

						return (
							<Section
								key={ category.slug }
								slug={ category.slug }
								sectionRef={ ( node ) => ( sectionRefs.current[ category.slug ] = node ) }
								title={ category.name }
								count={ names.length ? `${ on }/${ names.length }` : null }
								actions={
									names.length ? (
										<button
											type="button"
											className="button toggle-all-widgets"
											onClick={ () => toggleMany( names, ! allOn ) }
										>
											{ allOn
												? __( 'Deactivate All', 'powerpack-lite-for-elementor' )
												: __( 'Activate All', 'powerpack-lite-for-elementor' ) }
										</button>
									) : null
								}
							>
								<div className="pp-modules">
									{ category.widgets.map( ( widget ) => (
										<div
											className={ `pp-modules-table-element${
												widget.isPro ? ' is-pro' : ''
											}` }
											key={ widget.name }
										>
											<div className="pp-modules-table-element-content">
												<div className="pp-modules-table-element-header">
													<span className="pp-module-icon">
														<i className={ widget.icon } aria-hidden="true" />
													</span>
													{ /*
													  * The header's right-hand side,
													  * empty on most cards. What sits
													  * here is status — what state this
													  * widget is in — as against the
													  * footer, which is where its links
													  * live. The footer also has no
													  * room: two labelled links already
													  * fill it at the narrowest column,
													  * so a third one wrapped, and a
													  * grid row is as tall as its
													  * tallest card.
													  */ }
													<div className="pp-module-flags">
														{ /*
														  * A deprecated widget is listed
														  * only while the site still has
														  * it on, and cannot be dropped
														  * onto a page any more, so this
														  * card is the only warning the
														  * user gets before the widget
														  * goes.
														  */ }
														{ widget.isDeprecated && (
															<span
																className="pp-module-deprecated"
																title={ __(
																	'This widget is no longer maintained and will be removed in a future version.',
																	'powerpack-lite-for-elementor'
																) }
															>
																{ __( 'Deprecated', 'powerpack-lite-for-elementor' ) }
															</span>
														) }

														{ canReachIntegration && widget.integration && (
															<SetupFlag
																widget={ widget }
																onOpen={ () =>
																	onNavigate(
																		'integration',
																		widget.integration.section
																	)
																}
															/>
														) }
													</div>
												</div>
												<div className="pp-modules-table-element-name">
													{ widget.title }
												</div>
											</div>

											<div className="pp-modules-table-element-footer">
												<div className="pp-modules-table-element-footer-links">
													{ widget.demo && (
														<a
															href={ widget.demo }
															className="pp-module-link pp-module-demo"
															target="_blank"
															rel="noopener noreferrer"
														>
															<Icon icon={ LINK_ICONS.demo } size={ 16 } />
															<span className="pp-module-link-text">
																{ __( 'Demo', 'powerpack-lite-for-elementor' ) }
															</span>
														</a>
													) }

													{ widget.docs && (
														<a
															href={ widget.docs }
															className="pp-module-link pp-module-docs"
															target="_blank"
															rel="noopener noreferrer"
														>
															<Icon icon={ LINK_ICONS.docs } size={ 16 } />
															<span className="pp-module-link-text">
																{ __( 'Docs', 'powerpack-lite-for-elementor' ) }
															</span>
														</a>
													) }
												</div>

												{ /*
												  * A link, not a badge: it has
												  * somewhere to go, and a label
												  * saying "Pro" beside a switch
												  * you cannot use would only say
												  * why it is disabled.
												  */ }
												{ widget.isPro ? (
													<a
														className="pp-module-pro"
														href={ boot.upgradeUrl || '#' }
														target="_blank"
														rel="noopener noreferrer"
													>
														{ __( 'Pro', 'powerpack-lite-for-elementor' ) }
													</a>
												) : (
													<ToggleSwitch
														checked={ enabled.has( widget.name ) }
														label={ widget.title }
														onChange={ ( checked ) => toggle( widget.name, checked ) }
													/>
												) }
											</div>
										</div>
									) ) }
								</div>
							</Section>
						);
					} ) }
				</div>
			</div>
		</>
	);
}
