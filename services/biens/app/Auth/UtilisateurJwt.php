<?php

namespace App\Auth;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Rôle : utilisateur connecté, tel que décrit par son jeton JWT (aucune table : le service auth est la source).
 * Ticket Jira : IMMO-16
 */
final class UtilisateurJwt implements Authenticatable
{
    /** Rôles qui gèrent les biens d'une agence (cahier des charges, section 2). */
    public const ROLES_AGENCE = ['agent', 'admin_agence'];

    public const ROLES = ['client', 'agent', 'admin_agence', 'super_admin'];

    public function __construct(
        public readonly int $id,
        public readonly string $role,
        public readonly ?int $agenceId,
    ) {}

    public function estMembreDAgence(): bool
    {
        return in_array($this->role, self::ROLES_AGENCE, true) && $this->agenceId !== null;
    }

    /** L'admin d'agence peut choisir l'agent responsable d'un bien ; un agent est toujours responsable de ses biens. */
    public function estAdminDAgence(): bool
    {
        return $this->role === 'admin_agence' && $this->estMembreDAgence();
    }

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    public function getAuthIdentifier(): int
    {
        return $this->id;
    }

    // Les méthodes ci-dessous sont exigées par le contrat Authenticatable de Laravel,
    // mais n'ont pas de sens ici : pas de mot de passe ni de « se souvenir de moi » dans biens.
    public function getAuthPasswordName(): string
    {
        return '';
    }

    public function getAuthPassword(): string
    {
        return '';
    }

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void {}

    public function getRememberTokenName(): string
    {
        return '';
    }
}
