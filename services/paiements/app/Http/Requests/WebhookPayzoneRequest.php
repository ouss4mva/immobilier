<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Rôle : valide la signature et le contenu des webhooks Payzone.
 * Tickets Jira : IMMO-33, IMMO-34, IMMO-35
 */
class WebhookPayzoneRequest extends FormRequest
{
}
