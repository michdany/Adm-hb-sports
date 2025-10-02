<?php
/**
 * Menu d'administration
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Admin_Menu {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }
    
    /**
     * Ajouter le menu d'administration
     */
    public function add_admin_menu() {
        // Menu principal
        add_menu_page(
            __('Gestion Handball', 'adm-hb-sports'),
            __('Handball', 'adm-hb-sports'),
            'manage_options',
            'adm-hb-sports',
            array($this, 'dashboard_page'),
            'dashicons-trophy',
            20
        );
        
        // Sous-menus
        add_submenu_page(
            'adm-hb-sports',
            __('Tableau de bord', 'adm-hb-sports'),
            __('Tableau de bord', 'adm-hb-sports'),
            'manage_options',
            'adm-hb-sports',
            array($this, 'dashboard_page')
        );
        
        add_submenu_page(
            'adm-hb-sports',
            __('Gestion des groupes', 'adm-hb-sports'),
            __('Groupes', 'adm-hb-sports'),
            'manage_options',
            'adm-hb-groups',
            array($this, 'groups_page')
        );
        
        add_submenu_page(
            'adm-hb-sports',
            __('Statistiques des matchs', 'adm-hb-sports'),
            __('Statistiques', 'adm-hb-sports'),
            'manage_options',
            'match-statistics',
            array($this, 'match_statistics_page')
        );
        
        add_submenu_page(
            'adm-hb-sports',
            __('Paramètres', 'adm-hb-sports'),
            __('Paramètres', 'adm-hb-sports'),
            'manage_options',
            'adm-hb-settings',
            array($this, 'settings_page')
        );
    }
    
    /**
     * Page tableau de bord
     */
    public function dashboard_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Tableau de bord - Gestion Handball', 'adm-hb-sports'); ?></h1>
            
            <div class="adm-hb-dashboard">
                <div class="adm-hb-stats-grid">
                    <div class="adm-hb-stat-card">
                        <h3><?php _e('Compétitions', 'adm-hb-sports'); ?></h3>
                        <div class="stat-number">
                            <?php echo $this->get_competitions_count(); ?>
                        </div>
                        <a href="<?php echo admin_url('edit.php?post_type=competition'); ?>" class="button">
                            <?php _e('Gérer', 'adm-hb-sports'); ?>
                        </a>
                    </div>
                    
                    <div class="adm-hb-stat-card">
                        <h3><?php _e('Équipes', 'adm-hb-sports'); ?></h3>
                        <div class="stat-number">
                            <?php echo $this->get_teams_count(); ?>
                        </div>
                        <a href="<?php echo admin_url('edit.php?post_type=team'); ?>" class="button">
                            <?php _e('Gérer', 'adm-hb-sports'); ?>
                        </a>
                    </div>
                    
                    <div class="adm-hb-stat-card">
                        <h3><?php _e('Joueurs', 'adm-hb-sports'); ?></h3>
                        <div class="stat-number">
                            <?php echo $this->get_players_count(); ?>
                        </div>
                        <a href="<?php echo admin_url('edit.php?post_type=player'); ?>" class="button">
                            <?php _e('Gérer', 'adm-hb-sports'); ?>
                        </a>
                    </div>
                    
                    <div class="adm-hb-stat-card">
                        <h3><?php _e('Matchs', 'adm-hb-sports'); ?></h3>
                        <div class="stat-number">
                            <?php echo $this->get_matches_count(); ?>
                        </div>
                        <a href="<?php echo admin_url('edit.php?post_type=match'); ?>" class="button">
                            <?php _e('Gérer', 'adm-hb-sports'); ?>
                        </a>
                    </div>
                </div>
                
                <div class="adm-hb-recent-activity">
                    <h2><?php _e('Activité récente', 'adm-hb-sports'); ?></h2>
                    <?php $this->display_recent_activity(); ?>
                </div>
                
                <div class="adm-hb-quick-actions">
                    <h2><?php _e('Actions rapides', 'adm-hb-sports'); ?></h2>
                    <div class="quick-actions-grid">
                        <a href="<?php echo admin_url('post-new.php?post_type=competition'); ?>" class="button button-primary">
                            <?php _e('Nouvelle compétition', 'adm-hb-sports'); ?>
                        </a>
                        <a href="<?php echo admin_url('post-new.php?post_type=team'); ?>" class="button button-primary">
                            <?php _e('Nouvelle équipe', 'adm-hb-sports'); ?>
                        </a>
                        <a href="<?php echo admin_url('post-new.php?post_type=player'); ?>" class="button button-primary">
                            <?php _e('Nouveau joueur', 'adm-hb-sports'); ?>
                        </a>
                        <a href="<?php echo admin_url('post-new.php?post_type=match'); ?>" class="button button-primary">
                            <?php _e('Nouveau match', 'adm-hb-sports'); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Page de gestion des groupes
     */
    public function groups_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Gestion des groupes', 'adm-hb-sports'); ?></h1>
            
            <div class="adm-hb-groups-management">
                <div class="adm-hb-groups-form">
                    <h2><?php _e('Créer un nouveau groupe', 'adm-hb-sports'); ?></h2>
                    <form method="post" action="">
                        <?php wp_nonce_field('create_team_group', 'team_group_nonce'); ?>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="competition_id"><?php _e('Compétition', 'adm-hb-sports'); ?></label>
                                </th>
                                <td>
                                    <select id="competition_id" name="competition_id" required>
                                        <option value=""><?php _e('Sélectionner une compétition', 'adm-hb-sports'); ?></option>
                                        <?php
                                        $competitions = get_posts(array(
                                            'post_type' => 'competition',
                                            'post_status' => 'publish',
                                            'numberposts' => -1,
                                            'orderby' => 'title',
                                            'order' => 'ASC'
                                        ));
                                        
                                        foreach ($competitions as $competition) {
                                            echo '<option value="' . $competition->ID . '">' . esc_html($competition->post_title) . '</option>';
                                        }
                                        ?>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="group_name"><?php _e('Nom du groupe', 'adm-hb-sports'); ?></label>
                                </th>
                                <td>
                                    <input type="text" id="group_name" name="group_name" class="regular-text" required />
                                </td>
                            </tr>
                            <tr>
                                <th scope="row">
                                    <label for="group_order"><?php _e('Ordre', 'adm-hb-sports'); ?></label>
                                </th>
                                <td>
                                    <input type="number" id="group_order" name="group_order" class="small-text" min="1" value="1" />
                                </td>
                            </tr>
                        </table>
                        <p class="submit">
                            <input type="submit" name="create_group" class="button button-primary" value="<?php _e('Créer le groupe', 'adm-hb-sports'); ?>" />
                        </p>
                    </form>
                </div>
                
                <div class="adm-hb-groups-list">
                    <h2><?php _e('Groupes existants', 'adm-hb-sports'); ?></h2>
                    <?php $this->display_groups_list(); ?>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Page des statistiques des matchs
     */
    public function match_statistics_page() {
        $match_id = isset($_GET['match_id']) ? intval($_GET['match_id']) : 0;
        
        if ($match_id) {
            $this->display_match_statistics($match_id);
        } else {
            $this->display_matches_list();
        }
    }
    
    /**
     * Page des paramètres
     */
    public function settings_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Paramètres - Gestion Handball', 'adm-hb-sports'); ?></h1>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('adm_hb_sports_settings');
                do_settings_sections('adm_hb_sports_settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Charger les scripts admin
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'adm-hb-sports') !== false || strpos($hook, 'match-statistics') !== false) {
            wp_enqueue_style(
                'adm-hb-sports-admin',
                ADM_HB_SPORTS_PLUGIN_URL . 'assets/css/admin.css',
                array(),
                ADM_HB_SPORTS_VERSION
            );
            
            wp_enqueue_script(
                'adm-hb-sports-admin',
                ADM_HB_SPORTS_PLUGIN_URL . 'assets/js/admin.js',
                array('jquery'),
                ADM_HB_SPORTS_VERSION,
                true
            );
        }
    }
    
    /**
     * Obtenir le nombre de compétitions
     */
    private function get_competitions_count() {
        return wp_count_posts('competition')->publish;
    }
    
    /**
     * Obtenir le nombre d'équipes
     */
    private function get_teams_count() {
        return wp_count_posts('team')->publish;
    }
    
    /**
     * Obtenir le nombre de joueurs
     */
    private function get_players_count() {
        return wp_count_posts('player')->publish;
    }
    
    /**
     * Obtenir le nombre de matchs
     */
    private function get_matches_count() {
        return wp_count_posts('match')->publish;
    }
    
    /**
     * Afficher l'activité récente
     */
    private function display_recent_activity() {
        $recent_posts = get_posts(array(
            'post_type' => array('competition', 'team', 'player', 'match', 'news'),
            'post_status' => 'publish',
            'numberposts' => 10,
            'orderby' => 'date',
            'order' => 'DESC'
        ));
        
        if (empty($recent_posts)) {
            echo '<p>' . __('Aucune activité récente.', 'adm-hb-sports') . '</p>';
            return;
        }
        
        echo '<ul>';
        foreach ($recent_posts as $post) {
            $post_type_label = get_post_type_object($post->post_type)->labels->singular_name;
            echo '<li>';
            echo '<strong>' . esc_html($post->post_title) . '</strong> - ';
            echo esc_html($post_type_label) . ' - ';
            echo '<em>' . get_the_date('', $post->ID) . '</em>';
            echo '</li>';
        }
        echo '</ul>';
    }
    
    /**
     * Afficher la liste des groupes
     */
    private function display_groups_list() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'adm_hb_team_groups';
        $groups = $wpdb->get_results("SELECT * FROM $table_name ORDER BY competition_id, group_order");
        
        if (empty($groups)) {
            echo '<p>' . __('Aucun groupe créé pour le moment.', 'adm-hb-sports') . '</p>';
            return;
        }
        
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>' . __('Compétition', 'adm-hb-sports') . '</th>';
        echo '<th>' . __('Groupe', 'adm-hb-sports') . '</th>';
        echo '<th>' . __('Ordre', 'adm-hb-sports') . '</th>';
        echo '<th>' . __('Actions', 'adm-hb-sports') . '</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($groups as $group) {
            $competition = get_post($group->competition_id);
            echo '<tr>';
            echo '<td>' . esc_html($competition ? $competition->post_title : 'N/A') . '</td>';
            echo '<td>' . esc_html($group->group_name) . '</td>';
            echo '<td>' . esc_html($group->group_order) . '</td>';
            echo '<td>';
            echo '<a href="#" class="button button-small">' . __('Modifier', 'adm-hb-sports') . '</a> ';
            echo '<a href="#" class="button button-small button-link-delete">' . __('Supprimer', 'adm-hb-sports') . '</a>';
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
    }
    
    /**
     * Afficher la liste des matchs
     */
    private function display_matches_list() {
        $matches = get_posts(array(
            'post_type' => 'match',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'date',
            'order' => 'DESC'
        ));
        
        if (empty($matches)) {
            echo '<p>' . __('Aucun match trouvé.', 'adm-hb-sports') . '</p>';
            return;
        }
        
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>' . __('Match', 'adm-hb-sports') . '</th>';
        echo '<th>' . __('Date', 'adm-hb-sports') . '</th>';
        echo '<th>' . __('Statut', 'adm-hb-sports') . '</th>';
        echo '<th>' . __('Actions', 'adm-hb-sports') . '</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        foreach ($matches as $match) {
            $match_date = get_post_meta($match->ID, '_match_date', true);
            $match_status = get_post_meta($match->ID, '_match_status', true);
            
            echo '<tr>';
            echo '<td>' . esc_html($match->post_title) . '</td>';
            echo '<td>' . esc_html($match_date) . '</td>';
            echo '<td>' . esc_html($match_status) . '</td>';
            echo '<td>';
            echo '<a href="' . admin_url('admin.php?page=match-statistics&match_id=' . $match->ID) . '" class="button button-small">' . __('Statistiques', 'adm-hb-sports') . '</a>';
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
    }
    
    /**
     * Afficher les statistiques d'un match
     */
    private function display_match_statistics($match_id) {
        $match = get_post($match_id);
        if (!$match || $match->post_type !== 'match') {
            echo '<p>' . __('Match non trouvé.', 'adm-hb-sports') . '</p>';
            return;
        }
        
        echo '<div class="wrap">';
        echo '<h1>' . sprintf(__('Statistiques du match : %s', 'adm-hb-sports'), esc_html($match->post_title)) . '</h1>';
        echo '<p><a href="' . admin_url('admin.php?page=match-statistics') . '" class="button">' . __('Retour à la liste', 'adm-hb-sports') . '</a></p>';
        
        // Ici, vous pouvez ajouter le formulaire de saisie des statistiques
        echo '<p>' . __('Interface de saisie des statistiques à implémenter.', 'adm-hb-sports') . '</p>';
        
        echo '</div>';
    }
} 