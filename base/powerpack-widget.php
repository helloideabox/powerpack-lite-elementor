<?php
/**
 * PowerPack Elements Common Widget.
 *
 * @package PowerPack Elements
 */

namespace PowerpackElementsLite\Base;

use Elementor\Widget_Base;
use PowerpackElementsLite\Classes\PP_Helper;
use PowerpackElementsLite\Classes\PP_Atomic_Template_Styles;
use PowerpackElementsLite\Classes\PP_Admin_Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Common Widget
 *
 * @since 0.0.1
 */
abstract class Powerpack_Widget extends Widget_Base {

	/**
	 * Widget base constructor.
	 *
	 * Initializing the widget base class.
	 *
	 * @since 1.2.9.4
	 * @access public
	 *
	 * @param array       $data Widget data. Default is an empty array.
	 * @param array|null  $args Optional. Widget default arguments. Default is null.
	 */
	public function __construct( $data = [], $args = null ) {

		parent::__construct( $data, $args );

		add_filter( 'upgrade_powerpack_title', [ $this, 'upgrade_powerpack_title' ], 10, 3 );
		add_filter( 'upgrade_powerpack_message', [ $this, 'upgrade_powerpack_message' ], 10, 3 );
	}

	public function upgrade_powerpack_title() {
		$upgrade_title = esc_html__( 'Get PowerPack Pro', 'powerpack-lite-for-elementor' );

		return $upgrade_title;
	}

	public function upgrade_powerpack_message() {
		$upgrade_url = 'https://powerpackelements.com/upgrade/?utm_medium=pp-elements-lite&utm_source=pp-widget-upgrade-section&utm_campaign=pp-pro-upgrade';

		$upgrade_message = sprintf(
			/* translators: 1: Opening anchor tag, 2: Closing anchor tag. */
			__(
				'Upgrade to %1$sPro Version%2$s for 90+ widgets, exciting extensions and advanced features.',
				'powerpack-lite-for-elementor'
			),
			'<a href="' . $upgrade_url . '" target="_blank" rel="noopener">',
			'</a>'
		);

		$upgrade_message = wp_kses_post( $upgrade_message );

		return $upgrade_message;
	}

	/**
	 * Init controls.
	 *
	 * Fires an action once the widget has registered all of its own controls,
	 * so extensions can append their sections at the end of the panel instead
	 * of squeezing them in between the widget's own sections.
	 *
	 * @since 3.1.0
	 * @access protected
	 */
	protected function init_controls() {
		parent::init_controls();

		/**
		 * Fires after a PowerPack widget has registered all of its controls.
		 *
		 * @since 3.1.0
		 *
		 * @param Powerpack_Widget $widget The widget instance.
		 */
		do_action( 'powerpack_widget_after_register_controls', $this );
	}

	/**
	 * Get categories
	 *
	 * @since 1.0.0
	 */
	public function get_categories() {
		return [ 'powerpack-elements' ];
	}

	/**
	 * Get widget name
	 *
	 * @param string $slug Module class.
	 * @since 2.1.0
	 */
	public function get_widget_name( $slug = '' ) {
		return PP_Helper::get_widget_name( $slug );
	}

	/**
	 * Get widget title
	 *
	 * @param string $slug Module class.
	 * @since 2.1.0
	 */
	public function get_widget_title( $slug = '' ) {
		return PP_Helper::get_widget_title( $slug );
	}

	/**
	 * Get widget title
	 *
	 * @param string $slug Module class.
	 * @since 2.1.0
	 */
	public function get_widget_icon( $slug = '' ) {
		return PP_Helper::get_widget_icon( $slug );
	}

	/**
	 * Get widget title
	 *
	 * @param string $slug Module class.
	 * @since 2.1.0
	 */
	public function get_widget_keywords( $slug = '' ) {
		return PP_Helper::get_widget_keywords( $slug );
	}

	/**
	 * Get the widget documentation URL used by Elementor's "Need Help?" link.
	 *
	 * The catalogue key matches the widget class name for every widget but one,
	 * so it is derived from the class rather than repeated in each widget. Pass
	 * $slug from a widget whose class name and catalogue key differ.
	 *
	 * @since 3.0.0
	 * @param string $slug Optional. Catalogue key. Defaults to the class name.
	 * @return string
	 */
	public function get_custom_help_url( $slug = '' ) {
		$settings = PP_Admin_Settings::get_settings();

		if ( isset( $settings['hide_support'] ) && 'on' === $settings['hide_support'] ) {
			return '';
		}

		if ( '' === $slug ) {
			$slug = ( new \ReflectionClass( $this ) )->getShortName();
		}

		return (string) PP_Helper::get_widget_docs( $slug );
	}

