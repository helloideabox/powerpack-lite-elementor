/**
 * Where a template shows: inclusions and exclusions.
 *
 * Each row picks one rule from the list. Rules that name a single post, term
 * or author belong to PowerPack Pro: the options for them are listed, but
 * disabled, so it is clear they exist. A template that already has such a
 * rule, from a site that used Pro, keeps it: the row shows it, marked Pro,
 * and saving sends it back unchanged unless the row is removed.
 */

import { __, sprintf } from '@wordpress/i18n';
import { useState, useEffect } from '@wordpress/element';
import { Button, Modal, Notice, SelectControl, Spinner } from '@wordpress/components';
import { trash } from '@wordpress/icons';
import { fetchRuleOptions, updateSiteTemplate } from '../api';
import { upgradeUrl } from '../upgrade';

let sequence = 0;

const toRow = ( rule ) => ( { key: ++sequence, rule } );

export default function DisplayRulesModal( { template, typeLabel, onClose, onSaved } ) {
	const [ groups, setGroups ] = useState( null );
	const [ rows, setRows ] = useState( null );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState( null );

	useEffect( () => {
		fetchRuleOptions( template.type )
			.then( ( response ) => {
				setGroups( response.groups );
				setRows( {
					include: template.rules.include.map( toRow ),
					exclude: template.rules.exclude.map( toRow ),
				} );
			} )
			.catch( ( err ) => setError( err.message ) );
	}, [] ); // eslint-disable-line react-hooks/exhaustive-deps

	const options = groups ? groups.flatMap( ( group ) => group.options ) : [];
	const kept = template.proRules || [];

	const update = ( list, key, rule ) =>
		setRows( ( previous ) => ( {
			...previous,
			[ list ]: previous[ list ].map( ( row ) => ( row.key === key ? { ...row, rule } : row ) ),
		} ) );

	const remove = ( list, key ) =>
		setRows( ( previous ) => ( { ...previous, [ list ]: previous[ list ].filter( ( row ) => row.key !== key ) } ) );

	// Excluding the entire site would hide the template everywhere, so a new exclusion starts narrower.
	const add = ( list ) =>
		setRows( ( previous ) => ( {
			...previous,
			[ list ]: [
				...previous[ list ],
				toRow( 'include' === list || ! options.some( ( o ) => o.value === 'singular/page' ) ? 'entire_site' : 'singular/page' ),
			],
		} ) );

	const save = ( event ) => {
		event.preventDefault();
		setSaving( true );
		setError( null );

		updateSiteTemplate( template.id, {
			rules: {
				include: rows.include.map( ( row ) => row.rule ),
				exclude: rows.exclude.map( ( row ) => row.rule ),
			},
		} )
			.then( onSaved )
			.catch( ( err ) => {
				setError( err.message );
				setSaving( false );
			} );
	};

	const renderGroup = ( list, heading, addLabel, description ) => (
		<section className="pp-sb-rule-group">
			<h3>{ heading }</h3>
			{ description && <p className="pp-sb-rule-help">{ description }</p> }

			{ rows[ list ].map( ( row, index ) => {
				const listed = options.some( ( item ) => item.value === row.rule );
				const isKept = kept.includes( row.rule );

				return (
					<div className="pp-sb-rule" key={ row.key }>
						<SelectControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ sprintf(
								/* translators: 1: "Show on" or "Don't show on", 2: rule number */
								__( '%1$s, rule %2$d', 'powerpack-lite-for-elementor' ),
								heading,
								index + 1
							) }
							hideLabelFromVision
							value={ row.rule }
							onChange={ ( rule ) => update( list, row.key, rule ) }
						>
							{ ! listed && (
								<option value={ row.rule }>{ template.labels[ row.rule ] || row.rule }</option>
							) }
							{ groups.map( ( group ) => (
								<optgroup key={ group.label } label={ group.label }>
									{ group.options.map( ( item ) => (
										<option key={ item.value } value={ item.value } disabled={ item.pro }>
											{ item.pro
												? sprintf(
														/* translators: %s: rule, e.g. "In Categories" */
														__( '%s (Pro)', 'powerpack-lite-for-elementor' ),
														item.label
												  )
												: item.label }
										</option>
									) ) }
								</optgroup>
							) ) }
						</SelectControl>

						{ isKept && ! listed && (
							<span className="pp-sb-pro" title={ __( 'Set in PowerPack Pro. It still applies; remove it to change it.', 'powerpack-lite-for-elementor' ) }>
								{ __( 'Pro', 'powerpack-lite-for-elementor' ) }
							</span>
						) }

						<Button
							icon={ trash }
							size="compact"
							isDestructive
							label={ __( 'Remove rule', 'powerpack-lite-for-elementor' ) }
							onClick={ () => remove( list, row.key ) }
						/>
					</div>
				);
			} ) }

			<Button variant="link" onClick={ () => add( list ) }>
				{ addLabel }
			</Button>
		</section>
	);

	return (
		<Modal
			title={ sprintf(
				/* translators: %s: template title */
				__( 'Display rules: %s', 'powerpack-lite-for-elementor' ),
				template.title
			) }
			onRequestClose={ onClose }
			className="pp-sb-modal pp-sb-rules-modal"
			size="large"
		>
			{ error && (
				<Notice status="error" isDismissible={ false }>
					{ error }
				</Notice>
			) }

			{ ! rows ? (
				! error && <Spinner />
			) : (
				<form onSubmit={ save }>
					<p className="pp-sb-modal-note">
						{ sprintf(
							/* translators: %s: template type, e.g. "header" */
							__( 'Choose where this %s shows. Exclusions always win over inclusions.', 'powerpack-lite-for-elementor' ),
							typeLabel.toLowerCase()
						) }
					</p>

					{ renderGroup(
						'include',
						__( 'Show on', 'powerpack-lite-for-elementor' ),
						__( '+ Add rule', 'powerpack-lite-for-elementor' ),
						rows.include.length ? null : __( 'With no rules here the template shows nowhere.', 'powerpack-lite-for-elementor' )
					) }
					{ renderGroup( 'exclude', __( 'Don’t show on', 'powerpack-lite-for-elementor' ), __( '+ Add exclusion', 'powerpack-lite-for-elementor' ) ) }

					<p className="pp-sb-rules-pro">
						<span className="pp-sb-pro">{ __( 'Pro', 'powerpack-lite-for-elementor' ) }</span>{ ' ' }
						{ __(
							'Show a template on a single page, post, category or author, and set a priority for when two templates match.',
							'powerpack-lite-for-elementor'
						) }{ ' ' }
						<a href={ upgradeUrl( 'site-builder-rules' ) } target="_blank" rel="noopener noreferrer">
							{ __( 'Upgrade to Pro', 'powerpack-lite-for-elementor' ) }
						</a>
					</p>

					<div className="pp-sb-modal-actions">
						<Button variant="tertiary" onClick={ onClose } disabled={ saving }>
							{ __( 'Cancel', 'powerpack-lite-for-elementor' ) }
						</Button>
						<Button variant="primary" type="submit" disabled={ saving }>
							{ saving ? <Spinner /> : __( 'Save rules', 'powerpack-lite-for-elementor' ) }
						</Button>
					</div>
				</form>
			) }
		</Modal>
	);
}
