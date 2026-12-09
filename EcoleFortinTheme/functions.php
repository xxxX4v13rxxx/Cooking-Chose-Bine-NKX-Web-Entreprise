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

/* Formulaire Contact */

function ecolefortin_contact_recipient() {
    return get_option(
        'ecolefortin_contact_recipient',
        get_option( 'admin_email' )
    );
}

function ecolefortin_sanitize_contact_recipient( $email ) {
    if ( is_string( $email ) && is_email( trim( $email ) ) ) {
        return sanitize_email( $email );
    }

    add_settings_error(
        'ecolefortin_contact_recipient',
        'invalid_email',
        'Saisissez une adresse courriel valide pour le formulaire Contact.'
    );

    return ecolefortin_contact_recipient();
}

function ecolefortin_contact_recipient_field() {
    printf(
        '<input type="email" id="ecolefortin_contact_recipient" '
        . 'name="ecolefortin_contact_recipient" value="%s" '
        . 'class="regular-text" required />',
        esc_attr( ecolefortin_contact_recipient() )
    );
    echo '<p class="description">'
        . 'Les messages envoyés depuis la page Contact arrivent à cette adresse.'
        . '</p>';
}

function ecolefortin_register_contact_settings() {
    register_setting(
        'general',
        'ecolefortin_contact_recipient',
        array(
            'type'              => 'string',
            'sanitize_callback' => 'ecolefortin_sanitize_contact_recipient',
        )
    );
    add_settings_field(
        'ecolefortin_contact_recipient',
        'Destinataire du formulaire Contact',
        'ecolefortin_contact_recipient_field',
        'general',
        'default',
        array( 'label_for' => 'ecolefortin_contact_recipient' )
    );
}
add_action( 'admin_init', 'ecolefortin_register_contact_settings' );

function ecolefortin_contact_input( $key ) {
    $value = $_POST[ $key ] ?? '';

    return is_string( $value ) ? wp_unslash( $value ) : '';
}

function ecolefortin_contact_error( $message, $values, $status = 400 ) {
    $GLOBALS['ecolefortin_contact_state'] = array(
        'message' => $message,
        'email'   => $values['email'],
        'text'    => $values['text'],
    );
    status_header( $status );
}

function ecolefortin_submit_contact() {
    if (
        ! is_page( 'contact' )
        || ( $_SERVER['REQUEST_METHOD'] ?? '' ) !== 'POST'
        || ecolefortin_contact_input( 'ef_contact_action' ) !== 'send'
    ) {
        return;
    }

    nocache_headers();
    $email = trim( ecolefortin_contact_input( 'email' ) );
    $text = sanitize_textarea_field( ecolefortin_contact_input( 'message' ) );
    $values = array( 'email' => $email, 'text' => $text );
    $nonce = ecolefortin_contact_input( 'ef_contact_nonce' );

    if ( ! wp_verify_nonce( $nonce, 'ecolefortin_contact' ) ) {
        ecolefortin_contact_error(
            'La session du formulaire a expiré. Réessayez ci-dessous.',
            $values,
            403
        );
        return;
    }

    if ( ecolefortin_contact_input( 'website' ) !== '' ) {
        ecolefortin_contact_error( 'L’envoi a été refusé.', $values );
        return;
    }

    if ( ! is_email( $email ) || trim( $text ) === '' ) {
        ecolefortin_contact_error(
            'Indiquez votre courriel et écrivez un message avant d’envoyer.',
            $values
        );
        return;
    }

    if ( strlen( $text ) > 20000 ) {
        ecolefortin_contact_error( 'Votre message est trop long.', $values );
        return;
    }

    $address = $_SERVER['REMOTE_ADDR'] ?? '';
    $rate_key = 'ef_contact_' . wp_hash( $address );

    if ( get_transient( $rate_key ) ) {
        ecolefortin_contact_error(
            'Veuillez patienter une minute avant d’envoyer un autre message.',
            $values,
            429
        );
        return;
    }

    $recipient = ecolefortin_contact_recipient();

    if ( ! is_email( $recipient ) ) {
        ecolefortin_contact_error(
            'Le formulaire est indisponible. Veuillez nous contacter par téléphone.',
            $values,
            503
        );
        return;
    }

    $body = "Nouveau message depuis la page Contact\n\n"
        . 'Courriel : ' . sanitize_email( $email ) . "\n\n"
        . $text;
    $headers = array(
        'Content-Type: text/plain; charset=UTF-8',
        'Reply-To: ' . sanitize_email( $email ),
    );
    $sender = 'wordpress@' . wp_parse_url( home_url(), PHP_URL_HOST );

    if ( ! is_email( $sender ) ) {
        $sender = sanitize_email( get_option( 'admin_email' ) );
    }

    if ( is_email( $sender ) ) {
        $headers[] = 'From: École de musique Fortin <' . $sender . '>';
    }

    $sent = wp_mail(
        $recipient,
        'Message du formulaire Contact',
        $body,
        $headers
    );

    if ( ! $sent ) {
        ecolefortin_contact_error(
            'Le message n’a pas pu être envoyé. Réessayez ou appelez-nous.',
            $values,
            503
        );
        return;
    }

    set_transient( $rate_key, true, MINUTE_IN_SECONDS );
    $url = add_query_arg( 'contact', 'sent', get_permalink() );
    wp_safe_redirect( $url . '#contact-form', 303 );
    exit;
}
add_action( 'template_redirect', 'ecolefortin_submit_contact' );

