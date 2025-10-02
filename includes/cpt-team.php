<?php
/**
 * Custom Post Type: Équipe
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Team_CPT {
    
    public function __construct() {
        add_action('init', array($this, 'register_post_type'));
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_boxes'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }
    
    /**
     * Enregistrer le Custom Post Type
     */
    public function register_post_type() {
        $labels = array(
            'name'                  => _x('Équipes', 'Post type general name', 'adm-hb-sports'),
            'singular_name'         => _x('Équipe', 'Post type singular name', 'adm-hb-sports'),
            'menu_name'             => _x('Équipes', 'Admin Menu text', 'adm-hb-sports'),
            'name_admin_bar'        => _x('Équipe', 'Add New on Toolbar', 'adm-hb-sports'),
            'add_new'               => __('Ajouter une équipe', 'adm-hb-sports'),
            'add_new_item'          => __('Ajouter une nouvelle équipe', 'adm-hb-sports'),
            'new_item'              => __('Nouvelle équipe', 'adm-hb-sports'),
            'edit_item'             => __('Modifier l\'équipe', 'adm-hb-sports'),
            'view_item'             => __('Voir l\'équipe', 'adm-hb-sports'),
            'all_items'             => __('Toutes les équipes', 'adm-hb-sports'),
            'search_items'          => __('Rechercher des équipes', 'adm-hb-sports'),
            'parent_item_colon'     => __('Équipes parentes:', 'adm-hb-sports'),
            'not_found'             => __('Aucune équipe trouvée.', 'adm-hb-sports'),
            'not_found_in_trash'    => __('Aucune équipe trouvée dans la corbeille.', 'adm-hb-sports'),
            'featured_image'        => _x('Logo de l\'équipe', 'Overrides the "Featured Image" phrase', 'adm-hb-sports'),
            'set_featured_image'    => _x('Définir le logo de l\'équipe', 'Overrides the "Set featured image" phrase', 'adm-hb-sports'),
            'remove_featured_image' => _x('Supprimer le logo de l\'équipe', 'Overrides the "Remove featured image" phrase', 'adm-hb-sports'),
            'use_featured_image'    => _x('Utiliser comme logo d\'équipe', 'Overrides the "Use as featured image" phrase', 'adm-hb-sports'),
            'archives'              => _x('Archives des équipes', 'The post type archive label', 'adm-hb-sports'),
            'insert_into_item'      => _x('Insérer dans l\'équipe', 'Overrides the "Insert into post" phrase', 'adm-hb-sports'),
            'uploaded_to_this_item' => _x('Téléchargé pour cette équipe', 'Overrides the "Uploaded to this post" phrase', 'adm-hb-sports'),
            'filter_items_list'     => _x('Filtrer la liste des équipes', 'Screen reader text for the filter links', 'adm-hb-sports'),
            'items_list_navigation' => _x('Navigation de la liste des équipes', 'Screen reader text for the pagination', 'adm-hb-sports'),
            'items_list'            => _x('Liste des équipes', 'Screen reader text for the items list', 'adm-hb-sports'),
        );
        
        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array('slug' => 'team'),
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => 6,
            'menu_icon'          => 'dashicons-groups',
            'supports'           => array('title', 'editor', 'thumbnail', 'excerpt'),
            'show_in_rest'       => true,
        );
        
        register_post_type('team', $args);
    }
    
    /**
     * Ajouter les meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'team_details',
            __('Détails de l\'équipe', 'adm-hb-sports'),
            array($this, 'render_meta_box'),
            'team',
            'normal',
            'high'
        );
        
        add_meta_box(
            'team_competitions',
            __('Compétitions', 'adm-hb-sports'),
            array($this, 'render_competitions_meta_box'),
            'team',
            'side',
            'default'
        );
    }
    
    /**
     * Rendu de la meta box principale
     */
    public function render_meta_box($post) {
        wp_nonce_field('team_meta_box', 'team_meta_box_nonce');
        
        $city = get_post_meta($post->ID, '_team_city', true);
        $club = get_post_meta($post->ID, '_team_club', true);
        $founded_year = get_post_meta($post->ID, '_team_founded_year', true);
        $coach = get_post_meta($post->ID, '_team_coach', true);
        $captain = get_post_meta($post->ID, '_team_captain', true);
        $home_venue = get_post_meta($post->ID, '_team_home_venue', true);
        $capacity = get_post_meta($post->ID, '_team_venue_capacity', true);
        $website = get_post_meta($post->ID, '_team_website', true);
        $email = get_post_meta($post->ID, '_team_email', true);
        $phone = get_post_meta($post->ID, '_team_phone', true);
        
        ?>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="team_city"><?php _e('Ville', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="text" id="team_city" name="team_city" 
                           value="<?php echo esc_attr($city); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="team_club"><?php _e('Club', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="text" id="team_club" name="team_club" 
                           value="<?php echo esc_attr($club); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="team_founded_year"><?php _e('Année de création', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="number" id="team_founded_year" name="team_founded_year" 
                           value="<?php echo esc_attr($founded_year); ?>" class="small-text" min="1800" max="<?php echo date('Y'); ?>" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="team_coach"><?php _e('Entraîneur', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="text" id="team_coach" name="team_coach" 
                           value="<?php echo esc_attr($coach); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="team_captain"><?php _e('Capitaine', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="text" id="team_captain" name="team_captain" 
                           value="<?php echo esc_attr($captain); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="team_home_venue"><?php _e('Salle d\'accueil', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="text" id="team_home_venue" name="team_home_venue" 
                           value="<?php echo esc_attr($home_venue); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="team_venue_capacity"><?php _e('Capacité de la salle', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="number" id="team_venue_capacity" name="team_venue_capacity" 
                           value="<?php echo esc_attr($capacity); ?>" class="small-text" min="0" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="team_website"><?php _e('Site web', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="url" id="team_website" name="team_website" 
                           value="<?php echo esc_attr($website); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="team_email"><?php _e('Email', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="email" id="team_email" name="team_email" 
                           value="<?php echo esc_attr($email); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="team_phone"><?php _e('Téléphone', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="tel" id="team_phone" name="team_phone" 
                           value="<?php echo esc_attr($phone); ?>" class="regular-text" />
                </td>
            </tr>
        </table>
        <?php
    }
    
    /**
     * Rendu de la meta box des compétitions
     */
    public function render_competitions_meta_box($post) {
        $competitions = get_posts(array(
            'post_type' => 'competition',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        $selected_competitions = get_post_meta($post->ID, '_team_competitions', true);
        if (!is_array($selected_competitions)) {
            $selected_competitions = array();
        }
        
        ?>
        <p><?php _e('Sélectionner les compétitions auxquelles cette équipe participe :', 'adm-hb-sports'); ?></p>
        <?php if (!empty($competitions)): ?>
            <?php foreach ($competitions as $competition): ?>
                <label style="display: block; margin-bottom: 5px;">
                    <input type="checkbox" name="team_competitions[]" 
                           value="<?php echo $competition->ID; ?>" 
                           <?php checked(in_array($competition->ID, $selected_competitions)); ?> />
                    <?php echo esc_html($competition->post_title); ?>
                </label>
            <?php endforeach; ?>
        <?php else: ?>
            <p><?php _e('Aucune compétition créée pour le moment.', 'adm-hb-sports'); ?></p>
        <?php endif; ?>
        <?php
    }
    
    /**
     * Sauvegarder les meta boxes
     */
    public function save_meta_boxes($post_id) {
        // Vérifications de sécurité
        if (!isset($_POST['team_meta_box_nonce']) || 
            !wp_verify_nonce($_POST['team_meta_box_nonce'], 'team_meta_box')) {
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
            'team_city',
            'team_club',
            'team_founded_year',
            'team_coach',
            'team_captain',
            'team_home_venue',
            'team_venue_capacity',
            'team_website',
            'team_email',
            'team_phone'
        );
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
            }
        }
        
        // Sauvegarder les compétitions sélectionnées
        if (isset($_POST['team_competitions']) && is_array($_POST['team_competitions'])) {
            $competitions = array_map('intval', $_POST['team_competitions']);
            update_post_meta($post_id, '_team_competitions', $competitions);
        } else {
            update_post_meta($post_id, '_team_competitions', array());
        }
    }
    
    /**
     * Charger les scripts admin
     */
    public function enqueue_admin_scripts($hook) {
        global $post_type;
        
        if ($post_type === 'team') {
            wp_enqueue_script(
                'team-admin',
                ADM_HB_SPORTS_PLUGIN_URL . 'assets/js/admin.js',
                array('jquery'),
                ADM_HB_SPORTS_VERSION,
                true
            );
        }
    }
} 