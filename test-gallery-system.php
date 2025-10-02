<?php
/**
 * Test du système de galerie lié aux matches
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Gallery_Test {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_test_page'));
    }
    
    /**
     * Ajouter la page de test
     */
    public function add_test_page() {
        add_submenu_page(
            'edit.php?post_type=gallery',
            'Test Galerie',
            'Test Galerie',
            'manage_options',
            'gallery-test',
            array($this, 'render_test_page')
        );
    }
    
    /**
     * Rendu de la page de test
     */
    public function render_test_page() {
        ?>
        <div class="wrap">
            <h1>Test du Système de Galerie</h1>
            
            <div class="test-section">
                <h2>1. Vérification des matches terminés</h2>
                <?php $this->test_completed_matches(); ?>
            </div>
            
            <div class="test-section">
                <h2>2. Vérification des galeries existantes</h2>
                <?php $this->test_existing_galleries(); ?>
            </div>
            
            <div class="test-section">
                <h2>3. Test de création de galerie</h2>
                <?php $this->test_gallery_creation(); ?>
            </div>
            
            <div class="test-section">
                <h2>4. Test AJAX</h2>
                <?php $this->test_ajax_endpoints(); ?>
            </div>
            
            <div class="test-section">
                <h2>5. Test Frontend</h2>
                <?php $this->test_frontend_display(); ?>
            </div>
        </div>
        
        <style>
        .test-section {
            margin: 20px 0;
            padding: 20px;
            background: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .test-result {
            margin: 10px 0;
            padding: 10px;
            border-radius: 4px;
        }
        
        .test-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .test-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .test-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .test-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .match-list {
            max-height: 200px;
            overflow-y: auto;
            background: white;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .match-item {
            padding: 5px;
            border-bottom: 1px solid #eee;
        }
        
        .match-item:last-child {
            border-bottom: none;
        }
        </style>
        <?php
    }
    
    /**
     * Test des matches terminés
     */
    private function test_completed_matches() {
        $matches = get_posts(array(
            'post_type' => 'match',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => array(
                array(
                    'key' => '_match_status',
                    'value' => 'completed',
                    'compare' => '='
                )
            ),
            'orderby' => 'meta_value',
            'meta_key' => '_match_date',
            'order' => 'DESC'
        ));
        
        if (empty($matches)) {
            echo '<div class="test-warning">Aucun match terminé trouvé. Créez d\'abord des matches et marquez-les comme terminés.</div>';
            return;
        }
        
        echo '<div class="test-success">' . count($matches) . ' match(es) terminé(s) trouvé(s)</div>';
        
        echo '<div class="match-list">';
        foreach ($matches as $match) {
            $match_date = get_post_meta($match->ID, '_match_date', true);
            $home_team = get_post_meta($match->ID, '_match_home_team', true);
            $away_team = get_post_meta($match->ID, '_match_away_team', true);
            $home_score = get_post_meta($match->ID, '_match_home_score', true);
            $away_score = get_post_meta($match->ID, '_match_away_score', true);
            $competition = get_post_meta($match->ID, '_match_competition', true);
            
            echo '<div class="match-item">';
            echo '<strong>' . get_the_title($home_team) . ' vs ' . get_the_title($away_team) . '</strong><br>';
            echo 'Score: ' . ($home_score ?: '0') . ' - ' . ($away_score ?: '0') . '<br>';
            echo 'Date: ' . ($match_date ? date_i18n('d/m/Y', strtotime($match_date)) : 'Non définie') . '<br>';
            echo 'Compétition: ' . get_the_title($competition) . '<br>';
            echo 'ID: ' . $match->ID;
            echo '</div>';
        }
        echo '</div>';
    }
    
    /**
     * Test des galeries existantes
     */
    private function test_existing_galleries() {
        $galleries = get_posts(array(
            'post_type' => 'gallery',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'date',
            'order' => 'DESC'
        ));
        
        if (empty($galleries)) {
            echo '<div class="test-info">Aucune galerie trouvée. Créez des galeries pour tester le système.</div>';
            return;
        }
        
        echo '<div class="test-success">' . count($galleries) . ' galerie(s) trouvée(s)</div>';
        
        echo '<div class="match-list">';
        foreach ($galleries as $gallery) {
            $competition = get_post_meta($gallery->ID, '_gallery_competition', true);
            $match_id = get_post_meta($gallery->ID, '_gallery_match', true);
            $gallery_type = get_post_meta($gallery->ID, '_gallery_type', true);
            $gallery_images = get_post_meta($gallery->ID, '_gallery_images', true);
            
            echo '<div class="match-item">';
            echo '<strong>' . $gallery->post_title . '</strong><br>';
            echo 'Type: ' . ($gallery_type ?: 'Non défini') . '<br>';
            echo 'Compétition: ' . get_the_title($competition) . '<br>';
            
            if ($match_id) {
                $home_team = get_post_meta($match_id, '_match_home_team', true);
                $away_team = get_post_meta($match_id, '_match_away_team', true);
                echo 'Match: ' . get_the_title($home_team) . ' vs ' . get_the_title($away_team) . '<br>';
            } else {
                echo 'Match: Aucun match associé<br>';
            }
            
            echo 'Images: ' . (is_array($gallery_images) ? count($gallery_images) : '0') . '<br>';
            echo 'ID: ' . $gallery->ID;
            echo '</div>';
        }
        echo '</div>';
    }
    
    /**
     * Test de création de galerie
     */
    private function test_gallery_creation() {
        if (isset($_POST['create_test_gallery'])) {
            $this->create_test_gallery();
        }
        
        echo '<form method="post">';
        echo '<p>Créer une galerie de test avec des images d\'exemple :</p>';
        echo '<input type="submit" name="create_test_gallery" value="Créer une galerie de test" class="button button-primary">';
        echo '</form>';
    }
    
    /**
     * Créer une galerie de test
     */
    private function create_test_gallery() {
        // Trouver un match terminé
        $matches = get_posts(array(
            'post_type' => 'match',
            'post_status' => 'publish',
            'numberposts' => 1,
            'meta_query' => array(
                array(
                    'key' => '_match_status',
                    'value' => 'completed',
                    'compare' => '='
                )
            )
        ));
        
        if (empty($matches)) {
            echo '<div class="test-error">Aucun match terminé trouvé pour créer la galerie de test.</div>';
            return;
        }
        
        $match = $matches[0];
        $competition = get_post_meta($match->ID, '_match_competition', true);
        
        // Créer la galerie
        $gallery_data = array(
            'post_title' => 'Galerie de test - ' . get_the_title($match->ID),
            'post_content' => 'Galerie de test créée automatiquement pour le match ' . get_the_title($match->ID),
            'post_status' => 'publish',
            'post_type' => 'gallery'
        );
        
        $gallery_id = wp_insert_post($gallery_data);
        
        if (is_wp_error($gallery_id)) {
            echo '<div class="test-error">Erreur lors de la création de la galerie : ' . $gallery_id->get_error_message() . '</div>';
            return;
        }
        
        // Ajouter les métadonnées
        update_post_meta($gallery_id, '_gallery_competition', $competition);
        update_post_meta($gallery_id, '_gallery_match', $match->ID);
        update_post_meta($gallery_id, '_gallery_type', 'match');
        update_post_meta($gallery_id, '_gallery_event_date', get_post_meta($match->ID, '_match_date', true));
        
        echo '<div class="test-success">Galerie de test créée avec succès (ID: ' . $gallery_id . ')</div>';
        echo '<div class="test-info">Vous pouvez maintenant ajouter des images à cette galerie depuis l\'administration.</div>';
    }
    
    /**
     * Test des endpoints AJAX
     */
    private function test_ajax_endpoints() {
        echo '<h3>Test de l\'endpoint AJAX get_matches_by_competition</h3>';
        
        // Trouver une compétition
        $competitions = get_posts(array(
            'post_type' => 'competition',
            'post_status' => 'publish',
            'numberposts' => 1
        ));
        
        if (empty($competitions)) {
            echo '<div class="test-warning">Aucune compétition trouvée pour tester l\'AJAX.</div>';
            return;
        }
        
        $competition = $competitions[0];
        
        // Simuler la requête AJAX
        $_POST['action'] = 'get_matches_by_competition';
        $_POST['nonce'] = wp_create_nonce('gallery_nonce');
        $_POST['competition_id'] = $competition->ID;
        
        ob_start();
        do_action('wp_ajax_get_matches_by_competition');
        $response = ob_get_clean();
        
        if ($response) {
            echo '<div class="test-success">Endpoint AJAX fonctionne correctement</div>';
            echo '<div class="test-info">Réponse reçue pour la compétition : ' . $competition->post_title . '</div>';
        } else {
            echo '<div class="test-error">Erreur avec l\'endpoint AJAX</div>';
        }
    }
    
    /**
     * Test de l'affichage frontend
     */
    private function test_frontend_display() {
        // Trouver une compétition
        $competitions = get_posts(array(
            'post_type' => 'competition',
            'post_status' => 'publish',
            'numberposts' => 1
        ));
        
        if (empty($competitions)) {
            echo '<div class="test-warning">Aucune compétition trouvée pour tester l\'affichage frontend.</div>';
            return;
        }
        
        $competition = $competitions[0];
        
        echo '<h3>Shortcode de galerie</h3>';
        echo '<p>Utilisez ce shortcode pour afficher la galerie :</p>';
        echo '<code>[competition_gallery competition_id="' . $competition->ID . '"]</code>';
        
        echo '<h3>Shortcode de galerie pour un match spécifique</h3>';
        echo '<p>Pour afficher la galerie d\'un match spécifique :</p>';
        echo '<code>[competition_gallery competition_id="' . $competition->ID . '" match_id="MATCH_ID"]</code>';
        
        echo '<h3>Test de l\'affichage</h3>';
        echo '<div style="background: white; padding: 20px; border: 1px solid #ddd; border-radius: 4px;">';
        echo do_shortcode('[competition_gallery competition_id="' . $competition->ID . '"]');
        echo '</div>';
    }
}

// Initialiser le test si on est en mode debug
if (defined('WP_DEBUG') && WP_DEBUG) {
    new AdmHBSports_Gallery_Test();
} 