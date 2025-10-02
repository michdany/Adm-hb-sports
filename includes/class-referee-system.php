<?php
/**
 * Système de gestion des arbitres IHF
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Referee_System {
    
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
        add_action('init', array($this, 'register_referee_post_type'));
        add_action('add_meta_boxes', array($this, 'add_referee_meta_boxes'));
        add_action('save_post', array($this, 'save_referee_meta_boxes'));
        add_action('wp_ajax_assign_referees_to_match', array($this, 'assign_referees_to_match'));
        add_action('wp_ajax_get_match_referees', array($this, 'get_match_referees'));
        add_action('wp_ajax_save_referee_report', array($this, 'save_referee_report'));
    }
    
    /**
     * Enregistrer le Custom Post Type Arbitre
     */
    public function register_referee_post_type() {
        $labels = array(
            'name'                  => _x('Arbitres', 'Post type general name', 'adm-hb-sports'),
            'singular_name'         => _x('Arbitre', 'Post type singular name', 'adm-hb-sports'),
            'menu_name'             => _x('Arbitres', 'Admin Menu text', 'adm-hb-sports'),
            'name_admin_bar'        => _x('Arbitre', 'Add New on Toolbar', 'adm-hb-sports'),
            'add_new'               => __('Ajouter un arbitre', 'adm-hb-sports'),
            'add_new_item'          => __('Ajouter un nouvel arbitre', 'adm-hb-sports'),
            'new_item'              => __('Nouvel arbitre', 'adm-hb-sports'),
            'edit_item'             => __('Modifier l\'arbitre', 'adm-hb-sports'),
            'view_item'             => __('Voir l\'arbitre', 'adm-hb-sports'),
            'all_items'             => __('Tous les arbitres', 'adm-hb-sports'),
            'search_items'          => __('Rechercher des arbitres', 'adm-hb-sports'),
            'parent_item_colon'     => __('Arbitres parents:', 'adm-hb-sports'),
            'not_found'             => __('Aucun arbitre trouvé.', 'adm-hb-sports'),
            'not_found_in_trash'    => __('Aucun arbitre trouvé dans la corbeille.', 'adm-hb-sports'),
        );
        
        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array('slug' => 'referee'),
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => 6,
            'menu_icon'          => 'dashicons-groups',
            'supports'           => array('title', 'editor', 'thumbnail'),
            'show_in_rest'       => true,
        );
        
        register_post_type('referee', $args);
    }
    
    /**
     * Ajouter les meta boxes pour les arbitres
     */
    public function add_referee_meta_boxes() {
        add_meta_box(
            'referee_details',
            __('Détails de l\'arbitre', 'adm-hb-sports'),
            array($this, 'render_referee_meta_box'),
            'referee',
            'normal',
            'high'
        );
    }
    
    /**
     * Rendu de la meta box des arbitres
     */
    public function render_referee_meta_box($post) {
        wp_nonce_field('referee_meta_box', 'referee_meta_box_nonce');
        
        $referee_type = get_post_meta($post->ID, '_referee_type', true);
        $referee_level = get_post_meta($post->ID, '_referee_level', true);
        $referee_license = get_post_meta($post->ID, '_referee_license', true);
        $referee_experience = get_post_meta($post->ID, '_referee_experience', true);
        $referee_phone = get_post_meta($post->ID, '_referee_phone', true);
        $referee_email = get_post_meta($post->ID, '_referee_email', true);
        $referee_availability = get_post_meta($post->ID, '_referee_availability', true);
        
        ?>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="referee_type"><?php _e('Type d\'arbitre', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <select id="referee_type" name="referee_type">
                        <option value="field_referee" <?php selected($referee_type, 'field_referee'); ?>><?php _e('Arbitre de terrain', 'adm-hb-sports'); ?></option>
                        <option value="timekeeper" <?php selected($referee_type, 'timekeeper'); ?>><?php _e('Chronométreur', 'adm-hb-sports'); ?></option>
                        <option value="secretary" <?php selected($referee_type, 'secretary'); ?>><?php _e('Secrétaire', 'adm-hb-sports'); ?></option>
                        <option value="delegate" <?php selected($referee_type, 'delegate'); ?>><?php _e('Délégué', 'adm-hb-sports'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="referee_level"><?php _e('Niveau', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <select id="referee_level" name="referee_level">
                        <option value="international" <?php selected($referee_level, 'international'); ?>><?php _e('International', 'adm-hb-sports'); ?></option>
                        <option value="national" <?php selected($referee_level, 'national'); ?>><?php _e('National', 'adm-hb-sports'); ?></option>
                        <option value="regional" <?php selected($referee_level, 'regional'); ?>><?php _e('Régional', 'adm-hb-sports'); ?></option>
                        <option value="local" <?php selected($referee_level, 'local'); ?>><?php _e('Local', 'adm-hb-sports'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="referee_license"><?php _e('Numéro de licence', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="text" id="referee_license" name="referee_license" 
                           value="<?php echo esc_attr($referee_license); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="referee_experience"><?php _e('Années d\'expérience', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="number" id="referee_experience" name="referee_experience" 
                           value="<?php echo esc_attr($referee_experience); ?>" class="small-text" min="0" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="referee_phone"><?php _e('Téléphone', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="tel" id="referee_phone" name="referee_phone" 
                           value="<?php echo esc_attr($referee_phone); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="referee_email"><?php _e('Email', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="email" id="referee_email" name="referee_email" 
                           value="<?php echo esc_attr($referee_email); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="referee_availability"><?php _e('Disponibilité', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <select id="referee_availability" name="referee_availability">
                        <option value="available" <?php selected($referee_availability, 'available'); ?>><?php _e('Disponible', 'adm-hb-sports'); ?></option>
                        <option value="limited" <?php selected($referee_availability, 'limited'); ?>><?php _e('Disponibilité limitée', 'adm-hb-sports'); ?></option>
                        <option value="unavailable" <?php selected($referee_availability, 'unavailable'); ?>><?php _e('Non disponible', 'adm-hb-sports'); ?></option>
                    </select>
                </td>
            </tr>
        </table>
        <?php
    }
    
    /**
     * Sauvegarder les meta boxes des arbitres
     */
    public function save_referee_meta_boxes($post_id) {
        // Vérifications de sécurité
        if (!isset($_POST['referee_meta_box_nonce']) || 
            !wp_verify_nonce($_POST['referee_meta_box_nonce'], 'referee_meta_box')) {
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
            'referee_type',
            'referee_level',
            'referee_license',
            'referee_experience',
            'referee_phone',
            'referee_email',
            'referee_availability'
        );
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
            }
        }
    }
    
    /**
     * Assigner des arbitres à un match
     */
    public function assign_referees_to_match() {
        check_ajax_referer('referee_assignment_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permissions insuffisantes', 'adm-hb-sports'));
        }
        
        $match_id = intval($_POST['match_id']);
        $referees = $_POST['referees'];
        
        // Valider les données
        $valid_referees = array();
        foreach ($referees as $role => $referee_id) {
            if ($referee_id && is_numeric($referee_id)) {
                $valid_referees[$role] = intval($referee_id);
            }
        }
        
        // Sauvegarder l'assignation
        update_post_meta($match_id, '_match_referees', $valid_referees);
        
        // Créer un log d'assignation
        $this->log_referee_assignment($match_id, $valid_referees);
        
        wp_send_json_success(array(
            'message' => __('Arbitres assignés avec succès', 'adm-hb-sports')
        ));
    }
    
    /**
     * Récupérer les arbitres d'un match
     */
    public function get_match_referees() {
        check_ajax_referer('referee_assignment_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permissions insuffisantes', 'adm-hb-sports'));
        }
        
        $match_id = intval($_POST['match_id']);
        $referees = get_post_meta($match_id, '_match_referees', true);
        
        if (!$referees) {
            $referees = array();
        }
        
        // Récupérer les détails des arbitres
        $referees_details = array();
        foreach ($referees as $role => $referee_id) {
            $referee = get_post($referee_id);
            if ($referee) {
                $referees_details[$role] = array(
                    'id' => $referee_id,
                    'name' => $referee->post_title,
                    'type' => get_post_meta($referee_id, '_referee_type', true),
                    'level' => get_post_meta($referee_id, '_referee_level', true)
                );
            }
        }
        
        wp_send_json_success(array(
            'referees' => $referees_details
        ));
    }
    
    /**
     * Sauvegarder le rapport d'arbitrage
     */
    public function save_referee_report() {
        check_ajax_referer('referee_report_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permissions insuffisantes', 'adm-hb-sports'));
        }
        
        $match_id = intval($_POST['match_id']);
        $report_data = $_POST['report'];
        
        // Valider et nettoyer les données
        $clean_report = array(
            'match_conduct' => sanitize_text_field($report_data['match_conduct']),
            'discipline_issues' => sanitize_textarea_field($report_data['discipline_issues']),
            'technical_issues' => sanitize_textarea_field($report_data['technical_issues']),
            'weather_conditions' => sanitize_text_field($report_data['weather_conditions']),
            'crowd_behavior' => sanitize_text_field($report_data['crowd_behavior']),
            'incidents' => sanitize_textarea_field($report_data['incidents']),
            'recommendations' => sanitize_textarea_field($report_data['recommendations']),
            'referee_signature' => sanitize_text_field($report_data['referee_signature']),
            'report_date' => current_time('mysql')
        );
        
        // Sauvegarder le rapport
        update_post_meta($match_id, '_match_referee_report', $clean_report);
        
        // Envoyer une notification si nécessaire
        if (!empty($clean_report['incidents']) || $clean_report['match_conduct'] === 'poor') {
            $this->notify_incident_report($match_id, $clean_report);
        }
        
        wp_send_json_success(array(
            'message' => __('Rapport d\'arbitrage sauvegardé', 'adm-hb-sports')
        ));
    }
    
    /**
     * Logger l'assignation d'arbitres
     */
    private function log_referee_assignment($match_id, $referees) {
        $log_entry = array(
            'match_id' => $match_id,
            'referees' => $referees,
            'assigned_by' => get_current_user_id(),
            'assigned_date' => current_time('mysql')
        );
        
        $logs = get_option('adm_hb_referee_assignments_log', array());
        $logs[] = $log_entry;
        
        // Garder seulement les 100 dernières assignations
        if (count($logs) > 100) {
            $logs = array_slice($logs, -100);
        }
        
        update_option('adm_hb_referee_assignments_log', $logs);
    }
    
    /**
     * Notifier un rapport d'incident
     */
    private function notify_incident_report($match_id, $report) {
        $match_title = get_the_title($match_id);
        $subject = sprintf(__('Rapport d\'incident - Match : %s', 'adm-hb-sports'), $match_title);
        
        $message = sprintf(
            __('Un rapport d\'incident a été soumis pour le match "%s" :', 'adm-hb-sports'),
            $match_title
        ) . "\n\n";
        
        if (!empty($report['incidents'])) {
            $message .= __('Incidents :', 'adm-hb-sports') . "\n" . $report['incidents'] . "\n\n";
        }
        
        if ($report['match_conduct'] === 'poor') {
            $message .= __('Conduite du match : MAUVAISE', 'adm-hb-sports') . "\n\n";
        }
        
        $message .= __('Veuillez examiner ce rapport.', 'adm-hb-sports');
        
        // Envoyer aux administrateurs
        $admin_email = get_option('admin_email');
        wp_mail($admin_email, $subject, $message);
    }
    
    /**
     * Récupérer les arbitres disponibles
     */
    public function get_available_referees($referee_type = null, $date = null) {
        $args = array(
            'post_type' => 'referee',
            'numberposts' => -1,
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => '_referee_availability',
                    'value' => 'available',
                    'compare' => '='
                )
            )
        );
        
        if ($referee_type) {
            $args['meta_query'][] = array(
                'key' => '_referee_type',
                'value' => $referee_type,
                'compare' => '='
            );
        }
        
        $referees = get_posts($args);
        
        $available_referees = array();
        foreach ($referees as $referee) {
            // Vérifier si l'arbitre n'est pas déjà assigné à un autre match à cette date
            if (!$date || !$this->is_referee_busy($referee->ID, $date)) {
                $available_referees[] = array(
                    'id' => $referee->ID,
                    'name' => $referee->post_title,
                    'type' => get_post_meta($referee->ID, '_referee_type', true),
                    'level' => get_post_meta($referee->ID, '_referee_level', true),
                    'experience' => get_post_meta($referee->ID, '_referee_experience', true)
                );
            }
        }
        
        return $available_referees;
    }
    
    /**
     * Vérifier si un arbitre est occupé à une date donnée
     */
    private function is_referee_busy($referee_id, $date) {
        $matches = get_posts(array(
            'post_type' => 'match',
            'numberposts' => -1,
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => '_match_referees',
                    'value' => $referee_id,
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => '_match_date',
                    'value' => $date,
                    'compare' => '='
                )
            )
        ));
        
        return !empty($matches);
    }
    
    /**
     * Générer un rapport d'arbitrage automatique
     */
    public function generate_auto_report($match_id) {
        $match_data = get_post($match_id);
        $home_team = get_post_meta($match_id, '_match_home_team', true);
        $away_team = get_post_meta($match_id, '_match_away_team', true);
        $home_score = get_post_meta($match_id, '_match_home_score', true);
        $away_score = get_post_meta($match_id, '_match_away_score', true);
        
        $report = array(
            'match_conduct' => 'good',
            'discipline_issues' => '',
            'technical_issues' => '',
            'weather_conditions' => 'normal',
            'crowd_behavior' => 'good',
            'incidents' => '',
            'recommendations' => '',
            'referee_signature' => 'Système automatique',
            'report_date' => current_time('mysql')
        );
        
        // Analyser automatiquement les données du match
        $stats = get_post_meta($match_id, '_match_ihf_statistics', true);
        
        if ($stats) {
            $total_cards = ($stats['yellow_cards_home'] ?? 0) + ($stats['yellow_cards_away'] ?? 0) +
                          ($stats['red_cards_home'] ?? 0) + ($stats['red_cards_away'] ?? 0);
            
            if ($total_cards > 10) {
                $report['match_conduct'] = 'poor';
                $report['discipline_issues'] = __('Nombre élevé de cartons : ' . $total_cards, 'adm-hb-sports');
            }
            
            if (($stats['red_cards_home'] ?? 0) > 2 || ($stats['red_cards_away'] ?? 0) > 2) {
                $report['incidents'] = __('Cartons rouges multiples', 'adm-hb-sports');
            }
        }
        
        return $report;
    }
}

// Initialiser le système d'arbitrage
AdmHBSports_Referee_System::get_instance(); 