<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wpwing_toc_get_align_class( $attributes ) {
	return isset( $attributes['align'] ) ? 'align' . $attributes['align'] : '';
}

function wpwing_toc_get_blocks( $post_content ) {
	static $cache = [];
	$key = md5( $post_content );
	if ( ! array_key_exists( $key, $cache ) ) {
		$cache[ $key ] = parse_blocks( $post_content );
	}
	return $cache[ $key ];
}

/**
 * Render block output
 *
 * @since 1.0.0
 */
function wpwing_toc_render_callback( $attributes ) {
	$is_backend = defined( 'REST_REQUEST' ) && true === REST_REQUEST && 'edit' === filter_input( INPUT_GET, 'context' );

	$alignClass = wpwing_toc_get_align_class( $attributes );

	// Get all the blocks from post content
	$post = get_post();
	if ( ! $post ) {
		return '';
	}
	$blocks = wpwing_toc_get_blocks( $post->post_content );

	$effective_title = ! empty( $attributes['title_text'] ) ? $attributes['title_text'] : __( 'Table of Contents', 'wpwing-table-of-contents-block' );

	// If no block found
	if ( empty( $blocks ) ) {
		$html = '';
		if ( $is_backend === true ) {
			if ( $attributes['no_title'] === false ) {
				$html = '<h2 class="wpwing-toc-title ' . esc_attr( $alignClass ) . '">' . esc_html( $effective_title ) . '</h2>';
			}
			$html .= '<p class="components-notice is-warning ' . esc_attr( $alignClass ) . '">' . esc_html__( 'No content found. Save or update the post first.', 'wpwing-table-of-contents-block' ) . '</p>';
		}

		return $html;
	}

	$headings = wpwing_toc_filter_headings_recursive( $blocks );

	// Enrich headings with pages as a data-attribute
	$headings = wpwing_toc_add_pagenumber( $blocks, $headings );

	$headings_clean = array_map( 'trim', $headings );

	if ( empty( $headings_clean ) ) {
		$html = '';
		if ( $is_backend === true ) {
			if ( $attributes['no_title'] === false ) {
				$html = '<h2 class="wpwing-toc-title ' . esc_attr( $alignClass ) . '">' . esc_html( $effective_title ) . '</h2>';
			}

			$html .= '<p class="components-notice is-warning ' . esc_attr( $alignClass ) . '">' . esc_html__( 'Add Heading blocks to your post and the TOC will appear here.', 'wpwing-table-of-contents-block' ) . '</p>';
		}

		return $html;
	}

	$min_headings = isset( $attributes['min_headings'] ) ? (int) $attributes['min_headings'] : 1;
	if ( $min_headings > 1 ) {
		$min_lv           = (int) $attributes['min_level'];
		$max_lv           = (int) $attributes['max_level'];
		$kw_for_threshold = array_filter( array_map( 'trim', explode( ',', isset( $attributes['exclude_keywords'] ) ? $attributes['exclude_keywords'] : '' ) ) );
		$eligible         = 0;
		foreach ( $headings_clean as $headline ) {
			if ( ! wpwing_toc_heading_excluded( $headline, $min_lv, $max_lv, $kw_for_threshold ) ) {
				$eligible++;
			}
		}
		if ( $eligible < $min_headings ) {
			if ( $is_backend ) {
				/* translators: 1: current heading count, 2: required minimum */
				return '<p class="components-notice is-info ' . esc_attr( $alignClass ) . '">' . esc_html( sprintf( __( 'TOC hidden: %1$d qualifying heading(s) found, minimum required is %2$d.', 'wpwing-table-of-contents-block' ), $eligible, $min_headings ) ) . '</p>';
			}
			return '';
		}
	}

	if ( $attributes['add_smooth'] === true && ! $is_backend ) {
		add_action( 'wp_footer', 'wpwing_toc_print_smooth_scroll_style' );
	}

	if ( ! empty( $attributes['scroll_offset'] ) && (int) $attributes['scroll_offset'] > 0 && ! $is_backend ) {
		wpwing_toc_scroll_offset( (int) $attributes['scroll_offset'] );
		add_action( 'wp_footer', 'wpwing_toc_print_scroll_offset_style' );
	}

	if ( ! empty( $attributes['sticky'] ) && ! $is_backend ) {
		if ( ! empty( $attributes['scroll_offset'] ) && (int) $attributes['scroll_offset'] > 0 ) {
			wpwing_toc_scroll_offset( (int) $attributes['scroll_offset'] );
		}
		add_action( 'wp_footer', 'wpwing_toc_print_sticky_style' );
	}

	if ( ( ! empty( $attributes['collapsible'] ) && 'native' !== ( $attributes['collapse_mode'] ?? 'js' ) || ! empty( $attributes['show_back_to_top'] ) || ! empty( $attributes['add_back_to_top'] ) || ! empty( $attributes['copy_anchor'] ) ) && ! $is_backend ) {
		add_action( 'wp_footer', 'wpwing_toc_print_frontend_script' );
	}

	if ( ! empty( $attributes['scrollspy'] ) && ! $is_backend ) {
		add_action( 'wp_footer', 'wpwing_toc_print_scrollspy_script' );
	}

	return wpwing_toc_generate_toc( $headings_clean, $attributes );
}

