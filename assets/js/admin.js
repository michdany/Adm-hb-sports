/**
 * JavaScript pour l'interface d'administration
 */

jQuery(document).ready(function($) {
    
    // Initialisation
    initAdminInterface();
    
    /**
     * Initialiser l'interface d'administration
     */
    function initAdminInterface() {
        // Gestion des groupes d'équipes
        initTeamGroups();
        
        // Gestion des statistiques de matchs
        initMatchStatistics();
        
        // Gestion des formulaires dynamiques
        initDynamicForms();
        
        // Gestion des notifications
        initNotifications();
    }
    
    /**
     * Initialiser la gestion des groupes d'équipes
     */
    function initTeamGroups() {
        // Création de groupe
        $('#create-group-form').on('submit', function(e) {
            e.preventDefault();
            
            var formData = $(this).serialize();
            
            $.ajax({
                url: adm_hb_sports_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'create_team_group',
                    nonce: adm_hb_sports_ajax.nonce,
                    form_data: formData
                },
                success: function(response) {
                    if (response.success) {
                        showNotification('Groupe créé avec succès !', 'success');
                        location.reload();
                    } else {
                        showNotification('Erreur lors de la création du groupe.', 'error');
                    }
                },
                error: function() {
                    showNotification('Erreur de connexion.', 'error');
                }
            });
        });
        
        // Suppression de groupe
        $('.delete-group').on('click', function(e) {
            e.preventDefault();
            
            if (confirm('Êtes-vous sûr de vouloir supprimer ce groupe ?')) {
                var groupId = $(this).data('group-id');
                
                $.ajax({
                    url: adm_hb_sports_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'delete_team_group',
                        nonce: adm_hb_sports_ajax.nonce,
                        group_id: groupId
                    },
                    success: function(response) {
                        if (response.success) {
                            showNotification('Groupe supprimé avec succès !', 'success');
                            location.reload();
                        } else {
                            showNotification('Erreur lors de la suppression du groupe.', 'error');
                        }
                    },
                    error: function() {
                        showNotification('Erreur de connexion.', 'error');
                    }
                });
            }
        });
    }
    
    /**
     * Initialiser la gestion des statistiques de matchs
     */
    function initMatchStatistics() {
        // Sauvegarde automatique des statistiques
        $('.statistic-field input').on('change', function() {
            var matchId = $('#match_id').val();
            var playerId = $(this).data('player-id');
            var field = $(this).attr('name');
            var value = $(this).val();
            
            $.ajax({
                url: adm_hb_sports_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'save_match_statistic',
                    nonce: adm_hb_sports_ajax.nonce,
                    match_id: matchId,
                    player_id: playerId,
                    field: field,
                    value: value
                },
                success: function(response) {
                    if (response.success) {
                        showNotification('Statistique sauvegardée.', 'success');
                    } else {
                        showNotification('Erreur lors de la sauvegarde.', 'error');
                    }
                },
                error: function() {
                    showNotification('Erreur de connexion.', 'error');
                }
            });
        });
        
        // Calcul automatique des totaux
        $('.statistic-field input').on('input', function() {
            calculateTeamTotals();
        });
    }
    
    /**
     * Initialiser les formulaires dynamiques
     */
    function initDynamicForms() {
        // Changement de compétition
        $('#competition_id').on('change', function() {
            var competitionId = $(this).val();
            
            if (competitionId) {
                loadTeamsForCompetition(competitionId);
            } else {
                $('#team_id').html('<option value="">Sélectionner une équipe</option>');
            }
        });
        
        // Changement d'équipe
        $('#team_id').on('change', function() {
            var teamId = $(this).val();
            
            if (teamId) {
                loadPlayersForTeam(teamId);
            } else {
                $('#player_id').html('<option value="">Sélectionner un joueur</option>');
            }
        });
    }
    
    /**
     * Initialiser les notifications
     */
    function initNotifications() {
        // Auto-hide des notifications après 5 secondes
        setTimeout(function() {
            $('.adm-hb-notice').fadeOut();
        }, 5000);
        
        // Fermeture manuelle des notifications
        $('.adm-hb-notice .close').on('click', function() {
            $(this).parent().fadeOut();
        });
    }
    
    /**
     * Charger les équipes pour une compétition
     */
    function loadTeamsForCompetition(competitionId) {
        $.ajax({
            url: adm_hb_sports_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'get_teams_for_competition',
                nonce: adm_hb_sports_ajax.nonce,
                competition_id: competitionId
            },
            success: function(response) {
                if (response.success) {
                    var options = '<option value="">Sélectionner une équipe</option>';
                    
                    $.each(response.data, function(index, team) {
                        options += '<option value="' + team.ID + '">' + team.post_title + '</option>';
                    });
                    
                    $('#team_id').html(options);
                }
            }
        });
    }
    
    /**
     * Charger les joueurs pour une équipe
     */
    function loadPlayersForTeam(teamId) {
        $.ajax({
            url: adm_hb_sports_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'get_players_for_team',
                nonce: adm_hb_sports_ajax.nonce,
                team_id: teamId
            },
            success: function(response) {
                if (response.success) {
                    var options = '<option value="">Sélectionner un joueur</option>';
                    
                    $.each(response.data, function(index, player) {
                        options += '<option value="' + player.ID + '">' + player.post_title + '</option>';
                    });
                    
                    $('#player_id').html(options);
                }
            }
        });
    }
    
    /**
     * Calculer les totaux d'équipe
     */
    function calculateTeamTotals() {
        $('.team-stats').each(function() {
            var teamId = $(this).data('team-id');
            var totalGoals = 0;
            var totalAssists = 0;
            var totalYellowCards = 0;
            var totalRedCards = 0;
            var totalSuspensions = 0;
            var totalSaves = 0;
            
            $(this).find('input[data-player-id]').each(function() {
                var value = parseInt($(this).val()) || 0;
                var field = $(this).attr('name');
                
                switch(field) {
                    case 'goals_scored':
                        totalGoals += value;
                        break;
                    case 'assists':
                        totalAssists += value;
                        break;
                    case 'yellow_cards':
                        totalYellowCards += value;
                        break;
                    case 'red_cards':
                        totalRedCards += value;
                        break;
                    case 'suspensions':
                        totalSuspensions += value;
                        break;
                    case 'saves':
                        totalSaves += value;
                        break;
                }
            });
            
            // Mettre à jour les totaux affichés
            $(this).find('.total-goals').text(totalGoals);
            $(this).find('.total-assists').text(totalAssists);
            $(this).find('.total-yellow-cards').text(totalYellowCards);
            $(this).find('.total-red-cards').text(totalRedCards);
            $(this).find('.total-suspensions').text(totalSuspensions);
            $(this).find('.total-saves').text(totalSaves);
        });
    }
    
    /**
     * Afficher une notification
     */
    function showNotification(message, type) {
        var notificationClass = 'adm-hb-notice ' + type;
        var notification = '<div class="' + notificationClass + '">' +
                          '<span class="close">&times;</span>' +
                          '<p>' + message + '</p>' +
                          '</div>';
        
        $('.wrap h1').after(notification);
        
        // Auto-hide après 5 secondes
        setTimeout(function() {
            $('.adm-hb-notice').fadeOut();
        }, 5000);
        
        // Fermeture manuelle
        $('.adm-hb-notice .close').on('click', function() {
            $(this).parent().fadeOut();
        });
    }
    
    /**
     * Valider un formulaire
     */
    function validateForm(formElement) {
        var isValid = true;
        var requiredFields = $(formElement).find('[required]');
        
        requiredFields.each(function() {
            if (!$(this).val()) {
                $(this).addClass('error');
                isValid = false;
            } else {
                $(this).removeClass('error');
            }
        });
        
        return isValid;
    }
    
    /**
     * Formater un nombre
     */
    function formatNumber(number) {
        return number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    }
    
    /**
     * Formater une date
     */
    function formatDate(dateString) {
        var date = new Date(dateString);
        return date.toLocaleDateString('fr-FR');
    }
    
    /**
     * Formater une heure
     */
    function formatTime(timeString) {
        return timeString.substring(0, 5);
    }
    
    /**
     * Exporter des données en CSV
     */
    function exportToCSV(data, filename) {
        var csv = '';
        var headers = Object.keys(data[0]);
        
        // Ajouter les en-têtes
        csv += headers.join(',') + '\n';
        
        // Ajouter les données
        data.forEach(function(row) {
            var values = headers.map(function(header) {
                return '"' + (row[header] || '').toString().replace(/"/g, '""') + '"';
            });
            csv += values.join(',') + '\n';
        });
        
        // Télécharger le fichier
        var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        var link = document.createElement('a');
        var url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', filename);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
    
    /**
     * Importer des données depuis un fichier CSV
     */
    function importFromCSV(file, callback) {
        var reader = new FileReader();
        
        reader.onload = function(e) {
            var csv = e.target.result;
            var lines = csv.split('\n');
            var headers = lines[0].split(',').map(function(header) {
                return header.replace(/"/g, '').trim();
            });
            
            var data = [];
            
            for (var i = 1; i < lines.length; i++) {
                if (lines[i].trim()) {
                    var values = lines[i].split(',').map(function(value) {
                        return value.replace(/"/g, '').trim();
                    });
                    
                    var row = {};
                    headers.forEach(function(header, index) {
                        row[header] = values[index] || '';
                    });
                    
                    data.push(row);
                }
            }
            
            callback(data);
        };
        
        reader.readAsText(file);
    }
    
    /**
     * Gestionnaire d'événements pour les boutons d'export
     */
    $('.export-csv').on('click', function(e) {
        e.preventDefault();
        
        var dataType = $(this).data('type');
        var filename = $(this).data('filename');
        
        $.ajax({
            url: adm_hb_sports_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'export_data',
                nonce: adm_hb_sports_ajax.nonce,
                data_type: dataType
            },
            success: function(response) {
                if (response.success) {
                    exportToCSV(response.data, filename);
                } else {
                    showNotification('Erreur lors de l\'export.', 'error');
                }
            },
            error: function() {
                showNotification('Erreur de connexion.', 'error');
            }
        });
    });
    
    /**
     * Gestionnaire d'événements pour les boutons d'import
     */
    $('.import-csv').on('change', function(e) {
        var file = e.target.files[0];
        var dataType = $(this).data('type');
        
        if (file) {
            importFromCSV(file, function(data) {
                $.ajax({
                    url: adm_hb_sports_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'import_data',
                        nonce: adm_hb_sports_ajax.nonce,
                        data_type: dataType,
                        data: JSON.stringify(data)
                    },
                    success: function(response) {
                        if (response.success) {
                            showNotification('Import réussi !', 'success');
                            location.reload();
                        } else {
                            showNotification('Erreur lors de l\'import.', 'error');
                        }
                    },
                    error: function() {
                        showNotification('Erreur de connexion.', 'error');
                    }
                });
            });
        }
    });
    
}); 