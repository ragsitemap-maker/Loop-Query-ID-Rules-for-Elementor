<?php

namespace ELGQR;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Query_Registry {
	private $repository;

	private $applier;

	public function __construct( Rule_Repository $repository, Query_Applier $applier ) {
		$this->repository = $repository;
		$this->applier    = $applier;
	}

	public function register_rules() {
		$registered = array();
		$applier    = $this->applier;

		foreach ( $this->repository->all_enabled() as $rule ) {
			if ( isset( $registered[ $rule['query_id'] ] ) ) {
				continue;
			}

			$registered[ $rule['query_id'] ] = $rule;
			$hook = 'elementor/query/' . $rule['query_id'];

			add_action(
				$hook,
				static function ( $query, $widget = null ) use ( $applier, $rule ) {
					$applier->apply( $query, $widget, $rule );
				},
				10,
				2
			);
		}

		if ( empty( $registered ) ) {
			return;
		}

		// Related fallback creates a second query without the Query ID action.
		add_filter(
			'elementor/query/fallback_query_args',
			static function ( $args, $widget ) use ( $registered, $applier ) {
				if (
					! is_object( $widget )
					|| ! method_exists( $widget, 'get_name' )
					|| ! in_array( $widget->get_name(), array( 'loop-grid', 'loop-carousel' ), true )
					|| ! method_exists( $widget, 'get_query_name' )
					|| ! method_exists( $widget, 'get_settings_for_display' )
				) {
					return $args;
				}

				$query_id = $widget->get_settings_for_display( $widget->get_query_name() . '_query_id' );
				if ( ! is_string( $query_id ) || ! isset( $registered[ $query_id ] ) ) {
					return $args;
				}

				$rule  = $registered[ $query_id ];
				$token = wp_generate_uuid4();
				$args['elgqr_fallback_query'] = $token;
				$setup = static function ( $query ) use ( $token, $widget, $rule, $applier, &$setup ) {
					if ( $token !== $query->get( 'elgqr_fallback_query' ) ) {
						return;
					}

					remove_action( 'pre_get_posts', $setup, 10 );
					unset( $query->query_vars['elgqr_fallback_query'] );
					$applier->apply( $query, $widget, $rule );
				};
				add_action( 'pre_get_posts', $setup, 10 );
				return $args;
			},
			10,
			2
		);
	}
}
