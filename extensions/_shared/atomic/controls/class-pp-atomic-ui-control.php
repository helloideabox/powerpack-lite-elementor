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
 * Generic Atomic Control wrapper mapped to native Elementor v4 editorControls in the editor.
 *
 * @since 3.3.0
 */
class PP_Atomic_UI_Control extends Atomic_Control_Base {
	private string $control_type = 'text';
	private array $control_props = [];

	/**
	 * Set the editor control type to render.
	 *
	 * @since 3.3.0
	 */
	public function set_control_type( string $type ): self {
		$this->control_type = $type;

		return $this;
	}

	/**
	 * Set the props passed to the editor control.
	 *
	 * @since 3.3.0
	 */
	public function set_control_props( array $props ): self {
		$this->control_props = $props;

		return $this;
	}

	/**
	 * Editor control type, as registered in the editor controls registry.
	 *
	 * @since 3.3.0
	 */
	public function get_type(): string {
		return $this->control_type;
	}

	/**
	 * Props passed to the editor control.
	 *
	 * @since 3.3.0
	 */
	public function get_props(): array {
		return $this->control_props;
	}
}
