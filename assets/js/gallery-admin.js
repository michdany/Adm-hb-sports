/**
 * JavaScript pour l'administration des galeries
 */

jQuery(document).ready(function($) {
    
    // Variables globales
    var mediaFrame;
    var selectedImages = [];
    
    // Initialisation
    initGalleryAdmin();
    
    /**
     * Initialiser l'administration de la galerie
     */
    function initGalleryAdmin() {
        // Gestion du changement de compétition
        $('#gallery_competition').on('change', function() {
            var competitionId = $(this).val();
            updateMatchesDropdown(competitionId);
        });
        
        // Gestion du changement de match
        $('#gallery_match').on('change', function() {
            var matchId = $(this).val();
            updateMatchInfo(matchId);
        });
        
        // Gestion des images
        initImageManagement();
        
        // Initialiser les informations du match si déjà sélectionné
        var initialMatchId = $('#gallery_match').val();
        if (initialMatchId) {
            updateMatchInfo(initialMatchId);
        }
    }
    
    /**
     * Mettre à jour la liste des matches selon la compétition
     */
    function updateMatchesDropdown(competitionId) {
        var $matchSelect = $('#gallery_match');
        var $matchInfo = $('#gallery-match-info');
        
        // Vider la liste
        $matchSelect.html('<option value="">' + galleryAjax.strings.selectMatch + '</option>');
        $matchInfo.hide();
        
        if (!competitionId) {
            return;
        }
        
        // Afficher un indicateur de chargement
        $matchSelect.prop('disabled', true);
        
        // Récupérer les matches via AJAX
        $.ajax({
            url: galleryAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'get_matches_by_competition',
                nonce: galleryAjax.nonce,
                competition_id: competitionId
            },
            success: function(response) {
                if (response && response.length > 0) {
                    $.each(response, function(index, match) {
                        var option = $('<option>')
                            .val(match.id)
                            .text(match.title);
                        $matchSelect.append(option);
                    });
                } else {
                    $matchSelect.append('<option value="" disabled>' + galleryAjax.strings.noMatches + '</option>');
                }
            },
            error: function() {
                $matchSelect.append('<option value="" disabled>' + galleryAjax.strings.errorLoading + '</option>');
            },
            complete: function() {
                $matchSelect.prop('disabled', false);
            }
        });
    }
    
    /**
     * Mettre à jour les informations du match sélectionné
     */
    function updateMatchInfo(matchId) {
        var $matchInfo = $('#gallery-match-info');
        var $matchDetails = $('#match-details');
        
        if (!matchId) {
            $matchInfo.hide();
            return;
        }
        
        // Récupérer les informations du match
        var $selectedOption = $('#gallery_match option:selected');
        var matchText = $selectedOption.text();
        
        if (matchText) {
            $matchDetails.html('<p><strong>' + matchText + '</strong></p>');
            $matchInfo.show();
        } else {
            $matchInfo.hide();
        }
    }
    
    /**
     * Initialiser la gestion des images
     */
    function initImageManagement() {
        // Bouton pour ajouter des images
        $('#add-gallery-images').on('click', function() {
            openMediaLibrary('upload');
        });
        
        // Bouton pour sélectionner depuis la bibliothèque
        $('#select-from-library').on('click', function() {
            openMediaLibrary('library');
        });
        
        // Suppression d'images
        $(document).on('click', '.remove-image', function() {
            var $imageItem = $(this).closest('.gallery-image-item');
            $imageItem.fadeOut(300, function() {
                $(this).remove();
            });
        });
        
        // Réorganisation des images par drag & drop
        initImageDragDrop();
    }
    
    /**
     * Ouvrir la bibliothèque de médias
     */
    function openMediaLibrary(mode) {
        // Fermer le frame existant s'il y en a un
        if (mediaFrame) {
            mediaFrame.close();
        }
        
        // Créer un nouveau frame
        mediaFrame = wp.media({
            title: galleryAjax.strings.selectImages,
            button: {
                text: galleryAjax.strings.useImages
            },
            multiple: true,
            library: {
                type: 'image'
            }
        });
        
        // Gérer la sélection
        mediaFrame.on('select', function() {
            var attachments = mediaFrame.state().get('selection').toJSON();
            addImagesToGallery(attachments);
        });
        
        // Ouvrir le frame
        mediaFrame.open();
    }
    
    /**
     * Ajouter des images à la galerie
     */
    function addImagesToGallery(attachments) {
        var $grid = $('#gallery-images-grid');
        
        $.each(attachments, function(index, attachment) {
            var imageHtml = createImageItem(attachment);
            $grid.append(imageHtml);
        });
    }
    
    /**
     * Créer un élément d'image
     */
    function createImageItem(attachment) {
        var imageUrl = attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
        var imageTitle = attachment.title || attachment.filename;
        
        return `
            <div class="gallery-image-item" data-image-id="${attachment.id}">
                <img src="${imageUrl}" alt="${imageTitle}" />
                <div class="gallery-image-actions">
                    <button type="button" class="button remove-image">${galleryAjax.strings.removeImage}</button>
                </div>
                <input type="hidden" name="gallery_images[]" value="${attachment.id}" />
            </div>
        `;
    }
    
    /**
     * Initialiser le drag & drop pour les images
     */
    function initImageDragDrop() {
        var $grid = $('#gallery-images-grid');
        
        if ($grid.length && typeof $.fn.sortable !== 'undefined') {
            $grid.sortable({
                items: '.gallery-image-item',
                placeholder: 'gallery-image-placeholder',
                tolerance: 'pointer',
                update: function(event, ui) {
                    // Mettre à jour l'ordre des inputs cachés
                    updateImageOrder();
                }
            });
        }
    }
    
    /**
     * Mettre à jour l'ordre des images
     */
    function updateImageOrder() {
        var $grid = $('#gallery-images-grid');
        var $images = $grid.find('.gallery-image-item');
        
        $images.each(function(index) {
            var imageId = $(this).data('image-id');
            $(this).find('input[name="gallery_images[]"]').val(imageId);
        });
    }
    
    /**
     * Validation avant sauvegarde
     */
    $('form#post').on('submit', function(e) {
        var $competition = $('#gallery_competition');
        var $match = $('#gallery_match');
        var $type = $('#gallery_type');
        
        // Validation de base
        if (!$competition.val()) {
            alert(galleryAjax.strings.selectCompetition);
            $competition.focus();
            e.preventDefault();
            return false;
        }
        
        if ($type.val() === 'match' && !$match.val()) {
            alert(galleryAjax.strings.selectMatchForMatchType);
            $match.focus();
            e.preventDefault();
            return false;
        }
        
        // Validation des images
        var $images = $('#gallery-images-grid .gallery-image-item');
        if ($images.length === 0) {
            if (!confirm(galleryAjax.strings.noImagesConfirm)) {
                e.preventDefault();
                return false;
            }
        }
    });
    
    /**
     * Auto-sauvegarde des informations du match
     */
    function autoSaveMatchInfo() {
        var $match = $('#gallery_match');
        var matchId = $match.val();
        
        if (matchId) {
            // Mettre à jour automatiquement la date de l'événement
            var $selectedOption = $match.find('option:selected');
            var matchText = $selectedOption.text();
            
            // Extraire la date du texte du match
            var dateMatch = matchText.match(/(\d{2}\/\d{2}\/\d{4})/);
            if (dateMatch) {
                var dateParts = dateMatch[1].split('/');
                var formattedDate = dateParts[2] + '-' + dateParts[1] + '-' + dateParts[0];
                $('#gallery_event_date').val(formattedDate);
            }
        }
    }
    
    // Auto-sauvegarde lors du changement de match
    $('#gallery_match').on('change', autoSaveMatchInfo);
    
    /**
     * Prévisualisation des images
     */
    $(document).on('click', '.gallery-image-item img', function() {
        var imageUrl = $(this).attr('src');
        var imageTitle = $(this).attr('alt');
        
        showImagePreview(imageUrl, imageTitle);
    });
    
    /**
     * Afficher la prévisualisation d'une image
     */
    function showImagePreview(imageUrl, imageTitle) {
        var overlay = $('<div class="image-preview-overlay">')
            .html(`
                <div class="image-preview-content">
                    <img src="${imageUrl}" alt="${imageTitle}" />
                    <div class="image-preview-title">${imageTitle}</div>
                    <button class="image-preview-close">&times;</button>
                </div>
            `)
            .appendTo('body');
        
        // Fermer la prévisualisation
        overlay.on('click', function(e) {
            if (e.target === this) {
                overlay.remove();
            }
        });
        
        overlay.find('.image-preview-close').on('click', function() {
            overlay.remove();
        });
        
        // Fermer avec la touche Escape
        $(document).on('keydown.preview', function(e) {
            if (e.key === 'Escape') {
                overlay.remove();
                $(document).off('keydown.preview');
            }
        });
    }
    
    /**
     * Styles CSS pour la prévisualisation
     */
    var previewStyles = `
        <style>
        .image-preview-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 100000;
        }
        
        .image-preview-content {
            position: relative;
            max-width: 90%;
            max-height: 90%;
        }
        
        .image-preview-content img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        
        .image-preview-title {
            color: white;
            text-align: center;
            margin-top: 10px;
            font-size: 14px;
        }
        
        .image-preview-close {
            position: absolute;
            top: -40px;
            right: 0;
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 0;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .image-preview-close:hover {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .gallery-image-placeholder {
            height: 150px;
            background: #f0f0f0;
            border: 2px dashed #ccc;
            border-radius: 4px;
        }
        </style>
    `;
    
    $('head').append(previewStyles);
    
}); 