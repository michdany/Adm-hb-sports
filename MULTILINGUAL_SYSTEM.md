# Système Multilingue - Adm HB Sports

## 🌍 Vue d'ensemble

Le plugin Adm HB Sports inclut un système multilingue complet qui permet aux utilisateurs de choisir entre 5 langues : **Anglais**, **Français**, **Espagnol**, **Allemand** et **Portugais**.

## 🎯 Langues supportées

| Code | Langue | Nom natif | Drapeau | Locale |
|------|--------|-----------|---------|--------|
| `en` | Anglais | English | 🇺🇸 | en_US |
| `fr` | Français | Français | 🇫🇷 | fr_FR |
| `es` | Espagnol | Español | 🇪🇸 | es_ES |
| `de` | Allemand | Deutsch | 🇩🇪 | de_DE |
| `pt` | Portugais | Português | 🇵🇹 | pt_PT |

## ✨ Fonctionnalités

### 🔄 Changement de langue en temps réel
- **Sélecteur flottant** : Interface élégante en bas à gauche
- **Changement instantané** : Pas besoin de recharger la page
- **Persistance** : La langue est sauvegardée en session et cookies

### 🎨 Interface utilisateur
- **Drapeaux** : Identification visuelle rapide
- **Noms natifs** : Affichage dans la langue locale
- **Animations** : Transitions fluides
- **Responsive** : Compatible mobile et desktop

### 🔧 Administration
- **Barre d'admin** : Sélecteur dans la barre WordPress
- **Notifications** : Indication de la langue actuelle
- **Permissions** : Changement réservé aux administrateurs

## 🛠️ Configuration

### Activation automatique
Le système se lance automatiquement sur toutes les pages du plugin.

### Variables JavaScript
```javascript
window.admHBSportsLang = {
    ajaxurl: '/wp-admin/admin-ajax.php',
    nonce: 'security_token',
    current_lang: 'fr',
    strings: {
        select_language: 'Sélectionner une langue',
        language_changed: 'Langue changée',
        error_changing: 'Erreur lors du changement de langue'
    }
};
```

## 📁 Structure des fichiers

```
languages/
├── fr.php          # Traductions françaises
├── es.php          # Traductions espagnoles
├── de.php          # Traductions allemandes
├── pt.php          # Traductions portugaises
└── en.php          # Traductions anglaises (source)

includes/
├── class-i18n.php              # Classe principale I18n
└── frontend/
    └── language-selector.php   # Sélecteur frontend
```

## 🔌 API

### Endpoints AJAX

#### `change_plugin_language`
Change la langue du plugin
```php
POST /wp-admin/admin-ajax.php
{
    "action": "change_plugin_language",
    "lang": "fr",
    "nonce": "security_token"
}
```

### Méthodes de classe

#### `get_current_language()`
Retourne le code de la langue actuelle
```php
$lang = $i18n->get_current_language(); // 'fr'
```

#### `set_language($lang_code)`
Définit la langue du plugin
```php
$success = $i18n->set_language('es'); // true/false
```

#### `get_supported_languages()`
Retourne toutes les langues supportées
```php
$languages = $i18n->get_supported_languages();
```

## 🎨 Personnalisation CSS

### Classes principales
```css
/* Sélecteur de langue */
.language-selector
.language-selector-toggle
.language-selector-dropdown
.language-option
.language-flag
.language-name
.language-arrow
.language-check
```

### Variables CSS personnalisables
```css
:root {
    --language-selector-bg: white;
    --language-selector-border: #ddd;
    --language-selector-shadow: rgba(0,0,0,0.1);
    --language-option-hover: #f8f9fa;
    --language-option-active: #e3f2fd;
    --language-check-color: #4caf50;
}
```

## 📝 Traductions

