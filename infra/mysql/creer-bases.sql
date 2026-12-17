-- Rôle : crée une base par service au premier démarrage de MySQL.
-- Tickets Jira : IMMO-7, IMMO-15, IMMO-24, IMMO-32, IMMO-40
CREATE DATABASE IF NOT EXISTS auth_db;
CREATE DATABASE IF NOT EXISTS biens_db;
CREATE DATABASE IF NOT EXISTS visites_db;
CREATE DATABASE IF NOT EXISTS paiements_db;
CREATE DATABASE IF NOT EXISTS notifications_db;
