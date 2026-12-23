<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPWing_TOC_Importer_Rich_TOC extends WPWing_TOC_Importer {

	public function get_id() {
		return 'rich-toc';
	}

	public function get_name() {
		return __( 'Rich Table of Contents', 'wpwing-table-of-contents-block' );
	}

	public function get_description() {
		return __( 'Rich Table of Contents (RTOC) settings were found on this site. Import its title, style preset, heading depth (H2-H6), auto-insert post types, list style, smooth scrolling, and collapsible options into WPWing TOC.', 'wpwing-table-of-contents-block' );
	}

	public function get_option_keys() {
		return [
			'rtoc_title',
			'rtoc_display',
			'rtoc_position',
			'rtoc_display_top',
			'rtoc_headline_display',
			'rtoc_display_headline_amount',
			'rtoc_display_amount',
			'rtoc_frame_design',
			'rtoc_color',
			'rtoc_list_h2_type',
			'rtoc_list_h3_type',
			'rtoc_initial_display',
			'rtoc_open_close',
			'rtoc_scroll_animation',
			'rtoc_smooth_scroll',
			'rtoc_back_toc_button',
			'rtoc_title_display',
			'rtoc_font',
			'rtoc_animation',
			'rtoc_exclude_post_id',
			'rtoc_exclude_page_id',
			'rtoc_exclude_css',
			'rtoc_back_button_position',
			'rtoc_back_button_text',
			'rtoc_title_color',
			'rtoc_text_color',
			'rtoc_back_color',
			'rtoc_border_color',
			'rtoc_h2_color',
			'rtoc_h3_color',
			'rtoc_back_button_color',
			'rtoc_h2_timeline',
			'rtoc_h3_timeline',
			'rtoc_open_text',
			'rtoc_close_text',
		];
	}

	public function get_raw_settings() {
		$missing = '__wpwing_toc_missing__';
		$raw     = [];

		foreach ( $this->get_option_keys() as $key ) {
			$value = get_option( $key, $missing );
			if ( $missing !== $value ) {
				$raw[ $key ] = $value;
			}
		}

		return ! empty( $raw ) ? $raw : false;
	}

	public function map_settings( array $raw ) {
		$mapped      = [ 'block_defaults' => [] ];
		$transferred = [];
		$skipped     = [];

		if ( array_key_exists( 'rtoc_title', $raw ) ) {
			$mapped['block_defaults']['title_text'] = (string) $raw['rtoc_title'];
			$this->add_transferred( $transferred, 'rtoc_title', 'block_defaults.title_text', __( 'Custom title', 'wpwing-table-of-contents-block' ) );
		}

		// Heading depth rules (H2-H6).
		if ( isset( $raw['rtoc_headline_display'] ) && '' !== $raw['rtoc_headline_display'] ) {
			$depth = $this->parse_heading_depth( $raw['rtoc_headline_display'] );
			if ( null !== $depth ) {
				$mapped['block_defaults']['min_level'] = 2;
				$mapped['block_defaults']['max_level'] = $depth;
				$this->add_transferred( $transferred, 'rtoc_headline_display', 'block_defaults.max_level', __( 'Heading depth (H2-H6)', 'wpwing-table-of-contents-block' ) );
			} else {
				$this->add_skipped(
					$skipped,
					'rtoc_headline_display',
					__( 'Unrecognized heading depth value in Rich TOC.', 'wpwing-table-of-contents-block' )
				);
			}
		}

		// Minimum headings threshold.
		$amount_key = null;
		if ( isset( $raw['rtoc_display_headline_amount'] ) && '' !== $raw['rtoc_display_headline_amount'] ) {
			$amount_key = 'rtoc_display_headline_amount';
		} elseif ( isset( $raw['rtoc_display_amount'] ) && '' !== $raw['rtoc_display_amount'] ) {
			$amount_key = 'rtoc_display_amount';
		}

		$min_headings = null;
		if ( null !== $amount_key ) {
			$min_headings                             = max( 1, (int) $raw[ $amount_key ] );
			$mapped['block_defaults']['min_headings'] = $min_headings;
			$this->add_transferred( $transferred, $amount_key, 'block_defaults.min_headings', __( 'Minimum headings threshold', 'wpwing-table-of-contents-block' ) );
		}

		// Layout / style preset.
		$preset_from_frame = null;
		if ( isset( $raw['rtoc_frame_design'] ) && '' !== $raw['rtoc_frame_design'] ) {
			$frame_map = [
				'frame1' => 'default',
				'frame2' => 'boxed',
				'frame3' => 'boxed',
				'frame4' => 'boxed',
				'frame5' => 'boxed',
				'frame6' => 'card',
				'frame7' => 'card',
				'frame8' => 'minimal',
			];
			$frame = strtolower( trim( (string) $raw['rtoc_frame_design'] ) );
			if ( isset( $frame_map[ $frame ] ) ) {
				$preset_from_frame                        = $frame_map[ $frame ];
				$mapped['block_defaults']['style_preset'] = $preset_from_frame;
				$this->add_transferred( $transferred, 'rtoc_frame_design', 'block_defaults.style_preset', __( 'Style preset', 'wpwing-table-of-contents-block' ) );
			} else {
				$this->add_skipped(
					$skipped,
					'rtoc_frame_design',
					__( 'Unrecognized Rich TOC frame design - kept default style preset.', 'wpwing-table-of-contents-block' )
				);
			}
		}

		if ( isset( $raw['rtoc_color'] ) && '' !== $raw['rtoc_color'] ) {
			$color = strtolower( trim( (string) $raw['rtoc_color'] ) );
			if ( 'dark' === $color ) {
				$mapped['block_defaults']['style_preset'] = 'dark';
				$this->add_transferred( $transferred, 'rtoc_color', 'block_defaults.style_preset', __( 'Dark Mode style preset', 'wpwing-table-of-contents-block' ) );
			} else {
				$this->add_skipped(
					$skipped,
					'rtoc_color',
					__( 'Rich TOC color presets are replaced by native Gutenberg block color controls and WPWing style presets.', 'wpwing-table-of-contents-block' )
				);
			}
		}

		// List style for H2 items.
		if ( isset( $raw['rtoc_list_h2_type'] ) && '' !== $raw['rtoc_list_h2_type'] ) {
			$h2_type = strtolower( trim( (string) $raw['rtoc_list_h2_type'] ) );
			if ( 'ol' === $h2_type ) {
				$mapped['block_defaults']['use_ol']               = true;
				$mapped['block_defaults']['hierarchical_numbers'] = false;
				$this->add_transferred( $transferred, 'rtoc_list_h2_type', 'block_defaults.use_ol', __( 'List style (ordered)', 'wpwing-table-of-contents-block' ) );
			} elseif ( 'ol2' === $h2_type ) {
				$mapped['block_defaults']['use_ol']               = true;
				$mapped['block_defaults']['hierarchical_numbers'] = true;
				$this->add_transferred( $transferred, 'rtoc_list_h2_type', 'block_defaults.hierarchical_numbers', __( 'List style (hierarchical)', 'wpwing-table-of-contents-block' ) );
			} elseif ( in_array( $h2_type, [ 'ul', 'none' ], true ) ) {
				$mapped['block_defaults']['use_ol']               = false;
				$mapped['block_defaults']['hierarchical_numbers'] = false;
				$this->add_transferred( $transferred, 'rtoc_list_h2_type', 'block_defaults.use_ol', __( 'List style (bulleted)', 'wpwing-table-of-contents-block' ) );
			} else {
				$this->add_skipped(
					$skipped,
					'rtoc_list_h2_type',
					__( 'Unrecognized Rich TOC H2 list type.', 'wpwing-table-of-contents-block' )
				);
			}
		}

		// Collapsible options.
		$explicit_collapsible = null;
		if ( array_key_exists( 'rtoc_open_close', $raw ) ) {
			$explicit_collapsible                    = $this->is_truthy_flag( $raw['rtoc_open_close'] );
			$mapped['block_defaults']['collapsible'] = $explicit_collapsible;
			$this->add_transferred( $transferred, 'rtoc_open_close', 'block_defaults.collapsible', __( 'Collapsible toggle', 'wpwing-table-of-contents-block' ) );
		}

		if ( isset( $raw['rtoc_initial_display'] ) && '' !== $raw['rtoc_initial_display'] ) {
			$initial = strtolower( trim( (string) $raw['rtoc_initial_display'] ) );
			if ( 'close' === $initial || 'closed' === $initial ) {
				if ( false !== $explicit_collapsible ) {
					$mapped['block_defaults']['collapsible'] = true;
				}
				$mapped['block_defaults']['start_collapsed'] = true;
				$this->add_transferred( $transferred, 'rtoc_initial_display', 'block_defaults.start_collapsed', __( 'Start collapsed', 'wpwing-table-of-contents-block' ) );
			} elseif ( 'open' === $initial ) {
				if ( false !== $explicit_collapsible ) {
					$mapped['block_defaults']['collapsible'] = true;
				}
				$mapped['block_defaults']['start_collapsed'] = false;
				$this->add_transferred( $transferred, 'rtoc_initial_display', 'block_defaults.start_collapsed', __( 'Initial expanded state', 'wpwing-table-of-contents-block' ) );
			} else {
				$this->add_skipped(
					$skipped,
					'rtoc_initial_display',
					__( 'Unrecognized Rich TOC initial display state.', 'wpwing-table-of-contents-block' )
				);
			}
		}

		// Smooth scroll.
		$smooth_key = null;
		if ( array_key_exists( 'rtoc_scroll_animation', $raw ) ) {
			$smooth_key = 'rtoc_scroll_animation';
		} elseif ( array_key_exists( 'rtoc_smooth_scroll', $raw ) ) {
			$smooth_key = 'rtoc_smooth_scroll';
		}

		if ( null !== $smooth_key ) {
			$mapped['block_defaults']['add_smooth'] = $this->is_truthy_flag( $raw[ $smooth_key ] );
			$this->add_transferred( $transferred, $smooth_key, 'block_defaults.add_smooth', __( 'Smooth scrolling', 'wpwing-table-of-contents-block' ) );
		}

		// Back to top button.
		if ( array_key_exists( 'rtoc_back_toc_button', $raw ) ) {
			$mapped['block_defaults']['show_back_to_top'] = $this->is_truthy_flag( $raw['rtoc_back_toc_button'] );
			$this->add_transferred( $transferred, 'rtoc_back_toc_button', 'block_defaults.show_back_to_top', __( 'Back-to-top link', 'wpwing-table-of-contents-block' ) );
		}

		// Auto-insert post types and position.
		if ( array_key_exists( 'rtoc_display', $raw ) ) {
			$post_types = $this->parse_post_types( $raw['rtoc_display'] );
			if ( ! empty( $post_types ) ) {
				$mapped['auto_insert_post_types']   = $post_types;
				$mapped['auto_insert_position']     = $this->resolve_position( $raw, $skipped );
				$mapped['auto_insert_min_headings'] = null !== $min_headings ? $min_headings : 2;

				$this->add_transferred( $transferred, 'rtoc_display', 'auto_insert_post_types', __( 'Auto-insert post types', 'wpwing-table-of-contents-block' ) );
				$this->add_transferred( $transferred, 'rtoc_position', 'auto_insert_position', __( 'Auto-insert position', 'wpwing-table-of-contents-block' ) );
				if ( null !== $min_headings ) {
					$this->add_transferred( $transferred, $amount_key, 'auto_insert_min_headings', __( 'Auto-insert minimum headings', 'wpwing-table-of-contents-block' ) );
				}
			} else {
				$this->add_skipped(
					$skipped,
					'rtoc_display',
					__( 'No post types were enabled in Rich TOC, so existing WPWing auto-insert settings were preserved.', 'wpwing-table-of-contents-block' )
				);
			}
		}

		// Unsupported or deprecated Rich TOC options reported transparently.
		$unsupported = [
			'rtoc_list_h3_type'         => __( 'Separate H3 list marker styling is not supported - WPWing uses a unified semantic list style.', 'wpwing-table-of-contents-block' ),
			'rtoc_title_display'        => __( 'Title alignment is controlled natively via Gutenberg block styling.', 'wpwing-table-of-contents-block' ),
			'rtoc_font'                 => __( 'Font family overrides are skipped so the TOC inherits your active theme typography.', 'wpwing-table-of-contents-block' ),
			'rtoc_animation'            => __( 'Legacy JavaScript fade/slide animations are skipped to preserve zero-JS frontend performance.', 'wpwing-table-of-contents-block' ),
			'rtoc_exclude_post_id'      => __( 'Per-post ID exclusion lists are not imported - place or omit the block per post as needed.', 'wpwing-table-of-contents-block' ),
			'rtoc_exclude_page_id'      => __( 'Per-page ID exclusion lists are not imported - place or omit the block per page as needed.', 'wpwing-table-of-contents-block' ),
			'rtoc_exclude_css'          => __( 'Legacy Rich TOC CSS exclusion flag is not applicable.', 'wpwing-table-of-contents-block' ),
			'rtoc_back_button_position' => __( 'Floating back-to-TOC corner button placement is not supported.', 'wpwing-table-of-contents-block' ),
			'rtoc_back_button_text'     => __( 'Custom floating back-to-TOC button text is not supported.', 'wpwing-table-of-contents-block' ),
			'rtoc_title_color'          => __( 'Custom hex colors are managed via native Gutenberg block color controls.', 'wpwing-table-of-contents-block' ),
			'rtoc_text_color'           => __( 'Custom hex colors are managed via native Gutenberg block color controls.', 'wpwing-table-of-contents-block' ),
			'rtoc_back_color'           => __( 'Custom hex colors are managed via native Gutenberg block color controls.', 'wpwing-table-of-contents-block' ),
			'rtoc_border_color'         => __( 'Custom hex colors are managed via native Gutenberg block color controls.', 'wpwing-table-of-contents-block' ),
			'rtoc_h2_color'             => __( 'Custom hex colors are managed via native Gutenberg block color controls.', 'wpwing-table-of-contents-block' ),
			'rtoc_h3_color'             => __( 'Custom hex colors are managed via native Gutenberg block color controls.', 'wpwing-table-of-contents-block' ),
			'rtoc_back_button_color'    => __( 'Custom hex colors are managed via native Gutenberg block color controls.', 'wpwing-table-of-contents-block' ),
			'rtoc_h2_timeline'          => __( 'Timeline connector styling is not supported in this version.', 'wpwing-table-of-contents-block' ),
			'rtoc_h3_timeline'          => __( 'Timeline connector styling is not supported in this version.', 'wpwing-table-of-contents-block' ),
			'rtoc_open_text'            => __( 'Custom toggle open label is skipped in favor of accessible localized labels.', 'wpwing-table-of-contents-block' ),
			'rtoc_close_text'           => __( 'Custom toggle close label is skipped in favor of accessible localized labels.', 'wpwing-table-of-contents-block' ),
		];

		foreach ( $unsupported as $key => $reason ) {
			if ( array_key_exists( $key, $raw ) && '' !== $raw[ $key ] && null !== $raw[ $key ] && [] !== $raw[ $key ] ) {
				$this->add_skipped( $skipped, $key, $reason );
			}
		}

		return [
			'mapped'      => $mapped,
			'transferred' => $transferred,
			'skipped'     => $skipped,
		];
	}

	private function parse_heading_depth( $value ) {
		$normalized = strtolower( trim( (string) $value ) );
		if ( preg_match( '/^h?([2-6])$/', $normalized, $matches ) ) {
			return (int) $matches[1];
		}
		return null;
	}

	private function is_truthy_flag( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		$normalized = strtolower( trim( (string) $value ) );
		return in_array( $normalized, [ 'on', '1', 'true', 'yes', 'enable', 'enabled' ], true );
	}

	private function parse_post_types( $value ) {
		$items = [];
		$flags = [ 'on', 'off', '1', '0', 'true', 'false', 'yes', 'no', 'enable', 'enabled', 'disable', 'disabled', '' ];
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $item ) {
				if ( is_string( $key ) && '' !== trim( $key ) && ( is_bool( $item ) || is_int( $item ) || ( is_string( $item ) && in_array( strtolower( trim( $item ) ), $flags, true ) ) ) ) {
					if ( $this->is_truthy_flag( $item ) ) {
						$items[] = trim( $key );
					}
				} elseif ( is_string( $item ) && '' !== trim( $item ) ) {
					$items[] = trim( $item );
				}
			}
		} elseif ( is_string( $value ) && '' !== trim( $value ) ) {
			$parts = explode( ',', $value );
			foreach ( $parts as $part ) {
				$part = trim( $part );
				if ( '' !== $part ) {
					$items[] = $part;
				}
			}
		}

		return array_values( array_unique( $items ) );
	}

	private function resolve_position( array $raw, array &$skipped ) {
		if ( isset( $raw['rtoc_display_top'] ) && $this->is_truthy_flag( $raw['rtoc_display_top'] ) ) {
			return 'top';
		}

		if ( isset( $raw['rtoc_position'] ) && '' !== $raw['rtoc_position'] ) {
			$positions = [
				'before_first_heading'  => 'before_first_heading',
				'beforefirstheading'    => 'before_first_heading',
				'before_h2'             => 'before_first_heading',
				'after_first_paragraph' => 'after_first_paragraph',
				'afterfirstparagraph'   => 'after_first_paragraph',
				'top'                   => 'top',
			];
			$pos = strtolower( trim( (string) $raw['rtoc_position'] ) );
			if ( isset( $positions[ $pos ] ) ) {
				return $positions[ $pos ];
			}
			$this->add_skipped(
				$skipped,
				'rtoc_position',
				__( 'Unsupported Rich TOC auto-insert position - defaulted to "Before the first heading".', 'wpwing-table-of-contents-block' )
			);
		}

		return 'before_first_heading';
	}
}

wpwing_toc_register_importer( new WPWing_TOC_Importer_Rich_TOC() );

function wpwing_toc_get_rich_toc_settings() {
	$importer = wpwing_toc_get_importer_manager()->get( 'rich-toc' );
	return $importer ? $importer->get_raw_settings() : false;
}

function wpwing_toc_map_rich_toc_settings( array $rich_toc ) {
	$importer = wpwing_toc_get_importer_manager()->get( 'rich-toc' );
	if ( ! $importer ) {
		return [];
	}
	$result = $importer->map_settings( $rich_toc );
	return $result['mapped'];
}

function wpwing_toc_handle_rich_toc_import() {
	wpwing_toc_get_importer_manager()->handle_admin_import( 'rich-toc' );
}
add_action( 'admin_post_wpwing_toc_import_rich_toc', 'wpwing_toc_handle_rich_toc_import' );
