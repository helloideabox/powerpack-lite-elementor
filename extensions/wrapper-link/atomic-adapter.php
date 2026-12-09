<?php
namespace PowerpackElementsLite\Extensions\Wrapper_Link;

use PowerpackElementsLite\Extensions\Atomic\Atomic_Bridge;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor v4 Atomic Elements adapter for Wrapper Link Extension.
 *
 * @since 3.3.0
 */
class Atomic_Adapter {
	private string $section_name;

	/**
	 * Set up the adapter for the extension's controls section.
	 *
	 * @since 3.3.0
	 */
	public function __construct( string $section_name ) {
		$this->section_name = $section_name;
	}

	/**
	 * Register Wrapper Link props in Atomic Elements schema.
	 *
	 * @since 3.3.0
	 */
	private function build_props( array $schema ): array {
		if ( isset( $schema['pp_wrapper_link_enable'] ) ) {
			return $schema;
		}

		$bool_prop = '\Elementor\Modules\AtomicWidgets\PropTypes\Primitives\Boolean_Prop_Type';
		$str_prop  = '\Elementor\Modules\AtomicWidgets\PropTypes\Primitives\String_Prop_Type';

		if ( ! class_exists( $bool_prop ) || ! class_exists( $str_prop ) ) {
			return $schema;
		}

		$enabled_dep = Atomic_Bridge::dependency_and( [
			[ 'path' => [ 'pp_wrapper_link_enable' ], 'value' => true ],
		] );

		$schema['pp_wrapper_link_enable'] = $bool_prop::make()->default( false );

		$schema['pp_wrapper_link_url'] = $str_prop::make()
			->default( '' )
			->set_dependencies( $enabled_dep );

		$schema['pp_wrapper_link_is_external'] = $bool_prop::make()
			->default( false )
			->set_dependencies( $enabled_dep );

		$schema['pp_wrapper_link_nofollow'] = $bool_prop::make()
			->default( false )
			->set_dependencies( $enabled_dep );

		return $schema;
	}

	/**
	 * Append Wrapper Link section & controls to Atomic Elements.
	 *
	 * @since 3.3.0
	 */
	public function filter_controls( array $controls, $element ): array {
		$section_class = '\Elementor\Modules\AtomicWidgets\Controls\Section';
		$switch_ctrl   = '\Elementor\Modules\AtomicWidgets\Controls\Types\Switch_Control';
		$text_ctrl     = '\Elementor\Modules\AtomicWidgets\Controls\Types\Text_Control';

		if ( ! class_exists( $switch_ctrl ) || ! class_exists( $text_ctrl ) ) {
			return $controls;
		}

		foreach ( $controls as $item ) {
			if ( $item instanceof $section_class && $this->section_name === $item->get_id() ) {
				return $controls;
			}
		}

		$controls[] = $section_class::make()
			->set_id( $this->section_name )
			->set_label( esc_html__( 'Wrapper Link', 'powerpack-lite-for-elementor' ) )
			->set_items( [
				$switch_ctrl::bind_to( 'pp_wrapper_link_enable' )
					->set_label( esc_html__( 'Wrapper Link', 'powerpack-lite-for-elementor' ) ),
				$text_ctrl::bind_to( 'pp_wrapper_link_url' )
					->set_label( esc_html__( 'Link URL', 'powerpack-lite-for-elementor' ) )
					->set_placeholder( 'https://www.your-link.com' ),
				$switch_ctrl::bind_to( 'pp_wrapper_link_is_external' )
					->set_label( esc_html__( 'Open in new window', 'powerpack-lite-for-elementor' ) ),
				$switch_ctrl::bind_to( 'pp_wrapper_link_nofollow' )
					->set_label( esc_html__( 'Add nofollow', 'powerpack-lite-for-elementor' ) ),
			] );

		return $controls;
	}

	/**
	 * Output wrapper link data marker for Atomic Elements.
	 *
	 * @since 3.3.0
	 */
	public function render( $element ): void {
		if ( ! is_object( $element ) || ! method_exists( $element, 'get_atomic_setting' ) ) {
			return;
		}

		if ( ! Atomic_Bridge::is_enabled( $element, 'pp_wrapper_link_enable' ) ) {
			return;
		}

		$url = trim( (string) ( Atomic_Bridge::setting( $element, 'pp_wrapper_link_url' ) ?? '' ) );

		if ( '' === $url ) {
			return;
		}

		wp_enqueue_style( 'pp-extensions' );
		wp_enqueue_script( 'pp-wrapper-link' );

		$id              = method_exists( $element, 'get_id' ) ? (string) $element->get_id() : '';
		$is_external     = Atomic_Bridge::setting( $element, 'pp_wrapper_link_is_external' );
		$nofollow        = Atomic_Bridge::setting( $element, 'pp_wrapper_link_nofollow' );
		$link_attributes = [
			'url'         => esc_url_raw( $url ),
			'is_external' => ( true === $is_external || 'yes' === $is_external || 'on' === $is_external ) ? 'on' : '',
			'nofollow'    => ( true === $nofollow || 'yes' === $nofollow || 'on' === $nofollow ) ? 'on' : '',
		];
		?>
		<span class="pp-atomic-wrapper-link-data"
			data-pp-wrapper-link-atomic="<?php echo esc_attr( $id ); ?>"
			data-pp-wrapper-link="<?php echo esc_attr( wp_json_encode( $link_attributes ) ); ?>"
			style="display:none;"></span>
		<?php
	}

	/**
	 * Add this extension's props to an Atomic element's props schema.
	 *
	 * Runs on every schema build (Elementor does not memoise them), so the props
	 * are built once per request and merged in.
	 *
	 * @since 3.3.0
	 *
	 * @param array $schema Atomic props schema.
	 * @return array
	 */
	public function filter_props_schema( array $schema ): array {
		if ( isset( $schema['pp_wrapper_link_enable'] ) ) {
			return $schema;
		}

		return array_merge(
			$schema,
			Atomic_Bridge::cached_props( 'wrapper_link', function() {
				return $this->build_props( [] );
			} )
		);
	}
}
