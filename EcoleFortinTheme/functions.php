<?php
/** Theme setup and portable asset paths. No content is inserted into the database. */
function ecolefortin_setup() {
    add_theme_support( 'editor-styles' );
    add_editor_style( 'style.css' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'title-tag' );
    add_theme_support( 'custom-logo' );
}
add_action( 'after_setup_theme', 'ecolefortin_setup' );

function ecolefortin_styles() {
    wp_enqueue_style(
        'ecolefortin',
        wp_make_link_relative( get_stylesheet_uri() ),
        array(),
        filemtime( get_theme_file_path( 'style.css' ) )
    );
}
add_action( 'wp_enqueue_scripts', 'ecolefortin_styles' );

function ecolefortin_asset( $file ) {
    return wp_make_link_relative( get_theme_file_uri( 'Images/' . $file ) );
}

function ecolefortin_link( $path = '/' ) {
    return wp_make_link_relative( home_url( $path ) );
}

function ecolefortin_pattern_category() {
    register_block_pattern_category(
        'ecolefortin',
        array( 'label' => 'École Fortin' )
    );
}
add_action( 'init', 'ecolefortin_pattern_category' );

function create_block_mon_bloc_block_init() {
    wp_register_block_types_from_metadata_collection( __DIR__ . '/build', __DIR__ . '/build/blocks-manifest.php' );
}
add_action( 'init', 'create_block_mon_bloc_block_init' );

/** Highlight the current page for portable custom navigation links. */
function ecolefortin_current_navigation_link( $content, $block ) {
    if ( is_admin() || empty( $block['attrs']['url'] ) ) {
        return $content;
    }

    $current = ( is_front_page() || is_page( 'accueil' ) )
        ? ecolefortin_link( '/accueil/' )
        : wp_make_link_relative( get_permalink( get_queried_object_id() ) );

    $target_path = untrailingslashit(
        (string) wp_parse_url( $block['attrs']['url'], PHP_URL_PATH )
    );
    $current_path = untrailingslashit(
        (string) wp_parse_url( $current, PHP_URL_PATH )
    );

    if ( $target_path === $current_path ) {
        $html = new WP_HTML_Tag_Processor( $content );

        if ( $html->next_tag( 'LI' ) ) {
            $html->add_class( 'ef-current' );
        }
        if ( $html->next_tag( 'A' ) ) {
            $html->set_attribute( 'aria-current', 'page' );
        }

        return $html->get_updated_html();
    }

    return $content;
}
add_filter(
    'render_block_core/navigation-link',
    'ecolefortin_current_navigation_link',
    10,
    2
);

function my_google_analytics() {
    ?>
    <!-- Google tag (gtag.js) -->
    <script
        async
        src="https://www.googletagmanager.com/gtm.js?id=GTM-NHB3B52N"
    ></script>
    <script>
        window.dataLayer = window.dataLayer || [];

        function gtag() {
            dataLayer.push(arguments);
        }

        gtag('js', new Date());
    </script>
    <?php
}
add_action( 'wp_head', 'my_google_analytics', 10 );

/* Cours */

defined( 'ABSPATH' ) || exit;

function ecolefortin_is_course( $post_id ) {
    return get_post_type( $post_id ) === 'post'
        && has_category( 'cours', $post_id );
}

function ecolefortin_is_course_page() {
    return is_page( 'cours' )
        || ( is_single() && has_category( 'cours' ) );
}

function ecolefortin_order_course_posts( $query, $block ) {
    $category = get_category_by_slug( 'cours' );
    $categories = $block->context['query']['taxQuery']['category'] ?? array();

    if ( $category && in_array( $category->term_id, $categories, false ) ) {
        $query['orderby'] = array(
            'date' => 'ASC',
            'ID'   => 'ASC',
        );
    }

    return $query;
}
add_filter(
    'query_loop_block_query_vars',
    'ecolefortin_order_course_posts',
    10,
    2
);

