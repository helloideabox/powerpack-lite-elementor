<?php
namespace PowerpackElementsLite\Extensions\Contracts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Contract for PowerPack extensions that support Elementor v4 Atomic Elements.
 *
 * @since 3.3.0
 */
interface Atomic_Extension_Interface {

	/**
	 * Append extension props to Elementor Atomic Elements schema.
	 *
	 * @since 3.3.0
	 *
	 * @param array $schema Existing Atomic props schema.
	 * @return array
	 */
	public function filter_atomic_props_schema( array $schema ): array;

	/**
	 * Append extension section & controls to Atomic Elements.
	 *
	 * @since 3.3.0
	 *
	 * @param array  $controls Existing Atomic controls.
	 * @param object $element  Atomic element instance.
	 * @return array
	 */
	public function filter_atomic_controls( array $controls, $element ): array;

	/**
	 * Render extension markup/styles for an Atomic Element on frontend/preview.
	 *
	 * @since 3.3.0
	 *
	 * @param object $element Atomic element instance.
	 * @return void
	 */
	public function render_atomic( $element );
}
