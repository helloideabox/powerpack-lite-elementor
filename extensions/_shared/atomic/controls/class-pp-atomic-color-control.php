<?php
namespace PowerpackElementsLite\Extensions\Atomic\Controls;

use Elementor\Modules\AtomicWidgets\Controls\Base\Atomic_Control_Base;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Modules\AtomicWidgets\Controls\Base\Atomic_Control_Base' ) ) {
	return;
}

/**
 * Atomic Color Control wrapper mapped to Elementor v4 ColorControl in the editor.
 *
 * @since 3.3.0
 */
class PP_Atomic_Color_Control extends Atomic_Control_Base {
	private ?string $placeholder = null;

	/**
	 * Editor control type, as registered in the editor controls registry.
	 *
	 * @since 3.3.0
	 */
	public function get_type(): string {
		return 'pp-color';
	}

	/**
	 * Set the input placeholder.
	 *
	 * @since 3.3.0
	 */
	public function set_placeholder( string $placeholder ): self {
		$this->placeholder = $placeholder;

		return $this;
	}

	/**
	 * Props passed to the editor control.
	 *
	 * @since 3.3.0
	 */
	public function get_props(): array {
		return [
			'placeholder' => $this->placeholder,
		];
	}
}
