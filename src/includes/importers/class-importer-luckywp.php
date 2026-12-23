<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPWing_TOC_Importer_LuckyWP extends WPWing_TOC_Importer {

	public function get_id() {
		return 'luckywp';
	}

	public function get_name() {
		return __( 'LuckyWP Table of Contents', 'wpwing-table-of-contents-block' );
	}

	public function get_description() {
		return __( 'LuckyWP Table of Contents settings were found on this site. Import its list style, title, minimum-headings threshold, collapsible toggle, and smooth-scroll settings into the defaults below.', 'wpwing-table-of-contents-block' );
	}

	public function get_raw_settings() {
		$general = get_option( 'lwptoc_general', false );
		if ( ! is_array( $general ) ) {
			return false;
		}

		$auto_insert = get_option( 'lwptoc_autoInsert', [] );
		$raw         = [
			'general'    => $general,
			'autoInsert' => is_array( $auto_insert ) ? $auto_insert : [],
		];

		$appearance = get_option( 'lwptoc_appearance', false );
		if ( is_array( $appearance ) && ! empty( $appearance ) ) {
			$raw['appearance'] = $appearance;
		}

		$misc = get_option( 'lwptoc_misc', false );
		if ( is_array( $misc ) && ! empty( $misc ) ) {
			$raw['misc'] = $misc;
		}

		return $raw;
	}

	public function map_settings( array $raw ) {
		$general     = isset( $raw['general'] ) && is_array( $raw['general'] ) ? $raw['general'] : [];
		$auto_insert = isset( $raw['autoInsert'] ) && is_array( $raw['autoInsert'] ) ? $raw['autoInsert'] : [];
		$appearance  = isset( $raw['appearance'] ) && is_array( $raw['appearance'] ) ? $raw['appearance'] : [];
		$misc        = isset( $raw['misc'] ) && is_array( $raw['misc'] ) ? $raw['misc'] : [];

		$transferred = [];
		$skipped     = [];

		$numeration = isset( $general['numeration'] ) ? $general['numeration'] : 'none';
		$use_ol     = in_array( $numeration, [ 'decimal', 'decimalnested', 'roman', 'romannested' ], true );
		$nested     = in_array( $numeration, [ 'decimalnested', 'romannested' ], true );

		// Heading level range (min_level/max_level) is deliberately not mapped - LuckyWP's "depth" is
		// relative to each post's own headings, not a sitewide absolute level.
		$mapped = [
			'block_defaults' => [
				'title_text'           => isset( $general['title'] ) ? $general['title'] : '',
				'remove_indent'        => empty( $general['hierarchical'] ),
				'use_ol'               => $use_ol,
				'hierarchical_numbers' => $nested,
				'collapsible'          => ! empty( $general['toggle'] ),
				'start_collapsed'      => ! empty( $general['hideItems'] ),
				'add_smooth'           => ! empty( $general['smoothScroll'] ),
				'scroll_offset'        => isset( $general['smoothScrollOffset'] ) ? max( 0, (int) $general['smoothScrollOffset'] ) : 0,
			],
		];

		if ( isset( $general['title'] ) ) {
			$this->add_transferred( $transferred, 'lwptoc_general.title', 'block_defaults.title_text', __( 'Custom title', 'wpwing-table-of-contents-block' ) );
		}
		if ( array_key_exists( 'hierarchical', $general ) ) {
			$this->add_transferred( $transferred, 'lwptoc_general.hierarchical', 'block_defaults.remove_indent', __( 'Nested indentation', 'wpwing-table-of-contents-block' ) );
		}
		if ( isset( $general['numeration'] ) ) {
			$this->add_transferred( $transferred, 'lwptoc_general.numeration', 'block_defaults.use_ol', __( 'List numbering style', 'wpwing-table-of-contents-block' ) );
		}
		if ( array_key_exists( 'toggle', $general ) ) {
			$this->add_transferred( $transferred, 'lwptoc_general.toggle', 'block_defaults.collapsible', __( 'Collapsible toggle', 'wpwing-table-of-contents-block' ) );
		}
		if ( array_key_exists( 'hideItems', $general ) ) {
			$this->add_transferred( $transferred, 'lwptoc_general.hideItems', 'block_defaults.start_collapsed', __( 'Start collapsed', 'wpwing-table-of-contents-block' ) );
		}
		if ( array_key_exists( 'smoothScroll', $general ) ) {
			$this->add_transferred( $transferred, 'lwptoc_general.smoothScroll', 'block_defaults.add_smooth', __( 'Smooth scrolling', 'wpwing-table-of-contents-block' ) );
		}
		if ( isset( $general['smoothScrollOffset'] ) ) {
			$this->add_transferred( $transferred, 'lwptoc_general.smoothScrollOffset', 'block_defaults.scroll_offset', __( 'Scroll offset', 'wpwing-table-of-contents-block' ) );
		}

		if ( isset( $general['min'] ) ) {
			$mapped['block_defaults']['min_headings'] = max( 1, (int) $general['min'] );
			$this->add_transferred( $transferred, 'lwptoc_general.min', 'block_defaults.min_headings', __( 'Minimum headings threshold', 'wpwing-table-of-contents-block' ) );
		}

		if ( isset( $general['depth'] ) ) {
			$this->add_skipped(
				$skipped,
				'lwptoc_general.depth',
				__( 'LuckyWP heading depth is relative to each post and cannot be mapped to a single sitewide min/max heading level.', 'wpwing-table-of-contents-block' )
			);
		}

		// Only import auto-insert settings if LuckyWP actually had it enabled - otherwise we'd be
		// overwriting whatever the admin already configured for this plugin with LuckyWP defaults
		// that were never actually in use.
		if ( ! empty( $auto_insert['enable'] ) && isset( $auto_insert['postTypes'] ) && is_array( $auto_insert['postTypes'] ) ) {
			$positions = [
				'beforefirstheading' => 'before_first_heading',
				'afterfirstblock'    => 'after_first_paragraph',
				'top'                => 'top',
			];

			$raw_pos = isset( $auto_insert['position'] ) ? (string) $auto_insert['position'] : '';
			$mapped['auto_insert_post_types']   = $auto_insert['postTypes'];
			$mapped['auto_insert_position']     = isset( $positions[ $raw_pos ] ) ? $positions[ $raw_pos ] : 'before_first_heading';
			$mapped['auto_insert_min_headings'] = isset( $general['min'] ) ? max( 1, (int) $general['min'] ) : 2;

			$this->add_transferred( $transferred, 'lwptoc_autoInsert.postTypes', 'auto_insert_post_types', __( 'Auto-insert post types', 'wpwing-table-of-contents-block' ) );
			if ( '' !== $raw_pos && ! isset( $positions[ $raw_pos ] ) ) {
				$this->add_skipped(
					$skipped,
					'lwptoc_autoInsert.position',
					__( 'Unsupported LuckyWP auto-insert position - defaulted to "Before the first heading".', 'wpwing-table-of-contents-block' )
				);
			} else {
				$this->add_transferred( $transferred, 'lwptoc_autoInsert.position', 'auto_insert_position', __( 'Auto-insert position', 'wpwing-table-of-contents-block' ) );
			}
			$this->add_transferred( $transferred, 'lwptoc_general.min', 'auto_insert_min_headings', __( 'Auto-insert minimum headings', 'wpwing-table-of-contents-block' ) );
		} elseif ( ! empty( $auto_insert ) ) {
			$this->add_skipped(
				$skipped,
				'lwptoc_autoInsert',
				__( 'Auto-insert was disabled in LuckyWP, so existing WPWing auto-insert settings were preserved.', 'wpwing-table-of-contents-block' )
			);
		}

		$appearance_keys = [ 'colorScheme', 'backgroundColor', 'borderColor', 'titleColor', 'linkColor', 'hoverLinkColor', 'visitedLinkColor', 'width', 'float', 'fontSize' ];
		foreach ( $appearance_keys as $key ) {
			if ( array_key_exists( $key, $appearance ) && '' !== $appearance[ $key ] && null !== $appearance[ $key ] ) {
				$this->add_skipped(
					$skipped,
					'lwptoc_appearance.' . $key,
					__( 'Custom colors, widths, and floats are managed via native Gutenberg block styling and style presets.', 'wpwing-table-of-contents-block' )
				);
			}
		}

		$misc_keys = [ 'skipHeadingLevel', 'skipHeadingText', 'hashFormat', 'noFollow' ];
		foreach ( $misc_keys as $key ) {
			if ( array_key_exists( $key, $misc ) && '' !== $misc[ $key ] && null !== $misc[ $key ] && [] !== $misc[ $key ] ) {
				$this->add_skipped(
					$skipped,
					'lwptoc_misc.' . $key,
					__( 'Legacy LuckyWP miscellaneous option has no direct sitewide equivalent in WPWing TOC.', 'wpwing-table-of-contents-block' )
				);
			}
		}

		return [
			'mapped'      => $mapped,
			'transferred' => $transferred,
			'skipped'     => $skipped,
		];
	}
}

wpwing_toc_register_importer( new WPWing_TOC_Importer_LuckyWP() );

// Backward-compatible procedural wrappers for LuckyWP importer.
function wpwing_toc_get_luckywp_settings() {
	$importer = wpwing_toc_get_importer_manager()->get( 'luckywp' );
	return $importer ? $importer->get_raw_settings() : false;
}

function wpwing_toc_map_luckywp_settings( array $luckywp ) {
	$importer = wpwing_toc_get_importer_manager()->get( 'luckywp' );
	if ( ! $importer ) {
		return [];
	}
	$result = $importer->map_settings( $luckywp );
	return $result['mapped'];
}

function wpwing_toc_handle_luckywp_import() {
	wpwing_toc_get_importer_manager()->handle_admin_import( 'luckywp' );
}
add_action( 'admin_post_wpwing_toc_import_luckywp', 'wpwing_toc_handle_luckywp_import' );
