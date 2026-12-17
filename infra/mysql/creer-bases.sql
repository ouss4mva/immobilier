-- Rôle : crée une base par service au premier démarrage de MySQL.
-- Tickets Jira : IMMO-7, IMMO-15, IMMO-24, IMMO-32, IMMO-40
CREATE DATABASE IF NOT EXISTS auth_db;
CREATE DATABASE IF NOT EXISTS biens_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- Base des tests PHPUnit du service biens (IMMO-23) : jamais la base de dev.
CREATE DATABASE IF NOT EXISTS biens_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS visites_db;
CREATE DATABASE IF NOT EXISTS paiements_db;
CREATE DATABASE IF NOT EXISTS notifications_db;
