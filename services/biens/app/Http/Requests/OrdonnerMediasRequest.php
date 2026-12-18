<?php

namespace App\Http\Requests;

use App\Models\Media;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * Rôle : valide le nouvel ordre des photos et plans d'un bien : { "ids": [5, 3, 8, …] }.
 * Ticket Jira : IMMO-19
 *
 * La liste doit contenir TOUS les médias du bien, une fois chacun : on ne peut ni en oublier,
 * ni glisser l'identifiant d'un média appartenant à un autre bien.
 */
class OrdonnerMediasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('modifier', $this->route('bien'));
    }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'ids.required' => 'Envoyez la liste des médias dans le nouvel ordre.',
            'ids.array' => 'Envoyez la liste des médias dans le nouvel ordre.',
            'ids.*.integer' => 'Chaque élément de la liste doit être l’identifiant d’un média.',
            'ids.*.distinct' => 'Un média apparaît deux fois dans la liste.',
        ];
    }

    /** Après les règles simples : la liste correspond-elle exactement aux médias du bien ? */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $attendus = $this->route('bien')->medias()
                    ->whereIn('type', Media::TYPES_TELEVERSABLES)
                    ->pluck('id')->sort()->values()->all();
                $recus = collect($this->input('ids'))->map(fn ($id) => (int) $id)->sort()->values()->all();

                if ($attendus !== $recus) {
                    $validator->errors()->add('ids', 'La liste doit contenir tous les médias de ce bien, une fois chacun.');
                }
            },
        ];
    }
}
