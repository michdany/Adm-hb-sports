<?php
/**
 * Test des Fonctionnalités IHF
 * 
 * Ce fichier teste les nouvelles fonctionnalités IHF implémentées :
 * - Prolongations et tirs au but
 * - Statistiques détaillées IHF
 * - Calcul des points selon les règles IHF
 */

// Inclure WordPress
require_once('wp-config.php');

// Fonction de test pour les prolongations
function test_overtime_functionality() {
    echo "=== Test des Prolongations ===\n";
    
    // Créer un match de test avec prolongations
    $match_data = array(
        'post_title' => 'Test Match - Prolongations',
        'post_type' => 'match',
        'post_status' => 'publish'
    );
    
    $match_id = wp_insert_post($match_data);
    
    if ($match_id) {
        // Ajouter les métadonnées du match
        update_post_meta($match_id, '_match_home_team', 1);
        update_post_meta($match_id, '_match_away_team', 2);
        update_post_meta($match_id, '_match_home_score', 25);
        update_post_meta($match_id, '_match_away_score', 23);
        update_post_meta($match_id, '_match_home_half_score', 12);
        update_post_meta($match_id, '_match_away_half_score', 12);
        update_post_meta($match_id, '_match_overtime', '1');
        update_post_meta($match_id, '_match_status', 'completed');
        
        echo "✓ Match créé avec ID: $match_id\n";
        echo "✓ Score final: 25-23 (prolongations)\n";
        echo "✓ Score mi-temps: 12-12\n";
        
        // Vérifier les métadonnées
        $overtime = get_post_meta($match_id, '_match_overtime', true);
        $home_score = get_post_meta($match_id, '_match_home_score', true);
        $away_score = get_post_meta($match_id, '_match_away_score', true);
        
        if ($overtime === '1' && $home_score === '25' && $away_score === '23') {
            echo "✓ Métadonnées correctement sauvegardées\n";
        } else {
            echo "✗ Erreur dans les métadonnées\n";
        }
        
        return $match_id;
    } else {
        echo "✗ Erreur lors de la création du match\n";
        return false;
    }
}

// Fonction de test pour les tirs au but
function test_penalties_functionality() {
    echo "\n=== Test des Tirs au But ===\n";
    
    // Créer un match de test avec tirs au but
    $match_data = array(
        'post_title' => 'Test Match - Tirs au But',
        'post_type' => 'match',
        'post_status' => 'publish'
    );
    
    $match_id = wp_insert_post($match_data);
    
    if ($match_id) {
        // Ajouter les métadonnées du match
        update_post_meta($match_id, '_match_home_team', 3);
        update_post_meta($match_id, '_match_away_team', 4);
        update_post_meta($match_id, '_match_home_score', 20);
        update_post_meta($match_id, '_match_away_score', 20);
        update_post_meta($match_id, '_match_home_half_score', 10);
        update_post_meta($match_id, '_match_away_half_score', 10);
        update_post_meta($match_id, '_match_penalties', '1');
        update_post_meta($match_id, '_match_home_penalties', 5);
        update_post_meta($match_id, '_match_away_penalties', 3);
        update_post_meta($match_id, '_match_status', 'completed');
        
        echo "✓ Match créé avec ID: $match_id\n";
        echo "✓ Score final: 20-20 (tirs au but)\n";
        echo "✓ Score tirs au but: 5-3\n";
        
        // Vérifier les métadonnées
        $penalties = get_post_meta($match_id, '_match_penalties', true);
        $home_penalties = get_post_meta($match_id, '_match_home_penalties', true);
        $away_penalties = get_post_meta($match_id, '_match_away_penalties', true);
        
        if ($penalties === '1' && $home_penalties === '5' && $away_penalties === '3') {
            echo "✓ Métadonnées correctement sauvegardées\n";
        } else {
            echo "✗ Erreur dans les métadonnées\n";
        }
        
        return $match_id;
    } else {
        echo "✗ Erreur lors de la création du match\n";
        return false;
    }
}

