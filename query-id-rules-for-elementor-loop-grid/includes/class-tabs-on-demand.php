<?php

namespace ELGQR;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Request-local render admission; the native page remains the only transport/context owner. */
class Tabs_On_Demand {
	private $repository;
	private $visibility;
	private $rules;
	private $templates = array();
	private $busy = false;
	private $uncached_documents = array();

	public function __construct( Rule_Repository $repository, Empty_Result_Visibility $visibility ) {
		$this->repository = $repository;
		$this->visibility = $visibility;
	}

	public function register() {
		add_filter( 'elementor/frontend/builder_content_data', array( $this, 'prepare' ), 20, 2 );
		add_filter( 'pre_option_elementor_element_cache_ttl', array( $this, 'document_cache_policy' ) );
	}

	public function document_cache_policy( $value ) {
		if ( ! empty( $this->uncached_documents ) && class_exists( '\Elementor\Plugin' ) ) {
			$document = \Elementor\Plugin::$instance->documents->get_current();
			if ( $document && isset( $this->uncached_documents[ $document->get_main_id() ] ) ) {
				return 'disable';
			}
		}
		return $value;
	}

	public function prepare( $data, $document_id ) {
		if ( ! is_array( $data ) || $this->busy || ! $this->is_public_view() ) {
			return $data;
		}
		if ( null === $this->rules ) {
			$this->rules = array();
			foreach ( $this->repository->all_enabled() as $rule ) {
				if ( ! isset( $this->rules[ $rule['query_id'] ] ) ) {
					$this->rules[ $rule['query_id'] ] = $rule;
				}
			}
		}
		$this->busy = true;
		try {
			return $this->walk( $data, absint( $document_id ) );
		} finally {
			$this->busy = false;
		}
	}

	private function is_public_view() {
		return 'GET' === ( $_SERVER['REQUEST_METHOD'] ?? '' )
			&& ! is_admin() && ! wp_doing_ajax()
			&& ! ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			&& ! is_preview() && ! is_feed() && ! is_customize_preview()
			&& ! isset( $_GET['elementor-preview'] ) && ! isset( $_GET['elgqr_full'] )
			&& '1' !== ( $_SERVER['HTTP_X_ELGQR_FULL'] ?? '' )
			// Let the existing page-cache preloader generate the complete native page.
			&& ! ( function_exists( 'wpfc_exclude_current_page' ) && preg_match( '/WP\sFastest\sCache\sPreload(\siPhone\sMobile)?\s*Bot/', $_SERVER['HTTP_USER_AGENT'] ?? '' ) )
			&& ! ( function_exists( 'trp_is_translation_editor' ) && trp_is_translation_editor() )
			&& ! post_password_required()
			&& class_exists( '\Elementor\Plugin' )
			&& ! \Elementor\Plugin::$instance->editor->is_edit_mode()
			&& ! \Elementor\Plugin::$instance->preview->is_preview_mode();
	}

	private function walk( array $nodes, $document_id ) {
		foreach ( $nodes as &$node ) {
			if ( 'nested-tabs' === ( $node['widgetType'] ?? '' ) ) {
				$node = $this->prepare_group( $node, $document_id );
			} elseif ( ! empty( $node['elements'] ) ) {
				$node['elements'] = $this->walk( $node['elements'], $document_id );
			}
		}
		return $nodes;
	}

