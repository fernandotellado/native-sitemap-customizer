<?php
/**
 * SEO Plugin Noindex Detector
 *
 * Detects content marked as noindex by popular SEO plugins.
 * Supports: Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework, NoIndexer, Slim SEO, SureRank.
 *
 * @since 1.3.0
 * @since 1.7.0 Added Slim SEO and SureRank integrations.
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class AyudaWP_NSM_SEO_Noindex_Detector {
    
    /**
     * Instance of this class
     */
    private static $instance = null;
    
    /**
     * Cache group for noindex queries
     */
    private $cache_group = 'native-sitemap-customizer-noindex';
    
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
    private function __construct() {}
    
    /**
     * Get all post IDs marked as noindex by any supported SEO plugin
     *
     * @param string $post_type Post type to check.
     * @return array Array of post IDs.
     */
    public function get_noindex_post_ids( $post_type = 'post' ) {
        $cache_key = 'noindex_posts_' . $post_type;
        $cached = wp_cache_get( $cache_key, $this->cache_group );
        
        if ( false !== $cached ) {
            return $cached;
        }
        
        $noindex_ids = array();
        
        // Yoast SEO
        $noindex_ids = array_merge( $noindex_ids, $this->get_yoast_noindex_posts( $post_type ) );
        
        // Rank Math
        $noindex_ids = array_merge( $noindex_ids, $this->get_rankmath_noindex_posts( $post_type ) );
        
        // All in One SEO
        $noindex_ids = array_merge( $noindex_ids, $this->get_aioseo_noindex_posts( $post_type ) );
        
        // SEOPress
        $noindex_ids = array_merge( $noindex_ids, $this->get_seopress_noindex_posts( $post_type ) );
        
        // The SEO Framework
        $noindex_ids = array_merge( $noindex_ids, $this->get_theseoframework_noindex_posts( $post_type ) );
        
        // NoIndexer
        $noindex_ids = array_merge( $noindex_ids, $this->get_noindexer_noindex_posts( $post_type ) );

        // Slim SEO
        $noindex_ids = array_merge( $noindex_ids, $this->get_slim_seo_noindex_posts( $post_type ) );

        // SureRank
        $noindex_ids = array_merge( $noindex_ids, $this->get_surerank_noindex_posts( $post_type ) );

        $noindex_ids = array_unique( array_filter( $noindex_ids ) );

        // Cache for 12 hours
        wp_cache_set( $cache_key, $noindex_ids, $this->cache_group, 12 * HOUR_IN_SECONDS );

        return $noindex_ids;
    }

    /**
     * Get all term IDs marked as noindex by any supported SEO plugin
     *
     * @param string $taxonomy Taxonomy to check.
     * @return array Array of term IDs.
     */
    public function get_noindex_term_ids( $taxonomy = 'category' ) {
        $cache_key = 'noindex_terms_' . $taxonomy;
        $cached = wp_cache_get( $cache_key, $this->cache_group );
        
        if ( false !== $cached ) {
            return $cached;
        }
        
        $noindex_ids = array();
        
        // Yoast SEO
        $noindex_ids = array_merge( $noindex_ids, $this->get_yoast_noindex_terms( $taxonomy ) );
        
        // Rank Math
        $noindex_ids = array_merge( $noindex_ids, $this->get_rankmath_noindex_terms( $taxonomy ) );
        
        // All in One SEO
        $noindex_ids = array_merge( $noindex_ids, $this->get_aioseo_noindex_terms( $taxonomy ) );
        
        // SEOPress
        $noindex_ids = array_merge( $noindex_ids, $this->get_seopress_noindex_terms( $taxonomy ) );
        
        // The SEO Framework
        $noindex_ids = array_merge( $noindex_ids, $this->get_theseoframework_noindex_terms( $taxonomy ) );

        // Slim SEO
        $noindex_ids = array_merge( $noindex_ids, $this->get_slim_seo_noindex_terms( $taxonomy ) );

        // SureRank
        $noindex_ids = array_merge( $noindex_ids, $this->get_surerank_noindex_terms( $taxonomy ) );

        $noindex_ids = array_unique( array_filter( $noindex_ids ) );

        // Cache for 12 hours
        wp_cache_set( $cache_key, $noindex_ids, $this->cache_group, 12 * HOUR_IN_SECONDS );

        return $noindex_ids;
    }
    
    /**
     * Get Yoast SEO noindex posts
     * Meta key: _yoast_wpseo_meta-robots-noindex (value: 1 = noindex)
     */
    private function get_yoast_noindex_posts( $post_type ) {
        if ( ! $this->is_yoast_active() ) {
            return array();
        }
        
        global $wpdb;
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT p.ID FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                WHERE p.post_type = %s
                AND p.post_status = 'publish'
                AND pm.meta_key = '_yoast_wpseo_meta-robots-noindex'
                AND pm.meta_value = '1'",
                $post_type
            )
        );
        
        return array_map( 'absint', $ids );
    }
    
    /**
     * Get Yoast SEO noindex terms
     * Uses wpseo_taxonomy_meta option
     */
    private function get_yoast_noindex_terms( $taxonomy ) {
        if ( ! $this->is_yoast_active() ) {
            return array();
        }
        
        $noindex_ids = array();
        $wpseo_taxonomy_meta = get_option( 'wpseo_taxonomy_meta', array() );
        
        if ( isset( $wpseo_taxonomy_meta[ $taxonomy ] ) && is_array( $wpseo_taxonomy_meta[ $taxonomy ] ) ) {
            foreach ( $wpseo_taxonomy_meta[ $taxonomy ] as $term_id => $meta ) {
                if ( isset( $meta['wpseo_noindex'] ) && 'noindex' === $meta['wpseo_noindex'] ) {
                    $noindex_ids[] = absint( $term_id );
                }
            }
        }
        
        return $noindex_ids;
    }
    
    /**
     * Get Rank Math noindex posts
     * Meta key: rank_math_robots (serialized array containing 'noindex')
     */
    private function get_rankmath_noindex_posts( $post_type ) {
        if ( ! $this->is_rankmath_active() ) {
            return array();
        }
        
        global $wpdb;
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT p.ID, pm.meta_value FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                WHERE p.post_type = %s
                AND p.post_status = 'publish'
                AND pm.meta_key = 'rank_math_robots'",
                $post_type
            )
        );
        
        $noindex_ids = array();
        foreach ( $results as $row ) {
            $robots = maybe_unserialize( $row->meta_value );
            if ( is_array( $robots ) && in_array( 'noindex', $robots, true ) ) {
                $noindex_ids[] = absint( $row->ID );
            }
        }
        
        return $noindex_ids;
    }
    
    /**
     * Get Rank Math noindex terms
     * Term meta: rank_math_robots (serialized array)
     */
    private function get_rankmath_noindex_terms( $taxonomy ) {
        if ( ! $this->is_rankmath_active() ) {
            return array();
        }
        
        global $wpdb;
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT t.term_id, tm.meta_value FROM {$wpdb->terms} t
                INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
                INNER JOIN {$wpdb->termmeta} tm ON t.term_id = tm.term_id
                WHERE tt.taxonomy = %s
                AND tm.meta_key = 'rank_math_robots'",
                $taxonomy
            )
        );
        
        $noindex_ids = array();
        foreach ( $results as $row ) {
            $robots = maybe_unserialize( $row->meta_value );
            if ( is_array( $robots ) && in_array( 'noindex', $robots, true ) ) {
                $noindex_ids[] = absint( $row->term_id );
            }
        }
        
        return $noindex_ids;
    }
    
    /**
     * Get All in One SEO noindex posts
     * Uses aioseo_posts table or meta key _aioseo_noindex
     */
    private function get_aioseo_noindex_posts( $post_type ) {
        if ( ! $this->is_aioseo_active() ) {
            return array();
        }
        
        global $wpdb;
        $noindex_ids = array();
        
        // Check if AIOSEO posts table exists
        // Table name is hardcoded as it's an internal AIOSEO table structure
        $aioseo_table = $wpdb->prefix . 'aioseo_posts';
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $table_exists = $wpdb->get_var(
            $wpdb->prepare(
                'SHOW TABLES LIKE %s',
                $wpdb->esc_like( $aioseo_table )
            )
        );
        
        if ( $table_exists ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $ids = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT ap.post_id FROM `{$wpdb->prefix}aioseo_posts` ap
                    INNER JOIN {$wpdb->posts} p ON ap.post_id = p.ID
                    WHERE p.post_type = %s
                    AND p.post_status = 'publish'
                    AND (ap.robots_noindex = 1 OR ap.robots_default = 0)",
                    $post_type
                )
            );
            $noindex_ids = array_map( 'absint', $ids );
        }
        
        return $noindex_ids;
    }
    
    /**
     * Get All in One SEO noindex terms
     */
    private function get_aioseo_noindex_terms( $taxonomy ) {
        if ( ! $this->is_aioseo_active() ) {
            return array();
        }
        
        // AIOSEO stores term settings in options, not term meta
        // Check for noindex in aioseo_options
        $noindex_ids = array();
        $aioseo_options = get_option( 'aioseo_options', '' );
        
        if ( ! empty( $aioseo_options ) ) {
            $options = json_decode( $aioseo_options, true );
            if ( isset( $options['searchAppearance']['taxonomies'][ $taxonomy ]['advanced']['robotsMeta']['noindex'] ) 
                 && $options['searchAppearance']['taxonomies'][ $taxonomy ]['advanced']['robotsMeta']['noindex'] ) {
                // All terms of this taxonomy are noindex - get all term IDs
                $terms = get_terms( array(
                    'taxonomy'   => $taxonomy,
                    'hide_empty' => false,
                    'fields'     => 'ids',
                ) );
                if ( ! is_wp_error( $terms ) ) {
                    $noindex_ids = $terms;
                }
            }
        }
        
        return array_map( 'absint', $noindex_ids );
    }
    
    /**
     * Get SEOPress noindex posts
     * Meta key: _seopress_robots_index (value: 'yes' = noindex)
     */
    private function get_seopress_noindex_posts( $post_type ) {
        if ( ! $this->is_seopress_active() ) {
            return array();
        }
        
        global $wpdb;
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT p.ID FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                WHERE p.post_type = %s
                AND p.post_status = 'publish'
                AND pm.meta_key = '_seopress_robots_index'
                AND pm.meta_value = 'yes'",
                $post_type
            )
        );
        
        return array_map( 'absint', $ids );
    }
    
    /**
     * Get SEOPress noindex terms
     * Term meta: _seopress_robots_index
     */
    private function get_seopress_noindex_terms( $taxonomy ) {
        if ( ! $this->is_seopress_active() ) {
            return array();
        }
        
        global $wpdb;
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT t.term_id FROM {$wpdb->terms} t
                INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
                INNER JOIN {$wpdb->termmeta} tm ON t.term_id = tm.term_id
                WHERE tt.taxonomy = %s
                AND tm.meta_key = '_seopress_robots_index'
                AND tm.meta_value = 'yes'",
                $taxonomy
            )
        );
        
        return array_map( 'absint', $ids );
    }
    
    /**
     * Get The SEO Framework noindex posts
     * Meta key: _genesis_noindex (value: 1 = noindex)
     */
    private function get_theseoframework_noindex_posts( $post_type ) {
        if ( ! $this->is_theseoframework_active() ) {
            return array();
        }
        
        global $wpdb;
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT p.ID FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                WHERE p.post_type = %s
                AND p.post_status = 'publish'
                AND pm.meta_key = '_genesis_noindex'
                AND pm.meta_value = '1'",
                $post_type
            )
        );
        
        return array_map( 'absint', $ids );
    }
    
    /**
     * Get The SEO Framework noindex terms
     * Term meta: _genesis_noindex
     */
    private function get_theseoframework_noindex_terms( $taxonomy ) {
        if ( ! $this->is_theseoframework_active() ) {
            return array();
        }
        
        global $wpdb;
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT t.term_id FROM {$wpdb->terms} t
                INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
                INNER JOIN {$wpdb->termmeta} tm ON t.term_id = tm.term_id
                WHERE tt.taxonomy = %s
                AND tm.meta_key = '_genesis_noindex'
                AND tm.meta_value = '1'",
                $taxonomy
            )
        );
        
        return array_map( 'absint', $ids );
    }
    
    /**
     * Get NoIndexer noindex posts
     * Uses static method Noindexer_Frontend::is_noindex() for full priority logic,
     * falls back to meta key _noindexer_noindex for direct DB query.
     *
     * @since 1.6.0
     */
    private function get_noindexer_noindex_posts( $post_type ) {
        if ( ! $this->is_noindexer_active() ) {
            return array();
        }
        
        global $wpdb;
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $post_ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts}
                WHERE post_type = %s
                AND post_status = 'publish'",
                $post_type
            )
        );
        
        if ( empty( $post_ids ) ) {
            return array();
        }
        
        $noindex_ids = array();
        
        // Use the static method for full priority resolution (individual meta + bulk rules + exclusions)
        if ( class_exists( 'Noindexer_Frontend' ) && method_exists( 'Noindexer_Frontend', 'is_noindex' ) ) {
            foreach ( $post_ids as $post_id ) {
                if ( Noindexer_Frontend::is_noindex( (int) $post_id ) ) {
                    $noindex_ids[] = absint( $post_id );
                }
            }
        }
        
        return $noindex_ids;
    }
    
    /**
     * Get Slim SEO noindex posts
     *
     * Meta key: slim_seo (serialized array, key 'noindex' as boolean)
     *
     * @since 1.7.0
     */
    private function get_slim_seo_noindex_posts( $post_type ) {
        if ( ! $this->is_slim_seo_active() ) {
            return array();
        }

        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT p.ID, pm.meta_value FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                WHERE p.post_type = %s
                AND p.post_status = 'publish'
                AND pm.meta_key = 'slim_seo'",
                $post_type
            )
        );

        $noindex_ids = array();
        foreach ( $results as $row ) {
            $data = maybe_unserialize( $row->meta_value );
            if ( is_array( $data ) && ! empty( $data['noindex'] ) ) {
                $noindex_ids[] = absint( $row->ID );
            }
        }

        return $noindex_ids;
    }

    /**
     * Get Slim SEO noindex terms
     *
     * Term meta: slim_seo (same array structure as posts)
     *
     * @since 1.7.0
     */
    private function get_slim_seo_noindex_terms( $taxonomy ) {
        if ( ! $this->is_slim_seo_active() ) {
            return array();
        }

        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT t.term_id, tm.meta_value FROM {$wpdb->terms} t
                INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
                INNER JOIN {$wpdb->termmeta} tm ON t.term_id = tm.term_id
                WHERE tt.taxonomy = %s
                AND tm.meta_key = 'slim_seo'",
                $taxonomy
            )
        );

        $noindex_ids = array();
        foreach ( $results as $row ) {
            $data = maybe_unserialize( $row->meta_value );
            if ( is_array( $data ) && ! empty( $data['noindex'] ) ) {
                $noindex_ids[] = absint( $row->term_id );
            }
        }

        return $noindex_ids;
    }

    /**
     * Get SureRank noindex posts
     *
     * Meta key: surerank_settings_post_no_index (value: 'yes' = noindex)
     *
     * @since 1.7.0
     */
    private function get_surerank_noindex_posts( $post_type ) {
        if ( ! $this->is_surerank_active() ) {
            return array();
        }

        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT p.ID FROM {$wpdb->posts} p
                INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                WHERE p.post_type = %s
                AND p.post_status = 'publish'
                AND pm.meta_key = 'surerank_settings_post_no_index'
                AND pm.meta_value = 'yes'",
                $post_type
            )
        );

        return array_map( 'absint', $ids );
    }

    /**
     * Get SureRank noindex terms
     *
     * Term meta: surerank_settings_post_no_index (same key naming for terms)
     *
     * @since 1.7.0
     */
    private function get_surerank_noindex_terms( $taxonomy ) {
        if ( ! $this->is_surerank_active() ) {
            return array();
        }

        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT t.term_id FROM {$wpdb->terms} t
                INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
                INNER JOIN {$wpdb->termmeta} tm ON t.term_id = tm.term_id
                WHERE tt.taxonomy = %s
                AND tm.meta_key = 'surerank_settings_post_no_index'
                AND tm.meta_value = 'yes'",
                $taxonomy
            )
        );

        return array_map( 'absint', $ids );
    }

    /**
     * Check if Yoast SEO is active
     */
    private function is_yoast_active() {
        return defined( 'WPSEO_VERSION' ) || is_plugin_active( 'wordpress-seo/wp-seo.php' ) || is_plugin_active( 'wordpress-seo-premium/wp-seo-premium.php' );
    }
    
    /**
     * Check if Rank Math is active
     */
    private function is_rankmath_active() {
        return defined( 'RANK_MATH_VERSION' ) || is_plugin_active( 'seo-by-rank-math/rank-math.php' ) || is_plugin_active( 'seo-by-rank-math-pro/rank-math-pro.php' );
    }
    
    /**
     * Check if All in One SEO is active
     */
    private function is_aioseo_active() {
        return defined( 'AIOSEO_VERSION' ) || is_plugin_active( 'all-in-one-seo-pack/all_in_one_seo_pack.php' ) || is_plugin_active( 'all-in-one-seo-pack-pro/all_in_one_seo_pack.php' );
    }
    
    /**
     * Check if SEOPress is active
     */
    private function is_seopress_active() {
        return defined( 'SEOPRESS_VERSION' ) || is_plugin_active( 'wp-seopress/seopress.php' ) || is_plugin_active( 'wp-seopress-pro/seopress-pro.php' );
    }
    
    /**
     * Check if The SEO Framework is active
     */
    private function is_theseoframework_active() {
        return defined( 'THE_SEO_FRAMEWORK_VERSION' ) || is_plugin_active( 'autodescription/autodescription.php' );
    }
    
    /**
     * Check if NoIndexer is active
     *
     * @since 1.6.0
     */
    private function is_noindexer_active() {
        return class_exists( 'Noindexer_Frontend' ) || is_plugin_active( 'noindexer/noindexer.php' );
    }

    /**
     * Check if Slim SEO is active
     *
     * @since 1.7.0
     */
    private function is_slim_seo_active() {
        return defined( 'SLIM_SEO_VER' ) || is_plugin_active( 'slim-seo/slim-seo.php' );
    }

    /**
     * Check if SureRank is active
     *
     * @since 1.7.0
     */
    private function is_surerank_active() {
        return defined( 'SURERANK_VERSION' ) || is_plugin_active( 'surerank/surerank.php' );
    }

    /**
     * Check if any supported SEO plugin is active
     *
     * @return bool
     */
    public function has_seo_plugin() {
        return $this->is_yoast_active()
            || $this->is_rankmath_active()
            || $this->is_aioseo_active()
            || $this->is_seopress_active()
            || $this->is_theseoframework_active()
            || $this->is_noindexer_active()
            || $this->is_slim_seo_active()
            || $this->is_surerank_active();
    }

    /**
     * Get list of active SEO plugins
     *
     * @return array
     */
    public function get_active_seo_plugins() {
        $plugins = array();

        if ( $this->is_yoast_active() ) {
            $plugins[] = 'Yoast SEO';
        }
        if ( $this->is_rankmath_active() ) {
            $plugins[] = 'Rank Math';
        }
        if ( $this->is_aioseo_active() ) {
            $plugins[] = 'All in One SEO';
        }
        if ( $this->is_seopress_active() ) {
            $plugins[] = 'SEOPress';
        }
        if ( $this->is_theseoframework_active() ) {
            $plugins[] = 'The SEO Framework';
        }
        if ( $this->is_noindexer_active() ) {
            $plugins[] = 'NoIndexer';
        }
        if ( $this->is_slim_seo_active() ) {
            $plugins[] = 'Slim SEO';
        }
        if ( $this->is_surerank_active() ) {
            $plugins[] = 'SureRank';
        }

        return $plugins;
    }
}