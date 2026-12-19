<?php

namespace Tests;

use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Queue;

/**
 * Rôle : classe de base des tests du service biens ; fabrique des jetons JWT comme le ferait le service auth.
 * Tickets Jira : IMMO-23, IMMO-16, IMMO-21 (file d'attente simulée)
 */
abstract class TestCase extends BaseTestCase
{
    /** Paire de clés RSA générée une seule fois pour toute la suite de tests. */
    private static ?array $cles = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['jwt.cle_publique' => self::cles()['publique']]);

        // Aucun job ne part vraiment (ni appel à Gemini) : les tests vérifient qu'il est mis en file,
        // et ceux de la description lancent le job eux-mêmes.
        Queue::fake();
    }

    /**
     * En-têtes d'une requête faite par cet utilisateur. Oublie l'utilisateur de la requête précédente,
     * car le guard garde en mémoire l'utilisateur d'un même test.
     */
    protected function entetesPour(string $role, ?int $agenceId = null, int $id = 1): array
    {
        return $this->entetesAvecJeton($this->jeton(['sub' => (string) $id, 'role' => $role, 'agence_id' => $agenceId]));
    }

    protected function entetesAvecJeton(string $jeton): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer '.$jeton];
    }

    protected function sansJeton(): array
    {
        $this->app['auth']->forgetGuards();

        return [];
    }

    protected function jeton(array $charge, ?string $clePrivee = null): string
    {
        return JWT::encode(
            $charge + ['iat' => time(), 'exp' => time() + 3600],
            $clePrivee ?? self::cles()['privee'],
            'RS256',
        );
    }

    /** @return array{privee: string, publique: string} */
    protected static function nouvellePaireDeCles(): array
    {
        $cle = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($cle, $privee);

        return ['privee' => $privee, 'publique' => openssl_pkey_get_details($cle)['key']];
    }

    private static function cles(): array
    {
        return self::$cles ??= self::nouvellePaireDeCles();
    }
}