/**
 * Print smooth scroll CSS in the footer when the toggle is enabled.
 * Named function so add_action deduplicates it if multiple TOC blocks are on the page.
 *
 * @since 1.0.0
 */
function wpwing_toc_print_smooth_scroll_style() {
	echo '<style>@media (prefers-reduced-motion: no-preference){html{scroll-behavior:smooth}}</style>';
}

// Holds the largest scroll offset requested by any TOC block on the page.
function wpwing_toc_scroll_offset( $set = null ) {
	static $offset = 0;
	if ( null !== $set ) {
		$offset = max( $offset, (int) $set );
	}
	return $offset;
}

/**
 * Print scroll offset CSS so anchors are not hidden under sticky/fixed headers.
 * Named function so add_action deduplicates it if multiple TOC blocks are on the page.
 *
 * @since 1.6.0
 */
function wpwing_toc_print_scroll_offset_style() {
	$offset = wpwing_toc_scroll_offset();
	if ( $offset > 0 ) {
		echo '<style>h1[id],h2[id],h3[id],h4[id],h5[id],h6[id]{scroll-margin-top:' . (int) $offset . 'px}</style>';
	}
}

/**
 * Print sticky TOC CSS in the footer when sticky mode is enabled on any TOC.
 * Sets the top offset dynamically based on scroll offset.
 * Named function so add_action deduplicates it if multiple TOC blocks are on the page.
 *
 * @since 1.14.0
 */
function wpwing_toc_print_sticky_style() {
	$offset = wpwing_toc_scroll_offset();
	$top    = ( $offset > 0 ) ? (int) $offset : 20;
	echo '<style>.wpwing-toc.wpwing-toc--sticky{--wpwing-toc-sticky-top:' . (int) $top . 'px;}</style>';
}

/**
 * Print interactive feature JS in the footer (collapsible toggle + back to top).
 * Named function so add_action deduplicates it if multiple TOC blocks are on the page.
 *
 * @since 1.1.0
 */
function wpwing_toc_print_frontend_script() {
	?>
	<script>
	(function () {
		document.querySelectorAll('.wpwing-toc--collapsible').forEach(function (toc) {
			var btn  = toc.querySelector('.wpwing-toc-toggle');
			var list = toc.querySelector('.wpwing-toc-list');
			if ( btn && list ) {
				// Collapse via JS so no-JS readers still see the full list
				if (toc.classList.contains('wpwing-toc--start-collapsed')) {
					btn.setAttribute('aria-expanded', 'false');
					list.hidden = true;
				}
				btn.addEventListener('click', function () {
					var expanded = btn.getAttribute('aria-expanded') === 'true';
					btn.setAttribute('aria-expanded', String( ! expanded));
					list.hidden = expanded;
				});
			}
		});

		var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		var smoothEnabled = ! reducedMotion && !! document.querySelector('.wpwing-toc a.smooth-scroll');
		document.querySelectorAll('.wpwing-toc-back-top').forEach(function (link) {
			link.addEventListener('click', function (e) {
				e.preventDefault();
				window.scrollTo({ top: 0, behavior: smoothEnabled ? 'smooth' : 'auto' });
			});
		});

		var copiedLabel = <?php echo wp_json_encode( __( 'Link copied to clipboard', 'wpwing-table-of-contents-block' ) ); ?>;
		var copyFailedLabel = <?php echo wp_json_encode( __( 'Could not copy link', 'wpwing-table-of-contents-block' ) ); ?>;
		document.querySelectorAll('.wpwing-toc-copy').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var url = btn.getAttribute('data-clipboard-text');
				var toc = btn.closest('.wpwing-toc');
				var status = toc ? toc.querySelector('.wpwing-toc-status') : null;
				if ( ! url || ! navigator.clipboard ) {
					if ( status ) {
						status.textContent = '';
						status.textContent = copyFailedLabel;
					}
					return;
				}
				navigator.clipboard.writeText(url).then(function () {
					btn.classList.add('is-copied');
					if ( status ) {
						status.textContent = '';
						status.textContent = copiedLabel;
					}
					setTimeout(function () { btn.classList.remove('is-copied'); }, 1500);
				}).catch(function () {
					if ( status ) {
						status.textContent = '';
						status.textContent = copyFailedLabel;
					}
				});
			});
		});
	})();
	</script>
	<?php
}