	/**
	 * Add a placeholder for the widget in the elementor editor
	 *
	 * @access public
	 * @since 1.3.0
	 *
	 * @return void
	 */
	public function render_editor_placeholder( $args = array() ) {

		if ( ! \Elementor\Plugin::instance()->editor->is_edit_mode() ) {
			return;
		}

		$defaults = [
			'title' => $this->get_title() . ' - ' . esc_html__( 'ID', 'powerpack-lite-for-elementor' ) . ' ' . $this->get_id(),
			'body'  => esc_html__( 'This is a placeholder for this widget and is visible only in the editor.', 'powerpack-lite-for-elementor' ),
		];

		$args = wp_parse_args( $args, $defaults );

		$this->add_render_attribute([
			'placeholder' => [
				'class' => 'pp-editor-placeholder',
			],
			'placeholder-title' => [
				'class' => 'pp-editor-placeholder-title',
			],
			'placeholder-content' => [
				'class' => 'pp-editor-placeholder-content',
			],
		]);

		?><div <?php echo wp_kses_post( $this->get_render_attribute_string( 'placeholder' ) ); ?>>
			<h4 <?php echo wp_kses_post( $this->get_render_attribute_string( 'placeholder-title' ) ); ?>>
				<?php echo esc_html( $args['title'] ); ?>
			</h4>
			<div <?php echo wp_kses_post( $this->get_render_attribute_string( 'placeholder-content' ) ); ?>>
				<?php echo esc_html( $args['body'] ); ?>
			</div>
		</div><?php
	}

	/**
	 * Render a saved section, widget or page template chosen in a widget control.
	 *
	 * Only published Elementor library posts are rendered, and the ID is mapped to
	 * the current language's translation on WPML sites. When nothing can be
	 * rendered, the editor gets a placeholder so the item is not silently empty.
	 *
	 * @since 3.3.0
	 * @access protected
	 *
	 * @param int|string $template_id Saved template ID from the widget settings.
	 * @return string Rendered template HTML, the editor placeholder, or an empty string.
	 */
	protected function get_saved_content( $template_id ) {
		$template_id = absint( $template_id );

		if ( ! $template_id ) {
			return $this->get_saved_content_placeholder();
		}

		// Resolve the translation first, then check the template that will actually render.
		$template_id = absint( apply_filters( 'wpml_object_id', $template_id, 'elementor_library', true ) );

		if ( ! $template_id || 'elementor_library' !== get_post_type( $template_id ) || 'publish' !== get_post_status( $template_id ) ) {
			return $this->get_saved_content_placeholder();
		}

		PP_Atomic_Template_Styles::ensure_styles( $template_id );

		return PP_Helper::elementor()->frontend->get_builder_content_for_display( $template_id );
	}

	/**
	 * Editor-only placeholder for an item whose saved content cannot be rendered.
	 *
	 * @since 3.3.0
	 * @access protected
	 *
	 * @return string Placeholder HTML in the editor, an empty string elsewhere.
	 */
	protected function get_saved_content_placeholder() {
		if ( ! PP_Helper::elementor()->editor->is_edit_mode() ) {
			return '';
		}

		ob_start();

		$this->render_editor_placeholder( [
			'title' => esc_html__( 'No template selected!', 'powerpack-lite-for-elementor' ),
			'body'  => esc_html__( 'Choose a published saved section, widget or page template for this item.', 'powerpack-lite-for-elementor' ),
		] );

		// The placeholder's attributes are keyed per widget, not per item: clear them
		// so the next empty item does not repeat every class.
		$this->remove_render_attribute( 'placeholder' );
		$this->remove_render_attribute( 'placeholder-title' );
		$this->remove_render_attribute( 'placeholder-content' );

		return ob_get_clean();
	}

