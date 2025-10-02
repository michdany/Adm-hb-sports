/**
 * JavaScript pour le frontend du plugin Handball
 */

jQuery(document).ready(function($) {
    
    // Variables globales
    var ajaxurl = typeof admHBSportsAjax !== 'undefined' ? admHBSportsAjax.ajaxurl : '/wp-admin/admin-ajax.php';
    var galleryNonce = typeof admHBSportsAjax !== 'undefined' ? admHBSportsAjax.gallery_nonce : '';
    
    // Initialisation
    initFrontend();
    
    /**
     * Initialiser le frontend
     */
    function initFrontend() {
        // Gestion des onglets de statistiques
        initStatisticsTabs();
        
        // Gestion du calendrier
        initCalendar();
        
        // Gestion des galeries
        initGallery();
        
        // Gestion des équipes
        initTeamsNavigation();
        
        // Gestion des notifications
        initNotifications();
        
        // Gestion des formulaires AJAX
        initAjaxForms();
    }
    
    /**
     * Initialiser les onglets de statistiques
     */
    function initStatisticsTabs() {
        $('.tab-button').on('click', function() {
            var targetTab = $(this).data('tab');
            
            // Retirer la classe active de tous les boutons et contenus
            $('.tab-button').removeClass('active');
            $('.tab-content').removeClass('active');
            
            // Ajouter la classe active au bouton cliqué et au contenu correspondant
            $(this).addClass('active');
            $('#' + targetTab + '-stats').addClass('active');
        });
    }
    
    /**
     * Initialiser la navigation des équipes
     */
    function initTeamsNavigation() {
        // Gestion des onglets de navigation des équipes
        $(document).on('click', '.teams-tab-button', function() {
            var view = $(this).data('view');
            
            // Retirer la classe active de tous les boutons et vues
            $('.teams-tab-button').removeClass('active');
            $('.teams-view').removeClass('active');
            
            // Ajouter la classe active au bouton cliqué et à la vue correspondante
            $(this).addClass('active');
            $('.teams-view-' + view).addClass('active');
        });
    }
    
    /**
     * Initialiser le calendrier
     */
    function initCalendar() {
        // Navigation du calendrier
        $('.calendar-nav').on('click', function(e) {
            e.preventDefault();
            
            var href = $(this).attr('href');
            var urlParams = new URLSearchParams(href.split('?')[1]);
            var month = urlParams.get('month');
            var year = urlParams.get('year');
            
            // Mettre à jour l'URL sans recharger la page
            var currentUrl = new URL(window.location);
            currentUrl.searchParams.set('month', month);
            currentUrl.searchParams.set('year', year);
            
            // Charger les matchs via AJAX
            loadMatchesForMonth(month, year);
            
            // Mettre à jour l'URL
            window.history.pushState({}, '', currentUrl);
        });
    }
    
    /**
     * Charger les matchs pour un mois donné
     */
    function loadMatchesForMonth(month, year) {
        var competitionId = getCompetitionIdFromUrl();
        
        $.ajax({
            url: adm_hb_sports_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'get_matches_for_month',
                nonce: adm_hb_sports_ajax.nonce,
                competition_id: competitionId,
                month: month,
                year: year
            },
            success: function(response) {
                if (response.success) {
                    $('.matches-list').html(response.data.html);
                    updateCalendarNavigation(month, year);
                } else {
                    showNotification('Erreur lors du chargement des matchs.', 'error');
                }
            },
            error: function() {
                showNotification('Erreur de connexion.', 'error');
            }
        });
    }
    
    /**
     * Mettre à jour la navigation du calendrier
     */
    function updateCalendarNavigation(month, year) {
        var currentDate = new Date(year, month - 1, 1);
        var prevDate = new Date(currentDate);
        prevDate.setMonth(prevDate.getMonth() - 1);
        var nextDate = new Date(currentDate);
        nextDate.setMonth(nextDate.getMonth() + 1);
        
        $('.calendar-current').text(formatDate(currentDate, 'F Y'));
        
        $('.calendar-nav.prev').attr('href', '?month=' + (prevDate.getMonth() + 1) + '&year=' + prevDate.getFullYear());
        $('.calendar-nav.next').attr('href', '?month=' + (nextDate.getMonth() + 1) + '&year=' + nextDate.getFullYear());
    }
    
    /**
     * Initialiser la galerie
     */
    function initGallery() {
        // Gestion des clics sur les galeries
        $(document).on('click', '.gallery-link', function(e) {
            e.preventDefault();
            
            var galleryId = $(this).data('gallery-id');
            loadGalleryImages(galleryId);
        });
        
        // Fermeture de la modal
        $(document).on('click', '.gallery-modal-close', function() {
            closeGalleryModal();
        });
        
        // Navigation dans la galerie
        $(document).on('click', '.gallery-nav-prev', function() {
            navigateGallery('prev');
        });
        
        $(document).on('click', '.gallery-nav-next', function() {
            navigateGallery('next');
        });
        
        // Fermeture avec Escape
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                closeGalleryModal();
            }
        });
        
        // Fermeture en cliquant sur l'overlay
        $(document).on('click', '.gallery-modal', function(e) {
            if (e.target === this) {
                closeGalleryModal();
            }
        });
    }
    
    /**
     * Charger les images d'une galerie
     */
    function loadGalleryImages(galleryId) {
        var $modal = $('#gallery-modal');
        var $title = $('#gallery-modal-title');
        var $images = $('#gallery-modal-images');
        var $counter = $('.gallery-nav-counter');
        
        // Afficher un indicateur de chargement
        $modal.addClass('show');
        $title.text('Chargement...');
        $images.html('<div class="loading">Chargement des images...</div>');
        
        // Récupérer les images via AJAX
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'get_gallery_images',
                nonce: galleryNonce,
                gallery_id: galleryId
            },
            success: function(response) {
                if (response.success) {
                    displayGalleryImages(response.data);
                } else {
                    $images.html('<div class="error">Erreur lors du chargement des images</div>');
                }
            },
            error: function() {
                $images.html('<div class="error">Erreur de connexion</div>');
            }
        });
    }
    
    /**
     * Afficher les images de la galerie
     */
    function displayGalleryImages(data) {
        var $title = $('#gallery-modal-title');
        var $images = $('#gallery-modal-images');
        var $counter = $('.gallery-nav-counter');
        
        // Mettre à jour le titre
        var title = data.gallery_title;
        if (data.match_info) {
            title += ' - ' + data.match_info.title;
        }
        $title.text(title);
        
        // Afficher les images
        var imagesHtml = '';
        data.images.forEach(function(image, index) {
            var activeClass = index === 0 ? 'active' : '';
            imagesHtml += `
                <img src="${image.full_url}" 
                     alt="${image.alt || image.title}" 
                     class="gallery-modal-image ${activeClass}"
                     data-index="${index}">
            `;
        });
        
        $images.html(imagesHtml);
        
        // Mettre à jour le compteur
        if (data.images.length > 1) {
            $counter.text('1 / ' + data.images.length);
        } else {
            $counter.text('');
        }
        
        // Stocker les données pour la navigation
        window.currentGallery = {
            images: data.images,
            currentIndex: 0,
            totalImages: data.images.length
        };
        
        // Afficher/masquer les boutons de navigation
        var $prevBtn = $('.gallery-nav-prev');
        var $nextBtn = $('.gallery-nav-next');
        
        if (data.images.length <= 1) {
            $prevBtn.hide();
            $nextBtn.hide();
        } else {
            $prevBtn.show();
            $nextBtn.show();
            updateNavigationButtons();
        }
    }
    
    /**
     * Naviguer dans la galerie
     */
    function navigateGallery(direction) {
        if (!window.currentGallery) return;
        
        var currentIndex = window.currentGallery.currentIndex;
        var totalImages = window.currentGallery.totalImages;
        
        if (direction === 'prev') {
            currentIndex = currentIndex > 0 ? currentIndex - 1 : totalImages - 1;
        } else {
            currentIndex = currentIndex < totalImages - 1 ? currentIndex + 1 : 0;
        }
        
        window.currentGallery.currentIndex = currentIndex;
        
        // Mettre à jour l'affichage
        $('.gallery-modal-image').removeClass('active');
        $('.gallery-modal-image[data-index="' + currentIndex + '"]').addClass('active');
        
        // Mettre à jour le compteur
        $('.gallery-nav-counter').text((currentIndex + 1) + ' / ' + totalImages);
        
        updateNavigationButtons();
    }
    
    /**
     * Mettre à jour les boutons de navigation
     */
    function updateNavigationButtons() {
        if (!window.currentGallery) return;
        
        var currentIndex = window.currentGallery.currentIndex;
        var totalImages = window.currentGallery.totalImages;
        
        var $prevBtn = $('.gallery-nav-prev');
        var $nextBtn = $('.gallery-nav-next');
        
        // Désactiver les boutons si nécessaire
        if (totalImages <= 1) {
            $prevBtn.prop('disabled', true);
            $nextBtn.prop('disabled', true);
        } else {
            $prevBtn.prop('disabled', false);
            $nextBtn.prop('disabled', false);
        }
    }
    
    /**
     * Fermer la modal de galerie
     */
    function closeGalleryModal() {
        $('#gallery-modal').removeClass('show');
        window.currentGallery = null;
    }
    
    /**
     * Afficher le lightbox
     */
    function showLightbox(imageUrl, title) {
        var lightbox = $('<div class="lightbox-overlay">' +
                        '<div class="lightbox-content">' +
                        '<img src="' + imageUrl + '" alt="' + title + '">' +
                        '<div class="lightbox-title">' + title + '</div>' +
                        '<button class="lightbox-close">&times;</button>' +
                        '</div>' +
                        '</div>');
        
        $('body').append(lightbox);
        
        // Animation d'ouverture
        setTimeout(function() {
            lightbox.addClass('active');
        }, 10);
        
        // Fermeture au clic sur le bouton
        lightbox.find('.lightbox-close').on('click', function() {
            closeLightbox();
        });
    }
    
    /**
     * Fermer le lightbox
     */
    function closeLightbox() {
        $('.lightbox-overlay').removeClass('active');
        setTimeout(function() {
            $('.lightbox-overlay').remove();
        }, 300);
    }
    
    /**
     * Initialiser les notifications
     */
    function initNotifications() {
        // Auto-hide des notifications après 5 secondes
        setTimeout(function() {
            $('.notification').fadeOut();
        }, 5000);
        
        // Fermeture manuelle des notifications
        $('.notification .close').on('click', function() {
            $(this).parent().fadeOut();
        });
    }
    
    /**
     * Initialiser les formulaires AJAX
     */
    function initAjaxForms() {
        // Formulaire de recherche
        $('#search-form').on('submit', function(e) {
            e.preventDefault();
            
            var searchTerm = $('#search-term').val();
            var searchType = $('#search-type').val();
            
            performSearch(searchTerm, searchType);
        });
        
        // Formulaire de filtrage
        $('.filter-form select, .filter-form input').on('change', function() {
            var form = $(this).closest('form');
            var formData = form.serialize();
            
            performFilter(formData);
        });
    }
    
    /**
     * Effectuer une recherche
     */
    function performSearch(term, type) {
        var competitionId = getCompetitionIdFromUrl();
        
        $.ajax({
            url: adm_hb_sports_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'search_content',
                nonce: adm_hb_sports_ajax.nonce,
                competition_id: competitionId,
                search_term: term,
                search_type: type
            },
            success: function(response) {
                if (response.success) {
                    updateSearchResults(response.data);
                } else {
                    showNotification('Aucun résultat trouvé.', 'info');
                }
            },
            error: function() {
                showNotification('Erreur de connexion.', 'error');
            }
        });
    }
    
    /**
     * Effectuer un filtrage
     */
    function performFilter(formData) {
        var competitionId = getCompetitionIdFromUrl();
        
        $.ajax({
            url: adm_hb_sports_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'filter_content',
                nonce: adm_hb_sports_ajax.nonce,
                competition_id: competitionId,
                form_data: formData
            },
            success: function(response) {
                if (response.success) {
                    updateFilteredResults(response.data);
                } else {
                    showNotification('Erreur lors du filtrage.', 'error');
                }
            },
            error: function() {
                showNotification('Erreur de connexion.', 'error');
            }
        });
    }
    
    /**
     * Mettre à jour les résultats de recherche
     */
    function updateSearchResults(data) {
        $('.search-results').html(data.html);
        
        if (data.count > 0) {
            showNotification(data.count + ' résultat(s) trouvé(s).', 'success');
        } else {
            showNotification('Aucun résultat trouvé.', 'info');
        }
    }
    
    /**
     * Mettre à jour les résultats filtrés
     */
    function updateFilteredResults(data) {
        $('.filtered-content').html(data.html);
    }
    
    /**
     * Afficher une notification
     */
    function showNotification(message, type) {
        var notificationClass = 'notification ' + type;
        var notification = '<div class="' + notificationClass + '">' +
                          '<span class="close">&times;</span>' +
                          '<p>' + message + '</p>' +
                          '</div>';
        
        $('body').append(notification);
        
        // Positionner la notification
        var notificationElement = $('.notification').last();
        notificationElement.css({
            position: 'fixed',
            top: '20px',
            right: '20px',
            zIndex: 9999,
            padding: '15px 20px',
            borderRadius: '5px',
            color: 'white',
            fontWeight: '600',
            boxShadow: '0 4px 6px rgba(0, 0, 0, 0.1)',
            maxWidth: '300px'
        });
        
        // Styles selon le type
        switch(type) {
            case 'success':
                notificationElement.css('background', '#28a745');
                break;
            case 'error':
                notificationElement.css('background', '#dc3545');
                break;
            case 'warning':
                notificationElement.css('background', '#ffc107');
                notificationElement.css('color', '#212529');
                break;
            case 'info':
                notificationElement.css('background', '#17a2b8');
                break;
        }
        
        // Animation d'entrée
        notificationElement.hide().fadeIn();
        
        // Auto-hide après 5 secondes
        setTimeout(function() {
            notificationElement.fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
        
        // Fermeture manuelle
        notificationElement.find('.close').on('click', function() {
            notificationElement.fadeOut(function() {
                $(this).remove();
            });
        });
    }
    
    /**
     * Obtenir l'ID de compétition depuis l'URL
     */
    function getCompetitionIdFromUrl() {
        var urlParams = new URLSearchParams(window.location.search);
        return urlParams.get('competition_id') || $('[data-competition-id]').data('competition-id');
    }
    
    /**
     * Formater une date
     */
    function formatDate(date, format) {
        var months = [
            'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
            'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'
        ];
        
        var days = [
            'Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'
        ];
        
        switch(format) {
            case 'F Y':
                return months[date.getMonth()] + ' ' + date.getFullYear();
            case 'd/m/Y':
                return date.getDate().toString().padStart(2, '0') + '/' +
                       (date.getMonth() + 1).toString().padStart(2, '0') + '/' +
                       date.getFullYear();
            case 'H:i':
                return date.getHours().toString().padStart(2, '0') + ':' +
                       date.getMinutes().toString().padStart(2, '0');
            default:
                return date.toLocaleDateString('fr-FR');
        }
    }
    
    /**
     * Formater un nombre
     */
    function formatNumber(number) {
        return number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, " ");
    }
    
    /**
     * Animer un compteur
     */
    function animateCounter(element, target, duration) {
        var start = 0;
        var increment = target / (duration / 16);
        
        function updateCounter() {
            start += increment;
            if (start < target) {
                element.text(Math.floor(start));
                requestAnimationFrame(updateCounter);
            } else {
                element.text(target);
            }
        }
        
        updateCounter();
    }
    
    /**
     * Initialiser les animations de compteurs
     */
    function initCounterAnimations() {
        $('.summary-number').each(function() {
            var element = $(this);
            var target = parseInt(element.text());
            
            if (!isNaN(target)) {
                element.text('0');
                animateCounter(element, target, 1000);
            }
        });
    }
    
    /**
     * Observer les éléments pour les animations
     */
    function initIntersectionObserver() {
        var observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate');
                    
                    // Animer les compteurs si c'est la section résumé
                    if (entry.target.classList.contains('competition-summary')) {
                        initCounterAnimations();
                    }
                }
            });
        }, {
            threshold: 0.1
        });
        
        // Observer les éléments à animer
        $('.competition-summary, .news-item, .team-card, .match-item, .result-item, .gallery-item, .nomination-item').each(function() {
            observer.observe(this);
        });
    }
    
    /**
     * Initialiser les animations
     */
    function initAnimations() {
        // Ajouter les styles CSS pour les animations
        var style = $('<style>')
            .text(`
                .competition-summary, .news-item, .team-card, .match-item, .result-item, .gallery-item, .nomination-item {
                    opacity: 0;
                    transform: translateY(30px);
                    transition: opacity 0.6s ease, transform 0.6s ease;
                }
                
                .competition-summary.animate, .news-item.animate, .team-card.animate, .match-item.animate, .result-item.animate, .gallery-item.animate, .nomination-item.animate {
                    opacity: 1;
                    transform: translateY(0);
                }
                
                .lightbox-overlay {
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0, 0, 0, 0.9);
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    z-index: 10000;
                    opacity: 0;
                    transition: opacity 0.3s ease;
                }
                
                .lightbox-overlay.active {
                    opacity: 1;
                }
                
                .lightbox-content {
                    position: relative;
                    max-width: 90%;
                    max-height: 90%;
                }
                
                .lightbox-content img {
                    max-width: 100%;
                    max-height: 100%;
                    object-fit: contain;
                }
                
                .lightbox-title {
                    color: white;
                    text-align: center;
                    margin-top: 10px;
                    font-size: 1.1em;
                }
                
                .lightbox-close {
                    position: absolute;
                    top: -40px;
                    right: 0;
                    background: none;
                    border: none;
                    color: white;
                    font-size: 2em;
                    cursor: pointer;
                    padding: 0;
                    width: 40px;
                    height: 40px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                
                .lightbox-close:hover {
                    background: rgba(255, 255, 255, 0.1);
                    border-radius: 50%;
                }
            `);
        
        $('head').append(style);
        
        // Initialiser l'observer d'intersection
        initIntersectionObserver();
    }
    
    // Initialiser les animations
    initAnimations();
    
    /**
     * Gestionnaire d'événements pour les liens internes
     */
    $('a[href^="#"]').on('click', function(e) {
        e.preventDefault();
        
        var target = $(this.getAttribute('href'));
        if (target.length) {
            $('html, body').animate({
                scrollTop: target.offset().top - 100
            }, 800);
        }
    });
    
    /**
     * Gestionnaire d'événements pour les boutons de partage
     */
    $('.share-button').on('click', function(e) {
        e.preventDefault();
        
        var url = window.location.href;
        var title = document.title;
        var platform = $(this).data('platform');
        
        var shareUrl = '';
        switch(platform) {
            case 'facebook':
                shareUrl = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url);
                break;
            case 'twitter':
                shareUrl = 'https://twitter.com/intent/tweet?url=' + encodeURIComponent(url) + '&text=' + encodeURIComponent(title);
                break;
            case 'linkedin':
                shareUrl = 'https://www.linkedin.com/sharing/share-offsite/?url=' + encodeURIComponent(url);
                break;
            case 'whatsapp':
                shareUrl = 'https://wa.me/?text=' + encodeURIComponent(title + ' ' + url);
                break;
        }
        
        if (shareUrl) {
            window.open(shareUrl, '_blank', 'width=600,height=400');
        }
    });
    
}); 

