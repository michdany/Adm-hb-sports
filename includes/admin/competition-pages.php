<?php
/**
 * Pages de gestion des compétitions avancées
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Competition_Pages {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('wp_ajax_save_competition_groups', array($this, 'save_competition_groups'));
        add_action('wp_ajax_save_competition_playoffs', array($this, 'save_competition_playoffs'));
        add_action('wp_ajax_generate_matches', array($this, 'generate_matches'));
        add_action('wp_ajax_get_competition_teams', array($this, 'get_competition_teams'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }
    
    /**
     * Ajouter le menu admin
     */
    public function add_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=competition',
            __('Gestion des groupes', 'adm-hb-sports'),
            __('Groupes & Phases', 'adm-hb-sports'),
            'manage_options',
            'competition-groups',
            array($this, 'render_groups_page')
        );
    }
    
    /**
     * Rendu de la page des groupes
     */
    public function render_groups_page() {
        $competition_id = isset($_GET['competition_id']) ? intval($_GET['competition_id']) : 0;
        $competitions = get_posts(array(
            'post_type' => 'competition',
            'numberposts' => -1,
            'post_status' => 'publish'
        ));
        
        if (!$competition_id && !empty($competitions)) {
            $competition_id = $competitions[0]->ID;
        }
        
        ?>
        <div class="wrap">
            <h1><?php _e('Gestion des groupes et phases', 'adm-hb-sports'); ?></h1>
            
            <!-- Sélecteur de compétition -->
            <div class="competition-selector">
                <label for="competition-select"><?php _e('Sélectionner une compétition :', 'adm-hb-sports'); ?></label>
                <select id="competition-select">
                    <?php foreach ($competitions as $competition): ?>
                        <option value="<?php echo $competition->ID; ?>" <?php selected($competition_id, $competition->ID); ?>>
                            <?php echo esc_html($competition->post_title); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <?php if ($competition_id): ?>
                <?php $this->render_competition_management($competition_id); ?>
            <?php else: ?>
                <p><?php _e('Aucune compétition disponible.', 'adm-hb-sports'); ?></p>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * Rendu de la gestion de compétition
     */
    private function render_competition_management($competition_id) {
        $competition = get_post($competition_id);
        $format = get_post_meta($competition_id, '_competition_format', true);
        $group_stage = get_post_meta($competition_id, '_competition_group_stage', true);
        $playoff_stage = get_post_meta($competition_id, '_competition_playoff_stage', true);
        
        $teams = get_posts(array(
            'post_type' => 'team',
            'numberposts' => -1,
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => '_team_competition',
                    'value' => $competition_id
                )
            )
        ));
        
        $groups = get_post_meta($competition_id, '_competition_groups', true);
        if (!is_array($groups)) {
            $groups = array();
        }
        
        ?>
        <div class="competition-management" data-competition-id="<?php echo $competition_id; ?>">
            <h2><?php echo esc_html($competition->post_title); ?></h2>
            
            <!-- Onglets -->
            <nav class="nav-tab-wrapper">
                <a href="#groups" class="nav-tab nav-tab-active"><?php _e('Groupes', 'adm-hb-sports'); ?></a>
                <a href="#playoffs" class="nav-tab"><?php _e('Phase finale', 'adm-hb-sports'); ?></a>
                <a href="#matches" class="nav-tab"><?php _e('Génération matches', 'adm-hb-sports'); ?></a>
            </nav>
            
            <!-- Onglet Groupes -->
            <div id="groups" class="tab-content active">
                <h3><?php _e('Gestion des groupes', 'adm-hb-sports'); ?></h3>
                
                <div class="groups-config">
                    <label for="num-groups"><?php _e('Nombre de groupes :', 'adm-hb-sports'); ?></label>
                    <input type="number" id="num-groups" min="1" max="8" value="<?php echo count($groups); ?>" />
                    <button type="button" id="create-groups" class="button button-primary">
                        <?php _e('Créer les groupes', 'adm-hb-sports'); ?>
                    </button>
                </div>
                
                <div class="groups-container">
                    <?php if (!empty($groups)): ?>
                        <?php foreach ($groups as $group_index => $group): ?>
                            <div class="group" data-group-index="<?php echo $group_index; ?>">
                                <h4><?php _e('Groupe', 'adm-hb-sports'); ?> <?php echo chr(65 + $group_index); ?></h4>
                                <div class="group-teams">
                                    <?php foreach ($teams as $team): ?>
                                        <label class="team-checkbox">
                                            <input type="checkbox" value="<?php echo $team->ID; ?>" 
                                                   <?php checked(in_array($team->ID, $group['teams'])); ?> />
                                            <?php echo esc_html($team->post_title); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p><?php _e('Aucun groupe créé. Utilisez le bouton ci-dessus pour créer des groupes.', 'adm-hb-sports'); ?></p>
                    <?php endif; ?>
                </div>
                
                <button type="button" id="save-groups" class="button button-primary">
                    <?php _e('Sauvegarder les groupes', 'adm-hb-sports'); ?>
                </button>
            </div>
            
            <!-- Onglet Phase finale -->
            <div id="playoffs" class="tab-content">
                <h3><?php _e('Configuration de la phase finale', 'adm-hb-sports'); ?></h3>
                
                <div class="playoffs-config">
                    <label for="playoff-type"><?php _e('Type de phase finale :', 'adm-hb-sports'); ?></label>
                    <select id="playoff-type">
                        <option value="none" <?php selected($playoff_stage, 'none'); ?>><?php _e('Aucune', 'adm-hb-sports'); ?></option>
                        <option value="quarter" <?php selected($playoff_stage, 'quarter'); ?>><?php _e('Quarts de finale', 'adm-hb-sports'); ?></option>
                        <option value="semi" <?php selected($playoff_stage, 'semi'); ?>><?php _e('Demi-finales', 'adm-hb-sports'); ?></option>
                        <option value="final" <?php selected($playoff_stage, 'final'); ?>><?php _e('Finale uniquement', 'adm-hb-sports'); ?></option>
                    </select>
                </div>
                
                <div class="playoffs-repechage">
                    <h4><?php _e('Système de repêchage', 'adm-hb-sports'); ?></h4>
                    <label>
                        <input type="checkbox" id="enable-repechage" <?php checked(get_post_meta($competition_id, '_competition_repechage_enabled', true), '1'); ?> />
                        <?php _e('Activer le système de repêchage', 'adm-hb-sports'); ?>
                    </label>
                    <p class="description"><?php _e('Permet aux équipes éliminées de jouer des matchs de classement (places 5-8, 3-4, petite finale)', 'adm-hb-sports'); ?></p>
                    
                    <div class="repechage-options" style="display: none;">
                        <h5><?php _e('Options de repêchage :', 'adm-hb-sports'); ?></h5>
                        <label>
                            <input type="checkbox" id="repechage-5-8" checked />
                            <?php _e('Matchs pour les places 5-8', 'adm-hb-sports'); ?>
                        </label>
                        <br>
                        <label>
                            <input type="checkbox" id="repechage-3-4" checked />
                            <?php _e('Match pour la 3ème place (petite finale)', 'adm-hb-sports'); ?>
                        </label>
                        <br>
                        <label>
                            <input type="checkbox" id="repechage-consolation" />
                            <?php _e('Matchs de consolation (toutes les places)', 'adm-hb-sports'); ?>
                        </label>
                    </div>
                </div>
                
                <div class="playoffs-advancement">
                    <h4><?php _e('Équipes qualifiées', 'adm-hb-sports'); ?></h4>
                    <div class="qualified-teams">
                        <?php foreach ($groups as $group_index => $group): ?>
                            <div class="group-qualified">
                                <h5><?php _e('Groupe', 'adm-hb-sports'); ?> <?php echo chr(65 + $group_index); ?></h5>
                                <label>
                                    <input type="number" min="1" max="4" value="<?php echo isset($group['qualified']) ? $group['qualified'] : 2; ?>" />
                                    <?php _e('équipes qualifiées', 'adm-hb-sports'); ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <button type="button" id="save-playoffs" class="button button-primary">
                    <?php _e('Sauvegarder la phase finale', 'adm-hb-sports'); ?>
                </button>
            </div>
            
            <!-- Onglet Génération matches -->
            <div id="matches" class="tab-content">
                <h3><?php _e('Génération automatique des matches', 'adm-hb-sports'); ?></h3>
                
                <div class="matches-config">
                    <h4><?php _e('Phase de groupes', 'adm-hb-sports'); ?></h4>
                    <label>
                        <input type="checkbox" id="generate-group-matches" checked />
                        <?php _e('Générer les matches de groupe', 'adm-hb-sports'); ?>
                    </label>
                    
                    <h4><?php _e('Phase finale', 'adm-hb-sports'); ?></h4>
                    <label>
                        <input type="checkbox" id="generate-playoff-matches" />
                        <?php _e('Générer les matches de phase finale', 'adm-hb-sports'); ?>
                    </label>
                    
                    <h4><?php _e('Repêchage', 'adm-hb-sports'); ?></h4>
                    <label>
                        <input type="checkbox" id="generate-repechage-matches" />
                        <?php _e('Générer les matches de repêchage', 'adm-hb-sports'); ?>
                    </label>
                    
                    <h4><?php _e('Options', 'adm-hb-sports'); ?></h4>
                    <label>
                        <input type="checkbox" id="home-away-matches" />
                        <?php _e('Matches aller-retour', 'adm-hb-sports'); ?>
                    </label>
                </div>
                
                <button type="button" id="generate-matches" class="button button-primary">
                    <?php _e('Générer les matches', 'adm-hb-sports'); ?>
                </button>
                
                <div class="generation-results" style="display: none;">
                    <h4><?php _e('Résultats de la génération', 'adm-hb-sports'); ?></h4>
                    <div class="results-content"></div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Sauvegarder les groupes
     */
    public function save_competition_groups() {
        check_ajax_referer('competition_groups_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permissions insuffisantes', 'adm-hb-sports'));
        }
        
        $competition_id = intval($_POST['competition_id']);
        $groups = $_POST['groups'];
        
        // Valider et nettoyer les données
        $clean_groups = array();
        foreach ($groups as $group_index => $group) {
            $clean_groups[$group_index] = array(
                'teams' => array_map('intval', $group['teams']),
                'qualified' => intval($group['qualified'])
            );
        }
        
        update_post_meta($competition_id, '_competition_groups', $clean_groups);
        
        wp_send_json_success(array(
            'message' => __('Groupes sauvegardés avec succès', 'adm-hb-sports')
        ));
    }
    
    /**
     * Sauvegarder la phase finale
     */
    public function save_competition_playoffs() {
        check_ajax_referer('competition_playoffs_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permissions insuffisantes', 'adm-hb-sports'));
        }
        
        $competition_id = intval($_POST['competition_id']);
        $playoff_type = sanitize_text_field($_POST['playoff_type']);
        $qualified_teams = $_POST['qualified_teams'];
        $repechage_enabled = $_POST['repechage_enabled'] === 'true';
        $repechage_options = $_POST['repechage_options'];
        
        update_post_meta($competition_id, '_competition_playoff_stage', $playoff_type);
        update_post_meta($competition_id, '_competition_qualified_teams', $qualified_teams);
        update_post_meta($competition_id, '_competition_repechage_enabled', $repechage_enabled ? '1' : '0');
        update_post_meta($competition_id, '_competition_repechage_options', $repechage_options);
        
        wp_send_json_success(array(
            'message' => __('Phase finale sauvegardée avec succès', 'adm-hb-sports')
        ));
    }
    
    /**
     * Générer les matches
     */
    public function generate_matches() {
        check_ajax_referer('generate_matches_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permissions insuffisantes', 'adm-hb-sports'));
        }
        
        $competition_id = intval($_POST['competition_id']);
        $generate_groups = $_POST['generate_groups'] === 'true';
        $generate_playoffs = $_POST['generate_playoffs'] === 'true';
        $generate_repechage = $_POST['generate_repechage'] === 'true';
        $home_away = $_POST['home_away'] === 'true';
        
        $results = array();
        
        if ($generate_groups) {
            $results['groups'] = $this->generate_group_matches($competition_id, $home_away);
        }
        
        if ($generate_playoffs) {
            $results['playoffs'] = $this->generate_playoff_matches($competition_id);
        }
        
        if ($generate_repechage) {
            $results['repechage'] = $this->generate_repechage_matches($competition_id);
        }
        
        wp_send_json_success($results);
    }
    
    /**
     * Générer les matches de groupe
     */
    private function generate_group_matches($competition_id, $home_away = false) {
        $groups = get_post_meta($competition_id, '_competition_groups', true);
        $matches_created = 0;
        
        foreach ($groups as $group_index => $group) {
            $teams = $group['teams'];
            $num_teams = count($teams);
            
            // Générer toutes les combinaisons possibles
            for ($i = 0; $i < $num_teams; $i++) {
                for ($j = $i + 1; $j < $num_teams; $j++) {
                    $home_team = $teams[$i];
                    $away_team = $teams[$j];
                    
                    // Créer le match aller
                    $match_id = wp_insert_post(array(
                        'post_title' => sprintf(
                            __('Match Groupe %s: %s vs %s', 'adm-hb-sports'),
                            chr(65 + $group_index),
                            get_the_title($home_team),
                            get_the_title($away_team)
                        ),
                        'post_type' => 'match',
                        'post_status' => 'publish'
                    ));
                    
                    if ($match_id && !is_wp_error($match_id)) {
                        update_post_meta($match_id, '_match_competition', $competition_id);
                        update_post_meta($match_id, '_match_home_team', $home_team);
                        update_post_meta($match_id, '_match_away_team', $away_team);
                        update_post_meta($match_id, '_match_stage', 'group');
                        update_post_meta($match_id, '_match_group', $group_index);
                        update_post_meta($match_id, '_match_type', 'home_away');
                        update_post_meta($match_id, '_match_leg', 'first');
                        
                        $matches_created++;
                    }
                    
                    // Créer le match retour si demandé
                    if ($home_away) {
                        $match_id = wp_insert_post(array(
                            'post_title' => sprintf(
                                __('Match Groupe %s: %s vs %s (Retour)', 'adm-hb-sports'),
                                chr(65 + $group_index),
                                get_the_title($away_team),
                                get_the_title($home_team)
                            ),
                            'post_type' => 'match',
                            'post_status' => 'publish'
                        ));
                        
                        if ($match_id && !is_wp_error($match_id)) {
                            update_post_meta($match_id, '_match_competition', $competition_id);
                            update_post_meta($match_id, '_match_home_team', $away_team);
                            update_post_meta($match_id, '_match_away_team', $home_team);
                            update_post_meta($match_id, '_match_stage', 'group');
                            update_post_meta($match_id, '_match_group', $group_index);
                            update_post_meta($match_id, '_match_type', 'home_away');
                            update_post_meta($match_id, '_match_leg', 'second');
                            
                            $matches_created++;
                        }
                    }
                }
            }
        }
        
        return array(
            'matches_created' => $matches_created,
            'message' => sprintf(__('%d matches de groupe créés', 'adm-hb-sports'), $matches_created)
        );
    }
    
    /**
     * Générer les matches de phase finale
     */
    private function generate_playoff_matches($competition_id) {
        $playoff_stage = get_post_meta($competition_id, '_competition_playoff_stage', true);
        $groups = get_post_meta($competition_id, '_competition_groups', true);
        $matches_created = 0;
        
        if ($playoff_stage === 'none') {
            return array('matches_created' => 0, 'message' => __('Aucune phase finale configurée', 'adm-hb-sports'));
        }
        
        // Collecter les équipes qualifiées
        $qualified_teams = array();
        foreach ($groups as $group_index => $group) {
            $qualified_count = isset($group['qualified']) ? $group['qualified'] : 2;
            $group_teams = array_slice($group['teams'], 0, $qualified_count);
            $qualified_teams = array_merge($qualified_teams, $group_teams);
        }
        
        // Générer les matches selon le type de phase finale
        switch ($playoff_stage) {
            case 'quarter':
                $matches_created = $this->generate_quarter_finals($competition_id, $qualified_teams);
                break;
            case 'semi':
                $matches_created = $this->generate_semi_finals($competition_id, $qualified_teams);
                break;
            case 'final':
                $matches_created = $this->generate_final($competition_id, $qualified_teams);
                break;
        }
        
        return array(
            'matches_created' => $matches_created,
            'message' => sprintf(__('%d matches de phase finale créés', 'adm-hb-sports'), $matches_created)
        );
    }
    
    /**
     * Générer les quarts de finale
     */
    private function generate_quarter_finals($competition_id, $teams) {
        $matches_created = 0;
        $num_teams = count($teams);
        
        for ($i = 0; $i < $num_teams; $i += 2) {
            if ($i + 1 < $num_teams) {
                $match_id = wp_insert_post(array(
                    'post_title' => sprintf(
                        __('Quart de finale %d: %s vs %s', 'adm-hb-sports'),
                        ($i / 2) + 1,
                        get_the_title($teams[$i]),
                        get_the_title($teams[$i + 1])
                    ),
                    'post_type' => 'match',
                    'post_status' => 'publish'
                ));
                
                if ($match_id && !is_wp_error($match_id)) {
                    update_post_meta($match_id, '_match_competition', $competition_id);
                    update_post_meta($match_id, '_match_home_team', $teams[$i]);
                    update_post_meta($match_id, '_match_away_team', $teams[$i + 1]);
                    update_post_meta($match_id, '_match_stage', 'quarter_final');
                    update_post_meta($match_id, '_match_type', 'knockout');
                    
                    $matches_created++;
                }
            }
        }
        
        return $matches_created;
    }
    
    /**
     * Générer les demi-finales
     */
    private function generate_semi_finals($competition_id, $teams) {
        $matches_created = 0;
        $num_teams = count($teams);
        
        for ($i = 0; $i < $num_teams; $i += 2) {
            if ($i + 1 < $num_teams) {
                $match_id = wp_insert_post(array(
                    'post_title' => sprintf(
                        __('Demi-finale %d: %s vs %s', 'adm-hb-sports'),
                        ($i / 2) + 1,
                        get_the_title($teams[$i]),
                        get_the_title($teams[$i + 1])
                    ),
                    'post_type' => 'match',
                    'post_status' => 'publish'
                ));
                
                if ($match_id && !is_wp_error($match_id)) {
                    update_post_meta($match_id, '_match_competition', $competition_id);
                    update_post_meta($match_id, '_match_home_team', $teams[$i]);
                    update_post_meta($match_id, '_match_away_team', $teams[$i + 1]);
                    update_post_meta($match_id, '_match_stage', 'semi_final');
                    update_post_meta($match_id, '_match_type', 'knockout');
                    
                    $matches_created++;
                }
            }
        }
        
        return $matches_created;
    }
    
    /**
     * Générer la finale
     */
    private function generate_final($competition_id, $teams) {
        if (count($teams) < 2) {
            return 0;
        }
        
        $match_id = wp_insert_post(array(
            'post_title' => sprintf(
                __('Finale: %s vs %s', 'adm-hb-sports'),
                get_the_title($teams[0]),
                get_the_title($teams[1])
            ),
            'post_type' => 'match',
            'post_status' => 'publish'
        ));
        
        if ($match_id && !is_wp_error($match_id)) {
            update_post_meta($match_id, '_match_competition', $competition_id);
            update_post_meta($match_id, '_match_home_team', $teams[0]);
            update_post_meta($match_id, '_match_away_team', $teams[1]);
            update_post_meta($match_id, '_match_stage', 'final');
            update_post_meta($match_id, '_match_type', 'knockout');
            
            return 1;
        }
        
        return 0;
    }
    
    /**
     * Générer les matches de repêchage
     */
    private function generate_repechage_matches($competition_id) {
        $repechage_enabled = get_post_meta($competition_id, '_competition_repechage_enabled', true);
        $repechage_options = get_post_meta($competition_id, '_competition_repechage_options', true);
        
        if (!$repechage_enabled) {
            return array('matches_created' => 0, 'message' => __('Repêchage non activé', 'adm-hb-sports'));
        }
        
        $matches_created = 0;
        $messages = array();
        
        // Générer les matches pour les places 5-8
        if (isset($repechage_options['places_5_8']) && $repechage_options['places_5_8']) {
            $matches_5_8 = $this->generate_places_5_8_matches($competition_id);
            $matches_created += $matches_5_8['matches_created'];
            $messages[] = $matches_5_8['message'];
        }
        
        // Générer le match pour la 3ème place
        if (isset($repechage_options['places_3_4']) && $repechage_options['places_3_4']) {
            $match_3_4 = $this->generate_place_3_4_match($competition_id);
            $matches_created += $match_3_4['matches_created'];
            $messages[] = $match_3_4['message'];
        }
        
        // Générer les matches de consolation
        if (isset($repechage_options['consolation']) && $repechage_options['consolation']) {
            $matches_consolation = $this->generate_consolation_matches($competition_id);
            $matches_created += $matches_consolation['matches_created'];
            $messages[] = $matches_consolation['message'];
        }
        
        return array(
            'matches_created' => $matches_created,
            'message' => implode(', ', $messages)
        );
    }
    
    /**
     * Générer les matches pour les places 5-8
     */
    private function generate_places_5_8_matches($competition_id) {
        $matches_created = 0;
        
        // Simuler les équipes éliminées en quarts de finale (places 5-8)
        $eliminated_teams = $this->get_eliminated_teams_from_quarters($competition_id);
        
        if (count($eliminated_teams) >= 4) {
            // Match pour la 5ème place
            $match_id = wp_insert_post(array(
                'post_title' => sprintf(
                    __('Match pour la 5ème place: %s vs %s', 'adm-hb-sports'),
                    get_the_title($eliminated_teams[0]),
                    get_the_title($eliminated_teams[1])
                ),
                'post_type' => 'match',
                'post_status' => 'publish'
            ));
            
            if ($match_id && !is_wp_error($match_id)) {
                update_post_meta($match_id, '_match_competition', $competition_id);
                update_post_meta($match_id, '_match_home_team', $eliminated_teams[0]);
                update_post_meta($match_id, '_match_away_team', $eliminated_teams[1]);
                update_post_meta($match_id, '_match_stage', 'repechage');
                update_post_meta($match_id, '_match_type', 'classification');
                update_post_meta($match_id, '_match_classification', '5th_place');
                
                $matches_created++;
            }
            
            // Match pour la 7ème place
            $match_id = wp_insert_post(array(
                'post_title' => sprintf(
                    __('Match pour la 7ème place: %s vs %s', 'adm-hb-sports'),
                    get_the_title($eliminated_teams[2]),
                    get_the_title($eliminated_teams[3])
                ),
                'post_type' => 'match',
                'post_status' => 'publish'
            ));
            
            if ($match_id && !is_wp_error($match_id)) {
                update_post_meta($match_id, '_match_competition', $competition_id);
                update_post_meta($match_id, '_match_home_team', $eliminated_teams[2]);
                update_post_meta($match_id, '_match_away_team', $eliminated_teams[3]);
                update_post_meta($match_id, '_match_stage', 'repechage');
                update_post_meta($match_id, '_match_type', 'classification');
                update_post_meta($match_id, '_match_classification', '7th_place');
                
                $matches_created++;
            }
        }
        
        return array(
            'matches_created' => $matches_created,
            'message' => sprintf(__('%d matches pour les places 5-8 créés', 'adm-hb-sports'), $matches_created)
        );
    }
    
    /**
     * Générer le match pour la 3ème place
     */
    private function generate_place_3_4_match($competition_id) {
        // Simuler les équipes éliminées en demi-finales (places 3-4)
        $eliminated_teams = $this->get_eliminated_teams_from_semis($competition_id);
        
        if (count($eliminated_teams) >= 2) {
            $match_id = wp_insert_post(array(
                'post_title' => sprintf(
                    __('Petite finale (3ème place): %s vs %s', 'adm-hb-sports'),
                    get_the_title($eliminated_teams[0]),
                    get_the_title($eliminated_teams[1])
                ),
                'post_type' => 'match',
                'post_status' => 'publish'
            ));
            
            if ($match_id && !is_wp_error($match_id)) {
                update_post_meta($match_id, '_match_competition', $competition_id);
                update_post_meta($match_id, '_match_home_team', $eliminated_teams[0]);
                update_post_meta($match_id, '_match_away_team', $eliminated_teams[1]);
                update_post_meta($match_id, '_match_stage', 'repechage');
                update_post_meta($match_id, '_match_type', 'classification');
                update_post_meta($match_id, '_match_classification', '3rd_place');
                
                return array(
                    'matches_created' => 1,
                    'message' => __('Match pour la 3ème place créé', 'adm-hb-sports')
                );
            }
        }
        
        return array(
            'matches_created' => 0,
            'message' => __('Aucun match pour la 3ème place créé', 'adm-hb-sports')
        );
    }
    
    /**
     * Générer les matches de consolation
     */
    private function generate_consolation_matches($competition_id) {
        $matches_created = 0;
        
        // Récupérer toutes les équipes de la compétition
        $teams = get_posts(array(
            'post_type' => 'team',
            'numberposts' => -1,
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => '_team_competition',
                    'value' => $competition_id
                )
            )
        ));
        
        $team_ids = wp_list_pluck($teams, 'ID');
        
        // Créer des matches de consolation entre toutes les équipes
        for ($i = 0; $i < count($team_ids); $i += 2) {
            if ($i + 1 < count($team_ids)) {
                $match_id = wp_insert_post(array(
                    'post_title' => sprintf(
                        __('Match de consolation %d: %s vs %s', 'adm-hb-sports'),
                        ($i / 2) + 1,
                        get_the_title($team_ids[$i]),
                        get_the_title($team_ids[$i + 1])
                    ),
                    'post_type' => 'match',
                    'post_status' => 'publish'
                ));
                
                if ($match_id && !is_wp_error($match_id)) {
                    update_post_meta($match_id, '_match_competition', $competition_id);
                    update_post_meta($match_id, '_match_home_team', $team_ids[$i]);
                    update_post_meta($match_id, '_match_away_team', $team_ids[$i + 1]);
                    update_post_meta($match_id, '_match_stage', 'repechage');
                    update_post_meta($match_id, '_match_type', 'consolation');
                    
                    $matches_created++;
                }
            }
        }
        
        return array(
            'matches_created' => $matches_created,
            'message' => sprintf(__('%d matches de consolation créés', 'adm-hb-sports'), $matches_created)
        );
    }
    
    /**
     * Obtenir les équipes éliminées en quarts de finale
     */
    private function get_eliminated_teams_from_quarters($competition_id) {
        // Simuler les équipes éliminées (en réalité, cela dépendrait des résultats)
        $teams = get_posts(array(
            'post_type' => 'team',
            'numberposts' => 4,
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => '_team_competition',
                    'value' => $competition_id
                )
            )
        ));
        
        return wp_list_pluck($teams, 'ID');
    }
    
    /**
     * Obtenir les équipes éliminées en demi-finales
     */
    private function get_eliminated_teams_from_semis($competition_id) {
        // Simuler les équipes éliminées (en réalité, cela dépendrait des résultats)
        $teams = get_posts(array(
            'post_type' => 'team',
            'numberposts' => 2,
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => '_team_competition',
                    'value' => $competition_id
                )
            )
        ));
        
        return wp_list_pluck($teams, 'ID');
    }
    
    /**
     * Récupérer les équipes d'une compétition
     */
    public function get_competition_teams() {
        check_ajax_referer('competition_groups_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permissions insuffisantes', 'adm-hb-sports'));
        }
        
        $competition_id = intval($_POST['competition_id']);
        
        $teams = get_posts(array(
            'post_type' => 'team',
            'numberposts' => -1,
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => '_team_competition',
                    'value' => $competition_id
                )
            )
        ));
        
        $teams_data = array();
        foreach ($teams as $team) {
            $teams_data[] = array(
                'id' => $team->ID,
                'name' => $team->post_title
            );
        }
        
        wp_send_json_success(array(
            'teams' => $teams_data
        ));
    }
    
    /**
     * Charger les scripts admin
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook === 'competition_page_competition-groups') {
            wp_enqueue_script(
                'competition-pages-admin',
                ADM_HB_SPORTS_PLUGIN_URL . 'assets/js/competition-pages.js',
                array('jquery'),
                ADM_HB_SPORTS_VERSION,
                true
            );
            
            wp_localize_script('competition-pages-admin', 'competitionPagesAjax', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('competition_groups_nonce'),
                'playoffs_nonce' => wp_create_nonce('competition_playoffs_nonce'),
                'matches_nonce' => wp_create_nonce('generate_matches_nonce'),
                'strings' => array(
                    'saving' => __('Sauvegarde...', 'adm-hb-sports'),
                    'saved' => __('Sauvegardé !', 'adm-hb-sports'),
                    'error' => __('Erreur lors de la sauvegarde', 'adm-hb-sports'),
                    'generating' => __('Génération en cours...', 'adm-hb-sports'),
                    'generated' => __('Matches générés !', 'adm-hb-sports')
                )
            ));
            
            wp_enqueue_style(
                'competition-pages-admin',
                ADM_HB_SPORTS_PLUGIN_URL . 'assets/css/competition-pages.css',
                array(),
                ADM_HB_SPORTS_VERSION
            );
        }
    }
}

new AdmHBSports_Competition_Pages(); 