	/**
	 * Get swiper slider settings
	 *
	 * @access public
	 * @since 2.3.2
	 */
	public function get_swiper_slider_settings( $settings, $new = true ) {
		$pagination = ( $new ) ? $settings['pagination'] : $settings['dots'];

		$effect      = ( isset( $settings['carousel_effect'] ) && ( $settings['carousel_effect'] ) ) ? $settings['carousel_effect'] : 'slide';
		$grab_cursor = ( isset( $settings['grab_cursor'] ) && ( 'yes' === $settings['grab_cursor'] ) ) ? true : false;

		$slider_options = [
			'direction'       => 'horizontal',
			'effect'          => $effect,
			'speed'           => ( '' !== $settings['slider_speed']['size'] ) ? $settings['slider_speed']['size'] : 400,
			'slides_per_view' => ( '' !== $settings['items']['size'] ) ? absint( $settings['items']['size'] ) : 3,
			'space_between'   => ( '' !== $settings['margin']['size'] ) ? absint( $settings['margin']['size'] ) : 10,
			'auto_height'     => true,
			'loop'            => ( 'yes' === $settings['infinite_loop'] ) ? 'yes' : '',
		];

		if ( true === $grab_cursor ) {
			$slider_options['grab_cursor'] = true;
		}

		$autoplay_speed = 999999;

		if ( 'yes' === $settings['autoplay'] ) {
			$slider_options['autoplay'] = 'yes';

			if ( isset( $settings['autoplay_speed']['size'] ) ) {
				$autoplay_speed = $settings['autoplay_speed']['size'];
			} elseif ( $settings['autoplay_speed'] ) {
				$autoplay_speed = $settings['autoplay_speed'];
			}

			$slider_options['autoplay_speed'] = $autoplay_speed;
			$slider_options['pause_on_interaction'] = ( 'yes' === $settings['pause_on_interaction'] ) ? 'yes' : '';
		}

		if ( 'yes' === $pagination && $settings['pagination_type'] ) {
			$slider_options['pagination'] = $settings['pagination_type'];
		}

		if ( 'yes' === $settings['arrows'] ) {
			$slider_options['show_arrows'] = true;
		}

		$breakpoints = PP_Helper::elementor()->breakpoints->get_active_breakpoints();

		foreach ( $breakpoints as $device => $breakpoint ) {
			if ( in_array( $device, [ 'mobile', 'tablet', 'desktop' ] ) ) {
				switch ( $device ) {
					case 'desktop':
						$slider_options['slides_per_view'] = ( isset( $settings['items']['size'] ) && $settings['items']['size'] ) ? absint( $settings['items']['size'] ) : 3;
						$slider_options['space_between'] = ( isset( $settings['margin']['size'] ) && $settings['margin']['size'] ) ? absint( $settings['margin']['size'] ) : 10;
						break;
					case 'tablet':
						$slider_options['slides_per_view_tablet'] = ( isset( $settings['items_tablet']['size'] ) && $settings['items_tablet']['size'] ) ? absint( $settings['items_tablet']['size'] ) : 2;
						$slider_options['space_between_tablet'] = ( isset( $settings['margin_tablet']['size'] ) && $settings['margin_tablet']['size'] ) ? absint( $settings['margin_tablet']['size'] ) : 10;
						break;
					case 'mobile':
						$slider_options['slides_per_view_mobile'] = ( isset( $settings['items_mobile']['size'] ) && $settings['items_mobile']['size'] ) ? absint( $settings['items_mobile']['size'] ) : 1;
						$slider_options['space_between_mobile'] = ( isset( $settings['margin_mobile']['size'] ) && $settings['margin_mobile']['size'] ) ? absint( $settings['margin_mobile']['size'] ) : 10;
						break;
				}
			} else {
				if ( isset( $settings['items_' . $device]['size'] ) && $settings['items_' . $device]['size'] ) {
					$slider_options['slides_per_view_' . $device] = absint( $settings['items_' . $device]['size'] );
				}

				if ( isset( $settings['margin_' . $device]['size'] ) && $settings['margin_' . $device]['size'] ) {
					$slider_options['space_between_' . $device] = absint( $settings['margin_' . $device]['size'] );
				}
			}
		}

		return $slider_options;
	}

