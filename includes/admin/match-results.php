<?php
/**
 * Gestion des résultats de matchs
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Match_Results {
    
    public function __construct() {
        add_action('wp_ajax_save_match_result', array($this, 'ajax_save_match_result'));
        add_action('wp_ajax_get_match_result', array($this, 'ajax_get_match_result'));
        add_action('wp_ajax_update_match_status', array($this, 'ajax_update_match_status'));
        add_action('add_meta_boxes', array($this, 'add_results_meta_box'));
        add_action('save_post', array($this, 'save_match_results'));
    }
    
    /**
     * Ajouter la meta box pour les résultats
     */
    public function add_results_meta_box() {
        add_meta_box(
            'match_results_management',
            __('Gestion des résultats', 'adm-hb-sports'),
            array($this, 'render_results_meta_box'),
            'match',
            'normal',
            'high'
        );
    }
    
    /**
     * Rendu de la meta box des résultats
     */
    public function render_results_meta_box($post) {
        wp_nonce_field('match_results_meta_box', 'match_results_nonce');
        
        $home_team = get_post_meta($post->ID, '_match_home_team', true);
        $away_team = get_post_meta($post->ID, '_match_away_team', true);
        $match_status = get_post_meta($post->ID, '_match_status', true);
        
        $home_score = get_post_meta($post->ID, '_match_home_score', true);
        $away_score = get_post_meta($post->ID, '_match_away_score', true);
        $home_half_score = get_post_meta($post->ID, '_match_home_half_score', true);
        $away_half_score = get_post_meta($post->ID, '_match_away_half_score', true);
        $home_penalties = get_post_meta($post->ID, '_match_home_penalties', true);
        $away_penalties = get_post_meta($post->ID, '_match_away_penalties', true);
        $overtime = get_post_meta($post->ID, '_match_overtime', true);
        $penalties = get_post_meta($post->ID, '_match_penalties', true);
        
        ?>
        <div class="match-results-container" data-match-id="<?php echo $post->ID; ?>">
            <div class="match-teams-info">
                <div class="team home-team">
                    <h3><?php echo get_the_title($home_team); ?></h3>
                    <div class="team-logo">
                        <?php if (has_post_thumbnail($home_team)): ?>
                            <?php echo get_the_post_thumbnail($home_team, 'thumbnail'); ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="match-vs">
                    <span>VS</span>
                </div>
                
                <div class="team away-team">
                    <h3><?php echo get_the_title($away_team); ?></h3>
                    <div class="team-logo">
                        <?php if (has_post_thumbnail($away_team)): ?>
                            <?php echo get_the_post_thumbnail($away_team, 'thumbnail'); ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="match-status-control">
                <label for="match_status"><?php _e('Statut du match :', 'adm-hb-sports'); ?></label>
                <select id="match_status" name="match_status">
                    <option value="scheduled" <?php selected($match_status, 'scheduled'); ?>><?php _e('Programmé', 'adm-hb-sports'); ?></option>
                    <option value="in_progress" <?php selected($match_status, 'in_progress'); ?>><?php _e('En cours', 'adm-hb-sports'); ?></option>
                    <option value="completed" <?php selected($match_status, 'completed'); ?>><?php _e('Terminé', 'adm-hb-sports'); ?></option>
                    <option value="cancelled" <?php selected($match_status, 'cancelled'); ?>><?php _e('Annulé', 'adm-hb-sports'); ?></option>
                    <option value="postponed" <?php selected($match_status, 'postponed'); ?>><?php _e('Reporté', 'adm-hb-sports'); ?></option>
                </select>
            </div>
            
            <div class="match-scores">
                <h4><?php _e('Scores', 'adm-hb-sports'); ?></h4>
                
                <div class="score-row">
                    <div class="score-label"><?php _e('Score final :', 'adm-hb-sports'); ?></div>
                    <div class="score-inputs">
                        <input type="number" id="match_home_score" name="match_home_score" 
                               value="<?php echo esc_attr($home_score); ?>" min="0" class="score-input" />
                        <span class="score-separator">-</span>
                        <input type="number" id="match_away_score" name="match_away_score" 
                               value="<?php echo esc_attr($away_score); ?>" min="0" class="score-input" />
                    </div>
                </div>
                
                <div class="score-row">
                    <div class="score-label"><?php _e('Score mi-temps :', 'adm-hb-sports'); ?></div>
                    <div class="score-inputs">
                        <input type="number" id="match_home_half_score" name="match_home_half_score" 
                               value="<?php echo esc_attr($home_half_score); ?>" min="0" class="score-input" />
                        <span class="score-separator">-</span>
                        <input type="number" id="match_away_half_score" name="match_away_half_score" 
                               value="<?php echo esc_attr($away_half_score); ?>" min="0" class="score-input" />
                    </div>
                </div>
                
                <div class="match-options">
                    <label>
                        <input type="checkbox" id="match_overtime" name="match_overtime" value="1" 
                               <?php checked($overtime, '1'); ?> />
                        <?php _e('Prolongations', 'adm-hb-sports'); ?>
                    </label>
                    
                    <label>
                        <input type="checkbox" id="match_penalties" name="match_penalties" value="1" 
                               <?php checked($penalties, '1'); ?> />
                        <?php _e('Tirs au but', 'adm-hb-sports'); ?>
                    </label>
                </div>
                
                <div class="score-row penalties-row" style="display: <?php echo $penalties ? 'block' : 'none'; ?>;">
                    <div class="score-label"><?php _e('Score tirs au but :', 'adm-hb-sports'); ?></div>
                    <div class="score-inputs">
                        <input type="number" id="match_home_penalties" name="match_home_penalties" 
                               value="<?php echo esc_attr($home_penalties); ?>" min="0" class="score-input" />
                        <span class="score-separator">-</span>
                        <input type="number" id="match_away_penalties" name="match_away_penalties" 
                               value="<?php echo esc_attr($away_penalties); ?>" min="0" class="score-input" />
                    </div>
                </div>
            </div>
            
            <div class="match-actions">
                <button type="button" id="save-match-result" class="button button-primary">
                    <?php _e('Sauvegarder les résultats', 'adm-hb-sports'); ?>
                </button>
                
                <button type="button" id="reset-match-result" class="button button-secondary">
                    <?php _e('Réinitialiser', 'adm-hb-sports'); ?>
                </button>
                
                <a href="<?php echo admin_url('admin.php?page=match-statistics&match_id=' . $post->ID); ?>" 
                   class="button button-secondary">
                    <?php _e('Gérer les statistiques', 'adm-hb-sports'); ?>
                </a>
            </div>
            
            <div id="match-result-message"></div>
        </div>
        
        <style>
        .match-results-container {
            padding: 20px;
            background: #f9f9f9;
            border-radius: 8px;
        }
        
        .match-teams-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 30px;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .team {
            text-align: center;
            flex: 1;
        }
        
        .team h3 {
            margin: 0 0 15px 0;
            color: #333;
            font-size: 1.3em;
        }
        
        .team-logo img {
            max-width: 80px;
            max-height: 80px;
            border-radius: 50%;
            border: 3px solid #e9ecef;
        }
        
        .match-vs {
            font-size: 2em;
            font-weight: bold;
            color: #007bff;
            margin: 0 30px;
        }
        
        .match-status-control {
            margin-bottom: 25px;
        }
        
        .match-status-control label {
            font-weight: 600;
            margin-right: 10px;
        }
        
        .match-status-control select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .match-scores {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .match-scores h4 {
            margin: 0 0 20px 0;
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        
        .score-row {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .score-label {
            width: 150px;
            font-weight: 600;
            color: #555;
        }
        
        .score-inputs {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .score-input {
            width: 80px;
            padding: 8px;
            border: 2px solid #ddd;
            border-radius: 4px;
            text-align: center;
            font-size: 16px;
            font-weight: 600;
        }
        
        .score-input:focus {
            border-color: #007bff;
            outline: none;
        }
        
        .score-separator {
            font-size: 18px;
            font-weight: bold;
            color: #666;
        }
        
        .match-options {
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .match-options label {
            display: inline-block;
            margin-right: 20px;
            font-weight: 500;
        }
        
        .match-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        #match-result-message {
            margin-top: 15px;
            padding: 10px;
            border-radius: 4px;
            display: none;
        }
        
        #match-result-message.success {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        
        #match-result-message.error {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        
        .penalties-row {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e9ecef;
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            var matchId = $('.match-results-container').data('match-id');
            
            // Gestion de l'affichage des tirs au but
            $('#match_penalties').on('change', function() {
                if ($(this).is(':checked')) {
                    $('.penalties-row').show();
                } else {
                    $('.penalties-row').hide();
                    $('#match_home_penalties, #match_away_penalties').val('');
                }
            });
            
            // Sauvegarder les résultats
            $('#save-match-result').on('click', function() {
                saveMatchResult();
            });
            
            // Réinitialiser les résultats
            $('#reset-match-result').on('click', function() {
                if (confirm('<?php _e('Êtes-vous sûr de vouloir réinitialiser tous les résultats ?', 'adm-hb-sports'); ?>')) {
                    resetMatchResult();
                }
            });
            
            // Sauvegarde automatique lors des changements
            $('.score-input, #match_status, #match_overtime, #match_penalties').on('change', function() {
                // Sauvegarde automatique après 2 secondes d'inactivité
                clearTimeout(window.autoSaveTimer);
                window.autoSaveTimer = setTimeout(function() {
                    saveMatchResult(true);
                }, 2000);
            });
            
            function saveMatchResult(autoSave = false) {
                var formData = {
                    match_id: matchId,
                    home_score: $('#match_home_score').val(),
                    away_score: $('#match_away_score').val(),
                    home_half_score: $('#match_home_half_score').val(),
                    away_half_score: $('#match_away_half_score').val(),
                    home_penalties: $('#match_home_penalties').val(),
                    away_penalties: $('#match_away_penalties').val(),
                    overtime: $('#match_overtime').is(':checked') ? 1 : 0,
                    penalties: $('#match_penalties').is(':checked') ? 1 : 0,
                    status: $('#match_status').val()
                };
                
                $.ajax({
                    url: adm_hb_sports_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'save_match_result',
                        nonce: adm_hb_sports_ajax.nonce,
                        form_data: formData
                    },
                    success: function(response) {
                        if (response.success) {
                            showMessage(response.data.message, 'success');
                            
                            // Mettre à jour les statistiques si le match est terminé
                            if (formData.status === 'completed') {
                                updateTeamStatistics();
                            }
                        } else {
                            showMessage(response.data.message, 'error');
                        }
                    },
                    error: function() {
                        showMessage('<?php _e('Erreur de connexion.', 'adm-hb-sports'); ?>', 'error');
                    }
                });
            }
            
            function resetMatchResult() {
                $('#match_home_score, #match_away_score').val('');
                $('#match_home_half_score, #match_away_half_score').val('');
                $('#match_home_penalties, #match_away_penalties').val('');
                $('#match_overtime, #match_penalties').prop('checked', false);
                $('#match_status').val('scheduled');
                $('.penalties-row').hide();
                
                showMessage('<?php _e('Résultats réinitialisés.', 'adm-hb-sports'); ?>', 'success');
            }
            
            function updateTeamStatistics() {
                // Cette fonction mettra à jour les statistiques des équipes
                // après la sauvegarde d'un résultat
                console.log('Mise à jour des statistiques d\'équipe...');
            }
            
            function showMessage(message, type) {
                $('#match-result-message')
                    .removeClass('success error')
                    .addClass(type)
                    .text(message)
                    .show();
                
                setTimeout(function() {
                    $('#match-result-message').fadeOut();
                }, 3000);
            }
        });
        </script>
        <?php
    }
    
    /**
     * Sauvegarder les résultats lors de la sauvegarde du post
     */
    public function save_match_results($post_id) {
        if (get_post_type($post_id) !== 'match') {
            return;
        }
        
        if (!isset($_POST['match_results_nonce']) || 
            !wp_verify_nonce($_POST['match_results_nonce'], 'match_results_meta_box')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Sauvegarder les champs de résultats
        $fields = array(
            'match_home_score',
            'match_away_score',
            'match_home_half_score',
            'match_away_half_score',
            'match_home_penalties',
            'match_away_penalties',
            'match_status'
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
        
        // Mettre à jour les statistiques si le match est terminé
        $status = get_post_meta($post_id, '_match_status', true);
        if ($status === 'completed') {
            $this->update_team_statistics($post_id);
        }
    }
    
    /**
     * AJAX: Sauvegarder les résultats
     */
    public function ajax_save_match_result() {
        check_ajax_referer('adm_hb_sports_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_die(__('Permissions insuffisantes.', 'adm-hb-sports'));
        }
        
        $form_data = $_POST['form_data'];
        $match_id = intval($form_data['match_id']);
        
        if (!$match_id) {
            wp_send_json_error(array('message' => __('ID de match manquant.', 'adm-hb-sports')));
        }
        
        // Sauvegarder les données
        $fields = array(
            'match_home_score',
            'match_away_score',
            'match_home_half_score',
            'match_away_half_score',
            'match_home_penalties',
            'match_away_penalties',
            'match_status'
        );
        
        foreach ($fields as $field) {
            if (isset($form_data[$field])) {
                update_post_meta($match_id, '_' . $field, sanitize_text_field($form_data[$field]));
            }
        }
        
        // Sauvegarder les checkboxes
        $checkboxes = array('match_overtime', 'match_penalties');
        foreach ($checkboxes as $checkbox) {
            $value = isset($form_data[$checkbox]) && $form_data[$checkbox] ? '1' : '0';
            update_post_meta($match_id, '_' . $checkbox, $value);
        }
        
        // Mettre à jour les statistiques si le match est terminé
        if ($form_data['status'] === 'completed') {
            $this->update_team_statistics($match_id);
        }
        
        wp_send_json_success(array('message' => __('Résultats sauvegardés avec succès.', 'adm-hb-sports')));
    }
    
    /**
     * AJAX: Obtenir les résultats d'un match
     */
    public function ajax_get_match_result() {
        check_ajax_referer('adm_hb_sports_nonce', 'nonce');
        
        $match_id = intval($_POST['match_id']);
        
        if (!$match_id) {
            wp_send_json_error(array('message' => __('ID de match manquant.', 'adm-hb-sports')));
        }
        
        $result = array(
            'home_score' => get_post_meta($match_id, '_match_home_score', true),
            'away_score' => get_post_meta($match_id, '_match_away_score', true),
            'home_half_score' => get_post_meta($match_id, '_match_home_half_score', true),
            'away_half_score' => get_post_meta($match_id, '_match_away_half_score', true),
            'home_penalties' => get_post_meta($match_id, '_match_home_penalties', true),
            'away_penalties' => get_post_meta($match_id, '_match_away_penalties', true),
            'overtime' => get_post_meta($match_id, '_match_overtime', true),
            'penalties' => get_post_meta($match_id, '_match_penalties', true),
            'status' => get_post_meta($match_id, '_match_status', true)
        );
        
        wp_send_json_success($result);
    }
    
    /**
     * AJAX: Mettre à jour le statut d'un match
     */
    public function ajax_update_match_status() {
        check_ajax_referer('adm_hb_sports_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_die(__('Permissions insuffisantes.', 'adm-hb-sports'));
        }
        
        $match_id = intval($_POST['match_id']);
        $status = sanitize_text_field($_POST['status']);
        
        if (!$match_id) {
            wp_send_json_error(array('message' => __('ID de match manquant.', 'adm-hb-sports')));
        }
        
        update_post_meta($match_id, '_match_status', $status);
        
        wp_send_json_success(array('message' => __('Statut mis à jour avec succès.', 'adm-hb-sports')));
    }
    
    /**
     * Mettre à jour les statistiques des équipes
     */
    private function update_team_statistics($match_id) {
        $home_team = get_post_meta($match_id, '_match_home_team', true);
        $away_team = get_post_meta($match_id, '_match_away_team', true);
        $home_score = intval(get_post_meta($match_id, '_match_home_score', true));
        $away_score = intval(get_post_meta($match_id, '_match_away_score', true));
        
        if (!$home_team || !$away_team || $home_score === 0 && $away_score === 0) {
            return;
        }
        
        // Mettre à jour les statistiques de l'équipe domicile
        $this->update_single_team_stats($home_team, $home_score, $away_score);
        
        // Mettre à jour les statistiques de l'équipe extérieur
        $this->update_single_team_stats($away_team, $away_score, $home_score);
    }
    
    /**
     * Mettre à jour les statistiques d'une équipe
     */
    private function update_single_team_stats($team_id, $goals_for, $goals_against) {
        $matches_played = intval(get_post_meta($team_id, '_team_matches_played', true)) + 1;
        $matches_won = intval(get_post_meta($team_id, '_team_matches_won', true));
        $matches_drawn = intval(get_post_meta($team_id, '_team_matches_drawn', true));
        $matches_lost = intval(get_post_meta($team_id, '_team_matches_lost', true));
        $total_goals_for = intval(get_post_meta($team_id, '_team_goals_for', true)) + $goals_for;
        $total_goals_against = intval(get_post_meta($team_id, '_team_goals_against', true)) + $goals_against;
        
        // Déterminer le résultat du match
        if ($goals_for > $goals_against) {
            $matches_won++;
        } elseif ($goals_for < $goals_against) {
            $matches_lost++;
        } else {
            $matches_drawn++;
        }
        
        // Calculer les points (3 pour une victoire, 1 pour un nul, 0 pour une défaite)
        $points = ($matches_won * 3) + $matches_drawn;
        
        // Sauvegarder les statistiques
        update_post_meta($team_id, '_team_matches_played', $matches_played);
        update_post_meta($team_id, '_team_matches_won', $matches_won);
        update_post_meta($team_id, '_team_matches_drawn', $matches_drawn);
        update_post_meta($team_id, '_team_matches_lost', $matches_lost);
        update_post_meta($team_id, '_team_goals_for', $total_goals_for);
        update_post_meta($team_id, '_team_goals_against', $total_goals_against);
        update_post_meta($team_id, '_team_points', $points);
    }
} 