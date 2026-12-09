<?php
namespace PowerpackElementsLite\Extensions\Display_Conditions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Condition metadata builder & payload parser for Atomic Display Conditions.
 *
 * @since 3.3.0
 */
class Conditions_Metadata {

	/**
	 * Build metadata for all registered PowerPack Display Conditions for the Atomic editor UI.
	 *
	 * @since 3.3.0
	 */
	public static function get_list(): array {
		$module = \PowerpackElementsLite\PowerpackLitePlugin::instance()->modules_manager->get_modules( 'display-conditions' );
		if ( ! $module || ! method_exists( $module, 'get_conditions' ) ) {
			return [];
		}

		$list = [];
		foreach ( $module->get_conditions() as $condition ) {
			$val_ctrl  = method_exists( $condition, 'get_value_control' ) ? $condition->get_value_control() : [];
			$name_ctrl = method_exists( $condition, 'get_name_control' ) ? $condition->get_name_control() : false;
			$options   = [];

			if ( is_array( $val_ctrl ) && ! empty( $val_ctrl['options'] ) && is_array( $val_ctrl['options'] ) ) {
				foreach ( $val_ctrl['options'] as $k => $v ) {
					$options[] = [
						'value' => (string) $k,
						'label' => wp_strip_all_tags( (string) $v ),
					];
				}
			}

			$list[] = [
				'key'         => (string) $condition->get_name(),
				'title'       => (string) $condition->get_title(),
				'group'       => method_exists( $condition, 'get_group' ) ? (string) $condition->get_group() : 'misc',
				'hasName'     => is_array( $name_ctrl ) && ! empty( $name_ctrl ),
				'placeholder' => ( is_array( $val_ctrl ) && ! empty( $val_ctrl['placeholder'] ) ) ? (string) $val_ctrl['placeholder'] : '',
				'default'     => ( is_array( $val_ctrl ) && isset( $val_ctrl['default'] ) && ! is_array( $val_ctrl['default'] ) ) ? (string) $val_ctrl['default'] : '',
				'options'     => $options,
			];
		}

		return $list;
	}

	/**
	 * Parse a single Atomic repeater condition item into [ key, operator, value, name ].
	 *
	 * @since 3.3.0
	 */
	public static function parse_item( $item ): ?array {
		$item_val = ( is_array( $item ) && isset( $item['value'] ) && is_array( $item['value'] ) ) ? $item['value'] : $item;
		if ( ! is_array( $item_val ) ) {
			return null;
		}

		$key_raw = $item_val['key'] ?? '';
		$val_raw = $item_val['value'] ?? '';
		$key     = is_array( $key_raw ) ? (string) ( $key_raw['value'] ?? '' ) : (string) $key_raw;
		$val_str = is_array( $val_raw ) ? (string) ( $val_raw['value'] ?? '' ) : (string) $val_raw;

		if ( '' === $key ) {
			return null;
		}

		$decoded_str = '' !== $val_str ? html_entity_decode( $val_str, ENT_QUOTES, 'UTF-8' ) : '';
		$payload     = '' !== $decoded_str ? json_decode( $decoded_str, true ) : [];

		return [
			'key'      => $key,
			'operator' => is_array( $payload ) && isset( $payload['op'] ) ? (string) $payload['op'] : 'is',
			'value'    => is_array( $payload ) && isset( $payload['val'] ) ? $payload['val'] : '',
			'name'     => is_array( $payload ) && isset( $payload['name'] ) ? (string) $payload['name'] : null,
		];
	}
}
