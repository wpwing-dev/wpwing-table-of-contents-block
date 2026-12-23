<?php

use PHPUnit\Framework\TestCase;

final class ImporterArchitectureTest extends TestCase {

	protected function setUp(): void {
		global $wpwing_toc_test_options, $wpwing_toc_test_transients;
		$wpwing_toc_test_options    = [];
		$wpwing_toc_test_transients = [];
	}

	public function test_core_importers_are_registered() {
		$manager = wpwing_toc_get_importer_manager();

		$luckywp  = $manager->get( 'luckywp' );
		$rich_toc = $manager->get( 'rich-toc' );

		$this->assertInstanceOf( WPWing_TOC_Importer::class, $luckywp );
		$this->assertInstanceOf( WPWing_TOC_Importer::class, $rich_toc );
		$this->assertSame( 'wpwing_toc_import_luckywp', $luckywp->get_action_name() );
		$this->assertSame( 'wpwing_toc_import_rich_toc', $rich_toc->get_action_name() );
		$this->assertSame( 'wpwing_toc_import_luckywp', $luckywp->get_nonce_action() );
		$this->assertSame( 'wpwing_toc_import_rich_toc', $rich_toc->get_nonce_action() );
	}

	public function test_detected_importers_reflect_database_options() {
		global $wpwing_toc_test_options;

		$this->assertSame( [], wpwing_toc_get_detected_importers() );

		$wpwing_toc_test_options['lwptoc_general'] = [ 'title' => 'Contents' ];
		$detected                                  = wpwing_toc_get_detected_importers();
		$this->assertArrayHasKey( 'luckywp', $detected );
		$this->assertArrayNotHasKey( 'rich-toc', $detected );

		$wpwing_toc_test_options['rtoc_title'] = 'Table of Contents';
		$detected                              = wpwing_toc_get_detected_importers();
		$this->assertArrayHasKey( 'luckywp', $detected );
		$this->assertArrayHasKey( 'rich-toc', $detected );
	}

	public function test_run_import_preserves_existing_defaults_and_sanitizes() {
		global $wpwing_toc_test_options;

		$wpwing_toc_test_options['wpwing_toc_settings'] = [
			'auto_insert_post_types'   => [ 'page' ],
			'auto_insert_position'     => 'top',
			'auto_insert_min_headings' => 3,
			'block_defaults'           => [
				'scrollspy'         => true,
				'show_reading_time' => true,
				'reading_time_wpm'  => 220,
			],
		];

		$wpwing_toc_test_options['lwptoc_general'] = [
			'title'              => '<b>Jump to</b>',
			'hierarchical'       => true,
			'numeration'         => 'decimalnested',
			'toggle'             => true,
			'hideItems'          => false,
			'smoothScroll'       => true,
			'smoothScrollOffset' => 60,
			'min'                => 2,
			'depth'              => 3,
		];

		$importer = wpwing_toc_get_importer_manager()->get( 'luckywp' );
		$report   = $importer->run_import();

		$this->assertIsArray( $report );
		$this->assertSame( 'luckywp', $report['source_id'] );
		$this->assertNotEmpty( $report['transferred'] );
		$this->assertNotEmpty( $report['skipped'] );

		$saved = get_option( 'wpwing_toc_settings' );
		$this->assertSame( 'Jump to', $saved['block_defaults']['title_text'] );
		$this->assertTrue( $saved['block_defaults']['scrollspy'] );
		$this->assertTrue( $saved['block_defaults']['show_reading_time'] );
		$this->assertSame( 220, $saved['block_defaults']['reading_time_wpm'] );
		// Auto-insert was not enabled in LuckyWP, so existing auto-insert config stays intact.
		$this->assertSame( [ 'page' ], $saved['auto_insert_post_types'] );
		$this->assertSame( 'top', $saved['auto_insert_position'] );
	}

	public function test_luckywp_report_lists_skipped_depth_and_appearance_options() {
		$importer = wpwing_toc_get_importer_manager()->get( 'luckywp' );
		$result   = $importer->map_settings( [
			'general'    => [
				'title' => 'Contents',
				'depth' => 4,
			],
			'autoInsert' => [
				'enable' => false,
			],
			'appearance' => [
				'colorScheme' => 'light',
				'width'       => 'auto',
			],
			'misc'       => [
				'hashFormat' => 'asheading',
			],
		] );

		$skipped_sources = array_column( $result['skipped'], 'source' );
		$this->assertContains( 'lwptoc_general.depth', $skipped_sources );
		$this->assertContains( 'lwptoc_autoInsert', $skipped_sources );
		$this->assertContains( 'lwptoc_appearance.colorScheme', $skipped_sources );
		$this->assertContains( 'lwptoc_appearance.width', $skipped_sources );
		$this->assertContains( 'lwptoc_misc.hashFormat', $skipped_sources );
	}

	public function test_import_report_transient_pops_once() {
		$payload = [
			'source_id'   => 'rich-toc',
			'source_name' => 'Rich Table of Contents',
			'transferred' => [ [ 'source' => 'rtoc_title', 'target' => 'block_defaults.title_text', 'label' => 'Custom title' ] ],
			'skipped'     => [],
		];

		wpwing_toc_store_import_report( $payload );

		$first = wpwing_toc_pop_import_report();
		$this->assertSame( $payload, $first );
		$this->assertNull( wpwing_toc_pop_import_report() );
	}

	public function test_run_import_returns_false_when_source_not_detected() {
		$importer = wpwing_toc_get_importer_manager()->get( 'rich-toc' );
		$this->assertFalse( $importer->run_import() );
	}
}