/**
 * Système de mise à jour en temps réel des statuts des matchs
 */
class RealTimeMatchStatus {
    constructor() {
        this.updateInterval = null;
        this.lastUpdate = {};
        this.init();
    }
    
    init() {
        // Démarrer la surveillance en temps réel
        this.startRealTimeUpdates();
        
        // Ajouter les écouteurs d'événements pour les interactions utilisateur
        this.addEventListeners();
    }
    
    startRealTimeUpdates() {
        // Mettre à jour toutes les 30 secondes
        this.updateInterval = setInterval(() => {
            this.checkForUpdates();
        }, 30000);
        
        // Première vérification immédiate
        this.checkForUpdates();
    }
    
    checkForUpdates() {
        const matchElements = document.querySelectorAll('.match-item, .result-item');
        if (matchElements.length === 0) return;
        
        const matchIds = Array.from(matchElements).map(el => {
            return el.dataset.matchId || el.querySelector('[data-match-id]')?.dataset.matchId;
        }).filter(id => id);
        
        if (matchIds.length === 0) return;
        
        // Vérifier les mises à jour via AJAX
        this.fetchMatchUpdates(matchIds);
    }
    
    fetchMatchUpdates(matchIds) {
        const data = {
            action: 'get_match_updates',
            match_ids: matchIds,
            nonce: admHBSportsAjax.nonce
        };
        
        fetch(admHBSportsAjax.ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data.updates) {
                this.applyUpdates(data.data.updates);
            }
        })
        .catch(error => {
            console.error('Erreur lors de la vérification des mises à jour:', error);
        });
    }
    
    applyUpdates(updates) {
        updates.forEach(update => {
            const matchElement = document.querySelector(`[data-match-id="${update.match_id}"]`);
            if (!matchElement) return;
            
            // Mettre à jour le statut
            this.updateMatchStatus(matchElement, update);
            
            // Mettre à jour les scores si disponibles
            if (update.scores) {
                this.updateMatchScores(matchElement, update.scores);
            }
            
            // Afficher une notification si le statut a changé
            if (update.status_changed) {
                this.showStatusNotification(update);
            }
        });
    }
    
    updateMatchStatus(matchElement, update) {
        const statusElement = matchElement.querySelector('.match-status');
        if (!statusElement) return;
        
        const oldStatus = statusElement.textContent.trim();
        const newStatus = this.getStatusLabel(update.status);
        
        if (oldStatus !== newStatus) {
            // Animation de changement de statut
            statusElement.style.transition = 'all 0.3s ease';
            statusElement.style.transform = 'scale(1.1)';
            statusElement.style.backgroundColor = '#ffeb3b';
            
            setTimeout(() => {
                statusElement.className = `match-status status-${update.status}`;
                statusElement.textContent = newStatus;
                statusElement.style.transform = 'scale(1)';
                statusElement.style.backgroundColor = '';
            }, 300);
        }
    }
    
    updateMatchScores(matchElement, scores) {
        // Mettre à jour les scores dans l'élément
        const homeScoreElement = matchElement.querySelector('.team-score.home, .home .team-score');
        const awayScoreElement = matchElement.querySelector('.team-score.away, .away .team-score');
        
        if (homeScoreElement && scores.home_score !== undefined) {
            homeScoreElement.textContent = scores.home_score;
        }
        
        if (awayScoreElement && scores.away_score !== undefined) {
            awayScoreElement.textContent = scores.away_score;
        }
        
        // Mettre à jour le score mi-temps si disponible
        if (scores.half_time) {
            const halfTimeElement = matchElement.querySelector('.result-half-time');
            if (halfTimeElement) {
                halfTimeElement.textContent = `Mi-temps : ${scores.half_time.home}-${scores.half_time.away}`;
            }
        }
    }
    
    showStatusNotification(update) {
        const notification = document.createElement('div');
        notification.className = 'match-status-notification';
        notification.innerHTML = `
            <div class="notification-content">
                <span class="notification-icon">⚽</span>
                <span class="notification-text">
                    Le match ${update.match_title} est maintenant ${this.getStatusLabel(update.status).toLowerCase()}
                </span>
                <button class="notification-close">&times;</button>
            </div>
        `;
        
        // Ajouter au DOM
        document.body.appendChild(notification);
        
        // Animation d'entrée
        setTimeout(() => {
            notification.classList.add('show');
        }, 100);
        
        // Auto-fermeture après 5 secondes
        setTimeout(() => {
            this.hideNotification(notification);
        }, 5000);
        
        // Fermeture manuelle
        notification.querySelector('.notification-close').addEventListener('click', () => {
            this.hideNotification(notification);
        });
    }
    
    hideNotification(notification) {
        notification.classList.remove('show');
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }
    
    getStatusLabel(status) {
        const labels = {
            'scheduled': 'Programmé',
            'in_progress': 'En cours',
            'completed': 'Terminé',
            'cancelled': 'Annulé',
            'postponed': 'Reporté'
        };
        return labels[status] || status;
    }
    
    addEventListeners() {
        // Écouter les clics sur les matchs pour plus d'informations
        document.addEventListener('click', (e) => {
            const matchItem = e.target.closest('.match-item, .result-item');
            if (matchItem) {
                this.showMatchDetails(matchItem);
            }
        });
        
        // Écouter les changements de statut en temps réel (pour les admins)
        if (document.body.classList.contains('admin-bar')) {
            this.addAdminListeners();
        }
    }
    
    showMatchDetails(matchItem) {
        const matchId = matchItem.dataset.matchId;
        if (!matchId) return;
        
        // Créer une modal avec les détails du match
        const modal = document.createElement('div');
        modal.className = 'match-details-modal';
        modal.innerHTML = `
            <div class="modal-overlay"></div>
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Détails du match</h3>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="loading">Chargement...</div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // Charger les détails du match
        this.loadMatchDetails(matchId, modal);
        
        // Fermeture de la modal
        modal.querySelector('.modal-close').addEventListener('click', () => {
            this.closeModal(modal);
        });
        
        modal.querySelector('.modal-overlay').addEventListener('click', () => {
            this.closeModal(modal);
        });
    }
    
    loadMatchDetails(matchId, modal) {
        const data = {
            action: 'get_match_details',
            match_id: matchId,
            nonce: admHBSportsAjax.nonce
        };
        
        fetch(admHBSportsAjax.ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                modal.querySelector('.modal-body').innerHTML = data.data.html;
            } else {
                modal.querySelector('.modal-body').innerHTML = '<p>Erreur lors du chargement des détails.</p>';
            }
        })
        .catch(error => {
            modal.querySelector('.modal-body').innerHTML = '<p>Erreur de connexion.</p>';
        });
    }
    
    closeModal(modal) {
        modal.classList.add('closing');
        setTimeout(() => {
            if (modal.parentNode) {
                modal.parentNode.removeChild(modal);
            }
        }, 300);
    }
    
    addAdminListeners() {
        // Pour les administrateurs, permettre la modification rapide du statut
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('quick-status-change')) {
                e.preventDefault();
                this.showQuickStatusChange(e.target);
            }
        });
    }
    
    showQuickStatusChange(button) {
        const matchId = button.dataset.matchId;
        const currentStatus = button.dataset.currentStatus;
        
        const statusOptions = [
            { value: 'scheduled', label: 'Programmé' },
            { value: 'in_progress', label: 'En cours' },
            { value: 'completed', label: 'Terminé' },
            { value: 'cancelled', label: 'Annulé' },
            { value: 'postponed', label: 'Reporté' }
        ];
        
        const select = document.createElement('select');
        select.className = 'quick-status-select';
        statusOptions.forEach(option => {
            const optionElement = document.createElement('option');
            optionElement.value = option.value;
            optionElement.textContent = option.label;
            optionElement.selected = option.value === currentStatus;
            select.appendChild(optionElement);
        });
        
        select.addEventListener('change', (e) => {
            this.updateMatchStatusAjax(matchId, e.target.value);
        });
        
        button.parentNode.replaceChild(select, button);
        
        // Focus sur le select
        select.focus();
    }
    
    updateMatchStatusAjax(matchId, newStatus) {
        const data = {
            action: 'update_match_status',
            match_id: matchId,
            status: newStatus,
            nonce: admHBSportsAjax.nonce
        };
        
        fetch(admHBSportsAjax.ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Mettre à jour l'affichage
                this.checkForUpdates();
            } else {
                alert('Erreur lors de la mise à jour du statut');
            }
        })
        .catch(error => {
            alert('Erreur de connexion');
        });
    }
    
    stop() {
        if (this.updateInterval) {
            clearInterval(this.updateInterval);
            this.updateInterval = null;
        }
    }
}

// Initialiser le système de mise à jour en temps réel
document.addEventListener('DOMContentLoaded', function() {
    if (typeof admHBSportsAjax !== 'undefined') {
        window.realTimeMatchStatus = new RealTimeMatchStatus();
    }
}); 