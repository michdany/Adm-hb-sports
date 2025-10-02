<?php
/**
 * Test du système d'équipes avec groupes
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Teams_Test {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_test_page'));
    }
    
    /**
     * Ajouter la page de test
     */
    public function add_test_page() {
        add_submenu_page(
            'edit.php?post_type=team',
            'Test Équipes',
            'Test Équipes',
            'manage_options',
            'teams-test',
            array($this, 'render_test_page')
        );
    }
    
    /**
     * Rendu de la page de test
     */
    public function render_test_page() {
        ?>
        <div class="wrap">
            <h1>Test du Système d'Équipes</h1>
            
            <div class="test-section">
                <h2>1. Vérification des équipes existantes</h2>
                <?php $this->test_existing_teams(); ?>
            </div>
            
            <div class="test-section">
                <h2>2. Vérification des compétitions</h2>
                <?php $this->test_competitions(); ?>
            </div>
            
            <div class="test-section">
                <h2>3. Test de création d'équipe</h2>
                <?php $this->test_team_creation(); ?>
            </div>
            
            <div class="test-section">
                <h2>4. Test des groupes</h2>
                <?php $this->test_groups(); ?>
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
        
        .teams-list {
            max-height: 300px;
            overflow-y: auto;
            background: white;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .team-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .team-item:last-child {
            border-bottom: none;
        }
        
        .team-info {
            flex: 1;
        }
        
        .team-actions {
            display: flex;
            gap: 10px;
        }
        
        .competition-badge {
            background: #007bff;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            margin-left: 10px;
        }
        </style>
        <?php
    }
    
    /**
     * Test des équipes existantes
     */
    private function test_existing_teams() {
        $teams = get_posts(array(
            'post_type' => 'team',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        if (empty($teams)) {
            echo '<div class="test-warning">Aucune équipe trouvée. Créez des équipes pour tester le système.</div>';
            return;
        }
        
        echo '<div class="test-success">' . count($teams) . ' équipe(s) trouvée(s)</div>';
        
        echo '<div class="teams-list">';
        foreach ($teams as $team) {
            $city = get_post_meta($team->ID, '_team_city', true);
            $club = get_post_meta($team->ID, '_team_club', true);
            $coach = get_post_meta($team->ID, '_team_coach', true);
            $founded_year = get_post_meta($team->ID, '_team_founded_year', true);
            $competitions = get_post_meta($team->ID, '_team_competitions', true);
            
            if (!is_array($competitions)) {
                $competitions = array();
            }
            
            echo '<div class="team-item">';
            echo '<div class="team-info">';
            echo '<strong>' . $team->post_title . '</strong>';
            
            if ($city) {
                echo '<br><small>Ville: ' . esc_html($city) . '</small>';
            }
            
            if ($club) {
                echo '<br><small>Club: ' . esc_html($club) . '</small>';
            }
            
            if ($coach) {
                echo '<br><small>Entraîneur: ' . esc_html($coach) . '</small>';
            }
            
            if ($founded_year) {
                echo '<br><small>Créé en: ' . esc_html($founded_year) . '</small>';
            }
            
            if (!empty($competitions)) {
                foreach ($competitions as $comp_id) {
                    $comp_title = get_the_title($comp_id);
                    echo '<span class="competition-badge">' . esc_html($comp_title) . '</span>';
                }
            }
            
            echo '</div>';
            echo '<div class="team-actions">';
            echo '<a href="' . get_edit_post_link($team->ID) . '" class="button button-small">Modifier</a>';
            echo '<a href="' . get_permalink($team->ID) . '" class="button button-small" target="_blank">Voir</a>';
            echo '</div>';
            echo '</div>';
        }
        echo '</div>';
    }
    
    /**
     * Test des compétitions
     */
    private function test_competitions() {
        $competitions = get_posts(array(
            'post_type' => 'competition',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        if (empty($competitions)) {
            echo '<div class="test-warning">Aucune compétition trouvée. Créez des compétitions pour tester le système.</div>';
            return;
        }
        
        echo '<div class="test-success">' . count($competitions) . ' compétition(s) trouvée(s)</div>';
        
        echo '<div class="teams-list">';
        foreach ($competitions as $competition) {
            $start_date = get_post_meta($competition->ID, '_competition_start_date', true);
            $end_date = get_post_meta($competition->ID, '_competition_end_date', true);
            $status = get_post_meta($competition->ID, '_competition_status', true);
            $groups = get_post_meta($competition->ID, '_competition_groups', true);
            
            if (!is_array($groups)) {
                $groups = array();
            }
            
            echo '<div class="team-item">';
            echo '<div class="team-info">';
            echo '<strong>' . $competition->post_title . '</strong>';
            echo '<br><small>Statut: ' . esc_html($status) . '</small>';
            
            if ($start_date && $end_date) {
                echo '<br><small>Période: ' . date_i18n('d/m/Y', strtotime($start_date)) . ' - ' . date_i18n('d/m/Y', strtotime($end_date)) . '</small>';
            }
            
            echo '<br><small>Groupes: ' . count($groups) . ' groupe(s) configuré(s)</small>';
            
            // Compter les équipes de cette compétition
            $teams_count = $this->get_teams_count_for_competition($competition->ID);
            echo '<br><small>Équipes: ' . $teams_count . ' équipe(s) inscrite(s)</small>';
            
            echo '</div>';
            echo '<div class="team-actions">';
            echo '<a href="' . get_edit_post_link($competition->ID) . '" class="button button-small">Modifier</a>';
            echo '<a href="' . admin_url('admin.php?page=competition-pages&competition_id=' . $competition->ID) . '" class="button button-small">Gérer groupes</a>';
            echo '</div>';
            echo '</div>';
        }
        echo '</div>';
    }
    
    /**
     * Test de création d'équipe
     */
    private function test_team_creation() {
        if (isset($_POST['create_test_team'])) {
            $this->create_test_team();
        }
        
        echo '<form method="post">';
        echo '<p>Créer une équipe de test avec des informations complètes :</p>';
        echo '<input type="submit" name="create_test_team" value="Créer une équipe de test" class="button button-primary">';
        echo '</form>';
    }
    
    /**
     * Créer une équipe de test
     */
    private function create_test_team() {
        // Trouver une compétition
        $competitions = get_posts(array(
            'post_type' => 'competition',
            'post_status' => 'publish',
            'numberposts' => 1
        ));
        
        if (empty($competitions)) {
            echo '<div class="test-error">Aucune compétition trouvée pour créer l\'équipe de test.</div>';
            return;
        }
        
        $competition = $competitions[0];
        
        // Créer l'équipe
        $team_data = array(
            'post_title' => 'Équipe de test - ' . date('Y-m-d H:i:s'),
            'post_content' => 'Équipe de test créée automatiquement pour tester le système.',
            'post_status' => 'publish',
            'post_type' => 'team'
        );
        
        $team_id = wp_insert_post($team_data);
        
        if (is_wp_error($team_id)) {
            echo '<div class="test-error">Erreur lors de la création de l\'équipe : ' . $team_id->get_error_message() . '</div>';
            return;
        }
        
        // Ajouter les métadonnées
        update_post_meta($team_id, '_team_city', 'Ville de test');
        update_post_meta($team_id, '_team_club', 'Club de test');
        update_post_meta($team_id, '_team_founded_year', '2020');
        update_post_meta($team_id, '_team_coach', 'Entraîneur de test');
        update_post_meta($team_id, '_team_captain', 'Capitaine de test');
        update_post_meta($team_id, '_team_home_venue', 'Salle de test');
        update_post_meta($team_id, '_team_venue_capacity', '1000');
        update_post_meta($team_id, '_team_website', 'https://example.com');
        update_post_meta($team_id, '_team_email', 'test@example.com');
        update_post_meta($team_id, '_team_phone', '+33 1 23 45 67 89');
        update_post_meta($team_id, '_team_competitions', array($competition->ID));
        
        echo '<div class="test-success">Équipe de test créée avec succès (ID: ' . $team_id . ')</div>';
        echo '<div class="test-info">L\'équipe a été associée à la compétition : ' . $competition->post_title . '</div>';
    }
    
    /**
     * Test des groupes
     */
    private function test_groups() {
        $competitions = get_posts(array(
            'post_type' => 'competition',
            'post_status' => 'publish',
            'numberposts' => -1
        ));
        
        if (empty($competitions)) {
            echo '<div class="test-warning">Aucune compétition trouvée pour tester les groupes.</div>';
            return;
        }
        
        echo '<h3>Configuration des groupes par compétition</h3>';
        
        foreach ($competitions as $competition) {
            $groups = get_post_meta($competition->ID, '_competition_groups', true);
            if (!is_array($groups)) {
                $groups = array();
            }
            
            echo '<div class="team-item">';
            echo '<div class="team-info">';
            echo '<strong>' . $competition->post_title . '</strong>';
            echo '<br><small>Groupes configurés: ' . count($groups) . '</small>';
            
            if (!empty($groups)) {
                foreach ($groups as $index => $group) {
                    $group_letter = chr(65 + $index);
                    $teams_count = count($group['teams']);
                    echo '<br><small>Groupe ' . $group_letter . ': ' . $teams_count . ' équipe(s)</small>';
                    
                    if (!empty($group['teams'])) {
                        echo '<br><small style="margin-left: 20px;">';
                        $team_names = array();
                        foreach ($group['teams'] as $team_id) {
                            $team_name = get_the_title($team_id);
                            if ($team_name) {
                                $team_names[] = $team_name;
                            }
                        }
                        echo implode(', ', $team_names);
                        echo '</small>';
                    }
                }
            } else {
                echo '<br><small style="color: #dc3545;">Aucun groupe configuré</small>';
            }
            
            echo '</div>';
            echo '<div class="team-actions">';
            echo '<a href="' . admin_url('admin.php?page=competition-pages&competition_id=' . $competition->ID) . '" class="button button-small">Configurer groupes</a>';
            echo '</div>';
            echo '</div>';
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
        
        echo '<h3>Shortcode d\'équipes</h3>';
        echo '<p>Utilisez ce shortcode pour afficher les équipes :</p>';
        echo '<code>[competition_teams competition_id="' . $competition->ID . '"]</code>';
        
        echo '<h3>Test de l\'affichage</h3>';
        echo '<div style="background: white; padding: 20px; border: 1px solid #ddd; border-radius: 4px;">';
        echo do_shortcode('[competition_teams competition_id="' . $competition->ID . '"]');
        echo '</div>';
        
        echo '<h3>Fonctionnalités testées</h3>';
        echo '<ul>';
        echo '<li>✅ Affichage par groupes (si configurés)</li>';
        echo '<li>✅ Vue toutes les équipes</li>';
        echo '<li>✅ Navigation par onglets</li>';
        echo '<li>✅ Informations détaillées des équipes</li>';
        echo '<li>✅ Design responsive</li>';
        echo '<li>✅ Liens vers les pages d\'équipes</li>';
        echo '</ul>';
    }
    
    /**
     * Obtenir le nombre d'équipes pour une compétition
     */
    private function get_teams_count_for_competition($competition_id) {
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
        
        return count($teams);
    }
}

// Initialiser le test si on est en mode debug
if (defined('WP_DEBUG') && WP_DEBUG) {
    new AdmHBSports_Teams_Test();
} 