function ecolefortin_course_anchors( $html, $block ) {
    $class_name = $block['attrs']['className'] ?? '';

    if ( ! str_contains( $class_name, 'efc-course-posts' ) ) {
        return $html;
    }

    $tags = new WP_HTML_Tag_Processor( $html );

    while ( $tags->next_tag( 'LI' ) ) {
        $classes = $tags->get_attribute( 'class' ) ?? '';

        if ( ! preg_match( '/\bpost-(\d+)\b/', $classes, $match ) ) {
            continue;
        }

        $post_id = (int) $match[1];

        if ( ! ecolefortin_is_course( $post_id ) ) {
            continue;
        }

        $tags->set_attribute( 'id', get_post_field( 'post_name', $post_id ) );
        $tags->set_attribute( 'tabindex', '-1' );
    }

    return $tags->get_updated_html();
}
add_filter(
    'render_block_core/post-template',
    'ecolefortin_course_anchors',
    10,
    2
);

function ecolefortin_course_body_class( $classes ) {
    if ( ecolefortin_is_course_page() ) {
        $classes[] = 'efc-course-page';
    }

    return $classes;
}
add_filter( 'body_class', 'ecolefortin_course_body_class' );

function ecolefortin_course_template_part( $html ) {
    if ( ecolefortin_is_course_page() ) {
        return str_replace( "\u{2014}", ':', $html );
    }

    return $html;
}
add_filter(
    'render_block_core/template-part',
    'ecolefortin_course_template_part'
);

function ecolefortin_course_content( $html, $attrs, $block ) {
    $post_id = $block->context['postId'] ?? 0;

    if ( ! ecolefortin_is_course( $post_id ) ) {
        return $html;
    }

    $class_name = $attrs['attrs']['className'] ?? '';
    $blocks = parse_blocks( get_post_field( 'post_content', $post_id ) );

    if ( str_contains( $class_name, 'efc-card-icon' ) ) {
        foreach ( $blocks as $image ) {
            if ( $image['blockName'] === 'core/image' ) {
                return '<div class="efc-card-icon">'
                    . render_block( $image )
                    . '</div>';
            }
        }

        return '<div class="efc-card-icon">'
            . get_the_post_thumbnail( $post_id, 'medium', array( 'alt' => '' ) )
            . '</div>';
    }

    foreach ( $blocks as $index => $image ) {
        if ( $image['blockName'] === 'core/image' ) {
            unset( $blocks[ $index ] );
            $html = do_blocks( serialize_blocks( array_values( $blocks ) ) );
            break;
        }
    }

    return $html;
}
add_filter(
    'render_block_core/post-content',
    'ecolefortin_course_content',
    10,
    3
);

function ecolefortin_single_course_templates( $templates ) {
    if ( has_category( 'cours' ) ) {
        return array_merge( array( 'single-cours.php' ), $templates );
    }

    return $templates;
}
add_filter(
    'single_template_hierarchy',
    'ecolefortin_single_course_templates'
);

function ecolefortin_course_card_title( $html, $attrs, $block ) {
    $post_id = $block->context['postId'] ?? 0;
    $class_name = $attrs['attrs']['className'] ?? '';

    if (
        ! ecolefortin_is_course( $post_id )
        || ! str_contains( $class_name, 'efc-card-label' )
    ) {
        return $html;
    }

    $title = preg_replace( '/^Cours\s*:\s*/u', '', get_the_title( $post_id ) );
    $title = preg_replace( '/\s*\([^)]*\)\s*$/u', '', $title );
    $anchor = esc_attr( get_post_field( 'post_name', $post_id ) );

    return '<h3 class="wp-block-post-title efc-card-label">'
        . '<a href="#' . $anchor . '">'
        . esc_html( $title )
        . '</a></h3>';
}
add_filter(
    'render_block_core/post-title',
    'ecolefortin_course_card_title',
    10,
    3
);
