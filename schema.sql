PRAGMA foreign_keys = ON;

CREATE TABLE bungalow (
    id        INTEGER PRIMARY KEY,
    nom       TEXT    NOT NULL,
    capacite  INTEGER NOT NULL CHECK (capacite > 0),
    prix_base INTEGER NOT NULL CHECK (prix_base > 0)   -- en ariary, par nuit
);

-- Période de fermeture : nuits de `debut` (inclus) à `fin` (exclu).
-- `fin` est donc le premier jour où une arrivée redevient possible.
CREATE TABLE fermeture (
    id          INTEGER PRIMARY KEY,
    id_bungalow INTEGER NOT NULL REFERENCES bungalow(id),
    debut       TEXT NOT NULL,
    fin         TEXT NOT NULL,
    motif       TEXT,
    CHECK (fin > debut)
);

CREATE TABLE reservation (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    id_bungalow   INTEGER NOT NULL REFERENCES bungalow(id),
    nom_client    TEXT    NOT NULL,
    email         TEXT    NOT NULL,
    arrivee       TEXT    NOT NULL,
    depart        TEXT    NOT NULL,
    adultes       INTEGER NOT NULL CHECK (adultes >= 1),
    enfants       INTEGER NOT NULL DEFAULT 0 CHECK (enfants >= 0),
    statut        TEXT    NOT NULL DEFAULT 'CONFIRMEE' CHECK (statut IN ('CONFIRMEE','ANNULEE')),
    net           INTEGER NOT NULL,          -- nuits après remise (hors taxe)
    taxe          INTEGER NOT NULL,          -- taxe de séjour, payée sur place
    verse         INTEGER NOT NULL,          -- somme déjà versée en ligne
    penalite      INTEGER,                   -- renseignée à l'annulation
    remboursement INTEGER,                   -- renseigné à l'annulation
    cree_le       TEXT    NOT NULL,
    annulee_le    TEXT,
    CHECK (depart > arrivee)
);
CREATE INDEX idx_reservation_bungalow ON reservation(id_bungalow, arrivee, depart);

CREATE TABLE type_remise (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL
);

CREATE TABLE remise (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_type_remise INTEGER NOT NULL REFERENCES type_remise(id),
    valeur_remise INTEGER NOT NULL,
    condition INTEGER
);

CREATE TABLE taxe (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    valeur INTEGER NOT NULL,
    nbNuit INTEGER  
);

CREATE TABLE acompte (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    taux INTEGER(10,2) NOT NULL,
    ecart_nuit INTEGER NOT NULL
);
-- Périodes de saison (bornes MM-JJ incluses, répétées chaque année).
CREATE TABLE saison (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nom         TEXT    NOT NULL CHECK (nom IN ('basse', 'moyenne', 'haute')),
    coefficient INTEGER NOT NULL CHECK (coefficient > 0), -- en pourcentage (100, 120, 150)
    debut       TEXT    NOT NULL,                         -- format MM-JJ (inclus)
    fin         TEXT    NOT NULL,                         -- format MM-JJ (inclus)
    sejour_min  INTEGER NOT NULL DEFAULT 1 CHECK (sejour_min >= 1),
    CHECK (fin >= debut)
);

CREATE TABLE weekend (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    jour        INTEGER NOT NULL CHECK (jour BETWEEN 1 AND 7),
    coefficient INTEGER NOT NULL CHECK (coefficient > 0)
);

-- Périodes de séjour minimal spéciales (bornes MM-JJ incluses).
CREATE TABLE sejour_minimal (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    debut     TEXT    NOT NULL, -- format MM-JJ (inclus)
    fin       TEXT    NOT NULL, -- format MM-JJ (inclus)
    nuits_min INTEGER NOT NULL CHECK (nuits_min >= 1),
    motif     TEXT,
    CHECK (fin >= debut)
);

-- Paliers de pénalité d'annulation (R13).
CREATE TABLE penalite_annulation (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    jours_min   INTEGER NOT NULL CHECK (jours_min >= 0),
    pourcentage INTEGER NOT NULL CHECK (pourcentage BETWEEN 0 AND 100)
);