	/**
	 * Get swiper slider settings for content_template function
	 *
	 * @access public
	 * @since 2.3.2
	 */
	public function get_swiper_slider_settings_js() {
		$elementor_bp_tablet    = get_option( 'elementor_viewport_lg' );
		$elementor_bp_mobile    = get_option( 'elementor_viewport_md' );
		$elementor_bp_lg        = get_option( 'elementor_viewport_lg' );
		$elementor_bp_md        = get_option( 'elementor_viewport_md' );
		$bp_desktop             = ! empty( $elementor_bp_lg ) ? $elementor_bp_lg : 1025;
		$bp_tablet              = ! empty( $elementor_bp_md ) ? $elementor_bp_md : 768;
		$bp_mobile              = 320;
		?>
		<#
			function get_slider_settings( settings ) {
		   
				if (typeof settings.effect !== 'undefined') {
					var $effect = settings.effect;
				} else {
					var $effect = 'slide';
				}

				var $items          = ( settings.items.size !== '' || settings.items.size !== undefined ) ? settings.items.size : 3,
					$items_tablet   = ( settings.items_tablet.size !== '' || settings.items_tablet.size !== undefined ) ? settings.items_tablet.size : 2,
					$items_mobile   = ( settings.items_mobile.size !== '' || settings.items_mobile.size !== undefined ) ? settings.items_mobile.size : 1,
					$margin         = ( settings.margin.size !== '' || settings.margin.size !== undefined ) ? settings.margin.size : 10,
					$margin_tablet  = ( settings.margin_tablet.size !== '' || settings.margin_tablet.size !== undefined ) ? settings.margin_tablet.size : 10,
					$margin_mobile  = ( settings.margin_mobile.size !== '' || settings.margin_mobile.size !== undefined ) ? settings.margin_mobile.size : 10,
					$autoplay       = ( settings.autoplay == 'yes' && settings.autoplay_speed.size != '' ) ? settings.autoplay_speed.size : 999999;

				var sliderOptions = {
					direction:       'horizontal',
					effect:          $effect,
					speed:           ( settings.slider_speed.size !== '' || settings.slider_speed.size !== undefined ) ? settings.slider_speed.size : 400,
					slides_per_view: $items,
					space_between:   $margin,
					auto_height:     true,
					loop:            ( 'yes' === settings.infinite_loop ) ? 'yes' : false,
					grab_cursor:     ( 'yes' === settings.grab_cursor ) ? 'yes' : false,
				};

				if ( 'yes' === settings.autoplay ) {
					var $autoplay = ( '' !== settings.autoplay_speed.size ) ? settings.autoplay_speed.size : 999999;

					sliderOptions.autoplay = $autoplay;
					sliderOptions.pause_on_interaction = ( 'yes' === settings.pause_on_interaction ) ? 'yes' : '';;
				}

				if ( 'yes' === settings.dots && settings.pagination_type ) {
					sliderOptions.pagination = settings.pagination_type;
				}

				if ( 'yes' === settings.arrows ) {
					sliderOptions.show_arrows = true;
				}

				breakpoints = elementorFrontend.config.responsive.activeBreakpoints;
				Object.keys(breakpoints).forEach(breakpointName => {
					if ( 'tablet' === breakpointName || 'mobile' === breakpointName ) {
						switch(breakpointName) {
							case 'tablet':
								sliderOptions['slides_per_view_tablet'] = $items_tablet;
								sliderOptions['space_between_tablet'] = $margin_tablet;
								break;
							case 'mobile':
								sliderOptions['slides_per_view_mobile'] = $items_mobile;
								sliderOptions['space_between_mobile'] = $margin_mobile;
								break;
						}
					} else {
						if ( settings['items_' + breakpointName].size !== '' || settings['items_' + breakpointName].size !== undefined ) {
							sliderOptions['slides_per_view_' + breakpointName] = settings['items_' + breakpointName].size;
						}

						if ( settings['margin_' + breakpointName].size !== '' || settings['margin_' + breakpointName].size !== undefined ) {
							sliderOptions['space_between_' + breakpointName] = settings['margin_' + breakpointName].size;
						}
					}
				});

				return sliderOptions;
			};
		#>
		<?php
	}

	/**
	 * Warning text for a link that opens in a new tab.
	 *
	 * Unescaped: escape it for its context, such as an aria-label or a JS string.
	 *
	 * @since 3.1.4
	 * @access public
	 *
	 * @return string The translated text.
	 */
	public function get_new_tab_text() {
		return __( '(opens in a new tab)', 'powerpack-lite-for-elementor' );
	}

	/**
	 * Visually hidden warning markup for a link that opens in a new tab.
	 *
	 * Printed unconditionally, for content templates that test is_external in JS.
	 *
	 * @since 3.1.4
	 * @access public
	 *
	 * @return string The notice markup.
	 */
	public function get_new_tab_notice_html() {
		return '<span class="elementor-screen-only">' . esc_html( $this->get_new_tab_text() ) . '</span>';
	}

	/**
	 * Visually hidden warning for a link that opens in a new tab.
	 *
	 * Nothing else tells a screen reader user that the tab is about to change, and
	 * the link text itself is the author's, so the notice rides inside the link.
	 *
	 * @since 3.1.4
	 * @access public
	 *
	 * @param array $link The link setting.
	 * @return string The notice markup, or an empty string where the link stays in place.
	 */
	public function get_new_tab_notice( $link ) {
		if ( empty( $link['is_external'] ) ) {
			return '';
		}

		return $this->get_new_tab_notice_html();
	}
}