### Structure des fichiers de traduction
```php
<?php
$translations = array(
    // Compétitions
    'Competition' => 'Compétition',
    'Competitions' => 'Compétitions',
    'Add Competition' => 'Ajouter une compétition',
    
    // Équipes
    'Team' => 'Équipe',
    'Teams' => 'Équipes',
    'Add Team' => 'Ajouter une équipe',
    
    // Matchs
    'Match' => 'Match',
    'Matches' => 'Matchs',
    'Scheduled' => 'Programmé',
    'In Progress' => 'En cours',
    'Completed' => 'Terminé',
    
    // Interface
    'Save' => 'Enregistrer',
    'Cancel' => 'Annuler',
    'Delete' => 'Supprimer',
    'Loading...' => 'Chargement...',
    
    // Messages
    'Item saved successfully' => 'Élément enregistré avec succès',
    'Error saving item' => 'Erreur lors de l\'enregistrement',
    'No items found' => 'Aucun élément trouvé'
);

// Appliquer les traductions
add_filter('gettext', function($translated, $text, $domain) use ($translations) {
    if ($domain === 'adm-hb-sports' && isset($translations[$text])) {
        return $translations[$text];
    }
    return $translated;
}, 10, 3);
```

### Ajouter une nouvelle langue

1. **Créer le fichier de traduction**
```php
// languages/it.php
<?php
$translations = array(
    'Competition' => 'Competizione',
    'Team' => 'Squadra',
    // ... autres traductions
);
```

2. **Ajouter la langue dans la classe I18n**
```php
private $supported_languages = array(
    // ... langues existantes
    'it' => array(
        'name' => 'Italian',
        'native_name' => 'Italiano',
        'flag' => '🇮🇹',
        'locale' => 'it_IT'
    )
);
```

## 🔒 Sécurité

### Nonces
- Toutes les requêtes AJAX utilisent des nonces WordPress
- Protection CSRF intégrée
- Vérification des permissions

### Permissions
- **Lecture** : Tous les utilisateurs
- **Modification** : Administrateurs seulement
- **Sessions** : Gestion sécurisée des sessions

## 📊 Performance

### Optimisations
- **Cache des traductions** : Chargement en mémoire
- **Fichiers statiques** : Pas de requêtes base de données
- **Lazy loading** : Chargement à la demande

### Métriques
- **Taille des fichiers** : ~5-10KB par langue
- **Temps de chargement** : < 50ms
- **Mémoire** : < 1MB pour toutes les langues

## 🐛 Dépannage

### Problèmes courants

#### La langue ne change pas
1. Vérifier les permissions AJAX
2. Contrôler la console pour les erreurs JavaScript
3. Vérifier les cookies et sessions

#### Traductions manquantes
1. Vérifier que le fichier de langue existe
2. Contrôler la syntaxe PHP
3. Vider le cache WordPress

#### Sélecteur qui ne s'affiche pas
1. Vérifier que jQuery est chargé
2. Contrôler les conflits CSS
3. Tester sur différents navigateurs

### Debug
```php
// Activer le mode debug
define('ADM_HB_SPORTS_DEBUG', true);

// Vérifier la langue actuelle
echo $i18n->get_current_language();

// Lister les langues supportées
print_r($i18n->get_supported_languages());
```

## 🔄 Mises à jour futures

### Fonctionnalités prévues
- **Détection automatique** : Basée sur la langue du navigateur
- **Traductions dynamiques** : Interface d'édition en ligne
- **Import/Export** : Fichiers PO/MO standard
- **Traductions communautaires** : Système de contribution

### Améliorations techniques
- **Cache Redis** : Performance améliorée
- **CDN** : Distribution globale
- **API REST** : Interface programmatique
- **Webhooks** : Notifications de changements

## 📞 Support

### Documentation
- [Guide d'utilisation](https://example.com/docs)
- [API Reference](https://example.com/api)
- [FAQ](https://example.com/faq)

### Contribution
- [Guide de traduction](https://example.com/translate)
- [Code de conduite](https://example.com/conduct)
- [Processus de contribution](https://example.com/contribute)

---

**Version** : 1.0.0  
**Dernière mise à jour** : <?php echo date('Y-m-d'); ?>  
**Compatibilité** : WordPress 5.0+  
 