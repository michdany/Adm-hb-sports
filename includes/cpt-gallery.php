<?php
/**
 * Custom Post Type: Galerie
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Gallery_CPT {
    
    public function __construct() {
        add_action('init', array($this, 'register_post_type'));
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_boxes'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_get_matches_by_competition', array($this, 'ajax_get_matches_by_competition'));
    }
    
    /**
     * Enregistrer le Custom Post Type
     */
    public function register_post_type() {
        $labels = array(
            'name'                  => _x('Galeries', 'Post type general name', 'adm-hb-sports'),
            'singular_name'         => _x('Galerie', 'Post type singular name', 'adm-hb-sports'),
            'menu_name'             => _x('Galeries', 'Admin Menu text', 'adm-hb-sports'),
            'name_admin_bar'        => _x('Galerie', 'Add New on Toolbar', 'adm-hb-sports'),
            'add_new'               => __('Ajouter une galerie', 'adm-hb-sports'),
            'add_new_item'          => __('Ajouter une nouvelle galerie', 'adm-hb-sports'),
            'new_item'              => __('Nouvelle galerie', 'adm-hb-sports'),
            'edit_item'             => __('Modifier la galerie', 'adm-hb-sports'),
            'view_item'             => __('Voir la galerie', 'adm-hb-sports'),
            'all_items'             => __('Toutes les galeries', 'adm-hb-sports'),
            'search_items'          => __('Rechercher des galeries', 'adm-hb-sports'),
            'parent_item_colon'     => __('Galeries parentes:', 'adm-hb-sports'),
            'not_found'             => __('Aucune galerie trouvée.', 'adm-hb-sports'),
            'not_found_in_trash'    => __('Aucune galerie trouvée dans la corbeille.', 'adm-hb-sports'),
            'featured_image'        => _x('Image de la galerie', 'Overrides the "Featured Image" phrase', 'adm-hb-sports'),
            'set_featured_image'    => _x('Définir l\'image de la galerie', 'Overrides the "Set featured image" phrase', 'adm-hb-sports'),
            'remove_featured_image' => _x('Supprimer l\'image de la galerie', 'Overrides the "Remove featured image" phrase', 'adm-hb-sports'),
            'use_featured_image'    => _x('Utiliser comme image de galerie', 'Overrides the "Use as featured image" phrase', 'adm-hb-sports'),
            'archives'              => _x('Archives des galeries', 'The post type archive label', 'adm-hb-sports'),
            'insert_into_item'      => _x('Insérer dans la galerie', 'Overrides the "Insert into post" phrase', 'adm-hb-sports'),
            'uploaded_to_this_item' => _x('Téléchargé pour cette galerie', 'Overrides the "Uploaded to this post" phrase', 'adm-hb-sports'),
            'filter_items_list'     => _x('Filtrer la liste des galeries', 'Screen reader text for the filter links', 'adm-hb-sports'),
            'items_list_navigation' => _x('Navigation de la liste des galeries', 'Screen reader text for the pagination', 'adm-hb-sports'),
            'items_list'            => _x('Liste des galeries', 'Screen reader text for the items list', 'adm-hb-sports'),
        );
        
        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array('slug' => 'gallery'),
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => 10,
            'menu_icon'          => 'dashicons-format-gallery',
            'supports'           => array('title', 'editor', 'thumbnail', 'excerpt'),
            'show_in_rest'       => true,
        );
        
        register_post_type('gallery', $args);
    }
    
    /**
     * Ajouter les meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'gallery_details',
            __('Détails de la galerie', 'adm-hb-sports'),
            array($this, 'render_meta_box'),
            'gallery',
            'side',
            'default'
        );
        
        add_meta_box(
            'gallery_images',
            __('Images de la galerie', 'adm-hb-sports'),
            array($this, 'render_images_meta_box'),
            'gallery',
            'normal',
            'high'
        );
    }
    
    /**
     * Rendu de la meta box principale
     */
    public function render_meta_box($post) {
        wp_nonce_field('gallery_meta_box', 'gallery_meta_box_nonce');
        
        $competition = get_post_meta($post->ID, '_gallery_competition', true);
        $match_id = get_post_meta($post->ID, '_gallery_match', true);
        $gallery_type = get_post_meta($post->ID, '_gallery_type', true);
        $event_date = get_post_meta($post->ID, '_gallery_event_date', true);
        
        // Récupérer les compétitions
        $competitions = get_posts(array(
            'post_type' => 'competition',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        // Récupérer les matches de la compétition sélectionnée
        $matches = array();
        if ($competition) {
            $matches = get_posts(array(
                'post_type' => 'match',
                'post_status' => 'publish',
                'numberposts' => -1,
                'meta_query' => array(
                    array(
                        'key' => '_match_competition',
                        'value' => $competition,
                        'compare' => '='
                    ),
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
        }
        
        ?>
        <p>
            <label for="gallery_competition"><?php _e('Compétition :', 'adm-hb-sports'); ?></label><br>
            <select id="gallery_competition" name="gallery_competition" style="width: 100%;">
                <option value=""><?php _e('Sélectionner une compétition', 'adm-hb-sports'); ?></option>
                <?php foreach ($competitions as $comp): ?>
                    <option value="<?php echo $comp->ID; ?>" <?php selected($competition, $comp->ID); ?>>
                        <?php echo esc_html($comp->post_title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        
        <p>
            <label for="gallery_match"><?php _e('Match associé :', 'adm-hb-sports'); ?></label><br>
            <select id="gallery_match" name="gallery_match" style="width: 100%;">
                <option value=""><?php _e('Sélectionner un match', 'adm-hb-sports'); ?></option>
                <?php foreach ($matches as $match): ?>
                    <?php
                    $match_date = get_post_meta($match->ID, '_match_date', true);
                    $home_team = get_post_meta($match->ID, '_match_home_team', true);
                    $away_team = get_post_meta($match->ID, '_match_away_team', true);
                    $home_score = get_post_meta($match->ID, '_match_home_score', true);
                    $away_score = get_post_meta($match->ID, '_match_away_score', true);
                    $match_title = get_the_title($home_team) . ' vs ' . get_the_title($away_team);
                    if ($home_score && $away_score) {
                        $match_title .= ' (' . $home_score . '-' . $away_score . ')';
                    }
                    $match_title .= ' - ' . date_i18n('d/m/Y', strtotime($match_date));
                    ?>
                    <option value="<?php echo $match->ID; ?>" <?php selected($match_id, $match->ID); ?>>
                        <?php echo esc_html($match_title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small><?php _e('Seuls les matches terminés sont affichés', 'adm-hb-sports'); ?></small>
        </p>
        
        <p>
            <label for="gallery_type"><?php _e('Type de galerie :', 'adm-hb-sports'); ?></label><br>
            <select id="gallery_type" name="gallery_type" style="width: 100%;">
                <option value=""><?php _e('Sélectionner un type', 'adm-hb-sports'); ?></option>
                <option value="match" <?php selected($gallery_type, 'match'); ?>><?php _e('Match', 'adm-hb-sports'); ?></option>
                <option value="ceremony" <?php selected($gallery_type, 'ceremony'); ?>><?php _e('Cérémonie', 'adm-hb-sports'); ?></option>
                <option value="training" <?php selected($gallery_type, 'training'); ?>><?php _e('Entraînement', 'adm-hb-sports'); ?></option>
                <option value="event" <?php selected($gallery_type, 'event'); ?>><?php _e('Événement', 'adm-hb-sports'); ?></option>
                <option value="general" <?php selected($gallery_type, 'general'); ?>><?php _e('Général', 'adm-hb-sports'); ?></option>
            </select>
        </p>
        
        <p>
            <label for="gallery_event_date"><?php _e('Date de l\'événement :', 'adm-hb-sports'); ?></label><br>
            <input type="date" id="gallery_event_date" name="gallery_event_date" 
                   value="<?php echo esc_attr($event_date); ?>" style="width: 100%;" />
        </p>
        
        <div id="gallery-match-info" style="margin-top: 15px; padding: 10px; background: #f9f9f9; border-radius: 4px; display: none;">
            <h4><?php _e('Informations du match', 'adm-hb-sports'); ?></h4>
            <div id="match-details"></div>
        </div>
        <?php
    }
    
    /**
     * Rendu de la meta box des images
     */
    public function render_images_meta_box($post) {
        $gallery_images = get_post_meta($post->ID, '_gallery_images', true);
        if (!is_array($gallery_images)) {
            $gallery_images = array();
        }
        
        ?>
        <div class="gallery-images-container">
            <p><?php _e('Ajoutez les images de cette galerie. Vous pouvez utiliser la bibliothèque de médias WordPress ou télécharger de nouvelles images.', 'adm-hb-sports'); ?></p>
            
            <div class="gallery-images-grid" id="gallery-images-grid">
                <?php foreach ($gallery_images as $image_id): ?>
                    <?php
                    $image_url = wp_get_attachment_image_url($image_id, 'thumbnail');
                    $image_title = get_the_title($image_id);
                    ?>
                    <div class="gallery-image-item" data-image-id="<?php echo $image_id; ?>">
                        <img src="<?php echo $image_url; ?>" alt="<?php echo esc_attr($image_title); ?>" />
                        <div class="gallery-image-actions">
                            <button type="button" class="button remove-image"><?php _e('Supprimer', 'adm-hb-sports'); ?></button>
                        </div>
                        <input type="hidden" name="gallery_images[]" value="<?php echo $image_id; ?>" />
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="gallery-actions">
                <button type="button" class="button button-primary" id="add-gallery-images">
                    <?php _e('Ajouter des images', 'adm-hb-sports'); ?>
                </button>
                <button type="button" class="button" id="select-from-library">
                    <?php _e('Sélectionner depuis la bibliothèque', 'adm-hb-sports'); ?>
                </button>
            </div>
        </div>
        
        <style>
        .gallery-images-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        
        .gallery-image-item {
            position: relative;
            border: 2px solid #ddd;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .gallery-image-item img {
            width: 100%;
            height: 150px;
            object-fit: cover;
        }
        
        .gallery-image-actions {
            position: absolute;
            top: 5px;
            right: 5px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .gallery-image-item:hover .gallery-image-actions {
            opacity: 1;
        }
        
        .gallery-actions {
            margin-top: 20px;
        }
        
        .gallery-actions .button {
            margin-right: 10px;
        }
        </style>
        <?php
    }
    
    /**
     * Sauvegarder les meta boxes
     */
    public function save_meta_boxes($post_id) {
        // Vérifications de sécurité
        if (!isset($_POST['gallery_meta_box_nonce']) || 
            !wp_verify_nonce($_POST['gallery_meta_box_nonce'], 'gallery_meta_box')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Sauvegarder les champs
        if (isset($_POST['gallery_competition'])) {
            update_post_meta($post_id, '_gallery_competition', intval($_POST['gallery_competition']));
        }
        
        if (isset($_POST['gallery_match'])) {
            update_post_meta($post_id, '_gallery_match', intval($_POST['gallery_match']));
        }
        
        if (isset($_POST['gallery_type'])) {
            update_post_meta($post_id, '_gallery_type', sanitize_text_field($_POST['gallery_type']));
        }
        
        if (isset($_POST['gallery_event_date'])) {
            update_post_meta($post_id, '_gallery_event_date', sanitize_text_field($_POST['gallery_event_date']));
        }
        
        // Sauvegarder les images
        if (isset($_POST['gallery_images']) && is_array($_POST['gallery_images'])) {
            $images = array_map('intval', $_POST['gallery_images']);
            $images = array_filter($images); // Supprimer les valeurs vides
            update_post_meta($post_id, '_gallery_images', $images);
        } else {
            update_post_meta($post_id, '_gallery_images', array());
        }
    }
    
    /**
     * Enqueue les scripts admin
     */
    public function enqueue_admin_scripts($hook) {
        global $post_type;
        
        if ($post_type === 'gallery') {
            wp_enqueue_media();
            wp_enqueue_script(
                'gallery-admin',
                plugin_dir_url(__FILE__) . '../../assets/js/gallery-admin.js',
                array('jquery'),
                '1.0.0',
                true
            );
            
            wp_localize_script('gallery-admin', 'galleryAjax', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('gallery_nonce'),
                'strings' => array(
                    'selectImages' => __('Sélectionner des images', 'adm-hb-sports'),
                    'removeImage' => __('Supprimer', 'adm-hb-sports'),
                    'noMatchSelected' => __('Aucun match sélectionné', 'adm-hb-sports')
                )
            ));
        }
    }
    
    /**
     * AJAX: Récupérer les matches par compétition
     */
    public function ajax_get_matches_by_competition() {
        check_ajax_referer('gallery_nonce', 'nonce');
        
        $competition_id = intval($_POST['competition_id']);
        
        if (!$competition_id) {
            wp_die();
        }
        
        $matches = get_posts(array(
            'post_type' => 'match',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => array(
                array(
                    'key' => '_match_competition',
                    'value' => $competition_id,
                    'compare' => '='
                ),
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
        
        $response = array();
        foreach ($matches as $match) {
            $match_date = get_post_meta($match->ID, '_match_date', true);
            $home_team = get_post_meta($match->ID, '_match_home_team', true);
            $away_team = get_post_meta($match->ID, '_match_away_team', true);
            $home_score = get_post_meta($match->ID, '_match_home_score', true);
            $away_score = get_post_meta($match->ID, '_match_away_score', true);
            
            $match_title = get_the_title($home_team) . ' vs ' . get_the_title($away_team);
            if ($home_score && $away_score) {
                $match_title .= ' (' . $home_score . '-' . $away_score . ')';
            }
            $match_title .= ' - ' . date_i18n('d/m/Y', strtotime($match_date));
            
            $response[] = array(
                'id' => $match->ID,
                'title' => $match_title,
                'date' => $match_date,
                'home_team' => get_the_title($home_team),
                'away_team' => get_the_title($away_team),
                'home_score' => $home_score,
                'away_score' => $away_score
            );
        }
        
        wp_send_json($response);
    }
} 