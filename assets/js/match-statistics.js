/**
 * JavaScript pour les Statistiques de Match IHF
 */

jQuery(document).ready(function($) {
    
    // Gestion du formulaire de statistiques
    $('#match-statistics-form').on('submit', function(e) {
        e.preventDefault();
        
        const $form = $(this);
        const $submitButton = $form.find('button[type="submit"]');
        const $status = $form.find('.save-status');
        const matchId = $form.data('match-id');
        
        // Récupérer toutes les données du formulaire
        const formData = new FormData();
        formData.append('action', 'save_match_statistics');
        formData.append('nonce', matchStats.nonce);
        formData.append('match_id', matchId);
        
        // Ajouter tous les champs du formulaire
        $form.find('input[type="number"]').each(function() {
            const $input = $(this);
            formData.append($input.attr('name'), $input.val());
        });
        
        // Afficher l'état de sauvegarde
        $submitButton.prop('disabled', true);
        $status.removeClass('saved error').addClass('saving').text(matchStats.strings.saving);
        
        // Envoyer les données via AJAX
        $.ajax({
            url: matchStats.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $status.removeClass('saving error').addClass('saved').text(matchStats.strings.saved);
                    
                    // Afficher un message de succès temporaire
                    setTimeout(function() {
                        $status.removeClass('saved').text('');
                    }, 3000);
                    
                    // Mettre à jour les statistiques globales si nécessaire
                    updateGlobalStatistics(matchId);
                } else {
                    $status.removeClass('saving saved').addClass('error').text(response.data || matchStats.strings.error);
                }
            },
            error: function() {
                $status.removeClass('saving saved').addClass('error').text(matchStats.strings.error);
            },
            complete: function() {
                $submitButton.prop('disabled', false);
            }
        });
    });
    
    // Validation automatique des champs
    $('input[type="number"]').on('input', function() {
        const $input = $(this);
        const value = parseInt($input.val()) || 0;
        
        // Validation des valeurs négatives
        if (value < 0) {
            $input.val(0);
        }
        
        // Validation des statistiques liées
        validateRelatedStats($input);
    });
    
    // Fonction de validation des statistiques liées
    function validateRelatedStats($input) {
        const fieldName = $input.attr('name');
        const value = parseInt($input.val()) || 0;
        
        // Validation des tirs au but 7m
        if (fieldName.includes('seven_meter_goals')) {
            const team = fieldName.startsWith('home_') ? 'home' : 'away';
            const attemptsField = fieldName.replace('goals', 'attempts');
            const $attemptsInput = $(`input[name="${attemptsField}"]`);
            const attempts = parseInt($attemptsInput.val()) || 0;
            
            if (value > attempts) {
                $input.val(attempts);
                showValidationMessage($input, 'Les buts ne peuvent pas dépasser les tentatives');
            }
        }
        
        // Validation des tirs au but (penalties)
        if (fieldName.includes('penalty_goals')) {
            const team = fieldName.startsWith('home_') ? 'home' : 'away';
            const attemptsField = fieldName.replace('goals', 'attempts');
            const $attemptsInput = $(`input[name="${attemptsField}"]`);
            const attempts = parseInt($attemptsInput.val()) || 0;
            
            if (value > attempts) {
                $input.val(attempts);
                showValidationMessage($input, 'Les buts ne peuvent pas dépasser les tentatives');
            }
        }
        
        // Validation des mi-temps
        if (fieldName.includes('first_half') || fieldName.includes('second_half')) {
            const team = fieldName.startsWith('home_') ? 'home' : 'away';
            const totalField = fieldName.includes('first_half') ? 
                fieldName.replace('first_half', 'goals') : 
                fieldName.replace('second_half', 'goals');
            const $totalInput = $(`input[name="${totalField}"]`);
            const total = parseInt($totalInput.val()) || 0;
            
            const otherHalfField = fieldName.includes('first_half') ? 
                fieldName.replace('first_half', 'second_half') : 
                fieldName.replace('second_half', 'first_half');
            const $otherHalfInput = $(`input[name="${otherHalfField}"]`);
            const otherHalf = parseInt($otherHalfInput.val()) || 0;
            
            if (value + otherHalf > total) {
                $input.val(total - otherHalf);
                showValidationMessage($input, 'La somme des mi-temps ne peut pas dépasser le total');
            }
        }
        
        // Validation des time-outs (max 2 par mi-temps)
        if (fieldName.includes('timeouts')) {
            if (value > 2) {
                $input.val(2);
                showValidationMessage($input, 'Maximum 2 time-outs par mi-temps selon les règles IHF');
            }
        }
    }
    
    // Fonction pour afficher les messages de validation
    function showValidationMessage($input, message) {
        // Supprimer les anciens messages
        $input.siblings('.validation-message').remove();
        
        // Créer et afficher le nouveau message
        const $message = $('<div class="validation-message" style="color: #e74c3c; font-size: 0.9em; margin-top: 5px;">' + message + '</div>');
        $input.after($message);
        
        // Supprimer le message après 3 secondes
        setTimeout(function() {
            $message.fadeOut(function() {
                $(this).remove();
            });
        }, 3000);
    }
    
    // Fonction pour mettre à jour les statistiques globales
    function updateGlobalStatistics(matchId) {
        // Cette fonction peut être utilisée pour mettre à jour les statistiques globales
        // après la sauvegarde des statistiques de match
        console.log('Mise à jour des statistiques globales pour le match:', matchId);
    }
    
    // Calcul automatique des totaux
    function calculateTotals() {
        // Calculer les totaux des buts à partir des mi-temps
        ['home', 'away'].forEach(function(team) {
            const firstHalf = parseInt($(`input[name="${team}_first_half"]`).val()) || 0;
            const secondHalf = parseInt($(`input[name="${team}_second_half"]`).val()) || 0;
            const overtime = parseInt($(`input[name="${team}_overtime_goals"]`).val()) || 0;
            
            const total = firstHalf + secondHalf + overtime;
            $(`input[name="${team}_goals"]`).val(total);
        });
        
        // Calculer les totaux des time-outs
        calculateTimeouts();
    }
    
    // Calculer les totaux des time-outs
    function calculateTimeouts() {
        ['home', 'away'].forEach(function(team) {
            const firstHalf = parseInt($(`input[name="${team}_timeouts_first_half"]`).val()) || 0;
            const secondHalf = parseInt($(`input[name="${team}_timeouts_second_half"]`).val()) || 0;
            
            const total = firstHalf + secondHalf;
            $(`#${team}_total_timeouts`).text(total);
        });
    }
    
    // Écouter les changements pour recalculer les totaux
    $('input[name*="first_half"], input[name*="second_half"], input[name*="overtime_goals"]').on('input', function() {
        setTimeout(calculateTotals, 100);
    });
    
    // Écouter les changements des time-outs
    $('input[name*="timeouts"]').on('input', function() {
        setTimeout(calculateTimeouts, 100);
    });
    
    // Fonction pour charger les statistiques existantes
    function loadMatchStatistics(matchId) {
        $.ajax({
            url: matchStats.ajaxurl,
            type: 'POST',
            data: {
                action: 'get_match_statistics',
                nonce: matchStats.nonce,
                match_id: matchId
            },
            success: function(response) {
                if (response.success) {
                    // Remplir les champs avec les données existantes
                    Object.keys(response.data).forEach(function(field) {
                        const $input = $(`input[name="${field}"]`);
                        if ($input.length) {
                            $input.val(response.data[field]);
                        }
                    });
                }
            }
        });
    }
    
    // Charger les statistiques au chargement de la page
    const matchId = $('#match-statistics-form').data('match-id');
    if (matchId) {
        loadMatchStatistics(matchId);
    }
    
    // Fonction pour exporter les statistiques
    function exportMatchStatistics(matchId) {
        const $form = $('#match-statistics-form');
        const formData = new FormData($form[0]);
        formData.append('action', 'export_match_statistics');
        formData.append('nonce', matchStats.nonce);
        formData.append('match_id', matchId);
        
        // Créer un lien de téléchargement temporaire
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob([formData]));
        link.download = `match-statistics-${matchId}.csv`;
        link.click();
    }
    
    // Ajouter un bouton d'export si nécessaire
    if ($('#match-statistics-form').length) {
        const $exportButton = $('<button type="button" class="button button-secondary" style="margin-left: 10px;">Exporter CSV</button>');
        $exportButton.on('click', function() {
            exportMatchStatistics(matchId);
        });
        $('.submit-section').append($exportButton);
    }
    
    // Amélioration de l'UX : focus automatique sur le premier champ vide
    $('input[type="number"]').each(function() {
        const $input = $(this);
        if (!$input.val()) {
            $input.focus();
            return false; // Sortir de la boucle après le premier champ vide
        }
    });
    
    // Amélioration de l'UX : navigation au clavier
    $('input[type="number"]').on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const $nextInput = $(this).closest('tr').next().find('input[type="number"]');
            if ($nextInput.length) {
                $nextInput.focus();
            } else {
                // Passer à la section suivante
                const $nextSection = $(this).closest('.stat-section').next();
                if ($nextSection.length) {
                    $nextSection.find('input[type="number"]').first().focus();
                }
            }
        }
    });
}); 