function ecolefortin_render_contact_form( $html ) {
    if ( ! str_contains( $html, 'data-ef-contact-form' ) ) {
        return $html;
    }

    $state = $GLOBALS['ecolefortin_contact_state'] ?? array();
    $status = '';

    if ( ! empty( $state['message'] ) ) {
        $status = '<p class="ef-contact-status is-error" role="alert">'
            . esc_html( $state['message'] ) . '</p>';
    } elseif ( ( $_GET['contact'] ?? '' ) === 'sent' ) {
        $status = '<p class="ef-contact-status" role="status">'
            . 'Votre message a bien été envoyé. Merci de nous avoir écrit.'
            . '</p>';
    }

    return strtr(
        $html,
        array(
            '{{contact_action}}'  => esc_url( get_permalink() ),
            '{{contact_nonce}}'   => esc_attr(
                wp_create_nonce( 'ecolefortin_contact' )
            ),
            '{{contact_email}}'   => esc_attr( $state['email'] ?? '' ),
            '{{contact_message}}' => esc_textarea( $state['text'] ?? '' ),
            '{{contact_status}}'  => $status,
        )
    );
}
add_filter( 'render_block_core/html', 'ecolefortin_render_contact_form' );

/* Chemins des images sans domaine. */
function ecolefortin_relative_image_paths( $value ) {
    $origins = array_unique( array( home_url(), site_url() ) );

    foreach ( $origins as $origin ) {
        $host = wp_parse_url( $origin, PHP_URL_HOST );
        $port = wp_parse_url( $origin, PHP_URL_PORT );
        $authority = $host . ( $port ? ':' . $port : '' );
        $pattern = '~(?:https?:)?//' . preg_quote( $authority, '~' )
            . '(?=/)~i';
        $value = preg_replace( $pattern, '', $value );
    }

    return $value;
}

function ecolefortin_relative_image_attributes( $attributes ) {
    foreach ( array( 'src', 'srcset' ) as $attribute ) {
        if ( isset( $attributes[ $attribute ] ) ) {
            $attributes[ $attribute ] = ecolefortin_relative_image_paths(
                $attributes[ $attribute ]
            );
        }
    }

    return $attributes;
}
add_filter(
    'wp_get_attachment_image_attributes',
    'ecolefortin_relative_image_attributes'
);

function ecolefortin_relative_image_markup( $html ) {
    if ( ! str_contains( $html, '<img' ) && ! str_contains( $html, '<source' ) ) {
        return $html;
    }

    $tags = new WP_HTML_Tag_Processor( $html );

    while ( $tags->next_tag() ) {
        if ( ! in_array( $tags->get_tag(), array( 'IMG', 'SOURCE' ), true ) ) {
            continue;
        }

        foreach ( array( 'src', 'srcset' ) as $attribute ) {
            $value = $tags->get_attribute( $attribute );

            if ( is_string( $value ) ) {
                $tags->set_attribute(
                    $attribute,
                    ecolefortin_relative_image_paths( $value )
                );
            }
        }
    }

    return $tags->get_updated_html();
}
add_filter( 'render_block', 'ecolefortin_relative_image_markup', 20 );
add_filter( 'wp_content_img_tag', 'ecolefortin_relative_image_markup', 20 );
