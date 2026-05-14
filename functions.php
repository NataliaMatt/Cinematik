<?php
function enqueue_styles() {
    $parent_theme = wp_get_theme( get_template() );
    $child_theme  = wp_get_theme();

    // Parent style
    wp_enqueue_style(
        'divi-style',
        get_template_directory_uri() . '/style.css',
        array(),
        $parent_theme->get( 'Version' )
    );

    // Fonts CSS — loaded before child style so child can depend on it
    wp_enqueue_style(
        'child-fonts',
        get_stylesheet_directory_uri() . '/css/fonts.css',
        array( 'divi-style' ),
        $child_theme->get( 'Version' )
    );

    // Child main style
    wp_enqueue_style(
        'child-style',
        get_stylesheet_uri(),
        array( 'divi-style', 'child-fonts' ),
        $child_theme->get( 'Version' )
    );
}

add_action( 'wp_enqueue_scripts', 'enqueue_styles' );


// Hide WordPress version
add_filter( 'the_generator', '__return_empty_string' );


// Show WordPress REST API only to administrators
function rest_authentication_errors( $result ) {
    if ( ! empty( $result ) ) {
        return $result;
    }
    if ( ! is_user_logged_in() ) {
        return new WP_Error(
            'rest_not_logged_in',
            'You are not currently logged in.',
            array( 'status' => 401 )
        );
    }
    if ( ! current_user_can( 'administrator' ) ) {
        return new WP_Error(
            'rest_not_admin',
            'You are not an administrator.',
            array( 'status' => 401 )
        );
    }
    return $result;
}

add_filter( 'rest_authentication_errors', 'rest_authentication_errors' );


// Hide REST API links from site header
remove_action( 'xmlrpc_rsd_apis',      'rest_output_rsd' );
remove_action( 'wp_head',              'rest_output_link_wp_head' );
remove_action( 'template_redirect',   'rest_output_link_header', 11 );


/* DISABLE ALL COMMENTS */

// Redirect comments page and clean up dashboard/post-type support
add_action( 'admin_init', function () {
    global $pagenow;

    if ( $pagenow === 'edit-comments.php' ) {
        wp_safe_redirect( admin_url() );
        exit;
    }

    remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );

    foreach ( get_post_types() as $post_type ) {
        if ( post_type_supports( $post_type, 'comments' ) ) {
            remove_post_type_support( $post_type, 'comments' );
            remove_post_type_support( $post_type, 'trackbacks' );
        }
    }
} );

// Close comments and pings on the front-end
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open',    '__return_false', 20 );

// Hide existing comments
add_filter( 'comments_array', '__return_empty_array', 10, 2 );

// Remove comments page from admin menu
add_action( 'admin_menu', function () {
    remove_menu_page( 'edit-comments.php' );
} );

// Remove comments link from admin bar
add_action( 'init', function () {
    if ( is_admin_bar_showing() ) {
        remove_action( 'admin_bar_menu', 'wp_admin_bar_comments_menu', 60 );
    }
} );