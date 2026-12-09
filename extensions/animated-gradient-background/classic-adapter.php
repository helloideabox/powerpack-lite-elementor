<?php
namespace PowerpackElementsLite\Extensions\Animated_Gradient_Background;

use Elementor\Controls_Manager;
use Elementor\Repeater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classic Elementor adapter for Animated Gradient Background Extension.
 *
 * @since 3.3.0
 */
class Classic_Adapter {
	/**
	 * Pattern a gradient colour must match: hex, rgb(a), hsl(a), a CSS
	 * variable or a named colour. Shared with the editor template.
	 *
	 * @since 3.1.1
	 */
	const COLOR_PATTERN = '^(#[0-9a-f]{3,8}|(rgb|hsl)a?[(][0-9.,% /+-]+[)]|var[(] *--[a-z0-9_-]+ *[)]|[a-z]+)$';

	/**
	 * Add classic Animated Gradient Background controls.
	 *
	 * @since 2.6.0
	 */
	public function add_controls( $element, $args ): void {
		$element->add_control(
			'pp_animated_gradient_bg_enable',
			[
				'type'         => Controls_Manager::SWITCHER,
				'label'        => esc_html__( 'Enable Animated Gradient Background', 'powerpack-lite-for-elementor' ),
				'default'      => '',
				'label_on'     => esc_html__( 'Yes', 'powerpack-lite-for-elementor' ),
				'label_off'    => esc_html__( 'No', 'powerpack-lite-for-elementor' ),
				'return_value' => 'yes',
				'prefix_class' => 'pp-animated-gradient-bg-',
				'render_type'  => 'template',
			]
		);

		$element->add_control(
			'pp_animated_gradient_bg_angle',
			[
				'label'      => esc_html__( 'Angle', 'powerpack-lite-for-elementor' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'deg' ],
				'range'      => [
					'deg' => [
						'min'  => -45,
						'max'  => 180,
						'step' => 2,
					],
				],
				'default'    => [
					'unit' => 'deg',
					'size' => -45,
				],
				'condition'  => [
					'pp_animated_gradient_bg_enable' => 'yes',
				],
			]
		);

		$repeater = new Repeater();

		$repeater->add_control(
			'pp_animated_gradient_bg_color',
			[
				'label' => esc_html__( 'Add Color', 'powerpack-lite-for-elementor' ),
				'type'  => Controls_Manager::COLOR,
			]
		);

		$element->add_control(
			'pp_animated_gradient_bg_color_list',
			[
				'label'       => esc_html__( 'Color', 'powerpack-lite-for-elementor' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $repeater->get_controls(),
				'title_field' => 'Color {{ pp_animated_gradient_bg_color }}',
				'show_label'  => true,
				'default'     => [
					[ 'pp_animated_gradient_bg_color' => '#F6AD1F' ],
					[ 'pp_animated_gradient_bg_color' => '#F7496A' ],
					[ 'pp_animated_gradient_bg_color' => '#565AD8' ],
				],
				'condition'   => [
					'pp_animated_gradient_bg_enable' => 'yes',
				],
			]
		);
	}

	/**
	 * Whether a value is a colour the gradient can safely use.
	 *
	 * @since 3.1.1
	 * @param mixed $color Colour value.
	 * @return bool
	 */
	private function is_valid_color( $color ): bool {
		return is_string( $color ) && 1 === preg_match( '~' . self::COLOR_PATTERN . '~i', trim( $color ) );
	}

	/**
	 * Render Animated Gradient Background attributes on classic section/container.
	 *
	 * @since 2.8.3
	 */
	public function before_render( $element ): void {
		$settings = $element->get_settings();

		if ( isset( $settings['pp_animated_gradient_bg_enable'] ) && 'yes' === $settings['pp_animated_gradient_bg_enable'] ) {
			if ( ! \Elementor\Plugin::$instance->editor->is_edit_mode() || ! \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
				wp_enqueue_script( 'pp-animated-gradient-bg' );
			}

			$angle               = isset( $settings['pp_animated_gradient_bg_angle']['size'] ) ? (float) $settings['pp_animated_gradient_bg_angle']['size'] : '';
			$element->add_render_attribute( '_wrapper', 'data-angle', $angle . 'deg' );
			$gradient_color_list = isset( $settings['pp_animated_gradient_bg_color_list'] ) ? (array) $settings['pp_animated_gradient_bg_color_list'] : [];
			$color               = [];
			foreach ( $gradient_color_list as $gradient_color ) {
				if ( isset( $gradient_color['pp_animated_gradient_bg_color'] ) && $this->is_valid_color( $gradient_color['pp_animated_gradient_bg_color'] ) ) {
					$color[] = trim( $gradient_color['pp_animated_gradient_bg_color'] );
				}
			}
			$element->add_render_attribute( '_wrapper', 'data-color', implode( ',', $color ) );
		}
	}

	/**
	 * Render Animated Gradient Background output in the classic editor.
	 *
	 * @since 2.8.3
	 */
	public function print_template( $template, $widget ) {
		if ( ! $template ) {
			return $template;
		}
		ob_start();
		$old_template = $template;
		?>
		<# if ( 'yes' === settings.pp_animated_gradient_bg_enable ) {

			var colorPattern = new RegExp( '<?php echo esc_js( self::COLOR_PATTERN ); ?>', 'i' );
			color_list = settings.pp_animated_gradient_bg_color_list;
			angle = ( parseFloat( settings.pp_animated_gradient_bg_angle.size ) || 0 ) + 'deg';
			var color = [];
			_.each(color_list , function(color_list){
				var value = String( color_list.pp_animated_gradient_bg_color || '' ).trim();
				if ( colorPattern.test( value ) ) {
					color.push( value );
				}
			});
			view.addRenderAttribute('_wrapper', 'data-color', color);
			var gradientColorEditor = 'linear-gradient( ' + angle + ',' + color + ' )';
			#>
			<div class="pp-animated-gradient-bg" data-angle="{{ angle }}" data-color="{{ color }}" style="background-image : {{ gradientColorEditor }}"></div>
		<# } #>
		<?php
		$animated_gradient_content = ob_get_contents();
		ob_end_clean();
		return $animated_gradient_content . $old_template;
	}
}