/**
 * Print scrollspy (active heading highlight) script in the footer.
 * Named function so add_action deduplicates it if multiple TOC blocks are on the page.
 *
 * @since 1.13.0
 */
function wpwing_toc_print_scrollspy_script() {
	$offset = (int) wpwing_toc_scroll_offset();
	?>
	<script>
	(function () {
		if ( ! ('IntersectionObserver' in window) ) {
			return;
		}
		var tocs = document.querySelectorAll('.wpwing-toc--scrollspy');
		if ( ! tocs.length ) {
			return;
		}
		var linkMap = {};
		var headings = [];
		var currentPath = window.location.pathname.replace(/\/$/, '');
		tocs.forEach(function (toc) {
			var links = toc.querySelectorAll('.wpwing-toc-list a[href*="#"]');
			links.forEach(function (link) {
				if ( link.origin !== window.location.origin ) {
					return;
				}
				if ( link.pathname.replace(/\/$/, '') !== currentPath ) {
					return;
				}
				if ( link.search && link.search !== window.location.search ) {
					return;
				}
				var href = link.getAttribute('href') || '';
				var hashIndex = href.indexOf('#');
				var raw = hashIndex !== -1 ? href.slice(hashIndex + 1) : '';
				if ( ! raw ) {
					return;
				}
				var decoded = raw;
				try {
					decoded = decodeURIComponent(raw);
				} catch (e) {
					decoded = raw;
				}
				var el = document.getElementById(decoded) || document.getElementById(raw);
				if ( ! el ) {
					return;
				}
				var key = el.id;
				if ( ! linkMap[key] ) {
					linkMap[key] = [];
					headings.push(el);
				}
				linkMap[key].push(link);
			});
		});
		if ( ! headings.length ) {
			return;
		}
		headings.sort(function (a, b) {
			return (a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING) ? -1 : 1;
		});

		var activeId = '';
		function setActive(id) {
			if ( id === activeId ) {
				return;
			}
			activeId = id;
			Object.keys(linkMap).forEach(function (key) {
				var isActive = key === id;
				linkMap[key].forEach(function (link) {
					if ( isActive ) {
						link.classList.add('is-active');
						link.setAttribute('aria-current', 'location');
					} else {
						link.classList.remove('is-active');
						link.removeAttribute('aria-current');
					}
				});
			});
		}

		var states = {};
		var topMargin = <?php echo (int) $offset; ?>;
		var rootMargin = '-' + topMargin + 'px 0px -70% 0px';

		var observer = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				states[entry.target.id] = {
					isIntersecting: entry.isIntersecting,
					top: entry.boundingClientRect.top
				};
			});

			var current = '';
			for ( var i = 0; i < headings.length; i++ ) {
				var h = headings[i];
				var s = states[h.id];
				if ( s && s.isIntersecting ) {
					current = h.id;
					break;
				}
			}

			if ( ! current ) {
				for ( var j = headings.length - 1; j >= 0; j-- ) {
					var hj = headings[j];
					var sj = states[hj.id];
					if ( sj && sj.top < (topMargin + 100) ) {
						current = hj.id;
						break;
					}
				}
			}

			if ( current ) {
				setActive(current);
			}
		}, { rootMargin: rootMargin });

		headings.forEach(function (h) {
			observer.observe(h);
		});

		window.addEventListener('scroll', function () {
			if ( window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 30 ) {
				if ( headings.length ) {
					setActive(headings[headings.length - 1].id);
				}
			}
		}, { passive: true });
	})();
	</script>
	<?php
}

/**
 * Return all headings with a recursive walk through all blocks.
 * This includes groups and reusable block with groups within reusable blocks.
 *
 * @since 1.0.0
 */
function wpwing_toc_filter_headings_recursive( array $blocks ) {
	$arr = [];
	foreach ( $blocks as $block ) {
		if ( ! is_array( $block ) || ! isset( $block['blockName'] ) ) {
			continue;
		}
		if ( $block['blockName'] === 'core/heading' && ! empty( $block['innerHTML'] ) ) {
			if ( preg_match( '/(<h[1-6])/i', $block['innerHTML'] ) ) {
				$arr[] = $block['innerHTML'];
			}
		} elseif ( $block['blockName'] === 'core/block' && isset( $block['attrs']['ref'] ) ) {
			$reusable_post = get_post( $block['attrs']['ref'] );
			if ( $reusable_post ) {
				$arr = array_merge( $arr, wpwing_toc_filter_headings_recursive( wpwing_toc_get_blocks( $reusable_post->post_content ) ) );
			}
		} elseif ( ! empty( $block['innerBlocks'] ) ) {
			$arr = array_merge( $arr, wpwing_toc_filter_headings_recursive( $block['innerBlocks'] ) );
		}
	}
	return $arr;
}

