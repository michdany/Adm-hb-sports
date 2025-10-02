<?php
/**
 * Custom Post Type: Actualités
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_News_CPT {
    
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
            'name'                  => _x('Actualités', 'Post type general name', 'adm-hb-sports'),
            'singular_name'         => _x('Actualité', 'Post type singular name', 'adm-hb-sports'),
            'menu_name'             => _x('Actualités', 'Admin Menu text', 'adm-hb-sports'),
            'name_admin_bar'        => _x('Actualité', 'Add New on Toolbar', 'adm-hb-sports'),
            'add_new'               => __('Ajouter une actualité', 'adm-hb-sports'),
            'add_new_item'          => __('Ajouter une nouvelle actualité', 'adm-hb-sports'),
            'new_item'              => __('Nouvelle actualité', 'adm-hb-sports'),
            'edit_item'             => __('Modifier l\'actualité', 'adm-hb-sports'),
            'view_item'             => __('Voir l\'actualité', 'adm-hb-sports'),
            'all_items'             => __('Toutes les actualités', 'adm-hb-sports'),
            'search_items'          => __('Rechercher des actualités', 'adm-hb-sports'),
            'parent_item_colon'     => __('Actualités parentes:', 'adm-hb-sports'),
            'not_found'             => __('Aucune actualité trouvée.', 'adm-hb-sports'),
            'not_found_in_trash'    => __('Aucune actualité trouvée dans la corbeille.', 'adm-hb-sports'),
            'featured_image'        => _x('Image de l\'actualité', 'Overrides the "Featured Image" phrase', 'adm-hb-sports'),
            'set_featured_image'    => _x('Définir l\'image de l\'actualité', 'Overrides the "Set featured image" phrase', 'adm-hb-sports'),
            'remove_featured_image' => _x('Supprimer l\'image de l\'actualité', 'Overrides the "Remove featured image" phrase', 'adm-hb-sports'),
            'use_featured_image'    => _x('Utiliser comme image d\'actualité', 'Overrides the "Use as featured image" phrase', 'adm-hb-sports'),
            'archives'              => _x('Archives des actualités', 'The post type archive label', 'adm-hb-sports'),
            'insert_into_item'      => _x('Insérer dans l\'actualité', 'Overrides the "Insert into post" phrase', 'adm-hb-sports'),
            'uploaded_to_this_item' => _x('Téléchargé pour cette actualité', 'Overrides the "Uploaded to this post" phrase', 'adm-hb-sports'),
            'filter_items_list'     => _x('Filtrer la liste des actualités', 'Screen reader text for the filter links', 'adm-hb-sports'),
            'items_list_navigation' => _x('Navigation de la liste des actualités', 'Screen reader text for the pagination', 'adm-hb-sports'),
            'items_list'            => _x('Liste des actualités', 'Screen reader text for the items list', 'adm-hb-sports'),
        );
        
        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array('slug' => 'news'),
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => 9,
            'menu_icon'          => 'dashicons-megaphone',
            'supports'           => array('title', 'editor', 'thumbnail', 'excerpt', 'author', 'comments'),
            'show_in_rest'       => true,
        );
        
        register_post_type('news', $args);
    }
    
    /**
     * Ajouter les meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'news_details',
            __('Détails de l\'actualité', 'adm-hb-sports'),
            array($this, 'render_meta_box'),
            'news',
            'side',
            'default'
        );
    }
    
    /**
     * Rendu de la meta box
     */
    public function render_meta_box($post) {
        wp_nonce_field('news_meta_box', 'news_meta_box_nonce');
        
        $competition = get_post_meta($post->ID, '_news_competition', true);
        $news_type = get_post_meta($post->ID, '_news_type', true);
        $featured = get_post_meta($post->ID, '_news_featured', true);
        
        // Récupérer les compétitions
        $competitions = get_posts(array(
            'post_type' => 'competition',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        ?>
        <p>
            <label for="news_competition"><?php _e('Compétition :', 'adm-hb-sports'); ?></label><br>
            <select id="news_competition" name="news_competition" style="width: 100%;">
                <option value=""><?php _e('Sélectionner une compétition', 'adm-hb-sports'); ?></option>
                <?php foreach ($competitions as $comp): ?>
                    <option value="<?php echo $comp->ID; ?>" <?php selected($competition, $comp->ID); ?>>
                        <?php echo esc_html($comp->post_title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        
        <p>
            <label for="news_type"><?php _e('Type d\'actualité :', 'adm-hb-sports'); ?></label><br>
            <select id="news_type" name="news_type" style="width: 100%;">
                <option value=""><?php _e('Sélectionner un type', 'adm-hb-sports'); ?></option>
                <option value="general" <?php selected($news_type, 'general'); ?>><?php _e('Général', 'adm-hb-sports'); ?></option>
                <option value="match" <?php selected($news_type, 'match'); ?>><?php _e('Match', 'adm-hb-sports'); ?></option>
                <option value="team" <?php selected($news_type, 'team'); ?>><?php _e('Équipe', 'adm-hb-sports'); ?></option>
                <option value="player" <?php selected($news_type, 'player'); ?>><?php _e('Joueur', 'adm-hb-sports'); ?></option>
                <option value="announcement" <?php selected($news_type, 'announcement'); ?>><?php _e('Annonce', 'adm-hb-sports'); ?></option>
                <option value="result" <?php selected($news_type, 'result'); ?>><?php _e('Résultat', 'adm-hb-sports'); ?></option>
            </select>
        </p>
        
        <p>
            <input type="checkbox" id="news_featured" name="news_featured" value="1" <?php checked($featured, '1'); ?> />
            <label for="news_featured"><?php _e('Actualité en vedette', 'adm-hb-sports'); ?></label>
        </p>
        <?php
    }
    
    /**
     * Sauvegarder les meta boxes
     */
    public function save_meta_boxes($post_id) {
        // Vérifications de sécurité
        if (!isset($_POST['news_meta_box_nonce']) || 
            !wp_verify_nonce($_POST['news_meta_box_nonce'], 'news_meta_box')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Sauvegarder les champs
        if (isset($_POST['news_competition'])) {
            update_post_meta($post_id, '_news_competition', intval($_POST['news_competition']));
        }
        
        if (isset($_POST['news_type'])) {
            update_post_meta($post_id, '_news_type', sanitize_text_field($_POST['news_type']));
        }
        
        // Sauvegarder la checkbox
        $featured = isset($_POST['news_featured']) ? '1' : '0';
        update_post_meta($post_id, '_news_featured', $featured);
    }
} 