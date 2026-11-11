/**
 * Settings screen shell: screens, navigation, dirty tracking, and saving.
 *
 * Saving submits only what changed. That is not an optimisation — it is what
 * makes it impossible for one panel to blank another panel's options, which is
 * the failure mode the old self-posting form had.
 */

import { __, sprintf, _n } from '@wordpress/i18n';
import { useState, useEffect, useCallback, useRef } from '@wordpress/element';
import { Button, Notice, Spinner, Snackbar } from '@wordpress/components';
import { Icon } from '@wordpress/icons';
import { speak } from '@wordpress/a11y';
import { fetchSettings, saveSettings, fetchTemplates } from '../api';
import { PANELS, FIELD_META } from '../panels';
import { PANEL_ICONS } from '../icons';
import SettingsPanel from './SettingsPanel';
import ModulesPanel from './ModulesPanel';
import WelcomePanel from './WelcomePanel';
import LicensePanel from './LicensePanel';
import WhiteLabelPanel from './WhiteLabelPanel';
import SiteBuilderPanel from './SiteBuilderPanel';

const boot = window.ppSettingsBootstrap || {};

/**
 * Panels that are not driven by the generic renderer.
 *
 * 'group' is the registry group the panel's settings live in, where that
 * differs from the panel key. The key is what the URL shows, so it follows the
 * tab's name rather than the internal one: the widget library stores its list
 * in an option called 'modules', but nothing on screen has ever used that word.
 */
const SPECIAL = {
	welcome: { title: () => __( 'Welcome', 'powerpack-lite-for-elementor' ) },
	elements: { title: () => __( 'Elements', 'powerpack-lite-for-elementor' ), group: 'modules' },
	license: { title: () => __( 'License', 'powerpack-lite-for-elementor' ) },
	white_label: { title: () => __( 'White Label', 'powerpack-lite-for-elementor' ) },

	// The key PowerPack Pro uses, so links into it work in both editions.
	header_footer: { title: () => __( 'Site Builder', 'powerpack-lite-for-elementor' ) },
};

/** Navigation order, by group key. */
const ORDER = [
	'welcome',
	'elements',
	'header_footer',
	'extensions',
	'integration',
	'advanced',
	'license',
	'white_label',
];

/*
 * Panels with no settings behind them. Welcome reads the other panels; Site
 * Builder works in templates, not options; License and White Label show what
 * the paid edition offers and are not editable here. They are always in the
 * nav, because there is no group to gate them on.
 */
const PREVIEW_ONLY = [ 'welcome', 'header_footer', 'license', 'white_label' ];

/**
 * The screens in the PowerPack admin menu and the panels each one shows.
 *
 * Every screen mounts this app. Moving to a panel that belongs to another
 * screen happens in place, and the address bar and the highlighted menu item
 * are brought into line afterwards rather than reloading the page.
 */
const PAGES = boot.pages || { home: { slug: 'powerpack-settings', url: '', panels: ORDER } };

// The top-level menu's element, which WordPress names after the menu slug.
const MENU_ID = 'toplevel_page_powerpack-settings';

const pageOf = ( panel ) =>
	Object.keys( PAGES ).find( ( key ) => PAGES[ key ].panels.includes( panel ) ) || 'home';

const pageKeyBySlug = ( slug ) => Object.keys( PAGES ).find( ( key ) => PAGES[ key ].slug === slug );

/**
 * Whether a click on a link should switch screens in place. Modified clicks
 * (new tab, new window) and other buttons are left to the browser.
 *
 * @param {MouseEvent} event Click.
 * @return {boolean} True for a plain left click.
 */
const isPlainClick = ( event ) =>
	! event.defaultPrevented && 0 === event.button && ! event.metaKey && ! event.ctrlKey && ! event.shiftKey && ! event.altKey;

/**
 * Tab names from links written before the hash routing, as '?tab=modules',
 * that do not match a panel key. Sent from PHP, which maps the same links.
 */
const LEGACY_TABS = boot.legacyTabs || {};

/**
 * What the URL is asking for.
 *
 * The hash names a panel, and may name a view within it — '#integration/instagram-feed'.
 * With no hash, an old '?tab=' is honoured, and failing that the screen opens
 * on its own first panel.
 *
 * @return {Object} panel, a key from ORDER, and view.
 */
