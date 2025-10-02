/**
 * JavaScript pour les Statistiques Avancées
 */

class AdmHBSportsStatistics {
    constructor() {
        this.currentCompetition = null;
        this.charts = {};
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.initTabs();
    }
    
    bindEvents() {
        // Sélecteur de compétition
        $('#competition-select').on('change', (e) => {
            this.currentCompetition = $(e.target).val();
            if (this.currentCompetition) {
                this.loadAllStatistics();
            }
        });
        
        // Boutons d'actualisation
        $('#refresh-standings').on('click', () => this.loadStandings());
        $('#refresh-teams').on('click', () => this.loadTeamStatistics());
        $('#refresh-players').on('click', () => this.loadPlayerStatistics());
        $('#refresh-matches').on('click', () => this.loadMatchStatistics());
        $('#refresh-analytics').on('click', () => this.loadAnalytics());
        
        // Boutons d'export
        $('#export-standings').on('click', () => this.exportStatistics('standings'));
        $('#export-teams').on('click', () => this.exportStatistics('teams'));
        $('#export-players').on('click', () => this.exportStatistics('players'));
        $('#export-matches').on('click', () => this.exportStatistics('matches'));
        $('#export-analytics').on('click', () => this.exportStatistics('analytics'));
        
        // Changement de type de statistique joueur
        $('#player-stat-type').on('change', (e) => {
            if (this.currentCompetition) {
                this.loadPlayerStatistics($(e.target).val());
            }
        });
    }
    
    initTabs() {
        $('.tab-button').on('click', (e) => {
            const targetTab = $(e.target).data('tab');
            
            // Mettre à jour les onglets
            $('.tab-button').removeClass('active');
            $(e.target).addClass('active');
            
            // Mettre à jour le contenu
            $('.tab-content').removeClass('active');
            $(`#${targetTab}-tab`).addClass('active');
            
            // Charger les données si nécessaire
            if (this.currentCompetition) {
                this.loadTabData(targetTab);
            }
        });
    }
    
    loadAllStatistics() {
        this.loadStandings();
        this.loadTeamStatistics();
        this.loadPlayerStatistics();
        this.loadMatchStatistics();
        this.loadAnalytics();
    }
    
    loadTabData(tab) {
        switch (tab) {
            case 'standings':
                this.loadStandings();
                break;
            case 'teams':
                this.loadTeamStatistics();
                break;
            case 'players':
                this.loadPlayerStatistics();
                break;
            case 'matches':
                this.loadMatchStatistics();
                break;
            case 'analytics':
                this.loadAnalytics();
                break;
        }
    }
    
    loadStandings() {
        if (!this.currentCompetition) return;
        
        this.showLoading('#standings-tbody');
        
        $.ajax({
            url: admHBSportsStats.ajaxurl,
            type: 'POST',
            data: {
                action: 'get_competition_statistics',
                competition_id: this.currentCompetition,
                nonce: admHBSportsStats.nonce
            },
            success: (response) => {
                if (response.success) {
                    this.renderStandings(response.data);
                    this.renderStandingsChart(response.data);
                } else {
                    this.showError('#standings-tbody', response.data);
                }
            },
            error: () => {
                this.showError('#standings-tbody', 'Erreur de connexion');
            }
        });
    }
    
    renderStandings(data) {
        const tbody = $('#standings-tbody');
        tbody.empty();
        
        if (!data.standings || data.standings.length === 0) {
            tbody.html('<tr><td colspan="10" class="no-data">Aucune donnée disponible</td></tr>');
            return;
        }
        
        data.standings.forEach((team, index) => {
            const row = `
                <tr class="${index < 3 ? 'top-team' : ''}">
                    <td class="position">${team.position}</td>
                    <td class="team-name">${team.team_name}</td>
                    <td>${team.matches_played}</td>
                    <td class="wins">${team.wins}</td>
                    <td class="draws">${team.draws}</td>
                    <td class="losses">${team.losses}</td>
                    <td class="goals-for">${team.goals_for}</td>
                    <td class="goals-against">${team.goals_against}</td>
                    <td class="goal-difference ${team.goal_difference > 0 ? 'positive' : team.goal_difference < 0 ? 'negative' : ''}">${team.goal_difference}</td>
                    <td class="points">${team.points}</td>
                </tr>
            `;
            tbody.append(row);
        });
    }
    
