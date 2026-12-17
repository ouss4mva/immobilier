<?php

namespace App\Services;

use App\Auth\UtilisateurJwt;
use DomainException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use UnexpectedValueException;

/**
 * Rôle : vérifie un jeton JWT signé par le service auth (RS256) et en extrait l'utilisateur.
 * Ticket Jira : IMMO-16
 *
 * Contrat attendu du jeton (à produire par IMMO-8) :
 *   sub       identifiant de l'utilisateur (entier)
 *   role      client | agent | admin_agence | super_admin
 *   agence_id identifiant de l'agence, ou null pour un client ou le super admin
 *   exp       date d'expiration (obligatoire)
 */
class VerificationJwtService
{
    public function __construct(
        private readonly ?string $clePublique,
        private readonly int $margeSecondes,
    ) {}

    /**
     * Renvoie l'utilisateur du jeton, ou null si le jeton est absent, invalide ou expiré.
     */
    public function utilisateurDepuisJeton(?string $jeton): ?UtilisateurJwt
    {
        if ($jeton === null || $jeton === '') {
            return null;
        }

        $cle = $this->cleVerifiee();

        try {
            JWT::$leeway = $this->margeSecondes;
            $charge = JWT::decode($jeton, new Key($cle, 'RS256'));
        } catch (UnexpectedValueException|DomainException|InvalidArgumentException $e) {
            // Signature fausse, jeton expiré ou mal formé. Jamais le jeton lui-même dans les logs.
            Log::info('Jeton JWT refusé', ['raison' => $e::class]);

            return null;
        }

        if (! isset($charge->exp)) {
            Log::info('Jeton JWT refusé', ['raison' => 'exp manquant']);

            return null;
        }

        $id = $charge->sub ?? null;
        $role = $charge->role ?? null;
        $agenceId = $charge->agence_id ?? null;

        if (! $this->estUnIdentifiant($id)
            || ! in_array($role, UtilisateurJwt::ROLES, true)
            || ($agenceId !== null && ! $this->estUnIdentifiant($agenceId))) {
            Log::info('Jeton JWT refusé', ['raison' => 'claims sub, role ou agence_id invalides']);

            return null;
        }

        return new UtilisateurJwt((int) $id, $role, $agenceId === null ? null : (int) $agenceId);
    }

    /**
     * Une clé absente ou illisible est une erreur de configuration : elle doit casser bruyamment,
     * pas faire passer chaque utilisateur pour un jeton invalide.
     */
    private function cleVerifiee(): string
    {
        $cle = str_replace('\n', "\n", (string) $this->clePublique);

        if (trim($cle) === '' || openssl_pkey_get_public($cle) === false) {
            throw new RuntimeException('AUTH_JWT_PUBLIC_KEY absente ou illisible : le service biens ne peut pas vérifier les jetons.');
        }

        return $cle;
    }

    private function estUnIdentifiant(mixed $valeur): bool
    {
        return (is_int($valeur) && $valeur > 0)
            || (is_string($valeur) && ctype_digit($valeur) && (int) $valeur > 0);
    }
}
