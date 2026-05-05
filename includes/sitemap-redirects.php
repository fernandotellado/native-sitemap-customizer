<?php
/**
 * Sitemap Redirects Handler
 *
 * Redirects old sitemap URLs from SEO and sitemap plugins to native WordPress sitemap.
 * Supports: Yoast SEO, Rank Math, All in One SEO, SEOPress, Google XML Sitemaps,
 * XML Sitemap & Google News, Dynamic XML Sitemaps Generator for Google, Sitemap by BestWebSoft, Jetpack.
 *
 * @since 1.4.0
 * @since 1.7.0 Redirect non-mappable types (news, image, video) to the main index
 *              instead of generating 404 URLs.
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AyudaWP_NSM_Sitemap_Redirects {
    
    /**
     * Instance of this class
     */
    private static $instance = null;
    
    /**
     * Get instance
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        // Hook very early using do_parse_request filter
        // This runs before WordPress decides how to handle the request
        add_filter( 'do_parse_request', array( $this, 'check_sitemap_redirect' ), 1, 2 );
    }
    
    /**
     * Check if current request is an old sitemap URL and redirect
     *
     * @param bool   $do_parse Whether to parse the request.
     * @param WP     $wp       WordPress environment object.
     * @return bool
     */
    public function check_sitemap_redirect( $do_parse, $wp ) {
        // Get the request path
        $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
        
        if ( empty( $request_uri ) ) {
            return $do_parse;
        }
        
        // Parse URL to get just the path
        $parsed = wp_parse_url( $request_uri );
        $path = isset( $parsed['path'] ) ? $parsed['path'] : '';
        
        // Remove leading and trailing slashes, get just the filename
        $path = trim( $path, '/' );
        
        // Handle subdirectory installations
        $home_path = trim( wp_parse_url( home_url(), PHP_URL_PATH ) ?: '', '/' );
        if ( ! empty( $home_path ) && strpos( $path, $home_path ) === 0 ) {
            $path = substr( $path, strlen( $home_path ) );
            $path = ltrim( $path, '/' );
        }
        
        // Skip if empty or not an XML file
        if ( empty( $path ) || substr( $path, -4 ) !== '.xml' ) {
            return $do_parse;
        }
        
        // Skip native WordPress sitemaps
        if ( strpos( $path, 'wp-sitemap' ) === 0 ) {
            return $do_parse;
        }
        
        // Check if this is an old sitemap URL
        $redirect_url = $this->get_redirect_url( $path );
        
        if ( $redirect_url ) {
            wp_safe_redirect( $redirect_url, 301 );
            exit;
        }
        
        return $do_parse;
    }
    
    /**
     * Get redirect URL for old sitemap
     *
     * @param string $path Request path.
     * @return string|false Redirect URL or false if no match.
     */
    private function get_redirect_url( $path ) {
        // Normalize path
        $path = strtolower( $path );
        
        // Sitemap index redirects
        $index_urls = array(
            'sitemap.xml',
            'sitemap_index.xml',
            'sitemaps.xml',
            'sitemap-index.xml',
            'sitemap_index.xml',
        );
        
        if ( in_array( $path, $index_urls, true ) ) {
            return home_url( '/wp-sitemap.xml' );
        }
        
        // Try to parse sub-sitemap URLs
        $redirect = $this->parse_sub_sitemap_url( $path );
        
        if ( $redirect ) {
            return $redirect;
        }
        
        return false;
    }
    
    /**
     * Parse sub-sitemap URL and return native equivalent
     *
     * @param string $path Request path.
     * @return string|false Native sitemap URL or false.
     */
    private function parse_sub_sitemap_url( $path ) {
        // Yoast/Rank Math style: {type}-sitemap.xml or {type}-sitemap{page}.xml
        // Examples: post-sitemap.xml, post-sitemap2.xml, page-sitemap.xml, page-sitemap1.xml
        if ( preg_match( '/^([a-z0-9_-]+)-sitemap(\d*)\.xml$/i', $path, $matches ) ) {
            $type = strtolower( $matches[1] );
            $page = ! empty( $matches[2] ) ? absint( $matches[2] ) : 1;
            
            return $this->build_native_sitemap_url( $type, $page );
        }
        
        // AIOSEO style: sitemap-{type}.xml or sitemap-{type}-{page}.xml
        if ( preg_match( '/^sitemap-([a-z0-9_-]+)(-(\d+))?\.xml$/i', $path, $matches ) ) {
            $type = strtolower( $matches[1] );
            $page = ! empty( $matches[3] ) ? absint( $matches[3] ) : 1;
            
            return $this->build_native_sitemap_url( $type, $page );
        }
        
        // Google XML Sitemaps style: sitemap-pt-{post_type}.xml or sitemap-tax-{taxonomy}.xml
        if ( preg_match( '/^sitemap-pt-([a-z0-9_-]+)(-(\d+))?\.xml$/i', $path, $matches ) ) {
            $type = strtolower( $matches[1] );
            $page = ! empty( $matches[3] ) ? absint( $matches[3] ) : 1;
            
            return $this->build_native_sitemap_url( $type, $page, 'post' );
        }
        
        if ( preg_match( '/^sitemap-tax-([a-z0-9_-]+)(-(\d+))?\.xml$/i', $path, $matches ) ) {
            $type = strtolower( $matches[1] );
            $page = ! empty( $matches[3] ) ? absint( $matches[3] ) : 1;
            
            return $this->build_native_sitemap_url( $type, $page, 'taxonomy' );
        }
        
        // Author sitemap: author-sitemap.xml or author-sitemap2.xml
        if ( preg_match( '/^author-sitemap(\d*)\.xml$/i', $path, $matches ) ) {
            $page = ! empty( $matches[1] ) ? absint( $matches[1] ) : 1;
            
            return home_url( '/wp-sitemap-users-' . $page . '.xml' );
        }
        
        return false;
    }
    
    /**
     * Build native WordPress sitemap URL
     *
     * @param string $type      Content type (post, page, category, etc.).
     * @param int    $page      Page number.
     * @param string $hint      Type hint: 'post', 'taxonomy', or 'auto'.
     * @return string Native sitemap URL.
     */
    private function build_native_sitemap_url( $type, $page = 1, $hint = 'auto' ) {
        // Special mappings
        $type_mappings = array(
            'author'   => array( 'provider' => 'users', 'type' => '' ),
            'authors'  => array( 'provider' => 'users', 'type' => '' ),
            'user'     => array( 'provider' => 'users', 'type' => '' ),
            'users'    => array( 'provider' => 'users', 'type' => '' ),
            'tag'      => array( 'provider' => 'taxonomies', 'type' => 'post_tag' ),
            'tags'     => array( 'provider' => 'taxonomies', 'type' => 'post_tag' ),
            'post_tag' => array( 'provider' => 'taxonomies', 'type' => 'post_tag' ),
        );

        // Check special mappings first
        if ( isset( $type_mappings[ $type ] ) ) {
            $mapping = $type_mappings[ $type ];

            if ( 'users' === $mapping['provider'] ) {
                return home_url( '/wp-sitemap-users-' . $page . '.xml' );
            }

            return home_url( '/wp-sitemap-' . $mapping['provider'] . '-' . $mapping['type'] . '-' . $page . '.xml' );
        }

        // Types that other sitemap plugins generate but the WordPress native
        // sitemap does not provide an equivalent for. Redirect these to the main
        // index so search engines can discover the actual sitemaps from there
        // instead of getting a 404.
        $unmappable_types = array(
            'news',
            'google-news',
            'image',
            'image-sitemap',
            'video',
            'video-sitemap',
            'misc',
            'index',
        );

        if ( in_array( $type, $unmappable_types, true ) ) {
            return home_url( '/wp-sitemap.xml' );
        }

        // Determine if it's a post type or taxonomy
        if ( 'taxonomy' === $hint || $this->is_taxonomy( $type ) ) {
            return home_url( '/wp-sitemap-taxonomies-' . $type . '-' . $page . '.xml' );
        }

        // Default to post type
        return home_url( '/wp-sitemap-posts-' . $type . '-' . $page . '.xml' );
    }
    
    /**
     * Check if type is a registered taxonomy
     *
     * @param string $type Type name.
     * @return bool
     */
    private function is_taxonomy( $type ) {
        // Common taxonomy names
        $known_taxonomies = array(
            'category',
            'categories',
            'post_tag',
            'tag',
            'tags',
        );
        
        if ( in_array( $type, $known_taxonomies, true ) ) {
            return true;
        }
        
        // Check registered taxonomies
        return taxonomy_exists( $type );
    }
}