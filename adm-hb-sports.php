<?php
/**
 * Plugin Name: Adm HB Sports - Gestion de Compétitions Handball
 * Plugin URI: https://github.com/votre-nom/adm-hb-sports
 * Description: Plugin All-In-One pour la gestion complète de compétitions de handball avec équipes, matchs, calendrier, résultats et statistiques.
 * Version: 1.0.0
 * Author: Votre Nom
 * Author URI: https://votre-site.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: adm-hb-sports
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 */

// Empêcher l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

// Définition des constantes
define('ADM_HB_SPORTS_VERSION', '1.0.0');
define('ADM_HB_SPORTS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ADM_HB_SPORTS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ADM_HB_SPORTS_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Classe principale du plugin
 */
class AdmHBSports {
    
    /**
     * Instance unique de la classe
     */
    private static $instance = null;
    
    /**
     * Obtenir l'instance unique
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructeur
     */
    private function __construct() {
        $this->init_hooks();
    }
    
    /**
     * Initialiser les hooks
     */
    private function init_hooks() {
        add_action('init', array($this, 'init'));
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Initialisation du plugin
     */
    public function init() {
        // Charger les fichiers nécessaires
        $this->load_dependencies();
        
        // Initialiser les hooks
        $this->init_hooks();
        
        // Initialiser les CPTs et taxonomies
        $this->init_custom_post_types();
        $this->init_taxonomies();
        
        // Initialiser l'administration
        $this->init_admin();
        
        // Initialiser le frontend
        $this->init_frontend();
        
        // Initialiser le système en temps réel
        $this->init_realtime_system();
        
        // Initialiser l'internationalisation
        $this->init_internationalization();
    }
    
    /**
     * Initialiser le système en temps réel
     */
    private function init_realtime_system() {
        // Ajouter les variables AJAX pour le JavaScript
        add_action('wp_enqueue_scripts', array($this, 'enqueue_realtime_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_realtime_scripts'));
    }
    
    /**
     * Initialiser l'internationalisation
     */
    private function init_internationalization() {
        // Charger la classe I18n
        require_once ADM_HB_SPORTS_PATH . 'includes/class-i18n.php';
        
        // Initialiser l'internationalisation
        $this->i18n = new AdmHBSports_I18n();
        
        // Créer les fichiers de traduction si nécessaire
        if (is_admin()) {
            $this->i18n->create_translation_files();
        }
    }
    
    /**
     * Charger les scripts pour le système en temps réel
     */
    public function enqueue_realtime_scripts() {
        // Variables AJAX pour le JavaScript
        wp_localize_script('adm-hb-sports-frontend', 'admHBSportsAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('adm_hb_sports_nonce'),
            'gallery_nonce' => wp_create_nonce('gallery_nonce'),
            'realtime_enabled' => true,
            'update_interval' => 30000, // 30 secondes
            'strings' => array(
                'status_updated' => __('Statut mis à jour', 'adm-hb-sports'),
                'error_occurred' => __('Une erreur est survenue', 'adm-hb-sports'),
                'loading' => __('Chargement...', 'adm-hb-sports'),
                'match_details' => __('Détails du match', 'adm-hb-sports'),
                'close' => __('Fermer', 'adm-hb-sports'),
                'gallery_loading' => __('Chargement de la galerie...', 'adm-hb-sports'),
                'gallery_error' => __('Erreur lors du chargement de la galerie', 'adm-hb-sports')
            )
        ));
        
        // Ajouter un indicateur de mise à jour en temps réel
        add_action('wp_footer', array($this, 'add_realtime_indicator'));
        add_action('admin_footer', array($this, 'add_realtime_indicator'));
    }
    
    /**
     * Ajouter l'indicateur de mise à jour en temps réel
     */
    public function add_realtime_indicator() {
        // Ne pas afficher sur toutes les pages, seulement celles avec des matchs
        if (!$this->has_match_content()) {
            return;
        }
        
        ?>
        <div class="realtime-indicator" style="display: none;">
            <div class="pulse"></div>
            <span><?php _e('Mise à jour en temps réel', 'adm-hb-sports'); ?></span>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Afficher l'indicateur si le système en temps réel est actif
            if (typeof window.realTimeMatchStatus !== 'undefined') {
                const indicator = document.querySelector('.realtime-indicator');
                if (indicator) {
                    setTimeout(() => {
                        indicator.style.display = 'flex';
                    }, 1000);
                }
            }
        });
        </script>
        <?php
    }
    
    /**
     * Vérifier si la page contient du contenu de matchs
     */
    private function has_match_content() {
        global $post;
        
        // Vérifier si on est sur une page avec des shortcodes de matchs
        if ($post && has_shortcode($post->post_content, 'competition_calendar')) {
            return true;
        }
        
        if ($post && has_shortcode($post->post_content, 'competition_results')) {
            return true;
        }
        
        // Vérifier si on est sur un CPT match
        if (is_singular('match')) {
            return true;
        }
        
        // Vérifier si on est dans l'admin sur les pages de matchs
        if (is_admin() && isset($_GET['post_type']) && $_GET['post_type'] === 'match') {
            return true;
        }
        
        return false;
    }
    
    /**
     * Charger les dépendances
     */
    private function load_dependencies() {
        // Custom Post Types
        require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/cpt-competition.php';
        require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/cpt-team.php';
        require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/cpt-player.php';
        require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/cpt-match.php';
        require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/cpt-news.php';
        require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/cpt-gallery.php';
        require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/cpt-nomination.php';
        
        // Taxonomies
        require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/taxonomies.php';
        
        // Admin
        if (is_admin()) {
            require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/admin/admin-menu.php';
            require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/admin/competition-pages.php';
            require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/admin/match-results.php';
            require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/admin/statistics.php';
            require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/admin/match-statistics.php';
            require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/admin/player-statistics.php';
        }
        
        // Systèmes IHF avancés
        require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/class-ihf-validator.php';
        require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/class-referee-system.php';
        
        // Tests (en mode développement)
        if (defined('WP_DEBUG') && WP_DEBUG) {
            require_once ADM_HB_SPORTS_PLUGIN_DIR . 'test-competition-formats.php';
            require_once ADM_HB_SPORTS_PLUGIN_DIR . 'test-gallery-system.php';
            require_once ADM_HB_SPORTS_PLUGIN_DIR . 'test-ihf-features.php';
            require_once ADM_HB_SPORTS_PLUGIN_DIR . 'test-statistics.php';
            require_once ADM_HB_SPORTS_PLUGIN_DIR . 'test-timeouts.php';
            require_once ADM_HB_SPORTS_PLUGIN_DIR . 'test-teams-system.php';
        }
        
        // Frontend
        require_once ADM_HB_SPORTS_PLUGIN_DIR . 'includes/frontend/shortcodes.php';
    }
    
    /**
     * Initialiser les Custom Post Types
     */
    private function init_custom_post_types() {
        new AdmHBSports_Competition_CPT();
        new AdmHBSports_Team_CPT();
        new AdmHBSports_Player_CPT();
        new AdmHBSports_Match_CPT();
        new AdmHBSports_News_CPT();
        new AdmHBSports_Gallery_CPT();
        new AdmHBSports_Nomination_CPT();
    }
    
    /**
     * Initialiser les taxonomies
     */
    private function init_taxonomies() {
        new AdmHBSports_Taxonomies();
    }
    
    /**
     * Initialiser l'admin
     */
    private function init_admin() {
        new AdmHBSports_Admin_Menu();
        new AdmHBSports_Competition_Pages();
        new AdmHBSports_Match_Results();
        new AdmHBSports_Statistics();
        new AdmHBSports_Match_Statistics();
        new AdmHBSports_Player_Statistics();
    }
    
    /**
     * Initialiser le frontend
     */
    private function init_frontend() {
        new AdmHBSports_Shortcodes();
        
        // Charger les styles et scripts
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
    }
    
    /**
     * Charger les assets frontend
     */
    public function enqueue_frontend_assets() {
        wp_enqueue_style(
            'adm-hb-sports-frontend',
            ADM_HB_SPORTS_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            ADM_HB_SPORTS_VERSION
        );
        
        wp_enqueue_script(
            'adm-hb-sports-frontend',
            ADM_HB_SPORTS_PLUGIN_URL . 'assets/js/frontend.js',
            array('jquery'),
            ADM_HB_SPORTS_VERSION,
            true
        );
        
        // Localiser le script pour AJAX
        wp_localize_script('adm-hb-sports-frontend', 'adm_hb_sports_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('adm_hb_sports_nonce')
        ));
    }
    
    /**
     * Charger les traductions
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'adm-hb-sports',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages/'
        );
    }
    
    /**
     * Activation du plugin
     */
    public function activate() {
        // Créer les tables personnalisées si nécessaire
        $this->create_tables();
        
        // Flusher les règles de réécriture
        flush_rewrite_rules();
    }
    
    /**
     * Désactivation du plugin
     */
    public function deactivate() {
        // Flusher les règles de réécriture
        flush_rewrite_rules();
    }
    
    /**
     * Créer les tables personnalisées
     */
    private function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Table pour les statistiques de matchs
        $table_match_stats = $wpdb->prefix . 'adm_hb_match_stats';
        $sql_match_stats = "CREATE TABLE $table_match_stats (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            match_id bigint(20) NOT NULL,
            player_id bigint(20) NOT NULL,
            team_id bigint(20) NOT NULL,
            goals_scored int(11) DEFAULT 0,
            assists int(11) DEFAULT 0,
            yellow_cards int(11) DEFAULT 0,
            red_cards int(11) DEFAULT 0,
            suspensions int(11) DEFAULT 0,
            saves int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY match_id (match_id),
            KEY player_id (player_id),
            KEY team_id (team_id)
        ) $charset_collate;";
        
        // Table pour les groupes d'équipes
        $table_team_groups = $wpdb->prefix . 'adm_hb_team_groups';
        $sql_team_groups = "CREATE TABLE $table_team_groups (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            competition_id bigint(20) NOT NULL,
            group_name varchar(50) NOT NULL,
            group_order int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY competition_id (competition_id)
        ) $charset_collate;";
        
        // Table pour les équipes dans les groupes
        $table_team_group_members = $wpdb->prefix . 'adm_hb_team_group_members';
        $sql_team_group_members = "CREATE TABLE $table_team_group_members (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            group_id mediumint(9) NOT NULL,
            team_id bigint(20) NOT NULL,
            position int(11) DEFAULT 0,
            points int(11) DEFAULT 0,
            matches_played int(11) DEFAULT 0,
            matches_won int(11) DEFAULT 0,
            matches_drawn int(11) DEFAULT 0,
            matches_lost int(11) DEFAULT 0,
            goals_for int(11) DEFAULT 0,
            goals_against int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY group_team (group_id, team_id),
            KEY group_id (group_id),
            KEY team_id (team_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_match_stats);
        dbDelta($sql_team_groups);
        dbDelta($sql_team_group_members);
    }
}

// Initialiser le plugin
function adm_hb_sports() {
    return AdmHBSports::get_instance();
}

// Démarrer le plugin
adm_hb_sports(); 