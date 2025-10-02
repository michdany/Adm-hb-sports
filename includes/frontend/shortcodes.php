<?php
/**
 * Shortcodes pour le frontend
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Shortcodes {
    
    public function __construct() {
        add_shortcode('competition_home', array($this, 'competition_home_shortcode'));
        add_shortcode('competition_news', array($this, 'competition_news_shortcode'));
        add_shortcode('competition_teams', array($this, 'competition_teams_shortcode'));
        add_shortcode('competition_calendar', array($this, 'competition_calendar_shortcode'));
        add_shortcode('competition_results', array($this, 'competition_results_shortcode'));
        add_shortcode('competition_statistics', array($this, 'competition_statistics_shortcode'));
        add_shortcode('competition_gallery', array($this, 'competition_gallery_shortcode'));
        add_shortcode('competition_nomination', array($this, 'competition_nomination_shortcode'));
        
        // AJAX handlers pour les mises à jour en temps réel
        add_action('wp_ajax_get_match_updates', array($this, 'ajax_get_match_updates'));
        add_action('wp_ajax_nopriv_get_match_updates', array($this, 'ajax_get_match_updates'));
        add_action('wp_ajax_get_match_details', array($this, 'ajax_get_match_details'));
        add_action('wp_ajax_nopriv_get_match_details', array($this, 'ajax_get_match_details'));
        add_action('wp_ajax_update_match_status', array($this, 'ajax_update_match_status'));
        add_action('wp_ajax_get_gallery_images', array($this, 'ajax_get_gallery_images'));
        add_action('wp_ajax_nopriv_get_gallery_images', array($this, 'ajax_get_gallery_images'));
    }
    
    /**
     * Shortcode pour la page d'accueil de compétition
     */
    public function competition_home_shortcode($atts) {
        $atts = shortcode_atts(array(
            'competition_id' => 0
        ), $atts);
        
        if (!$atts['competition_id']) {
            return '<p>' . __('ID de compétition manquant.', 'adm-hb-sports') . '</p>';
        }
        
        $competition = get_post($atts['competition_id']);
        if (!$competition || $competition->post_type !== 'competition') {
            return '<p>' . __('Compétition non trouvée.', 'adm-hb-sports') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="competition-home">
            <div class="competition-header">
                <h1><?php echo esc_html($competition->post_title); ?></h1>
                <div class="competition-meta">
                    <?php
                    $start_date = get_post_meta($competition->ID, '_competition_start_date', true);
                    $end_date = get_post_meta($competition->ID, '_competition_end_date', true);
                    $location = get_post_meta($competition->ID, '_competition_location', true);
                    $status = get_post_meta($competition->ID, '_competition_status', true);
                    ?>
                    
                    <?php if ($start_date && $end_date): ?>
                        <div class="competition-dates">
                            <strong><?php _e('Période :', 'adm-hb-sports'); ?></strong>
                            <?php echo date_i18n('d/m/Y', strtotime($start_date)); ?> - <?php echo date_i18n('d/m/Y', strtotime($end_date)); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($location): ?>
                        <div class="competition-location">
                            <strong><?php _e('Lieu :', 'adm-hb-sports'); ?></strong>
                            <?php echo esc_html($location); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="competition-status">
                        <strong><?php _e('Statut :', 'adm-hb-sports'); ?></strong>
                        <span class="status-badge status-<?php echo esc_attr($status); ?>">
                            <?php echo $this->get_status_label($status); ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="competition-content">
                <?php echo apply_filters('the_content', $competition->post_content); ?>
            </div>
            
            <div class="competition-summary">
                <div class="summary-grid">
                    <div class="summary-item">
                        <h3><?php _e('Équipes', 'adm-hb-sports'); ?></h3>
                        <div class="summary-number"><?php echo $this->get_teams_count($competition->ID); ?></div>
                    </div>
                    
                    <div class="summary-item">
                        <h3><?php _e('Matchs', 'adm-hb-sports'); ?></h3>
                        <div class="summary-number"><?php echo $this->get_matches_count($competition->ID); ?></div>
                    </div>
                    
                    <div class="summary-item">
                        <h3><?php _e('Joueurs', 'adm-hb-sports'); ?></h3>
                        <div class="summary-number"><?php echo $this->get_players_count($competition->ID); ?></div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Shortcode pour les actualités de compétition
     */
    public function competition_news_shortcode($atts) {
        $atts = shortcode_atts(array(
            'competition_id' => 0,
            'limit' => 10
        ), $atts);
        
        if (!$atts['competition_id']) {
            return '<p>' . __('ID de compétition manquant.', 'adm-hb-sports') . '</p>';
        }
        
        $news = get_posts(array(
            'post_type' => 'news',
            'post_status' => 'publish',
            'numberposts' => $atts['limit'],
            'meta_query' => array(
                array(
                    'key' => '_news_competition',
                    'value' => $atts['competition_id'],
                    'compare' => '='
                )
            ),
            'orderby' => 'date',
            'order' => 'DESC'
        ));
        
        ob_start();
        ?>
        <div class="competition-news">
            <h2><?php _e('Actualités', 'adm-hb-sports'); ?></h2>
            
            <?php if (empty($news)): ?>
                <p><?php _e('Aucune actualité pour le moment.', 'adm-hb-sports'); ?></p>
            <?php else: ?>
                <div class="news-grid">
                    <?php foreach ($news as $article): ?>
                        <article class="news-item">
                            <?php if (has_post_thumbnail($article->ID)): ?>
                                <div class="news-image">
                                    <?php echo get_the_post_thumbnail($article->ID, 'medium'); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="news-content">
                                <h3><a href="<?php echo get_permalink($article->ID); ?>"><?php echo esc_html($article->post_title); ?></a></h3>
                                <div class="news-meta">
                                    <span class="news-date"><?php echo get_the_date('', $article->ID); ?></span>
                                    <?php
                                    $news_type = get_post_meta($article->ID, '_news_type', true);
                                    if ($news_type) {
                                        echo '<span class="news-type">' . $this->get_news_type_label($news_type) . '</span>';
                                    }
                                    ?>
                                </div>
                                <div class="news-excerpt">
                                    <?php echo wp_trim_words($article->post_excerpt ?: $article->post_content, 20); ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Shortcode pour les équipes et groupes de compétition
     */
    public function competition_teams_shortcode($atts) {
        $atts = shortcode_atts(array(
            'competition_id' => 0,
            'show_groups' => true
        ), $atts);
        
        if (!$atts['competition_id']) {
            return '<p>' . __('ID de compétition manquant.', 'adm-hb-sports') . '</p>';
        }
        
        // Récupérer les équipes de la compétition
        $teams = get_posts(array(
            'post_type' => 'team',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => array(
                array(
                    'key' => '_team_competitions',
                    'value' => $atts['competition_id'],
                    'compare' => 'LIKE'
                )
            ),
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        // Récupérer les groupes de la compétition
        $groups = get_post_meta($atts['competition_id'], '_competition_groups', true);
        if (!is_array($groups)) {
            $groups = array();
        }
        
        ob_start();
        ?>
        <div class="competition-teams">
            <h2><?php _e('Équipes participantes', 'adm-hb-sports'); ?></h2>
            
            <?php if (empty($teams)): ?>
                <p><?php _e('Aucune équipe inscrite pour le moment.', 'adm-hb-sports'); ?></p>
            <?php else: ?>
                <!-- Navigation par onglets -->
                <div class="teams-navigation">
                    <button class="teams-tab-button active" data-view="groups">
                        <?php _e('Par groupes', 'adm-hb-sports'); ?>
                    </button>
                    <button class="teams-tab-button" data-view="all">
                        <?php _e('Toutes les équipes', 'adm-hb-sports'); ?>
                    </button>
                </div>
                
                <!-- Vue par groupes -->
                <div class="teams-view teams-view-groups active">
                    <?php if (!empty($groups)): ?>
                        <div class="teams-groups">
                            <?php foreach ($groups as $group_index => $group): ?>
                                <div class="team-group">
                                    <div class="group-header">
                                        <h3><?php _e('Groupe', 'adm-hb-sports'); ?> <?php echo chr(65 + $group_index); ?></h3>
                                        <span class="group-count"><?php echo count($group['teams']); ?> <?php echo count($group['teams']) > 1 ? __('équipes', 'adm-hb-sports') : __('équipe', 'adm-hb-sports'); ?></span>
                                    </div>
                                    
                                    <div class="group-teams">
                                        <?php 
                                        $group_teams = array();
                                        foreach ($group['teams'] as $team_id) {
                                            $team_post = get_post($team_id);
                                            if ($team_post) {
                                                $group_teams[] = $team_post;
                                            }
                                        }
                                        ?>
                                        
                                        <?php if (!empty($group_teams)): ?>
                                            <div class="teams-grid">
                                                <?php foreach ($group_teams as $team): ?>
                                                    <div class="team-card">
                                                        <?php if (has_post_thumbnail($team->ID)): ?>
                                                            <div class="team-logo">
                                                                <?php echo get_the_post_thumbnail($team->ID, 'medium'); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        
                                                        <div class="team-info">
                                                            <h4><?php echo esc_html($team->post_title); ?></h4>
                                                            <?php
                                                            $city = get_post_meta($team->ID, '_team_city', true);
                                                            $club = get_post_meta($team->ID, '_team_club', true);
                                                            $coach = get_post_meta($team->ID, '_team_coach', true);
                                                            $founded_year = get_post_meta($team->ID, '_team_founded_year', true);
                                                            ?>
                                                            
                                                            <?php if ($city): ?>
                                                                <p class="team-city"><?php echo esc_html($city); ?></p>
                                                            <?php endif; ?>
                                                            
                                                            <?php if ($club): ?>
                                                                <p class="team-club"><?php echo esc_html($club); ?></p>
                                                            <?php endif; ?>
                                                            
                                                            <?php if ($coach): ?>
                                                                <p class="team-coach"><?php _e('Entraîneur :', 'adm-hb-sports'); ?> <?php echo esc_html($coach); ?></p>
                                                            <?php endif; ?>
                                                            
                                                            <?php if ($founded_year): ?>
                                                                <p class="team-founded"><?php _e('Créé en', 'adm-hb-sports'); ?> <?php echo esc_html($founded_year); ?></p>
                                                            <?php endif; ?>
                                                            
                                                            <a href="<?php echo get_permalink($team->ID); ?>" class="team-link"><?php _e('Voir l\'équipe', 'adm-hb-sports'); ?></a>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <p class="no-teams"><?php _e('Aucune équipe assignée à ce groupe.', 'adm-hb-sports'); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-groups">
                            <p><?php _e('Aucun groupe configuré pour cette compétition.', 'adm-hb-sports'); ?></p>
                            <p><?php _e('Les équipes sont affichées ci-dessous sans organisation par groupes.', 'adm-hb-sports'); ?></p>
                        </div>
                        
                        <!-- Affichage de toutes les équipes si pas de groupes -->
                        <div class="teams-grid">
                            <?php foreach ($teams as $team): ?>
                                <div class="team-card">
                                    <?php if (has_post_thumbnail($team->ID)): ?>
                                        <div class="team-logo">
                                            <?php echo get_the_post_thumbnail($team->ID, 'medium'); ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="team-info">
                                        <h4><?php echo esc_html($team->post_title); ?></h4>
                                        <?php
                                        $city = get_post_meta($team->ID, '_team_city', true);
                                        $club = get_post_meta($team->ID, '_team_club', true);
                                        $coach = get_post_meta($team->ID, '_team_coach', true);
                                        $founded_year = get_post_meta($team->ID, '_team_founded_year', true);
                                        ?>
                                        
                                        <?php if ($city): ?>
                                            <p class="team-city"><?php echo esc_html($city); ?></p>
                                        <?php endif; ?>
                                        
                                        <?php if ($club): ?>
                                            <p class="team-club"><?php echo esc_html($club); ?></p>
                                        <?php endif; ?>
                                        
                                        <?php if ($coach): ?>
                                            <p class="team-coach"><?php _e('Entraîneur :', 'adm-hb-sports'); ?> <?php echo esc_html($coach); ?></p>
                                        <?php endif; ?>
                                        
                                        <?php if ($founded_year): ?>
                                            <p class="team-founded"><?php _e('Créé en', 'adm-hb-sports'); ?> <?php echo esc_html($founded_year); ?></p>
                                        <?php endif; ?>
                                        
                                        <a href="<?php echo get_permalink($team->ID); ?>" class="team-link"><?php _e('Voir l\'équipe', 'adm-hb-sports'); ?></a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Vue toutes les équipes -->
                <div class="teams-view teams-view-all">
                    <div class="teams-grid">
                        <?php foreach ($teams as $team): ?>
                            <div class="team-card">
                                <?php if (has_post_thumbnail($team->ID)): ?>
                                    <div class="team-logo">
                                        <?php echo get_the_post_thumbnail($team->ID, 'medium'); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="team-info">
                                    <h4><?php echo esc_html($team->post_title); ?></h4>
                                    <?php
                                    $city = get_post_meta($team->ID, '_team_city', true);
                                    $club = get_post_meta($team->ID, '_team_club', true);
                                    $coach = get_post_meta($team->ID, '_team_coach', true);
                                    $founded_year = get_post_meta($team->ID, '_team_founded_year', true);
                                    ?>
                                    
                                    <?php if ($city): ?>
                                        <p class="team-city"><?php echo esc_html($city); ?></p>
                                    <?php endif; ?>
                                    
                                    <?php if ($club): ?>
                                        <p class="team-club"><?php echo esc_html($club); ?></p>
                                    <?php endif; ?>
                                    
                                    <?php if ($coach): ?>
                                        <p class="team-coach"><?php _e('Entraîneur :', 'adm-hb-sports'); ?> <?php echo esc_html($coach); ?></p>
                                    <?php endif; ?>
                                    
                                    <?php if ($founded_year): ?>
                                        <p class="team-founded"><?php _e('Créé en', 'adm-hb-sports'); ?> <?php echo esc_html($founded_year); ?></p>
                                    <?php endif; ?>
                                    
                                    <a href="<?php echo get_permalink($team->ID); ?>" class="team-link"><?php _e('Voir l\'équipe', 'adm-hb-sports'); ?></a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Shortcode pour le calendrier de compétition
     */
    public function competition_calendar_shortcode($atts) {
        $atts = shortcode_atts(array(
            'competition_id' => 0,
            'month' => '',
            'year' => ''
        ), $atts);
        
        if (!$atts['competition_id']) {
            return '<p>' . __('ID de compétition manquant.', 'adm-hb-sports') . '</p>';
        }
        
        $current_month = $atts['month'] ?: date('m');
        $current_year = $atts['year'] ?: date('Y');
        
        $matches = get_posts(array(
            'post_type' => 'match',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => array(
                array(
                    'key' => '_match_competition',
                    'value' => $atts['competition_id'],
                    'compare' => '='
                ),
                array(
                    'key' => '_match_date',
                    'value' => $current_year . '-' . $current_month . '-01',
                    'compare' => '>='
                ),
                array(
                    'key' => '_match_date',
                    'value' => $current_year . '-' . $current_month . '-31',
                    'compare' => '<='
                )
            ),
            'orderby' => 'meta_value',
            'meta_key' => '_match_date',
            'order' => 'ASC'
        ));
        
        ob_start();
        ?>
        <div class="competition-calendar">
            <h2><?php _e('Calendrier des matchs', 'adm-hb-sports'); ?></h2>
            
            <div class="calendar-navigation">
                <a href="?month=<?php echo date('m', strtotime('-1 month', strtotime($current_year . '-' . $current_month . '-01'))); ?>&year=<?php echo date('Y', strtotime('-1 month', strtotime($current_year . '-' . $current_month . '-01'))); ?>" class="calendar-nav prev">
                    <?php _e('Mois précédent', 'adm-hb-sports'); ?>
                </a>
                
                <span class="calendar-current">
                    <?php echo date_i18n('F Y', strtotime($current_year . '-' . $current_month . '-01')); ?>
                </span>
                
                <a href="?month=<?php echo date('m', strtotime('+1 month', strtotime($current_year . '-' . $current_month . '-01'))); ?>&year=<?php echo date('Y', strtotime('+1 month', strtotime($current_year . '-' . $current_month . '-01'))); ?>" class="calendar-nav next">
                    <?php _e('Mois suivant', 'adm-hb-sports'); ?>
                </a>
            </div>
            
            <?php if (empty($matches)): ?>
                <p><?php _e('Aucun match programmé pour ce mois.', 'adm-hb-sports'); ?></p>
            <?php else: ?>
                <div class="matches-list">
                    <?php foreach ($matches as $match): ?>
                        <div class="match-item" data-match-id="<?php echo $match->ID; ?>">
                            <?php
                            $match_date = get_post_meta($match->ID, '_match_date', true);
                            $match_time = get_post_meta($match->ID, '_match_time', true);
                            $home_team = get_post_meta($match->ID, '_match_home_team', true);
                            $away_team = get_post_meta($match->ID, '_match_away_team', true);
                            $venue = get_post_meta($match->ID, '_match_venue', true);
                            $status = get_post_meta($match->ID, '_match_status', true);
                            ?>
                            
                            <div class="match-date">
                                <div class="match-day"><?php echo date_i18n('d', strtotime($match_date)); ?></div>
                                <div class="match-month"><?php echo date_i18n('M', strtotime($match_date)); ?></div>
                            </div>
                            
                            <div class="match-details">
                                <div class="match-teams">
                                    <span class="team home"><?php echo get_the_title($home_team); ?></span>
                                    <span class="vs">vs</span>
                                    <span class="team away"><?php echo get_the_title($away_team); ?></span>
                                </div>
                                
                                <div class="match-info">
                                    <?php if ($match_time): ?>
                                        <span class="match-time"><?php echo $match_time; ?></span>
                                    <?php endif; ?>
                                    
                                    <?php if ($venue): ?>
                                        <span class="match-venue"><?php echo esc_html($venue); ?></span>
                                    <?php endif; ?>
                                    
                                    <span class="match-status status-<?php echo esc_attr($status); ?>">
                                        <?php echo $this->get_match_status_label($status); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Shortcode pour les résultats de compétition
     */
    public function competition_results_shortcode($atts) {
        $atts = shortcode_atts(array(
            'competition_id' => 0,
            'limit' => 20
        ), $atts);
        
        if (!$atts['competition_id']) {
            return '<p>' . __('ID de compétition manquant.', 'adm-hb-sports') . '</p>';
        }
        
        $matches = get_posts(array(
            'post_type' => 'match',
            'post_status' => 'publish',
            'numberposts' => $atts['limit'],
            'meta_query' => array(
                array(
                    'key' => '_match_competition',
                    'value' => $atts['competition_id'],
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
        
        ob_start();
        ?>
        <div class="competition-results">
            <h2><?php _e('Résultats', 'adm-hb-sports'); ?></h2>
            
            <?php if (empty($matches)): ?>
                <p><?php _e('Aucun résultat disponible pour le moment.', 'adm-hb-sports'); ?></p>
            <?php else: ?>
                <div class="results-list">
                    <?php foreach ($matches as $match): ?>
                        <div class="result-item" data-match-id="<?php echo $match->ID; ?>">
                            <?php
                            $match_date = get_post_meta($match->ID, '_match_date', true);
                            $home_team = get_post_meta($match->ID, '_match_home_team', true);
                            $away_team = get_post_meta($match->ID, '_match_away_team', true);
                            $home_score = get_post_meta($match->ID, '_match_home_score', true);
                            $away_score = get_post_meta($match->ID, '_match_away_score', true);
                            $home_half_score = get_post_meta($match->ID, '_match_home_half_score', true);
                            $away_half_score = get_post_meta($match->ID, '_match_away_half_score', true);
                            ?>
                            
                            <div class="result-date">
                                <?php echo date_i18n('d/m/Y', strtotime($match_date)); ?>
                            </div>
                            
                            <div class="result-teams">
                                <div class="team home">
                                    <span class="team-name"><?php echo get_the_title($home_team); ?></span>
                                    <span class="team-score"><?php echo $home_score ?: '0'; ?></span>
                                </div>
                                
                                <div class="result-separator">-</div>
                                
                                <div class="team away">
                                    <span class="team-score"><?php echo $away_score ?: '0'; ?></span>
                                    <span class="team-name"><?php echo get_the_title($away_team); ?></span>
                                </div>
                            </div>
                            
                            <?php if ($home_half_score && $away_half_score): ?>
                                <div class="result-half-time">
                                    <?php _e('Mi-temps :', 'adm-hb-sports'); ?> <?php echo $home_half_score; ?>-<?php echo $away_half_score; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Shortcode pour les statistiques de compétition
     */
    public function competition_statistics_shortcode($atts) {
        $atts = shortcode_atts(array(
            'competition_id' => 0
        ), $atts);
        
        if (!$atts['competition_id']) {
            return '<p>' . __('ID de compétition manquant.', 'adm-hb-sports') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="competition-statistics">
            <h2><?php _e('Statistiques', 'adm-hb-sports'); ?></h2>
            
            <div class="stats-tabs">
                <button class="tab-button active" data-tab="players"><?php _e('Joueurs', 'adm-hb-sports'); ?></button>
                <button class="tab-button" data-tab="teams"><?php _e('Équipes', 'adm-hb-sports'); ?></button>
                <button class="tab-button" data-tab="matches"><?php _e('Matchs', 'adm-hb-sports'); ?></button>
            </div>
            
            <div class="stats-content">
                <div class="tab-content active" id="players-stats">
                    <?php echo $this->get_players_statistics($atts['competition_id']); ?>
                </div>
                
                <div class="tab-content" id="teams-stats">
                    <?php echo $this->get_teams_statistics($atts['competition_id']); ?>
                </div>
                
                <div class="tab-content" id="matches-stats">
                    <?php echo $this->get_matches_statistics($atts['competition_id']); ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Shortcode pour la galerie de compétition
     */
    public function competition_gallery_shortcode($atts) {
        $atts = shortcode_atts(array(
            'competition_id' => 0,
            'limit' => 20,
            'match_id' => 0
        ), $atts);
        
        if (!$atts['competition_id']) {
            return '<p>' . __('ID de compétition manquant.', 'adm-hb-sports') . '</p>';
        }
        
        // Construire la requête meta
        $meta_query = array(
            array(
                'key' => '_gallery_competition',
                'value' => $atts['competition_id'],
                'compare' => '='
            )
        );
        
        // Si un match spécifique est demandé
        if ($atts['match_id']) {
            $meta_query[] = array(
                'key' => '_gallery_match',
                'value' => $atts['match_id'],
                'compare' => '='
            );
        }
        
        $galleries = get_posts(array(
            'post_type' => 'gallery',
            'post_status' => 'publish',
            'numberposts' => $atts['limit'],
            'meta_query' => $meta_query,
            'orderby' => 'date',
            'order' => 'DESC'
        ));
        
        ob_start();
        ?>
        <div class="competition-gallery">
            <h2><?php _e('Galerie', 'adm-hb-sports'); ?></h2>
            
            <?php if (empty($galleries)): ?>
                <p><?php _e('Aucune galerie disponible pour le moment.', 'adm-hb-sports'); ?></p>
            <?php else: ?>
                <div class="gallery-grid">
                    <?php foreach ($galleries as $gallery): ?>
                        <div class="gallery-item" data-gallery-id="<?php echo $gallery->ID; ?>">
                            <?php
                            $gallery_images = get_post_meta($gallery->ID, '_gallery_images', true);
                            $match_id = get_post_meta($gallery->ID, '_gallery_match', true);
                            $gallery_type = get_post_meta($gallery->ID, '_gallery_type', true);
                            $event_date = get_post_meta($gallery->ID, '_gallery_event_date', true);
                            
                            // Afficher la première image de la galerie
                            $first_image = null;
                            if (is_array($gallery_images) && !empty($gallery_images)) {
                                $first_image = $gallery_images[0];
                            } elseif (has_post_thumbnail($gallery->ID)) {
                                $first_image = get_post_thumbnail_id($gallery->ID);
                            }
                            ?>
                            
                            <?php if ($first_image): ?>
                                <div class="gallery-image">
                                    <a href="#" class="gallery-link" data-gallery-id="<?php echo $gallery->ID; ?>">
                                        <?php echo wp_get_attachment_image($first_image, 'medium'); ?>
                                        <?php if (is_array($gallery_images) && count($gallery_images) > 1): ?>
                                            <div class="gallery-image-count">
                                                <span>+<?php echo count($gallery_images) - 1; ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                            
                            <div class="gallery-info">
                                <h3><?php echo esc_html($gallery->post_title); ?></h3>
                                <div class="gallery-meta">
                                    <?php if ($match_id): ?>
                                        <?php
                                        $match_date = get_post_meta($match_id, '_match_date', true);
                                        $home_team = get_post_meta($match_id, '_match_home_team', true);
                                        $away_team = get_post_meta($match_id, '_match_away_team', true);
                                        $home_score = get_post_meta($match_id, '_match_home_score', true);
                                        $away_score = get_post_meta($match_id, '_match_away_score', true);
                                        ?>
                                        <div class="gallery-match-info">
                                            <span class="gallery-match-teams">
                                                <?php echo get_the_title($home_team); ?> vs <?php echo get_the_title($away_team); ?>
                                            </span>
                                            <?php if ($home_score && $away_score): ?>
                                                <span class="gallery-match-score">
                                                    <?php echo $home_score; ?> - <?php echo $away_score; ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($match_date): ?>
                                                <span class="gallery-match-date">
                                                    <?php echo date_i18n('d/m/Y', strtotime($match_date)); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($event_date): ?>
                                        <span class="gallery-date"><?php echo date_i18n('d/m/Y', strtotime($event_date)); ?></span>
                                    <?php endif; ?>
                                    
                                    <?php if ($gallery_type): ?>
                                        <span class="gallery-type"><?php echo $this->get_gallery_type_label($gallery_type); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if (is_array($gallery_images) && !empty($gallery_images)): ?>
                                    <div class="gallery-stats">
                                        <span class="gallery-image-count-text">
                                            <?php echo count($gallery_images); ?> <?php echo count($gallery_images) > 1 ? __('images', 'adm-hb-sports') : __('image', 'adm-hb-sports'); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Modal pour afficher la galerie complète -->
                <div id="gallery-modal" class="gallery-modal">
                    <div class="gallery-modal-content">
                        <div class="gallery-modal-header">
                            <h3 id="gallery-modal-title"></h3>
                            <button class="gallery-modal-close">&times;</button>
                        </div>
                        <div class="gallery-modal-body">
                            <div id="gallery-modal-images"></div>
                            <div class="gallery-modal-navigation">
                                <button class="gallery-nav-prev">&lt;</button>
                                <span class="gallery-nav-counter"></span>
                                <button class="gallery-nav-next">&gt;</button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Shortcode pour les nominations de compétition
     */
    public function competition_nomination_shortcode($atts) {
        $atts = shortcode_atts(array(
            'competition_id' => 0
        ), $atts);
        
        if (!$atts['competition_id']) {
            return '<p>' . __('ID de compétition manquant.', 'adm-hb-sports') . '</p>';
        }
        
        $nominations = get_posts(array(
            'post_type' => 'nomination',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => array(
                array(
                    'key' => '_nomination_competition',
                    'value' => $atts['competition_id'],
                    'compare' => '='
                )
            ),
            'orderby' => 'meta_value',
            'meta_key' => '_nomination_date',
            'order' => 'DESC'
        ));
        
        ob_start();
        ?>
        <div class="competition-nominations">
            <h2><?php _e('Nominations et récompenses', 'adm-hb-sports'); ?></h2>
            
            <?php if (empty($nominations)): ?>
                <p><?php _e('Aucune nomination disponible pour le moment.', 'adm-hb-sports'); ?></p>
            <?php else: ?>
                <div class="nominations-list">
                    <?php foreach ($nominations as $nomination): ?>
                        <div class="nomination-item">
                            <?php
                            $nomination_type = get_post_meta($nomination->ID, '_nomination_type', true);
                            $winner_player = get_post_meta($nomination->ID, '_nomination_winner_player', true);
                            $winner_team = get_post_meta($nomination->ID, '_nomination_winner_team', true);
                            $nomination_date = get_post_meta($nomination->ID, '_nomination_date', true);
                            ?>
                            
                            <div class="nomination-header">
                                <h3><?php echo esc_html($nomination->post_title); ?></h3>
                                <span class="nomination-type"><?php echo $this->get_nomination_type_label($nomination_type); ?></span>
                            </div>
                            
                            <div class="nomination-winner">
                                <?php if ($winner_player): ?>
                                    <div class="winner-player">
                                        <strong><?php _e('Joueur :', 'adm-hb-sports'); ?></strong>
                                        <?php echo get_the_title($winner_player); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($winner_team): ?>
                                    <div class="winner-team">
                                        <strong><?php _e('Équipe :', 'adm-hb-sports'); ?></strong>
                                        <?php echo get_the_title($winner_team); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($nomination_date): ?>
                                <div class="nomination-date">
                                    <?php echo date_i18n('d/m/Y', strtotime($nomination_date)); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="nomination-description">
                                <?php echo apply_filters('the_content', $nomination->post_content); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Obtenir le label d'un statut de compétition
     */
    private function get_status_label($status) {
        $labels = array(
            'draft' => __('Brouillon', 'adm-hb-sports'),
            'registration' => __('Inscriptions ouvertes', 'adm-hb-sports'),
            'active' => __('En cours', 'adm-hb-sports'),
            'completed' => __('Terminée', 'adm-hb-sports')
        );
        
        return isset($labels[$status]) ? $labels[$status] : $status;
    }
    
    /**
     * Obtenir le label d'un type d'actualité
     */
    private function get_news_type_label($type) {
        $labels = array(
            'general' => __('Général', 'adm-hb-sports'),
            'match' => __('Match', 'adm-hb-sports'),
            'team' => __('Équipe', 'adm-hb-sports'),
            'player' => __('Joueur', 'adm-hb-sports'),
            'announcement' => __('Annonce', 'adm-hb-sports'),
            'result' => __('Résultat', 'adm-hb-sports')
        );
        
        return isset($labels[$type]) ? $labels[$type] : $type;
    }
    
    /**
     * Obtenir le label d'un statut de match
     */
    private function get_match_status_label($status) {
        $labels = array(
            'scheduled' => __('Programmé', 'adm-hb-sports'),
            'in_progress' => __('En cours', 'adm-hb-sports'),
            'completed' => __('Terminé', 'adm-hb-sports'),
            'cancelled' => __('Annulé', 'adm-hb-sports'),
            'postponed' => __('Reporté', 'adm-hb-sports')
        );
        
        return isset($labels[$status]) ? $labels[$status] : $status;
    }
    
    /**
     * Obtenir le label d'un type de galerie
     */
    private function get_gallery_type_label($type) {
        $labels = array(
            'match' => __('Match', 'adm-hb-sports'),
            'ceremony' => __('Cérémonie', 'adm-hb-sports'),
            'training' => __('Entraînement', 'adm-hb-sports'),
            'event' => __('Événement', 'adm-hb-sports'),
            'general' => __('Général', 'adm-hb-sports')
        );
        
        return isset($labels[$type]) ? $labels[$type] : $type;
    }
    
    /**
     * Obtenir le label d'un type de nomination
     */
    private function get_nomination_type_label($type) {
        $labels = array(
            'best_player' => __('Meilleur joueur', 'adm-hb-sports'),
            'best_goalkeeper' => __('Meilleur gardien', 'adm-hb-sports'),
            'top_scorer' => __('Meilleur buteur', 'adm-hb-sports'),
            'best_team' => __('Meilleure équipe', 'adm-hb-sports'),
            'fair_play' => __('Prix du fair-play', 'adm-hb-sports'),
            'best_coach' => __('Meilleur entraîneur', 'adm-hb-sports'),
            'discovery' => __('Révélation', 'adm-hb-sports'),
            'other' => __('Autre', 'adm-hb-sports')
        );
        
        return isset($labels[$type]) ? $labels[$type] : $type;
    }
    
    /**
     * Obtenir le nombre d'équipes pour une compétition
     */
    private function get_teams_count($competition_id) {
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
    
    /**
     * Obtenir le nombre de matchs pour une compétition
     */
    private function get_matches_count($competition_id) {
        $matches = get_posts(array(
            'post_type' => 'match',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => array(
                array(
                    'key' => '_match_competition',
                    'value' => $competition_id,
                    'compare' => '='
                )
            )
        ));
        
        return count($matches);
    }
    
    /**
     * Obtenir le nombre de joueurs pour une compétition
     */
    private function get_players_count($competition_id) {
        $players = get_posts(array(
            'post_type' => 'player',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => array(
                array(
                    'key' => '_player_competitions',
                    'value' => $competition_id,
                    'compare' => 'LIKE'
                )
            )
        ));
        
        return count($players);
    }
    
    /**
     * Obtenir les statistiques des joueurs
     */
    private function get_players_statistics($competition_id) {
        // Récupérer les joueurs de la compétition
        $players = get_posts(array(
            'post_type' => 'player',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => array(
                array(
                    'key' => '_player_competitions',
                    'value' => $competition_id,
                    'compare' => 'LIKE'
                )
            )
        ));
        
        if (empty($players)) {
            return '<p>' . __('Aucun joueur trouvé pour cette compétition.', 'adm-hb-sports') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="players-statistics">
            <div class="stats-section">
                <h3><?php _e('Meilleurs buteurs', 'adm-hb-sports'); ?></h3>
                <div class="stats-table-wrapper">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th><?php _e('Pos', 'adm-hb-sports'); ?></th>
                                <th><?php _e('Joueur', 'adm-hb-sports'); ?></th>
                                <th><?php _e('Équipe', 'adm-hb-sports'); ?></th>
                                <th><?php _e('Buts', 'adm-hb-sports'); ?></th>
                                <th><?php _e('Matchs', 'adm-hb-sports'); ?></th>
                                <th><?php _e('Moyenne', 'adm-hb-sports'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $top_scorers = array();
                            foreach ($players as $player) {
                                $team_id = get_post_meta($player->ID, '_player_team', true);
                                $goals = intval(get_post_meta($player->ID, '_player_goals_' . $competition_id, true));
                                $matches = intval(get_post_meta($player->ID, '_player_matches_' . $competition_id, true));
                                
                                if ($goals > 0) {
                                    $top_scorers[] = array(
                                        'player' => $player,
                                        'team_id' => $team_id,
                                        'goals' => $goals,
                                        'matches' => $matches,
                                        'average' => $matches > 0 ? round($goals / $matches, 2) : 0
                                    );
                                }
                            }
                            
                            // Trier par buts
                            usort($top_scorers, function($a, $b) {
                                return $b['goals'] - $a['goals'];
                            });
                            
                            // Afficher les 10 meilleurs
                            $top_scorers = array_slice($top_scorers, 0, 10);
                            
                            foreach ($top_scorers as $index => $scorer):
                                $team = get_post($scorer['team_id']);
                            ?>
                                <tr class="<?php echo $index < 3 ? 'top-player' : ''; ?>">
                                    <td class="position"><?php echo $index + 1; ?></td>
                                    <td class="player-name"><?php echo esc_html($scorer['player']->post_title); ?></td>
                                    <td class="team-name"><?php echo $team ? esc_html($team->post_title) : ''; ?></td>
                                    <td class="goals"><?php echo $scorer['goals']; ?></td>
                                    <td class="matches"><?php echo $scorer['matches']; ?></td>
                                    <td class="average"><?php echo $scorer['average']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Obtenir les statistiques des équipes
     */
    private function get_teams_statistics($competition_id) {
        // Récupérer les équipes de la compétition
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
        
        if (empty($teams)) {
            return '<p>' . __('Aucune équipe trouvée pour cette compétition.', 'adm-hb-sports') . '</p>';
        }
        
        // Calculer les statistiques des équipes
        $team_stats = array();
        foreach ($teams as $team) {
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
                        'relation' => 'OR',
                        array(
                            'key' => '_match_home_team',
                            'value' => $team->ID,
                            'compare' => '='
                        ),
                        array(
                            'key' => '_match_away_team',
                            'value' => $team->ID,
                            'compare' => '='
                        )
                    )
                )
            ));
            
            $wins = 0;
            $draws = 0;
            $losses = 0;
            $goals_for = 0;
            $goals_against = 0;
            
            foreach ($matches as $match) {
                $status = get_post_meta($match->ID, '_match_status', true);
                if ($status !== 'completed') continue;
                
                $home_team = get_post_meta($match->ID, '_match_home_team', true);
                $away_team = get_post_meta($match->ID, '_match_away_team', true);
                $home_score = intval(get_post_meta($match->ID, '_match_home_score', true));
                $away_score = intval(get_post_meta($match->ID, '_match_away_score', true));
                
                if ($home_team == $team->ID) {
                    $goals_for += $home_score;
                    $goals_against += $away_score;
                    
                    if ($home_score > $away_score) {
                        $wins++;
                    } elseif ($home_score < $away_score) {
                        $losses++;
                    } else {
                        $draws++;
                    }
                } elseif ($away_team == $team->ID) {
                    $goals_for += $away_score;
                    $goals_against += $home_score;
                    
                    if ($away_score > $home_score) {
                        $wins++;
                    } elseif ($away_score < $home_score) {
                        $losses++;
                    } else {
                        $draws++;
                    }
                }
            }
            
            $team_stats[] = array(
                'team' => $team,
                'matches_played' => count($matches),
                'wins' => $wins,
                'draws' => $draws,
                'losses' => $losses,
                'goals_for' => $goals_for,
                'goals_against' => $goals_against,
                'goal_difference' => $goals_for - $goals_against,
                'points' => ($wins * 2) + $draws // 2 points pour victoire au handball
            );
        }
        
        // Trier par points
        usort($team_stats, function($a, $b) {
            if ($a['points'] !== $b['points']) {
                return $b['points'] - $a['points'];
            }
            return $b['goal_difference'] - $a['goal_difference'];
        });
        
        ob_start();
        ?>
        <div class="teams-statistics">
            <div class="stats-section">
                <h3><?php _e('Classement des équipes', 'adm-hb-sports'); ?></h3>
                <div class="stats-table-wrapper">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th><?php _e('Pos', 'adm-hb-sports'); ?></th>
                                <th><?php _e('Équipe', 'adm-hb-sports'); ?></th>
                                <th><?php _e('J', 'adm-hb-sports'); ?></th>
                                <th><?php _e('G', 'adm-hb-sports'); ?></th>
                                <th><?php _e('N', 'adm-hb-sports'); ?></th>
                                <th><?php _e('P', 'adm-hb-sports'); ?></th>
                                <th><?php _e('BP', 'adm-hb-sports'); ?></th>
                                <th><?php _e('BC', 'adm-hb-sports'); ?></th>
                                <th><?php _e('Diff', 'adm-hb-sports'); ?></th>
                                <th><?php _e('Pts', 'adm-hb-sports'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($team_stats as $index => $stat): ?>
                                <tr class="<?php echo $index < 3 ? 'top-team' : ''; ?>">
                                    <td class="position"><?php echo $index + 1; ?></td>
                                    <td class="team-name"><?php echo esc_html($stat['team']->post_title); ?></td>
                                    <td><?php echo $stat['matches_played']; ?></td>
                                    <td class="wins"><?php echo $stat['wins']; ?></td>
                                    <td class="draws"><?php echo $stat['draws']; ?></td>
                                    <td class="losses"><?php echo $stat['losses']; ?></td>
                                    <td class="goals-for"><?php echo $stat['goals_for']; ?></td>
                                    <td class="goals-against"><?php echo $stat['goals_against']; ?></td>
                                    <td class="goal-difference <?php echo $stat['goal_difference'] > 0 ? 'positive' : ($stat['goal_difference'] < 0 ? 'negative' : ''); ?>">
                                        <?php echo $stat['goal_difference']; ?>
                                    </td>
                                    <td class="points"><?php echo $stat['points']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Obtenir les statistiques des matchs
     */
    private function get_matches_statistics($competition_id) {
        // Récupérer tous les matchs de la compétition
        $matches = get_posts(array(
            'post_type' => 'match',
            'post_status' => 'publish',
            'numberposts' => -1,
            'meta_query' => array(
                array(
                    'key' => '_match_competition',
                    'value' => $competition_id,
                    'compare' => '='
                )
            )
        ));
        
        if (empty($matches)) {
            return '<p>' . __('Aucun match trouvé pour cette compétition.', 'adm-hb-sports') . '</p>';
        }
        
        $total_matches = count($matches);
        $completed_matches = 0;
        $total_goals = 0;
        $home_wins = 0;
        $away_wins = 0;
        $draws = 0;
        
        foreach ($matches as $match) {
            $status = get_post_meta($match->ID, '_match_status', true);
            if ($status === 'completed') {
                $completed_matches++;
                
                $home_score = intval(get_post_meta($match->ID, '_match_home_score', true));
                $away_score = intval(get_post_meta($match->ID, '_match_away_score', true));
                
                $total_goals += $home_score + $away_score;
                
                if ($home_score > $away_score) {
                    $home_wins++;
                } elseif ($away_score > $home_score) {
                    $away_wins++;
                } else {
                    $draws++;
                }
            }
        }
        
        $avg_goals = $completed_matches > 0 ? round($total_goals / $completed_matches, 1) : 0;
        
        ob_start();
        ?>
        <div class="matches-statistics">
            <div class="stats-summary">
                <div class="stat-card">
                    <h4><?php _e('Total matchs', 'adm-hb-sports'); ?></h4>
                    <div class="stat-number"><?php echo $total_matches; ?></div>
                </div>
                
                <div class="stat-card">
                    <h4><?php _e('Matchs terminés', 'adm-hb-sports'); ?></h4>
                    <div class="stat-number"><?php echo $completed_matches; ?></div>
                </div>
                
                <div class="stat-card">
                    <h4><?php _e('Buts totaux', 'adm-hb-sports'); ?></h4>
                    <div class="stat-number"><?php echo $total_goals; ?></div>
                </div>
                
                <div class="stat-card">
                    <h4><?php _e('Moyenne buts/match', 'adm-hb-sports'); ?></h4>
                    <div class="stat-number"><?php echo $avg_goals; ?></div>
                </div>
            </div>
            
            <div class="stats-section">
                <h3><?php _e('Répartition des résultats', 'adm-hb-sports'); ?></h3>
                <div class="results-distribution">
                    <div class="result-item">
                        <span class="result-label"><?php _e('Victoires domicile', 'adm-hb-sports'); ?></span>
                        <span class="result-value"><?php echo $home_wins; ?></span>
                    </div>
                    
                    <div class="result-item">
                        <span class="result-label"><?php _e('Victoires extérieur', 'adm-hb-sports'); ?></span>
                        <span class="result-value"><?php echo $away_wins; ?></span>
                    </div>
                    
                    <div class="result-item">
                        <span class="result-label"><?php _e('Nuls', 'adm-hb-sports'); ?></span>
                        <span class="result-value"><?php echo $draws; ?></span>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * AJAX handler pour obtenir les mises à jour des matchs
     */
    public function ajax_get_match_updates() {
        check_ajax_referer('adm_hb_sports_nonce', 'nonce');
        
        $match_ids = isset($_POST['match_ids']) ? array_map('intval', $_POST['match_ids']) : array();
        
        if (empty($match_ids)) {
            wp_send_json_error('Aucun ID de match fourni');
        }
        
        $updates = array();
        
        foreach ($match_ids as $match_id) {
            $match = get_post($match_id);
            if (!$match || $match->post_type !== 'match') {
                continue;
            }
            
            $status = get_post_meta($match_id, '_match_status', true);
            $home_score = get_post_meta($match_id, '_match_home_score', true);
            $away_score = get_post_meta($match_id, '_match_away_score', true);
            $home_half_score = get_post_meta($match_id, '_match_home_half_score', true);
            $away_half_score = get_post_meta($match_id, '_match_away_half_score', true);
            
            // Vérifier si le statut a changé depuis la dernière vérification
            $last_status = isset($_POST['last_status'][$match_id]) ? $_POST['last_status'][$match_id] : '';
            $status_changed = ($last_status !== $status);
            
            $update = array(
                'match_id' => $match_id,
                'match_title' => $match->post_title,
                'status' => $status,
                'status_changed' => $status_changed,
                'scores' => array(
                    'home_score' => $home_score,
                    'away_score' => $away_score,
                    'half_time' => array(
                        'home' => $home_half_score,
                        'away' => $away_half_score
                    )
                )
            );
            
            $updates[] = $update;
        }
        
        wp_send_json_success(array('updates' => $updates));
    }
    
    /**
     * AJAX handler pour obtenir les détails d'un match
     */
    public function ajax_get_match_details() {
        check_ajax_referer('adm_hb_sports_nonce', 'nonce');
        
        $match_id = isset($_POST['match_id']) ? intval($_POST['match_id']) : 0;
        
        if (!$match_id) {
            wp_send_json_error('ID de match manquant');
        }
        
        $match = get_post($match_id);
        if (!$match || $match->post_type !== 'match') {
            wp_send_json_error('Match non trouvé');
        }
        
        // Récupérer toutes les données du match
        $match_date = get_post_meta($match_id, '_match_date', true);
        $match_time = get_post_meta($match_id, '_match_time', true);
        $venue = get_post_meta($match_id, '_match_venue', true);
        $referee = get_post_meta($match_id, '_match_referee', true);
        $match_type = get_post_meta($match_id, '_match_type', true);
        $round = get_post_meta($match_id, '_match_round', true);
        $group = get_post_meta($match_id, '_match_group', true);
        $status = get_post_meta($match_id, '_match_status', true);
        $notes = get_post_meta($match_id, '_match_notes', true);
        
        $home_team = get_post_meta($match_id, '_match_home_team', true);
        $away_team = get_post_meta($match_id, '_match_away_team', true);
        $home_score = get_post_meta($match_id, '_match_home_score', true);
        $away_score = get_post_meta($match_id, '_match_away_score', true);
        $home_half_score = get_post_meta($match_id, '_match_home_half_score', true);
        $away_half_score = get_post_meta($match_id, '_match_away_half_score', true);
        $home_penalties = get_post_meta($match_id, '_match_home_penalties', true);
        $away_penalties = get_post_meta($match_id, '_match_away_penalties', true);
        $overtime = get_post_meta($match_id, '_match_overtime', true);
        $penalties = get_post_meta($match_id, '_match_penalties', true);
        
        ob_start();
        ?>
        <div class="match-details-content">
            <div class="match-details-header">
                <h2><?php echo esc_html($match->post_title); ?></h2>
                
                <div class="match-details-teams">
                    <div class="team home">
                        <?php if (has_post_thumbnail($home_team)): ?>
                            <?php echo get_the_post_thumbnail($home_team, 'thumbnail'); ?>
                        <?php endif; ?>
                        <span><?php echo get_the_title($home_team); ?></span>
                    </div>
                    
                    <div class="match-details-score">
                        <?php echo $home_score ?: '0'; ?> - <?php echo $away_score ?: '0'; ?>
                    </div>
                    
                    <div class="team away">
                        <span><?php echo get_the_title($away_team); ?></span>
                        <?php if (has_post_thumbnail($away_team)): ?>
                            <?php echo get_the_post_thumbnail($away_team, 'thumbnail'); ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="match-status-badge status-<?php echo esc_attr($status); ?>">
                    <?php echo $this->get_match_status_label($status); ?>
                </div>
            </div>
            
            <div class="match-details-info">
                <?php if ($match_date): ?>
                    <div class="match-details-info-item">
                        <h4><?php _e('Date', 'adm-hb-sports'); ?></h4>
                        <p><?php echo date_i18n('l j F Y', strtotime($match_date)); ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if ($match_time): ?>
                    <div class="match-details-info-item">
                        <h4><?php _e('Heure', 'adm-hb-sports'); ?></h4>
                        <p><?php echo $match_time; ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if ($venue): ?>
                    <div class="match-details-info-item">
                        <h4><?php _e('Lieu', 'adm-hb-sports'); ?></h4>
                        <p><?php echo esc_html($venue); ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if ($referee): ?>
                    <div class="match-details-info-item">
                        <h4><?php _e('Arbitre', 'adm-hb-sports'); ?></h4>
                        <p><?php echo esc_html($referee); ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if ($match_type): ?>
                    <div class="match-details-info-item">
                        <h4><?php _e('Type de match', 'adm-hb-sports'); ?></h4>
                        <p><?php echo $this->get_match_type_label($match_type); ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if ($round): ?>
                    <div class="match-details-info-item">
                        <h4><?php _e('Tour', 'adm-hb-sports'); ?></h4>
                        <p><?php echo esc_html($round); ?></p>
                    </div>
                <?php endif; ?>
                
                <?php if ($group): ?>
                    <div class="match-details-info-item">
                        <h4><?php _e('Groupe', 'adm-hb-sports'); ?></h4>
                        <p><?php echo esc_html($group); ?></p>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if ($home_half_score && $away_half_score): ?>
                <div class="match-details-info-item">
                    <h4><?php _e('Score mi-temps', 'adm-hb-sports'); ?></h4>
                    <p><?php echo $home_half_score; ?> - <?php echo $away_half_score; ?></p>
                </div>
            <?php endif; ?>
            
            <?php if ($overtime): ?>
                <div class="match-details-info-item">
                    <h4><?php _e('Prolongations', 'adm-hb-sports'); ?></h4>
                    <p><?php _e('Oui', 'adm-hb-sports'); ?></p>
                </div>
            <?php endif; ?>
            
            <?php if ($penalties && $home_penalties && $away_penalties): ?>
                <div class="match-details-info-item">
                    <h4><?php _e('Tirs au but', 'adm-hb-sports'); ?></h4>
                    <p><?php echo $home_penalties; ?> - <?php echo $away_penalties; ?></p>
                </div>
            <?php endif; ?>
            
            <?php if ($notes): ?>
                <div class="match-details-info-item">
                    <h4><?php _e('Notes', 'adm-hb-sports'); ?></h4>
                    <p><?php echo esc_html($notes); ?></p>
                </div>
            <?php endif; ?>
        </div>
        <?php
        
        $html = ob_get_clean();
        wp_send_json_success(array('html' => $html));
    }
    
    /**
     * AJAX handler pour mettre à jour le statut d'un match
     */
    public function ajax_update_match_status() {
        check_ajax_referer('adm_hb_sports_nonce', 'nonce');
        
        // Vérifier les permissions (admin seulement)
        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Permissions insuffisantes');
        }
        
        $match_id = isset($_POST['match_id']) ? intval($_POST['match_id']) : 0;
        $status = isset($_POST['status']) ? sanitize_text_field($_POST['status']) : '';
        
        if (!$match_id || !$status) {
            wp_send_json_error('Données manquantes');
        }
        
        $match = get_post($match_id);
        if (!$match || $match->post_type !== 'match') {
            wp_send_json_error('Match non trouvé');
        }
        
        // Mettre à jour le statut
        $old_status = get_post_meta($match_id, '_match_status', true);
        update_post_meta($match_id, '_match_status', $status);
        
        // Log du changement
        $this->log_status_change($match_id, $old_status, $status);
        
        wp_send_json_success(array(
            'message' => 'Statut mis à jour avec succès',
            'old_status' => $old_status,
            'new_status' => $status
        ));
    }
    
    /**
     * Logger les changements de statut
     */
    private function log_status_change($match_id, $old_status, $new_status) {
        $log_entry = array(
            'match_id' => $match_id,
            'old_status' => $old_status,
            'new_status' => $new_status,
            'user_id' => get_current_user_id(),
            'timestamp' => current_time('mysql'),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? ''
        );
        
        $logs = get_option('adm_hb_sports_status_logs', array());
        $logs[] = $log_entry;
        
        // Garder seulement les 100 derniers logs
        if (count($logs) > 100) {
            $logs = array_slice($logs, -100);
        }
        
        update_option('adm_hb_sports_status_logs', $logs);
    }
    
    /**
     * AJAX: Récupérer les images d'une galerie
     */
    public function ajax_get_gallery_images() {
        check_ajax_referer('gallery_nonce', 'nonce');
        
        $gallery_id = intval($_POST['gallery_id']);
        
        if (!$gallery_id) {
            wp_send_json_error('ID de galerie manquant');
        }
        
        $gallery = get_post($gallery_id);
        if (!$gallery || $gallery->post_type !== 'gallery') {
            wp_send_json_error('Galerie non trouvée');
        }
        
        $gallery_images = get_post_meta($gallery_id, '_gallery_images', true);
        $match_id = get_post_meta($gallery_id, '_gallery_match', true);
        
        if (!is_array($gallery_images)) {
            $gallery_images = array();
        }
        
        $images_data = array();
        foreach ($gallery_images as $image_id) {
            $image_url = wp_get_attachment_image_url($image_id, 'large');
            $image_full_url = wp_get_attachment_image_url($image_id, 'full');
            $image_title = get_the_title($image_id);
            $image_alt = get_post_meta($image_id, '_wp_attachment_image_alt', true);
            
            if ($image_url) {
                $images_data[] = array(
                    'id' => $image_id,
                    'url' => $image_url,
                    'full_url' => $image_full_url,
                    'title' => $image_title,
                    'alt' => $image_alt
                );
            }
        }
        
        // Informations du match associé
        $match_info = null;
        if ($match_id) {
            $match_date = get_post_meta($match_id, '_match_date', true);
            $home_team = get_post_meta($match_id, '_match_home_team', true);
            $away_team = get_post_meta($match_id, '_match_away_team', true);
            $home_score = get_post_meta($match_id, '_match_home_score', true);
            $away_score = get_post_meta($match_id, '_match_away_score', true);
            
            $match_info = array(
                'id' => $match_id,
                'date' => $match_date,
                'home_team' => get_the_title($home_team),
                'away_team' => get_the_title($away_team),
                'home_score' => $home_score,
                'away_score' => $away_score,
                'title' => get_the_title($home_team) . ' vs ' . get_the_title($away_team)
            );
        }
        
        wp_send_json_success(array(
            'gallery_title' => $gallery->post_title,
            'gallery_description' => $gallery->post_content,
            'images' => $images_data,
            'match_info' => $match_info,
            'total_images' => count($images_data)
        ));
    }
    
    /**
     * Obtenir le label d'un type de match
     */
    private function get_match_type_label($type) {
        $labels = array(
            'group' => __('Groupe', 'adm-hb-sports'),
            'quarter_final' => __('Quart de finale', 'adm-hb-sports'),
            'semi_final' => __('Demi-finale', 'adm-hb-sports'),
            'final' => __('Finale', 'adm-hb-sports'),
            'consolation' => __('Match de consolation', 'adm-hb-sports'),
            'classification' => __('Match de classement', 'adm-hb-sports')
        );
        
        return isset($labels[$type]) ? $labels[$type] : $type;
    }
} 