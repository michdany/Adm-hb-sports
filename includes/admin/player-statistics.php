<?php
/**
 * Statistiques Détaillées IHF par Joueur
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Player_Statistics {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_player_statistics_menu'));
        add_action('wp_ajax_save_player_match_statistics', array($this, 'ajax_save_player_match_statistics'));
        add_action('wp_ajax_get_player_match_statistics', array($this, 'ajax_get_player_match_statistics'));
        add_action('wp_ajax_calculate_player_statistics', array($this, 'ajax_calculate_player_statistics'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_player_statistics_scripts'));
    }
    
    /**
     * Ajouter le menu des statistiques de joueur
     */
    public function add_player_statistics_menu() {
        add_submenu_page(
            'adm-hb-sports',
            __('Statistiques Joueur IHF', 'adm-hb-sports'),
            __('Stats Joueur', 'adm-hb-sports'),
            'manage_options',
            'player-statistics',
            array($this, 'render_player_statistics_page')
        );
    }
    
    /**
     * Charger les scripts pour les statistiques de joueur
     */
    public function enqueue_player_statistics_scripts($hook) {
        if ($hook !== 'adm-hb-sports_page_player-statistics') {
            return;
        }
        
        wp_enqueue_script(
            'player-statistics-admin',
            ADM_HB_SPORTS_URL . 'assets/js/player-statistics.js',
            array('jquery'),
            ADM_HB_SPORTS_VERSION,
            true
        );
        
        wp_localize_script('player-statistics-admin', 'playerStats', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('player_statistics_nonce'),
            'strings' => array(
                'saving' => __('Sauvegarde...', 'adm-hb-sports'),
                'saved' => __('Statistiques sauvegardées', 'adm-hb-sports'),
                'error' => __('Erreur lors de la sauvegarde', 'adm-hb-sports'),
                'calculating' => __('Calcul en cours...', 'adm-hb-sports'),
                'calculated' => __('Statistiques calculées', 'adm-hb-sports')
            )
        ));
        
        wp_enqueue_style(
            'player-statistics-admin',
            ADM_HB_SPORTS_URL . 'assets/css/player-statistics.css',
            array(),
            ADM_HB_SPORTS_VERSION
        );
    }
    
    /**
     * Rendre la page des statistiques de joueur
     */
    public function render_player_statistics_page() {
        $match_id = isset($_GET['match_id']) ? intval($_GET['match_id']) : 0;
        $player_id = isset($_GET['player_id']) ? intval($_GET['player_id']) : 0;
        
        if (!$match_id) {
            echo '<div class="wrap"><h1>' . __('Statistiques Joueur IHF', 'adm-hb-sports') . '</h1>';
            echo '<p>' . __('Veuillez sélectionner un match pour voir les statistiques des joueurs.', 'adm-hb-sports') . '</p></div>';
            return;
        }
        
        $match = get_post($match_id);
        if (!$match || $match->post_type !== 'match') {
            echo '<div class="wrap"><h1>' . __('Match non trouvé', 'adm-hb-sports') . '</h1></div>';
            return;
        }
        
        $home_team_id = get_post_meta($match_id, '_match_home_team', true);
        $away_team_id = get_post_meta($match_id, '_match_away_team', true);
        $home_team = get_post($home_team_id);
        $away_team = get_post($away_team_id);
        
        // Récupérer les joueurs des deux équipes
        $home_players = $this->get_team_players($home_team_id);
        $away_players = $this->get_team_players($away_team_id);
        
        ?>
        <div class="wrap">
            <h1><?php _e('Statistiques Joueur IHF - ', 'adm-hb-sports'); ?><?php echo esc_html($match->post_title); ?></h1>
            
            <div class="match-header">
                <div class="team-info">
                    <h2><?php echo esc_html($home_team ? $home_team->post_title : __('Équipe domicile', 'adm-hb-sports')); ?></h2>
                </div>
                <div class="vs">VS</div>
                <div class="team-info">
                    <h2><?php echo esc_html($away_team ? $away_team->post_title : __('Équipe extérieur', 'adm-hb-sports')); ?></h2>
                </div>
            </div>
            
            <!-- Sélecteur de joueur -->
            <div class="player-selector">
                <label for="player-select"><?php _e('Sélectionner un joueur :', 'adm-hb-sports'); ?></label>
                <select id="player-select" data-match-id="<?php echo $match_id; ?>">
                    <option value=""><?php _e('Choisir un joueur', 'adm-hb-sports'); ?></option>
                    <optgroup label="<?php echo esc_html($home_team ? $home_team->post_title : __('Équipe domicile', 'adm-hb-sports')); ?>">
                        <?php foreach ($home_players as $player): ?>
                            <option value="<?php echo $player->ID; ?>" data-team="home">
                                <?php echo esc_html($player->post_title); ?> 
                                (<?php echo esc_html(get_post_meta($player->ID, '_player_position', true)); ?>)
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="<?php echo esc_html($away_team ? $away_team->post_title : __('Équipe extérieur', 'adm-hb-sports')); ?>">
                        <?php foreach ($away_players as $player): ?>
                            <option value="<?php echo $player->ID; ?>" data-team="away">
                                <?php echo esc_html($player->post_title); ?> 
                                (<?php echo esc_html(get_post_meta($player->ID, '_player_position', true)); ?>)
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                </select>
            </div>
            
            <!-- Formulaire des statistiques joueur -->
            <form id="player-statistics-form" data-match-id="<?php echo $match_id; ?>" style="display: none;">
                <div class="statistics-sections">
                    <!-- Statistiques de base -->
                    <div class="stat-section">
                        <h3><?php _e('Statistiques de Base', 'adm-hb-sports'); ?></h3>
                        <table class="form-table">
                            <tr>
                                <th><?php _e('Buts marqués', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_goals" value="0" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Passes décisives', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_assists" value="0" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Minutes jouées', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_minutes_played" value="0" min="0" max="70" />
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- Statistiques IHF spécifiques -->
                    <div class="stat-section">
                        <h3><?php _e('Statistiques IHF Spécifiques', 'adm-hb-sports'); ?></h3>
                        <table class="form-table">
                            <tr>
                                <th><?php _e('Tirs au but 7m réussis', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_seven_meter_goals" value="0" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Tentatives 7m', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_seven_meter_attempts" value="0" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Tirs francs réussis', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_free_throw_goals" value="0" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Tentatives tirs francs', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_free_throw_attempts" value="0" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Tirs de jeu réussis', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_field_goals" value="0" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Tentatives tirs de jeu', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_field_attempts" value="0" min="0" />
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- Statistiques gardien (si applicable) -->
                    <div class="stat-section goalkeeper-stats" style="display: none;">
                        <h3><?php _e('Statistiques Gardien', 'adm-hb-sports'); ?></h3>
                        <table class="form-table">
                            <tr>
                                <th><?php _e('Arrêts totaux', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_saves" value="0" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Arrêts 7m', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_seven_meter_saves" value="0" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Buts encaissés', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_goals_against" value="0" min="0" />
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- Statistiques disciplinaires -->
                    <div class="stat-section">
                        <h3><?php _e('Statistiques Disciplinaires', 'adm-hb-sports'); ?></h3>
                        <table class="form-table">
                            <tr>
                                <th><?php _e('Cartons jaunes', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_yellow_cards" value="0" min="0" max="2" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Cartons rouges', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_red_cards" value="0" min="0" max="1" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Exclusions 2 min', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_two_minute_suspensions" value="0" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Disqualifications', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_disqualifications" value="0" min="0" max="1" />
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- Statistiques avancées -->
                    <div class="stat-section">
                        <h3><?php _e('Statistiques Avancées', 'adm-hb-sports'); ?></h3>
                        <table class="form-table">
                            <tr>
                                <th><?php _e('Perte de balle', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_turnovers" value="0" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Interceptions', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_steals" value="0" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Contres', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_blocks" value="0" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Fautes commises', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_fouls_committed" value="0" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Fautes subies', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="player_fouls_suffered" value="0" min="0" />
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <div class="submit-section">
                    <button type="submit" class="button button-primary">
                        <?php _e('Sauvegarder les statistiques', 'adm-hb-sports'); ?>
                    </button>
                    <button type="button" class="button button-secondary" id="calculate-stats">
                        <?php _e('Calculer les statistiques', 'adm-hb-sports'); ?>
                    </button>
                    <span class="save-status"></span>
                </div>
            </form>
            
            <!-- Résumé des statistiques -->
            <div id="player-stats-summary" style="display: none;">
                <h3><?php _e('Résumé des Statistiques', 'adm-hb-sports'); ?></h3>
                <div class="stats-summary-content"></div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Récupérer les joueurs d'une équipe
     */
    private function get_team_players($team_id) {
        if (!$team_id) {
            return array();
        }
        
        return get_posts(array(
            'post_type' => 'player',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => array(
                array(
                    'key' => '_player_team',
                    'value' => $team_id,
                    'compare' => '='
                )
            ),
            'orderby' => 'title',
            'order' => 'ASC'
        ));
    }
    
    /**
     * AJAX: Sauvegarder les statistiques de joueur pour un match
     */
    public function ajax_save_player_match_statistics() {
        check_ajax_referer('player_statistics_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permissions insuffisantes');
        }
        
        $match_id = isset($_POST['match_id']) ? intval($_POST['match_id']) : 0;
        $player_id = isset($_POST['player_id']) ? intval($_POST['player_id']) : 0;
        
        if (!$match_id || !$player_id) {
            wp_send_json_error('ID de match ou joueur manquant');
        }
        
        $fields = array(
            'player_goals', 'player_assists', 'player_minutes_played',
            'player_seven_meter_goals', 'player_seven_meter_attempts',
            'player_free_throw_goals', 'player_free_throw_attempts',
            'player_field_goals', 'player_field_attempts',
            'player_saves', 'player_seven_meter_saves', 'player_goals_against',
            'player_yellow_cards', 'player_red_cards', 'player_two_minute_suspensions',
            'player_disqualifications', 'player_turnovers', 'player_steals',
            'player_blocks', 'player_fouls_committed', 'player_fouls_suffered'
        );
        
        $statistics = array();
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                $value = sanitize_text_field($_POST[$field]);
                $statistics[$field] = $value;
            }
        }
        
        // Sauvegarder dans les métadonnées du joueur pour ce match
        $meta_key = '_player_match_stats_' . $match_id;
        update_post_meta($player_id, $meta_key, $statistics);
        
        // Mettre à jour les statistiques globales du joueur
        $this->update_player_global_statistics($player_id);
        
        wp_send_json_success('Statistiques sauvegardées avec succès');
    }
    
    /**
     * AJAX: Obtenir les statistiques de joueur pour un match
     */
    public function ajax_get_player_match_statistics() {
        check_ajax_referer('player_statistics_nonce', 'nonce');
        
        $match_id = isset($_POST['match_id']) ? intval($_POST['match_id']) : 0;
        $player_id = isset($_POST['player_id']) ? intval($_POST['player_id']) : 0;
        
        if (!$match_id || !$player_id) {
            wp_send_json_error('ID de match ou joueur manquant');
        }
        
        $meta_key = '_player_match_stats_' . $match_id;
        $statistics = get_post_meta($player_id, $meta_key, true);
        
        if (!$statistics) {
            $statistics = array();
        }
        
        wp_send_json_success($statistics);
    }
    
    /**
     * AJAX: Calculer les statistiques globales du joueur
     */
    public function ajax_calculate_player_statistics() {
        check_ajax_referer('player_statistics_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permissions insuffisantes');
        }
        
        $player_id = isset($_POST['player_id']) ? intval($_POST['player_id']) : 0;
        
        if (!$player_id) {
            wp_send_json_error('ID de joueur manquant');
        }
        
        $statistics = $this->calculate_player_global_statistics($player_id);
        
        wp_send_json_success($statistics);
    }
    
    /**
     * Mettre à jour les statistiques globales du joueur
     */
    private function update_player_global_statistics($player_id) {
        $statistics = $this->calculate_player_global_statistics($player_id);
        
        foreach ($statistics as $key => $value) {
            update_post_meta($player_id, '_' . $key, $value);
        }
    }
    
    /**
     * Calculer les statistiques globales du joueur
     */
    private function calculate_player_global_statistics($player_id) {
        // Récupérer tous les matchs où le joueur a participé
        $matches = $this->get_player_matches($player_id);
        
        $total_stats = array(
            'total_matches' => 0,
            'total_goals' => 0,
            'total_assists' => 0,
            'total_minutes_played' => 0,
            'total_seven_meter_goals' => 0,
            'total_seven_meter_attempts' => 0,
            'total_free_throw_goals' => 0,
            'total_free_throw_attempts' => 0,
            'total_field_goals' => 0,
            'total_field_attempts' => 0,
            'total_saves' => 0,
            'total_seven_meter_saves' => 0,
            'total_goals_against' => 0,
            'total_yellow_cards' => 0,
            'total_red_cards' => 0,
            'total_two_minute_suspensions' => 0,
            'total_disqualifications' => 0,
            'total_turnovers' => 0,
            'total_steals' => 0,
            'total_blocks' => 0,
            'total_fouls_committed' => 0,
            'total_fouls_suffered' => 0
        );
        
        foreach ($matches as $match) {
            $meta_key = '_player_match_stats_' . $match->ID;
            $match_stats = get_post_meta($player_id, $meta_key, true);
            
            if ($match_stats && is_array($match_stats)) {
                $total_stats['total_matches']++;
                
                foreach ($match_stats as $key => $value) {
                    $global_key = 'total_' . str_replace('player_', '', $key);
                    if (isset($total_stats[$global_key])) {
                        $total_stats[$global_key] += intval($value);
                    }
                }
            }
        }
        
        return $total_stats;
    }
    
    /**
     * Récupérer tous les matchs d'un joueur
     */
    private function get_player_matches($player_id) {
        $player_team = get_post_meta($player_id, '_player_team', true);
        
        if (!$player_team) {
            return array();
        }
        
        return get_posts(array(
            'post_type' => 'match',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => array(
                array(
                    'relation' => 'OR',
                    array(
                        'key' => '_match_home_team',
                        'value' => $player_team,
                        'compare' => '='
                    ),
                    array(
                        'key' => '_match_away_team',
                        'value' => $player_team,
                        'compare' => '='
                    )
                )
            ),
            'orderby' => 'date',
            'order' => 'DESC'
        ));
    }
}

// Initialiser la classe
new AdmHBSports_Player_Statistics(); 