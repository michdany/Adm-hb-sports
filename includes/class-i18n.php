<?php
/**
 * Gestion de l'internationalisation du plugin Adm HB Sports
 */

if (!defined('ABSPATH')) {
    exit;
}

class AdmHBSports_I18n {
    
    /**
     * Langues supportées
     */
    private $supported_languages = array(
        'en' => array(
            'name' => 'English',
            'native_name' => 'English',
            'flag' => '🇺🇸',
            'locale' => 'en_US'
        ),
        'fr' => array(
            'name' => 'French',
            'native_name' => 'Français',
            'flag' => '🇫🇷',
            'locale' => 'fr_FR'
        ),
        'es' => array(
            'name' => 'Spanish',
            'native_name' => 'Español',
            'flag' => '🇪🇸',
            'locale' => 'es_ES'
        ),
        'de' => array(
            'name' => 'German',
            'native_name' => 'Deutsch',
            'flag' => '🇩🇪',
            'locale' => 'de_DE'
        ),
        'pt' => array(
            'name' => 'Portuguese',
            'native_name' => 'Português',
            'flag' => '🇵🇹',
            'locale' => 'pt_PT'
        )
    );
    
    public function __construct() {
        add_action('init', array($this, 'load_plugin_textdomain'));
        add_action('admin_init', array($this, 'add_language_selector'));
        add_action('wp_ajax_change_plugin_language', array($this, 'ajax_change_language'));
        add_action('wp_ajax_nopriv_change_plugin_language', array($this, 'ajax_change_language'));
        add_filter('plugin_locale', array($this, 'set_plugin_locale'), 10, 2);
    }
    
    /**
     * Charger le domaine de texte du plugin
     */
    public function load_plugin_textdomain() {
        $locale = $this->get_current_language();
        
        load_plugin_textdomain(
            'adm-hb-sports',
            false,
            dirname(plugin_basename(ADM_HB_SPORTS_FILE)) . '/languages',
            'adm-hb-sports'
        );
        
        // Charger les traductions spécifiques au plugin
        $this->load_custom_translations($locale);
    }
    
    /**
     * Charger les traductions personnalisées
     */
    private function load_custom_translations($locale) {
        $translations_file = ADM_HB_SPORTS_PATH . 'languages/' . $locale . '.php';
        
        if (file_exists($translations_file)) {
            include_once $translations_file;
        }
    }
    
    /**
     * Obtenir la langue actuelle
     */
    public function get_current_language() {
        // Vérifier d'abord la session utilisateur
        if (isset($_SESSION['adm_hb_sports_language'])) {
            return $_SESSION['adm_hb_sports_language'];
        }
        
        // Vérifier les cookies
        if (isset($_COOKIE['adm_hb_sports_language'])) {
            return $_COOKIE['adm_hb_sports_language'];
        }
        
        // Utiliser la langue WordPress par défaut
        $wp_locale = get_locale();
        $lang_code = substr($wp_locale, 0, 2);
        
        // Vérifier si la langue WordPress est supportée
        if (isset($this->supported_languages[$lang_code])) {
            return $lang_code;
        }
        
        // Retourner l'anglais par défaut
        return 'en';
    }
    
    /**
     * Obtenir toutes les langues supportées
     */
    public function get_supported_languages() {
        return $this->supported_languages;
    }
    
    /**
     * Obtenir les informations d'une langue
     */
    public function get_language_info($lang_code) {
        return isset($this->supported_languages[$lang_code]) 
            ? $this->supported_languages[$lang_code] 
            : $this->supported_languages['en'];
    }
    
    /**
     * Définir la langue du plugin
     */
    public function set_language($lang_code) {
        if (!isset($this->supported_languages[$lang_code])) {
            return false;
        }
        
        // Définir la session
        if (!session_id()) {
            session_start();
        }
        $_SESSION['adm_hb_sports_language'] = $lang_code;
        
        // Définir le cookie (1 an)
        setcookie('adm_hb_sports_language', $lang_code, time() + (365 * 24 * 60 * 60), '/');
        
        return true;
    }
    
