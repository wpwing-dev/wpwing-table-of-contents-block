<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class WPWing_TOC_Importer {

	abstract public function get_id();

	abstract public function get_name();

	abstract public function get_description();

	// Returns raw source options array, or false when the source plugin has no saved settings.
	abstract public function get_raw_settings();

	// Returns [ 'mapped' => array, 'transferred' => array, 'skipped' => array ].
	abstract public function map_settings( array $raw );

	public function is_detected() {
		return false !== $this->get_raw_settings();
	}

	public function get_action_name() {
		return 'wpwing_toc_import_' . str_replace( '-', '_', $this->get_id() );
	}

	public function get_nonce_action() {
		return $this->get_action_name();
	}

	// Merges partial mapped settings over existing settings and sanitizes the result.
	public function apply_mapped_settings( array $mapped, array $current ) {
		$current_defaults = isset( $current['block_defaults'] ) && is_array( $current['block_defaults'] ) ? $current['block_defaults'] : [];
		$mapped_defaults  = isset( $mapped['block_defaults'] ) && is_array( $mapped['block_defaults'] ) ? $mapped['block_defaults'] : [];

		$current['block_defaults'] = wp_parse_args( $mapped_defaults, $current_defaults );
		unset( $mapped['block_defaults'] );
		$merged = wp_parse_args( $mapped, $current );

		return wpwing_toc_sanitize_settings( $merged );
	}

	// Executes the import, saves sanitized settings, and returns a structured report or false.
	public function run_import() {
		$raw = $this->get_raw_settings();
		if ( false === $raw ) {
			return false;
		}

		$result    = $this->map_settings( $raw );
		$mapped    = isset( $result['mapped'] ) && is_array( $result['mapped'] ) ? $result['mapped'] : [];
		$sanitized = $this->apply_mapped_settings( $mapped, wpwing_toc_get_settings() );

		update_option( 'wpwing_toc_settings', $sanitized );

		return [
			'source_id'   => $this->get_id(),
			'source_name' => $this->get_name(),
			'transferred' => isset( $result['transferred'] ) && is_array( $result['transferred'] ) ? $result['transferred'] : [],
			'skipped'     => isset( $result['skipped'] ) && is_array( $result['skipped'] ) ? $result['skipped'] : [],
			'settings'    => $sanitized,
		];
	}

	protected function add_transferred( array &$transferred, $source, $target, $label ) {
		$transferred[] = [
			'source' => (string) $source,
			'target' => (string) $target,
			'label'  => (string) $label,
		];
	}

	protected function add_skipped( array &$skipped, $source, $reason ) {
		$skipped[] = [
			'source' => (string) $source,
			'reason' => (string) $reason,
		];
	}
}
