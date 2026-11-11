/**
 * A template's name as a field, in place in its row of the Site Builder list.
 *
 * Saved as it is finished, like everything else on that screen: Enter, the
 * tick or moving away saves, Escape leaves it as it was. An empty or
 * unchanged name saves nothing.
 */

import { __ } from '@wordpress/i18n';
import { useState, useEffect, useRef } from '@wordpress/element';
import { Button } from '@wordpress/components';
import { check } from '@wordpress/icons';

/**
 * Template name field.
 *
 * @param {Object}   props         Component props.
 * @param {string}   props.title   Current name.
 * @param {Function} props.onSave  Given the new name, when there is one.
 * @param {Function} props.onClose Given the row's element to focus, or null when focus has moved on.
 * @return {JSX.Element} The field.
 */
export default function TemplateNameField( { title, onSave, onClose } ) {
	const [ value, setValue ] = useState( title );
	const input = useRef( null );

	// Taking the field away can blur it, which must not finish it a second time.
	const finished = useRef( false );

	useEffect( () => {
		input.current.focus();
		input.current.select();
	}, [] );

	const finish = ( save, returnFocus ) => {
		if ( finished.current ) {
			return;
		}

		finished.current = true;

		const next = value.trim();
		const changed = save && next && next !== title;

		if ( changed ) {
			onSave( next );
		}

		// Saving disables the row's pencil for a moment, so focus goes to the name.
		let focusOn = null;

		if ( returnFocus ) {
			focusOn = changed ? '.pp-sb-name' : '.pp-sb-rename';
		}

		onClose( focusOn );
	};

	return (
		<div
			className="pp-sb-name-field"
			onBlur={ ( event ) => {
				// Between the field and its tick is still renaming, so Tab can reach the tick.
				if ( ! event.currentTarget.contains( event.relatedTarget ) ) {
					finish( true, false );
				}
			} }
			onKeyDown={ ( event ) => {
				if ( 'Escape' === event.key ) {
					event.preventDefault();
					finish( false, true );
				}
			} }
		>
			<input
				ref={ input }
				type="text"
				className="pp-sb-name-input"
				aria-label={ __( 'Template name', 'powerpack-lite-for-elementor' ) }
				value={ value }
				onChange={ ( event ) => setValue( event.target.value ) }
				onKeyDown={ ( event ) => {
					if ( 'Enter' === event.key ) {
						event.preventDefault();
						finish( true, true );
					}
				} }
			/>
			<Button
				className="pp-sb-name-save"
				icon={ check }
				iconSize={ 20 }
				label={ __( 'Save name', 'powerpack-lite-for-elementor' ) }
				// Focus stays in the field, as not every browser moves it to a clicked button.
				onMouseDown={ ( event ) => event.preventDefault() }
				onClick={ () => finish( true, true ) }
			/>
		</div>
	);
}
