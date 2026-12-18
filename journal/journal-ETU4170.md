# Journal de bord individuel

**Nom et prénom :** RAZAFINDRAMANANA Tendry Ny Avo Kevin
**Numéro étudiant :** ETU4170
**Binôme avec :** RAJOELISON Andriamaholy Aina Manoa  (ETU4079)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée                                                                       | Hash du commit | Jeu d'essai vérifié                               | Remarque |
| --- | ------------- | ------ | --------------------------------------------------------------------------------------- | -------------- | --------------------------------------------------- | -------- |
| 0   | 18/12 12h00   | 1      | Validation des dates                                                                    | 2177eb8        | Vanille 2/0 : refus                                 |          |
| 1   | 18/12 12h17   | 1      | Validation de capacité                                                                 | 34cc77e        | Ylang 2/1:<br />refus                               |          |
| 2   | 18/12 12h26   | 1      | Validation de durée et adulte                                                          | a4b04b6        | Vanille 0/1: refus                                  |          |
| 3   | 18/12 13h54   | 2      | Création table `saison`et implémentation du calcul de prix selon la saison          | d8a6027        | A, B, C dans le tableau de jeux d'essai du niveau 2 |          |
| 4   | 18/12 14h38   | 2      | Crétion de la table `weekend`et ajustement du calcul de prix selon saison et weekend | 283e2b9        | A, B, C dans le tableau de jeux d'essai du niveau 2 |          |
| 5   | 18/12 14h48   | 2      | Affichage des prix et du sous-total                                                     | b2e01b7        | A, B, C dans le tableau de jeux d'essai du niveau 2 |          |
| 6   | 18/12 15h02   | 2      | Création de la table `sejour_minimal`et validation de l'ecart de la demande          | 24ed999        | Vanille 3/1 (24-12-2027 / 27-12-2027): refus        |          |
| 7   | 18/12 16h07   | 3      | Crétion de la table `penalite_annulation`et la regle d'annulationd'une reservation  | 1d147fe        | Jeux d'essai d'annulation dans niveau 3             |          |
| 8   | 18/12 16h16   | 3      | Verification si l'arrivee est en haute saison pour calculer la penalite d'annulation    | c45667b        | Jeux d'essai d'annulation dans niveau 3             |          |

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
| 3      | `niveau-3`   | fbc0f28 |
