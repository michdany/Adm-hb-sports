/**
 * JavaScript pour la gestion des groupes et phases de compétition
 */

jQuery(document).ready(function($) {
    
    // Variables globales
    var currentCompetitionId = 0;
    var teams = [];
    
    // Initialisation
    initCompetitionPages();
    
    function initCompetitionPages() {
        // Sélecteur de compétition
        $('#competition-select').on('change', function() {
            var competitionId = $(this).val();
            if (competitionId) {
                window.location.href = '?page=competition-groups&competition_id=' + competitionId;
            }
        });
        
        // Gestion des onglets
        $('.nav-tab').on('click', function(e) {
            e.preventDefault();
            var target = $(this).attr('href');
            
            // Activer l'onglet
            $('.nav-tab').removeClass('nav-tab-active');
            $(this).addClass('nav-tab-active');
            
            // Afficher le contenu
            $('.tab-content').removeClass('active');
            $(target).addClass('active');
        });
        
        // Création des groupes
        $('#create-groups').on('click', function() {
            createGroups();
        });
        
        // Sauvegarde des groupes
        $('#save-groups').on('click', function() {
            saveGroups();
        });
        
        // Sauvegarde de la phase finale
        $('#save-playoffs').on('click', function() {
            savePlayoffs();
        });
        
        // Gestion du repêchage
        $('#enable-repechage').on('change', function() {
            if ($(this).is(':checked')) {
                $('.repechage-options').show();
            } else {
                $('.repechage-options').hide();
            }
        });
        
        // Initialiser l'affichage du repêchage
        if ($('#enable-repechage').is(':checked')) {
            $('.repechage-options').show();
        }
        
        // Génération des matches
        $('#generate-matches').on('click', function() {
            generateMatches();
        });
        
        // Initialiser les données
        if ($('.competition-management').length) {
            currentCompetitionId = $('.competition-management').data('competition-id');
            loadTeams();
        }
    }
    
    /**
     * Charger les équipes
     */
    function loadTeams() {
        $.ajax({
            url: competitionPagesAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'get_competition_teams',
                competition_id: currentCompetitionId,
                nonce: competitionPagesAjax.nonce
            },
            success: function(response) {
                if (response.success) {
                    teams = response.data.teams;
                }
            }
        });
    }
    
    /**
     * Créer les groupes
     */
    function createGroups() {
        var numGroups = parseInt($('#num-groups').val());
        if (numGroups < 1 || numGroups > 8) {
            alert('Le nombre de groupes doit être entre 1 et 8.');
            return;
        }
        
        var groupsContainer = $('.groups-container');
        groupsContainer.empty();
        
        for (var i = 0; i < numGroups; i++) {
            var groupHtml = '<div class="group" data-group-index="' + i + '">' +
                '<h4>Groupe ' + String.fromCharCode(65 + i) + '</h4>' +
                '<div class="group-teams">';
            
            // Ajouter les checkboxes pour chaque équipe
            $('.team-checkbox').each(function() {
                var teamId = $(this).find('input').val();
                var teamName = $(this).find('input').next().text();
                groupHtml += '<label class="team-checkbox">' +
                    '<input type="checkbox" value="' + teamId + '" />' +
                    teamName +
                    '</label>';
            });
            
            groupHtml += '</div></div>';
            groupsContainer.append(groupHtml);
        }
    }
    
    /**
     * Sauvegarder les groupes
     */
    function saveGroups() {
        var groups = [];
        
        $('.group').each(function() {
            var groupIndex = $(this).data('group-index');
            var selectedTeams = [];
            
            $(this).find('input[type="checkbox"]:checked').each(function() {
                selectedTeams.push($(this).val());
            });
            
            groups.push({
                index: groupIndex,
                teams: selectedTeams,
                qualified: 2 // Par défaut, 2 équipes qualifiées
            });
        });
        
        // Validation
        var allTeams = [];
        groups.forEach(function(group) {
            group.teams.forEach(function(teamId) {
                if (allTeams.indexOf(teamId) !== -1) {
                    alert('Une équipe ne peut être dans plusieurs groupes.');
                    return false;
                }
                allTeams.push(teamId);
            });
        });
        
        if (allTeams.length === 0) {
            alert('Veuillez sélectionner au moins une équipe.');
            return;
        }
        
        // Sauvegarde AJAX
        $.ajax({
            url: competitionPagesAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'save_competition_groups',
                competition_id: currentCompetitionId,
                groups: groups,
                nonce: competitionPagesAjax.nonce
            },
            beforeSend: function() {
                $('#save-groups').prop('disabled', true).text(competitionPagesAjax.strings.saving);
            },
            success: function(response) {
                if (response.success) {
                    showMessage(competitionPagesAjax.strings.saved, 'success');
                    updateQualifiedTeams(groups);
                } else {
                    showMessage(competitionPagesAjax.strings.error, 'error');
                }
            },
            error: function() {
                showMessage(competitionPagesAjax.strings.error, 'error');
            },
            complete: function() {
                $('#save-groups').prop('disabled', false).text('Sauvegarder les groupes');
            }
        });
    }
    
    /**
     * Mettre à jour les équipes qualifiées
     */
    function updateQualifiedTeams(groups) {
        var qualifiedContainer = $('.qualified-teams');
        qualifiedContainer.empty();
        
        groups.forEach(function(group) {
            var groupHtml = '<div class="group-qualified">' +
                '<h5>Groupe ' + String.fromCharCode(65 + group.index) + '</h5>' +
                '<label>' +
                '<input type="number" min="1" max="4" value="' + group.qualified + '" />' +
                ' équipes qualifiées' +
                '</label>' +
                '</div>';
            qualifiedContainer.append(groupHtml);
        });
    }
    
    /**
     * Sauvegarder la phase finale
     */
    function savePlayoffs() {
        var playoffType = $('#playoff-type').val();
        var qualifiedTeams = [];
        var repechageEnabled = $('#enable-repechage').is(':checked');
        var repechageOptions = {
            places_5_8: $('#repechage-5-8').is(':checked'),
            places_3_4: $('#repechage-3-4').is(':checked'),
            consolation: $('#repechage-consolation').is(':checked')
        };
        
        $('.group-qualified input').each(function() {
            var qualifiedCount = parseInt($(this).val());
            qualifiedTeams.push(qualifiedCount);
        });
        
        $.ajax({
            url: competitionPagesAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'save_competition_playoffs',
                competition_id: currentCompetitionId,
                playoff_type: playoffType,
                qualified_teams: qualifiedTeams,
                repechage_enabled: repechageEnabled,
                repechage_options: repechageOptions,
                nonce: competitionPagesAjax.playoffs_nonce
            },
            beforeSend: function() {
                $('#save-playoffs').prop('disabled', true).text(competitionPagesAjax.strings.saving);
            },
            success: function(response) {
                if (response.success) {
                    showMessage(competitionPagesAjax.strings.saved, 'success');
                } else {
                    showMessage(competitionPagesAjax.strings.error, 'error');
                }
            },
            error: function() {
                showMessage(competitionPagesAjax.strings.error, 'error');
            },
            complete: function() {
                $('#save-playoffs').prop('disabled', false).text('Sauvegarder la phase finale');
            }
        });
    }
    
    /**
     * Générer les matches
     */
    function generateMatches() {
        var generateGroups = $('#generate-group-matches').is(':checked');
        var generatePlayoffs = $('#generate-playoff-matches').is(':checked');
        var generateRepechage = $('#generate-repechage-matches').is(':checked');
        var homeAway = $('#home-away-matches').is(':checked');
        
        if (!generateGroups && !generatePlayoffs && !generateRepechage) {
            alert('Veuillez sélectionner au moins un type de match à générer.');
            return;
        }
        
        $.ajax({
            url: competitionPagesAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'generate_matches',
                competition_id: currentCompetitionId,
                generate_groups: generateGroups,
                generate_playoffs: generatePlayoffs,
                generate_repechage: generateRepechage,
                home_away: homeAway,
                nonce: competitionPagesAjax.matches_nonce
            },
            beforeSend: function() {
                $('#generate-matches').prop('disabled', true).text(competitionPagesAjax.strings.generating);
            },
            success: function(response) {
                if (response.success) {
                    showGenerationResults(response.data);
                    showMessage(competitionPagesAjax.strings.generated, 'success');
                } else {
                    showMessage(competitionPagesAjax.strings.error, 'error');
                }
            },
            error: function() {
                showMessage(competitionPagesAjax.strings.error, 'error');
            },
            complete: function() {
                $('#generate-matches').prop('disabled', false).text('Générer les matches');
            }
        });
    }
    
    /**
     * Afficher les résultats de génération
     */
    function showGenerationResults(results) {
        var resultsContainer = $('.generation-results');
        var content = '<h4>Résultats de la génération</h4>';
        
        if (results.groups) {
            content += '<p><strong>Phase de groupes :</strong> ' + results.groups.message + '</p>';
        }
        
        if (results.playoffs) {
            content += '<p><strong>Phase finale :</strong> ' + results.playoffs.message + '</p>';
        }
        
        resultsContainer.find('.results-content').html(content);
        resultsContainer.show();
    }
    
    /**
     * Afficher un message
     */
    function showMessage(message, type) {
        var messageClass = type === 'success' ? 'notice-success' : 'notice-error';
        var notice = '<div class="notice ' + messageClass + ' is-dismissible"><p>' + message + '</p></div>';
        
        $('.wrap h1').after(notice);
        
        // Auto-dismiss après 3 secondes
        setTimeout(function() {
            $('.notice').fadeOut();
        }, 3000);
    }
    
    /**
     * Validation des formulaires
     */
    function validateForm() {
        var isValid = true;
        
        // Validation des groupes
        $('.group').each(function() {
            var checkedTeams = $(this).find('input[type="checkbox"]:checked').length;
            if (checkedTeams === 0) {
                isValid = false;
                $(this).addClass('error');
            } else {
                $(this).removeClass('error');
            }
        });
        
        return isValid;
    }
    
    /**
     * Gestion des erreurs
     */
    function handleError(error) {
        console.error('Erreur:', error);
        showMessage('Une erreur est survenue. Veuillez réessayer.', 'error');
    }
    
    // Gestion des événements de validation en temps réel
    $('.group').on('change', 'input[type="checkbox"]', function() {
        validateForm();
    });
    
    // Gestion des timeouts
    $('.group-qualified input').on('change', function() {
        var value = parseInt($(this).val());
        var max = parseInt($(this).attr('max'));
        
        if (value > max) {
            $(this).val(max);
        } else if (value < 1) {
            $(this).val(1);
        }
    });
    
    // Amélioration de l'UX : drag & drop pour les équipes
    if (typeof $.fn.sortable !== 'undefined') {
        $('.group-teams').sortable({
            connectWith: '.group-teams',
            placeholder: 'team-placeholder',
            receive: function(event, ui) {
                // Mettre à jour les checkboxes lors du déplacement
                var checkbox = ui.item.find('input[type="checkbox"]');
                checkbox.prop('checked', true);
            }
        });
    }
    
    // Auto-sauvegarde périodique (optionnel)
    var autoSaveInterval;
    
    function startAutoSave() {
        autoSaveInterval = setInterval(function() {
            if (validateForm()) {
                saveGroups();
            }
        }, 30000); // Auto-sauvegarde toutes les 30 secondes
    }
    
    function stopAutoSave() {
        if (autoSaveInterval) {
            clearInterval(autoSaveInterval);
        }
    }
    
    // Démarrer l'auto-sauvegarde quand l'utilisateur commence à modifier
    $('.group').on('change', function() {
        if (!autoSaveInterval) {
            startAutoSave();
        }
    });
    
    // Arrêter l'auto-sauvegarde quand l'utilisateur quitte la page
    $(window).on('beforeunload', function() {
        stopAutoSave();
    });
}); 