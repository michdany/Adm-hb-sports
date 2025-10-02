<?php
/**
 * Statistiques Détaillées IHF pour les Matchs de Handball
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Match_Statistics {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_match_statistics_menu'));
        add_action('wp_ajax_save_match_statistics', array($this, 'ajax_save_match_statistics'));
        add_action('wp_ajax_get_match_statistics', array($this, 'ajax_get_match_statistics'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_match_statistics_scripts'));
    }
    
    /**
     * Ajouter le menu des statistiques de match
     */
    public function add_match_statistics_menu() {
        add_submenu_page(
            'adm-hb-sports',
            __('Statistiques de Match IHF', 'adm-hb-sports'),
            __('Stats Match', 'adm-hb-sports'),
            'manage_options',
            'match-statistics',
            array($this, 'render_match_statistics_page')
        );
    }
    
    /**
     * Charger les scripts pour les statistiques de match
     */
    public function enqueue_match_statistics_scripts($hook) {
        if ($hook !== 'adm-hb-sports_page_match-statistics') {
            return;
        }
        
        wp_enqueue_script(
            'match-statistics-admin',
            ADM_HB_SPORTS_URL . 'assets/js/match-statistics.js',
            array('jquery'),
            ADM_HB_SPORTS_VERSION,
            true
        );
        
        wp_localize_script('match-statistics-admin', 'matchStats', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('match_statistics_nonce'),
            'strings' => array(
                'saving' => __('Sauvegarde...', 'adm-hb-sports'),
                'saved' => __('Statistiques sauvegardées', 'adm-hb-sports'),
                'error' => __('Erreur lors de la sauvegarde', 'adm-hb-sports')
            )
        ));
        
        wp_enqueue_style(
            'match-statistics-admin',
            ADM_HB_SPORTS_URL . 'assets/css/match-statistics.css',
            array(),
            ADM_HB_SPORTS_VERSION
        );
    }
    
    /**
     * Rendre la page des statistiques de match
     */
    public function render_match_statistics_page() {
        $match_id = isset($_GET['match_id']) ? intval($_GET['match_id']) : 0;
        
        if (!$match_id) {
            echo '<div class="wrap"><h1>' . __('Statistiques de Match IHF', 'adm-hb-sports') . '</h1>';
            echo '<p>' . __('Veuillez sélectionner un match pour voir ses statistiques.', 'adm-hb-sports') . '</p></div>';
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
        
        ?>
        <div class="wrap">
            <h1><?php _e('Statistiques IHF - ', 'adm-hb-sports'); ?><?php echo esc_html($match->post_title); ?></h1>
            
            <div class="match-header">
                <div class="team-info">
                    <h2><?php echo esc_html($home_team ? $home_team->post_title : __('Équipe domicile', 'adm-hb-sports')); ?></h2>
                </div>
                <div class="vs">VS</div>
                <div class="team-info">
                    <h2><?php echo esc_html($away_team ? $away_team->post_title : __('Équipe extérieur', 'adm-hb-sports')); ?></h2>
                </div>
            </div>
            
            <form id="match-statistics-form" data-match-id="<?php echo $match_id; ?>">
                <div class="statistics-sections">
                    <!-- Statistiques de base -->
                    <div class="stat-section">
                        <h3><?php _e('Statistiques de Base', 'adm-hb-sports'); ?></h3>
                        <table class="form-table">
                            <tr>
                                <th><?php _e('Buts marqués', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="home_goals" value="<?php echo esc_attr(get_post_meta($match_id, '_home_goals', true)); ?>" min="0" />
                                    <span>-</span>
                                    <input type="number" name="away_goals" value="<?php echo esc_attr(get_post_meta($match_id, '_away_goals', true)); ?>" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Buts 1ère mi-temps', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="home_first_half" value="<?php echo esc_attr(get_post_meta($match_id, '_home_first_half', true)); ?>" min="0" />
                                    <span>-</span>
                                    <input type="number" name="away_first_half" value="<?php echo esc_attr(get_post_meta($match_id, '_away_first_half', true)); ?>" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Buts 2ème mi-temps', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="home_second_half" value="<?php echo esc_attr(get_post_meta($match_id, '_home_second_half', true)); ?>" min="0" />
                                    <span>-</span>
                                    <input type="number" name="away_second_half" value="<?php echo esc_attr(get_post_meta($match_id, '_away_second_half', true)); ?>" min="0" />
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- Statistiques IHF spécifiques -->
                    <div class="stat-section">
                        <h3><?php _e('Statistiques IHF Spécifiques', 'adm-hb-sports'); ?></h3>
                        <table class="form-table">
                            <tr>
                                <th><?php _e('Tirs au but (7m)', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="home_seven_meter_goals" value="<?php echo esc_attr(get_post_meta($match_id, '_home_seven_meter_goals', true)); ?>" min="0" />
                                    <span>-</span>
                                    <input type="number" name="away_seven_meter_goals" value="<?php echo esc_attr(get_post_meta($match_id, '_away_seven_meter_goals', true)); ?>" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Tentatives 7m', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="home_seven_meter_attempts" value="<?php echo esc_attr(get_post_meta($match_id, '_home_seven_meter_attempts', true)); ?>" min="0" />
                                    <span>-</span>
                                    <input type="number" name="away_seven_meter_attempts" value="<?php echo esc_attr(get_post_meta($match_id, '_away_seven_meter_attempts', true)); ?>" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Arrêts gardien', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="home_goalkeeper_saves" value="<?php echo esc_attr(get_post_meta($match_id, '_home_goalkeeper_saves', true)); ?>" min="0" />
                                    <span>-</span>
                                    <input type="number" name="away_goalkeeper_saves" value="<?php echo esc_attr(get_post_meta($match_id, '_away_goalkeeper_saves', true)); ?>" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Cartons jaunes', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="home_yellow_cards" value="<?php echo esc_attr(get_post_meta($match_id, '_home_yellow_cards', true)); ?>" min="0" />
                                    <span>-</span>
                                    <input type="number" name="away_yellow_cards" value="<?php echo esc_attr(get_post_meta($match_id, '_away_yellow_cards', true)); ?>" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Cartons rouges', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="home_red_cards" value="<?php echo esc_attr(get_post_meta($match_id, '_home_red_cards', true)); ?>" min="0" />
                                    <span>-</span>
                                    <input type="number" name="away_red_cards" value="<?php echo esc_attr(get_post_meta($match_id, '_away_red_cards', true)); ?>" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Exclusions 2 min', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="home_two_minute_suspensions" value="<?php echo esc_attr(get_post_meta($match_id, '_home_two_minute_suspensions', true)); ?>" min="0" />
                                    <span>-</span>
                                    <input type="number" name="away_two_minute_suspensions" value="<?php echo esc_attr(get_post_meta($match_id, '_away_two_minute_suspensions', true)); ?>" min="0" />
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- Time-outs IHF -->
                    <div class="stat-section">
                        <h3><?php _e('Time-outs IHF', 'adm-hb-sports'); ?></h3>
                        <table class="form-table">
                            <tr>
                                <th><?php _e('Time-outs 1ère mi-temps', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="home_timeouts_first_half" value="<?php echo esc_attr(get_post_meta($match_id, '_home_timeouts_first_half', true)); ?>" min="0" max="2" />
                                    <span>-</span>
                                    <input type="number" name="away_timeouts_first_half" value="<?php echo esc_attr(get_post_meta($match_id, '_away_timeouts_first_half', true)); ?>" min="0" max="2" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Time-outs 2ème mi-temps', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="home_timeouts_second_half" value="<?php echo esc_attr(get_post_meta($match_id, '_home_timeouts_second_half', true)); ?>" min="0" max="2" />
                                    <span>-</span>
                                    <input type="number" name="away_timeouts_second_half" value="<?php echo esc_attr(get_post_meta($match_id, '_away_timeouts_second_half', true)); ?>" min="0" max="2" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Total time-outs utilisés', 'adm-hb-sports'); ?></th>
                                <td>
                                    <span id="home_total_timeouts">0</span>
                                    <span>-</span>
                                    <span id="away_total_timeouts">0</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- Prolongations et tirs au but -->
                    <div class="stat-section">
                        <h3><?php _e('Prolongations et Tirs au But', 'adm-hb-sports'); ?></h3>
                        <table class="form-table">
                            <tr>
                                <th><?php _e('Buts prolongations', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="home_overtime_goals" value="<?php echo esc_attr(get_post_meta($match_id, '_home_overtime_goals', true)); ?>" min="0" />
                                    <span>-</span>
                                    <input type="number" name="away_overtime_goals" value="<?php echo esc_attr(get_post_meta($match_id, '_away_overtime_goals', true)); ?>" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Tirs au but réussis', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="home_penalty_goals" value="<?php echo esc_attr(get_post_meta($match_id, '_home_penalty_goals', true)); ?>" min="0" />
                                    <span>-</span>
                                    <input type="number" name="away_penalty_goals" value="<?php echo esc_attr(get_post_meta($match_id, '_away_penalty_goals', true)); ?>" min="0" />
                                </td>
                            </tr>
                            <tr>
                                <th><?php _e('Tentatives tirs au but', 'adm-hb-sports'); ?></th>
                                <td>
                                    <input type="number" name="home_penalty_attempts" value="<?php echo esc_attr(get_post_meta($match_id, '_home_penalty_attempts', true)); ?>" min="0" />
                                    <span>-</span>
                                    <input type="number" name="away_penalty_attempts" value="<?php echo esc_attr(get_post_meta($match_id, '_away_penalty_attempts', true)); ?>" min="0" />
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <div class="submit-section">
                    <button type="submit" class="button button-primary">
                        <?php _e('Sauvegarder les statistiques', 'adm-hb-sports'); ?>
                    </button>
                    <span class="save-status"></span>
                </div>
            </form>
        </div>
        <?php
    }
    
    /**
     * AJAX: Sauvegarder les statistiques de match
     */
    public function ajax_save_match_statistics() {
        check_ajax_referer('match_statistics_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permissions insuffisantes');
        }
        
        $match_id = isset($_POST['match_id']) ? intval($_POST['match_id']) : 0;
        if (!$match_id) {
            wp_send_json_error('ID de match manquant');
        }
        
        $fields = array(
            'home_goals', 'away_goals',
            'home_first_half', 'away_first_half',
            'home_second_half', 'away_second_half',
            'home_seven_meter_goals', 'away_seven_meter_goals',
            'home_seven_meter_attempts', 'away_seven_meter_attempts',
            'home_goalkeeper_saves', 'away_goalkeeper_saves',
            'home_yellow_cards', 'away_yellow_cards',
            'home_red_cards', 'away_red_cards',
            'home_two_minute_suspensions', 'away_two_minute_suspensions',
            'home_overtime_goals', 'away_overtime_goals',
            'home_penalty_goals', 'away_penalty_goals',
            'home_penalty_attempts', 'away_penalty_attempts',
            'home_timeouts_first_half', 'away_timeouts_first_half',
            'home_timeouts_second_half', 'away_timeouts_second_half'
        );
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                $value = sanitize_text_field($_POST[$field]);
                update_post_meta($match_id, '_' . $field, $value);
            }
        }
        
        wp_send_json_success('Statistiques sauvegardées avec succès');
    }
    
    /**
     * AJAX: Obtenir les statistiques de match
     */
    public function ajax_get_match_statistics() {
        check_ajax_referer('match_statistics_nonce', 'nonce');
        
        $match_id = isset($_POST['match_id']) ? intval($_POST['match_id']) : 0;
        if (!$match_id) {
            wp_send_json_error('ID de match manquant');
        }
        
        $statistics = array();
        $fields = array(
            'home_goals', 'away_goals',
            'home_first_half', 'away_first_half',
            'home_second_half', 'away_second_half',
            'home_seven_meter_goals', 'away_seven_meter_goals',
            'home_seven_meter_attempts', 'away_seven_meter_attempts',
            'home_goalkeeper_saves', 'away_goalkeeper_saves',
            'home_yellow_cards', 'away_yellow_cards',
            'home_red_cards', 'away_red_cards',
            'home_two_minute_suspensions', 'away_two_minute_suspensions',
            'home_overtime_goals', 'away_overtime_goals',
            'home_penalty_goals', 'away_penalty_goals',
            'home_penalty_attempts', 'away_penalty_attempts'
        );
        
        foreach ($fields as $field) {
            $statistics[$field] = get_post_meta($match_id, '_' . $field, true);
        }
        
        wp_send_json_success($statistics);
    }
}

// Initialiser la classe
new AdmHBSports_Match_Statistics(); 