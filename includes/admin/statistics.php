<?php
/**
 * Système de Statistiques Avancées
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Statistics {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_statistics_menu'));
        add_action('wp_ajax_get_competition_statistics', array($this, 'ajax_get_competition_statistics'));
        add_action('wp_ajax_get_team_statistics', array($this, 'ajax_get_team_statistics'));
        add_action('wp_ajax_get_player_statistics', array($this, 'ajax_get_player_statistics'));
        add_action('wp_ajax_export_statistics', array($this, 'ajax_export_statistics'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_statistics_scripts'));
    }
    
    /**
     * Ajouter le menu des statistiques
     */
    public function add_statistics_menu() {
        add_submenu_page(
            'adm-hb-sports',
            __('Statistiques Avancées', 'adm-hb-sports'),
            __('Statistiques', 'adm-hb-sports'),
            'manage_options',
            'adm-hb-sports-statistics',
            array($this, 'render_statistics_page')
        );
    }
    
    /**
     * Charger les scripts pour les statistiques
     */
    public function enqueue_statistics_scripts($hook) {
        if ($hook !== 'adm-hb-sports_page_adm-hb-sports-statistics') {
            return;
        }
        
        // Chart.js pour les graphiques
        wp_enqueue_script(
            'chartjs',
            'https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js',
            array(),
            '3.9.1',
            true
        );
        
        // Scripts personnalisés
        wp_enqueue_script(
            'adm-hb-sports-statistics',
            ADM_HB_SPORTS_URL . 'assets/js/statistics.js',
            array('jquery', 'chartjs'),
            ADM_HB_SPORTS_VERSION,
            true
        );
        
        wp_localize_script('adm-hb-sports-statistics', 'admHBSportsStats', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('statistics_nonce'),
            'strings' => array(
                'loading' => __('Chargement...', 'adm-hb-sports'),
                'no_data' => __('Aucune donnée disponible', 'adm-hb-sports'),
                'export_success' => __('Export réussi', 'adm-hb-sports'),
                'export_error' => __('Erreur lors de l\'export', 'adm-hb-sports')
            )
        ));
        
        // Styles
        wp_enqueue_style(
            'adm-hb-sports-statistics',
            ADM_HB_SPORTS_URL . 'assets/css/statistics.css',
            array(),
            ADM_HB_SPORTS_VERSION
        );
    }
    
    /**
     * Rendre la page des statistiques
     */
    public function render_statistics_page() {
        $competitions = get_posts(array(
            'post_type' => 'competition',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        ?>
        <div class="wrap">
            <h1><?php _e('Statistiques Avancées', 'adm-hb-sports'); ?></h1>
            
            <div class="statistics-container">
                <!-- Sélecteur de compétition -->
                <div class="competition-selector">
                    <label for="competition-select"><?php _e('Sélectionner une compétition :', 'adm-hb-sports'); ?></label>
                    <select id="competition-select">
                        <option value=""><?php _e('Choisir une compétition', 'adm-hb-sports'); ?></option>
                        <?php foreach ($competitions as $competition): ?>
                            <option value="<?php echo $competition->ID; ?>">
                                <?php echo esc_html($competition->post_title); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Onglets des statistiques -->
                <div class="statistics-tabs">
                    <button class="tab-button active" data-tab="standings">
                        <?php _e('Classements', 'adm-hb-sports'); ?>
                    </button>
                    <button class="tab-button" data-tab="teams">
                        <?php _e('Équipes', 'adm-hb-sports'); ?>
                    </button>
                    <button class="tab-button" data-tab="players">
                        <?php _e('Joueurs', 'adm-hb-sports'); ?>
                    </button>
                    <button class="tab-button" data-tab="matches">
                        <?php _e('Matchs', 'adm-hb-sports'); ?>
                    </button>
                    <button class="tab-button" data-tab="analytics">
                        <?php _e('Analytics', 'adm-hb-sports'); ?>
                    </button>
                </div>
                
                <!-- Contenu des onglets -->
                <div class="tab-content active" id="standings-tab">
                    <div class="statistics-header">
                        <h2><?php _e('Classements', 'adm-hb-sports'); ?></h2>
                        <div class="statistics-actions">
                            <button class="button button-secondary" id="refresh-standings">
                                <?php _e('Actualiser', 'adm-hb-sports'); ?>
                            </button>
                            <button class="button button-primary" id="export-standings">
                                <?php _e('Exporter', 'adm-hb-sports'); ?>
                            </button>
                        </div>
                    </div>
                    
                    <div class="standings-container">
                        <div class="standings-table-wrapper">
                            <table class="standings-table">
                                <thead>
                                    <tr>
                                        <th><?php _e('Pos', 'adm-hb-sports'); ?></th>
                                        <th><?php _e('Équipe', 'adm-hb-sports'); ?></th>
                                        <th><?php _e('J', 'adm-hb-sports'); ?></th>
                                        <th><?php _e('G', 'adm-hb-sports'); ?></th>
                                        <th><?php _e('N', 'adm-hb-sports'); ?></th>
                                        <th><?php _e('P', 'adm-hb-sports'); ?></th>
                                        <th><?php _e('BP', 'adm-hb-sports'); ?></th>
                                        <th><?php _e('BC', 'adm-hb-sports'); ?></th>
                                        <th><?php _e('Diff', 'adm-hb-sports'); ?></th>
                                        <th><?php _e('Pts', 'adm-hb-sports'); ?></th>
                                    </tr>
                                </thead>
                                <tbody id="standings-tbody">
                                    <tr>
                                        <td colspan="10" class="no-data">
                                            <?php _e('Sélectionnez une compétition pour voir les classements', 'adm-hb-sports'); ?>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="standings-chart">
                            <canvas id="standings-chart"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="tab-content" id="teams-tab">
                    <div class="statistics-header">
                        <h2><?php _e('Statistiques des Équipes', 'adm-hb-sports'); ?></h2>
                        <div class="statistics-actions">
                            <button class="button button-secondary" id="refresh-teams">
                                <?php _e('Actualiser', 'adm-hb-sports'); ?>
                            </button>
                            <button class="button button-primary" id="export-teams">
                                <?php _e('Exporter', 'adm-hb-sports'); ?>
                            </button>
                        </div>
                    </div>
                    
                    <div class="teams-stats-container">
                        <div class="stats-grid">
                            <div class="stat-card">
                                <h3><?php _e('Meilleure attaque', 'adm-hb-sports'); ?></h3>
                                <div id="best-attack" class="stat-value">-</div>
                            </div>
                            <div class="stat-card">
                                <h3><?php _e('Meilleure défense', 'adm-hb-sports'); ?></h3>
                                <div id="best-defense" class="stat-value">-</div>
                            </div>
                            <div class="stat-card">
                                <h3><?php _e('Plus de victoires', 'adm-hb-sports'); ?></h3>
                                <div id="most-wins" class="stat-value">-</div>
                            </div>
                            <div class="stat-card">
                                <h3><?php _e('Plus de matchs', 'adm-hb-sports'); ?></h3>
                                <div id="most-matches" class="stat-value">-</div>
                            </div>
                        </div>
                        
                        <div class="teams-charts">
                            <div class="chart-container">
                                <h3><?php _e('Buts marqués par équipe', 'adm-hb-sports'); ?></h3>
                                <canvas id="goals-chart"></canvas>
                            </div>
                            <div class="chart-container">
                                <h3><?php _e('Buts encaissés par équipe', 'adm-hb-sports'); ?></h3>
                                <canvas id="conceded-chart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="tab-content" id="players-tab">
                    <div class="statistics-header">
                        <h2><?php _e('Statistiques des Joueurs', 'adm-hb-sports'); ?></h2>
                        <div class="statistics-actions">
                            <select id="player-stat-type">
                                <option value="goals"><?php _e('Meilleurs buteurs', 'adm-hb-sports'); ?></option>
                                <option value="assists"><?php _e('Meilleurs passeurs', 'adm-hb-sports'); ?></option>
                                <option value="cards"><?php _e('Cartons', 'adm-hb-sports'); ?></option>
                                <option value="matches"><?php _e('Matchs joués', 'adm-hb-sports'); ?></option>
                            </select>
                            <button class="button button-secondary" id="refresh-players">
                                <?php _e('Actualiser', 'adm-hb-sports'); ?>
                            </button>
                            <button class="button button-primary" id="export-players">
                                <?php _e('Exporter', 'adm-hb-sports'); ?>
                            </button>
                        </div>
                    </div>
                    
                    <div class="players-stats-container">
                        <div class="players-table-wrapper">
                            <table class="players-table">
                                <thead>
                                    <tr>
                                        <th><?php _e('Pos', 'adm-hb-sports'); ?></th>
                                        <th><?php _e('Joueur', 'adm-hb-sports'); ?></th>
                                        <th><?php _e('Équipe', 'adm-hb-sports'); ?></th>
                                        <th><?php _e('Matchs', 'adm-hb-sports'); ?></th>
                                        <th id="stat-header"><?php _e('Buts', 'adm-hb-sports'); ?></th>
                                        <th><?php _e('Moyenne', 'adm-hb-sports'); ?></th>
                                    </tr>
                                </thead>
                                <tbody id="players-tbody">
                                    <tr>
                                        <td colspan="6" class="no-data">
                                            <?php _e('Sélectionnez une compétition pour voir les statistiques', 'adm-hb-sports'); ?>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="players-chart">
                            <canvas id="players-chart"></canvas>
                        </div>
                    </div>
                </div>
                
                <div class="tab-content" id="matches-tab">
                    <div class="statistics-header">
                        <h2><?php _e('Statistiques des Matchs', 'adm-hb-sports'); ?></h2>
                        <div class="statistics-actions">
                            <button class="button button-secondary" id="refresh-matches">
                                <?php _e('Actualiser', 'adm-hb-sports'); ?>
                            </button>
                            <button class="button button-primary" id="export-matches">
                                <?php _e('Exporter', 'adm-hb-sports'); ?>
                            </button>
                        </div>
                    </div>
                    
                    <div class="matches-stats-container">
                        <div class="stats-grid">
                            <div class="stat-card">
                                <h3><?php _e('Total matchs', 'adm-hb-sports'); ?></h3>
                                <div id="total-matches" class="stat-value">-</div>
                            </div>
                            <div class="stat-card">
                                <h3><?php _e('Matchs terminés', 'adm-hb-sports'); ?></h3>
                                <div id="completed-matches" class="stat-value">-</div>
                            </div>
                            <div class="stat-card">
                                <h3><?php _e('Buts totaux', 'adm-hb-sports'); ?></h3>
                                <div id="total-goals" class="stat-value">-</div>
                            </div>
                            <div class="stat-card">
                                <h3><?php _e('Moyenne buts/match', 'adm-hb-sports'); ?></h3>
                                <div id="avg-goals" class="stat-value">-</div>
                            </div>
                        </div>
                        
                        <div class="matches-charts">
                            <div class="chart-container">
                                <h3><?php _e('Évolution des buts', 'adm-hb-sports'); ?></h3>
                                <canvas id="goals-evolution-chart"></canvas>
                            </div>
                            <div class="chart-container">
                                <h3><?php _e('Répartition des résultats', 'adm-hb-sports'); ?></h3>
                                <canvas id="results-distribution-chart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="tab-content" id="analytics-tab">
                    <div class="statistics-header">
                        <h2><?php _e('Analytics Avancées', 'adm-hb-sports'); ?></h2>
                        <div class="statistics-actions">
                            <button class="button button-secondary" id="refresh-analytics">
                                <?php _e('Actualiser', 'adm-hb-sports'); ?>
                            </button>
                            <button class="button button-primary" id="export-analytics">
                                <?php _e('Exporter', 'adm-hb-sports'); ?>
                            </button>
                        </div>
                    </div>
                    
                    <div class="analytics-container">
                        <div class="analytics-grid">
                            <div class="analytics-card">
                                <h3><?php _e('Tendances', 'adm-hb-sports'); ?></h3>
                                <div id="trends-analysis" class="analytics-content">
                                    <p><?php _e('Analyse des tendances en cours...', 'adm-hb-sports'); ?></p>
                                </div>
                            </div>
                            <div class="analytics-card">
                                <h3><?php _e('Prédictions', 'adm-hb-sports'); ?></h3>
                                <div id="predictions" class="analytics-content">
                                    <p><?php _e('Prédictions basées sur l\'historique...', 'adm-hb-sports'); ?></p>
                                </div>
                            </div>
                            <div class="analytics-card">
                                <h3><?php _e('Performances', 'adm-hb-sports'); ?></h3>
                                <div id="performance-metrics" class="analytics-content">
                                    <p><?php _e('Métriques de performance...', 'adm-hb-sports'); ?></p>
                                </div>
                            </div>
                            <div class="analytics-card">
                                <h3><?php _e('Comparaisons', 'adm-hb-sports'); ?></h3>
                                <div id="comparisons" class="analytics-content">
                                    <p><?php _e('Comparaisons entre équipes...', 'adm-hb-sports'); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="analytics-charts">
                            <div class="chart-container">
                                <h3><?php _e('Analyse temporelle', 'adm-hb-sports'); ?></h3>
                                <canvas id="temporal-analysis-chart"></canvas>
                            </div>
                            <div class="chart-container">
                                <h3><?php _e('Corrélations', 'adm-hb-sports'); ?></h3>
                                <canvas id="correlations-chart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * AJAX: Obtenir les statistiques de compétition
     */
    public function ajax_get_competition_statistics() {
        check_ajax_referer('statistics_nonce', 'nonce');
        
        $competition_id = isset($_POST['competition_id']) ? intval($_POST['competition_id']) : 0;
        
        if (!$competition_id) {
            wp_send_json_error('ID de compétition manquant');
        }
        
        $statistics = $this->calculate_competition_statistics($competition_id);
        
        wp_send_json_success($statistics);
    }
    
    /**
     * Calculer les statistiques de compétition
     */
    private function calculate_competition_statistics($competition_id) {
        // Récupérer tous les matchs de la compétition
        $matches = get_posts(array(
            'post_type' => 'match',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => array(
                array(
                    'key' => '_match_competition',
                    'value' => $competition_id,
                    'compare' => '='
                )
            )
        ));
        
        // Récupérer toutes les équipes de la compétition
        $teams = get_posts(array(
            'post_type' => 'team',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => array(
                array(
                    'key' => '_team_competitions',
                    'value' => $competition_id,
                    'compare' => 'LIKE'
                )
            )
        ));
        
        // Initialiser les statistiques des équipes avec les nouvelles métriques IHF
        $team_stats = array();
        foreach ($teams as $team) {
            $team_stats[$team->ID] = array(
                'team_id' => $team->ID,
                'team_name' => $team->post_title,
                'matches_played' => 0,
                'wins' => 0,
                'draws' => 0,
                'losses' => 0,
                'wins_overtime' => 0,
                'wins_penalties' => 0,
                'goals_for' => 0,
                'goals_against' => 0,
                'goals_first_half' => 0,
                'goals_second_half' => 0,
                'goals_overtime' => 0,
                'points' => 0,
                'yellow_cards' => 0,
                'red_cards' => 0,
                'two_minute_suspensions' => 0,
                'seven_meter_goals' => 0,
                'seven_meter_attempts' => 0,
                'goalkeeper_saves' => 0,
                'timeouts_used' => 0,
                'timeouts_first_half' => 0,
                'timeouts_second_half' => 0
            );
        }
        
        // Calculer les statistiques à partir des matchs
        foreach ($matches as $match) {
            $status = get_post_meta($match->ID, '_match_status', true);
            if ($status !== 'completed') continue;
            
            $home_team = get_post_meta($match->ID, '_match_home_team', true);
            $away_team = get_post_meta($match->ID, '_match_away_team', true);
            $home_score = intval(get_post_meta($match->ID, '_match_home_score', true));
            $away_score = intval(get_post_meta($match->ID, '_match_away_score', true));
            
            if (!isset($team_stats[$home_team]) || !isset($team_stats[$away_team])) continue;
            
            // Mettre à jour les statistiques de base
            $team_stats[$home_team]['matches_played']++;
            $team_stats[$away_team]['matches_played']++;
            
            $team_stats[$home_team]['goals_for'] += $home_score;
            $team_stats[$home_team]['goals_against'] += $away_score;
            $team_stats[$away_team]['goals_for'] += $away_score;
            $team_stats[$away_team]['goals_against'] += $home_score;
            
            // Statistiques par mi-temps
            $home_half_score = intval(get_post_meta($match->ID, '_match_home_half_score', true));
            $away_half_score = intval(get_post_meta($match->ID, '_match_away_half_score', true));
            
            $team_stats[$home_team]['goals_first_half'] += $home_half_score;
            $team_stats[$home_team]['goals_second_half'] += ($home_score - $home_half_score);
            $team_stats[$away_team]['goals_first_half'] += $away_half_score;
            $team_stats[$away_team]['goals_second_half'] += ($away_score - $away_half_score);
            
            // Statistiques des prolongations
            if ($overtime) {
                $home_overtime_goals = $home_score - $home_half_score - ($home_score - $home_half_score);
                $away_overtime_goals = $away_score - $away_half_score - ($away_score - $away_half_score);
                $team_stats[$home_team]['goals_overtime'] += $home_overtime_goals;
                $team_stats[$away_team]['goals_overtime'] += $away_overtime_goals;
            }
            
            // Statistiques des time-outs IHF
            $home_timeouts_first_half = intval(get_post_meta($match->ID, '_match_home_timeouts_first_half', true));
            $away_timeouts_first_half = intval(get_post_meta($match->ID, '_match_away_timeouts_first_half', true));
            $home_timeouts_second_half = intval(get_post_meta($match->ID, '_match_home_timeouts_second_half', true));
            $away_timeouts_second_half = intval(get_post_meta($match->ID, '_match_away_timeouts_second_half', true));
            
            $team_stats[$home_team]['timeouts_first_half'] += $home_timeouts_first_half;
            $team_stats[$home_team]['timeouts_second_half'] += $home_timeouts_second_half;
            $team_stats[$home_team]['timeouts_used'] += ($home_timeouts_first_half + $home_timeouts_second_half);
            
            $team_stats[$away_team]['timeouts_first_half'] += $away_timeouts_first_half;
            $team_stats[$away_team]['timeouts_second_half'] += $away_timeouts_second_half;
            $team_stats[$away_team]['timeouts_used'] += ($away_timeouts_first_half + $away_timeouts_second_half);
            
            // Vérifier si le match s'est terminé en prolongations ou aux tirs au but
            $overtime = get_post_meta($match->ID, '_match_overtime', true);
            $penalties = get_post_meta($match->ID, '_match_penalties', true);
            $home_penalties = intval(get_post_meta($match->ID, '_match_home_penalties', true));
            $away_penalties = intval(get_post_meta($match->ID, '_match_away_penalties', true));
            
            // Déterminer le vainqueur selon les règles IHF
            $home_winner = false;
            $away_winner = false;
            $is_draw = false;
            
            if ($penalties && $home_penalties > 0 && $away_penalties > 0) {
                // Match terminé aux tirs au but
                if ($home_penalties > $away_penalties) {
                    $home_winner = true;
                } elseif ($away_penalties > $home_penalties) {
                    $away_winner = true;
                } else {
                    $is_draw = true;
                }
            } elseif ($home_score > $away_score) {
                $home_winner = true;
            } elseif ($away_score > $home_score) {
                $away_winner = true;
            } else {
                $is_draw = true;
            }
            
            // Attribuer les points selon les règles IHF
            if ($home_winner) {
                $team_stats[$home_team]['wins']++;
                $team_stats[$away_team]['losses']++;
                $team_stats[$home_team]['points'] += 2; // 2 points pour victoire au handball
                
                // Compter les types de victoires
                if ($penalties && $home_penalties > 0) {
                    $team_stats[$home_team]['wins_penalties']++;
                } elseif ($overtime) {
                    $team_stats[$home_team]['wins_overtime']++;
                }
            } elseif ($away_winner) {
                $team_stats[$away_team]['wins']++;
                $team_stats[$home_team]['losses']++;
                $team_stats[$away_team]['points'] += 2; // 2 points pour victoire au handball
                
                // Compter les types de victoires
                if ($penalties && $away_penalties > 0) {
                    $team_stats[$away_team]['wins_penalties']++;
                } elseif ($overtime) {
                    $team_stats[$away_team]['wins_overtime']++;
                }
            } else {
                $team_stats[$home_team]['draws']++;
                $team_stats[$away_team]['draws']++;
                $team_stats[$home_team]['points'] += 1; // 1 point pour nul au handball
                $team_stats[$away_team]['points'] += 1; // 1 point pour nul au handball
            }
        }
        
        // Trier par points puis par différence de buts
        uasort($team_stats, function($a, $b) {
            if ($a['points'] !== $b['points']) {
                return $b['points'] - $a['points'];
            }
            $a_diff = $a['goals_for'] - $a['goals_against'];
            $b_diff = $b['goals_for'] - $b['goals_against'];
            if ($a_diff !== $b_diff) {
                return $b_diff - $a_diff;
            }
            return $b['goals_for'] - $a['goals_for'];
        });
        
        // Ajouter la position
        $position = 1;
        foreach ($team_stats as &$team) {
            $team['position'] = $position++;
            $team['goal_difference'] = $team['goals_for'] - $team['goals_against'];
        }
        
        return array(
            'standings' => array_values($team_stats),
            'total_matches' => count($matches),
            'completed_matches' => count(array_filter($matches, function($match) {
                return get_post_meta($match->ID, '_match_status', true) === 'completed';
            })),
            'total_teams' => count($teams)
        );
    }
    
    /**
     * AJAX: Obtenir les statistiques d'équipe
     */
    public function ajax_get_team_statistics() {
        check_ajax_referer('statistics_nonce', 'nonce');
        
        $competition_id = isset($_POST['competition_id']) ? intval($_POST['competition_id']) : 0;
        
        if (!$competition_id) {
            wp_send_json_error('ID de compétition manquant');
        }
        
        $statistics = $this->calculate_team_statistics($competition_id);
        
        wp_send_json_success($statistics);
    }
    
    /**
     * Calculer les statistiques d'équipe
     */
    private function calculate_team_statistics($competition_id) {
        $competition_stats = $this->calculate_competition_statistics($competition_id);
        $standings = $competition_stats['standings'];
        
        if (empty($standings)) {
            return array();
        }
        
        // Trouver les meilleures équipes
        $best_attack = $standings[0];
        $best_defense = $standings[0];
        $most_wins = $standings[0];
        $most_matches = $standings[0];
        
        foreach ($standings as $team) {
            if ($team['goals_for'] > $best_attack['goals_for']) {
                $best_attack = $team;
            }
            if ($team['goals_against'] < $best_defense['goals_against']) {
                $best_defense = $team;
            }
            if ($team['wins'] > $most_wins['wins']) {
                $most_wins = $team;
            }
            if ($team['matches_played'] > $most_matches['matches_played']) {
                $most_matches = $team;
            }
        }
        
        return array(
            'best_attack' => $best_attack,
            'best_defense' => $best_defense,
            'most_wins' => $most_wins,
            'most_matches' => $most_matches,
            'teams_data' => $standings
        );
    }
    
    /**
     * AJAX: Obtenir les statistiques de joueur
     */
    public function ajax_get_player_statistics() {
        check_ajax_referer('statistics_nonce', 'nonce');
        
        $competition_id = isset($_POST['competition_id']) ? intval($_POST['competition_id']) : 0;
        $stat_type = isset($_POST['stat_type']) ? sanitize_text_field($_POST['stat_type']) : 'goals';
        
        if (!$competition_id) {
            wp_send_json_error('ID de compétition manquant');
        }
        
        $statistics = $this->calculate_player_statistics($competition_id, $stat_type);
        
        wp_send_json_success($statistics);
    }
    
    /**
     * Calculer les statistiques de joueur
     */
    private function calculate_player_statistics($competition_id, $stat_type) {
        // Récupérer tous les joueurs de la compétition
        $players = get_posts(array(
            'post_type' => 'player',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => array(
                array(
                    'key' => '_player_competitions',
                    'value' => $competition_id,
                    'compare' => 'LIKE'
                )
            )
        ));
        
        $player_stats = array();
        
        foreach ($players as $player) {
            $team_id = get_post_meta($player->ID, '_player_team', true);
            $team = get_post($team_id);
            
            // Récupérer les statistiques du joueur (à implémenter selon vos besoins)
            $goals = intval(get_post_meta($player->ID, '_player_goals_' . $competition_id, true));
            $assists = intval(get_post_meta($player->ID, '_player_assists_' . $competition_id, true));
            $matches = intval(get_post_meta($player->ID, '_player_matches_' . $competition_id, true));
            $yellow_cards = intval(get_post_meta($player->ID, '_player_yellow_cards_' . $competition_id, true));
            $red_cards = intval(get_post_meta($player->ID, '_player_red_cards_' . $competition_id, true));
            
            $stat_value = 0;
            switch ($stat_type) {
                case 'goals':
                    $stat_value = $goals;
                    break;
                case 'assists':
                    $stat_value = $assists;
                    break;
                case 'cards':
                    $stat_value = $yellow_cards + $red_cards;
                    break;
                case 'matches':
                    $stat_value = $matches;
                    break;
            }
            
            if ($stat_value > 0) {
                $player_stats[] = array(
                    'player_id' => $player->ID,
                    'player_name' => $player->post_title,
                    'team_name' => $team ? $team->post_title : '',
                    'matches' => $matches,
                    'goals' => $goals,
                    'assists' => $assists,
                    'yellow_cards' => $yellow_cards,
                    'red_cards' => $red_cards,
                    'stat_value' => $stat_value,
                    'average' => $matches > 0 ? round($stat_value / $matches, 2) : 0
                );
            }
        }
        
        // Trier par valeur statistique
        usort($player_stats, function($a, $b) {
            return $b['stat_value'] - $a['stat_value'];
        });
        
        // Ajouter la position
        foreach ($player_stats as $index => &$player) {
            $player['position'] = $index + 1;
        }
        
        return array(
            'players' => $player_stats,
            'stat_type' => $stat_type
        );
    }
    
    /**
     * AJAX: Exporter les statistiques
     */
    public function ajax_export_statistics() {
        check_ajax_referer('statistics_nonce', 'nonce');
        
        $competition_id = isset($_POST['competition_id']) ? intval($_POST['competition_id']) : 0;
        $export_type = isset($_POST['export_type']) ? sanitize_text_field($_POST['export_type']) : 'standings';
        $format = isset($_POST['format']) ? sanitize_text_field($_POST['format']) : 'csv';
        
        if (!$competition_id) {
            wp_send_json_error('ID de compétition manquant');
        }
        
        $data = array();
        switch ($export_type) {
            case 'standings':
                $data = $this->calculate_competition_statistics($competition_id);
                break;
            case 'teams':
                $data = $this->calculate_team_statistics($competition_id);
                break;
            case 'players':
                $data = $this->calculate_player_statistics($competition_id, 'goals');
                break;
        }
        
        $filename = 'statistics_' . $export_type . '_' . date('Y-m-d_H-i-s');
        
        if ($format === 'csv') {
            $this->export_csv($data, $filename);
        } else {
            $this->export_excel($data, $filename);
        }
    }
    
    /**
     * Exporter en CSV
     */
    private function export_csv($data, $filename) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // En-têtes selon le type de données
        if (isset($data['standings'])) {
            fputcsv($output, array('Position', 'Équipe', 'Matchs', 'Victoires', 'Nuls', 'Défaites', 'Buts pour', 'Buts contre', 'Différence', 'Points'));
            foreach ($data['standings'] as $team) {
                fputcsv($output, array(
                    $team['position'],
                    $team['team_name'],
                    $team['matches_played'],
                    $team['wins'],
                    $team['draws'],
                    $team['losses'],
                    $team['goals_for'],
                    $team['goals_against'],
                    $team['goal_difference'],
                    $team['points']
                ));
            }
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Exporter en Excel (simulation)
     */
    private function export_excel($data, $filename) {
        // Pour une vraie exportation Excel, utiliser une bibliothèque comme PHPSpreadsheet
        wp_send_json_success(array('message' => 'Export Excel à implémenter'));
    }
} 