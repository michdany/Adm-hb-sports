<?php
/**
 * Custom Post Type: Match
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Match_CPT {
    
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
            'name'                  => _x('Matchs', 'Post type general name', 'adm-hb-sports'),
            'singular_name'         => _x('Match', 'Post type singular name', 'adm-hb-sports'),
            'menu_name'             => _x('Matchs', 'Admin Menu text', 'adm-hb-sports'),
            'name_admin_bar'        => _x('Match', 'Add New on Toolbar', 'adm-hb-sports'),
            'add_new'               => __('Ajouter un match', 'adm-hb-sports'),
            'add_new_item'          => __('Ajouter un nouveau match', 'adm-hb-sports'),
            'new_item'              => __('Nouveau match', 'adm-hb-sports'),
            'edit_item'             => __('Modifier le match', 'adm-hb-sports'),
            'view_item'             => __('Voir le match', 'adm-hb-sports'),
            'all_items'             => __('Tous les matchs', 'adm-hb-sports'),
            'search_items'          => __('Rechercher des matchs', 'adm-hb-sports'),
            'parent_item_colon'     => __('Matchs parents:', 'adm-hb-sports'),
            'not_found'             => __('Aucun match trouvé.', 'adm-hb-sports'),
            'not_found_in_trash'    => __('Aucun match trouvé dans la corbeille.', 'adm-hb-sports'),
            'featured_image'        => _x('Image du match', 'Overrides the "Featured Image" phrase', 'adm-hb-sports'),
            'set_featured_image'    => _x('Définir l\'image du match', 'Overrides the "Set featured image" phrase', 'adm-hb-sports'),
            'remove_featured_image' => _x('Supprimer l\'image du match', 'Overrides the "Remove featured image" phrase', 'adm-hb-sports'),
            'use_featured_image'    => _x('Utiliser comme image de match', 'Overrides the "Use as featured image" phrase', 'adm-hb-sports'),
            'archives'              => _x('Archives des matchs', 'The post type archive label', 'adm-hb-sports'),
            'insert_into_item'      => _x('Insérer dans le match', 'Overrides the "Insert into post" phrase', 'adm-hb-sports'),
            'uploaded_to_this_item' => _x('Téléchargé pour ce match', 'Overrides the "Uploaded to this post" phrase', 'adm-hb-sports'),
            'filter_items_list'     => _x('Filtrer la liste des matchs', 'Screen reader text for the filter links', 'adm-hb-sports'),
            'items_list_navigation' => _x('Navigation de la liste des matchs', 'Screen reader text for the pagination', 'adm-hb-sports'),
            'items_list'            => _x('Liste des matchs', 'Screen reader text for the items list', 'adm-hb-sports'),
        );
        
        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array('slug' => 'match'),
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => 8,
            'menu_icon'          => 'dashicons-calendar-alt',
            'supports'           => array('title', 'editor', 'thumbnail', 'excerpt'),
            'show_in_rest'       => true,
        );
        
        register_post_type('match', $args);
    }
    
    /**
     * Ajouter les meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'match_details',
            __('Détails du match', 'adm-hb-sports'),
            array($this, 'render_meta_box'),
            'match',
            'normal',
            'high'
        );
        
        add_meta_box(
            'match_teams',
            __('Équipes', 'adm-hb-sports'),
            array($this, 'render_teams_meta_box'),
            'match',
            'side',
            'high'
        );
        
        add_meta_box(
            'match_results',
            __('Résultats', 'adm-hb-sports'),
            array($this, 'render_results_meta_box'),
            'match',
            'normal',
            'default'
        );
        
        add_meta_box(
            'match_statistics',
            __('Statistiques du match', 'adm-hb-sports'),
            array($this, 'render_statistics_meta_box'),
            'match',
            'normal',
            'default'
        );
    }
    
    /**
     * Rendu de la meta box principale
     */
    public function render_meta_box($post) {
        wp_nonce_field('match_meta_box', 'match_meta_box_nonce');
        
        $match_date = get_post_meta($post->ID, '_match_date', true);
        $match_time = get_post_meta($post->ID, '_match_time', true);
        $venue = get_post_meta($post->ID, '_match_venue', true);
        $referee = get_post_meta($post->ID, '_match_referee', true);
        $match_type = get_post_meta($post->ID, '_match_type', true);
        $round = get_post_meta($post->ID, '_match_round', true);
        $group = get_post_meta($post->ID, '_match_group', true);
        $status = get_post_meta($post->ID, '_match_status', true);
        $notes = get_post_meta($post->ID, '_match_notes', true);
        
        ?>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="match_date"><?php _e('Date du match', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="date" id="match_date" name="match_date" 
                           value="<?php echo esc_attr($match_date); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="match_time"><?php _e('Heure du match', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="time" id="match_time" name="match_time" 
                           value="<?php echo esc_attr($match_time); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="match_venue"><?php _e('Lieu', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="text" id="match_venue" name="match_venue" 
                           value="<?php echo esc_attr($venue); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="match_referee"><?php _e('Arbitre', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="text" id="match_referee" name="match_referee" 
                           value="<?php echo esc_attr($referee); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="match_type"><?php _e('Type de match', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <select id="match_type" name="match_type">
                        <option value=""><?php _e('Sélectionner un type', 'adm-hb-sports'); ?></option>
                        <option value="group_stage" <?php selected($match_type, 'group_stage'); ?>><?php _e('Phase de groupe', 'adm-hb-sports'); ?></option>
                        <option value="quarter_final" <?php selected($match_type, 'quarter_final'); ?>><?php _e('Quart de finale', 'adm-hb-sports'); ?></option>
                        <option value="semi_final" <?php selected($match_type, 'semi_final'); ?>><?php _e('Demi-finale', 'adm-hb-sports'); ?></option>
                        <option value="final" <?php selected($match_type, 'final'); ?>><?php _e('Finale', 'adm-hb-sports'); ?></option>
                        <option value="third_place" <?php selected($match_type, 'third_place'); ?>><?php _e('Match pour la 3ème place', 'adm-hb-sports'); ?></option>
                        <option value="friendly" <?php selected($match_type, 'friendly'); ?>><?php _e('Match amical', 'adm-hb-sports'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="match_round"><?php _e('Tour', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="number" id="match_round" name="match_round" 
                           value="<?php echo esc_attr($round); ?>" class="small-text" min="1" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="match_group"><?php _e('Groupe', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="text" id="match_group" name="match_group" 
                           value="<?php echo esc_attr($group); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="match_status"><?php _e('Statut', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <select id="match_status" name="match_status">
                        <option value="scheduled" <?php selected($status, 'scheduled'); ?>><?php _e('Programmé', 'adm-hb-sports'); ?></option>
                        <option value="in_progress" <?php selected($status, 'in_progress'); ?>><?php _e('En cours', 'adm-hb-sports'); ?></option>
                        <option value="completed" <?php selected($status, 'completed'); ?>><?php _e('Terminé', 'adm-hb-sports'); ?></option>
                        <option value="cancelled" <?php selected($status, 'cancelled'); ?>><?php _e('Annulé', 'adm-hb-sports'); ?></option>
                        <option value="postponed" <?php selected($status, 'postponed'); ?>><?php _e('Reporté', 'adm-hb-sports'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="match_notes"><?php _e('Notes', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <textarea id="match_notes" name="match_notes" rows="3" class="large-text"><?php echo esc_textarea($notes); ?></textarea>
                </td>
            </tr>
        </table>
        <?php
    }
    
    /**
     * Rendu de la meta box des équipes
     */
    public function render_teams_meta_box($post) {
        // Récupérer les compétitions
        $competitions = get_posts(array(
            'post_type' => 'competition',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        $selected_competition = get_post_meta($post->ID, '_match_competition', true);
        $home_team = get_post_meta($post->ID, '_match_home_team', true);
        $away_team = get_post_meta($post->ID, '_match_away_team', true);
        
        ?>
        <p>
            <label for="match_competition"><?php _e('Compétition :', 'adm-hb-sports'); ?></label><br>
            <select id="match_competition" name="match_competition" style="width: 100%;">
                <option value=""><?php _e('Sélectionner une compétition', 'adm-hb-sports'); ?></option>
                <?php foreach ($competitions as $competition): ?>
                    <option value="<?php echo $competition->ID; ?>" <?php selected($selected_competition, $competition->ID); ?>>
                        <?php echo esc_html($competition->post_title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        
        <p>
            <label for="match_home_team"><?php _e('Équipe domicile :', 'adm-hb-sports'); ?></label><br>
            <select id="match_home_team" name="match_home_team" style="width: 100%;">
                <option value=""><?php _e('Sélectionner une équipe', 'adm-hb-sports'); ?></option>
                <?php
                if ($selected_competition) {
                    $teams = get_posts(array(
                        'post_type' => 'team',
                        'post_status' => 'publish',
                        'numberposts' => -1,
                        'meta_query' => array(
                            array(
                                'key' => '_team_competitions',
                                'value' => $selected_competition,
                                'compare' => 'LIKE'
                            )
                        ),
                        'orderby' => 'title',
                        'order' => 'ASC'
                    ));
                    
                    foreach ($teams as $team) {
                        echo '<option value="' . $team->ID . '" ' . selected($home_team, $team->ID, false) . '>';
                        echo esc_html($team->post_title);
                        echo '</option>';
                    }
                }
                ?>
            </select>
        </p>
        
        <p>
            <label for="match_away_team"><?php _e('Équipe extérieur :', 'adm-hb-sports'); ?></label><br>
            <select id="match_away_team" name="match_away_team" style="width: 100%;">
                <option value=""><?php _e('Sélectionner une équipe', 'adm-hb-sports'); ?></option>
                <?php
                if ($selected_competition && !empty($teams)) {
                    foreach ($teams as $team) {
                        echo '<option value="' . $team->ID . '" ' . selected($away_team, $team->ID, false) . '>';
                        echo esc_html($team->post_title);
                        echo '</option>';
                    }
                }
                ?>
            </select>
        </p>
        <?php
    }
    
    /**
     * Rendu de la meta box des résultats
     */
    public function render_results_meta_box($post) {
        $home_score = get_post_meta($post->ID, '_match_home_score', true);
        $away_score = get_post_meta($post->ID, '_match_away_score', true);
        $home_half_score = get_post_meta($post->ID, '_match_home_half_score', true);
        $away_half_score = get_post_meta($post->ID, '_match_away_half_score', true);
        $overtime = get_post_meta($post->ID, '_match_overtime', true);
        $penalties = get_post_meta($post->ID, '_match_penalties', true);
        $home_penalties = get_post_meta($post->ID, '_match_home_penalties', true);
        $away_penalties = get_post_meta($post->ID, '_match_away_penalties', true);
        
        // Time-outs IHF
        $home_timeouts_first_half = get_post_meta($post->ID, '_match_home_timeouts_first_half', true);
        $away_timeouts_first_half = get_post_meta($post->ID, '_match_away_timeouts_first_half', true);
        $home_timeouts_second_half = get_post_meta($post->ID, '_match_home_timeouts_second_half', true);
        $away_timeouts_second_half = get_post_meta($post->ID, '_match_away_timeouts_second_half', true);
        
        ?>
        <table class="form-table">
            <tr>
                <th scope="row"><?php _e('Score final', 'adm-hb-sports'); ?></th>
                <td>
                    <input type="number" id="match_home_score" name="match_home_score" 
                           value="<?php echo esc_attr($home_score); ?>" class="small-text" min="0" style="width: 60px;" />
                    <span style="margin: 0 10px; font-weight: bold;">-</span>
                    <input type="number" id="match_away_score" name="match_away_score" 
                           value="<?php echo esc_attr($away_score); ?>" class="small-text" min="0" style="width: 60px;" />
                </td>
            </tr>
            <tr>
                <th scope="row"><?php _e('Score mi-temps', 'adm-hb-sports'); ?></th>
                <td>
                    <input type="number" id="match_home_half_score" name="match_home_half_score" 
                           value="<?php echo esc_attr($home_half_score); ?>" class="small-text" min="0" style="width: 60px;" />
                    <span style="margin: 0 10px; font-weight: bold;">-</span>
                    <input type="number" id="match_away_half_score" name="match_away_half_score" 
                           value="<?php echo esc_attr($away_half_score); ?>" class="small-text" min="0" style="width: 60px;" />
                </td>
            </tr>
            <tr>
                <th scope="row"><?php _e('Prolongations', 'adm-hb-sports'); ?></th>
                <td>
                    <input type="checkbox" id="match_overtime" name="match_overtime" value="1" <?php checked($overtime, '1'); ?> />
                    <label for="match_overtime"><?php _e('Le match s\'est terminé en prolongations', 'adm-hb-sports'); ?></label>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php _e('Tirs au but', 'adm-hb-sports'); ?></th>
                <td>
                    <input type="checkbox" id="match_penalties" name="match_penalties" value="1" <?php checked($penalties, '1'); ?> />
                    <label for="match_penalties"><?php _e('Le match s\'est terminé aux tirs au but', 'adm-hb-sports'); ?></label>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php _e('Score tirs au but', 'adm-hb-sports'); ?></th>
                <td>
                    <input type="number" id="match_home_penalties" name="match_home_penalties" 
                           value="<?php echo esc_attr($home_penalties); ?>" class="small-text" min="0" style="width: 60px;" />
                    <span style="margin: 0 10px; font-weight: bold;">-</span>
                    <input type="number" id="match_away_penalties" name="match_away_penalties" 
                           value="<?php echo esc_attr($away_penalties); ?>" class="small-text" min="0" style="width: 60px;" />
                </td>
            </tr>
            
            <!-- Section Time-outs IHF -->
            <tr>
                <th scope="row" colspan="2" style="background: #f0f0f0; padding: 10px; text-align: center; font-weight: bold;">
                    <?php _e('Time-outs IHF (2 par équipe par mi-temps)', 'adm-hb-sports'); ?>
                </th>
            </tr>
            <tr>
                <th scope="row"><?php _e('Time-outs 1ère mi-temps', 'adm-hb-sports'); ?></th>
                <td>
                    <label for="match_home_timeouts_first_half"><?php _e('Domicile:', 'adm-hb-sports'); ?></label>
                    <input type="number" id="match_home_timeouts_first_half" name="match_home_timeouts_first_half" 
                           value="<?php echo esc_attr($home_timeouts_first_half); ?>" class="small-text" min="0" max="2" style="width: 50px;" />
                    <span style="margin: 0 10px;">|</span>
                    <label for="match_away_timeouts_first_half"><?php _e('Extérieur:', 'adm-hb-sports'); ?></label>
                    <input type="number" id="match_away_timeouts_first_half" name="match_away_timeouts_first_half" 
                           value="<?php echo esc_attr($away_timeouts_first_half); ?>" class="small-text" min="0" max="2" style="width: 50px;" />
                </td>
            </tr>
            <tr>
                <th scope="row"><?php _e('Time-outs 2ème mi-temps', 'adm-hb-sports'); ?></th>
                <td>
                    <label for="match_home_timeouts_second_half"><?php _e('Domicile:', 'adm-hb-sports'); ?></label>
                    <input type="number" id="match_home_timeouts_second_half" name="match_home_timeouts_second_half" 
                           value="<?php echo esc_attr($home_timeouts_second_half); ?>" class="small-text" min="0" max="2" style="width: 50px;" />
                    <span style="margin: 0 10px;">|</span>
                    <label for="match_away_timeouts_second_half"><?php _e('Extérieur:', 'adm-hb-sports'); ?></label>
                    <input type="number" id="match_away_timeouts_second_half" name="match_away_timeouts_second_half" 
                           value="<?php echo esc_attr($away_timeouts_second_half); ?>" class="small-text" min="0" max="2" style="width: 50px;" />
                </td>
            </tr>
        </table>
        <?php
    }
    
    /**
     * Rendu de la meta box des statistiques
     */
    public function render_statistics_meta_box($post) {
        ?>
        <p><?php _e('Les statistiques détaillées du match peuvent être saisies ici.', 'adm-hb-sports'); ?></p>
        <p>
            <a href="<?php echo admin_url('admin.php?page=match-statistics&match_id=' . $post->ID); ?>" class="button button-primary">
                <?php _e('Gérer les statistiques', 'adm-hb-sports'); ?>
            </a>
        </p>
        <?php
    }
    
    /**
     * Sauvegarder les meta boxes
     */
    public function save_meta_boxes($post_id) {
        // Vérifications de sécurité
        if (!isset($_POST['match_meta_box_nonce']) || 
            !wp_verify_nonce($_POST['match_meta_box_nonce'], 'match_meta_box')) {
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
            'match_date',
            'match_time',
            'match_venue',
            'match_referee',
            'match_type',
            'match_round',
            'match_group',
            'match_status',
            'match_notes',
            'match_competition',
            'match_home_team',
            'match_away_team',
            'match_home_score',
            'match_away_score',
            'match_home_half_score',
            'match_away_half_score',
            'match_home_penalties',
            'match_away_penalties',
            'match_home_timeouts_first_half',
            'match_away_timeouts_first_half',
            'match_home_timeouts_second_half',
            'match_away_timeouts_second_half'
        );
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
            }
        }
        
        // Sauvegarder les checkboxes
        $checkboxes = array('match_overtime', 'match_penalties');
        foreach ($checkboxes as $checkbox) {
            $value = isset($_POST[$checkbox]) ? '1' : '0';
            update_post_meta($post_id, '_' . $checkbox, $value);
        }
    }
    
    /**
     * Charger les scripts admin
     */
    public function enqueue_admin_scripts($hook) {
        global $post_type;
        
        if ($post_type === 'match') {
            wp_enqueue_script(
                'match-admin',
                ADM_HB_SPORTS_PLUGIN_URL . 'assets/js/admin.js',
                array('jquery'),
                ADM_HB_SPORTS_VERSION,
                true
            );
        }
    }
} 