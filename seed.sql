INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES
 (1, 'Ylang',  2, 120000),
 (2, 'Vanille', 4, 180000),
 (3, 'Baobab',  6, 250000);

INSERT INTO fermeture (id_bungalow, debut, fin, motif) VALUES
 (2, '2027-03-01', '2027-03-08', 'Réfection de la toiture');

INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) VALUES
 (1, 'Rakoto Andrianina', 'rakoto@exemple.mg', '2026-03-02', '2026-03-05', 2, 0, 'CONFIRMEE', 360000, 12000, 108000, '2026-02-01'),
 (1, 'Rakoto Andrianina', 'rakoto@exemple.mg', '2026-06-10', '2026-06-13', 2, 0, 'CONFIRMEE', 460800, 12000, 139000, '2026-05-01'),
 (1, 'Rakoto Andrianina', 'rakoto@exemple.mg', '2027-01-10', '2027-01-14', 2, 0, 'CONFIRMEE', 456000, 16000, 137000, '2026-12-01'),
 (1, 'Rasoa Miora', 'rasoa@exemple.mg', '2027-01-14', '2027-01-16', 2, 0, 'CONFIRMEE', 264000, 8000, 80000, '2026-12-05'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2027-02-02', '2027-02-09', 4, 2, 'CONFIRMEE', 1665000, 56000, 500000, '2026-12-10'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2025-08-05', '2025-08-09', 4, 0, 'CONFIRMEE', 1575000, 32000, 473000, '2025-07-01'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2025-11-03', '2025-11-06', 4, 2, 'CONFIRMEE', 900000, 24000, 270000, '2025-10-01'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2026-02-16', '2026-02-19', 3, 1, 'CONFIRMEE', 712500, 18000, 214000, '2026-01-10'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2026-05-11', '2026-05-14', 4, 0, 'CONFIRMEE', 855000, 24000, 257000, '2026-04-01'),
 (3, 'Randria Faly', 'faly@exemple.mg', '2026-09-07', '2026-09-10', 4, 2, 'CONFIRMEE', 1125000, 24000, 338000, '2026-08-01');

INSERT INTO type_remise (libelle) VALUES ('longue duree'), ('fidelite');

INSERT INTO remise (id_type_remise, valeur_remise, condition) VALUES 
(1, 10, 7),
(1, 15, 14),
(2, 5, 2),
(2, 8, 5);

INSERT INTO taxe (valeur, nbNuit) VALUES (2000, 7);

INSERT INTO acompte (taux, ecart_nuit) VALUES (30, 7);
INSERT INTO saison (nom, coefficient, debut, fin, sejour_min) VALUES
 ('haute',   150, '01-01', '01-05', 3),
 ('basse',   100, '01-06', '04-30', 1),
 ('moyenne', 120, '05-01', '07-14', 1),
 ('haute',   150, '07-15', '09-15', 3),
 ('moyenne', 120, '09-16', '11-30', 1),
 ('basse',   100, '12-01', '12-14', 1),
 ('haute',   150, '12-15', '12-31', 3);

 INSERT INTO weekend (jour, coefficient) VALUES 
 (5, 120),
 (6, 120);

INSERT INTO sejour_minimal (debut, fin, nuits_min, motif) VALUES
 ('12-24', '12-31', 5, 'Fêtes de fin d''année'),
 ('01-01', '01-01', 5, 'Jour de l''An');

INSERT INTO penalite_annulation (jours_min, pourcentage) VALUES
 (14, 0),
 (7,  30),
 (2,  70),
 (0,  100);
