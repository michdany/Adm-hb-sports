/**
 * JavaScript pour les Statistiques de Joueur IHF
 */

jQuery(document).ready(function($) {
    
    // Gestion du sélecteur de joueur
    $('#player-select').on('change', function() {
        const playerId = $(this).val();
        const matchId = $(this).data('match-id');
        
        if (playerId) {
            loadPlayerStatistics(playerId, matchId);
            $('#player-statistics-form').show();
            $('#player-stats-summary').hide();
        } else {
            $('#player-statistics-form').hide();
            $('#player-stats-summary').hide();
        }
    });
    
    // Gestion du formulaire de statistiques joueur
    $('#player-statistics-form').on('submit', function(e) {
        e.preventDefault();
        
        const $form = $(this);
        const $submitButton = $form.find('button[type="submit"]');
        const $status = $form.find('.save-status');
        const matchId = $form.data('match-id');
        const playerId = $('#player-select').val();
        
        if (!playerId) {
            showValidationMessage($form, 'Veuillez sélectionner un joueur');
            return;
        }
        
        // Récupérer toutes les données du formulaire
        const formData = new FormData();
        formData.append('action', 'save_player_match_statistics');
        formData.append('nonce', playerStats.nonce);
        formData.append('match_id', matchId);
        formData.append('player_id', playerId);
        
        // Ajouter tous les champs du formulaire
        $form.find('input[type="number"]').each(function() {
            const $input = $(this);
            formData.append($input.attr('name'), $input.val());
        });
        
        // Afficher l'état de sauvegarde
        $submitButton.prop('disabled', true);
        $status.removeClass('saved error').addClass('saving').text(playerStats.strings.saving);
        
        // Envoyer les données via AJAX
        $.ajax({
            url: playerStats.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $status.removeClass('saving error').addClass('saved').text(playerStats.strings.saved);
                    
                    // Afficher un message de succès temporaire
                    setTimeout(function() {
                        $status.removeClass('saved').text('');
                    }, 3000);
                    
                    // Mettre à jour les statistiques globales
                    updatePlayerGlobalStatistics(playerId);
                } else {
                    $status.removeClass('saving saved').addClass('error').text(response.data || playerStats.strings.error);
                }
            },
            error: function() {
                $status.removeClass('saving saved').addClass('error').text(playerStats.strings.error);
            },
            complete: function() {
                $submitButton.prop('disabled', false);
            }
        });
    });
    
    // Gestion du bouton de calcul des statistiques
    $('#calculate-stats').on('click', function() {
        const playerId = $('#player-select').val();
        
        if (!playerId) {
            showValidationMessage($('#player-statistics-form'), 'Veuillez sélectionner un joueur');
            return;
        }
        
        const $button = $(this);
        const $status = $('.save-status');
        
        $button.prop('disabled', true);
        $status.removeClass('saved error').addClass('saving').text(playerStats.strings.calculating);
        
        $.ajax({
            url: playerStats.ajaxurl,
            type: 'POST',
            data: {
                action: 'calculate_player_statistics',
                nonce: playerStats.nonce,
                player_id: playerId
            },
            success: function(response) {
                if (response.success) {
                    $status.removeClass('saving error').addClass('saved').text(playerStats.strings.calculated);
                    displayPlayerStatisticsSummary(response.data);
                } else {
                    $status.removeClass('saving saved').addClass('error').text(response.data || 'Erreur lors du calcul');
                }
            },
            error: function() {
                $status.removeClass('saving saved').addClass('error').text('Erreur lors du calcul');
            },
            complete: function() {
                $button.prop('disabled', false);
            }
        });
    });
    
    // Validation automatique des champs
    $('input[type="number"]').on('input', function() {
        const $input = $(this);
        const value = parseInt($input.val()) || 0;
        const fieldName = $input.attr('name');
        
        // Validation des valeurs négatives
        if (value < 0) {
            $input.val(0);
        }
        
        // Validation spécifique selon le type de champ
        validatePlayerStatistics($input, value, fieldName);
        
        // Calcul automatique des efficacités
        calculateEfficiencies();
    });
    
    // Fonction de validation des statistiques joueur
    function validatePlayerStatistics($input, value, fieldName) {
        // Validation des tentatives vs réussites
        if (fieldName.includes('_attempts')) {
            const goalsField = fieldName.replace('_attempts', '_goals');
            const $goalsInput = $(`input[name="${goalsField}"]`);
            const goals = parseInt($goalsInput.val()) || 0;
            
            if (value < goals) {
                $input.val(goals);
                showValidationMessage($input, 'Les tentatives ne peuvent pas être inférieures aux réussites');
            }
        }
        
        // Validation des minutes jouées (max 70 pour un match normal)
        if (fieldName === 'player_minutes_played') {
            if (value > 70) {
                $input.val(70);
                showValidationMessage($input, 'Maximum 70 minutes par match');
            }
        }
        
        // Validation des cartons
        if (fieldName === 'player_yellow_cards') {
            if (value > 2) {
                $input.val(2);
                showValidationMessage($input, 'Maximum 2 cartons jaunes par match');
            }
        }
        
        if (fieldName === 'player_red_cards' || fieldName === 'player_disqualifications') {
            if (value > 1) {
                $input.val(1);
                showValidationMessage($input, 'Maximum 1 carton rouge/disqualification par match');
            }
        }
    }
    
    // Fonction pour calculer les efficacités
    function calculateEfficiencies() {
        const efficiencies = [
            { goals: 'player_seven_meter_goals', attempts: 'player_seven_meter_attempts', label: '7m' },
            { goals: 'player_free_throw_goals', attempts: 'player_free_throw_attempts', label: 'Tirs francs' },
            { goals: 'player_field_goals', attempts: 'player_field_attempts', label: 'Tirs de jeu' }
        ];
        
        efficiencies.forEach(function(efficiency) {
            const goals = parseInt($(`input[name="${efficiency.goals}"]`).val()) || 0;
            const attempts = parseInt($(`input[name="${efficiency.attempts}"]`).val()) || 0;
            
            if (attempts > 0) {
                const percentage = Math.round((goals / attempts) * 100);
                const efficiencyClass = percentage >= 80 ? 'efficiency-high' : 
                                      percentage >= 60 ? 'efficiency-medium' : 'efficiency-low';
                
                // Afficher l'efficacité à côté du champ
                let $efficiencyIndicator = $(`.efficiency-indicator[data-field="${efficiency.goals}"]`);
                if ($efficiencyIndicator.length === 0) {
                    $efficiencyIndicator = $(`<span class="efficiency-indicator" data-field="${efficiency.goals}"></span>`);
                    $(`input[name="${efficiency.goals}"]`).after($efficiencyIndicator);
                }
                
                $efficiencyIndicator.removeClass('efficiency-high efficiency-medium efficiency-low')
                                   .addClass(efficiencyClass)
                                   .text(`${percentage}%`);
            }
        });
    }
    
    // Fonction pour charger les statistiques d'un joueur
    function loadPlayerStatistics(playerId, matchId) {
        $.ajax({
            url: playerStats.ajaxurl,
            type: 'POST',
            data: {
                action: 'get_player_match_statistics',
                nonce: playerStats.nonce,
                match_id: matchId,
                player_id: playerId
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
                    
                    // Calculer les efficacités
                    calculateEfficiencies();
                    
                    // Afficher/masquer la section gardien selon le poste
                    checkPlayerPosition(playerId);
                }
            }
        });
    }
    
    // Fonction pour vérifier le poste du joueur
    function checkPlayerPosition(playerId) {
        // Cette fonction devrait récupérer le poste du joueur via AJAX
        // Pour l'instant, on utilise une approche simplifiée
        const selectedOption = $(`#player-select option[value="${playerId}"]`);
        const position = selectedOption.text().match(/\((.*?)\)/);
        
        if (position && position[1] === 'Gardien de but') {
            $('.goalkeeper-stats').show();
        } else {
            $('.goalkeeper-stats').hide();
        }
    }
    
    // Fonction pour mettre à jour les statistiques globales
    function updatePlayerGlobalStatistics(playerId) {
        // Cette fonction peut être utilisée pour mettre à jour les statistiques globales
        // après la sauvegarde des statistiques de match
        console.log('Mise à jour des statistiques globales pour le joueur:', playerId);
    }
    
    // Fonction pour afficher le résumé des statistiques
    function displayPlayerStatisticsSummary(statistics) {
        const $summary = $('#player-stats-summary');
        const $content = $summary.find('.stats-summary-content');
        
        $content.empty();
        
        // Créer les éléments de résumé
        const summaryItems = [
            { label: 'Matchs joués', value: statistics.total_matches, percentage: null },
            { label: 'Buts marqués', value: statistics.total_goals, percentage: null },
            { label: 'Passes décisives', value: statistics.total_assists, percentage: null },
            { label: 'Efficacité 7m', value: statistics.total_seven_meter_goals, 
              percentage: statistics.total_seven_meter_attempts > 0 ? 
                Math.round((statistics.total_seven_meter_goals / statistics.total_seven_meter_attempts) * 100) : 0 },
            { label: 'Arrêts (gardien)', value: statistics.total_saves, percentage: null },
            { label: 'Cartons jaunes', value: statistics.total_yellow_cards, percentage: null },
            { label: 'Exclusions 2min', value: statistics.total_two_minute_suspensions, percentage: null }
        ];
        
        summaryItems.forEach(function(item) {
            const $item = $(`
                <div class="stat-summary-item">
                    <div class="stat-label">${item.label}</div>
                    <div class="stat-value">${item.value}</div>
                    ${item.percentage !== null ? `<div class="stat-percentage">${item.percentage}%</div>` : ''}
                </div>
            `);
            $content.append($item);
        });
        
        $summary.show();
    }
    
    // Fonction pour afficher les messages de validation
    function showValidationMessage($element, message) {
        // Supprimer les anciens messages
        $element.siblings('.validation-message').remove();
        
        // Créer et afficher le nouveau message
        const $message = $('<div class="validation-message">' + message + '</div>');
        $element.after($message);
        
        // Supprimer le message après 3 secondes
        setTimeout(function() {
            $message.fadeOut(function() {
                $(this).remove();
            });
        }, 3000);
    }
    
    // Amélioration de l'UX : focus automatique sur le premier champ
    $('#player-statistics-form').on('show', function() {
        setTimeout(function() {
            $('#player-statistics-form input[type="number"]').first().focus();
        }, 100);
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
    
    // Fonction pour exporter les statistiques
    function exportPlayerStatistics(playerId, matchId) {
        const $form = $('#player-statistics-form');
        const formData = new FormData($form[0]);
        formData.append('action', 'export_player_statistics');
        formData.append('nonce', playerStats.nonce);
        formData.append('player_id', playerId);
        formData.append('match_id', matchId);
        
        // Créer un lien de téléchargement temporaire
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob([formData]));
        link.download = `player-statistics-${playerId}-match-${matchId}.csv`;
        link.click();
    }
    
    // Ajouter un bouton d'export si nécessaire
    if ($('#player-statistics-form').length) {
        const $exportButton = $('<button type="button" class="button button-secondary" style="margin-left: 10px;">Exporter CSV</button>');
        $exportButton.on('click', function() {
            const playerId = $('#player-select').val();
            const matchId = $('#player-select').data('match-id');
            if (playerId && matchId) {
                exportPlayerStatistics(playerId, matchId);
            }
        });
        $('.submit-section').append($exportButton);
    }
}); 