    /**
     * Ajouter le sélecteur de langue dans l'admin
     */
    public function add_language_selector() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        add_action('admin_bar_menu', array($this, 'add_admin_bar_language_selector'), 999);
        add_action('admin_notices', array($this, 'add_language_notice'));
    }
    
    /**
     * Ajouter le sélecteur dans la barre d'administration
     */
    public function add_admin_bar_language_selector($wp_admin_bar) {
        $current_lang = $this->get_current_language();
        $lang_info = $this->get_language_info($current_lang);
        
        $wp_admin_bar->add_menu(array(
            'id' => 'adm-hb-sports-language',
            'title' => $lang_info['flag'] . ' ' . $lang_info['native_name'],
            'href' => '#',
            'meta' => array(
                'title' => __('Changer la langue du plugin', 'adm-hb-sports')
            )
        ));
        
        foreach ($this->supported_languages as $code => $info) {
            $wp_admin_bar->add_menu(array(
                'parent' => 'adm-hb-sports-language',
                'id' => 'adm-hb-sports-language-' . $code,
                'title' => $info['flag'] . ' ' . $info['native_name'],
                'href' => wp_nonce_url(admin_url('admin-ajax.php?action=change_plugin_language&lang=' . $code), 'change_language'),
                'meta' => array(
                    'title' => sprintf(__('Changer vers %s', 'adm-hb-sports'), $info['native_name'])
                )
            ));
        }
    }
    
    /**
     * Ajouter une notice de langue dans l'admin
     */
    public function add_language_notice() {
        $current_lang = $this->get_current_language();
        $lang_info = $this->get_language_info($current_lang);
        
        if ($current_lang !== 'en') {
            echo '<div class="notice notice-info is-dismissible">';
            echo '<p>' . sprintf(
                __('Plugin Adm HB Sports : Langue actuelle : %s %s', 'adm-hb-sports'),
                $lang_info['flag'],
                $lang_info['native_name']
            ) . '</p>';
            echo '</div>';
        }
    }
    
    /**
     * AJAX handler pour changer la langue
     */
    public function ajax_change_language() {
        check_ajax_referer('change_language', 'nonce');
        
        $lang_code = isset($_GET['lang']) ? sanitize_text_field($_GET['lang']) : '';
        
        if ($this->set_language($lang_code)) {
            $lang_info = $this->get_language_info($lang_code);
            
            wp_redirect(admin_url('admin.php?page=adm-hb-sports&language_changed=1&lang=' . $lang_code));
            exit;
        } else {
            wp_die(__('Langue non supportée', 'adm-hb-sports'));
        }
    }
    
    /**
     * Définir la locale du plugin
     */
    public function set_plugin_locale($locale, $domain) {
        if ($domain === 'adm-hb-sports') {
            $current_lang = $this->get_current_language();
            $lang_info = $this->get_language_info($current_lang);
            return $lang_info['locale'];
        }
        
        return $locale;
    }
    
    /**
     * Obtenir une traduction avec fallback
     */
    public function get_translation($text, $context = '') {
        $current_lang = $this->get_current_language();
        
        // Essayer d'abord la traduction dans la langue actuelle
        $translated = __($text, 'adm-hb-sports');
        
        // Si pas de traduction, essayer l'anglais
        if ($translated === $text && $current_lang !== 'en') {
            $translated = $this->get_english_translation($text);
        }
        
        return $translated;
    }
    
    /**
     * Obtenir la traduction anglaise
     */
    private function get_english_translation($text) {
        // Charger temporairement les traductions anglaises
        $english_translations = $this->get_english_translations();
        
        return isset($english_translations[$text]) ? $english_translations[$text] : $text;
    }
    
    /**
     * Obtenir les traductions anglaises
     */
    private function get_english_translations() {
        return array(
            // Compétitions
            'Competition' => 'Competition',
            'Competitions' => 'Competitions',
            'Add Competition' => 'Add Competition',
            'Edit Competition' => 'Edit Competition',
            'Competition Details' => 'Competition Details',
            'Start Date' => 'Start Date',
            'End Date' => 'End Date',
            'Location' => 'Location',
            'Status' => 'Status',
            'Draft' => 'Draft',
            'Registration Open' => 'Registration Open',
            'Active' => 'Active',
            'Completed' => 'Completed',
            
            // Équipes
            'Team' => 'Team',
            'Teams' => 'Teams',
            'Add Team' => 'Add Team',
            'Edit Team' => 'Edit Team',
            'Team Details' => 'Team Details',
            'City' => 'City',
            'Coach' => 'Coach',
            'Founded' => 'Founded',
            'Colors' => 'Colors',
            
            // Joueurs
            'Player' => 'Player',
            'Players' => 'Players',
            'Add Player' => 'Add Player',
            'Edit Player' => 'Edit Player',
            'Player Details' => 'Player Details',
            'Position' => 'Position',
            'Number' => 'Number',
            'Height' => 'Height',
            'Weight' => 'Weight',
            'Birth Date' => 'Birth Date',
            'Nationality' => 'Nationality',
            
            // Matchs
            'Match' => 'Match',
            'Matches' => 'Matches',
            'Add Match' => 'Add Match',
            'Edit Match' => 'Edit Match',
            'Match Details' => 'Match Details',
            'Match Date' => 'Match Date',
            'Match Time' => 'Match Time',
            'Venue' => 'Venue',
            'Referee' => 'Referee',
            'Match Type' => 'Match Type',
            'Round' => 'Round',
            'Group' => 'Group',
            'Scheduled' => 'Scheduled',
            'In Progress' => 'In Progress',
            'Cancelled' => 'Cancelled',
            'Postponed' => 'Postponed',
            
            // Résultats
            'Results' => 'Results',
            'Score' => 'Score',
            'Half Time' => 'Half Time',
            'Penalties' => 'Penalties',
            'Overtime' => 'Overtime',
            
            // Statistiques
            'Statistics' => 'Statistics',
            'Goals' => 'Goals',
            'Assists' => 'Assists',
            'Yellow Cards' => 'Yellow Cards',
            'Red Cards' => 'Red Cards',
            
            // Galeries
            'Gallery' => 'Gallery',
            'Galleries' => 'Galleries',
            'Add Gallery' => 'Add Gallery',
            'Edit Gallery' => 'Edit Gallery',
            'Gallery Type' => 'Gallery Type',
            'Photos' => 'Photos',
            
            // Nominations
            'Nomination' => 'Nomination',
            'Nominations' => 'Nominations',
            'Add Nomination' => 'Add Nomination',
            'Edit Nomination' => 'Edit Nomination',
            'Nomination Type' => 'Nomination Type',
            'Winner' => 'Winner',
            
            // Actualités
            'News' => 'News',
            'Add News' => 'Add News',
            'Edit News' => 'Edit News',
            'News Type' => 'News Type',
            'General' => 'General',
            'Announcement' => 'Announcement',
            'Result' => 'Result',
            
            // Interface
            'Save' => 'Save',
            'Cancel' => 'Cancel',
            'Delete' => 'Delete',
            'Edit' => 'Edit',
            'View' => 'View',
            'Add' => 'Add',
            'Remove' => 'Remove',
            'Update' => 'Update',
            'Submit' => 'Submit',
            'Reset' => 'Reset',
            'Close' => 'Close',
            'Loading...' => 'Loading...',
            'Error' => 'Error',
            'Success' => 'Success',
            'Warning' => 'Warning',
            'Info' => 'Info',
            
            // Messages
            'Item saved successfully' => 'Item saved successfully',
            'Error saving item' => 'Error saving item',
            'Item deleted successfully' => 'Item deleted successfully',
            'Error deleting item' => 'Error deleting item',
            'Are you sure you want to delete this item?' => 'Are you sure you want to delete this item?',
            'No items found' => 'No items found',
            'Select an option' => 'Select an option',
            'Required field' => 'Required field',
            'Invalid format' => 'Invalid format',
            
            // Temps réel
            'Real-time updates' => 'Real-time updates',
            'Status updated' => 'Status updated',
            'An error occurred' => 'An error occurred',
            'Match details' => 'Match details',
            'The match is now' => 'The match is now'
        );
    }
    
    /**
     * Créer les fichiers de traduction
     */
    public function create_translation_files() {
        $languages_dir = ADM_HB_SPORTS_PATH . 'languages/';
        
        if (!is_dir($languages_dir)) {
            mkdir($languages_dir, 0755, true);
        }
        
        foreach ($this->supported_languages as $code => $info) {
            if ($code === 'en') continue; // L'anglais est la langue source
            
            $this->create_language_file($code, $languages_dir);
        }
    }
    
    /**
     * Créer un fichier de traduction
     */
    private function create_language_file($lang_code, $languages_dir) {
        $filename = $languages_dir . $lang_code . '.php';
        
        if (file_exists($filename)) {
            return; // Le fichier existe déjà
        }
        
        $translations = $this->get_translations_for_language($lang_code);
        
        $content = "<?php\n";
        $content .= "/**\n";
        $content .= " * Traductions " . $this->supported_languages[$lang_code]['native_name'] . " pour Adm HB Sports\n";
        $content .= " */\n\n";
        $content .= "if (!defined('ABSPATH')) {\n";
        $content .= "    exit;\n";
        $content .= "}\n\n";
        $content .= "\$translations = array(\n";
        
        foreach ($translations as $key => $value) {
            $content .= "    '" . addslashes($key) . "' => '" . addslashes($value) . "',\n";
        }
        
        $content .= ");\n\n";
        $content .= "// Appliquer les traductions\n";
        $content .= "add_filter('gettext', function(\$translated, \$text, \$domain) use (\$translations) {\n";
        $content .= "    if (\$domain === 'adm-hb-sports' && isset(\$translations[\$text])) {\n";
        $content .= "        return \$translations[\$text];\n";
        $content .= "    }\n";
        $content .= "    return \$translated;\n";
        $content .= "}, 10, 3);\n";
        
        file_put_contents($filename, $content);
    }
    
    /**
     * Obtenir les traductions pour une langue spécifique
     */
    private function get_translations_for_language($lang_code) {
        $translations = array();
        
        switch ($lang_code) {
            case 'fr':
                $translations = $this->get_french_translations();
                break;
            case 'es':
                $translations = $this->get_spanish_translations();
                break;
            case 'de':
                $translations = $this->get_german_translations();
                break;
            case 'pt':
                $translations = $this->get_portuguese_translations();
                break;
        }
        
        return $translations;
    }
    
    /**
     * Traductions françaises
     */
    private function get_french_translations() {
        return array(
            'Competition' => 'Compétition',
            'Competitions' => 'Compétitions',
            'Add Competition' => 'Ajouter une compétition',
            'Edit Competition' => 'Modifier la compétition',
            'Competition Details' => 'Détails de la compétition',
            'Start Date' => 'Date de début',
            'End Date' => 'Date de fin',
            'Location' => 'Lieu',
            'Status' => 'Statut',
            'Draft' => 'Brouillon',
            'Registration Open' => 'Inscriptions ouvertes',
            'Active' => 'En cours',
            'Completed' => 'Terminée',
            'Team' => 'Équipe',
            'Teams' => 'Équipes',
            'Add Team' => 'Ajouter une équipe',
            'Edit Team' => 'Modifier l\'équipe',
            'Team Details' => 'Détails de l\'équipe',
            'City' => 'Ville',
            'Coach' => 'Entraîneur',
            'Founded' => 'Fondée en',
            'Colors' => 'Couleurs',
            'Player' => 'Joueur',
            'Players' => 'Joueurs',
            'Add Player' => 'Ajouter un joueur',
            'Edit Player' => 'Modifier le joueur',
            'Player Details' => 'Détails du joueur',
            'Position' => 'Poste',
            'Number' => 'Numéro',
            'Height' => 'Taille',
            'Weight' => 'Poids',
            'Birth Date' => 'Date de naissance',
            'Nationality' => 'Nationalité',
            'Match' => 'Match',
            'Matches' => 'Matchs',
            'Add Match' => 'Ajouter un match',
            'Edit Match' => 'Modifier le match',
            'Match Details' => 'Détails du match',
            'Match Date' => 'Date du match',
            'Match Time' => 'Heure du match',
            'Venue' => 'Lieu',
            'Referee' => 'Arbitre',
            'Match Type' => 'Type de match',
            'Round' => 'Tour',
            'Group' => 'Groupe',
            'Scheduled' => 'Programmé',
            'In Progress' => 'En cours',
            'Cancelled' => 'Annulé',
            'Postponed' => 'Reporté',
            'Results' => 'Résultats',
            'Score' => 'Score',
            'Half Time' => 'Mi-temps',
            'Penalties' => 'Tirs au but',
            'Overtime' => 'Prolongations',
            'Statistics' => 'Statistiques',
            'Goals' => 'Buts',
            'Assists' => 'Passes décisives',
            'Yellow Cards' => 'Cartons jaunes',
            'Red Cards' => 'Cartons rouges',
            'Gallery' => 'Galerie',
            'Galleries' => 'Galeries',
            'Add Gallery' => 'Ajouter une galerie',
            'Edit Gallery' => 'Modifier la galerie',
            'Gallery Type' => 'Type de galerie',
            'Photos' => 'Photos',
            'Nomination' => 'Nomination',
            'Nominations' => 'Nominations',
            'Add Nomination' => 'Ajouter une nomination',
            'Edit Nomination' => 'Modifier la nomination',
            'Nomination Type' => 'Type de nomination',
            'Winner' => 'Vainqueur',
            'News' => 'Actualités',
            'Add News' => 'Ajouter une actualité',
            'Edit News' => 'Modifier l\'actualité',
            'News Type' => 'Type d\'actualité',
            'General' => 'Général',
            'Announcement' => 'Annonce',
            'Result' => 'Résultat',
            'Save' => 'Enregistrer',
            'Cancel' => 'Annuler',
            'Delete' => 'Supprimer',
            'Edit' => 'Modifier',
            'View' => 'Voir',
            'Add' => 'Ajouter',
            'Remove' => 'Supprimer',
            'Update' => 'Mettre à jour',
            'Submit' => 'Soumettre',
            'Reset' => 'Réinitialiser',
            'Close' => 'Fermer',
            'Loading...' => 'Chargement...',
            'Error' => 'Erreur',
            'Success' => 'Succès',
            'Warning' => 'Avertissement',
            'Info' => 'Information',
            'Item saved successfully' => 'Élément enregistré avec succès',
            'Error saving item' => 'Erreur lors de l\'enregistrement',
            'Item deleted successfully' => 'Élément supprimé avec succès',
            'Error deleting item' => 'Erreur lors de la suppression',
            'Are you sure you want to delete this item?' => 'Êtes-vous sûr de vouloir supprimer cet élément ?',
            'No items found' => 'Aucun élément trouvé',
            'Select an option' => 'Sélectionner une option',
            'Required field' => 'Champ requis',
            'Invalid format' => 'Format invalide',
            'Real-time updates' => 'Mises à jour en temps réel',
            'Status updated' => 'Statut mis à jour',
            'An error occurred' => 'Une erreur est survenue',
            'Match details' => 'Détails du match',
            'The match is now' => 'Le match est maintenant'
        );
    }
    
    /**
     * Traductions espagnoles
     */
    private function get_spanish_translations() {
        return array(
            'Competition' => 'Competición',
            'Competitions' => 'Competiciones',
            'Add Competition' => 'Añadir competición',
            'Edit Competition' => 'Editar competición',
            'Competition Details' => 'Detalles de la competición',
            'Start Date' => 'Fecha de inicio',
            'End Date' => 'Fecha de fin',
            'Location' => 'Ubicación',
            'Status' => 'Estado',
            'Draft' => 'Borrador',
            'Registration Open' => 'Inscripciones abiertas',
            'Active' => 'En curso',
            'Completed' => 'Completada',
            'Team' => 'Equipo',
            'Teams' => 'Equipos',
            'Add Team' => 'Añadir equipo',
            'Edit Team' => 'Editar equipo',
            'Team Details' => 'Detalles del equipo',
            'City' => 'Ciudad',
            'Coach' => 'Entrenador',
            'Founded' => 'Fundado en',
            'Colors' => 'Colores',
            'Player' => 'Jugador',
            'Players' => 'Jugadores',
            'Add Player' => 'Añadir jugador',
            'Edit Player' => 'Editar jugador',
            'Player Details' => 'Detalles del jugador',
            'Position' => 'Posición',
            'Number' => 'Número',
            'Height' => 'Altura',
            'Weight' => 'Peso',
            'Birth Date' => 'Fecha de nacimiento',
            'Nationality' => 'Nacionalidad',
            'Match' => 'Partido',
            'Matches' => 'Partidos',
            'Add Match' => 'Añadir partido',
            'Edit Match' => 'Editar partido',
            'Match Details' => 'Detalles del partido',
            'Match Date' => 'Fecha del partido',
            'Match Time' => 'Hora del partido',
            'Venue' => 'Lugar',
            'Referee' => 'Árbitro',
            'Match Type' => 'Tipo de partido',
            'Round' => 'Ronda',
            'Group' => 'Grupo',
            'Scheduled' => 'Programado',
            'In Progress' => 'En curso',
            'Cancelled' => 'Cancelado',
            'Postponed' => 'Aplazado',
            'Results' => 'Resultados',
            'Score' => 'Puntuación',
            'Half Time' => 'Medio tiempo',
            'Penalties' => 'Penaltis',
            'Overtime' => 'Prorroga',
            'Statistics' => 'Estadísticas',
            'Goals' => 'Goles',
            'Assists' => 'Asistencias',
            'Yellow Cards' => 'Tarjetas amarillas',
            'Red Cards' => 'Tarjetas rojas',
            'Gallery' => 'Galería',
            'Galleries' => 'Galerías',
            'Add Gallery' => 'Añadir galería',
            'Edit Gallery' => 'Editar galería',
            'Gallery Type' => 'Tipo de galería',
            'Photos' => 'Fotos',
            'Nomination' => 'Nominación',
            'Nominations' => 'Nominaciones',
            'Add Nomination' => 'Añadir nominación',
            'Edit Nomination' => 'Editar nominación',
            'Nomination Type' => 'Tipo de nominación',
            'Winner' => 'Ganador',
            'News' => 'Noticias',
            'Add News' => 'Añadir noticia',
            'Edit News' => 'Editar noticia',
            'News Type' => 'Tipo de noticia',
            'General' => 'General',
            'Announcement' => 'Anuncio',
            'Result' => 'Resultado',
            'Save' => 'Guardar',
            'Cancel' => 'Cancelar',
            'Delete' => 'Eliminar',
            'Edit' => 'Editar',
            'View' => 'Ver',
            'Add' => 'Añadir',
            'Remove' => 'Eliminar',
            'Update' => 'Actualizar',
            'Submit' => 'Enviar',
            'Reset' => 'Restablecer',
            'Close' => 'Cerrar',
            'Loading...' => 'Cargando...',
            'Error' => 'Error',
            'Success' => 'Éxito',
            'Warning' => 'Advertencia',
            'Info' => 'Información',
            'Item saved successfully' => 'Elemento guardado exitosamente',
            'Error saving item' => 'Error al guardar el elemento',
            'Item deleted successfully' => 'Elemento eliminado exitosamente',
            'Error deleting item' => 'Error al eliminar el elemento',
            'Are you sure you want to delete this item?' => '¿Está seguro de que desea eliminar este elemento?',
            'No items found' => 'No se encontraron elementos',
            'Select an option' => 'Seleccionar una opción',
            'Required field' => 'Campo requerido',
            'Invalid format' => 'Formato inválido',
            'Real-time updates' => 'Actualizaciones en tiempo real',
            'Status updated' => 'Estado actualizado',
            'An error occurred' => 'Ocurrió un error',
            'Match details' => 'Detalles del partido',
            'The match is now' => 'El partido está ahora'
        );
    }
    
    /**
     * Traductions allemandes
     */
    private function get_german_translations() {
        return array(
            'Competition' => 'Wettbewerb',
            'Competitions' => 'Wettbewerbe',
            'Add Competition' => 'Wettbewerb hinzufügen',
            'Edit Competition' => 'Wettbewerb bearbeiten',
            'Competition Details' => 'Wettbewerbsdetails',
            'Start Date' => 'Startdatum',
            'End Date' => 'Enddatum',
            'Location' => 'Ort',
            'Status' => 'Status',
            'Draft' => 'Entwurf',
            'Registration Open' => 'Anmeldung geöffnet',
            'Active' => 'Aktiv',
            'Completed' => 'Abgeschlossen',
            'Team' => 'Mannschaft',
            'Teams' => 'Mannschaften',
            'Add Team' => 'Mannschaft hinzufügen',
            'Edit Team' => 'Mannschaft bearbeiten',
            'Team Details' => 'Mannschaftsdetails',
            'City' => 'Stadt',
            'Coach' => 'Trainer',
            'Founded' => 'Gegründet',
            'Colors' => 'Farben',
            'Player' => 'Spieler',
            'Players' => 'Spieler',
            'Add Player' => 'Spieler hinzufügen',
            'Edit Player' => 'Spieler bearbeiten',
            'Player Details' => 'Spielerdetails',
            'Position' => 'Position',
            'Number' => 'Nummer',
            'Height' => 'Größe',
            'Weight' => 'Gewicht',
            'Birth Date' => 'Geburtsdatum',
            'Nationality' => 'Nationalität',
            'Match' => 'Spiel',
            'Matches' => 'Spiele',
            'Add Match' => 'Spiel hinzufügen',
            'Edit Match' => 'Spiel bearbeiten',
            'Match Details' => 'Spieldetails',
            'Match Date' => 'Spieldatum',
            'Match Time' => 'Spielzeit',
            'Venue' => 'Spielort',
            'Referee' => 'Schiedsrichter',
            'Match Type' => 'Spieltyp',
            'Round' => 'Runde',
            'Group' => 'Gruppe',
            'Scheduled' => 'Geplant',
            'In Progress' => 'Läuft',
            'Cancelled' => 'Abgesagt',
            'Postponed' => 'Verschoben',
            'Results' => 'Ergebnisse',
            'Score' => 'Ergebnis',
            'Half Time' => 'Halbzeit',
            'Penalties' => 'Elfmeter',
            'Overtime' => 'Verlängerung',
            'Statistics' => 'Statistiken',
            'Goals' => 'Tore',
            'Assists' => 'Vorlagen',
            'Yellow Cards' => 'Gelbe Karten',
            'Red Cards' => 'Rote Karten',
            'Gallery' => 'Galerie',
            'Galleries' => 'Galerien',
            'Add Gallery' => 'Galerie hinzufügen',
            'Edit Gallery' => 'Galerie bearbeiten',
            'Gallery Type' => 'Galerietyp',
            'Photos' => 'Fotos',
            'Nomination' => 'Nominierung',
            'Nominations' => 'Nominierungen',
            'Add Nomination' => 'Nominierung hinzufügen',
            'Edit Nomination' => 'Nominierung bearbeiten',
            'Nomination Type' => 'Nominierungstyp',
            'Winner' => 'Gewinner',
            'News' => 'Nachrichten',
            'Add News' => 'Nachricht hinzufügen',
            'Edit News' => 'Nachricht bearbeiten',
            'News Type' => 'Nachrichtentyp',
            'General' => 'Allgemein',
            'Announcement' => 'Ankündigung',
            'Result' => 'Ergebnis',
            'Save' => 'Speichern',
            'Cancel' => 'Abbrechen',
            'Delete' => 'Löschen',
            'Edit' => 'Bearbeiten',
            'View' => 'Anzeigen',
            'Add' => 'Hinzufügen',
            'Remove' => 'Entfernen',
            'Update' => 'Aktualisieren',
            'Submit' => 'Senden',
            'Reset' => 'Zurücksetzen',
            'Close' => 'Schließen',
            'Loading...' => 'Lädt...',
            'Error' => 'Fehler',
            'Success' => 'Erfolg',
            'Warning' => 'Warnung',
            'Info' => 'Information',
            'Item saved successfully' => 'Element erfolgreich gespeichert',
            'Error saving item' => 'Fehler beim Speichern des Elements',
            'Item deleted successfully' => 'Element erfolgreich gelöscht',
            'Error deleting item' => 'Fehler beim Löschen des Elements',
            'Are you sure you want to delete this item?' => 'Sind Sie sicher, dass Sie dieses Element löschen möchten?',
            'No items found' => 'Keine Elemente gefunden',
            'Select an option' => 'Option auswählen',
            'Required field' => 'Pflichtfeld',
            'Invalid format' => 'Ungültiges Format',
            'Real-time updates' => 'Echtzeit-Updates',
            'Status updated' => 'Status aktualisiert',
            'An error occurred' => 'Ein Fehler ist aufgetreten',
            'Match details' => 'Spieldetails',
            'The match is now' => 'Das Spiel ist jetzt'
        );
    }
    
    /**
     * Traductions portugaises
     */
    private function get_portuguese_translations() {
        return array(
            'Competition' => 'Competição',
            'Competitions' => 'Competições',
            'Add Competition' => 'Adicionar competição',
            'Edit Competition' => 'Editar competição',
            'Competition Details' => 'Detalhes da competição',
            'Start Date' => 'Data de início',
            'End Date' => 'Data de fim',
            'Location' => 'Local',
            'Status' => 'Status',
            'Draft' => 'Rascunho',
            'Registration Open' => 'Inscrições abertas',
            'Active' => 'Ativo',
            'Completed' => 'Concluído',
            'Team' => 'Equipa',
            'Teams' => 'Equipas',
            'Add Team' => 'Adicionar equipa',
            'Edit Team' => 'Editar equipa',
            'Team Details' => 'Detalhes da equipa',
            'City' => 'Cidade',
            'Coach' => 'Treinador',
            'Founded' => 'Fundado em',
            'Colors' => 'Cores',
            'Player' => 'Jogador',
            'Players' => 'Jogadores',
            'Add Player' => 'Adicionar jogador',
            'Edit Player' => 'Editar jogador',
            'Player Details' => 'Detalhes do jogador',
            'Position' => 'Posição',
            'Number' => 'Número',
            'Height' => 'Altura',
            'Weight' => 'Peso',
            'Birth Date' => 'Data de nascimento',
            'Nationality' => 'Nacionalidade',
            'Match' => 'Jogo',
            'Matches' => 'Jogos',
            'Add Match' => 'Adicionar jogo',
            'Edit Match' => 'Editar jogo',
            'Match Details' => 'Detalhes do jogo',
            'Match Date' => 'Data do jogo',
            'Match Time' => 'Hora do jogo',
            'Venue' => 'Local',
            'Referee' => 'Árbitro',
            'Match Type' => 'Tipo de jogo',
            'Round' => 'Ronda',
            'Group' => 'Grupo',
            'Scheduled' => 'Programado',
            'In Progress' => 'Em andamento',
            'Cancelled' => 'Cancelado',
            'Postponed' => 'Adiado',
            'Results' => 'Resultados',
            'Score' => 'Pontuação',
            'Half Time' => 'Intervalo',
            'Penalties' => 'Penáltis',
            'Overtime' => 'Prolongamento',
            'Statistics' => 'Estatísticas',
            'Goals' => 'Golos',
            'Assists' => 'Assistências',
            'Yellow Cards' => 'Cartões amarelos',
            'Red Cards' => 'Cartões vermelhos',
            'Gallery' => 'Galeria',
            'Galleries' => 'Galerias',
            'Add Gallery' => 'Adicionar galeria',
            'Edit Gallery' => 'Editar galeria',
            'Gallery Type' => 'Tipo de galeria',
            'Photos' => 'Fotos',
            'Nomination' => 'Nomeação',
            'Nominations' => 'Nomeações',
            'Add Nomination' => 'Adicionar nomeação',
            'Edit Nomination' => 'Editar nomeação',
            'Nomination Type' => 'Tipo de nomeação',
            'Winner' => 'Vencedor',
            'News' => 'Notícias',
            'Add News' => 'Adicionar notícia',
            'Edit News' => 'Editar notícia',
            'News Type' => 'Tipo de notícia',
            'General' => 'Geral',
            'Announcement' => 'Anúncio',
            'Result' => 'Resultado',
            'Save' => 'Guardar',
            'Cancel' => 'Cancelar',
            'Delete' => 'Eliminar',
            'Edit' => 'Editar',
            'View' => 'Ver',
            'Add' => 'Adicionar',
            'Remove' => 'Remover',
            'Update' => 'Atualizar',
            'Submit' => 'Submeter',
            'Reset' => 'Repor',
            'Close' => 'Fechar',
            'Loading...' => 'A carregar...',
            'Error' => 'Erro',
            'Success' => 'Sucesso',
            'Warning' => 'Aviso',
            'Info' => 'Informação',
            'Item saved successfully' => 'Item guardado com sucesso',
            'Error saving item' => 'Erro ao guardar item',
            'Item deleted successfully' => 'Item eliminado com sucesso',
            'Error deleting item' => 'Erro ao eliminar item',
            'Are you sure you want to delete this item?' => 'Tem a certeza de que quer eliminar este item?',
            'No items found' => 'Nenhum item encontrado',
            'Select an option' => 'Selecionar uma opção',
            'Required field' => 'Campo obrigatório',
            'Invalid format' => 'Formato inválido',
            'Real-time updates' => 'Atualizações em tempo real',
            'Status updated' => 'Status atualizado',
            'An error occurred' => 'Ocorreu um erro',
            'Match details' => 'Detalhes do jogo',
            'The match is now' => 'O jogo está agora'
        );
    }
} 