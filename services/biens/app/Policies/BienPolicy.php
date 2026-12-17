<?php

namespace App\Policies;

use App\Auth\UtilisateurJwt;
use App\Models\Bien;

/**
 * Rôle : décide qui peut voir, créer, modifier ou supprimer une annonce.
 * Ticket Jira : IMMO-16
 *
 * Règle centrale : seule l'agence propriétaire touche à un bien (une agence ne modifie pas les biens d'une autre).
 * Agents et admins d'agence gèrent tous les biens de LEUR agence ; clients et super admin n'en gèrent aucun.
 */
class BienPolicy
{
    /** Un brouillon n'est visible que par son agence ; les autres statuts sont publics. */
    public function voir(?UtilisateurJwt $utilisateur, Bien $bien): bool
    {
        return $bien->statut !== 'brouillon' || $this->estProprietaire($utilisateur, $bien);
    }

    public function listerMesBiens(UtilisateurJwt $utilisateur): bool
    {
        return $utilisateur->estMembreDAgence();
    }

    public function creer(UtilisateurJwt $utilisateur): bool
    {
        return $utilisateur->estMembreDAgence();
    }

    public function modifier(UtilisateurJwt $utilisateur, Bien $bien): bool
    {
        return $this->estProprietaire($utilisateur, $bien);
    }

    public function supprimer(UtilisateurJwt $utilisateur, Bien $bien): bool
    {
        return $this->estProprietaire($utilisateur, $bien);
    }

    private function estProprietaire(?UtilisateurJwt $utilisateur, Bien $bien): bool
    {
        return $utilisateur !== null
            && $utilisateur->estMembreDAgence()
            && $utilisateur->agenceId === $bien->agence_id;
    }
}