/**
 * Headings with pages as a data-attribute
 *
 * @since 1.0.0
 */
function wpwing_toc_add_pagenumber( array $blocks, array $headings, int $pages = 1 ) {
	foreach ( $blocks as $block ) {
		if ( ! is_array( $block ) || ! isset( $block['blockName'] ) ) {
			continue;
		}
		if ( $block['blockName'] === 'core/nextpage' ) {
			$pages++;
		} elseif ( $block['blockName'] === 'core/heading' && ! empty( $block['innerHTML'] ) ) {
			foreach ( $headings as &$innerHeading ) {
				if ( $innerHeading === $block['innerHTML'] ) {
					$innerHeading = preg_replace( '/(<h[1-6])/i', '$1 data-page="' . $pages . '"', $block['innerHTML'] );
					break;
				}
			}
			unset( $innerHeading );
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$headings = wpwing_toc_add_pagenumber( $block['innerBlocks'], $headings, $pages );
		}
	}
	return $headings;
}

// Recursively search parsed blocks for a named attribute on a specific block type.
function wpwing_toc_get_block_attr( array $blocks, $block_name, $attr_name, $default = null ) {
	foreach ( $blocks as $block ) {
		if ( isset( $block['blockName'] ) && $block['blockName'] === $block_name ) {
			return isset( $block['attrs'][ $attr_name ] ) ? $block['attrs'][ $attr_name ] : $default;
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$found = wpwing_toc_get_block_attr( $block['innerBlocks'], $block_name, $attr_name, null );
			if ( null !== $found ) {
				return $found;
			}
		}
	}
	return $default;
}

// True when a heading should be skipped from the TOC (out of level range, hidden class, or keyword match).
function wpwing_toc_heading_excluded( $headline, $min_level, $max_level, array $exclude_keywords ) {
	$level = (int) $headline[2];
	if ( $level < $min_level || $level > $max_level ) {
		return true;
	}
	if ( strpos( $headline, 'wpwing-toc-hidden' ) !== false ) {
		return true;
	}
	if ( ! empty( $exclude_keywords ) ) {
		$text = strip_tags( $headline );
		foreach ( $exclude_keywords as $kw ) {
			if ( $kw !== '' && stripos( $text, $kw ) !== false ) {
				return true;
			}
		}
	}
	return false;
}

// Return the custom HTML anchor already set on a heading tag (via the block's Advanced panel), or ''.
// Used by BOTH the content-side ID writer and the TOC link builder; they must stay in lockstep.
function wpwing_toc_existing_anchor( $html ) {
	if ( preg_match( '/<h[1-6][^>]*\bid=(["\'])(.*?)\1/i', $html, $m ) ) {
		return $m[2];
	}
	return '';
}

// Return a document-unique anchor, appending -2, -3 ... on collision. $seen tracks counts by base.
function wpwing_toc_unique_anchor( $base, array &$seen ) {
	if ( ! isset( $seen[ $base ] ) ) {
		$seen[ $base ] = 0;
		return $base;
	}
	$seen[ $base ]++;
	return $base . '-' . $seen[ $base ];
}

/**
 * Add IDs to the H1-6 content
 *
 * @since 1.0.0
 */
function wpwing_toc_add_ids_to_content( $content ) {
	if ( has_block( 'wpwing/toc', get_the_ID() ) || wpwing_toc_auto_insert_applies() ) {
		$blocks           = parse_blocks( $content );
		$defaults         = wpwing_toc_get_settings()['block_defaults'];
		$add_back_to_top  = (bool) wpwing_toc_get_block_attr( $blocks, 'wpwing/toc', 'add_back_to_top', ! empty( $defaults['add_back_to_top'] ) );
		$exclude_keywords = array_filter( array_map( 'trim', explode( ',', (string) wpwing_toc_get_block_attr( $blocks, 'wpwing/toc', 'exclude_keywords', $defaults['exclude_keywords'] ?? '' ) ) ) );
		$seen             = [];
		$blocks           = wpwing_toc_add_ids_to_blocks( $blocks, $add_back_to_top, $exclude_keywords, $seen );
		$content          = serialize_blocks( $blocks );
	}

	return $content;
}

