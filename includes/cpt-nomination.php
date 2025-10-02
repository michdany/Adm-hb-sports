<?php
/**
 * Custom Post Type: Nomination
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Nomination_CPT {
    
    public function __construct() {
        add_action('init', array($this, 'register_post_type'));
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_boxes'));
    }
    
    /**
     * Enregistrer le Custom Post Type
     */
    public function register_post_type() {
        $labels = array(
            'name'                  => _x('Nominations', 'Post type general name', 'adm-hb-sports'),
            'singular_name'         => _x('Nomination', 'Post type singular name', 'adm-hb-sports'),
            'menu_name'             => _x('Nominations', 'Admin Menu text', 'adm-hb-sports'),
            'name_admin_bar'        => _x('Nomination', 'Add New on Toolbar', 'adm-hb-sports'),
            'add_new'               => __('Ajouter une nomination', 'adm-hb-sports'),
            'add_new_item'          => __('Ajouter une nouvelle nomination', 'adm-hb-sports'),
            'new_item'              => __('Nouvelle nomination', 'adm-hb-sports'),
            'edit_item'             => __('Modifier la nomination', 'adm-hb-sports'),
            'view_item'             => __('Voir la nomination', 'adm-hb-sports'),
            'all_items'             => __('Toutes les nominations', 'adm-hb-sports'),
            'search_items'          => __('Rechercher des nominations', 'adm-hb-sports'),
            'parent_item_colon'     => __('Nominations parentes:', 'adm-hb-sports'),
            'not_found'             => __('Aucune nomination trouvée.', 'adm-hb-sports'),
            'not_found_in_trash'    => __('Aucune nomination trouvée dans la corbeille.', 'adm-hb-sports'),
            'featured_image'        => _x('Image de la nomination', 'Overrides the "Featured Image" phrase', 'adm-hb-sports'),
            'set_featured_image'    => _x('Définir l\'image de la nomination', 'Overrides the "Set featured image" phrase', 'adm-hb-sports'),
            'remove_featured_image' => _x('Supprimer l\'image de la nomination', 'Overrides the "Remove featured image" phrase', 'adm-hb-sports'),
            'use_featured_image'    => _x('Utiliser comme image de nomination', 'Overrides the "Use as featured image" phrase', 'adm-hb-sports'),
            'archives'              => _x('Archives des nominations', 'The post type archive label', 'adm-hb-sports'),
            'insert_into_item'      => _x('Insérer dans la nomination', 'Overrides the "Insert into post" phrase', 'adm-hb-sports'),
            'uploaded_to_this_item' => _x('Téléchargé pour cette nomination', 'Overrides the "Uploaded to this post" phrase', 'adm-hb-sports'),
            'filter_items_list'     => _x('Filtrer la liste des nominations', 'Screen reader text for the filter links', 'adm-hb-sports'),
            'items_list_navigation' => _x('Navigation de la liste des nominations', 'Screen reader text for the pagination', 'adm-hb-sports'),
            'items_list'            => _x('Liste des nominations', 'Screen reader text for the items list', 'adm-hb-sports'),
        );
        
        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array('slug' => 'nomination'),
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => 11,
            'menu_icon'          => 'dashicons-awards',
            'supports'           => array('title', 'editor', 'thumbnail', 'excerpt'),
            'show_in_rest'       => true,
        );
        
        register_post_type('nomination', $args);
    }
    
    /**
     * Ajouter les meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'nomination_details',
            __('Détails de la nomination', 'adm-hb-sports'),
            array($this, 'render_meta_box'),
            'nomination',
            'normal',
            'high'
        );
    }
    
    /**
     * Rendu de la meta box
     */
    public function render_meta_box($post) {
        wp_nonce_field('nomination_meta_box', 'nomination_meta_box_nonce');
        
        $competition = get_post_meta($post->ID, '_nomination_competition', true);
        $nomination_type = get_post_meta($post->ID, '_nomination_type', true);
        $winner_player = get_post_meta($post->ID, '_nomination_winner_player', true);
        $winner_team = get_post_meta($post->ID, '_nomination_winner_team', true);
        $nomination_date = get_post_meta($post->ID, '_nomination_date', true);
        $description = get_post_meta($post->ID, '_nomination_description', true);
        
        // Récupérer les compétitions
        $competitions = get_posts(array(
            'post_type' => 'competition',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        // Récupérer les joueurs
        $players = get_posts(array(
            'post_type' => 'player',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        // Récupérer les équipes
        $teams = get_posts(array(
            'post_type' => 'team',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        ?>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="nomination_competition"><?php _e('Compétition', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <select id="nomination_competition" name="nomination_competition" style="width: 100%;">
                        <option value=""><?php _e('Sélectionner une compétition', 'adm-hb-sports'); ?></option>
                        <?php foreach ($competitions as $comp): ?>
                            <option value="<?php echo $comp->ID; ?>" <?php selected($competition, $comp->ID); ?>>
                                <?php echo esc_html($comp->post_title); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="nomination_type"><?php _e('Type de nomination', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <select id="nomination_type" name="nomination_type" style="width: 100%;">
                        <option value=""><?php _e('Sélectionner un type', 'adm-hb-sports'); ?></option>
                        <option value="best_player" <?php selected($nomination_type, 'best_player'); ?>><?php _e('Meilleur joueur', 'adm-hb-sports'); ?></option>
                        <option value="best_goalkeeper" <?php selected($nomination_type, 'best_goalkeeper'); ?>><?php _e('Meilleur gardien', 'adm-hb-sports'); ?></option>
                        <option value="top_scorer" <?php selected($nomination_type, 'top_scorer'); ?>><?php _e('Meilleur buteur', 'adm-hb-sports'); ?></option>
                        <option value="best_team" <?php selected($nomination_type, 'best_team'); ?>><?php _e('Meilleure équipe', 'adm-hb-sports'); ?></option>
                        <option value="fair_play" <?php selected($nomination_type, 'fair_play'); ?>><?php _e('Prix du fair-play', 'adm-hb-sports'); ?></option>
                        <option value="best_coach" <?php selected($nomination_type, 'best_coach'); ?>><?php _e('Meilleur entraîneur', 'adm-hb-sports'); ?></option>
                        <option value="discovery" <?php selected($nomination_type, 'discovery'); ?>><?php _e('Révélation', 'adm-hb-sports'); ?></option>
                        <option value="other" <?php selected($nomination_type, 'other'); ?>><?php _e('Autre', 'adm-hb-sports'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="nomination_winner_player"><?php _e('Joueur gagnant', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <select id="nomination_winner_player" name="nomination_winner_player" style="width: 100%;">
                        <option value=""><?php _e('Sélectionner un joueur', 'adm-hb-sports'); ?></option>
                        <?php foreach ($players as $player): ?>
                            <option value="<?php echo $player->ID; ?>" <?php selected($winner_player, $player->ID); ?>>
                                <?php echo esc_html($player->post_title); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="nomination_winner_team"><?php _e('Équipe gagnante', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <select id="nomination_winner_team" name="nomination_winner_team" style="width: 100%;">
                        <option value=""><?php _e('Sélectionner une équipe', 'adm-hb-sports'); ?></option>
                        <?php foreach ($teams as $team): ?>
                            <option value="<?php echo $team->ID; ?>" <?php selected($winner_team, $team->ID); ?>>
                                <?php echo esc_html($team->post_title); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="nomination_date"><?php _e('Date de la nomination', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="date" id="nomination_date" name="nomination_date" 
                           value="<?php echo esc_attr($nomination_date); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="nomination_description"><?php _e('Description', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <textarea id="nomination_description" name="nomination_description" rows="4" class="large-text"><?php echo esc_textarea($description); ?></textarea>
                </td>
            </tr>
        </table>
        <?php
    }
    
    /**
     * Sauvegarder les meta boxes
     */
    public function save_meta_boxes($post_id) {
        // Vérifications de sécurité
        if (!isset($_POST['nomination_meta_box_nonce']) || 
            !wp_verify_nonce($_POST['nomination_meta_box_nonce'], 'nomination_meta_box')) {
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
            'nomination_competition',
            'nomination_type',
            'nomination_winner_player',
            'nomination_winner_team',
            'nomination_date',
            'nomination_description'
        );
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
            }
        }
    }
} 