    renderStandingsChart(data) {
        const ctx = document.getElementById('standings-chart');
        if (!ctx) return;
        
        if (this.charts.standings) {
            this.charts.standings.destroy();
        }
        
        const labels = data.standings.map(team => team.team_name);
        const points = data.standings.map(team => team.points);
        const goalsFor = data.standings.map(team => team.goals_for);
        
        this.charts.standings = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Points',
                    data: points,
                    backgroundColor: 'rgba(54, 162, 235, 0.8)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }, {
                    label: 'Buts marqués',
                    data: goalsFor,
                    backgroundColor: 'rgba(255, 99, 132, 0.8)',
                    borderColor: 'rgba(255, 99, 132, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
                plugins: {
                    title: {
                        display: true,
                        text: 'Classement - Points et Buts'
                    }
                }
            }
        });
    }
    
    loadTeamStatistics() {
        if (!this.currentCompetition) return;
        
        $.ajax({
            url: admHBSportsStats.ajaxurl,
            type: 'POST',
            data: {
                action: 'get_team_statistics',
                competition_id: this.currentCompetition,
                nonce: admHBSportsStats.nonce
            },
            success: (response) => {
                if (response.success) {
                    this.renderTeamStatistics(response.data);
                    this.renderTeamCharts(response.data);
                }
            }
        });
    }
    
    renderTeamStatistics(data) {
        $('#best-attack').html(`${data.best_attack.team_name} (${data.best_attack.goals_for} buts)`);
        $('#best-defense').html(`${data.best_defense.team_name} (${data.best_defense.goals_against} buts)`);
        $('#most-wins').html(`${data.most_wins.team_name} (${data.most_wins.wins} victoires)`);
        $('#most-matches').html(`${data.most_matches.team_name} (${data.most_matches.matches_played} matchs)`);
    }
    
    renderTeamCharts(data) {
        // Graphique des buts marqués
        const goalsCtx = document.getElementById('goals-chart');
        if (goalsCtx && this.charts.goals) {
            this.charts.goals.destroy();
        }
        
        if (goalsCtx) {
            const labels = data.teams_data.map(team => team.team_name);
            const goalsFor = data.teams_data.map(team => team.goals_for);
            
            this.charts.goals = new Chart(goalsCtx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: goalsFor,
                        backgroundColor: [
                            '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0',
                            '#9966FF', '#FF9F40', '#FF6384', '#C9CBCF'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Répartition des buts marqués'
                        }
                    }
                }
            });
        }
        
        // Graphique des buts encaissés
        const concededCtx = document.getElementById('conceded-chart');
        if (concededCtx && this.charts.conceded) {
            this.charts.conceded.destroy();
        }
        
        if (concededCtx) {
            const labels = data.teams_data.map(team => team.team_name);
            const goalsAgainst = data.teams_data.map(team => team.goals_against);
            
            this.charts.conceded = new Chart(concededCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Buts encaissés',
                        data: goalsAgainst,
                        backgroundColor: 'rgba(255, 99, 132, 0.8)',
                        borderColor: 'rgba(255, 99, 132, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    },
                    plugins: {
                        title: {
                            display: true,
                            text: 'Buts encaissés par équipe'
                        }
                    }
                }
            });
        }
    }
    
    loadPlayerStatistics(statType = 'goals') {
        if (!this.currentCompetition) return;
        
        this.showLoading('#players-tbody');
        
        $.ajax({
            url: admHBSportsStats.ajaxurl,
            type: 'POST',
            data: {
                action: 'get_player_statistics',
                competition_id: this.currentCompetition,
                stat_type: statType,
                nonce: admHBSportsStats.nonce
            },
            success: (response) => {
                if (response.success) {
                    this.renderPlayerStatistics(response.data);
                    this.renderPlayerChart(response.data);
                } else {
                    this.showError('#players-tbody', response.data);
                }
            }
        });
    }
    
    renderPlayerStatistics(data) {
        const tbody = $('#players-tbody');
        tbody.empty();
        
        // Mettre à jour l'en-tête
        const statHeaders = {
            'goals': 'Buts',
            'assists': 'Passes',
            'cards': 'Cartons',
            'matches': 'Matchs'
        };
        $('#stat-header').text(statHeaders[data.stat_type] || 'Statistique');
        
        if (!data.players || data.players.length === 0) {
            tbody.html('<tr><td colspan="6" class="no-data">Aucune donnée disponible</td></tr>');
            return;
        }
        
        data.players.forEach((player, index) => {
            const row = `
                <tr class="${index < 3 ? 'top-player' : ''}">
                    <td class="position">${player.position}</td>
                    <td class="player-name">${player.player_name}</td>
                    <td class="team-name">${player.team_name}</td>
                    <td>${player.matches}</td>
                    <td class="stat-value">${player.stat_value}</td>
                    <td class="average">${player.average}</td>
                </tr>
            `;
            tbody.append(row);
        });
    }
    
    renderPlayerChart(data) {
        const ctx = document.getElementById('players-chart');
        if (!ctx) return;
        
        if (this.charts.players) {
            this.charts.players.destroy();
        }
        
        const topPlayers = data.players.slice(0, 10);
        const labels = topPlayers.map(player => player.player_name);
        const values = topPlayers.map(player => player.stat_value);
        
        this.charts.players = new Chart(ctx, {
            type: 'horizontalBar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Statistique',
                    data: values,
                    backgroundColor: 'rgba(75, 192, 192, 0.8)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                scales: {
                    x: {
                        beginAtZero: true
                    }
                },
                plugins: {
                    title: {
                        display: true,
                        text: `Top 10 - ${data.stat_type}`
                    }
                }
            }
        });
    }
    
    loadMatchStatistics() {
        if (!this.currentCompetition) return;
        
        // Simuler le chargement des statistiques de matchs
        this.renderMatchStatistics({
            total_matches: 45,
            completed_matches: 42,
            total_goals: 156,
            avg_goals: 3.7
        });
    }
    
    renderMatchStatistics(data) {
        $('#total-matches').text(data.total_matches);
        $('#completed-matches').text(data.completed_matches);
        $('#total-goals').text(data.total_goals);
        $('#avg-goals').text(data.avg_goals);
        
        // Simuler des graphiques
        this.renderMatchCharts();
    }
    
    renderMatchCharts() {
        // Graphique d'évolution des buts
        const evolutionCtx = document.getElementById('goals-evolution-chart');
        if (evolutionCtx && this.charts.evolution) {
            this.charts.evolution.destroy();
        }
        
        if (evolutionCtx) {
            this.charts.evolution = new Chart(evolutionCtx, {
                type: 'line',
                data: {
                    labels: ['Jour 1', 'Jour 2', 'Jour 3', 'Jour 4', 'Jour 5'],
                    datasets: [{
                        label: 'Buts par jour',
                        data: [12, 19, 15, 25, 22],
                        borderColor: 'rgb(75, 192, 192)',
                        tension: 0.1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
        }
        
        // Graphique de répartition des résultats
        const distributionCtx = document.getElementById('results-distribution-chart');
        if (distributionCtx && this.charts.distribution) {
            this.charts.distribution.destroy();
        }
        
        if (distributionCtx) {
            this.charts.distribution = new Chart(distributionCtx, {
                type: 'pie',
                data: {
                    labels: ['Victoires domicile', 'Victoires extérieur', 'Nuls'],
                    datasets: [{
                        data: [15, 12, 15],
                        backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
        }
    }
    
    loadAnalytics() {
        if (!this.currentCompetition) return;
        
        // Simuler des analytics
        this.renderAnalytics({
            trends: 'Tendance positive pour les équipes en tête',
            predictions: 'Prédiction: Équipe A gagnera la compétition',
            performance: 'Performance moyenne: 2.8 buts/match',
            comparisons: 'Comparaison: Équipe B vs Équipe C'
        });
    }
    
    renderAnalytics(data) {
        $('#trends-analysis').html(`<p>${data.trends}</p>`);
        $('#predictions').html(`<p>${data.predictions}</p>`);
        $('#performance-metrics').html(`<p>${data.performance}</p>`);
        $('#comparisons').html(`<p>${data.comparisons}</p>`);
        
        this.renderAnalyticsCharts();
    }
    
    renderAnalyticsCharts() {
        // Graphique d'analyse temporelle
        const temporalCtx = document.getElementById('temporal-analysis-chart');
        if (temporalCtx && this.charts.temporal) {
            this.charts.temporal.destroy();
        }
        
        if (temporalCtx) {
            this.charts.temporal = new Chart(temporalCtx, {
                type: 'line',
                data: {
                    labels: ['Semaine 1', 'Semaine 2', 'Semaine 3', 'Semaine 4'],
                    datasets: [{
                        label: 'Performance',
                        data: [65, 59, 80, 81],
                        borderColor: 'rgb(255, 99, 132)',
                        backgroundColor: 'rgba(255, 99, 132, 0.2)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
        }
        
        // Graphique de corrélations
        const correlationsCtx = document.getElementById('correlations-chart');
        if (correlationsCtx && this.charts.correlations) {
            this.charts.correlations.destroy();
        }
        
        if (correlationsCtx) {
            this.charts.correlations = new Chart(correlationsCtx, {
                type: 'scatter',
                data: {
                    datasets: [{
                        label: 'Corrélation Buts/Points',
                        data: [
                            {x: 10, y: 15},
                            {x: 15, y: 25},
                            {x: 20, y: 30},
                            {x: 25, y: 35}
                        ],
                        backgroundColor: 'rgba(54, 162, 235, 0.8)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: 'Buts marqués'
                            }
                        },
                        y: {
                            title: {
                                display: true,
                                text: 'Points'
                            }
                        }
                    }
                }
            });
        }
    }
    
    exportStatistics(type) {
        if (!this.currentCompetition) {
            alert('Veuillez sélectionner une compétition');
            return;
        }
        
        const format = 'csv'; // Par défaut
        
        $.ajax({
            url: admHBSportsStats.ajaxurl,
            type: 'POST',
            data: {
                action: 'export_statistics',
                competition_id: this.currentCompetition,
                export_type: type,
                format: format,
                nonce: admHBSportsStats.nonce
            },
            success: (response) => {
                if (response.success) {
                    alert('Export réussi');
                } else {
                    alert('Erreur lors de l\'export');
                }
            },
            error: () => {
                alert('Erreur de connexion');
            }
        });
    }
    
    showLoading(selector) {
        $(selector).html('<tr><td colspan="10" class="loading">Chargement...</td></tr>');
    }
    
    showError(selector, message) {
        $(selector).html(`<tr><td colspan="10" class="error">Erreur: ${message}</td></tr>`);
    }
}

// Initialiser quand le DOM est prêt
$(document).ready(function() {
    window.admHBSportsStatistics = new AdmHBSportsStatistics();
}); 