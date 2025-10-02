# Système de Mise à Jour en Temps Réel - Adm HB Sports

## 🚀 Vue d'ensemble

Le plugin Adm HB Sports inclut un système de mise à jour en temps réel des statuts des matchs qui permet aux utilisateurs de voir les changements de statut et de scores sans avoir à recharger la page.

## ✨ Fonctionnalités

### 🔄 Mise à jour automatique
- **Polling AJAX** : Vérification automatique toutes les 30 secondes
- **Animations fluides** : Transitions douces lors des changements de statut
- **Notifications** : Alertes visuelles pour les changements importants

### 📱 Interface utilisateur
- **Indicateur en temps réel** : Badge flottant indiquant l'activité
- **Modales de détails** : Clic sur un match pour voir plus d'informations
- **Changement rapide de statut** : Pour les administrateurs

### 🎨 Styles visuels
- **Codes couleur** : Chaque statut a sa couleur distinctive
- **Animations CSS** : Effets visuels pour les transitions
- **Responsive** : Compatible mobile et desktop

## 🛠️ Configuration

### Activation automatique
Le système se lance automatiquement sur les pages contenant :
- Shortcode `[competition_calendar]`
- Shortcode `[competition_results]`
- Pages de détail des matchs
- Administration des matchs

### Variables JavaScript
```javascript
window.admHBSportsAjax = {
    ajaxurl: '/wp-admin/admin-ajax.php',
    nonce: 'security_token',
    realtime_enabled: true,
    update_interval: 30000,
    strings: {
        status_updated: 'Statut mis à jour',
        error_occurred: 'Une erreur est survenue',
        loading: 'Chargement...',
        match_details: 'Détails du match',
        close: 'Fermer'
    }
};
```

## 📋 Statuts des matchs

| Statut | Code | Couleur | Description |
|--------|------|---------|-------------|
| Programmé | `scheduled` | Gris | Match à venir |
| En cours | `in_progress` | Jaune | Match en cours de jeu |
| Terminé | `completed` | Vert | Match terminé avec résultats |
| Annulé | `cancelled` | Rouge | Match annulé |
| Reporté | `postponed` | Bleu | Match reporté |

## 🔧 Utilisation

### Pour les visiteurs
1. **Navigation** : Le système se lance automatiquement
2. **Notifications** : Les changements de statut déclenchent des alertes
3. **Détails** : Clic sur un match pour voir les informations complètes

### Pour les administrateurs
1. **Changement rapide** : Bouton de modification directe du statut
2. **Logs** : Historique des changements de statut
3. **Permissions** : Seuls les admins peuvent modifier les statuts

## 🎯 Shortcodes compatibles

### Calendrier des matchs
```php
[competition_calendar competition_id="123"]
```
- Affiche tous les matchs avec leur statut actuel
- Mise à jour automatique des statuts
- Navigation par mois

### Résultats des matchs
```php
[competition_results competition_id="123"]
```
- Affiche uniquement les matchs terminés
- Mise à jour automatique des scores
- Tri par date

## 🔌 API AJAX

### Endpoints disponibles

#### `get_match_updates`
Récupère les mises à jour des matchs
```php
POST /wp-admin/admin-ajax.php
{
    "action": "get_match_updates",
    "match_ids": [1, 2, 3],
    "nonce": "security_token"
}
```

#### `get_match_details`
Récupère les détails complets d'un match
```php
POST /wp-admin/admin-ajax.php
{
    "action": "get_match_details",
    "match_id": 123,
    "nonce": "security_token"
}
```

#### `update_match_status`
Met à jour le statut d'un match (admin seulement)
```php
POST /wp-admin/admin-ajax.php
{
    "action": "update_match_status",
    "match_id": 123,
    "status": "in_progress",
    "nonce": "security_token"
}
```

## 🎨 Personnalisation CSS

### Classes principales
```css
/* Notifications */
.match-status-notification
.notification-content
.notification-icon
.notification-text
.notification-close

/* Modales */
.match-details-modal
.modal-overlay
.modal-content
.modal-header
.modal-body

/* Statuts */
.match-status
.status-scheduled
.status-in_progress
.status-completed
.status-cancelled
.status-postponed

/* Indicateur temps réel */
.realtime-indicator
.pulse
```

### Variables CSS personnalisables
```css
:root {
    --realtime-primary: #007bff;
    --realtime-success: #28a745;
    --realtime-warning: #ffc107;
    --realtime-danger: #dc3545;
    --realtime-info: #17a2b8;
    --realtime-light: #f8f9fa;
    --realtime-dark: #343a40;
}
```

## 🔒 Sécurité

### Nonces
- Toutes les requêtes AJAX utilisent des nonces WordPress
- Vérification des permissions pour les actions sensibles
- Protection CSRF intégrée

### Permissions
- **Lecture** : Tous les utilisateurs
- **Modification** : Administrateurs seulement
- **Logs** : Accès restreint aux admins

## 📊 Performance

### Optimisations
- **Polling intelligent** : Vérification seulement si nécessaire
- **Cache** : Mise en cache des données statiques
- **Lazy loading** : Chargement à la demande des détails

### Métriques
- **Intervalle de mise à jour** : 30 secondes (configurable)
- **Taille des requêtes** : Optimisée pour minimiser la bande passante
- **Mémoire** : Gestion efficace des ressources

## 🐛 Dépannage

### Problèmes courants

#### Le système ne se lance pas
1. Vérifier que `admHBSportsAjax` est défini
2. Contrôler la console pour les erreurs JavaScript
3. S'assurer que les shortcodes sont présents

#### Pas de mises à jour
1. Vérifier les permissions AJAX
2. Contrôler les logs d'erreur WordPress
3. Tester la connectivité réseau

#### Notifications qui ne s'affichent pas
1. Vérifier les styles CSS
2. Contrôler les conflits avec d'autres plugins
3. Tester sur différents navigateurs

### Debug
```javascript
// Activer le mode debug
window.admHBSportsDebug = true;

// Vérifier l'état du système
console.log(window.realTimeMatchStatus);
```

## 🔄 Mises à jour futures

### Fonctionnalités prévues
- **WebSockets** : Communication bidirectionnelle
- **Push notifications** : Alertes navigateur
- **Statistiques en temps réel** : Mise à jour des classements
- **Chat en direct** : Communication entre utilisateurs

### Améliorations techniques
- **Service Workers** : Fonctionnement hors ligne
- **IndexedDB** : Stockage local des données
- **WebRTC** : Communication peer-to-peer

## 📞 Support

Pour toute question ou problème :
1. Consulter la documentation WordPress
2. Vérifier les logs d'erreur
3. Contacter le support technique

---

**Version** : 1.0.0  
**Dernière mise à jour** : <?php echo date('Y-m-d'); ?>  
**Compatibilité** : WordPress 5.0+ 