# Journal de bord individuel

**Nom et prénom :** RAJOELISON Andriamaholy Aina Manoa
**Numéro étudiant :** ETU4079
**Binôme avec :** RAZAFINDRAMANANA Tendry Ny Avo Kevin (ETU4170)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée                                        | Hash du commit | Jeu d'essai vérifié                                                            | Remarque |
| --- | ------------- | ------ | -------------------------------------------------------- | -------------- | -------------------------------------------------------------------------------- | -------- |
| 0   | 18/12 12h20  | 1      | Contrôle de chevauchement de séjour                    | 07b71e9        | Période 1: 2025-11-03 → 2025-11-06<br />Période 2: 2025-11-04 → 2025-11-07 |          |
| 1   | 18/12 12h27  | 1      | Ajout filtre des réservations                           | 5219f39        |                                                                                  |          |
| 2   | 18/12 12h38   | 1      | Ajout de la deuxieme critere "fermeture"                 | a0aaba5        | Bungalow: vanille<br />Periode: 2027-03-02 -> 2027-03-08                         |          |
| 3   | 18/12 12h44   | 1      | Fonction estDisponible()                                 | e994634        |                                                                                  |          |
| 4   | 18/12 13h43   | 2      | Creation relation                                        | 59075b9        |                                                                                  |          |
| 5   | 18/12 14h05   | 2      | Ajouter fonction, getNbSejour()                          | 20532db        |                                                                                  |          |
| 6   | 18/12 14h20   | 2      | Ajouter fonction, aUneNuitHauteSaison() et getRemises()  | 48d69a9        |                                                                                  |          |
| 7   | 18/12 14h41   | 2      | Ajouter fonction getActualRemise()                       | 1c1f2ae        |                                                                                  |          |
| 8   | 18/12 14h49   | 2      | Ajouter fonction net()                                   | 6940fa8        |                                                                                  |          |
| 9   | 18/12 14h57   | 2      | Creation relation Taxe                                   | 35ef647        |                                                                                  |          |
| 10  | 18/12 15h01   | 2      | Ajout fonction getTaxes()                                | 8ce25ea        |                                                                                  |          |
| 11  | 18/12 15h08   | 2      | Ajout fonction total()                                   | f160995        |                                                                                  |          |
| 12  | 18/12 15h14   | 2      | Creation relation Acompte                                | b9331a4        |                                                                                  |          |
| 13  | 18/12 15h25   | 2      | Ajout fonction acompte()                                 | 1295c3c        |                                                                                  |          |
| 14  | 18/12 15h58   | 3      | Ajustement, chevauche(),<br />blocage(), estDisponible() | a016758        |                                                                                  |          |
| 15  | 18/12 16/13   | 3      | Completion de R15                                        |                |                                                                                  |          |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
| ------ | --------- | ------------------------- | -------------------- |
| 1      |           |                           |                      |
| 2      |           |                           |                      |
| 3      |           |                           |                      |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash    |
| ------ | -------------- | ------- |
| 1      | `niveau-1`   | 828fe26 |
| 2      | `niveau-2`   | a016758 |
| 3      | `niveau-3`   |         |