	private function prepare_group( array $group, $document_id ) {
		$panels = $group['elements'] ?? array();
		$tabs = $group['settings']['tabs'] ?? array();
		if ( count( $panels ) < 2 || count( $panels ) !== count( $tabs ) || ! $this->valid_id( $group['id'] ?? '' ) ) {
			return $group;
		}
		$loops = array();
		$ids = array();
		$identity = null;
		foreach ( $panels as $panel ) {
			if ( 'container' !== ( $panel['elType'] ?? '' ) || 1 !== count( $panel['elements'] ?? array() ) ) {
				return $group;
			}
			$loop = $panel['elements'][0];
			$s = $loop['settings'] ?? array();
			$type = $loop['widgetType'] ?? '';
			$qid = $s['post_query_query_id'] ?? '';
			$rule = is_string( $qid ) ? ( $this->rules[ $qid ] ?? array() ) : array();
			if ( ! in_array( $type, array( 'loop-grid', 'loop-carousel' ), true )
				|| ! $this->valid_id( $loop['id'] ?? '' )
				|| isset( $ids[ $loop['id'] ?? '' ] )
				|| ! in_array( $s['_skin'] ?? 'post', array( '', 'post' ), true )
				|| empty( $rule ) || empty( $rule['empty_result']['enabled'] )
				|| ! empty( $rule['empty_result']['target_selector'] )
				|| ! empty( $s['__dynamic__'] ) || ! empty( $panel['settings']['__dynamic__'] )
				|| ! empty( $s['post_query_avoid_duplicates'] )
				|| ! empty( $loop['elements'] ) ) {
				return $group;
			}
			foreach ( $s['alternate_templates'] ?? array() as $alternate ) {
				if ( ! empty( $alternate['template_id'] ) ) {
					return $group;
				}
			}
			$template_id = absint( $s['template_id'] ?? 0 );
			$current = $type . ':' . $template_id;
			if ( ( null !== $identity && $identity !== $current ) || ! $this->supported_template( $template_id ) ) {
				return $group;
			}
			$identity = $current;
			$ids[ $loop['id'] ] = true;
			$loops[] = array( 'data' => $loop, 'rule' => $rule );
		}

		// Query through the actual widget, with the same Query ID/Related/Current Query hooks.
		// Do not synthesize an empty query to prevent rendering: that would hide unloaded tabs.
		$queried = array();
		$selected = 0;
		$maximum = -1;
		$has_empty = false;
		foreach ( $loops as $index => $item ) {
			$widget = \Elementor\Plugin::$instance->elements_manager->create_element_instance( $item['data'] );
			if ( ! $widget || ! is_callable( array( $widget, 'query_posts' ) ) ) {
				return $group;
			}
			$widget->query_posts();
			$query = $widget->get_query();
			if ( ! $query instanceof \WP_Query || (int) $query->get( 'elgqr_rule_id' ) !== (int) $item['rule']['id']
				|| $query->get( 'no_found_rows' ) || ! is_int( $query->found_posts ) ) {
				return $group;
			}
			$total = $query->found_posts;
			if ( $total < count( $query->posts ) || ( empty( $query->posts ) && $total > 0 ) ) {
				return $group;
			}
			$has_empty = $has_empty || empty( $query->posts );
			if ( $total > $maximum ) {
				$selected = $index;
				$maximum = $total;
			}
			$queried[] = $widget;
		}
		if ( ! $has_empty ) {
			$selected = 0;
		}
		if ( $maximum <= 0 ) {
			return $group;
		}

		$key = $document_id . ':' . $group['id'];
		$request = isset( $_GET['elgqr_tab'] ) && is_string( $_GET['elgqr_tab'] ) ? wp_unslash( $_GET['elgqr_tab'] ) : '';
		$paged_loops = array();
		foreach ( $loops as $index => $item ) {
			$page = $_GET[ 'e-page-' . $item['data']['id'] ] ?? null;
			if ( is_string( $page ) && preg_match( '/^[1-9][0-9]{0,5}$/D', $page ) ) {
				$paged_loops[] = $index;
			}
			if ( $request === $key . ':' . $item['data']['id'] ) {
				$selected = $index;
			}
		}
		// Native Load More builds its own URL and drops our selection parameter.
		// Render the pagination target; ambiguous multi-widget pagination stays native.
		if ( ! $request && $paged_loops ) {
			if ( count( $paged_loops ) > 1 ) {
				return $group;
			}
			$selected = $paged_loops[0];
		}
		foreach ( $queried as $widget ) {
			$this->visibility->capture_widget_result( $widget );
		}
		$deferred = false;
		foreach ( $loops as $index => $item ) {
			// Native Tabs initially shows the first panel before empty-result reconciliation.
			if ( 0 === $index || $index === $selected || empty( $queried[ $index ]->get_query()->posts ) ) {
				continue;
			}
			$id = $item['data']['id'];
			$markup = '<div class="elgqr-deferred" data-elgqr-tab="' . esc_attr( $key . ':' . $id ) . '" data-elgqr-widget="' . esc_attr( $id ) . '">';
			$markup .= $this->spinner_markup( $queried[ $index ] );
			$markup .= '<p role="status" aria-live="polite">' . esc_html__( 'Content loads when this tab is selected.', 'query-id-rules-for-elementor-loop-grid' ) . '</p>';
			// Always-usable link, including when JS fails or the plugin is later disabled.
			$url = add_query_arg( 'elgqr_full', '1', remove_query_arg( 'elgqr_tab' ) );
			$markup .= '<a class="elgqr-load" href="' . esc_url( $url ) . '">' . esc_html__( 'Load content', 'query-id-rules-for-elementor-loop-grid' ) . '</a></div>';
			$group['elements'][ $index ]['elements'][0] = array(
				'id' => $id, 'elType' => 'widget', 'widgetType' => 'html', 'elements' => array(),
				'settings' => array( 'html' => $markup, '_element_cache' => 'no' ),
			);
			$deferred = true;
		}
		if ( ! $deferred ) {
			return $group;
		}
		// Only transformed documents bypass the cache keyed by document, not selected tab.
		// Saved cache and nested card document policies remain native.
		$this->uncached_documents[ $document_id ] = true;
		// A partial response must never occupy the canonical full-page cache entry.
		// The subsequent complete GET retains the cache owner's normal policy.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		if ( function_exists( 'wpfc_exclude_current_page' ) ) {
			wpfc_exclude_current_page();
		}
		wp_enqueue_script( 'elgqr-tabs', ELGQR_URL . 'assets/tabs-on-demand.js', array( 'elementor-frontend', 'elgqr-frontend' ), ELGQR_VERSION, true );
		wp_add_inline_script( 'elgqr-tabs', 'window.ELGQR_TABS_TEXT = ' . wp_json_encode( array(
			'loading' => __( 'Loading content…', 'query-id-rules-for-elementor-loop-grid' ),
			'error' => __( 'Content could not be loaded. Try again or open the complete page.', 'query-id-rules-for-elementor-loop-grid' ),
			'retry' => __( 'Try again', 'query-id-rules-for-elementor-loop-grid' ),
		), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
		return $group;
	}

	private function spinner_markup( $widget ) {
		// Deferred loading still needs a visual indicator when the native icon is absent.
		$fallback = '<span class="e-load-more-spinner" aria-hidden="true"><span class="elgqr-spinner-icon elgqr-spinner-fallback"></span></span>';
		$settings = $widget->get_settings_for_display();
		$icon = $settings['load_more_spinner'] ?? array();
		if ( ! in_array( $settings['pagination_type'] ?? '', array( 'load_more_on_click', 'load_more_infinite_scroll' ), true )
			|| ! is_array( $icon ) || empty( $icon['value'] ) || empty( $icon['library'] ) || ! is_string( $icon['library'] )
			|| ! is_callable( array( '\Elementor\Icons_Manager', 'try_get_icon_html' ) ) ) {
			return $fallback;
		}
		// Native icon rendering owns font/inline SVG output. No Loop/card render is needed.
		$html = \Elementor\Icons_Manager::try_get_icon_html( $icon, array( 'aria-hidden' => 'true' ) );
		if ( ! is_string( $html ) || '' === $html ) {
			return $fallback;
		}
		if ( 'svg' !== $icon['library'] ) {
			\Elementor\Plugin::$instance->frontend->enqueue_font( $icon['library'] );
		}
		// Keep the original widget ID on the placeholder so its generated CSS variables apply.
		return '<span class="e-load-more-spinner" aria-hidden="true"><span class="elgqr-spinner-icon eicon-animation-spin">' . $html . '</span></span>';
	}

	private function valid_id( $id ) {
		return is_string( $id ) && 1 === preg_match( '/^[a-z0-9_-]{1,64}$/D', $id );
	}

	private function supported_template( $id ) {
		if ( ! array_key_exists( $id, $this->templates ) ) {
			$post = get_post( $id );
			$data = json_decode( get_post_meta( $id, '_elementor_data', true ), true );
			$this->templates[ $id ] = $post && 'publish' === $post->post_status && ! $post->post_password
				&& 'loop-item' === get_post_meta( $id, '_elementor_template_type', true )
				&& is_array( $data ) && ! empty( $data ) && $this->supported_card_nodes( $data );
		}
		return $this->templates[ $id ];
	}

	private function supported_card_nodes( array $nodes ) {
		foreach ( $nodes as $node ) {
			// These native widgets use the shared template assets and Elementor readyTrigger.
			// HTML/shortcode/third-party/nested loops may have document-level JS side effects.
			if ( 'widget' === ( $node['elType'] ?? '' ) && ! in_array( $node['widgetType'] ?? '', array( 'heading', 'text-editor', 'button', 'image', 'icon', 'divider', 'spacer' ), true ) ) {
				return false;
			}
			// Text Editor can execute shortcodes even though its widget name is native.
			$editor = $node['settings']['editor'] ?? '';
			if ( is_string( $editor ) && preg_match( '/<script\b|\[[a-zA-Z_][^\]]*\]/i', $editor ) ) {
				return false;
			}
			if ( ! empty( $node['elements'] ) && ! $this->supported_card_nodes( $node['elements'] ) ) {
				return false;
			}
		}
		return true;
	}
}
