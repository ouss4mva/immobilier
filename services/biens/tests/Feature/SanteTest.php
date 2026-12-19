<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Rôle : teste la route de santé /up utilisée par le healthcheck Docker.
 * Tickets Jira : IMMO-23, IMMO-22
 */
class SanteTest extends TestCase
{
    public function test_up_repond_200_quand_la_base_repond(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_up_repond_500_quand_la_base_ne_repond_pas(): void
    {
        config(['database.connections.mysql.host' => 'hote-introuvable.invalid']);
        DB::purge('mysql');

        $this->get('/up')->assertStatus(500);
    }
}