// Recursively walk all blocks (including nested groups) and add anchor IDs to headings.
function wpwing_toc_add_ids_to_blocks( array $blocks, bool $add_back_to_top = false, array $exclude_keywords = [], array &$seen = [] ) {
	$back_to_top_link = $add_back_to_top
		? '<a href="#top" class="wpwing-toc-back-top">' . esc_html__( 'Back to top', 'wpwing-table-of-contents-block' ) . '</a>'
		: '';

	foreach ( $blocks as &$block ) {
		if ( isset( $block['blockName'] ) && $block['blockName'] === 'core/heading' && ! empty( $block['innerHTML'] ) && isset( $block['innerContent'][0] ) ) {
			$keyword_excluded = false;
			if ( $back_to_top_link && ! empty( $exclude_keywords ) ) {
				$heading_text = strip_tags( $block['innerHTML'] );
				foreach ( $exclude_keywords as $kw ) {
					if ( $kw !== '' && stripos( $heading_text, $kw ) !== false ) {
						$keyword_excluded = true;
						break;
					}
				}
			}
			$link                     = ( $back_to_top_link && strpos( $block['innerHTML'], 'wpwing-toc-hidden' ) === false && ! $keyword_excluded ) ? $back_to_top_link : '';
			// A custom anchor set on the heading wins; only generated anchors advance the dedup counter
			$anchor = wpwing_toc_existing_anchor( $block['innerHTML'] );
			if ( '' === $anchor ) {
				$anchor = wpwing_toc_unique_anchor( wpwing_toc_sanitize_string( strip_tags( $block['innerHTML'] ) ), $seen );
			}
			$block['innerHTML']       = wpwing_toc_apply_anchor( $block['innerHTML'], $anchor ) . $link;
			$block['innerContent'][0] = wpwing_toc_apply_anchor( $block['innerContent'][0], $anchor ) . $link;
		} elseif ( ! empty( $block['innerBlocks'] ) ) {
			$block['innerBlocks'] = wpwing_toc_add_ids_to_blocks( $block['innerBlocks'], $add_back_to_top, $exclude_keywords, $seen );
		}
	}

	return $blocks;
}

add_filter( 'the_content', 'wpwing_toc_add_ids_to_content', 1 );

// Set a known anchor id on every heading tag in the given HTML fragment.
function wpwing_toc_apply_anchor( $html, $anchor ) {
	// Remove non-breaking space entites from input HTML
	$html_wo_nbsp = str_replace( "&nbsp;", " ", $html );

	if (  ! $html_wo_nbsp ) {
		return $html;
	}

	libxml_use_internal_errors( true );
	$dom = new \DOMDocument();
	// The encoding prolog stops libxml treating UTF-8 input as Latin-1 (mojibake)
	$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html_wo_nbsp, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();

	// Use xpath to select the Heading html tags.
	$xpath = new \DOMXPath( $dom );
	$tags  = $xpath->evaluate( "//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6]" );

	foreach ( $tags as $tag ) {
		$tag->setAttribute( 'id', $anchor );
	}

	// Save the HTML changes
	$content = $dom->saveHTML( $dom->documentElement );

	return $content;
}

// Full URL of a given page of the current paginated post; mirrors core _wp_link_page().
function wpwing_toc_page_url( $page_num ) {
	global $wp_rewrite;
	$permalink = get_permalink();
	if ( $page_num <= 1 ) {
		return $permalink;
	}
	$post = get_post();
	if ( ! $wp_rewrite instanceof WP_Rewrite || ! $wp_rewrite->using_permalinks() || ( $post && in_array( $post->post_status, [ 'draft', 'pending' ], true ) ) ) {
		return add_query_arg( 'page', $page_num, $permalink );
	}
	if ( 'page' === get_option( 'show_on_front' ) && $post && (int) get_option( 'page_on_front' ) === $post->ID ) {
		return trailingslashit( $permalink ) . user_trailingslashit( $wp_rewrite->pagination_base . '/' . $page_num, 'single_paged' );
	}
	return trailingslashit( $permalink ) . user_trailingslashit( $page_num, 'single_paged' );
}

/**
 * Generate final Table of Contents
 *
 * @since 1.0.0
 */
