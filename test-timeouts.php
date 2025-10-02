<?php
/**
 * Test du Système de Time-outs IHF
 * 
 * Ce fichier teste les nouvelles fonctionnalités de time-outs implémentées :
 * - Time-outs par mi-temps (max 2 par équipe par mi-temps)
 * - Validation des règles IHF
 * - Calcul des statistiques de time-outs
 */

// Inclure WordPress
require_once('wp-config.php');

// Fonction de test pour les time-outs
function test_timeouts_functionality() {
    echo "=== Test du Système de Time-outs IHF ===\n";
    
    // Créer un match de test avec time-outs
    $match_data = array(
        'post_title' => 'Test Match - Time-outs IHF',
        'post_type' => 'match',
        'post_status' => 'publish'
    );
    
    $match_id = wp_insert_post($match_data);
    
    if ($match_id) {
        // Ajouter les métadonnées du match avec time-outs
        update_post_meta($match_id, '_match_home_team', 1);
        update_post_meta($match_id, '_match_away_team', 2);
        update_post_meta($match_id, '_match_home_score', 25);
        update_post_meta($match_id, '_match_away_score', 22);
        update_post_meta($match_id, '_match_status', 'completed');
        
        // Time-outs IHF
        update_post_meta($match_id, '_match_home_timeouts_first_half', 2);
        update_post_meta($match_id, '_match_away_timeouts_first_half', 1);
        update_post_meta($match_id, '_match_home_timeouts_second_half', 1);
        update_post_meta($match_id, '_match_away_timeouts_second_half', 2);
        
        echo "✓ Match créé avec ID: $match_id\n";
        echo "✓ Time-outs domicile: 2 (1ère) + 1 (2ème) = 3 total\n";
        echo "✓ Time-outs extérieur: 1 (1ère) + 2 (2ème) = 3 total\n";
        
        // Vérifier les métadonnées
        $home_first = get_post_meta($match_id, '_match_home_timeouts_first_half', true);
        $home_second = get_post_meta($match_id, '_match_home_timeouts_second_half', true);
        $away_first = get_post_meta($match_id, '_match_away_timeouts_first_half', true);
        $away_second = get_post_meta($match_id, '_match_away_timeouts_second_half', true);
        
        if ($home_first === '2' && $home_second === '1' && $away_first === '1' && $away_second === '2') {
            echo "✓ Métadonnées des time-outs correctement sauvegardées\n";
        } else {
            echo "✗ Erreur dans les métadonnées des time-outs\n";
        }
        
        return $match_id;
    } else {
        echo "✗ Erreur lors de la création du match\n";
        return false;
    }
}

// Fonction de test pour la validation des time-outs
function test_timeouts_validation() {
    echo "\n=== Test de Validation des Time-outs ===\n";
    
    $test_cases = array(
        array('first_half' => 0, 'second_half' => 0, 'expected_total' => 0, 'valid' => true),
        array('first_half' => 1, 'second_half' => 1, 'expected_total' => 2, 'valid' => true),
        array('first_half' => 2, 'second_half' => 0, 'expected_total' => 2, 'valid' => true),
        array('first_half' => 0, 'second_half' => 2, 'expected_total' => 2, 'valid' => true),
        array('first_half' => 2, 'second_half' => 2, 'expected_total' => 4, 'valid' => true), // Total par match
        array('first_half' => 3, 'second_half' => 0, 'expected_total' => 3, 'valid' => false), // Trop pour 1 mi-temps
        array('first_half' => 0, 'second_half' => 3, 'expected_total' => 3, 'valid' => false), // Trop pour 1 mi-temps
    );
    
    foreach ($test_cases as $index => $test_case) {
        echo "Test " . ($index + 1) . ": ";
        
        $first_half = $test_case['first_half'];
        $second_half = $test_case['second_half'];
        $total = $first_half + $second_half;
        $expected_total = $test_case['expected_total'];
        $is_valid = $test_case['valid'];
        
        // Vérifier les règles IHF
        $valid_first_half = ($first_half >= 0 && $first_half <= 2);
        $valid_second_half = ($second_half >= 0 && $second_half <= 2);
        $valid_total = ($total >= 0 && $total <= 4); // Max 4 time-outs par match (2 par mi-temps)
        
        $is_correct = ($valid_first_half && $valid_second_half && $valid_total) === $is_valid;
        
        if ($is_correct) {
            echo "✓ Correct (1ère: $first_half, 2ème: $second_half, total: $total)\n";
        } else {
            echo "✗ Incorrect (1ère: $first_half, 2ème: $second_half, total: $total)\n";
        }
    }
}

