# Notes du binôme

**Binôme :**  Kevin RAZAFINDRAMANANA et  Manoa RAJOELISON
**Groupe / classe : A / S5**

## Répartition du travail

| Niveau | Personne A | Personne B |
| ------ | ---------- | ---------- |
| 1      | Kevin-4170 | Manoa-4079 |
| 2      | Kevin-4170 | Manoa-4079 |
| 3      | Kevin-4170 | Manoa-4079 |

## Architecture choisie

- `Base` : ouvre la connexion PDO SQLite et initialise la base si elle n'existe pas.
- `Dates` : valide les dates (`AAAA-MM-JJ`), calcule les écarts et liste les nuits d'un séjour.
- `ValidationDemande` : vérifie les dates, la durée maximale, la présence d'un adulte et la capacité (R1, R3, R4).
- `Disponibilite` : vérifie les chevauchements avec les réservations confirmées et les fermetures (R2).
- `Tarification` : calcule les prix par nuit, le séjour minimal, les remises, la taxe, le total et l'acompte (R5 à R12).
- `Reservation` : vérifie la disponibilité et enregistre la réservation dans une transaction `BEGIN IMMEDIATE` (R15).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
| --- | -------- | ---------- | --------------- | ----------------- |
| 1   | R2       | Arrivée le même jour qu'un départ (`14 → 16` après `10 → 14`) | Accepté grâce aux inégalités strictes (`<` et `>`) | Jeu d'essai Ylang `14 → 16` janvier 2027 |
| 2   | R2       | Arrivée le jour de réouverture après fermeture (`8 → 10 mars`) | Accepté car `fin` de fermeture est exclu | Jeu d'essai Vanille `8 → 10` mars 2027 |
| 3   | R9       | Client fidèle avec une nuit en haute saison | La remise de fidélité est désactivée si une nuit est en haute saison | Test de `getRemises()` sur période de haute saison |
| 4   | R10      | Égalité entre remise longue durée et remise fidélité | La remise `longue duree` est choisie en priorité | Boucle de sélection dans `getActualRemise()` |
| 5   | R11      | Séjour de 14 nuits pour la taxe de séjour | La taxe est plafonnée aux 7 premières nuits (`min($nbJours, 7)`) | Test CLI et devis sur 14 nuits (`28 000 Ar` pour 2 adultes) |
| 6   | R12      | Arrivée dans moins de 7 jours | L'acompte vaut 100 % du net au lieu de 30 % | Comparaison `$nbAvantArrivee < 7` dans `acompte()` |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison (nuit d'arrivée à 150 %) | Pénalité |
| ---------------------- | ----------------- | ------------------------------------- | -------- |
| 14 jours ou plus       | ≥ 14 jours        | ≥ 28 jours                            | 0 %      |
| Palier intermédiaire 1 | 7 à 13 jours      | 14 à 27 jours                         | 30 %     |
| Palier intermédiaire 2 | 2 à 6 jours       | 4 à 13 jours                          | 70 %     |
| Dernier moment / passé | 0 ou 1 jour (ou dépassé) | 0 à 3 jours (ou dépassé)       | 100 %    |

## Réponses aux questions

1. Si periode1.arrivee < pariode2.depart ET periode1.depart > periode2.arrivee alors les deux périodes se chevauchent.
2. Le propriétaire perd une nuit si l'arrivée de nouveaux client n'est pas acceptée lors du départ des autres.
3. « Non cumulable » (R10) signifie que la remise de fidélité existe mais on garde seulement la plus forte (longue durée). « Non applicable » (R9) signifie que la remise de fidélité est interdite dès qu'une nuit est en haute saison.
4. La taxe de séjour est plafonnée aux 7 premières nuits (R11). Pour 2 adultes, cela donne `2 × 7 × 2 000 = 28 000 Ar`, même pour 14 nuits.
5. La nuit d'arrivée du 15 juillet est en haute saison (coefficient 150 %), ce qui double les seuils de jours (R14). À 13 jours avant l'arrivée, on passe donc du palier 30 % (7–13 jours) au palier 70 % (4–13 jours).
6. Un `DELETE` effacerait l'historique comptable et empêcherait de prouver les annulations. On perdrait notamment le montant déjà versé par le client et la pénalité ou le remboursement calculé.
7. Sans verrou, A vérifie (libre), B vérifie (libre), A insère puis B insère : cela crée une double réservation. `BEGIN IMMEDIATE` pose un verrou d'écriture dès le début, donc B attend ou échoue tant que A n'a pas fait `COMMIT`, puis B voit la réservation de A et est refusé.

## Bogue le plus instructif

- **Symptôme** : `Disponibilite::chevauche()` acceptait des réservations qui se chevauchaient partiellement ou avaient les mêmes dates.
- **Cause** : les paramètres `$demande['arrivee']` et `$demande['depart']` étaient passés dans le mauvais ordre, ce qui ne détectait que les séjours strictement englobés.
- **Correction** : croiser les bornes (`arrivee < demande.depart AND depart > demande.arrivee`) en passant `$demande['depart']` puis `$demande['arrivee']`.
