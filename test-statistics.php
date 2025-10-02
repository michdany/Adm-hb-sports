<?php
/**
 * Test du système de statistiques - Adm HB Sports
 * 
 * Ce fichier permet de tester le système de statistiques avancées
 * sans avoir besoin d'installer le plugin complet.
 */

// Simuler l'environnement WordPress
if (!defined('ABSPATH')) {
    define('ABSPATH', dirname(__FILE__) . '/');
}

// Simuler les fonctions WordPress
if (!function_exists('__')) {
    function __($text, $domain = 'default') {
        return $text;
    }
}

if (!function_exists('_e')) {
    function _e($text, $domain = 'default') {
        echo $text;
    }
}

if (!function_exists('esc_html')) {
    function esc_html($text) {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_attr')) {
    function esc_attr($text) {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('date_i18n')) {
    function date_i18n($format, $timestamp = null) {
        if ($timestamp === null) {
            $timestamp = time();
        }
        return date($format, $timestamp);
    }
}

// Simuler les données de test
class TestData {
    public static function get_test_competitions() {
        return array(
            array(
                'ID' => 1,
                'post_title' => 'Championnat National 2024',
                'post_type' => 'competition',
                'post_status' => 'publish'
            ),
            array(
                'ID' => 2,
                'post_title' => 'Coupe de France 2024',
                'post_type' => 'competition',
                'post_status' => 'publish'
            )
        );
    }
    
    public static function get_test_teams() {
        return array(
            array(
                'ID' => 1,
                'post_title' => 'Équipe A',
                'post_type' => 'team',
                'post_status' => 'publish'
            ),
            array(
                'ID' => 2,
                'post_title' => 'Équipe B',
                'post_type' => 'team',
                'post_status' => 'publish'
            ),
            array(
                'ID' => 3,
                'post_title' => 'Équipe C',
                'post_type' => 'team',
                'post_status' => 'publish'
            ),
            array(
                'ID' => 4,
                'post_title' => 'Équipe D',
                'post_type' => 'team',
                'post_status' => 'publish'
            )
        );
    }
    
    public static function get_test_players() {
        return array(
            array(
                'ID' => 1,
                'post_title' => 'Joueur 1',
                'post_type' => 'player',
                'post_status' => 'publish'
            ),
            array(
                'ID' => 2,
                'post_title' => 'Joueur 2',
                'post_type' => 'player',
                'post_status' => 'publish'
            ),
            array(
                'ID' => 3,
                'post_title' => 'Joueur 3',
                'post_type' => 'player',
                'post_status' => 'publish'
            ),
            array(
                'ID' => 4,
                'post_title' => 'Joueur 4',
                'post_type' => 'player',
                'post_status' => 'publish'
            ),
            array(
                'ID' => 5,
                'post_title' => 'Joueur 5',
                'post_type' => 'player',
                'post_status' => 'publish'
            )
        );
    }
    
    public static function get_test_matches() {
        return array(
            array(
                'ID' => 1,
                'post_title' => 'Équipe A vs Équipe B',
                'post_type' => 'match',
                'post_status' => 'publish',
                'meta' => array(
                    '_match_competition' => 1,
                    '_match_home_team' => 1,
                    '_match_away_team' => 2,
                    '_match_status' => 'completed',
                    '_match_home_score' => 25,
                    '_match_away_score' => 20,
                    '_match_date' => '2024-01-15',
                    '_match_time' => '20:00'
                )
            ),
            array(
                'ID' => 2,
                'post_title' => 'Équipe C vs Équipe D',
                'post_type' => 'match',
                'post_status' => 'publish',
                'meta' => array(
                    '_match_competition' => 1,
                    '_match_home_team' => 3,
                    '_match_away_team' => 4,
                    '_match_status' => 'completed',
                    '_match_home_score' => 22,
                    '_match_away_score' => 24,
                    '_match_date' => '2024-01-16',
                    '_match_time' => '20:00'
                )
            ),
            array(
                'ID' => 3,
                'post_title' => 'Équipe A vs Équipe C',
                'post_type' => 'match',
                'post_status' => 'publish',
                'meta' => array(
                    '_match_competition' => 1,
                    '_match_home_team' => 1,
                    '_match_away_team' => 3,
                    '_match_status' => 'completed',
                    '_match_home_score' => 28,
                    '_match_away_score' => 25,
                    '_match_date' => '2024-01-20',
                    '_match_time' => '20:00'
                )
            ),
            array(
                'ID' => 4,
                'post_title' => 'Équipe B vs Équipe D',
                'post_type' => 'match',
                'post_status' => 'publish',
                'meta' => array(
                    '_match_competition' => 1,
                    '_match_home_team' => 2,
                    '_match_away_team' => 4,
                    '_match_status' => 'completed',
                    '_match_home_score' => 23,
                    '_match_away_score' => 23,
                    '_match_date' => '2024-01-21',
                    '_match_time' => '20:00'
                )
            ),
            array(
                'ID' => 5,
                'post_title' => 'Équipe A vs Équipe D',
                'post_type' => 'match',
                'post_status' => 'publish',
                'meta' => array(
                    '_match_competition' => 1,
                    '_match_home_team' => 1,
                    '_match_away_team' => 4,
                    '_match_status' => 'scheduled',
                    '_match_home_score' => '',
                    '_match_away_score' => '',
                    '_match_date' => '2024-01-25',
                    '_match_time' => '20:00'
                )
            )
        );
    }
}

// Simuler les fonctions WordPress pour les posts
if (!function_exists('get_posts')) {
    function get_posts($args) {
        if (isset($args['post_type'])) {
            switch ($args['post_type']) {
                case 'competition':
                    return TestData::get_test_competitions();
                case 'team':
                    return TestData::get_test_teams();
                case 'player':
                    return TestData::get_test_players();
                case 'match':
                    return TestData::get_test_matches();
            }
        }
        return array();
    }
}

if (!function_exists('get_post')) {
    function get_post($id) {
        $all_data = array_merge(
            TestData::get_test_competitions(),
            TestData::get_test_teams(),
            TestData::get_test_players(),
            TestData::get_test_matches()
        );
        
        foreach ($all_data as $item) {
            if ($item['ID'] == $id) {
                return (object) $item;
            }
        }
        return null;
    }
}

if (!function_exists('get_post_meta')) {
    function get_post_meta($post_id, $key, $single = true) {
        $matches = TestData::get_test_matches();
        foreach ($matches as $match) {
            if ($match['ID'] == $post_id && isset($match['meta'][$key])) {
                return $match['meta'][$key];
            }
        }
        
        // Simuler les métadonnées des joueurs
        if ($key === '_player_team') {
            return rand(1, 4); // Équipe aléatoire
        }
        
        if (strpos($key, '_player_goals_') === 0) {
            return rand(0, 15); // Buts aléatoires
        }
        
        if (strpos($key, '_player_matches_') === 0) {
            return rand(1, 5); // Matchs aléatoires
        }
        
        if (strpos($key, '_team_competitions') === 0) {
            return '1'; // Compétition 1
        }
        
        if (strpos($key, '_player_competitions') === 0) {
            return '1'; // Compétition 1
        }
        
        return '';
    }
}

// Classe de test pour les statistiques
class TestStatistics {
    public function test_competition_statistics() {
        echo "<h2>Test des statistiques de compétition</h2>\n";
        
        $competition_id = 1;
        
        // Test du calcul des statistiques
        $statistics = $this->calculate_competition_statistics($competition_id);
        
        echo "<h3>Résultats du calcul :</h3>\n";
        echo "<pre>" . print_r($statistics, true) . "</pre>\n";
        
        // Test de l'affichage
        echo "<h3>Affichage des classements :</h3>\n";
        echo $this->render_standings($statistics);
        
        echo "<h3>Affichage des statistiques d'équipes :</h3>\n";
        echo $this->render_team_stats($statistics);
        
        echo "<h3>Affichage des statistiques de matchs :</h3>\n";
        echo $this->render_match_stats($statistics);
    }
    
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
        
        // Initialiser les statistiques des équipes
        $team_stats = array();
        foreach ($teams as $team) {
            $team_stats[$team['ID']] = array(
                'team_id' => $team['ID'],
                'team_name' => $team['post_title'],
                'matches_played' => 0,
                'wins' => 0,
                'draws' => 0,
                'losses' => 0,
                'goals_for' => 0,
                'goals_against' => 0,
                'points' => 0
            );
        }
        
        // Calculer les statistiques à partir des matchs
        foreach ($matches as $match) {
            $status = get_post_meta($match['ID'], '_match_status', true);
            if ($status !== 'completed') continue;
            
            $home_team = get_post_meta($match['ID'], '_match_home_team', true);
            $away_team = get_post_meta($match['ID'], '_match_away_team', true);
            $home_score = intval(get_post_meta($match['ID'], '_match_home_score', true));
            $away_score = intval(get_post_meta($match['ID'], '_match_away_score', true));
            
            if (!isset($team_stats[$home_team]) || !isset($team_stats[$away_team])) continue;
            
            // Mettre à jour les statistiques
            $team_stats[$home_team]['matches_played']++;
            $team_stats[$away_team]['matches_played']++;
            
            $team_stats[$home_team]['goals_for'] += $home_score;
            $team_stats[$home_team]['goals_against'] += $away_score;
            $team_stats[$away_team]['goals_for'] += $away_score;
            $team_stats[$away_team]['goals_against'] += $home_score;
            
            if ($home_score > $away_score) {
                $team_stats[$home_team]['wins']++;
                $team_stats[$away_team]['losses']++;
                $team_stats[$home_team]['points'] += 2; // 2 points pour victoire au handball
            } elseif ($home_score < $away_score) {
                $team_stats[$away_team]['wins']++;
                $team_stats[$home_team]['losses']++;
                $team_stats[$away_team]['points'] += 2; // 2 points pour victoire au handball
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
                return get_post_meta($match['ID'], '_match_status', true) === 'completed';
            })),
            'total_teams' => count($teams)
        );
    }
    
    private function render_standings($data) {
        ob_start();
        ?>
        <div class="standings-table-wrapper">
            <table class="standings-table">
                <thead>
                    <tr>
                        <th>Pos</th>
                        <th>Équipe</th>
                        <th>J</th>
                        <th>G</th>
                        <th>N</th>
                        <th>P</th>
                        <th>BP</th>
                        <th>BC</th>
                        <th>Diff</th>
                        <th>Pts</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data['standings'] as $team): ?>
                        <tr class="<?php echo $team['position'] <= 3 ? 'top-team' : ''; ?>">
                            <td class="position"><?php echo $team['position']; ?></td>
                            <td class="team-name"><?php echo esc_html($team['team_name']); ?></td>
                            <td><?php echo $team['matches_played']; ?></td>
                            <td class="wins"><?php echo $team['wins']; ?></td>
                            <td class="draws"><?php echo $team['draws']; ?></td>
                            <td class="losses"><?php echo $team['losses']; ?></td>
                            <td class="goals-for"><?php echo $team['goals_for']; ?></td>
                            <td class="goals-against"><?php echo $team['goals_against']; ?></td>
                            <td class="goal-difference <?php echo $team['goal_difference'] > 0 ? 'positive' : ($team['goal_difference'] < 0 ? 'negative' : ''); ?>">
                                <?php echo $team['goal_difference']; ?>
                            </td>
                            <td class="points"><?php echo $team['points']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        return ob_get_clean();
    }
    
    private function render_team_stats($data) {
        ob_start();
        ?>
        <div class="stats-summary">
            <div class="stat-card">
                <h4>Total équipes</h4>
                <div class="stat-number"><?php echo $data['total_teams']; ?></div>
            </div>
            
            <div class="stat-card">
                <h4>Total matchs</h4>
                <div class="stat-number"><?php echo $data['total_matches']; ?></div>
            </div>
            
            <div class="stat-card">
                <h4>Matchs terminés</h4>
                <div class="stat-number"><?php echo $data['completed_matches']; ?></div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    private function render_match_stats($data) {
        $total_goals = 0;
        foreach ($data['standings'] as $team) {
            $total_goals += $team['goals_for'];
        }
        
        $avg_goals = $data['completed_matches'] > 0 ? round($total_goals / $data['completed_matches'], 1) : 0;
        
        ob_start();
        ?>
        <div class="stats-summary">
            <div class="stat-card">
                <h4>Buts totaux</h4>
                <div class="stat-number"><?php echo $total_goals; ?></div>
            </div>
            
            <div class="stat-card">
                <h4>Moyenne buts/match</h4>
                <div class="stat-number"><?php echo $avg_goals; ?></div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

// Exécuter les tests
echo "<!DOCTYPE html>\n";
echo "<html>\n";
echo "<head>\n";
echo "<title>Test Statistiques - Adm HB Sports</title>\n";
echo "<style>\n";
echo "body { font-family: Arial, sans-serif; margin: 20px; }\n";
echo "table { border-collapse: collapse; width: 100%; margin: 20px 0; }\n";
echo "th, td { border: 1px solid #ddd; padding: 8px; text-align: center; }\n";
echo "th { background-color: #f2f2f2; font-weight: bold; }\n";
echo ".top-team { background-color: #fff9c4; }\n";
echo ".wins { color: #28a745; font-weight: bold; }\n";
echo ".draws { color: #ffc107; font-weight: bold; }\n";
echo ".losses { color: #dc3545; font-weight: bold; }\n";
echo ".goals-for { color: #007bff; font-weight: bold; }\n";
echo ".goals-against { color: #6c757d; font-weight: bold; }\n";
echo ".goal-difference.positive { color: #28a745; font-weight: bold; }\n";
echo ".goal-difference.negative { color: #dc3545; font-weight: bold; }\n";
echo ".points { font-weight: bold; font-size: 16px; }\n";
echo ".stats-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0; }\n";
echo ".stat-card { background: #f8f9fa; padding: 20px; border-radius: 8px; text-align: center; }\n";
echo ".stat-number { font-size: 24px; font-weight: bold; color: #007bff; }\n";
echo "</style>\n";
echo "</head>\n";
echo "<body>\n";
echo "<h1>Test du Système de Statistiques - Adm HB Sports</h1>\n";

$test = new TestStatistics();
$test->test_competition_statistics();

echo "</body>\n";
echo "</html>\n";
?> 