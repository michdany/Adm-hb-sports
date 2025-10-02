# Systèmes de Points dans les Sports - Guide de Référence

## 🏐 Handball

### Système officiel international
- **Victoire** : **2 points**
- **Nul** : **1 point**
- **Défaite** : **0 point**

### Exemple de classement
```
Pos | Équipe | J | G | N | P | BP | BC | Diff | Pts
1   | Équipe A | 5 | 4 | 1 | 0 | 125 | 95  | +30  | 9
2   | Équipe B | 5 | 3 | 1 | 1 | 110 | 100 | +10  | 7
3   | Équipe C | 5 | 2 | 2 | 1 | 105 | 105 | 0    | 6
4   | Équipe D | 5 | 1 | 1 | 3 | 95  | 110 | -15  | 3
5   | Équipe E | 5 | 0 | 1 | 4 | 85  | 110 | -25  | 1
```

## ⚽ Football

### Système européen standard
- **Victoire** : **3 points**
- **Nul** : **1 point**
- **Défaite** : **0 point**

### Ancien système (avant 1994)
- **Victoire** : **2 points**
- **Nul** : **1 point**
- **Défaite** : **0 point**

## 🏀 Basketball

### NBA (États-Unis)
- **Victoire** : **1 point** (pas de système de points, juste des victoires/défaites)
- **Défaite** : **0 point**

### Europe (Euroligue)
- **Victoire** : **2 points**
- **Défaite** : **0 point**
- **Pas de match nul possible**

## 🏈 Rugby

### Rugby à XV
- **Victoire** : **4 points**
- **Match nul** : **2 points**
- **Défaite** : **0 point**
- **Bonus offensif** : +1 point (4 essais ou plus)
- **Bonus défensif** : +1 point (défaite de 7 points ou moins)

### Rugby à XIII
- **Victoire** : **2 points**
- **Match nul** : **1 point**
- **Défaite** : **0 point**

## 🏒 Hockey sur glace

### NHL (États-Unis/Canada)
- **Victoire** : **2 points**
- **Défaite en prolongation/tirs au but** : **1 point**
- **Défaite en temps réglementaire** : **0 point**

### Europe
- **Victoire** : **3 points**
- **Victoire en prolongation/tirs au but** : **2 points**
- **Défaite en prolongation/tirs au but** : **1 point**
- **Défaite en temps réglementaire** : **0 point**

## 🏓 Volleyball

### Système standard
- **Victoire** : **3 points**
- **Défaite 3-2** : **1 point**
- **Défaite 3-0 ou 3-1** : **0 point**

## 🏸 Badminton

### Système de classement
- **Victoire** : **1 point**
- **Défaite** : **0 point**
- **Pas de match nul possible**

## 🏓 Tennis de table

### Système de classement
- **Victoire** : **1 point**
- **Défaite** : **0 point**
- **Pas de match nul possible**

## 🏊 Natation

### Système de points en compétition
- **1er** : **10 points**
- **2ème** : **8 points**
- **3ème** : **6 points**
- **4ème** : **5 points**
- **5ème** : **4 points**
- **6ème** : **3 points**
- **7ème** : **2 points**
- **8ème** : **1 point**

## 🏃 Athlétisme

### Système de points en compétition
- **1er** : **10 points**
- **2ème** : **8 points**
- **3ème** : **6 points**
- **4ème** : **5 points**
- **5ème** : **4 points**
- **6ème** : **3 points**
- **7ème** : **2 points**
- **8ème** : **1 point**

## 🎯 Critères de classement

### Ordre de priorité général
1. **Points** (le plus important)
2. **Différence de buts/points**
3. **Buts/points marqués**
4. **Résultats en confrontations directes**
5. **Fair-play** (cartons)
6. **Tirage au sort**

### Exemple de critères pour le handball
1. **Points** (2 pour victoire, 1 pour nul, 0 pour défaite)
2. **Différence de buts** (buts marqués - buts encaissés)
3. **Buts marqués**
4. **Résultats en confrontations directes**
5. **Fair-play** (cartons jaunes/rouges)

## 🔧 Implémentation dans Adm HB Sports

### Configuration actuelle
```php
// Système de points handball
$points = ($wins * 2) + $draws; // 2 points pour victoire, 1 pour nul

// Critères de classement
usort($team_stats, function($a, $b) {
    // 1. Points
    if ($a['points'] !== $b['points']) {
        return $b['points'] - $a['points'];
    }
    // 2. Différence de buts
    $a_diff = $a['goals_for'] - $a['goals_against'];
    $b_diff = $b['goals_for'] - $b['goals_against'];
    if ($a_diff !== $b_diff) {
        return $b_diff - $a_diff;
    }
    // 3. Buts marqués
    return $b['goals_for'] - $a['goals_for'];
});
```

### Personnalisation pour d'autres sports
Pour adapter le système à d'autres sports, modifier les valeurs dans les calculs :

```php
// Football (3 points pour victoire)
$points = ($wins * 3) + $draws;

// Basketball (pas de nuls)
$points = $wins;

// Rugby (4 points pour victoire + bonus)
$points = ($wins * 4) + ($draws * 2) + $bonus_offensive + $bonus_defensive;
```

## 📊 Comparaison des systèmes

| Sport | Victoire | Nul | Défaite | Total max |
|-------|----------|-----|---------|-----------|
| Handball | 2 | 1 | 0 | 2 |
| Football | 3 | 1 | 0 | 3 |
| Basketball | 1 | - | 0 | 1 |
| Rugby | 4 | 2 | 0 | 4 |
| Hockey NHL | 2 | 1* | 0 | 2 |
| Volleyball | 3 | 1* | 0 | 3 |

*Défaite en prolongation/tirs au but

## 🎯 Recommandations

### Pour le handball
- Utiliser le système 2-1-0 (victoire-nul-défaite)
- Prioriser les points, puis la différence de buts
- Considérer les confrontations directes en cas d'égalité

### Pour la personnalisation
- Permettre la configuration du système de points
- Adapter les critères de classement selon le sport
- Maintenir la cohérence avec les règles officielles

### Pour l'interface
- Afficher clairement le système de points utilisé
- Expliquer les critères de classement
- Permettre l'export avec les règles de classement 