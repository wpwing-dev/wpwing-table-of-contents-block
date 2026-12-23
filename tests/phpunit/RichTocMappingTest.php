<?php

use PHPUnit\Framework\TestCase;

final class RichTocMappingTest extends TestCase {

	protected function setUp(): void {
		global $wpwing_toc_test_options, $wpwing_toc_test_transients;
		$wpwing_toc_test_options    = [];
		$wpwing_toc_test_transients = [];
	}

	public function test_detection_returns_false_when_no_rtoc_options_exist() {
		$this->assertFalse( wpwing_toc_get_rich_toc_settings() );
	}

	public function test_detection_collects_existing_rtoc_options() {
		global $wpwing_toc_test_options;

		$wpwing_toc_test_options['rtoc_title']            = 'Article Outline';
		$wpwing_toc_test_options['rtoc_headline_display'] = 'h3';

		$raw = wpwing_toc_get_rich_toc_settings();
		$this->assertIsArray( $raw );
		$this->assertSame( 'Article Outline', $raw['rtoc_title'] );
		$this->assertSame( 'h3', $raw['rtoc_headline_display'] );
		$this->assertArrayNotHasKey( 'rtoc_frame_design', $raw );
	}

	public function test_maps_core_rich_toc_settings_accurately() {
		$mapped = wpwing_toc_map_rich_toc_settings( [
			'rtoc_title'                   => 'Contents',
			'rtoc_headline_display'        => 'h4',
			'rtoc_display_headline_amount' => '3',
			'rtoc_frame_design'            => 'frame6',
			'rtoc_list_h2_type'            => 'ol2',
			'rtoc_open_close'              => 'on',
			'rtoc_initial_display'         => 'close',
			'rtoc_scroll_animation'        => 'on',
			'rtoc_back_toc_button'         => 'on',
			'rtoc_display'                 => [ 'post' => 'post', 'page' => 'page' ],
			'rtoc_position'                => 'after_first_paragraph',
		] );

		$this->assertSame( 'Contents', $mapped['block_defaults']['title_text'] );
		$this->assertSame( 2, $mapped['block_defaults']['min_level'] );
		$this->assertSame( 4, $mapped['block_defaults']['max_level'] );
		$this->assertSame( 3, $mapped['block_defaults']['min_headings'] );
		$this->assertSame( 'card', $mapped['block_defaults']['style_preset'] );
		$this->assertTrue( $mapped['block_defaults']['use_ol'] );
		$this->assertTrue( $mapped['block_defaults']['hierarchical_numbers'] );
		$this->assertTrue( $mapped['block_defaults']['collapsible'] );
		$this->assertTrue( $mapped['block_defaults']['start_collapsed'] );
		$this->assertTrue( $mapped['block_defaults']['add_smooth'] );
		$this->assertTrue( $mapped['block_defaults']['show_back_to_top'] );
		$this->assertSame( [ 'post', 'page' ], $mapped['auto_insert_post_types'] );
		$this->assertSame( 'after_first_paragraph', $mapped['auto_insert_position'] );
		$this->assertSame( 3, $mapped['auto_insert_min_headings'] );
	}

	public function test_frame_design_and_dark_color_presets() {
		$default = wpwing_toc_map_rich_toc_settings( [ 'rtoc_frame_design' => 'frame1' ] );
		$this->assertSame( 'default', $default['block_defaults']['style_preset'] );

		$boxed = wpwing_toc_map_rich_toc_settings( [ 'rtoc_frame_design' => 'frame3' ] );
		$this->assertSame( 'boxed', $boxed['block_defaults']['style_preset'] );

		$minimal = wpwing_toc_map_rich_toc_settings( [ 'rtoc_frame_design' => 'frame8' ] );
		$this->assertSame( 'minimal', $minimal['block_defaults']['style_preset'] );

		$dark = wpwing_toc_map_rich_toc_settings( [ 'rtoc_frame_design' => 'frame2', 'rtoc_color' => 'dark' ] );
		$this->assertSame( 'dark', $dark['block_defaults']['style_preset'] );
	}

