/**
 * Placeholder for the Site Builder while the template list is fetched.
 *
 * Only seen when the screen is reached from another one without a page load:
 * opened directly, the list comes with the page. Like the Elements skeleton,
 * it uses the real layout classes so nothing moves when the list lands.
 *
 * What is fixed is drawn for real: the sidebar's names and icons, from the
 * type list sent with the page, and the table's column headings. Only what
 * the list decides shimmers: the counts and the rows. A site with no
 * templates gets the empty state's shape instead of rows. The store types
 * PowerPack Pro adds are locked, so they carry their Pro mark, not a count.
 *
 * The placeholder is decorative; the status message is what assistive
 * technology gets, so the whole tree is hidden from it apart from that.
 */

import { __ } from '@wordpress/i18n';
import { Fragment } from '@wordpress/element';
import { Icon, layout } from '@wordpress/icons';
import PanelHead from './PanelHead';
import { TEMPLATE_TYPE_ICONS } from '../icons';

const boot = window.ppSettingsBootstrap || {};

const GROUP_LABELS = {
	site: () => __( 'Site', 'powerpack-lite-for-elementor' ),
	content: () => __( 'Content', 'powerpack-lite-for-elementor' ),
	woocommerce: () => __( 'WooCommerce', 'powerpack-lite-for-elementor' ),
};

/*
 * The table sizes its columns from their content, so each column's widest
 * bone is as wide as typical real content: a "Product Archive" pill, a rule
 * list, "Inactive", a long month. The columns then split the width as the
 * loaded table will.
 */
const ROWS = [
	{ name: 120, type: 56, rule: 84, word: 40, date: 104 },
	{ name: 168, type: 104, rule: 128, word: 48, date: 114 },
	{ name: 140, type: 72, rule: 104, word: 40, date: 96 },
];

/**
 * One sidebar row: the real name, a bone for its count.
 *
 * @param {Object}      props          Component props.
 * @param {string}      props.label    Name.
 * @param {string}      props.modifier Extra classes, as the real row has.
 * @param {Object|null} props.icon     Icon, as the real row has.
 * @param {boolean}     props.locked   A Pro type, marked as the real row is.
 * @return {JSX.Element} The row.
 */
function NavRow( { label, modifier = '', icon = null, locked = false } ) {
	return (
		<div className={ `pp-category-nav-item${ modifier }${ locked ? ' is-locked' : '' }` }>
			{ icon && <Icon className="pp-sb-nav-icon" icon={ icon } size={ 20 } /> }
			<span className="pp-category-nav-name">{ label }</span>
			{ locked ? (
				<span className="pp-sb-pro">{ __( 'Pro', 'powerpack-lite-for-elementor' ) }</span>
			) : (
				<span className="pp-skeleton pp-skeleton--count" />
			) }
		</div>
	);
}

/**
 * Site Builder skeleton.
 *
 * @param {Object} props        Component props.
 * @param {string} props.filter The sidebar item the screen will open on.
 * @return {JSX.Element} The placeholder.
 */