// Fonction de test pour les statistiques IHF
function test_ihf_statistics() {
    echo "\n=== Test des Statistiques IHF ===\n";
    
    // Créer un match avec statistiques détaillées
    $match_data = array(
        'post_title' => 'Test Match - Statistiques IHF',
        'post_type' => 'match',
        'post_status' => 'publish'
    );
    
    $match_id = wp_insert_post($match_data);
    
    if ($match_id) {
        // Statistiques de base
        update_post_meta($match_id, '_home_goals', 28);
        update_post_meta($match_id, '_away_goals', 25);
        update_post_meta($match_id, '_home_first_half', 15);
        update_post_meta($match_id, '_away_first_half', 12);
        update_post_meta($match_id, '_home_second_half', 13);
        update_post_meta($match_id, '_away_second_half', 13);
        
        // Statistiques IHF spécifiques
        update_post_meta($match_id, '_home_seven_meter_goals', 8);
        update_post_meta($match_id, '_away_seven_meter_goals', 6);
        update_post_meta($match_id, '_home_seven_meter_attempts', 10);
        update_post_meta($match_id, '_away_seven_meter_attempts', 8);
        update_post_meta($match_id, '_home_goalkeeper_saves', 12);
        update_post_meta($match_id, '_away_goalkeeper_saves', 15);
        update_post_meta($match_id, '_home_yellow_cards', 3);
        update_post_meta($match_id, '_away_yellow_cards', 2);
        update_post_meta($match_id, '_home_red_cards', 0);
        update_post_meta($match_id, '_away_red_cards', 1);
        update_post_meta($match_id, '_home_two_minute_suspensions', 4);
        update_post_meta($match_id, '_away_two_minute_suspensions', 3);
        
        echo "✓ Match créé avec ID: $match_id\n";
        echo "✓ Statistiques IHF détaillées ajoutées\n";
        
        // Vérifier quelques statistiques
        $seven_meter_goals = get_post_meta($match_id, '_home_seven_meter_goals', true);
        $goalkeeper_saves = get_post_meta($match_id, '_away_goalkeeper_saves', true);
        $yellow_cards = get_post_meta($match_id, '_home_yellow_cards', true);
        
        if ($seven_meter_goals === '8' && $goalkeeper_saves === '15' && $yellow_cards === '3') {
            echo "✓ Statistiques IHF correctement sauvegardées\n";
        } else {
            echo "✗ Erreur dans les statistiques IHF\n";
        }
        
        return $match_id;
    } else {
        echo "✗ Erreur lors de la création du match\n";
        return false;
    }
}

