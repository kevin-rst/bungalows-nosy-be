<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Annulation;
use Bungalows\Base;
use Bungalows\ValidationDemande;
use Bungalows\Disponibilite;
use Bungalows\Tarification;
use Bungalows\Reservation;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

/**
 * Valide une demande, contrôle disponibilité et séjour minimal, puis calcule le devis.
 *
 * @return array{erreurs: array<int, string>, devis?: array<string, mixed>}
 */
function evaluerDemande(PDO $db, array $saisie, string $jour, bool $verifierDispo = true): array
{
    $stmt = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = ?');
    $stmt->execute([$saisie['id_bungalow']]);
    $bungalow = $stmt->fetch();
    $capacite = $bungalow ? (int) $bungalow['capacite'] : null;

    $erreurs = ValidationDemande::valider($saisie, $jour, $capacite);

    if ($erreurs === []) {
        if ($verifierDispo) {
            $erreurs = Disponibilite::estDisponible($saisie, $db);
        }
        $erreurSejourMin = Tarification::verifierSejourMinimal($db, $saisie['arrivee'], $saisie['depart']);
        if ($erreurSejourMin !== null) {
            $erreurs[] = $erreurSejourMin;
        }
    }

    if ($erreurs !== []) {
        return ['erreurs' => $erreurs];
    }

    $prixNuits = Tarification::calculerPrixNuits($db, (int) $bungalow['prix_base'], $saisie['arrivee'], $saisie['depart']);
    $sousTotal = $prixNuits['sous_total'];

    $remise = Tarification::getActualRemise($saisie, $jour);
    $valeurRemise = Tarification::valeurRemise($sousTotal, $saisie, $jour);
    $libelleRemise = $remise
        ? sprintf('Remise (%s %d %%)', $remise['libelle'], (int) $remise['valeur_remise'])
        : 'Remise';

    $net = Tarification::net($sousTotal, $saisie, $jour);
    $taxe = Tarification::taxe($saisie);
    $total = Tarification::total($sousTotal, $saisie, $jour);
    $acompte = Tarification::acompte($sousTotal, $saisie, $jour);

    return [
        'erreurs' => [],
        'devis' => [
            'net' => $net,
            'taxe' => $taxe,
            'acompte' => $acompte,
            'detail' => $prixNuits['detail'],
            'lignes' => [
                ['Nombre de nuits', (string) count($prixNuits['detail'])],
                ['Sous-total', $sousTotal],
                [$libelleRemise, $remise ? -$valeurRemise : 'Aucune'],
                ['Net', $net],
                ['Taxe de séjour (sur place)', $taxe],
                ['Total', $total],
                ['Acompte à verser (en ligne)', $acompte],
            ],
        ],
    ];
}

Flight::route('GET /', fn () => page());
Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $evaluation = evaluerDemande($db, $saisie, $jour);
    if ($evaluation['erreurs'] !== []) {
        page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => $evaluation['erreurs']],
        ]);
        return;
    }

    $devis = $evaluation['devis'];
    page([
        'saisie' => $saisie,
        'resultat' => [
            'lignes' => $devis['lignes'],
            'detail' => $devis['detail'],
            'reservable' => true,
        ],
    ]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $evaluation = evaluerDemande($db, $saisie, $jour, false);
    if ($evaluation['erreurs'] !== []) {
        page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => $evaluation['erreurs']],
        ]);
        return;
    }

    $devis = $evaluation['devis'];
    $erreurs = Reservation::reserver($db, $saisie, $jour, $devis['net'], $devis['taxe'], $devis['acompte']);
    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => $erreurs],
        ]);
        return;
    }

    page([
        'message' => [
            'type' => 'ok',
            'texte' => sprintf(
                'Réservation enregistrée pour %s (%s → %s). Acompte versé : %s Ar.',
                $saisie['nom_client'],
                $saisie['arrivee'],
                $saisie['depart'],
                number_format($devis['acompte'], 0, ',', ' ')
            ),
        ],
    ]);
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $db = Base::ouvrir();
    $jour = jourDuFormulaire();
    $res = Annulation::annuler($db, (int) $id, $jour);

    if (!$res['ok']) {
        page(['message' => ['type' => 'erreur', 'texte' => $res['erreur']]]);
        return;
    }

    $c = $res['calcul'];
    $ar = fn (int $n): string => number_format($n, 0, ',', ' ') . ' Ar';
    page([
        'message' => [
            'type' => 'ok',
            'texte' => "Réservation n°$id annulée : pénalité {$ar($c['penalite'])} ({$c['pourcentage']} %), remboursement {$ar($c['remboursement'])}, reste dû {$ar($c['reste_du'])}.",
        ],
    ]);
});

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();
