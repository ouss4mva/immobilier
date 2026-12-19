<?php

namespace App\Jobs;

use App\Exceptions\DescriptionImpossible;
use App\Exceptions\IaSurchargee;
use App\Models\Bien;
use App\Services\Description\DescriptionGenerator;
use App\Services\Description\GenerateurModele;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Rôle : rédige en arrière-plan la description automatique d'un bien. Une description est toujours produite.
 * Ticket Jira : IMMO-21
 *
 * Avec Gemini : 3 essais espacés de 10 puis 30 secondes, au plus 1 appel par seconde ; sur une erreur 429,
 * le job revient dans la file après le délai demandé (Retry-After). Si l'IA échoue (clé absente, refus,
 * quota, panne, réponse rejetée), le modèle de phrases rédige le texte. generateur_description garde l'origine.
 */
class GenererDescriptionBien implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $bienId) {}

    /** Attente avant le 2e essai, puis avant le 3e (en secondes). */
    public function backoff(): array
    {
        return [10, 30];
    }

    public function handle(DescriptionGenerator $generateur, GenerateurModele $modele): void
    {
        $bien = $this->bienAGenerer();
        if ($bien === null) {
            return;
        }

        if ($generateur instanceof GenerateurModele) {
            $this->enregistrer($bien, $modele->generer($bien), GenerateurModele::NOM);

            return;
        }

        $this->attendreSonTour();

        try {
            $this->enregistrer($bien, $generateur->generer($bien), $generateur::NOM);
        } catch (IaSurchargee $surcharge) {
            if ($this->resteDesEssais()) {
                $this->release($surcharge->secondes);

                return;
            }
            $this->secours($bien, $modele, 'erreur 429');
        } catch (DescriptionImpossible $raison) {
            $this->secours($bien, $modele, $raison->getMessage());
        } catch (Throwable $erreur) {
            if ($this->resteDesEssais()) {
                throw $erreur; // Laravel relance le job après 10 puis 30 secondes.
            }
            $this->secours($bien, $modele, $this->raison($erreur));
        }
    }

    /** Filet de sécurité appelé par Laravel si le job échoue malgré tout : le modèle de phrases rédige le texte. */
    public function failed(?Throwable $erreur): void
    {
        $bien = $this->bienAGenerer();
        if ($bien !== null) {
            $this->secours($bien, app(GenerateurModele::class), $this->raison($erreur));
        }
    }

    /** Le bien, s'il attend encore sa description automatique (sinon : supprimé ou passé en manuel). */
    private function bienAGenerer(): ?Bien
    {
        return Bien::whereKey($this->bienId)
            ->where('mode_description', 'auto')
            ->where('statut_description', 'a_generer')
            ->first();
    }

    /** Le mode reste « auto » : seuls le texte, son statut et son origine changent. */
    private function enregistrer(Bien $bien, string $texte, string $generateur): void
    {
        $bien->update(['description' => $texte, 'statut_description' => 'redigee', 'generateur_description' => $generateur]);
    }

    /** Repli : texte du modèle de phrases, et une ligne de log avec la raison (jamais la clé). */
    private function secours(Bien $bien, GenerateurModele $modele, string $raison): void
    {
        Log::warning("Description du bien {$bien->id} : l'IA a échoué ({$raison}), modèle de phrases utilisé.");
        $this->enregistrer($bien, $modele->generer($bien), GenerateurModele::NOM);
    }

    /** Raison courte : le code HTTP ou le type d'erreur, jamais le corps de la réponse ni la clé. */
    private function raison(?Throwable $erreur): string
    {
        return match (true) {
            $erreur instanceof RequestException => "erreur {$erreur->response->status()}",
            $erreur instanceof ConnectionException => 'délai dépassé ou réseau indisponible',
            $erreur instanceof DescriptionImpossible => $erreur->getMessage(),
            $erreur !== null => class_basename($erreur),
            default => 'raison inconnue',
        };
    }

    private function resteDesEssais(): bool
    {
        return $this->attempts() < $this->tries;
    }

    /** Limite de débit : au plus 1 appel à l'IA par seconde, pour tous les jobs. */
    private function attendreSonTour(): void
    {
        while (! RateLimiter::attempt('description-ia', 1, fn () => true, 1)) {
            sleep(1);
        }
    }
}