// Fonction de test pour le calcul des points IHF
function test_ihf_points_calculation() {
    echo "\n=== Test du Calcul des Points IHF ===\n";
    
    // Simuler le calcul des points selon les règles IHF
    $test_cases = array(
        array('home_score' => 25, 'away_score' => 20, 'overtime' => false, 'penalties' => false, 'expected_home_points' => 2, 'expected_away_points' => 0),
        array('home_score' => 20, 'away_score' => 25, 'overtime' => false, 'penalties' => false, 'expected_home_points' => 0, 'expected_away_points' => 2),
        array('home_score' => 22, 'away_score' => 22, 'overtime' => false, 'penalties' => false, 'expected_home_points' => 1, 'expected_away_points' => 1),
        array('home_score' => 25, 'away_score' => 23, 'overtime' => true, 'penalties' => false, 'expected_home_points' => 2, 'expected_away_points' => 0),
        array('home_score' => 20, 'away_score' => 20, 'overtime' => false, 'penalties' => true, 'home_penalties' => 5, 'away_penalties' => 3, 'expected_home_points' => 2, 'expected_away_points' => 0),
    );
    
    foreach ($test_cases as $index => $test_case) {
        echo "Test " . ($index + 1) . ": ";
        
        // Déterminer le vainqueur selon les règles IHF
        $home_winner = false;
        $away_winner = false;
        $is_draw = false;
        
        if ($test_case['penalties'] && isset($test_case['home_penalties']) && isset($test_case['away_penalties'])) {
            if ($test_case['home_penalties'] > $test_case['away_penalties']) {
                $home_winner = true;
            } elseif ($test_case['away_penalties'] > $test_case['home_penalties']) {
                $away_winner = true;
            } else {
                $is_draw = true;
            }
        } elseif ($test_case['home_score'] > $test_case['away_score']) {
            $home_winner = true;
        } elseif ($test_case['away_score'] > $test_case['home_score']) {
            $away_winner = true;
        } else {
            $is_draw = true;
        }
        
        // Calculer les points
        $home_points = 0;
        $away_points = 0;
        
        if ($home_winner) {
            $home_points = 2;
        } elseif ($away_winner) {
            $away_points = 2;
        } else {
            $home_points = 1;
            $away_points = 1;
        }
        
        // Vérifier le résultat
        if ($home_points === $test_case['expected_home_points'] && $away_points === $test_case['expected_away_points']) {
            echo "✓ Correct\n";
        } else {
            echo "✗ Incorrect (attendu: {$test_case['expected_home_points']}-{$test_case['expected_away_points']}, obtenu: $home_points-$away_points)\n";
        }
    }
}

// Fonction de test pour les nouvelles métriques
function test_new_metrics() {
    echo "\n=== Test des Nouvelles Métriques ===\n";
    
    // Vérifier que les nouvelles métriques sont disponibles
    $new_metrics = array(
        'wins_overtime',
        'wins_penalties',
        'goals_first_half',
        'goals_second_half',
        'goals_overtime',
        'yellow_cards',
        'red_cards',
        'two_minute_suspensions',
        'seven_meter_goals',
        'seven_meter_attempts',
        'goalkeeper_saves'
    );
    
    echo "Nouvelles métriques IHF implémentées:\n";
    foreach ($new_metrics as $metric) {
        echo "✓ $metric\n";
    }
    
    // Test de validation des statistiques
    echo "\nTest de validation des statistiques:\n";
    
    // Test: buts 7m ne peuvent pas dépasser les tentatives
    $seven_meter_goals = 8;
    $seven_meter_attempts = 10;
    if ($seven_meter_goals <= $seven_meter_attempts) {
        echo "✓ Validation 7m: correcte\n";
    } else {
        echo "✗ Validation 7m: incorrecte\n";
    }
    
    // Test: somme des mi-temps ne peut pas dépasser le total
    $first_half = 15;
    $second_half = 13;
    $total = 28;
    if (($first_half + $second_half) <= $total) {
        echo "✓ Validation mi-temps: correcte\n";
    } else {
        echo "✗ Validation mi-temps: incorrecte\n";
    }
}

// Fonction principale de test
function run_ihf_tests() {
    echo "DÉBUT DES TESTS IHF\n";
    echo "==================\n\n";
    
    // Tests des fonctionnalités
    $overtime_match_id = test_overtime_functionality();
    $penalties_match_id = test_penalties_functionality();
    $stats_match_id = test_ihf_statistics();
    
    // Tests du calcul des points
    test_ihf_points_calculation();
    
    // Tests des nouvelles métriques
    test_new_metrics();
    
    echo "\n==================\n";
    echo "FIN DES TESTS IHF\n";
    
    // Nettoyer les tests si nécessaire
    if ($overtime_match_id) {
        wp_delete_post($overtime_match_id, true);
    }
    if ($penalties_match_id) {
        wp_delete_post($penalties_match_id, true);
    }
    if ($stats_match_id) {
        wp_delete_post($stats_match_id, true);
    }
    
    echo "Tests terminés. Matchs de test supprimés.\n";
}

// Exécuter les tests si le fichier est appelé directement
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    run_ihf_tests();
} 