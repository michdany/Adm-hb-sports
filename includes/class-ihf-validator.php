<?php
/**
 * Validateur automatique des règles IHF
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_IHF_Validator {
    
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
        add_action('wp_ajax_validate_ihf_rules', array($this, 'validate_ihf_rules'));
        add_action('wp_ajax_get_ihf_violations', array($this, 'get_ihf_violations'));
        add_action('save_post_match', array($this, 'validate_match_data'), 10, 3);
    }
    
    /**
     * Valider les règles IHF pour un match
     */
    public function validate_match_data($post_id, $post, $update) {
        if ($post->post_type !== 'match') {
            return;
        }
        
        $violations = $this->check_match_violations($post_id);
        
        if (!empty($violations)) {
            update_post_meta($post_id, '_match_ihf_violations', $violations);
            
            // Envoyer une notification si c'est une violation critique
            $this->notify_critical_violations($post_id, $violations);
        } else {
            delete_post_meta($post_id, '_match_ihf_violations');
        }
    }
    
    /**
     * Vérifier les violations pour un match
     */
    private function check_match_violations($match_id) {
        $violations = array();
        
        // Récupérer les données du match
        $competition_id = get_post_meta($match_id, '_match_competition', true);
        $home_team = get_post_meta($match_id, '_match_home_team', true);
        $away_team = get_post_meta($match_id, '_match_away_team', true);
        $home_score = get_post_meta($match_id, '_match_home_score', true);
        $away_score = get_post_meta($match_id, '_match_away_score', true);
        $match_duration = get_post_meta($match_id, '_match_duration', true);
        $overtime_played = get_post_meta($match_id, '_match_overtime_played', true);
        $penalties_played = get_post_meta($match_id, '_match_penalties_played', true);
        
        // Récupérer les règles de la compétition
        $competition_rules = $this->get_competition_rules($competition_id);
        
        // 1. Validation de la durée du match
        if ($match_duration && $competition_rules['match_duration']) {
            if ($match_duration != $competition_rules['match_duration']) {
                $violations[] = array(
                    'type' => 'match_duration',
                    'severity' => 'warning',
                    'message' => sprintf(
                        __('Durée du match incorrecte : %d minutes au lieu de %d', 'adm-hb-sports'),
                        $match_duration,
                        $competition_rules['match_duration']
                    )
                );
            }
        }
        
        // 2. Validation des prolongations
        if ($overtime_played && !$competition_rules['overtime_enabled']) {
            $violations[] = array(
                'type' => 'overtime_not_allowed',
                'severity' => 'error',
                'message' => __('Prolongations jouées alors qu\'elles ne sont pas autorisées', 'adm-hb-sports')
            );
        }
        
        // 3. Validation des tirs au but
        if ($penalties_played && !$competition_rules['penalty_shootout_enabled']) {
            $violations[] = array(
                'type' => 'penalties_not_allowed',
                'severity' => 'error',
                'message' => __('Tirs au but joués alors qu\'ils ne sont pas autorisés', 'adm-hb-sports')
            );
        }
        
        // 4. Validation des time-outs
        $timeouts_violations = $this->validate_timeouts($match_id, $competition_rules);
        $violations = array_merge($violations, $timeouts_violations);
        
        // 5. Validation des statistiques IHF
        $stats_violations = $this->validate_ihf_statistics($match_id);
        $violations = array_merge($violations, $stats_violations);
        
        return $violations;
    }
    
    /**
     * Valider les time-outs
     */
    private function validate_timeouts($match_id, $competition_rules) {
        $violations = array();
        
        if (!$competition_rules['timeouts_enabled']) {
            return $violations;
        }
        
        $timeouts_home_first = get_post_meta($match_id, '_match_timeouts_home_first_half', true);
        $timeouts_home_second = get_post_meta($match_id, '_match_timeouts_home_second_half', true);
        $timeouts_away_first = get_post_meta($match_id, '_match_timeouts_away_first_half', true);
        $timeouts_away_second = get_post_meta($match_id, '_match_timeouts_away_second_half', true);
        
        // Vérifier le maximum de 2 time-outs par mi-temps par équipe
        if ($timeouts_home_first > 2) {
            $violations[] = array(
                'type' => 'timeouts_exceeded',
                'severity' => 'error',
                'message' => __('Équipe domicile : plus de 2 time-outs en première mi-temps', 'adm-hb-sports')
            );
        }
        
        if ($timeouts_home_second > 2) {
            $violations[] = array(
                'type' => 'timeouts_exceeded',
                'severity' => 'error',
                'message' => __('Équipe domicile : plus de 2 time-outs en deuxième mi-temps', 'adm-hb-sports')
            );
        }
        
        if ($timeouts_away_first > 2) {
            $violations[] = array(
                'type' => 'timeouts_exceeded',
                'severity' => 'error',
                'message' => __('Équipe extérieur : plus de 2 time-outs en première mi-temps', 'adm-hb-sports')
            );
        }
        
        if ($timeouts_away_second > 2) {
            $violations[] = array(
                'type' => 'timeouts_exceeded',
                'severity' => 'error',
                'message' => __('Équipe extérieur : plus de 2 time-outs en deuxième mi-temps', 'adm-hb-sports')
            );
        }
        
        return $violations;
    }
    
    /**
     * Valider les statistiques IHF
     */
    private function validate_ihf_statistics($match_id) {
        $violations = array();
        
        // Récupérer les statistiques du match
        $stats = get_post_meta($match_id, '_match_ihf_statistics', true);
        
        if (!$stats) {
            return $violations;
        }
        
        // Validation des tirs de 7 mètres
        if (isset($stats['seven_meter_goals_home']) && isset($stats['seven_meter_attempts_home'])) {
            if ($stats['seven_meter_goals_home'] > $stats['seven_meter_attempts_home']) {
                $violations[] = array(
                    'type' => 'seven_meter_invalid',
                    'severity' => 'error',
                    'message' => __('Équipe domicile : plus de buts 7m que de tentatives', 'adm-hb-sports')
                );
            }
        }
        
        if (isset($stats['seven_meter_goals_away']) && isset($stats['seven_meter_attempts_away'])) {
            if ($stats['seven_meter_goals_away'] > $stats['seven_meter_attempts_away']) {
                $violations[] = array(
                    'type' => 'seven_meter_invalid',
                    'severity' => 'error',
                    'message' => __('Équipe extérieur : plus de buts 7m que de tentatives', 'adm-hb-sports')
                );
            }
        }
        
        // Validation des cartons
        if (isset($stats['red_cards_home']) && $stats['red_cards_home'] > 7) {
            $violations[] = array(
                'type' => 'red_cards_exceeded',
                'severity' => 'error',
                'message' => __('Équipe domicile : trop de cartons rouges', 'adm-hb-sports')
            );
        }
        
        if (isset($stats['red_cards_away']) && $stats['red_cards_away'] > 7) {
            $violations[] = array(
                'type' => 'red_cards_exceeded',
                'severity' => 'error',
                'message' => __('Équipe extérieur : trop de cartons rouges', 'adm-hb-sports')
            );
        }
        
        return $violations;
    }
    
    /**
     * Récupérer les règles de la compétition
     */
    private function get_competition_rules($competition_id) {
        return array(
            'match_duration' => get_post_meta($competition_id, '_competition_match_duration', true),
            'overtime_enabled' => get_post_meta($competition_id, '_competition_overtime_enabled', true),
            'penalty_shootout_enabled' => get_post_meta($competition_id, '_competition_penalty_shootout_enabled', true),
            'timeouts_enabled' => get_post_meta($competition_id, '_competition_timeouts_enabled', true),
            'max_players_per_team' => get_post_meta($competition_id, '_competition_max_players_per_team', true)
        );
    }
    
    /**
     * Notifier les violations critiques
     */
    private function notify_critical_violations($match_id, $violations) {
        $critical_violations = array_filter($violations, function($violation) {
            return $violation['severity'] === 'error';
        });
        
        if (!empty($critical_violations)) {
            // Envoyer une notification par email aux administrateurs
            $this->send_violation_notification($match_id, $critical_violations);
            
            // Ajouter un log
            error_log(sprintf(
                'IHF Violations critiques détectées pour le match %d : %s',
                $match_id,
                json_encode($critical_violations)
            ));
        }
    }
    
    /**
     * Envoyer une notification par email
     */
    private function send_violation_notification($match_id, $violations) {
        $match_title = get_the_title($match_id);
        $subject = sprintf(__('Violations IHF détectées - Match : %s', 'adm-hb-sports'), $match_title);
        
        $message = sprintf(
            __('Des violations des règles IHF ont été détectées pour le match "%s" :', 'adm-hb-sports'),
            $match_title
        ) . "\n\n";
        
        foreach ($violations as $violation) {
            $message .= "- " . $violation['message'] . "\n";
        }
        
        $message .= "\n" . __('Veuillez vérifier et corriger ces violations.', 'adm-hb-sports');
        
        // Envoyer aux administrateurs
        $admin_email = get_option('admin_email');
        wp_mail($admin_email, $subject, $message);
    }
    
    /**
     * Valider les règles IHF via AJAX
     */
    public function validate_ihf_rules() {
        check_ajax_referer('ihf_validation_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permissions insuffisantes', 'adm-hb-sports'));
        }
        
        $match_id = intval($_POST['match_id']);
        $violations = $this->check_match_violations($match_id);
        
        wp_send_json_success(array(
            'violations' => $violations,
            'count' => count($violations),
            'has_errors' => !empty(array_filter($violations, function($v) { return $v['severity'] === 'error'; }))
        ));
    }
    
    /**
     * Récupérer les violations via AJAX
     */
    public function get_ihf_violations() {
        check_ajax_referer('ihf_validation_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permissions insuffisantes', 'adm-hb-sports'));
        }
        
        $match_id = intval($_POST['match_id']);
        $violations = get_post_meta($match_id, '_match_ihf_violations', true);
        
        if (!$violations) {
            $violations = array();
        }
        
        wp_send_json_success(array(
            'violations' => $violations,
            'count' => count($violations)
        ));
    }
    
    /**
     * Valider les positions des joueurs (zone, lignes)
     */
    public function validate_player_positions($match_id, $player_id, $action_type, $position_data) {
        $violations = array();
        
        // Validation de la zone de but (6 mètres)
        if (isset($position_data['zone']) && $position_data['zone'] === 'goal_area') {
            if ($action_type === 'attack' && !$this->is_goalkeeper($player_id)) {
                $violations[] = array(
                    'type' => 'zone_violation',
                    'severity' => 'error',
                    'message' => __('Joueur de champ dans la zone de but', 'adm-hb-sports')
                );
            }
        }
        
        // Validation de la ligne de 7 mètres
        if (isset($position_data['line_7m']) && $position_data['line_7m'] === 'violation') {
            $violations[] = array(
                'type' => 'line_7m_violation',
                'severity' => 'warning',
                'message' => __('Violation de la ligne de 7 mètres', 'adm-hb-sports')
            );
        }
        
        // Validation de la ligne de 9 mètres
        if (isset($position_data['line_9m']) && $position_data['line_9m'] === 'violation') {
            $violations[] = array(
                'type' => 'line_9m_violation',
                'severity' => 'warning',
                'message' => __('Violation de la ligne de 9 mètres', 'adm-hb-sports')
            );
        }
        
        return $violations;
    }
    
    /**
     * Vérifier si un joueur est gardien
     */
    private function is_goalkeeper($player_id) {
        $position = get_post_meta($player_id, '_player_position', true);
        return $position === 'goalkeeper';
    }
    
    /**
     * Valider les actions de jeu
     */
    public function validate_game_actions($match_id, $action_type, $action_data) {
        $violations = array();
        
        switch ($action_type) {
            case 'dribble':
                $violations = array_merge($violations, $this->validate_dribble($action_data));
                break;
            case 'contact':
                $violations = array_merge($violations, $this->validate_contact($action_data));
                break;
            case 'substitution':
                $violations = array_merge($violations, $this->validate_substitution($match_id, $action_data));
                break;
        }
        
        return $violations;
    }
    
    /**
     * Valider le dribble (règle des 3 pas)
     */
    private function validate_dribble($action_data) {
        $violations = array();
        
        if (isset($action_data['steps']) && $action_data['steps'] > 3) {
            $violations[] = array(
                'type' => 'dribble_violation',
                'severity' => 'error',
                'message' => __('Plus de 3 pas sans dribbler', 'adm-hb-sports')
            );
        }
        
        if (isset($action_data['dribble_count']) && $action_data['dribble_count'] > 1) {
            $violations[] = array(
                'type' => 'double_dribble',
                'severity' => 'error',
                'message' => __('Double dribble détecté', 'adm-hb-sports')
            );
        }
        
        return $violations;
    }
    
    /**
     * Valider le contact
     */
    private function validate_contact($action_data) {
        $violations = array();
        
        if (isset($action_data['contact_type'])) {
            switch ($action_data['contact_type']) {
                case 'excessive':
                    $violations[] = array(
                        'type' => 'excessive_contact',
                        'severity' => 'error',
                        'message' => __('Contact excessif détecté', 'adm-hb-sports')
                    );
                    break;
                case 'holding':
                    $violations[] = array(
                        'type' => 'holding_violation',
                        'severity' => 'warning',
                        'message' => __('Retenue d\'adversaire', 'adm-hb-sports')
                    );
                    break;
                case 'pushing':
                    $violations[] = array(
                        'type' => 'pushing_violation',
                        'severity' => 'warning',
                        'message' => __('Poussée d\'adversaire', 'adm-hb-sports')
                    );
                    break;
            }
        }
        
        return $violations;
    }
    
    /**
     * Valider les remplacements
     */
    private function validate_substitution($match_id, $action_data) {
        $violations = array();
        
        $competition_id = get_post_meta($match_id, '_match_competition', true);
        $substitution_rules = get_post_meta($competition_id, '_competition_substitution_rules', true);
        
        // Compter les remplacements déjà effectués
        $substitutions_count = get_post_meta($match_id, '_match_substitutions_count', true);
        
        if ($substitution_rules === 'limited' && $substitutions_count >= 10) {
            $violations[] = array(
                'type' => 'substitution_limit',
                'severity' => 'error',
                'message' => __('Limite de remplacements atteinte', 'adm-hb-sports')
            );
        }
        
        return $violations;
    }
}

// Initialiser le validateur
AdmHBSports_IHF_Validator::get_instance(); 