<?php

namespace App\Policies;

use App\Auth\UtilisateurJwt;
use App\Models\Bien;

/**
 * Rôle : décide qui peut voir, créer, modifier ou supprimer une annonce.
 * Tickets Jira : IMMO-16, IMMO-15 (une seule agence)
 *
 * L'application sert une seule agence : ses agents et ses admins gèrent tous les biens.
 * Les clients et les visiteurs ne voient que les annonces publiées et ne modifient rien.
 */
class BienPolicy
{
    /** Un brouillon n'est visible que par l'agence ; les autres statuts sont publics. */
    public function voir(?UtilisateurJwt $utilisateur, Bien $bien): bool
    {
        return $bien->statut !== 'brouillon' || $this->estDeLAgence($utilisateur);
    }

    public function listerMesBiens(UtilisateurJwt $utilisateur): bool
    {
        return $this->estDeLAgence($utilisateur);
    }

    public function creer(UtilisateurJwt $utilisateur): bool
    {
        return $this->estDeLAgence($utilisateur);
    }

    public function modifier(UtilisateurJwt $utilisateur, Bien $bien): bool
    {
        return $this->estDeLAgence($utilisateur);
    }

    public function supprimer(UtilisateurJwt $utilisateur, Bien $bien): bool
    {
        return $this->estDeLAgence($utilisateur);
    }

    /** Agent ou admin de l'agence (pas un client, ni un visiteur sans jeton). */
    private function estDeLAgence(?UtilisateurJwt $utilisateur): bool
    {
        return $utilisateur !== null && $utilisateur->estMembreDAgence();
    }
}