	public function test_heading_depth_and_min_headings_edge_cases() {
		$importer = wpwing_toc_get_importer_manager()->get( 'rich-toc' );

		$h6 = $importer->map_settings( [
			'rtoc_headline_display' => 'H6',
			'rtoc_display_amount'   => '0',
		] );
		$this->assertSame( 2, $h6['mapped']['block_defaults']['min_level'] );
		$this->assertSame( 6, $h6['mapped']['block_defaults']['max_level'] );
		$this->assertSame( 1, $h6['mapped']['block_defaults']['min_headings'] );

		$invalid = $importer->map_settings( [ 'rtoc_headline_display' => 'h9' ] );
		$this->assertArrayNotHasKey( 'max_level', $invalid['mapped']['block_defaults'] );
		$this->assertContains( 'rtoc_headline_display', array_column( $invalid['skipped'], 'source' ) );
	}

	public function test_collapsible_respects_explicit_open_close_off() {
		$mapped = wpwing_toc_map_rich_toc_settings( [
			'rtoc_open_close'      => 'off',
			'rtoc_initial_display' => 'open',
		] );

		$this->assertFalse( $mapped['block_defaults']['collapsible'] );
		$this->assertFalse( $mapped['block_defaults']['start_collapsed'] );
	}

	public function test_auto_insert_display_top_and_empty_post_types() {
		$importer = wpwing_toc_get_importer_manager()->get( 'rich-toc' );

		$top = $importer->map_settings( [
			'rtoc_display'     => 'post, product',
			'rtoc_display_top' => 'on',
		] );
		$this->assertSame( [ 'post', 'product' ], $top['mapped']['auto_insert_post_types'] );
		$this->assertSame( 'top', $top['mapped']['auto_insert_position'] );

		$empty = $importer->map_settings( [ 'rtoc_display' => [] ] );
		$this->assertArrayNotHasKey( 'auto_insert_post_types', $empty['mapped'] );
		$this->assertContains( 'rtoc_display', array_column( $empty['skipped'], 'source' ) );
	}

	public function test_transparent_report_tracks_transferred_and_skipped_options() {
		$importer = wpwing_toc_get_importer_manager()->get( 'rich-toc' );
		$result   = $importer->map_settings( [
			'rtoc_title'            => 'Summary',
			'rtoc_headline_display' => 'h3',
			'rtoc_smooth_scroll'    => 'on',
			'rtoc_color'            => 'preset2',
			'rtoc_font'             => 'noto',
			'rtoc_animation'        => 'fade',
			'rtoc_list_h3_type'     => 'ol',
			'rtoc_exclude_post_id'  => '12,34',
			'rtoc_title_color'      => '#112233',
		] );

		$transferred_sources = array_column( $result['transferred'], 'source' );
		$skipped_sources     = array_column( $result['skipped'], 'source' );

		$this->assertContains( 'rtoc_title', $transferred_sources );
		$this->assertContains( 'rtoc_headline_display', $transferred_sources );
		$this->assertContains( 'rtoc_smooth_scroll', $transferred_sources );

		$this->assertContains( 'rtoc_color', $skipped_sources );
		$this->assertContains( 'rtoc_font', $skipped_sources );
		$this->assertContains( 'rtoc_animation', $skipped_sources );
		$this->assertContains( 'rtoc_list_h3_type', $skipped_sources );
		$this->assertContains( 'rtoc_exclude_post_id', $skipped_sources );
		$this->assertContains( 'rtoc_title_color', $skipped_sources );
	}

	public function test_run_import_sanitizes_rich_toc_options_and_filters_post_types() {
		global $wpwing_toc_test_options;

		$wpwing_toc_test_options['rtoc_title']            = '<b>Guide Contents</b>';
		$wpwing_toc_test_options['rtoc_display']          = [ 'post', 'attachment', 'nonexistent_cpt' ];
		$wpwing_toc_test_options['rtoc_headline_display'] = 'h5';
		$wpwing_toc_test_options['rtoc_frame_design']     = 'frame8';

		$importer = wpwing_toc_get_importer_manager()->get( 'rich-toc' );
		$report   = $importer->run_import();

		$this->assertIsArray( $report );
		$this->assertSame( 'rich-toc', $report['source_id'] );
		$this->assertSame( 'Guide Contents', $report['settings']['block_defaults']['title_text'] );
		$this->assertSame( [ 'post' ], $report['settings']['auto_insert_post_types'] );
		$this->assertSame( 2, $report['settings']['block_defaults']['min_level'] );
		$this->assertSame( 5, $report['settings']['block_defaults']['max_level'] );
		$this->assertSame( 'minimal', $report['settings']['block_defaults']['style_preset'] );
	}
}
