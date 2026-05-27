<?php
/**
 * Apply filters to WordPress native sitemap
 *
 * @since 1.0.0
 * @since 1.5.0 Added lastmod date support for posts, taxonomies, and users.
 * @since 1.6.1 Fixed filter_post_types to respect third-party plugin exclusions.
 * @since 1.7.0 Added lastmod date support for sitemap index entries.
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AyudaWP_NSM_Sitemap_Filters {
    
    /**
     * Instance of this class
     */
    private static $instance = null;
    
    /**
     * Plugin settings
     */
    private $settings;
    
    /**
     * SEO Noindex Detector instance
     */
    private $noindex_detector;
    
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
        $this->settings = wp_parse_args(
            get_option( 'ayudawp_nsm_settings', array() ),
            AyudaWP_NSM_Settings_Register::get_defaults()
        );
        
        // Initialize noindex detector if feature is enabled
        if ( ! empty( $this->settings['exclude_seo_noindex'] ) ) {
            $this->noindex_detector = AyudaWP_NSM_SEO_Noindex_Detector::get_instance();
        }
        
        $this->init_filters();
    }
    
    /**
     * Initialize all sitemap filters
     * @since 1.1.0
     */
    private function init_filters() {
        // Filter to manage post types in sitemap (priority 99 to apply user exclusions last)
        add_filter( 'wp_sitemaps_post_types', array( $this, 'filter_post_types' ), 99 );
        
        // Filter to exclude taxonomies
        add_filter( 'wp_sitemaps_taxonomies', array( $this, 'filter_taxonomies' ) );
        
        // Filter to exclude specific posts by ID and slug
        add_filter( 'wp_sitemaps_posts_query_args', array( $this, 'filter_posts_query' ), 10, 2 );
        
        // Filter to exclude specific taxonomy terms by ID and slug
        add_filter( 'wp_sitemaps_taxonomies_query_args', array( $this, 'filter_terms_query' ), 10, 2 );
        
        // Filter to exclude users provider completely or by role/ID
        add_filter( 'wp_sitemaps_add_provider', array( $this, 'maybe_remove_users_provider' ), 10, 2 );
        add_filter( 'wp_sitemaps_users_query_args', array( $this, 'filter_users_query' ) );
        
        // Filter to change max URLs per sitemap
        add_filter( 'wp_sitemaps_max_urls', array( $this, 'filter_max_urls' ) );
        
        // Lastmod date filters - WordPress core renderer supports the 'lastmod' key
        // but doesn't populate it by default. Google has confirmed this is the only
        // optional sitemap field they actively use for crawl prioritization.
        if ( ! empty( $this->settings['enable_lastmod'] ) ) {
            add_filter( 'wp_sitemaps_posts_entry', array( $this, 'add_post_lastmod' ), 10, 2 );
            add_filter( 'wp_sitemaps_taxonomies_entry', array( $this, 'add_taxonomy_lastmod' ), 10, 3 );
            add_filter( 'wp_sitemaps_users_entry', array( $this, 'add_user_lastmod' ), 10, 2 );
            add_filter( 'wp_sitemaps_index_entry', array( $this, 'add_index_lastmod' ), 10, 4 );
        }
    }
    
    /**
     * Filter post types in sitemap
     * 
     * Runs at priority 99 to ensure user exclusions are applied after any
     * other plugins have modified the post types array. Does not re-add
     * post types removed by other plugins, as those exclusions may be
     * intentional (e.g. noindex plugins, LMS plugins).
     *
     * @since 1.0.0
     * @since 1.6.1 Removed reconstruction of post types list to respect third-party exclusions.
     */
    public function filter_post_types( $post_types ) {
        // Apply user exclusions to the post types array as received.
        // Other plugins may have already removed post types for valid reasons
        // (e.g. noindex plugins), so we do not re-add them.
        if ( ! empty( $this->settings['excluded_post_types'] ) ) {
            foreach ( $this->settings['excluded_post_types'] as $excluded_type ) {
                unset( $post_types[ $excluded_type ] );
            }
        }
        
        return $post_types;
    }
    
    /**
     * Filter taxonomies to exclude from sitemap
     */
    public function filter_taxonomies( $taxonomies ) {
        if ( empty( $this->settings['excluded_taxonomies'] ) ) {
            return $taxonomies;
        }
        
        foreach ( $this->settings['excluded_taxonomies'] as $excluded_tax ) {
            unset( $taxonomies[ $excluded_tax ] );
        }
        
        return $taxonomies;
    }
    
    /**
     * Filter posts query to exclude specific posts
     */
    public function filter_posts_query( $args, $post_type ) {
        // Get excluded post IDs from settings
        if ( ! empty( $this->settings['excluded_post_ids'] ) ) {
            $ids = array_map( 'trim', explode( "\n", $this->settings['excluded_post_ids'] ) );
            $ids = array_filter( $ids, 'is_numeric' );
            $excluded_ids = array_map( 'absint', $ids );

            if ( ! empty( $excluded_ids ) ) {
                // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
                $args['post__not_in'] = isset( $args['post__not_in'] )
                    ? array_merge( $args['post__not_in'], $excluded_ids )
                    : $excluded_ids;
            }
        }
        
        // Get posts with excluded slugs using cached database query
        // Note: Direct DB query is necessary here as WP_Query doesn't support LIKE on post_name
        // This query is cached for 12 hours to minimize database impact
        if ( ! empty( $this->settings['excluded_slugs'] ) ) {
            $slugs = array_map( 'trim', explode( "\n", $this->settings['excluded_slugs'] ) );
            $slugs = array_filter( $slugs );
            
            if ( ! empty( $slugs ) ) {
                // Build cache key for this query
                $cache_key = 'ayudawp_nsm_excluded_slugs_' . md5( $post_type . serialize( $slugs ) );
                $matching_ids = wp_cache_get( $cache_key, 'native-sitemap-customizer' );
                
                if ( false === $matching_ids ) {
                    global $wpdb;
                    $matching_ids = array();
                    
                    // Direct database query with caching - necessary for LIKE search on post_name
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    foreach ( $slugs as $slug ) {
                        $sanitized_slug = $wpdb->esc_like( sanitize_title( $slug ) );
                        
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                        $ids = $wpdb->get_col(
                            $wpdb->prepare(
                                "SELECT ID FROM {$wpdb->posts} 
                                WHERE post_type = %s 
                                AND post_status = 'publish' 
                                AND post_name LIKE %s",
                                $post_type,
                                '%' . $sanitized_slug . '%'
                            )
                        );
                        
                        if ( ! empty( $ids ) ) {
                            $matching_ids = array_merge( $matching_ids, array_map( 'absint', $ids ) );
                        }
                    }
                    
                    $matching_ids = array_unique( $matching_ids );
                    
                    // Cache for 12 hours
                    wp_cache_set( $cache_key, $matching_ids, 'native-sitemap-customizer', 12 * HOUR_IN_SECONDS );
                }
                
                // Note: post__not_in is necessary for sitemap filtering and acceptable here
                // because WordPress sitemap queries are limited (default 1000 URLs per sitemap)
                // and results are cached, minimizing performance impact.
                if ( ! empty( $matching_ids ) ) {
                    // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
                    $args['post__not_in'] = isset( $args['post__not_in'] )
                        ? array_merge( $args['post__not_in'], $matching_ids )
                        : $matching_ids;
                }
            }
        }
        
        // Exclude posts marked as noindex by SEO plugins
        if ( ! empty( $this->settings['exclude_seo_noindex'] ) && null !== $this->noindex_detector ) {
            $noindex_ids = $this->noindex_detector->get_noindex_post_ids( $post_type );

            if ( ! empty( $noindex_ids ) ) {
                // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
                $args['post__not_in'] = isset( $args['post__not_in'] )
                    ? array_merge( $args['post__not_in'], $noindex_ids )
                    : $noindex_ids;
            }
        }
        
        return $args;
    }
    
    /**
     * Filter terms query to exclude specific taxonomy terms
     *
     * @since 1.2.0
     * @param array  $args     Query arguments for get_terms().
     * @param string $taxonomy Taxonomy name.
     * @return array Modified query arguments.
     */
    public function filter_terms_query( $args, $taxonomy ) {
        // Get excluded term IDs from settings
        if ( ! empty( $this->settings['excluded_term_ids'] ) ) {
            $ids = array_map( 'trim', explode( "\n", $this->settings['excluded_term_ids'] ) );
            $ids = array_filter( $ids, 'is_numeric' );
            $excluded_ids = array_map( 'absint', $ids );

            if ( ! empty( $excluded_ids ) ) {
                // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
                $args['exclude'] = isset( $args['exclude'] )
                    ? array_merge( (array) $args['exclude'], $excluded_ids )
                    : $excluded_ids;
            }
        }
        
        // Get terms with excluded slugs
        if ( ! empty( $this->settings['excluded_term_slugs'] ) ) {
            $slugs = array_map( 'trim', explode( "\n", $this->settings['excluded_term_slugs'] ) );
            $slugs = array_filter( $slugs );
            
            if ( ! empty( $slugs ) ) {
                // Build cache key for this query
                $cache_key = 'ayudawp_nsm_excluded_term_slugs_' . md5( $taxonomy . serialize( $slugs ) );
                $matching_ids = wp_cache_get( $cache_key, 'native-sitemap-customizer' );
                
                if ( false === $matching_ids ) {
                    global $wpdb;
                    $matching_ids = array();
                    
                    // Direct database query with caching - necessary for LIKE search on slug
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    foreach ( $slugs as $slug ) {
                        $sanitized_slug = $wpdb->esc_like( sanitize_title( $slug ) );
                        
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                        $ids = $wpdb->get_col(
                            $wpdb->prepare(
                                "SELECT t.term_id FROM {$wpdb->terms} t
                                INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
                                WHERE tt.taxonomy = %s 
                                AND t.slug LIKE %s",
                                $taxonomy,
                                '%' . $sanitized_slug . '%'
                            )
                        );
                        
                        if ( ! empty( $ids ) ) {
                            $matching_ids = array_merge( $matching_ids, array_map( 'absint', $ids ) );
                        }
                    }
                    
                    $matching_ids = array_unique( $matching_ids );
                    
                    // Cache for 12 hours
                    wp_cache_set( $cache_key, $matching_ids, 'native-sitemap-customizer', 12 * HOUR_IN_SECONDS );
                }
                
                if ( ! empty( $matching_ids ) ) {
                    // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
                    $args['exclude'] = isset( $args['exclude'] )
                        ? array_merge( (array) $args['exclude'], $matching_ids )
                        : $matching_ids;
                }
            }
        }

        // Exclude terms marked as noindex by SEO plugins
        if ( ! empty( $this->settings['exclude_seo_noindex'] ) && null !== $this->noindex_detector ) {
            $noindex_ids = $this->noindex_detector->get_noindex_term_ids( $taxonomy );

            if ( ! empty( $noindex_ids ) ) {
                // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
                $args['exclude'] = isset( $args['exclude'] )
                    ? array_merge( (array) $args['exclude'], $noindex_ids )
                    : $noindex_ids;
            }
        }
        
        return $args;
    }
    
    /**
     * Maybe remove users provider completely from sitemap
     */
    public function maybe_remove_users_provider( $provider, $name ) {
        if ( 'users' === $name && ! empty( $this->settings['disable_users_sitemap'] ) ) {
            return false;
        }
        
        return $provider;
    }
    
    /**
     * Filter users query to exclude by role and specific IDs
     */
    public function filter_users_query( $args ) {
        // Exclude users by role
        if ( ! empty( $this->settings['excluded_user_roles'] ) ) {
            $args['role__not_in'] = $this->settings['excluded_user_roles'];
        }
        
        // Exclude specific user IDs
        if ( ! empty( $this->settings['excluded_user_ids'] ) ) {
            $ids = array_map( 'trim', explode( "\n", $this->settings['excluded_user_ids'] ) );
            $ids = array_filter( $ids, 'is_numeric' );
            
            if ( ! empty( $ids ) ) {
                $excluded_ids = array_map( 'absint', $ids );
                // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
                $args['exclude'] = isset( $args['exclude'] )
                    ? array_merge( (array) $args['exclude'], $excluded_ids )
                    : $excluded_ids;
            }
        }

        return $args;
    }

    /**
     * Filter maximum URLs per sitemap
     */
    public function filter_max_urls( $max_urls ) {
        return isset( $this->settings['max_urls'] ) && $this->settings['max_urls'] > 0
            ? absint( $this->settings['max_urls'] )
            : 1000;
    }
    
    /**
     * Add lastmod date to post sitemap entries
     * 
     * Uses the post's last modified date in W3C datetime format.
     * WordPress core renderer already supports the 'lastmod' key.
     *
     * @since 1.5.0
     * @param array   $sitemap_entry Sitemap entry data.
     * @param WP_Post $post          Post object.
     * @return array Modified sitemap entry.
     */
    public function add_post_lastmod( $sitemap_entry, $post ) {
        if ( ! empty( $post->post_modified_gmt ) && '0000-00-00 00:00:00' !== $post->post_modified_gmt ) {
            $sitemap_entry['lastmod'] = wp_date( 'Y-m-d\TH:i:sP', strtotime( $post->post_modified_gmt ) );
        }
        
        return $sitemap_entry;
    }
    
    /**
     * Add lastmod date to taxonomy term sitemap entries
     * 
     * Uses the most recently modified post within the term as the lastmod date.
     *
     * @since 1.5.0
     * @param array   $sitemap_entry Sitemap entry data.
     * @param int     $term_id       Term ID.
     * @param string  $taxonomy      Taxonomy name.
     * @return array Modified sitemap entry.
     */
    public function add_taxonomy_lastmod( $sitemap_entry, $term_id, $taxonomy ) {
        // Get the most recent post modification date for this term
        $cache_key = 'ayudawp_nsm_term_lastmod_' . $term_id;
        $lastmod = wp_cache_get( $cache_key, 'native-sitemap-customizer' );
        
        if ( false === $lastmod ) {
            $latest_post = get_posts( array(
                'numberposts' => 1,
                'post_status' => 'publish',
                'orderby'     => 'modified',
                'order'       => 'DESC',
                'tax_query'   => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                    array(
                        'taxonomy' => $taxonomy,
                        'terms'    => $term_id,
                    ),
                ),
                'fields' => 'ids',
            ) );
            
            if ( ! empty( $latest_post ) ) {
                $modified = get_post_modified_time( 'Y-m-d\TH:i:sP', true, $latest_post[0] );
                $lastmod = $modified ? $modified : '';
            } else {
                $lastmod = '';
            }
            
            // Cache for 12 hours
            wp_cache_set( $cache_key, $lastmod, 'native-sitemap-customizer', 12 * HOUR_IN_SECONDS );
        }
        
        if ( ! empty( $lastmod ) ) {
            $sitemap_entry['lastmod'] = $lastmod;
        }
        
        return $sitemap_entry;
    }
    
    /**
     * Add lastmod date to user sitemap entries
     * 
     * Uses the most recently modified post by the user as the lastmod date.
     *
     * @since 1.5.0
     * @param array   $sitemap_entry Sitemap entry data.
     * @param WP_User $user          User object.
     * @return array Modified sitemap entry.
     */
    public function add_user_lastmod( $sitemap_entry, $user ) {
        $cache_key = 'ayudawp_nsm_user_lastmod_' . $user->ID;
        $lastmod = wp_cache_get( $cache_key, 'native-sitemap-customizer' );

        if ( false === $lastmod ) {
            $latest_post = get_posts( array(
                'numberposts' => 1,
                'post_status' => 'publish',
                'author'      => $user->ID,
                'orderby'     => 'modified',
                'order'       => 'DESC',
                'fields'      => 'ids',
            ) );

            if ( ! empty( $latest_post ) ) {
                $modified = get_post_modified_time( 'Y-m-d\TH:i:sP', true, $latest_post[0] );
                $lastmod = $modified ? $modified : '';
            } else {
                $lastmod = '';
            }

            // Cache for 12 hours
            wp_cache_set( $cache_key, $lastmod, 'native-sitemap-customizer', 12 * HOUR_IN_SECONDS );
        }

        if ( ! empty( $lastmod ) ) {
            $sitemap_entry['lastmod'] = $lastmod;
        }

        return $sitemap_entry;
    }

    /**
     * Add lastmod date to sitemap index entries
     *
     * Computes the most recent modification date within each sub-sitemap
     * and adds it to the sitemap index page (wp-sitemap.xml). All paginated
     * entries of the same provider/subtype share the same lastmod for
     * efficiency — strict per-page accuracy would require one query per
     * index entry, which is excessive for the marginal precision gain.
     *
     * @since 1.7.0
     * @param array  $sitemap_entry  Sitemap index entry data.
     * @param string $object_type    Object type ('post', 'term', 'user').
     * @param string $object_subtype Object subtype (post type, taxonomy name, or empty for users).
     * @param int    $page           Page number of the sub-sitemap.
     * @return array Modified sitemap index entry.
     */
    public function add_index_lastmod( $sitemap_entry, $object_type, $object_subtype, $page ) {
        $lastmod = $this->get_provider_lastmod( $object_type, $object_subtype );

        if ( ! empty( $lastmod ) ) {
            $sitemap_entry['lastmod'] = $lastmod;
        }

        return $sitemap_entry;
    }

    /**
     * Get the most recent modification date for a sitemap provider
     *
     * Cached for 12 hours to match the existing per-entry lastmod caches.
     *
     * @since 1.7.0
     * @param string $object_type    Object type ('post', 'term', 'user').
     * @param string $object_subtype Object subtype.
     * @return string Lastmod date in W3C format, or empty string if none.
     */
    private function get_provider_lastmod( $object_type, $object_subtype ) {
        $cache_key = 'ayudawp_nsm_index_lastmod_' . sanitize_key( $object_type ) . '_' . sanitize_key( $object_subtype );
        $lastmod   = wp_cache_get( $cache_key, 'native-sitemap-customizer' );

        if ( false !== $lastmod ) {
            return $lastmod;
        }

        $lastmod = '';

        switch ( $object_type ) {
            case 'post':
                if ( ! empty( $object_subtype ) ) {
                    $lastmod = $this->query_latest_post_modified( array(
                        'post_type'   => $object_subtype,
                        'post_status' => 'publish',
                    ) );
                }
                break;

            case 'term':
                if ( ! empty( $object_subtype ) ) {
                    // Most recent published post that has any term in this taxonomy.
                    // Acts as a proxy for "something changed in any term archive of this taxonomy".
                    $lastmod = $this->query_latest_post_modified( array(
                        'post_status' => 'publish',
                        'tax_query'   => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                            array(
                                'taxonomy' => $object_subtype,
                                'operator' => 'EXISTS',
                            ),
                        ),
                    ) );
                }
                break;

            case 'user':
                // Users sitemap covers author archives. Most recent published post
                // is a fair proxy since publishing always updates an author archive.
                $lastmod = $this->query_latest_post_modified( array(
                    'post_status' => 'publish',
                ) );
                break;
        }

        // Cache for 12 hours (matches existing lastmod caches)
        wp_cache_set( $cache_key, $lastmod, 'native-sitemap-customizer', 12 * HOUR_IN_SECONDS );

        return $lastmod;
    }

    /**
     * Run a query for the most recently modified post and return its date in W3C format
     *
     * @since 1.7.0
     * @param array $args Additional get_posts() arguments to merge with the query defaults.
     * @return string Modification date in W3C format, or empty string if no posts found.
     */
    private function query_latest_post_modified( $args ) {
        $defaults = array(
            'numberposts' => 1,
            'orderby'     => 'modified',
            'order'       => 'DESC',
            'fields'      => 'ids',
        );

        $latest_post = get_posts( wp_parse_args( $args, $defaults ) );

        if ( empty( $latest_post ) ) {
            return '';
        }

        $modified = get_post_modified_time( 'Y-m-d\TH:i:sP', true, $latest_post[0] );

        return $modified ? $modified : '';
    }
}