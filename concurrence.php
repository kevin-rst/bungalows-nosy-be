<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Disponibilite;
use Bungalows\Reservation;

$fichier = sys_get_temp_dir() . '/bungalows_concurrence_' . getmypid() . '.sqlite';
@unlink($fichier);

$ouvrir = function () use ($fichier): PDO {
    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    return $db;
};

// Initialisation d'une base neuve pour le test
$init = $ouvrir();
$init->exec(file_get_contents(__DIR__ . '/schema.sql'));
$init->exec(file_get_contents(__DIR__ . '/seed.sql'));
unset($init);

$demande1 = [
    'id_bungalow' => 1,
    'nom_client' => 'Client A',
    'email' => 'a@exemple.mg',
    'arrivee' => '2027-04-10',
    'depart' => '2027-04-13',
    'adultes' => 2,
    'enfants' => 0,
];

$demande2 = [
    'id_bungalow' => 1,
    'nom_client' => 'Client B',
    'email' => 'b@exemple.mg',
    'arrivee' => '2027-04-11',
    'depart' => '2027-04-14',
    'adultes' => 2,
    'enfants' => 0,
];

// (a) Sans verrou : deux connexions vérifient puis insèrent -> double réservation
$db1 = $ouvrir();
$db2 = $ouvrir();

$err1 = Disponibilite::estDisponible($demande1, $db1);
$err2 = Disponibilite::estDisponible($demande2, $db2);
echo "(a) Sans verrou : dispo A = " . ($err1 === [] ? 'oui' : 'non') . ", dispo B = " . ($err2 === [] ? 'oui' : 'non') . "\n";

$insert = "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
           VALUES (?, ?, ?, ?, ?, ?, ?, 'CONFIRMEE', 360000, 12000, 108000, '2026-12-18')";
$db1->prepare($insert)->execute([1, 'Client A', 'a@exemple.mg', '2027-04-10', '2027-04-13', 2, 0]);
$db2->prepare($insert)->execute([1, 'Client B', 'b@exemple.mg', '2027-04-11', '2027-04-14', 2, 0]);

$nb = (int) $db1->query("SELECT COUNT(*) FROM reservation WHERE id_bungalow = 1 AND arrivee >= '2027-04-10'")->fetchColumn();
echo "(a) Réservations créées sur la même période : $nb (double réservation !)\n\n";

// (b) Avec BEGIN IMMEDIATE (R15) : la seconde connexion est bloquée puis refusée
$db1->exec("DELETE FROM reservation WHERE arrivee >= '2027-04-10'");

$db1->exec('BEGIN IMMEDIATE');
$errA = Disponibilite::estDisponible($demande1, $db1);
echo "(b) Connexion 1 dans BEGIN IMMEDIATE : dispo A = " . ($errA === [] ? 'oui' : 'non') . "\n";

try {
    Reservation::reserver($db2, $demande2, '2026-12-18', 360000, 12000, 108000);
    echo "(b) Connexion 2 : erreur attendue non levée\n";
} catch (Throwable $e) {
    echo "(b) Connexion 2 bloquée tant que Connexion 1 n'a pas terminé : " . $e->getMessage() . "\n";
}

// Connexion 1 termine son insertion et valide
$db1->prepare($insert)->execute([1, 'Client A', 'a@exemple.mg', '2027-04-10', '2027-04-13', 2, 0]);
$db1->exec('COMMIT');

// Connexion 2 retente après le COMMIT de Connexion 1
$errB = Reservation::reserver($db2, $demande2, '2026-12-18', 360000, 12000, 108000);
echo "(b) Connexion 2 après COMMIT de Connexion 1 : " . ($errB[0] ?? 'acceptée') . "\n";

unset($db1, $db2);
@unlink($fichier);
