-- ============================================
-- Base de données: Gestion des Factures
-- SWV TRANSPORT SARLAU
-- ============================================

CREATE DATABASE IF NOT EXISTS gestion_factures CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gestion_factures;

-- Table: Entreprise (paramètres)
CREATE TABLE IF NOT EXISTS entreprise (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    adresse TEXT,
    telephone VARCHAR(50),
    email VARCHAR(255),
    site VARCHAR(255),
    rc VARCHAR(50),
    patente VARCHAR(50),
    if_number VARCHAR(50),
    cnss VARCHAR(50),
    ice VARCHAR(50),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table: Clients
CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    adresse TEXT,
    telephone VARCHAR(50),
    email VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: Produits
CREATE TABLE IF NOT EXISTS produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(100) NOT NULL UNIQUE,
    designation VARCHAR(255) NOT NULL,
    prix DECIMAL(10,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: Documents (Devis, Commandes, Livraisons, Factures)
CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(50) NOT NULL UNIQUE,
    type ENUM('devis','commande','livraison','facture') NOT NULL,
    date_doc DATE NOT NULL,
    client_id INT,
    client_nom VARCHAR(255),
    client_adresse TEXT,
    client_telephone VARCHAR(50),
    montant_ht DECIMAL(10,2) DEFAULT 0,
    tva DECIMAL(10,2) DEFAULT 0,
    montant_ttc DECIMAL(10,2) DEFAULT 0,
    etat_paiement ENUM('Payée','Impayée','Partielle') DEFAULT 'Impayée',
    mode_paiement VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
);

-- Table: Lignes de document
CREATE TABLE IF NOT EXISTS lignes_document (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL,
    reference VARCHAR(100),
    designation VARCHAR(255) NOT NULL,
    prix_unitaire DECIMAL(10,2) NOT NULL DEFAULT 0,
    quantite DECIMAL(10,3) NOT NULL DEFAULT 1,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
);

-- Table: Utilisateurs
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- Données initiales
-- ============================================

INSERT INTO entreprise (nom, adresse, telephone, email, rc, patente, if_number, cnss, ice)
VALUES (
    'SWV TRANSPORT SARLAU',
    '209 RUE MUSTAPHA EL MAANI ETG4 Nº5 CASABLANCA',
    '',
    'contact@protecopaysage.com',
    '638547',
    '34211170',
    '66047851',
    '5626315',
    '3559276000067'
);

INSERT INTO clients (nom, adresse, telephone) VALUES ('HICHAM', 'CASA', '62345765');

INSERT INTO produits (reference, designation, prix) VALUES ('F1', 'XE', 1111.00);

INSERT INTO utilisateurs (username, password, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
-- mot de passe par défaut: "password" (à changer!)
-- Pour utiliser: admin / 12345, exécutez:
-- UPDATE utilisateurs SET password = '$2y$10$' || ... WHERE username='admin';
