<?php
/**
 * Custom Post Type: Joueur
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Player_CPT {
    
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
            'name'                  => _x('Joueurs', 'Post type general name', 'adm-hb-sports'),
            'singular_name'         => _x('Joueur', 'Post type singular name', 'adm-hb-sports'),
            'menu_name'             => _x('Joueurs', 'Admin Menu text', 'adm-hb-sports'),
            'name_admin_bar'        => _x('Joueur', 'Add New on Toolbar', 'adm-hb-sports'),
            'add_new'               => __('Ajouter un joueur', 'adm-hb-sports'),
            'add_new_item'          => __('Ajouter un nouveau joueur', 'adm-hb-sports'),
            'new_item'              => __('Nouveau joueur', 'adm-hb-sports'),
            'edit_item'             => __('Modifier le joueur', 'adm-hb-sports'),
            'view_item'             => __('Voir le joueur', 'adm-hb-sports'),
            'all_items'             => __('Tous les joueurs', 'adm-hb-sports'),
            'search_items'          => __('Rechercher des joueurs', 'adm-hb-sports'),
            'parent_item_colon'     => __('Joueurs parents:', 'adm-hb-sports'),
            'not_found'             => __('Aucun joueur trouvé.', 'adm-hb-sports'),
            'not_found_in_trash'    => __('Aucun joueur trouvé dans la corbeille.', 'adm-hb-sports'),
            'featured_image'        => _x('Photo du joueur', 'Overrides the "Featured Image" phrase', 'adm-hb-sports'),
            'set_featured_image'    => _x('Définir la photo du joueur', 'Overrides the "Set featured image" phrase', 'adm-hb-sports'),
            'remove_featured_image' => _x('Supprimer la photo du joueur', 'Overrides the "Remove featured image" phrase', 'adm-hb-sports'),
            'use_featured_image'    => _x('Utiliser comme photo de joueur', 'Overrides the "Use as featured image" phrase', 'adm-hb-sports'),
            'archives'              => _x('Archives des joueurs', 'The post type archive label', 'adm-hb-sports'),
            'insert_into_item'      => _x('Insérer dans le joueur', 'Overrides the "Insert into post" phrase', 'adm-hb-sports'),
            'uploaded_to_this_item' => _x('Téléchargé pour ce joueur', 'Overrides the "Uploaded to this post" phrase', 'adm-hb-sports'),
            'filter_items_list'     => _x('Filtrer la liste des joueurs', 'Screen reader text for the filter links', 'adm-hb-sports'),
            'items_list_navigation' => _x('Navigation de la liste des joueurs', 'Screen reader text for the pagination', 'adm-hb-sports'),
            'items_list'            => _x('Liste des joueurs', 'Screen reader text for the items list', 'adm-hb-sports'),
        );
        
        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array('slug' => 'player'),
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => 7,
            'menu_icon'          => 'dashicons-admin-users',
            'supports'           => array('title', 'editor', 'thumbnail', 'excerpt'),
            'show_in_rest'       => true,
        );
        
        register_post_type('player', $args);
    }
    
    /**
     * Ajouter les meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'player_details',
            __('Informations du joueur', 'adm-hb-sports'),
            array($this, 'render_meta_box'),
            'player',
            'normal',
            'high'
        );
        
        add_meta_box(
            'player_team_competition',
            __('Équipe et Compétition', 'adm-hb-sports'),
            array($this, 'render_team_competition_meta_box'),
            'player',
            'side',
            'default'
        );
        
        add_meta_box(
            'player_statistics',
            __('Statistiques', 'adm-hb-sports'),
            array($this, 'render_statistics_meta_box'),
            'player',
            'normal',
            'default'
        );
    }
    
    /**
     * Rendu de la meta box principale
     */
    public function render_meta_box($post) {
        wp_nonce_field('player_meta_box', 'player_meta_box_nonce');
        
        $first_name = get_post_meta($post->ID, '_player_first_name', true);
        $last_name = get_post_meta($post->ID, '_player_last_name', true);
        $birth_date = get_post_meta($post->ID, '_player_birth_date', true);
        $nationality = get_post_meta($post->ID, '_player_nationality', true);
        $position = get_post_meta($post->ID, '_player_position', true);
        $jersey_number = get_post_meta($post->ID, '_player_jersey_number', true);
        $height = get_post_meta($post->ID, '_player_height', true);
        $weight = get_post_meta($post->ID, '_player_weight', true);
        $email = get_post_meta($post->ID, '_player_email', true);
        $phone = get_post_meta($post->ID, '_player_phone', true);
        $address = get_post_meta($post->ID, '_player_address', true);
        $emergency_contact = get_post_meta($post->ID, '_player_emergency_contact', true);
        
        ?>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="player_first_name"><?php _e('Prénom', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="text" id="player_first_name" name="player_first_name" 
                           value="<?php echo esc_attr($first_name); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="player_last_name"><?php _e('Nom', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="text" id="player_last_name" name="player_last_name" 
                           value="<?php echo esc_attr($last_name); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="player_birth_date"><?php _e('Date de naissance', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="date" id="player_birth_date" name="player_birth_date" 
                           value="<?php echo esc_attr($birth_date); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="player_nationality"><?php _e('Nationalité', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="text" id="player_nationality" name="player_nationality" 
                           value="<?php echo esc_attr($nationality); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="player_position"><?php _e('Poste', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <select id="player_position" name="player_position">
                        <option value=""><?php _e('Sélectionner un poste', 'adm-hb-sports'); ?></option>
                        <option value="goalkeeper" <?php selected($position, 'goalkeeper'); ?>><?php _e('Gardien de but', 'adm-hb-sports'); ?></option>
                        <option value="left_wing" <?php selected($position, 'left_wing'); ?>><?php _e('Ailier gauche', 'adm-hb-sports'); ?></option>
                        <option value="left_back" <?php selected($position, 'left_back'); ?>><?php _e('Arrière gauche', 'adm-hb-sports'); ?></option>
                        <option value="center_back" <?php selected($position, 'center_back'); ?>><?php _e('Demi-centre', 'adm-hb-sports'); ?></option>
                        <option value="right_back" <?php selected($position, 'right_back'); ?>><?php _e('Arrière droit', 'adm-hb-sports'); ?></option>
                        <option value="right_wing" <?php selected($position, 'right_wing'); ?>><?php _e('Ailier droit', 'adm-hb-sports'); ?></option>
                        <option value="pivot" <?php selected($position, 'pivot'); ?>><?php _e('Pivot', 'adm-hb-sports'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="player_jersey_number"><?php _e('Numéro de maillot', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="number" id="player_jersey_number" name="player_jersey_number" 
                           value="<?php echo esc_attr($jersey_number); ?>" class="small-text" min="1" max="99" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="player_height"><?php _e('Taille (cm)', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="number" id="player_height" name="player_height" 
                           value="<?php echo esc_attr($height); ?>" class="small-text" min="100" max="250" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="player_weight"><?php _e('Poids (kg)', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="number" id="player_weight" name="player_weight" 
                           value="<?php echo esc_attr($weight); ?>" class="small-text" min="30" max="150" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="player_email"><?php _e('Email', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="email" id="player_email" name="player_email" 
                           value="<?php echo esc_attr($email); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="player_phone"><?php _e('Téléphone', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="tel" id="player_phone" name="player_phone" 
                           value="<?php echo esc_attr($phone); ?>" class="regular-text" />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="player_address"><?php _e('Adresse', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <textarea id="player_address" name="player_address" rows="3" class="large-text"><?php echo esc_textarea($address); ?></textarea>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="player_emergency_contact"><?php _e('Contact d\'urgence', 'adm-hb-sports'); ?></label>
                </th>
                <td>
                    <input type="text" id="player_emergency_contact" name="player_emergency_contact" 
                           value="<?php echo esc_attr($emergency_contact); ?>" class="regular-text" />
                </td>
            </tr>
        </table>
        <?php
    }
    
    /**
     * Rendu de la meta box équipe et compétition
     */
    public function render_team_competition_meta_box($post) {
        // Récupérer les équipes
        $teams = get_posts(array(
            'post_type' => 'team',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        // Récupérer les compétitions
        $competitions = get_posts(array(
            'post_type' => 'competition',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        $selected_team = get_post_meta($post->ID, '_player_team', true);
        $selected_competitions = get_post_meta($post->ID, '_player_competitions', true);
        if (!is_array($selected_competitions)) {
            $selected_competitions = array();
        }
        
        ?>
        <p>
            <label for="player_team"><?php _e('Équipe :', 'adm-hb-sports'); ?></label><br>
            <select id="player_team" name="player_team" style="width: 100%;">
                <option value=""><?php _e('Sélectionner une équipe', 'adm-hb-sports'); ?></option>
                <?php foreach ($teams as $team): ?>
                    <option value="<?php echo $team->ID; ?>" <?php selected($selected_team, $team->ID); ?>>
                        <?php echo esc_html($team->post_title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        
        <p><?php _e('Compétitions :', 'adm-hb-sports'); ?></p>
        <?php if (!empty($competitions)): ?>
            <?php foreach ($competitions as $competition): ?>
                <label style="display: block; margin-bottom: 5px;">
                    <input type="checkbox" name="player_competitions[]" 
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
     * Rendu de la meta box des statistiques
     */
    public function render_statistics_meta_box($post) {
        $total_matches = get_post_meta($post->ID, '_player_total_matches', true);
        $total_goals = get_post_meta($post->ID, '_player_total_goals', true);
        $total_assists = get_post_meta($post->ID, '_player_total_assists', true);
        $total_yellow_cards = get_post_meta($post->ID, '_player_total_yellow_cards', true);
        $total_red_cards = get_post_meta($post->ID, '_player_total_red_cards', true);
        $total_suspensions = get_post_meta($post->ID, '_player_total_suspensions', true);
        $total_saves = get_post_meta($post->ID, '_player_total_saves', true);
        
        ?>
        <p><?php _e('Ces statistiques sont calculées automatiquement à partir des matchs.', 'adm-hb-sports'); ?></p>
        <table class="form-table">
            <tr>
                <th scope="row"><?php _e('Matchs joués', 'adm-hb-sports'); ?></th>
                <td><?php echo esc_html($total_matches ?: '0'); ?></td>
            </tr>
            <tr>
                <th scope="row"><?php _e('Buts marqués', 'adm-hb-sports'); ?></th>
                <td><?php echo esc_html($total_goals ?: '0'); ?></td>
            </tr>
            <tr>
                <th scope="row"><?php _e('Passes décisives', 'adm-hb-sports'); ?></th>
                <td><?php echo esc_html($total_assists ?: '0'); ?></td>
            </tr>
            <tr>
                <th scope="row"><?php _e('Cartons jaunes', 'adm-hb-sports'); ?></th>
                <td><?php echo esc_html($total_yellow_cards ?: '0'); ?></td>
            </tr>
            <tr>
                <th scope="row"><?php _e('Cartons rouges', 'adm-hb-sports'); ?></th>
                <td><?php echo esc_html($total_red_cards ?: '0'); ?></td>
            </tr>
            <tr>
                <th scope="row"><?php _e('Exclusions', 'adm-hb-sports'); ?></th>
                <td><?php echo esc_html($total_suspensions ?: '0'); ?></td>
            </tr>
            <tr>
                <th scope="row"><?php _e('Arrêts (gardien)', 'adm-hb-sports'); ?></th>
                <td><?php echo esc_html($total_saves ?: '0'); ?></td>
            </tr>
        </table>
        <?php
    }
    
    /**
     * Sauvegarder les meta boxes
     */
    public function save_meta_boxes($post_id) {
        // Vérifications de sécurité
        if (!isset($_POST['player_meta_box_nonce']) || 
            !wp_verify_nonce($_POST['player_meta_box_nonce'], 'player_meta_box')) {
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
            'player_first_name',
            'player_last_name',
            'player_birth_date',
            'player_nationality',
            'player_position',
            'player_jersey_number',
            'player_height',
            'player_weight',
            'player_email',
            'player_phone',
            'player_address',
            'player_emergency_contact'
        );
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
            }
        }
        
        // Sauvegarder l'équipe
        if (isset($_POST['player_team'])) {
            update_post_meta($post_id, '_player_team', intval($_POST['player_team']));
        }
        
        // Sauvegarder les compétitions sélectionnées
        if (isset($_POST['player_competitions']) && is_array($_POST['player_competitions'])) {
            $competitions = array_map('intval', $_POST['player_competitions']);
            update_post_meta($post_id, '_player_competitions', $competitions);
        } else {
            update_post_meta($post_id, '_player_competitions', array());
        }
    }
    
    /**
     * Charger les scripts admin
     */
    public function enqueue_admin_scripts($hook) {
        global $post_type;
        
        if ($post_type === 'player') {
            wp_enqueue_script(
                'player-admin',
                ADM_HB_SPORTS_PLUGIN_URL . 'assets/js/admin.js',
                array('jquery'),
                ADM_HB_SPORTS_VERSION,
                true
            );
        }
    }
} 