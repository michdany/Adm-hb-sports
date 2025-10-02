<?php
/**
 * Sélecteur de langue pour le frontend
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_Language_Selector {
    
    public function __construct() {
        add_action('wp_footer', array($this, 'render_language_selector'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_language_scripts'));
    }
    
    /**
     * Charger les scripts pour le sélecteur de langue
     */
    public function enqueue_language_scripts() {
        wp_enqueue_script(
            'adm-hb-sports-language-selector',
            ADM_HB_SPORTS_URL . 'assets/js/language-selector.js',
            array('jquery'),
            ADM_HB_SPORTS_VERSION,
            true
        );
        
        wp_localize_script('adm-hb-sports-language-selector', 'admHBSportsLang', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('change_language'),
            'current_lang' => $this->get_current_language(),
            'strings' => array(
                'select_language' => __('Sélectionner une langue', 'adm-hb-sports'),
                'language_changed' => __('Langue changée', 'adm-hb-sports'),
                'error_changing' => __('Erreur lors du changement de langue', 'adm-hb-sports')
            )
        ));
    }
    
    /**
     * Obtenir la langue actuelle
     */
    private function get_current_language() {
        global $adm_hb_sports_i18n;
        
        if (isset($adm_hb_sports_i18n)) {
            return $adm_hb_sports_i18n->get_current_language();
        }
        
        return 'en';
    }
    
    /**
     * Obtenir les langues supportées
     */
    private function get_supported_languages() {
        global $adm_hb_sports_i18n;
        
        if (isset($adm_hb_sports_i18n)) {
            return $adm_hb_sports_i18n->get_supported_languages();
        }
        
        return array(
            'en' => array('name' => 'English', 'native_name' => 'English', 'flag' => '🇺🇸'),
            'fr' => array('name' => 'French', 'native_name' => 'Français', 'flag' => '🇫🇷'),
            'es' => array('name' => 'Spanish', 'native_name' => 'Español', 'flag' => '🇪🇸'),
            'de' => array('name' => 'German', 'native_name' => 'Deutsch', 'flag' => '🇩🇪'),
            'pt' => array('name' => 'Portuguese', 'native_name' => 'Português', 'flag' => '🇵🇹')
        );
    }
    
    /**
     * Rendre le sélecteur de langue
     */
    public function render_language_selector() {
        $current_lang = $this->get_current_language();
        $languages = $this->get_supported_languages();
        $current_lang_info = $languages[$current_lang];
        
        ?>
        <div id="adm-hb-sports-language-selector" class="language-selector">
            <div class="language-selector-toggle">
                <span class="language-flag"><?php echo $current_lang_info['flag']; ?></span>
                <span class="language-name"><?php echo $current_lang_info['native_name']; ?></span>
                <span class="language-arrow">▼</span>
            </div>
            
            <div class="language-selector-dropdown">
                <?php foreach ($languages as $code => $info): ?>
                    <a href="#" class="language-option <?php echo $code === $current_lang ? 'active' : ''; ?>" 
                       data-lang="<?php echo esc_attr($code); ?>">
                        <span class="language-flag"><?php echo $info['flag']; ?></span>
                        <span class="language-name"><?php echo esc_html($info['native_name']); ?></span>
                        <?php if ($code === $current_lang): ?>
                            <span class="language-check">✓</span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <style>
        .language-selector {
            position: fixed;
            bottom: 20px;
            left: 20px;
            z-index: 9999;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        
        .language-selector-toggle {
            display: flex;
            align-items: center;
            gap: 8px;
            background: white;
            border: 1px solid #ddd;
            border-radius: 25px;
            padding: 8px 16px;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            min-width: 120px;
        }
        
        .language-selector-toggle:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transform: translateY(-1px);
        }
        
        .language-flag {
            font-size: 1.2em;
        }
        
        .language-name {
            font-size: 0.9em;
            font-weight: 500;
            color: #333;
        }
        
        .language-arrow {
            font-size: 0.8em;
            color: #666;
            transition: transform 0.3s ease;
        }
        
        .language-selector.active .language-arrow {
            transform: rotate(180deg);
        }
        
        .language-selector-dropdown {
            position: absolute;
            bottom: 100%;
            left: 0;
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            min-width: 150px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all 0.3s ease;
            margin-bottom: 8px;
        }
        
        .language-selector.active .language-selector-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .language-option {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            text-decoration: none;
            color: #333;
            transition: background-color 0.2s ease;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .language-option:last-child {
            border-bottom: none;
        }
        
        .language-option:hover {
            background-color: #f8f9fa;
        }
        
        .language-option.active {
            background-color: #e3f2fd;
            color: #1976d2;
        }
        
        .language-check {
            margin-left: auto;
            color: #4caf50;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .language-selector {
                bottom: 10px;
                left: 10px;
            }
            
            .language-selector-toggle {
                padding: 6px 12px;
                min-width: 100px;
            }
            
            .language-name {
                font-size: 0.8em;
            }
            
            .language-selector-dropdown {
                min-width: 120px;
            }
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            const selector = $('#adm-hb-sports-language-selector');
            const toggle = selector.find('.language-selector-toggle');
            const dropdown = selector.find('.language-selector-dropdown');
            const options = selector.find('.language-option');
            
            // Toggle dropdown
            toggle.on('click', function(e) {
                e.preventDefault();
                selector.toggleClass('active');
            });
            
            // Close dropdown when clicking outside
            $(document).on('click', function(e) {
                if (!selector.is(e.target) && selector.has(e.target).length === 0) {
                    selector.removeClass('active');
                }
            });
            
            // Language selection
            options.on('click', function(e) {
                e.preventDefault();
                
                const langCode = $(this).data('lang');
                const langName = $(this).find('.language-name').text();
                
                // Update UI immediately
                selector.find('.language-flag').text($(this).find('.language-flag').text());
                selector.find('.language-name').text(langName);
                
                // Remove active class from all options
                options.removeClass('active');
                options.find('.language-check').remove();
                
                // Add active class to selected option
                $(this).addClass('active');
                $(this).append('<span class="language-check">✓</span>');
                
                // Close dropdown
                selector.removeClass('active');
                
                // Send AJAX request
                $.ajax({
                    url: admHBSportsLang.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'change_plugin_language',
                        lang: langCode,
                        nonce: admHBSportsLang.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            // Reload page to apply new language
                            location.reload();
                        } else {
                            console.error('Error changing language:', response.data);
                        }
                    },
                    error: function() {
                        console.error('Network error when changing language');
                    }
                });
            });
        });
        </script>
        <?php
    }
} 