export default function SiteBuilderSkeleton( { filter = 'all' } ) {
	const types = boot.siteBuilderTypes || [];
	const groups = [ 'site', 'content', 'woocommerce' ]
		.map( ( key ) => ( { key, types: types.filter( ( type ) => type.group === key ) } ) )
		.filter( ( group ) => group.types.length );
	const grouped = groups.length > 1;

	// One type in view drops the Type column, as the real table does.
	const oneType = types.some( ( type ) => type.value === filter );

	// A store type or the store group opens on the Pro offer, which has the empty state's shape.
	const locked = types.some( ( type ) => type.value === filter && 'woocommerce' === type.group ) || 'woocommerce' === filter;

	// The item the screen opens on shows picked; one it will not find falls back to All, as there.
	const known = oneType || ( grouped && groups.some( ( group ) => group.key === filter ) );
	const active = ( key ) => ( key === ( known ? filter : 'all' ) ? ' is-active' : '' );

	return (
		<>
			<PanelHead
				title={ __( 'Site Builder', 'powerpack-lite-for-elementor' ) }
				aside={ <span className="pp-skeleton pp-skeleton--head-button" aria-hidden="true" /> }
			/>

			<div className="pp-panel-body pp-panel-body--split pp-site-builder pp-is-loading" aria-busy="true">
				<p className="screen-reader-text" role="status">
					{ __( 'Loading templates…', 'powerpack-lite-for-elementor' ) }
				</p>

				<nav className="pp-category-nav pp-sb-nav" aria-hidden="true">
					<NavRow label={ __( 'All templates', 'powerpack-lite-for-elementor' ) } modifier={ active( 'all' ) } />
					{ groups.map( ( group ) => (
						<Fragment key={ group.key }>
							{ grouped && (
								<NavRow
									label={ GROUP_LABELS[ group.key ]() }
									modifier={ ' is-group' + active( group.key ) }
									locked={ 'woocommerce' === group.key }
								/>
							) }
							{ group.types.map( ( type ) => (
								<NavRow
									key={ type.value }
									label={ type.plural }
									modifier={ ( grouped ? ' is-child' : '' ) + active( type.value ) }
									icon={ TEMPLATE_TYPE_ICONS[ type.value ] || layout }
									locked={ 'woocommerce' === type.group }
								/>
							) ) }
						</Fragment>
					) ) }
				</nav>

				<div className="pp-panel-main" aria-hidden="true">
					{ boot.hasSiteTemplates && ! locked ? (
						<div className="pp-site-builder-table-wrap">
							<table className="pp-site-builder-table">
								<thead>
									<tr>
										<th scope="col">{ __( 'Template', 'powerpack-lite-for-elementor' ) }</th>
										{ ! oneType && <th scope="col">{ __( 'Type', 'powerpack-lite-for-elementor' ) }</th> }
										<th scope="col">{ __( 'Display on', 'powerpack-lite-for-elementor' ) }</th>
											<th scope="col">{ __( 'Status', 'powerpack-lite-for-elementor' ) }</th>
										<th scope="col">{ __( 'Modified', 'powerpack-lite-for-elementor' ) }</th>
									</tr>
								</thead>
								<tbody>
									{ ROWS.map( ( widths, index ) => (
										<tr key={ index }>
											<td className="pp-sb-title">
												<span className="pp-skeleton pp-skeleton--name" style={ { width: widths.name } } />
												<div className="pp-sb-actions">
													<span className="pp-skeleton pp-skeleton--action" />
													<span className="pp-skeleton pp-skeleton--action" />
													<span className="pp-skeleton pp-skeleton--action" />
												</div>
											</td>
											{ ! oneType && (
												<td>
													<span className="pp-skeleton pp-skeleton--pill" style={ { width: widths.type } } />
												</td>
											) }
											<td className="pp-sb-rules">
												<span className="pp-skeleton pp-skeleton--line" style={ { width: widths.rule } } />
											</td>
											<td>
												<div className="pp-sb-status">
													<span className="pp-skeleton pp-skeleton--toggle" />
													<span className="pp-skeleton pp-skeleton--line" style={ { width: widths.word } } />
												</div>
											</td>
											<td>
												<span className="pp-skeleton pp-skeleton--line" style={ { width: widths.date } } />
											</td>
										</tr>
									) ) }
								</tbody>
							</table>
						</div>
					) : (
						<div className="pp-site-builder-empty pp-site-builder-empty--loading">
							<span className="pp-skeleton pp-skeleton--empty-title" />
							<span className="pp-skeleton pp-skeleton--empty-line" />
							<span className="pp-skeleton pp-skeleton--empty-line" />
							<span className="pp-skeleton pp-skeleton--head-button" />
						</div>
					) }
				</div>
			</div>
		</>
	);
}
