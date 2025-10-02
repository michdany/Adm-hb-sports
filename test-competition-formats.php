<?php
/**
 * Test des formats de compétition avancés
 * 
 * Ce fichier teste les nouvelles fonctionnalités IHF :
 * - Formats de compétition (championnat, coupe, mixte)
 * - Gestion des groupes
 * - Phases finales (playoffs)
 * - Matches aller-retour
 * - Génération automatique de matches
 */

// Empêcher l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Competition_Formats_Test {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_test_menu'));
        add_action('wp_ajax_test_competition_formats', array($this, 'run_tests'));
    }
    
    /**
     * Ajouter le menu de test
     */
    public function add_test_menu() {
        add_submenu_page(
            'edit.php?post_type=competition',
            __('Test Formats Compétition', 'adm-hb-sports'),
            __('Test Formats', 'adm-hb-sports'),
            'manage_options',
            'test-competition-formats',
            array($this, 'render_test_page')
        );
    }
    
    /**
     * Rendu de la page de test
     */
    public function render_test_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Test des formats de compétition avancés', 'adm-hb-sports'); ?></h1>
            
            <div class="test-section">
                <h2><?php _e('1. Test des champs IHF', 'adm-hb-sports'); ?></h2>
                <button type="button" id="test-ihf-fields" class="button button-primary">
                    <?php _e('Tester les champs IHF', 'adm-hb-sports'); ?>
                </button>
                <div id="test-ihf-results" class="test-results"></div>
            </div>
            
            <div class="test-section">
                <h2><?php _e('2. Test de création de compétition', 'adm-hb-sports'); ?></h2>
                <button type="button" id="test-competition-creation" class="button button-primary">
                    <?php _e('Créer une compétition test', 'adm-hb-sports'); ?>
                </button>
                <div id="test-competition-results" class="test-results"></div>
            </div>
            
            <div class="test-section">
                <h2><?php _e('3. Test de gestion des groupes', 'adm-hb-sports'); ?></h2>
                <button type="button" id="test-groups-management" class="button button-primary">
                    <?php _e('Tester la gestion des groupes', 'adm-hb-sports'); ?>
                </button>
                <div id="test-groups-results" class="test-results"></div>
            </div>
            
            <div class="test-section">
                <h2><?php _e('4. Test de génération de matches', 'adm-hb-sports'); ?></h2>
                <button type="button" id="test-match-generation" class="button button-primary">
                    <?php _e('Tester la génération de matches', 'adm-hb-sports'); ?>
                </button>
                <div id="test-match-results" class="test-results"></div>
            </div>
            
            <div class="test-section">
                <h2><?php _e('5. Test complet', 'adm-hb-sports'); ?></h2>
                <button type="button" id="test-complete" class="button button-secondary">
                    <?php _e('Lancer tous les tests', 'adm-hb-sports'); ?>
                </button>
                <div id="test-complete-results" class="test-results"></div>
            </div>
        </div>
        
        <style>
        .test-section {
            margin: 20px 0;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .test-results {
            margin-top: 15px;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 4px;
            display: none;
        }
        
        .test-results.show {
            display: block;
        }
        
        .test-success {
            color: #46b450;
            font-weight: bold;
        }
        
        .test-error {
            color: #dc3232;
            font-weight: bold;
        }
        
        .test-info {
            color: #0073aa;
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            
            // Test des champs IHF
            $('#test-ihf-fields').on('click', function() {
                var button = $(this);
                var results = $('#test-ihf-results');
                
                button.prop('disabled', true).text('Test en cours...');
                results.removeClass('show');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'test_competition_formats',
                        test: 'ihf_fields',
                        nonce: '<?php echo wp_create_nonce("test_competition_formats"); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            results.html('<div class="test-success">' + response.data.message + '</div>');
                        } else {
                            results.html('<div class="test-error">' + response.data.message + '</div>');
                        }
                        results.addClass('show');
                    },
                    error: function() {
                        results.html('<div class="test-error">Erreur lors du test</div>');
                        results.addClass('show');
                    },
                    complete: function() {
                        button.prop('disabled', false).text('Tester les champs IHF');
                    }
                });
            });
            
            // Test de création de compétition
            $('#test-competition-creation').on('click', function() {
                var button = $(this);
                var results = $('#test-competition-results');
                
                button.prop('disabled', true).text('Création en cours...');
                results.removeClass('show');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'test_competition_formats',
                        test: 'competition_creation',
                        nonce: '<?php echo wp_create_nonce("test_competition_formats"); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            results.html('<div class="test-success">' + response.data.message + '</div>');
                        } else {
                            results.html('<div class="test-error">' + response.data.message + '</div>');
                        }
                        results.addClass('show');
                    },
                    error: function() {
                        results.html('<div class="test-error">Erreur lors de la création</div>');
                        results.addClass('show');
                    },
                    complete: function() {
                        button.prop('disabled', false).text('Créer une compétition test');
                    }
                });
            });
            
            // Test de gestion des groupes
            $('#test-groups-management').on('click', function() {
                var button = $(this);
                var results = $('#test-groups-results');
                
                button.prop('disabled', true).text('Test en cours...');
                results.removeClass('show');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'test_competition_formats',
                        test: 'groups_management',
                        nonce: '<?php echo wp_create_nonce("test_competition_formats"); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            results.html('<div class="test-success">' + response.data.message + '</div>');
                        } else {
                            results.html('<div class="test-error">' + response.data.message + '</div>');
                        }
                        results.addClass('show');
                    },
                    error: function() {
                        results.html('<div class="test-error">Erreur lors du test</div>');
                        results.addClass('show');
                    },
                    complete: function() {
                        button.prop('disabled', false).text('Tester la gestion des groupes');
                    }
                });
            });
            
            // Test de génération de matches
            $('#test-match-generation').on('click', function() {
                var button = $(this);
                var results = $('#test-match-results');
                
                button.prop('disabled', true).text('Génération en cours...');
                results.removeClass('show');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'test_competition_formats',
                        test: 'match_generation',
                        nonce: '<?php echo wp_create_nonce("test_competition_formats"); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            results.html('<div class="test-success">' + response.data.message + '</div>');
                        } else {
                            results.html('<div class="test-error">' + response.data.message + '</div>');
                        }
                        results.addClass('show');
                    },
                    error: function() {
                        results.html('<div class="test-error">Erreur lors de la génération</div>');
                        results.addClass('show');
                    },
                    complete: function() {
                        button.prop('disabled', false).text('Tester la génération de matches');
                    }
                });
            });
            
            // Test complet
            $('#test-complete').on('click', function() {
                var button = $(this);
                var results = $('#test-complete-results');
                
                button.prop('disabled', true).text('Tests en cours...');
                results.removeClass('show');
                
                var tests = ['ihf_fields', 'competition_creation', 'groups_management', 'match_generation'];
                var currentTest = 0;
                var resultsHtml = '';
                
                function runNextTest() {
                    if (currentTest >= tests.length) {
                        results.html('<div class="test-success">Tous les tests sont terminés !</div>');
                        results.addClass('show');
                        button.prop('disabled', false).text('Lancer tous les tests');
                        return;
                    }
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'test_competition_formats',
                            test: tests[currentTest],
                            nonce: '<?php echo wp_create_nonce("test_competition_formats"); ?>'
                        },
                        success: function(response) {
                            var testName = tests[currentTest].replace('_', ' ');
                            if (response.success) {
                                resultsHtml += '<div class="test-success">✓ ' + testName + ': ' + response.data.message + '</div>';
                            } else {
                                resultsHtml += '<div class="test-error">✗ ' + testName + ': ' + response.data.message + '</div>';
                            }
                            results.html(resultsHtml);
                            results.addClass('show');
                            currentTest++;
                            runNextTest();
                        },
                        error: function() {
                            var testName = tests[currentTest].replace('_', ' ');
                            resultsHtml += '<div class="test-error">✗ ' + testName + ': Erreur</div>';
                            results.html(resultsHtml);
                            results.addClass('show');
                            currentTest++;
                            runNextTest();
                        }
                    });
                }
                
                runNextTest();
            });
        });
        </script>
        <?php
    }
    
    /**
     * Exécuter les tests
     */
    public function run_tests() {
        check_ajax_referer('test_competition_formats', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Permissions insuffisantes', 'adm-hb-sports'));
        }
        
        $test = $_POST['test'];
        
        switch ($test) {
            case 'ihf_fields':
                $this->test_ihf_fields();
                break;
            case 'competition_creation':
                $this->test_competition_creation();
                break;
            case 'groups_management':
                $this->test_groups_management();
                break;
            case 'match_generation':
                $this->test_match_generation();
                break;
            default:
                wp_send_json_error(array('message' => 'Test inconnu'));
        }
    }
    
    /**
     * Test des champs IHF
     */
    private function test_ihf_fields() {
        $required_fields = array(
            '_competition_format',
            '_competition_group_stage',
            '_competition_playoff_stage',
            '_competition_home_away_matches',
            '_competition_overtime_enabled',
            '_competition_penalty_shootout_enabled',
            '_competition_timeouts_enabled',
            '_competition_match_duration',
            '_competition_overtime_duration',
            '_competition_max_players_per_team',
            '_competition_substitution_rules'
        );
        
        $missing_fields = array();
        
        foreach ($required_fields as $field) {
            if (!metadata_exists('post', 1, $field)) {
                $missing_fields[] = $field;
            }
        }
        
        if (empty($missing_fields)) {
            wp_send_json_success(array(
                'message' => 'Tous les champs IHF sont disponibles'
            ));
        } else {
            wp_send_json_error(array(
                'message' => 'Champs manquants : ' . implode(', ', $missing_fields)
            ));
        }
    }
    
    /**
     * Test de création de compétition
     */
    private function test_competition_creation() {
        $competition_data = array(
            'post_title' => 'Test Compétition IHF ' . date('Y-m-d H:i:s'),
            'post_type' => 'competition',
            'post_status' => 'publish'
        );
        
        $competition_id = wp_insert_post($competition_data);
        
        if ($competition_id && !is_wp_error($competition_id)) {
            // Ajouter les métadonnées IHF
            $ihf_metadata = array(
                '_competition_format' => 'mixed',
                '_competition_group_stage' => 'double',
                '_competition_playoff_stage' => 'quarter',
                '_competition_home_away_matches' => '1',
                '_competition_overtime_enabled' => '1',
                '_competition_penalty_shootout_enabled' => '1',
                '_competition_timeouts_enabled' => '1',
                '_competition_match_duration' => '60',
                '_competition_overtime_duration' => '10',
                '_competition_max_players_per_team' => '16',
                '_competition_substitution_rules' => 'ihf_standard'
            );
            
            foreach ($ihf_metadata as $key => $value) {
                update_post_meta($competition_id, $key, $value);
            }
            
            wp_send_json_success(array(
                'message' => 'Compétition créée avec succès (ID: ' . $competition_id . ')'
            ));
        } else {
            wp_send_json_error(array(
                'message' => 'Erreur lors de la création de la compétition'
            ));
        }
    }
    
    /**
     * Test de gestion des groupes
     */
    private function test_groups_management() {
        // Créer des équipes de test
        $teams = array();
        for ($i = 1; $i <= 8; $i++) {
            $team_data = array(
                'post_title' => 'Équipe Test ' . $i,
                'post_type' => 'team',
                'post_status' => 'publish'
            );
            
            $team_id = wp_insert_post($team_data);
            if ($team_id && !is_wp_error($team_id)) {
                $teams[] = $team_id;
            }
        }
        
        if (count($teams) >= 4) {
            // Créer des groupes de test
            $groups = array(
                0 => array(
                    'teams' => array_slice($teams, 0, 4),
                    'qualified' => 2
                ),
                1 => array(
                    'teams' => array_slice($teams, 4, 4),
                    'qualified' => 2
                )
            );
            
            // Sauvegarder les groupes
            $competition_id = $this->get_test_competition_id();
            if ($competition_id) {
                update_post_meta($competition_id, '_competition_groups', $groups);
                
                wp_send_json_success(array(
                    'message' => 'Groupes créés avec succès (' . count($groups) . ' groupes, ' . count($teams) . ' équipes)'
                ));
            } else {
                wp_send_json_error(array(
                    'message' => 'Aucune compétition de test trouvée'
                ));
            }
        } else {
            wp_send_json_error(array(
                'message' => 'Erreur lors de la création des équipes de test'
            ));
        }
    }
    
    /**
     * Test de génération de matches
     */
    private function test_match_generation() {
        $competition_id = $this->get_test_competition_id();
        
        if (!$competition_id) {
            wp_send_json_error(array(
                'message' => 'Aucune compétition de test trouvée'
            ));
        }
        
        $groups = get_post_meta($competition_id, '_competition_groups', true);
        
        if (empty($groups)) {
            wp_send_json_error(array(
                'message' => 'Aucun groupe trouvé pour la compétition'
            ));
        }
        
        $matches_created = 0;
        
        // Générer des matches de groupe
        foreach ($groups as $group_index => $group) {
            $teams = $group['teams'];
            $num_teams = count($teams);
            
            for ($i = 0; $i < $num_teams; $i++) {
                for ($j = $i + 1; $j < $num_teams; $j++) {
                    $match_data = array(
                        'post_title' => sprintf(
                            'Match Test Groupe %s: Équipe %d vs Équipe %d',
                            chr(65 + $group_index),
                            $i + 1,
                            $j + 1
                        ),
                        'post_type' => 'match',
                        'post_status' => 'publish'
                    );
                    
                    $match_id = wp_insert_post($match_data);
                    
                    if ($match_id && !is_wp_error($match_id)) {
                        update_post_meta($match_id, '_match_competition', $competition_id);
                        update_post_meta($match_id, '_match_home_team', $teams[$i]);
                        update_post_meta($match_id, '_match_away_team', $teams[$j]);
                        update_post_meta($match_id, '_match_stage', 'group');
                        update_post_meta($match_id, '_match_group', $group_index);
                        
                        $matches_created++;
                    }
                }
            }
        }
        
        wp_send_json_success(array(
            'message' => $matches_created . ' matches de groupe générés avec succès'
        ));
    }
    
    /**
     * Obtenir l'ID d'une compétition de test
     */
    private function get_test_competition_id() {
        $competitions = get_posts(array(
            'post_type' => 'competition',
            'numberposts' => 1,
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => '_competition_format',
                    'value' => 'mixed'
                )
            )
        ));
        
        if (!empty($competitions)) {
            return $competitions[0]->ID;
        }
        
        return false;
    }
}

new AdmHBSports_Competition_Formats_Test(); 