const routeFromHash = () => {
	const [ panel, view ] = window.location.hash.replace( /^#/, '' ).split( '/' );

	if ( ORDER.includes( panel ) ) {
		return { panel, view: view || '' };
	}

	const query = new URLSearchParams( window.location.search );
	const tab = query.get( 'tab' );
	const legacy = LEGACY_TABS[ tab ] || tab;

	if ( legacy && ORDER.includes( legacy ) ) {
		return { panel: legacy, view: '' };
	}

	/*
	 * The screen the address bar names now, not the one the page loaded as:
	 * Back to another screen's first panel arrives with no hash at all.
	 */
	const page = PAGES[ pageKeyBySlug( query.get( 'page' ) ) || boot.currentPage ];

	return { panel: page ? page.panels[ 0 ] : 'welcome', view: '' };
};

/**
 * Mark the WordPress menu item for a screen as the current one.
 *
 * WordPress highlights the screen the page loaded as, and the app can move to
 * another screen's panel without a load, so it repeats the job here.
 *
 * @param {string} slug Page slug of the screen now showing.
 */
const highlightMenu = ( slug ) => {
	const menu = document.getElementById( MENU_ID );

	if ( ! menu ) {
		return;
	}

	menu.querySelectorAll( '.wp-submenu li' ).forEach( ( item ) => {
		const link = item.querySelector( 'a' );
		const on = !! link && new URL( link.href, window.location.href ).searchParams.get( 'page' ) === slug;

		item.classList.toggle( 'current', on );

		if ( link ) {
			link.classList.toggle( 'current', on );

			if ( on ) {
				link.setAttribute( 'aria-current', 'page' );
			} else {
				link.removeAttribute( 'aria-current' );
			}
		}
	} );
};

export default function App() {
	const [ payload, setPayload ] = useState( null );
	const [ changes, setChanges ] = useState( {} );
	const [ templates, setTemplates ] = useState( {} );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState( null );
	const [ toast, setToast ] = useState( null );
	const [ route, setRoute ] = useState( routeFromHash );

	// The save bar animates both ways, so it has to outlive the state that
	// summons it: on the way out it stays mounted until the slide finishes.
	const [ saveBar, setSaveBar ] = useState( { mounted: false, leaving: false } );
	const lastDirtyCount = useRef( 0 );
	const noticesSlot = useRef( null );

	// Per screen, the panel last shown there. Kept across screen switches.
	const lastPanel = useRef( {} );
	const lastScreen = useRef( null );

	useEffect( () => {
		fetchSettings()
			.then( setPayload )
			.catch( ( err ) => setError( err.message ) );
	}, [] );

	/*
	 * WordPress fires admin_notices above the whole screen, which on this page
	 * puts our own notices over the header rather than under it. PHP renders
	 * them hidden at the top of the wrap and this moves the node into place.
	 *
	 * Moved rather than re-serialised through the bootstrap: a notice is markup
	 * this plugin already generated, and passing it through JSON only to inject
	 * it back with dangerouslySetInnerHTML would add an escaping decision with
	 * nothing to gain. React does not render children into the slot, so nothing
	 * here contends with it.
	 *
	 * Runs on every render because the slot only exists once the settings have
	 * loaded, and the first render is the loading spinner.
	 */
	useEffect( () => {
		const source = document.querySelector( '.pp-settings-wrap > .pp-settings-notices' );

		if ( source && noticesSlot.current && source.parentNode !== noticesSlot.current ) {
			noticesSlot.current.appendChild( source );
			source.removeAttribute( 'hidden' );
		}
	} );

	/*
	 * Follow the URL, not just read it once on mount. Without this the browser
	 * Back button leaves the previous panel on screen, and pasting a link with a
	 * hash into an already-open tab does nothing. popstate covers both, and Back
	 * between screens, which changes the query rather than the hash.
	 *
	 * Unsaved edits survive the switch: they live in `changes`, which spans
	 * panels, so navigating away and back loses nothing.
	 */
	useEffect( () => {
		const onPopState = () => setRoute( routeFromHash() );

		window.addEventListener( 'popstate', onPopState );

		return () => window.removeEventListener( 'popstate', onPopState );
	}, [] );

	/*
	 * Switch to another screen in place.
	 *
	 * A screen with tabs reopens on the tab last used, as a reload never could.
	 * Choosing the screen already showing does nothing, as it should not throw
	 * away the tab you are on.
	 */
	const openScreen = useCallback( ( key ) => {
		const page = PAGES[ key ];

		if ( key === lastScreen.current ) {
			return;
		}

		const panel = lastPanel.current[ key ] || page.panels[ 0 ];

		window.history.pushState( null, '', page.url + ( panel === page.panels[ 0 ] ? '' : `#${ panel }` ) );
		setRoute( { panel, view: '' } );
	}, [] );

	/*
	 * PowerPack's items in the WordPress menu are links to separate admin
	 * pages, and following one reloads the whole admin. Every one of those
	 * pages is this app, so a plain click is handled here and the screen
	 * changes in place. Links to anything else are left to the browser.
	 */
	useEffect( () => {
		const menu = document.getElementById( MENU_ID );

		if ( ! menu ) {
			return undefined;
		}

		const onClick = ( event ) => {
			if ( ! isPlainClick( event ) ) {
				return;
			}

			const link = event.target.closest( 'a' );

			if ( ! link || ! menu.contains( link ) ) {
				return;
			}

			const key = pageKeyBySlug( new URL( link.href, window.location.href ).searchParams.get( 'page' ) );

			if ( ! key ) {
				return;
			}

			event.preventDefault();
			openScreen( key );
		};

		menu.addEventListener( 'click', onClick );

		return () => menu.removeEventListener( 'click', onClick );
	}, [ openScreen ] );

	// Template pickers declare which collection they need; fetch each once.
	useEffect( () => {
		if ( ! payload ) {
			return;
		}

		const needed = new Set();

		Object.keys( payload.fields ).forEach( ( key ) => {
			const meta = FIELD_META[ key ];
			if ( meta?.templates ) {
				needed.add( meta.templates );
			}
		} );

		needed.forEach( ( type ) => {
			if ( templates[ type ] ) {
				return;
			}

			fetchTemplates( type )
				.then( ( result ) =>
					setTemplates( ( previous ) => ( { ...previous, [ type ]: result.groups } ) )
				)
				.catch( () =>
					setTemplates( ( previous ) => ( { ...previous, [ type ]: [] } ) )
				);
		} );
	}, [ payload ] ); // eslint-disable-line react-hooks/exhaustive-deps

	/*
	 * Which panels exist and which one shows. Worked out ahead of the loading
	 * returns, so the effect below can follow the panel actually on screen.
	 */
	const settings = payload ? payload.settings || {} : {};
	const fields = payload ? payload.fields || {} : {};

	const value = ( key ) =>
		Object.prototype.hasOwnProperty.call( changes, key ) ? changes[ key ] : settings[ key ];

	const hidden = new Set();

	if ( value( 'hide_integration_tab' ) === 'on' ) {
		hidden.add( 'integration' );
	}

	if ( settings.hide_wl_settings === 'on' ) {
		hidden.add( 'white_label' );
	}

	const available = ! payload ? [] : ORDER.filter( ( key ) => {
		if ( hidden.has( key ) ) {
			return false;
		}

		if ( PREVIEW_ONLY.includes( key ) ) {
			return true;
		}

		if ( SPECIAL[ key ] ) {
			return payload.groups.includes( SPECIAL[ key ].group || key );
		}

		return payload.groups.includes( key );
	} );

	// A hidden panel falls back to another on the same screen before leaving it.
	const sameScreen = available.find( ( key ) => pageOf( key ) === pageOf( route.panel ) );
	const current = available.includes( route.panel ) ? route.panel : sameScreen || available[ 0 ];
	const panel = PANELS.find( ( item ) => item.group === current );

	// The screens to offer: a screen with nothing left to show goes.
	const screens = Object.keys( PAGES ).filter( ( key ) => available.some( ( item ) => pageOf( item ) === key ) );
	const screen = pageOf( current );

	// Only the Settings screen holds more than one panel, so only it gets the tab list.
	const screenPanels = available.filter( ( key ) => pageOf( key ) === pageOf( current ) );

	/*
	 * Keep the address bar, the WordPress menu and the browser tab on the
	 * screen of the panel actually showing, which is not always the one asked
	 * for: a panel that is hidden or missing falls back to another. Opening
	 * Integration from Home ends on the Settings screen's URL with Settings
	 * highlighted, as a click on that menu item would.
	 *
	 * The hash names the panel only when it is not the screen's first, and
	 * never carries a view: a view is an instruction, not a location, so
	 * reloading later does not silently re-apply it. replaceState, so this
	 * adds no history entry of its own.
	 */
	useEffect( () => {
		const key = pageOf( current );
		const page = PAGES[ key ];

		if ( ! current || ! page || ! page.url ) {
			return;
		}

		lastPanel.current[ key ] = current;
		highlightMenu( page.slug );

		/*
		 * A reload would have retitled the tab and told a screen reader a new
		 * page arrived. On first load WordPress has titled the screen it loaded
		 * as, which is wrong when the link named another screen's panel.
		 */
		const shown = null === lastScreen.current ? boot.currentPage : lastScreen.current;

		if ( key !== shown ) {
			document.title = page.documentTitle;
		}

		if ( null !== lastScreen.current && key !== lastScreen.current ) {
			/* translators: %s: screen name, e.g. "Settings" */
			speak( sprintf( __( '%s screen', 'powerpack-lite-for-elementor' ), page.title ) );
		}

		lastScreen.current = key;

		// Kept: the Elements panel reads its filter from ?show=, which a reload must still find.
		const keep = new URLSearchParams( window.location.search ).get( 'show' );
		const base = keep && 'elements' === current ? `${ page.url }&show=${ encodeURIComponent( keep ) }` : page.url;
		const target = base + ( current === page.panels[ 0 ] ? '' : `#${ current }` );

		if ( new URL( target, window.location.href ).href !== window.location.href ) {
			window.history.replaceState( null, '', target );
		}
	}, [ current, route ] );

	const dirtyCount = Object.keys( changes ).length;

	// Computed here rather than beside the markup so the animation effect below
	// runs on every render, ahead of the loading and error returns.
	const wantSaveBar = dirtyCount > 0 && 'license' !== route.panel;

	useEffect( () => {
		if ( wantSaveBar ) {
			setSaveBar( { mounted: true, leaving: false } );
			return undefined;
		}

		let timer;

		setSaveBar( ( previous ) => {
			if ( ! previous.mounted ) {
				return previous;
			}

			// Keep it on screen until the slide-out finishes.
			timer = setTimeout( () => setSaveBar( { mounted: false, leaving: false } ), 200 );

			return { mounted: true, leaving: true };
		} );

		return () => clearTimeout( timer );
	}, [ wantSaveBar ] );

	// Guard against losing edits to a stray navigation.
	useEffect( () => {
		if ( ! dirtyCount ) {
			return undefined;
		}

		const warn = ( event ) => {
			event.preventDefault();
			event.returnValue = '';
		};

		window.addEventListener( 'beforeunload', warn );

		return () => window.removeEventListener( 'beforeunload', warn );
	}, [ dirtyCount ] );

	const onChange = useCallback( ( key, value ) => {
		setChanges( ( previous ) => ( { ...previous, [ key ]: value } ) );
	}, [] );

	/*
	 * pushState rather than assigning the hash: a hash change fires popstate,
	 * which would route a second time. The route effect then tidies the URL to
	 * the panel's own screen.
	 */
	const navigate = ( key, view = '' ) => {
		const { pathname, search } = window.location;

		window.history.pushState( null, '', `${ pathname }${ search }#${ view ? `${ key }/${ view }` : key }` );
		setRoute( { panel: key, view } );
	};

	const save = async () => {
		if ( ! dirtyCount ) {
			return;
		}

		setSaving( true );
		setError( null );

		try {
			const result = await saveSettings( changes );

			setPayload( result );
			setChanges( {} );

			const ignored = Object.keys( result.skipped || {} ).length;

			setToast(
				ignored
					? sprintf(
							/* translators: %d: number of fields that were not saved. */
							_n(
								'Settings saved. %d field was left unchanged.',
								'Settings saved. %d fields were left unchanged.',
								ignored,
								'powerpack-lite-for-elementor'
							),
							ignored
					  )
					: __( 'Settings saved.', 'powerpack-lite-for-elementor' )
			);
		} catch ( err ) {
			setError( err.message );
		}

		setSaving( false );
	};

	if ( error && ! payload ) {
		return (
			<div className="pp-settings">
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			</div>
		);
	}

	if ( ! payload ) {
		return (
			<div className="pp-settings pp-settings--loading">
				<Spinner />
			</div>
		);
	}

	// Hold the last real count so the label does not blink to zero mid-exit.
	if ( dirtyCount > 0 ) {
		lastDirtyCount.current = dirtyCount;
	}

	const shownDirtyCount = dirtyCount > 0 ? dirtyCount : lastDirtyCount.current;

	return (
		<div className={ `pp-settings${ saveBar.mounted ? ' has-save-bar' : '' }` }>
			<div className="pp-admin-settings-header">
				<div className="pp-admin-settings-head">
					<h1>
						{ ! boot.hideLogo && (
							<span className="ppicon-powerpack-small" aria-hidden="true" />
						) }
						<span>{ boot.adminLabel || 'PowerPack' }</span>

						{ /*
						  * The gaps between these are drawn by flexbox, which
						  * leaves the heading's text as one run — "PowerPack
						  * v2.13.5" to anything reading it rather than looking
						  * at it. The spaces are explicit for that reason.
						  */ }
						{ boot.version && (
							<>
								{ ' ' }
								<span className="version">v{ boot.version }</span>
							</>
						) }
					</h1>

					{ /*
					  * The same screens, names and order as PowerPack's WordPress
					  * menu, for when that menu is folded or behind the mobile
					  * toggle. Real links, so a new tab or a copied link works;
					  * a plain click switches in place like the menu does.
					  */ }
					{ screens.length > 1 && (
						<nav className="pp-admin-screens" aria-label={ __( 'PowerPack screens', 'powerpack-lite-for-elementor' ) }>
							<ul>
								{ screens.map( ( key ) => (
									<li key={ key }>
										<a
											href={ PAGES[ key ].url }
											className={ key === screen ? 'is-active' : undefined }
											aria-current={ key === screen ? 'page' : undefined }
											onClick={ ( event ) => {
												if ( isPlainClick( event ) ) {
													event.preventDefault();
													openScreen( key );
												}
											} }
										>
											{ PAGES[ key ].title }
										</a>
									</li>
								) ) }
							</ul>
						</nav>
					) }

					<ul className="pp-admin-settings-topbar-nav">
						{ boot.docsLink && (
							<li className="pp-admin-settings-topbar-nav-item">
								<a href={ boot.docsLink } target="_blank" rel="noopener noreferrer">
									<span
										className="dashicons dashicons-editor-help"
										aria-hidden="true"
									/>
									<span className="pp-topbar-label">{ __( 'Documentation', 'powerpack-lite-for-elementor' ) }</span>
								</a>
							</li>
						) }
						{ boot.showSupport && boot.supportLink && (
							<li className="pp-admin-settings-topbar-nav-item">
								<a href={ boot.supportLink } target="_blank" rel="noopener noreferrer">
									<span className="dashicons dashicons-email" aria-hidden="true" />
									<span className="pp-topbar-label">{ __( 'Support', 'powerpack-lite-for-elementor' ) }</span>
								</a>
							</li>
						) }
					</ul>
				</div>
			</div>

			<div className="pp-admin-settings-body">
				{ screenPanels.length > 1 && (
					<div className="pp-admin-settings-tabs-container">
						<nav
							className="pp-admin-settings-tabs"
							aria-label={ __( 'Settings sections', 'powerpack-lite-for-elementor' ) }
						>
							{ screenPanels.map( ( key ) => {
								const item = SPECIAL[ key ] || PANELS.find( ( p ) => p.group === key );

								return (
									<button
										type="button"
										key={ key }
										className={ `pp-settings-tab${
											key === current ? ' is-active' : ''
										}` }
										aria-current={ key === current ? 'page' : undefined }
										onClick={ () => navigate( key ) }
									>
										{ PANEL_ICONS[ key ] && (
											<Icon icon={ PANEL_ICONS[ key ] } size={ 20 } />
										) }
										<span>{ item ? item.title() : key }</span>
									</button>
								);
							} ) }
						</nav>

						{ /*
						  * Says what the upgrade is, not just that there is one. A
						  * bare "Go Pro" button asks for a decision without giving
						  * anything to decide on; the widget count comes from the
						  * catalogue, so it stays true as widgets ship.
						  */ }
						<div className="pp-sidebar-upgrade">
							<span className="pp-sidebar-upgrade-badge">
								{ __( 'Pro', 'powerpack-lite-for-elementor' ) }
							</span>

							<p className="pp-sidebar-upgrade-title">
								{ boot.proWidgets
									? sprintf(
											/* translators: %d: number of additional widgets. */
											_n(
												'%d more widget',
												'%d more widgets',
												boot.proWidgets,
												'powerpack-lite-for-elementor'
											),
											boot.proWidgets
									  )
									: __( 'More widgets in Pro', 'powerpack-lite-for-elementor' ) }
							</p>

							<p className="pp-sidebar-upgrade-text">
								{ __(
									'Plus WooCommerce templates, advanced display rules, header effects, white labelling, and support straight from the team.',
									'powerpack-lite-for-elementor'
								) }
							</p>

							<a
								className="pp-sidebar-upgrade-button"
								href={ `${ boot.upgradeUrl ||
									'https://powerpackelements.com/upgrade/' }?utm_source=lite-settings&utm_medium=wp-dash&utm_campaign=sidebar` }
								target="_blank"
								rel="noopener noreferrer"
							>
								{ __( 'See what’s in Pro', 'powerpack-lite-for-elementor' ) }
							</a>
						</div>
					</div>
				) }

				<main className="pp-admin-settings-content">
					{ /*
					  * Where this plugin's own admin notices end up. They are
					  * rendered by PHP above the screen, where WordPress fires
					  * admin_notices, and moved here on mount — see the effect
					  * above. React never renders children into this node, so
					  * owning it from outside is safe.
					  */ }
					<div className="pp-admin-settings-notices" ref={ noticesSlot } />

					{ error && (
						<Notice status="error" onRemove={ () => setError( null ) }>
							{ error }
						</Notice>
					) }

					{ current === 'welcome' && (
						<WelcomePanel
							settings={ settings }
							changes={ changes }
							groups={ payload.groups }
							onNavigate={ navigate }
						/>
					) }

					{ current === 'elements' && (
						<ModulesPanel
							settings={ settings }
							changes={ changes }
							onChange={ onChange }
							panels={ available }
							onNavigate={ navigate }
						/>
					) }

					{ current === 'header_footer' && <SiteBuilderPanel initialFilter={ route.view } /> }

					{ current === 'license' && <LicensePanel /> }

					{ current === 'white_label' && <WhiteLabelPanel /> }

					{ panel && (
						<SettingsPanel
							panel={ panel }
							fields={ fields }
							settings={ settings }
							changes={ changes }
							templates={ templates }
							onChange={ onChange }
							view={ route.view }
						/>
					) }
				</main>
			</div>

			{ saveBar.mounted && (
				<footer
					className={ `pp-settings__save is-dirty${ saveBar.leaving ? ' is-leaving' : '' }` }
					aria-hidden={ saveBar.leaving }
				>
					<span className="pp-settings__dirty">
						{ sprintf(
							/* translators: %d: number of unsaved changes. */
							_n( '%d unsaved change', '%d unsaved changes', shownDirtyCount, 'powerpack-lite-for-elementor' ),
							shownDirtyCount
						) }
					</span>

					<Button
						variant="tertiary"
						disabled={ saving || saveBar.leaving }
						onClick={ () => setChanges( {} ) }
					>
						{ __( 'Discard', 'powerpack-lite-for-elementor' ) }
					</Button>

					<Button
						variant="primary"
						disabled={ saving || saveBar.leaving }
						onClick={ save }
					>
						{ saving ? <Spinner /> : __( 'Save Changes', 'powerpack-lite-for-elementor' ) }
					</Button>
				</footer>
			) }

			{ /*
			  * Snackbar carries no positioning of its own — in the editor a
			  * SnackbarList places it. Left in the flow it rendered at the foot
			  * of the document, well below the fold.
			  */ }
			{ toast && (
				<div className="pp-settings__toast">
					<Snackbar onRemove={ () => setToast( null ) }>{ toast }</Snackbar>
				</div>
			) }
		</div>
	);
}
