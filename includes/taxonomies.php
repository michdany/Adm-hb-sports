<?php
/**
 * Taxonomies personnalisées
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Taxonomies {
    
    public function __construct() {
        add_action('init', array($this, 'register_taxonomies'));
    }
    
    /**
     * Enregistrer les taxonomies
     */
    public function register_taxonomies() {
        // Taxonomie pour les groupes d'équipes
        $this->register_team_groups_taxonomy();
        
        // Taxonomie pour les positions des joueurs
        $this->register_player_positions_taxonomy();
        
        // Taxonomie pour les types de matchs
        $this->register_match_types_taxonomy();
    }
    
    /**
     * Taxonomie pour les groupes d'équipes
     */
    private function register_team_groups_taxonomy() {
        $labels = array(
            'name'              => _x('Groupes', 'taxonomy general name', 'adm-hb-sports'),
            'singular_name'     => _x('Groupe', 'taxonomy singular name', 'adm-hb-sports'),
            'search_items'      => __('Rechercher des groupes', 'adm-hb-sports'),
            'all_items'         => __('Tous les groupes', 'adm-hb-sports'),
            'parent_item'       => __('Groupe parent', 'adm-hb-sports'),
            'parent_item_colon' => __('Groupe parent:', 'adm-hb-sports'),
            'edit_item'         => __('Modifier le groupe', 'adm-hb-sports'),
            'update_item'       => __('Mettre à jour le groupe', 'adm-hb-sports'),
            'add_new_item'      => __('Ajouter un nouveau groupe', 'adm-hb-sports'),
            'new_item_name'     => __('Nouveau nom de groupe', 'adm-hb-sports'),
            'menu_name'         => __('Groupes', 'adm-hb-sports'),
        );
        
        $args = array(
            'hierarchical'      => true,
            'labels'            => $labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => array('slug' => 'team-group'),
            'show_in_rest'      => true,
        );
        
        register_taxonomy('team_group', array('team'), $args);
    }
    
    /**
     * Taxonomie pour les positions des joueurs
     */
    private function register_player_positions_taxonomy() {
        $labels = array(
            'name'              => _x('Positions', 'taxonomy general name', 'adm-hb-sports'),
            'singular_name'     => _x('Position', 'taxonomy singular name', 'adm-hb-sports'),
            'search_items'      => __('Rechercher des positions', 'adm-hb-sports'),
            'all_items'         => __('Toutes les positions', 'adm-hb-sports'),
            'parent_item'       => __('Position parente', 'adm-hb-sports'),
            'parent_item_colon' => __('Position parente:', 'adm-hb-sports'),
            'edit_item'         => __('Modifier la position', 'adm-hb-sports'),
            'update_item'       => __('Mettre à jour la position', 'adm-hb-sports'),
            'add_new_item'      => __('Ajouter une nouvelle position', 'adm-hb-sports'),
            'new_item_name'     => __('Nouveau nom de position', 'adm-hb-sports'),
            'menu_name'         => __('Positions', 'adm-hb-sports'),
        );
        
        $args = array(
            'hierarchical'      => false,
            'labels'            => $labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => array('slug' => 'player-position'),
            'show_in_rest'      => true,
        );
        
        register_taxonomy('player_position', array('player'), $args);
        
        // Ajouter les positions par défaut
        $this->add_default_player_positions();
    }
    
    /**
     * Taxonomie pour les types de matchs
     */
    private function register_match_types_taxonomy() {
        $labels = array(
            'name'              => _x('Types de matchs', 'taxonomy general name', 'adm-hb-sports'),
            'singular_name'     => _x('Type de match', 'taxonomy singular name', 'adm-hb-sports'),
            'search_items'      => __('Rechercher des types de matchs', 'adm-hb-sports'),
            'all_items'         => __('Tous les types de matchs', 'adm-hb-sports'),
            'parent_item'       => __('Type de match parent', 'adm-hb-sports'),
            'parent_item_colon' => __('Type de match parent:', 'adm-hb-sports'),
            'edit_item'         => __('Modifier le type de match', 'adm-hb-sports'),
            'update_item'       => __('Mettre à jour le type de match', 'adm-hb-sports'),
            'add_new_item'      => __('Ajouter un nouveau type de match', 'adm-hb-sports'),
            'new_item_name'     => __('Nouveau nom de type de match', 'adm-hb-sports'),
            'menu_name'         => __('Types de matchs', 'adm-hb-sports'),
        );
        
        $args = array(
            'hierarchical'      => true,
            'labels'            => $labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => array('slug' => 'match-type'),
            'show_in_rest'      => true,
        );
        
        register_taxonomy('match_type', array('match'), $args);
        
        // Ajouter les types de matchs par défaut
        $this->add_default_match_types();
    }
    
    /**
     * Ajouter les positions de joueurs par défaut
     */
    private function add_default_player_positions() {
        $positions = array(
            'goalkeeper' => 'Gardien de but',
            'left_wing' => 'Ailier gauche',
            'left_back' => 'Arrière gauche',
            'center_back' => 'Demi-centre',
            'right_back' => 'Arrière droit',
            'right_wing' => 'Ailier droit',
            'pivot' => 'Pivot'
        );
        
        foreach ($positions as $slug => $name) {
            if (!term_exists($slug, 'player_position')) {
                wp_insert_term($name, 'player_position', array('slug' => $slug));
            }
        }
    }
    
    /**
     * Ajouter les types de matchs par défaut
     */
    private function add_default_match_types() {
        $types = array(
            'group_stage' => 'Phase de groupe',
            'quarter_final' => 'Quart de finale',
            'semi_final' => 'Demi-finale',
            'final' => 'Finale',
            'third_place' => 'Match pour la 3ème place',
            'friendly' => 'Match amical'
        );
        
        foreach ($types as $slug => $name) {
            if (!term_exists($slug, 'match_type')) {
                wp_insert_term($name, 'match_type', array('slug' => $slug));
            }
        }
    }
} 