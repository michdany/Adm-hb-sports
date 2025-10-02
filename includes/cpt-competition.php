<?php
/**
 * Custom Post Type: Compétition
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Competition_CPT {
    
    public function __construct() {
        add_action('init', array($this, 'register_post_type'));
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_boxes'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }
    
    /**
     * Enregistrer le Custom Post Type
     */
    public function register_post_type() {
        $labels = array(
            'name'                  => _x('Compétitions', 'Post type general name', 'adm-hb-sports'),
            'singular_name'         => _x('Compétition', 'Post type singular name', 'adm-hb-sports'),
            'menu_name'             => _x('Compétitions', 'Admin Menu text', 'adm-hb-sports'),
            'name_admin_bar'        => _x('Compétition', 'Add New on Toolbar', 'adm-hb-sports'),
            'add_new'               => __('Ajouter une compétition', 'adm-hb-sports'),
            'add_new_item'          => __('Ajouter une nouvelle compétition', 'adm-hb-sports'),
            'new_item'              => __('Nouvelle compétition', 'adm-hb-sports'),
            'edit_item'             => __('Modifier la compétition', 'adm-hb-sports'),
            'view_item'             => __('Voir la compétition', 'adm-hb-sports'),
            'all_items'             => __('Toutes les compétitions', 'adm-hb-sports'),
            'search_items'          => __('Rechercher des compétitions', 'adm-hb-sports'),
            'parent_item_colon'     => __('Compétitions parentes:', 'adm-hb-sports'),
            'not_found'             => __('Aucune compétition trouvée.', 'adm-hb-sports'),
            'not_found_in_trash'    => __('Aucune compétition trouvée dans la corbeille.', 'adm-hb-sports'),
            'featured_image'        => _x('Image de la compétition', 'Overrides the "Featured Image" phrase', 'adm-hb-sports'),
            'set_featured_image'    => _x('Définir l\'image de la compétition', 'Overrides the "Set featured image" phrase', 'adm-hb-sports'),
            'remove_featured_image' => _x('Supprimer l\'image de la compétition', 'Overrides the "Remove featured image" phrase', 'adm-hb-sports'),
            'use_featured_image'    => _x('Utiliser comme image de compétition', 'Overrides the "Use as featured image" phrase', 'adm-hb-sports'),
            'archives'              => _x('Archives des compétitions', 'The post type archive label', 'adm-hb-sports'),
            'insert_into_item'      => _x('Insérer dans la compétition', 'Overrides the "Insert into post" phrase', 'adm-hb-sports'),
            'uploaded_to_this_item' => _x('Téléchargé pour cette compétition', 'Overrides the "Uploaded to this post" phrase', 'adm-hb-sports'),
            'filter_items_list'     => _x('Filtrer la liste des compétitions', 'Screen reader text for the filter links', 'adm-hb-sports'),
            'items_list_navigation' => _x('Navigation de la liste des compétitions', 'Screen reader text for the pagination', 'adm-hb-sports'),
            'items_list'            => _x('Liste des compétitions', 'Screen reader text for the items list', 'adm-hb-sports'),
        );
        
        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array('slug' => 'competition'),
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => 5,
            'menu_icon'          => 'dashicons-trophy',
            'supports'           => array('title', 'editor', 'thumbnail', 'excerpt'),
            'show_in_rest'       => true,
        );
        
        register_post_type('competition', $args);
    }
    
    /**
     * Ajouter les meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'competition_details',
            __('Détails de la compétition', 'adm-hb-sports'),
            array($this, 'render_meta_box'),
            'competition',
            'normal',
            'high'
        );
        
        add_meta_box(
            'competition_pages',
            __('Pages de la compétition', 'adm-hb-sports'),
            array($this, 'render_pages_meta_box'),
            'competition',
            'side',
            'default'
        );
    }
    
    /**
     * Rendu de la meta box principale
     */
    public function render_meta_box($post) {
        wp_nonce_field('competition_meta_box', 'competition_meta_box_nonce');
        
        $start_date = get_post_meta($post->ID, '_competition_start_date', true);
        $end_date = get_post_meta($post->ID, '_competition_end_date', true);
        $location = get_post_meta($post->ID, '_competition_location', true);
        $organizer = get_post_meta($post->ID, '_competition_organizer', true);
        $max_teams = get_post_meta($post->ID, '_competition_max_teams', true);
        $status = get_post_meta($post->ID, '_competition_status', true);
        $registration_deadline = get_post_meta($post->ID, '_competition_registration_deadline', true);
        
        // Nouveaux champs IHF
        $competition_format = get_post_meta($post->ID, '_competition_format', true);
        $group_stage = get_post_meta($post->ID, '_competition_group_stage', true);
        $playoff_stage = get_post_meta($post->ID, '_competition_playoff_stage', true);
        $home_away_matches = get_post_meta($post->ID, '_competition_home_away_matches', true);
        $overtime_enabled = get_post_meta($post->ID, '_competition_overtime_enabled', true);
        $penalty_shootout_enabled = get_post_meta($post->ID, '_competition_penalty_shootout_enabled', true);
        $timeouts_enabled = get_post_meta($post->ID, '_competition_timeouts_enabled', true);
        $match_duration = get_post_meta($post->ID, '_competition_match_duration', true);
        $overtime_duration = get_post_meta($post->ID, '_competition_overtime_duration', true);
        $max_players_per_team = get_post_meta($post->ID, '_competition_max_players_per_team', true);
        $substitution_rules = get_post_meta($post->ID, '_competition_substitution_rules', true);
        
        ?>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="competition_start_date"><?php _e('Date de début', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="date" id="competition_start_date" name="competition_start_date" 
                           value="<?php echo esc_attr($start_date); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_end_date"><?php _e('Date de fin', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="date" id="competition_end_date" name="competition_end_date" 
                           value="<?php echo esc_attr($end_date); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_location"><?php _e('Lieu', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="text" id="competition_location" name="competition_location" 
                           value="<?php echo esc_attr($location); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_organizer"><?php _e('Organisateur', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="text" id="competition_organizer" name="competition_organizer" 
                           value="<?php echo esc_attr($organizer); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_max_teams"><?php _e('Nombre maximum d\'équipes', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="number" id="competition_max_teams" name="competition_max_teams" 
                           value="<?php echo esc_attr($max_teams); ?>" class="small-text" min="1" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_status"><?php _e('Statut', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <select id="competition_status" name="competition_status">
                        <option value="draft" <?php selected($status, 'draft'); ?>><?php _e('Brouillon', 'adm-hb-sports'); ?></option>
                        <option value="registration" <?php selected($status, 'registration'); ?>><?php _e('Inscriptions ouvertes', 'adm-hb-sports'); ?></option>
                        <option value="active" <?php selected($status, 'active'); ?>><?php _e('En cours', 'adm-hb-sports'); ?></option>
                        <option value="completed" <?php selected($status, 'completed'); ?>><?php _e('Terminée', 'adm-hb-sports'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_registration_deadline"><?php _e('Date limite d\'inscription', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="date" id="competition_registration_deadline" name="competition_registration_deadline" 
                           value="<?php echo esc_attr($registration_deadline); ?>" class="regular-text" />
                </td>
            </tr>
            
            <!-- Section IHF - Format de compétition -->
            <tr>
                <th colspan="2" style="background: #f0f0f0; padding: 10px; font-weight: bold;">
                    <?php _e('Format de compétition IHF', 'adm-hb-sports'); ?>
                </th>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_format"><?php _e('Format de compétition', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <select id="competition_format" name="competition_format">
                        <option value="league" <?php selected($competition_format, 'league'); ?>><?php _e('Championnat (toutes contre toutes)', 'adm-hb-sports'); ?></option>
                        <option value="cup" <?php selected($competition_format, 'cup'); ?>><?php _e('Coupe (élimination directe)', 'adm-hb-sports'); ?></option>
                        <option value="mixed" <?php selected($competition_format, 'mixed'); ?>><?php _e('Mixte (groupes + playoffs)', 'adm-hb-sports'); ?></option>
                        <option value="friendly" <?php selected($competition_format, 'friendly'); ?>><?php _e('Matchs amicaux', 'adm-hb-sports'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_group_stage"><?php _e('Phase de groupes', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <select id="competition_group_stage" name="competition_group_stage">
                        <option value="none" <?php selected($group_stage, 'none'); ?>><?php _e('Aucune', 'adm-hb-sports'); ?></option>
                        <option value="single" <?php selected($group_stage, 'single'); ?>><?php _e('Match unique', 'adm-hb-sports'); ?></option>
                        <option value="double" <?php selected($group_stage, 'double'); ?>><?php _e('Aller-retour', 'adm-hb-sports'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_playoff_stage"><?php _e('Phase finale', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <select id="competition_playoff_stage" name="competition_playoff_stage">
                        <option value="none" <?php selected($playoff_stage, 'none'); ?>><?php _e('Aucune', 'adm-hb-sports'); ?></option>
                        <option value="quarter" <?php selected($playoff_stage, 'quarter'); ?>><?php _e('Quarts de finale', 'adm-hb-sports'); ?></option>
                        <option value="semi" <?php selected($playoff_stage, 'semi'); ?>><?php _e('Demi-finales', 'adm-hb-sports'); ?></option>
                        <option value="final" <?php selected($playoff_stage, 'final'); ?>><?php _e('Finale uniquement', 'adm-hb-sports'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_home_away_matches"><?php _e('Matches aller-retour', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="checkbox" id="competition_home_away_matches" name="competition_home_away_matches" 
                           value="1" <?php checked($home_away_matches, '1'); ?> />
                    <label for="competition_home_away_matches"><?php _e('Activer les matches aller-retour', 'adm-hb-sports'); ?></label>
                </td>
            </tr>
            
            <!-- Section IHF - Règles de jeu -->
            <tr>
                <th colspan="2" style="background: #f0f0f0; padding: 10px; font-weight: bold;">
                    <?php _e('Règles de jeu IHF', 'adm-hb-sports'); ?>
                </th>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_match_duration"><?php _e('Durée du match (minutes)', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="number" id="competition_match_duration" name="competition_match_duration" 
                           value="<?php echo esc_attr($match_duration ?: '60'); ?>" class="small-text" min="30" max="90" />
                    <p class="description"><?php _e('Durée standard : 2 x 30 minutes = 60 minutes', 'adm-hb-sports'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_overtime_enabled"><?php _e('Prolongations', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="checkbox" id="competition_overtime_enabled" name="competition_overtime_enabled" 
                           value="1" <?php checked($overtime_enabled, '1'); ?> />
                    <label for="competition_overtime_enabled"><?php _e('Activer les prolongations', 'adm-hb-sports'); ?></label>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_overtime_duration"><?php _e('Durée des prolongations (minutes)', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="number" id="competition_overtime_duration" name="competition_overtime_duration" 
                           value="<?php echo esc_attr($overtime_duration ?: '10'); ?>" class="small-text" min="5" max="30" />
                    <p class="description"><?php _e('Durée standard : 2 x 5 minutes = 10 minutes', 'adm-hb-sports'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_penalty_shootout_enabled"><?php _e('Tirs au but', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="checkbox" id="competition_penalty_shootout_enabled" name="competition_penalty_shootout_enabled" 
                           value="1" <?php checked($penalty_shootout_enabled, '1'); ?> />
                    <label for="competition_penalty_shootout_enabled"><?php _e('Activer les tirs au but', 'adm-hb-sports'); ?></label>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_timeouts_enabled"><?php _e('Time-outs', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="checkbox" id="competition_timeouts_enabled" name="competition_timeouts_enabled" 
                           value="1" <?php checked($timeouts_enabled, '1'); ?> />
                    <label for="competition_timeouts_enabled"><?php _e('Activer les time-outs', 'adm-hb-sports'); ?></label>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_max_players_per_team"><?php _e('Joueurs max par équipe', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="number" id="competition_max_players_per_team" name="competition_max_players_per_team" 
                           value="<?php echo esc_attr($max_players_per_team ?: '16'); ?>" class="small-text" min="7" max="20" />
                    <p class="description"><?php _e('Standard IHF : 16 joueurs (7 sur le terrain + 9 remplaçants)', 'adm-hb-sports'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="competition_substitution_rules"><?php _e('Règles de remplacement', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <select id="competition_substitution_rules" name="competition_substitution_rules">
                        <option value="unlimited" <?php selected($substitution_rules, 'unlimited'); ?>><?php _e('Remplacements illimités', 'adm-hb-sports'); ?></option>
                        <option value="limited" <?php selected($substitution_rules, 'limited'); ?>><?php _e('Remplacements limités', 'adm-hb-sports'); ?></option>
                        <option value="ihf_standard" <?php selected($substitution_rules, 'ihf_standard'); ?>><?php _e('Standard IHF (illimités)', 'adm-hb-sports'); ?></option>
                    </select>
                </td>
            </tr>
        </table>
        <?php
    }
    
    /**
     * Rendu de la meta box des pages
     */
    public function render_pages_meta_box($post) {
        $pages = get_post_meta($post->ID, '_competition_pages', true);
        if (!is_array($pages)) {
            $pages = array();
        }
        
        $page_types = array(
            'home' => __('Accueil', 'adm-hb-sports'),
            'news' => __('Actualités', 'adm-hb-sports'),
            'teams' => __('Équipes & Groupes', 'adm-hb-sports'),
            'calendar' => __('Calendrier', 'adm-hb-sports'),
            'results' => __('Résultats', 'adm-hb-sports'),
            'statistics' => __('Statistiques', 'adm-hb-sports'),
            'gallery' => __('Galerie', 'adm-hb-sports'),
            'nomination' => __('Nomination', 'adm-hb-sports'),
        );
        
        ?>
        <p><?php _e('Pages créées pour cette compétition :', 'adm-hb-sports'); ?></p>
        <ul>
            <?php foreach ($page_types as $type => $label): ?>
                <li>
                    <?php if (isset($pages[$type])): ?>
                        <a href="<?php echo get_edit_post_link($pages[$type]); ?>" target="_blank">
                            <?php echo $label; ?>
                        </a>
                    <?php else: ?>
                        <span style="color: #999;"><?php echo $label; ?> - <?php _e('Non créée', 'adm-hb-sports'); ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <p>
            <button type="button" id="create-competition-pages" class="button button-secondary">
                <?php _e('Créer les pages manquantes', 'adm-hb-sports'); ?>
            </button>
        </p>
        <?php
    }
    
    /**
     * Sauvegarder les meta boxes
     */
    public function save_meta_boxes($post_id) {
        // Vérifications de sécurité
        if (!isset($_POST['competition_meta_box_nonce']) || 
            !wp_verify_nonce($_POST['competition_meta_box_nonce'], 'competition_meta_box')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Sauvegarder les champs
        $fields = array(
            'competition_start_date',
            'competition_end_date',
            'competition_location',
            'competition_organizer',
            'competition_max_teams',
            'competition_status',
            'competition_registration_deadline',
            'competition_format',
            'competition_group_stage',
            'competition_playoff_stage',
            'competition_home_away_matches',
            'competition_overtime_enabled',
            'competition_penalty_shootout_enabled',
            'competition_timeouts_enabled',
            'competition_match_duration',
            'competition_overtime_duration',
            'competition_max_players_per_team',
            'competition_substitution_rules'
        );
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
            }
        }
        
        // Créer automatiquement les pages si c'est une nouvelle compétition
        if (get_post_status($post_id) === 'publish') {
            $this->create_competition_pages($post_id);
        }
    }
    
    /**
     * Créer les pages pour une compétition
     */
    public function create_competition_pages($competition_id) {
        $existing_pages = get_post_meta($competition_id, '_competition_pages', true);
        if (!is_array($existing_pages)) {
            $existing_pages = array();
        }
        
        $competition = get_post($competition_id);
        $competition_title = $competition->post_title;
        
        $pages_to_create = array(
            'home' => array(
                'title' => $competition_title . ' - ' . __('Accueil', 'adm-hb-sports'),
                'content' => '[competition_home competition_id="' . $competition_id . '"]',
                'template' => 'competition-home.php'
            ),
            'news' => array(
                'title' => $competition_title . ' - ' . __('Actualités', 'adm-hb-sports'),
                'content' => '[competition_news competition_id="' . $competition_id . '"]',
                'template' => 'competition-news.php'
            ),
            'teams' => array(
                'title' => $competition_title . ' - ' . __('Équipes & Groupes', 'adm-hb-sports'),
                'content' => '[competition_teams competition_id="' . $competition_id . '"]',
                'template' => 'competition-teams.php'
            ),
            'calendar' => array(
                'title' => $competition_title . ' - ' . __('Calendrier', 'adm-hb-sports'),
                'content' => '[competition_calendar competition_id="' . $competition_id . '"]',
                'template' => 'competition-calendar.php'
            ),
            'results' => array(
                'title' => $competition_title . ' - ' . __('Résultats', 'adm-hb-sports'),
                'content' => '[competition_results competition_id="' . $competition_id . '"]',
                'template' => 'competition-results.php'
            ),
            'statistics' => array(
                'title' => $competition_title . ' - ' . __('Statistiques', 'adm-hb-sports'),
                'content' => '[competition_statistics competition_id="' . $competition_id . '"]',
                'template' => 'competition-statistics.php'
            ),
            'gallery' => array(
                'title' => $competition_title . ' - ' . __('Galerie', 'adm-hb-sports'),
                'content' => '[competition_gallery competition_id="' . $competition_id . '"]',
                'template' => 'competition-gallery.php'
            ),
            'nomination' => array(
                'title' => $competition_title . ' - ' . __('Nomination', 'adm-hb-sports'),
                'content' => '[competition_nomination competition_id="' . $competition_id . '"]',
                'template' => 'competition-nomination.php'
            ),
        );
        
        foreach ($pages_to_create as $type => $page_data) {
            if (!isset($existing_pages[$type])) {
                $page_id = wp_insert_post(array(
                    'post_title' => $page_data['title'],
                    'post_content' => $page_data['content'],
                    'post_status' => 'publish',
                    'post_type' => 'page',
                    'post_parent' => $competition_id,
                    'page_template' => $page_data['template']
                ));
                
                if ($page_id && !is_wp_error($page_id)) {
                    $existing_pages[$type] = $page_id;
                    update_post_meta($page_id, '_competition_id', $competition_id);
                }
            }
        }
        
        update_post_meta($competition_id, '_competition_pages', $existing_pages);
    }
    
    /**
     * Charger les scripts admin
     */
    public function enqueue_admin_scripts($hook) {
        global $post_type;
        
        if ($post_type === 'competition') {
            wp_enqueue_script(
                'competition-admin',
                ADM_HB_SPORTS_PLUGIN_URL . 'assets/js/admin.js',
                array('jquery'),
                ADM_HB_SPORTS_VERSION,
                true
            );
        }
    }
} 