function wpwing_toc_generate_toc( $headings, $attributes ) {
	static $toc_instance = 0;
	$toc_instance++;

	$list = '';

	$hierarchical = ! empty( $attributes['hierarchical_numbers'] );
	$numbering_style = isset( $attributes['numbering_style'] ) ? $attributes['numbering_style'] : ( $hierarchical ? 'hierarchical' : 'decimal' );
	if ( $hierarchical ) {
		$numbering_style = 'hierarchical';
	}
	$custom_numbers = in_array( $numbering_style, [ 'hierarchical', 'roman', 'alpha', 'padded' ], true );
	$listtype     = ( $attributes['use_ol'] === true && ! $custom_numbers ) ? 'ol' : 'ul';
	$absolute_url = $attributes['use_absolute_urls'] === true ? get_permalink() : '';
	$link_class   = $attributes['add_smooth'] === true ? 'smooth-scroll' : '';
	$flat_class   = ! empty( $attributes['remove_indent'] ) ? 'wpwing-toc-list--flat' : '';
	$scrollspy    = ! empty( $attributes['scrollspy'] );
	$sticky       = ! empty( $attributes['sticky'] );

	$collapsible      = ! empty( $attributes['collapsible'] );
	$copy_anchor      = ! empty( $attributes['copy_anchor'] );
	$permalink        = $copy_anchor ? get_permalink() : '';
	$style_preset     = isset( $attributes['style_preset'] ) ? $attributes['style_preset'] : 'default';
	$show_back_to_top = ! empty( $attributes['show_back_to_top'] );
	$list_id          = $collapsible ? 'wpwing-toc-list-' . $toc_instance : '';

	$min_level          = (int) $attributes['min_level'];
	$max_level          = (int) $attributes['max_level'];
	$show_heading_count = ! empty( $attributes['show_heading_count'] );
	$show_reading_time  = ! empty( $attributes['show_reading_time'] );
	$reading_time_wpm   = isset( $attributes['reading_time_wpm'] ) ? max( 50, (int) $attributes['reading_time_wpm'] ) : 200;
	$exclude_keywords   = array_filter( array_map( 'trim', explode( ',', isset( $attributes['exclude_keywords'] ) ? $attributes['exclude_keywords'] : '' ) ) );
	$seen               = [];

	$eligible_count = 0;
	if ( $show_heading_count ) {
		foreach ( $headings as $headline ) {
			if ( ! wpwing_toc_heading_excluded( $headline, $min_level, $max_level, $exclude_keywords ) ) {
				$eligible_count++;
			}
		}
	}

	// Collect visible items. Anchors are deduped across every heading (in document order)
	// so the hrefs stay in lockstep with the IDs added to the content by the_content filter.
	$items = [];
	foreach ( $headings as $line => $headline ) {
		$title = strip_tags( $headline );
		// Mirror of the content-side logic: custom anchor wins, generated ones advance the counter
		$link  = wpwing_toc_existing_anchor( $headline );
		if ( '' === $link ) {
			$link = wpwing_toc_unique_anchor( wpwing_toc_sanitize_string( $title ), $seen );
		}

		if ( wpwing_toc_heading_excluded( $headline, $min_level, $max_level, $exclude_keywords ) ) {
			continue;
		}

		libxml_use_internal_errors( true );
		$dom = new \DOMDocument();
		$dom->loadHTML( $headline, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		$xpath    = new \DOMXPath( $dom );
		$nodes    = $xpath->query( '//*/@data-page' );
		$page_num = isset( $nodes[0] ) ? (int) $nodes[0]->nodeValue : 1;
		$base_url = ( $page_num > 1 ) ? wpwing_toc_page_url( $page_num ) : $absolute_url;

		$items[] = [
			'depth'  => (int) $headline[2],
			'title'  => $title,
			'link'   => $link,
			'page'   => $page_num,
			'href'   => esc_url( $base_url . '#' . $link ),
		];
	}

	if ( empty( $items ) ) {
		return '';
	}

	// Render items as a balanced nested list. A stack of heading depths tracks the open
	// <li> ancestors; level jumps (e.g. H2 -> H4) collapse to a single nesting step.
	$depth_stack = [];
	$counters    = [];
	foreach ( $items as $it ) {
		$depth = $it['depth'];

		if ( empty( $depth_stack ) ) {
			$list .= '<li>';
			$depth_stack[] = $depth;
		} elseif ( $depth > end( $depth_stack ) ) {
			$list .= "<{$listtype}><li>";
			$depth_stack[] = $depth;
		} else {
			while ( count( $depth_stack ) > 1 && $depth < end( $depth_stack ) ) {
				$list .= "</li></{$listtype}>";
				array_pop( $depth_stack );
			}
			$list .= '</li><li>';
			array_pop( $depth_stack );
			$depth_stack[] = $depth;
		}

		$number_html = '';
		if ( $custom_numbers ) {
			$level              = count( $depth_stack );
			$counters[ $level ] = isset( $counters[ $level ] ) ? $counters[ $level ] + 1 : 1;
			foreach ( array_keys( $counters ) as $lvl ) {
				if ( $lvl > $level ) {
					unset( $counters[ $lvl ] );
				}
			}

			if ( 'hierarchical' === $numbering_style ) {
				$parts = [];
				for ( $lvl = 1; $lvl <= $level; $lvl++ ) {
					$parts[] = isset( $counters[ $lvl ] ) ? $counters[ $lvl ] : 1;
				}
				$num_str = implode( '.', $parts );
			} elseif ( 'roman' === $numbering_style ) {
				$num_str = wpwing_toc_integer_to_roman( $counters[ $level ] ) . '.';
			} elseif ( 'alpha' === $numbering_style ) {
				$num_str = wpwing_toc_integer_to_alpha( $counters[ $level ] ) . '.';
			} elseif ( 'padded' === $numbering_style ) {
				$num_str = sprintf( '%02d.', $counters[ $level ] );
			} else {
				$num_str = $counters[ $level ] . '.';
			}

			$number_html = '<span class="wpwing-toc-number" aria-hidden="true">' . esc_html( $num_str ) . '</span> ';
		}

		$copy_html = '';
		if ( $copy_anchor ) {
			$copy_url  = ( $it['page'] > 1 ) ? wpwing_toc_page_url( $it['page'] ) : $permalink;
			$copy_html = '<button type="button" class="wpwing-toc-copy" data-clipboard-text="' . esc_url( $copy_url . '#' . $it['link'] ) . '" aria-label="' . esc_attr__( 'Copy link to this section', 'wpwing-table-of-contents-block' ) . '"></button>';
		}

		$list .= '<a' . ( $link_class ? ' class="' . esc_attr( $link_class ) . '"' : '' ) . ' href="' . $it['href'] . '">' . $number_html . esc_html( $it['title'] ) . '</a>' . $copy_html;
	}

	for ( $level = count( $depth_stack ); $level > 0; $level-- ) {
		$list .= ( $level > 1 ) ? "</li></{$listtype}>" : '</li>';
	}

	if ( ! $list ) {
		return '';
	}

	$effective_title = ! empty( $attributes['title_text'] ) ? $attributes['title_text'] : __( 'Table of Contents', 'wpwing-table-of-contents-block' );

	$badge_html = '';
	if ( $show_heading_count && $eligible_count > 0 ) {
		$badge_html .= '<span class="wpwing-toc-count">' . esc_html( sprintf(
			/* translators: %d: number of headings */
			_n( '%d heading', '%d headings', $eligible_count, 'wpwing-table-of-contents-block' ),
			$eligible_count
		) ) . '</span>';
	}

	if ( $show_reading_time ) {
		$post_obj     = get_post();
		$post_raw     = ( $post_obj && ! empty( $post_obj->post_content ) ) ? $post_obj->post_content : '';
		$clean_text   = wp_strip_all_tags( $post_raw );
		$word_count   = (int) preg_match_all( '/[\p{L}\p{N}]+/u', $clean_text );
		$read_minutes = max( 1, (int) ceil( $word_count / $reading_time_wpm ) );

		$badge_html .= '<span class="wpwing-toc-reading-time">' . esc_html( sprintf(
			/* translators: %d: estimated reading time in minutes */
			_n( '%d minute read', '%d minutes read', $read_minutes, 'wpwing-table-of-contents-block' ),
			$read_minutes
		) ) . '</span>';
	}

	// Build nav class list
	$nav_classes = array_filter( [
		'wpwing-toc',
		'default' !== $style_preset ? 'wpwing-toc--' . sanitize_html_class( $style_preset ) : '',
		$collapsible ? 'wpwing-toc--collapsible' : '',
		$collapsible && ! empty( $attributes['start_collapsed'] ) ? 'wpwing-toc--start-collapsed' : '',
		$copy_anchor ? 'wpwing-toc--copyable' : '',
		$scrollspy ? 'wpwing-toc--scrollspy' : '',
		$sticky ? 'wpwing-toc--sticky' : '',
	] );

	$extra_attributes = [
		'class'      => implode( ' ', $nav_classes ),
		'aria-label' => $effective_title,
	];
	if ( ! empty( $attributes['seo_nosnippet'] ) ) {
		$extra_attributes['data-nosnippet'] = 'true';
	}
	$wrapper_attributes = get_block_wrapper_attributes( $extra_attributes );
	$html = '<nav ' . $wrapper_attributes . '>';

	$native_collapsible = $collapsible && 'native' === ( $attributes['collapse_mode'] ?? 'js' );
	if ( $native_collapsible ) {
		$html .= '<details class="wpwing-toc-details"' . ( ! empty( $attributes['start_collapsed'] ) ? '' : ' open' ) . '>';
		$html .= '<summary class="wpwing-toc-title">' . esc_html( $effective_title ) . $badge_html . '</summary>';
	} elseif ( $collapsible ) {
		$html .= '<div class="wpwing-toc-header">';
		if ( $attributes['no_title'] === false ) {
			$html .= '<h2 class="wpwing-toc-title">' . esc_html( $effective_title ) . $badge_html . '</h2>';
		}
		$html .= '<button type="button" class="wpwing-toc-toggle" aria-expanded="true" aria-controls="' . esc_attr( $list_id ) . '">';
		$html .= '<span class="screen-reader-text">' . esc_html__( 'Toggle Table of Contents', 'wpwing-table-of-contents-block' ) . '</span>';
		$html .= '<span class="wpwing-toc-toggle-icon" aria-hidden="true"></span>';
		$html .= '</button>';
		$html .= '</div>';
	} elseif ( $attributes['no_title'] === false ) {
		$html .= '<h2 class="wpwing-toc-title">' . esc_html( $effective_title ) . $badge_html . '</h2>';
	}

	$list_id_attr = $list_id ? ' id="' . esc_attr( $list_id ) . '"' : '';
	$numbered_class = $custom_numbers ? 'wpwing-toc-list--numbered' : '';
	$list_classes   = array_filter( [ 'wpwing-toc-list', $flat_class, $numbered_class ] );
	$html .= "<{$listtype} class=\"" . esc_attr( implode( ' ', $list_classes ) ) . "\"{$list_id_attr}>{$list}</{$listtype}>";

	if ( $show_back_to_top ) {
		$html .= '<a href="#top" class="wpwing-toc-back-top">' . esc_html__( 'Back to top', 'wpwing-table-of-contents-block' ) . '</a>';
	}

	if ( $native_collapsible ) {
		$html .= '</details>';
	}
	if ( $copy_anchor ) {
		$html .= '<span class="wpwing-toc-status screen-reader-text" role="status" aria-live="polite"></span>';
	}
	$html .= '</nav>';

	return $html;
}

/**
 * Remove all problematic characters for toc links
 *
 * @since 1.0.0
 */
function wpwing_toc_sanitize_string( $string ) {
	$decoded          = html_entity_decode( str_replace( '&nbsp;', ' ', (string) $string ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$decoded          = str_replace( "\xc2\xa0", ' ', $decoded );
	$zero_punctuation = preg_replace( '/\p{P}/u', '', $decoded );
	$without_accents  = remove_accents( $zero_punctuation );
	$sanitized        = sanitize_title_with_dashes( $without_accents );

	return '' !== $sanitized ? $sanitized : 'section';
}

/**
 * Convert an integer to Roman numerals.
 *
 * @since 1.15.0
 * @param int $num
 * @return string
 */
function wpwing_toc_integer_to_roman( $num ) {
	$num = (int) $num;
	if ( $num <= 0 ) {
		return (string) $num;
	}
	$map = [
		'M'  => 1000,
		'CM' => 900,
		'D'  => 500,
		'CD' => 400,
		'C'  => 100,
		'XC' => 90,
		'L'  => 50,
		'XL' => 40,
		'X'  => 10,
		'IX' => 9,
		'V'  => 5,
		'IV' => 4,
		'I'  => 1,
	];
	$res = '';
	foreach ( $map as $roman => $val ) {
		while ( $num >= $val ) {
			$res .= $roman;
			$num -= $val;
		}
	}
	return $res;
}

/**
 * Convert an integer to alphabet index (1 -> A, 2 -> B, ..., 26 -> Z, 27 -> AA).
 *
 * @since 1.15.0
 * @param int $num
 * @return string
 */
function wpwing_toc_integer_to_alpha( $num ) {
	$num = (int) $num;
	if ( $num <= 0 ) {
		return (string) $num;
	}
	$alpha = '';
	while ( $num > 0 ) {
		$rem   = ( $num - 1 ) % 26;
		$alpha = chr( 65 + $rem ) . $alpha;
		$num   = (int) ( ( $num - 1 ) / 26 );
	}
	return $alpha;
}

// When add_back_to_top is enabled, print a #top anchor at the start of the body for no-JS fallback.
function wpwing_toc_setup_top_anchor() {
	if ( ! is_singular() ) {
		return;
	}
	$post = get_post();
	if ( ! $post || ( ! has_block( 'wpwing/toc', $post->ID ) && ! wpwing_toc_auto_insert_applies( $post ) ) ) {
		return;
	}
	$blocks    = wpwing_toc_get_blocks( $post->post_content );
	$defaults  = wpwing_toc_get_settings()['block_defaults'];
	$needs_top = (bool) wpwing_toc_get_block_attr( $blocks, 'wpwing/toc', 'add_back_to_top', ! empty( $defaults['add_back_to_top'] ) )
		|| (bool) wpwing_toc_get_block_attr( $blocks, 'wpwing/toc', 'show_back_to_top', ! empty( $defaults['show_back_to_top'] ) );
	if ( $needs_top ) {
		add_action( 'wp_body_open', 'wpwing_toc_print_top_anchor' );
	}
}
add_action( 'wp', 'wpwing_toc_setup_top_anchor' );

function wpwing_toc_print_top_anchor() {
	echo '<span id="top" aria-hidden="true"></span>';
}

/**
 * Filter to add plugins to the TOC list for Rank Math plugin
 *
 * @param array TOC plugins.
 */
add_filter( 'rank_math/researches/toc_plugins', function ( $toc_plugins ) {
	$toc_plugins['wpwing-table-of-contents-block/wpwing-table-of-contents-block.php'] = 'WPWingTOC';

	return $toc_plugins;
} );

add_filter( 'wpseo_table_of_contents_blocks', function ( $blocks ) {
	$blocks[] = 'wpwing/toc';

	return $blocks;
} );
