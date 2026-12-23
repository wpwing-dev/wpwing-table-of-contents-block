<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPWing_TOC_Importer_Manager {

	private $importers = [];

	private $initialized = false;

	public function register( WPWing_TOC_Importer $importer ) {
		$this->importers[ $importer->get_id() ] = $importer;
	}

	public function get( $id ) {
		$this->maybe_init_hooks();
		return isset( $this->importers[ $id ] ) ? $this->importers[ $id ] : null;
	}

	public function get_all() {
		$this->maybe_init_hooks();
		return $this->importers;
	}

	public function get_detected() {
		$detected = [];
		foreach ( $this->get_all() as $id => $importer ) {
			if ( $importer->is_detected() ) {
				$detected[ $id ] = $importer;
			}
		}
		return $detected;
	}

	public function handle_admin_import( $id ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wpwing-table-of-contents-block' ) );
		}

		$importer = $this->get( $id );
		if ( null === $importer ) {
			wp_die( esc_html__( 'Unknown settings importer.', 'wpwing-table-of-contents-block' ) );
		}

		check_admin_referer( $importer->get_nonce_action() );

		$redirect = admin_url( 'admin.php?page=wpwing-toc' );
		$report   = $importer->run_import();

		if ( false === $report ) {
			wp_safe_redirect(
				add_query_arg(
					[
						'wpwing_toc_import' => 'notfound',
						'wpwing_toc_source' => $importer->get_id(),
					],
					$redirect
				)
			);
			exit;
		}

		wpwing_toc_store_import_report( $report );

		wp_safe_redirect(
			add_query_arg(
				[
					'wpwing_toc_import' => 'success',
					'wpwing_toc_source' => $importer->get_id(),
				],
				$redirect
			)
		);
		exit;
	}

	private function maybe_init_hooks() {
		if ( $this->initialized ) {
			return;
		}
		$this->initialized = true;
		if ( function_exists( 'do_action' ) ) {
			do_action( 'wpwing_toc_register_importers', $this );
		}
	}
}

function wpwing_toc_get_importer_manager() {
	static $manager = null;
	if ( null === $manager ) {
		$manager = new WPWing_TOC_Importer_Manager();
	}
	return $manager;
}

function wpwing_toc_register_importer( WPWing_TOC_Importer $importer ) {
	wpwing_toc_get_importer_manager()->register( $importer );
}

function wpwing_toc_get_detected_importers() {
	return wpwing_toc_get_importer_manager()->get_detected();
}

function wpwing_toc_get_import_report_transient_key() {
	$user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
	return 'wpwing_toc_import_report_' . $user_id;
}

function wpwing_toc_store_import_report( array $report ) {
	if ( ! function_exists( 'set_transient' ) ) {
		return;
	}
	$payload = [
		'source_id'   => isset( $report['source_id'] ) ? (string) $report['source_id'] : '',
		'source_name' => isset( $report['source_name'] ) ? (string) $report['source_name'] : '',
		'transferred' => isset( $report['transferred'] ) && is_array( $report['transferred'] ) ? $report['transferred'] : [],
		'skipped'     => isset( $report['skipped'] ) && is_array( $report['skipped'] ) ? $report['skipped'] : [],
	];
	$ttl = defined( 'MINUTE_IN_SECONDS' ) ? 5 * MINUTE_IN_SECONDS : 300;
	set_transient( wpwing_toc_get_import_report_transient_key(), $payload, $ttl );
}

function wpwing_toc_pop_import_report() {
	if ( ! function_exists( 'get_transient' ) ) {
		return null;
	}
	$key    = wpwing_toc_get_import_report_transient_key();
	$report = get_transient( $key );
	if ( is_array( $report ) ) {
		if ( function_exists( 'delete_transient' ) ) {
			delete_transient( $key );
		}
		return $report;
	}
	return null;
}