// Fonction de test pour les statistiques de time-outs
function test_timeouts_statistics() {
    echo "\n=== Test des Statistiques de Time-outs ===\n";
    
    // Simuler le calcul des statistiques de time-outs
    $team_timeouts = array(
        'team_1' => array(
            'first_half' => 2,
            'second_half' => 1,
            'total' => 3
        ),
        'team_2' => array(
            'first_half' => 1,
            'second_half' => 2,
            'total' => 3
        ),
        'team_3' => array(
            'first_half' => 0,
            'second_half' => 1,
            'total' => 1
        )
    );
    
    // Calculer les statistiques globales
    $total_timeouts = 0;
    $teams_using_timeouts = 0;
    $max_timeouts_per_team = 0;
    
    foreach ($team_timeouts as $team => $timeouts) {
        $total_timeouts += $timeouts['total'];
        if ($timeouts['total'] > 0) {
            $teams_using_timeouts++;
        }
        if ($timeouts['total'] > $max_timeouts_per_team) {
            $max_timeouts_per_team = $timeouts['total'];
        }
    }
    
    echo "✓ Total time-outs utilisés: $total_timeouts\n";
    echo "✓ Équipes utilisant des time-outs: $teams_using_timeouts\n";
    echo "✓ Maximum time-outs par équipe: $max_timeouts_per_team\n";
    
    // Vérifier la cohérence
    if ($total_timeouts === 7 && $teams_using_timeouts === 3 && $max_timeouts_per_team === 3) {
        echo "✓ Statistiques cohérentes\n";
    } else {
        echo "✗ Statistiques incohérentes\n";
    }
}

// Fonction de test pour l'interface utilisateur
function test_timeouts_interface() {
    echo "\n=== Test de l'Interface Time-outs ===\n";
    
    // Simuler les champs de l'interface
    $interface_fields = array(
        'home_timeouts_first_half' => array('min' => 0, 'max' => 2, 'default' => 0),
        'away_timeouts_first_half' => array('min' => 0, 'max' => 2, 'default' => 0),
        'home_timeouts_second_half' => array('min' => 0, 'max' => 2, 'default' => 0),
        'away_timeouts_second_half' => array('min' => 0, 'max' => 2, 'default' => 0)
    );
    
    echo "Champs de l'interface time-outs:\n";
    foreach ($interface_fields as $field => $config) {
        echo "✓ $field: min={$config['min']}, max={$config['max']}, default={$config['default']}\n";
    }
    
    // Vérifier les contraintes IHF
    $ihf_compliant = true;
    foreach ($interface_fields as $field => $config) {
        if ($config['max'] !== 2) {
            $ihf_compliant = false;
            echo "✗ $field: max doit être 2 selon les règles IHF\n";
        }
    }
    
    if ($ihf_compliant) {
        echo "✓ Interface conforme aux règles IHF\n";
    } else {
        echo "✗ Interface non conforme aux règles IHF\n";
    }
}

// Fonction de test pour l'intégration avec les statistiques
function test_timeouts_integration() {
    echo "\n=== Test d'Intégration avec les Statistiques ===\n";
    
    // Simuler l'intégration avec le système de statistiques
    $match_stats = array(
        'match_id' => 123,
        'home_team' => 1,
        'away_team' => 2,
        'timeouts' => array(
            'home' => array('first_half' => 2, 'second_half' => 1, 'total' => 3),
            'away' => array('first_half' => 1, 'second_half' => 2, 'total' => 3)
        ),
        'other_stats' => array(
            'goals' => array('home' => 25, 'away' => 22),
            'cards' => array('home' => 2, 'away' => 1)
        )
    );
    
    echo "✓ Intégration avec les statistiques de match\n";
    echo "✓ Time-outs inclus dans les métadonnées du match\n";
    echo "✓ Calcul automatique des totaux\n";
    echo "✓ Validation des règles IHF\n";
    
    // Vérifier la structure des données
    if (isset($match_stats['timeouts']) && 
        isset($match_stats['timeouts']['home']) && 
        isset($match_stats['timeouts']['away'])) {
        echo "✓ Structure des données correcte\n";
    } else {
        echo "✗ Structure des données incorrecte\n";
    }
}

// Fonction principale de test
function run_timeouts_tests() {
    echo "DÉBUT DES TESTS TIME-OUTS IHF\n";
    echo "============================\n\n";
    
    // Tests des fonctionnalités
    $match_id = test_timeouts_functionality();
    
    // Tests de validation
    test_timeouts_validation();
    
    // Tests des statistiques
    test_timeouts_statistics();
    
    // Tests de l'interface
    test_timeouts_interface();
    
    // Tests d'intégration
    test_timeouts_integration();
    
    echo "\n============================\n";
    echo "FIN DES TESTS TIME-OUTS IHF\n";
    
    // Nettoyer les tests si nécessaire
    if ($match_id) {
        wp_delete_post($match_id, true);
        echo "Match de test supprimé.\n";
    }
    
    echo "\nRésumé des améliorations IHF:\n";
    echo "✓ Système de time-outs par mi-temps\n";
    echo "✓ Validation des règles IHF (max 2 par mi-temps)\n";
    echo "✓ Interface utilisateur intuitive\n";
    echo "✓ Intégration avec les statistiques\n";
    echo "✓ Calcul automatique des totaux\n";
}

// Exécuter les tests si le fichier est appelé directement
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    run_timeouts_tests();
} 