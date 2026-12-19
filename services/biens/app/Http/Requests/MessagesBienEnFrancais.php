<?php

namespace App\Http\Requests;

/**
 * Rôle : messages de validation en français pour la création et la modification d'un bien.
 * Tickets Jira : IMMO-15, IMMO-16, IMMO-21
 *
 * Le service n'a pas de fichiers de traduction : sans ce trait, l'agence lirait « The titre field is required. »
 * Les messages sont génériques (« :attribute ») ; attributes() donne le nom lisible de chaque champ.
 */
trait MessagesBienEnFrancais
{
    public function messages(): array
    {
        return [
            'required' => 'Le champ « :attribute » est obligatoire.',
            'description.required' => 'Écrivez la description (au moins 30 caractères), ou choisissez « Générée automatiquement ».',
            'array' => 'Le champ « :attribute » est obligatoire.',
            'string' => '« :attribute » doit être un texte.',
            'numeric' => '« :attribute » doit être un nombre.',
            'integer' => '« :attribute » doit être un nombre entier.',
            'boolean' => '« :attribute » accepte seulement oui ou non.',
            'decimal' => '« :attribute » accepte au plus 2 chiffres après la virgule.',
            'in' => 'La valeur choisie pour « :attribute » n’est pas proposée.',
            // Règles de taille : un message pour un nombre, un autre pour un texte (Laravel choisit selon le champ).
            'gt' => [
                'numeric' => '« :attribute » doit être supérieur à :value.',
                'string' => '« :attribute » doit contenir plus de :value caractères.',
            ],
            'min' => [
                'numeric' => '« :attribute » doit être au moins :min.',
                'string' => '« :attribute » doit contenir au moins :min caractères.',
            ],
            'max' => [
                'numeric' => '« :attribute » ne doit pas dépasser :max.',
                'string' => '« :attribute » ne doit pas dépasser :max caractères.',
            ],
            'between' => [
                'numeric' => '« :attribute » doit être compris entre :min et :max.',
                'string' => '« :attribute » doit contenir entre :min et :max caractères.',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'titre' => 'titre',
            'description' => 'description',
            'mode_description' => 'mode de description',
            'type_bien' => 'type de bien',
            'transaction' => 'type d’annonce',
            'prix' => 'prix',
            'statut' => 'statut',
            'agent_id' => 'agent responsable',
            'caracteristiques' => 'caractéristiques',
            'caracteristiques.surface' => 'surface',
            'caracteristiques.nb_chambres' => 'chambres',
            'caracteristiques.nb_salles_bain' => 'salles de bain',
            'caracteristiques.nb_voyageurs_max' => 'voyageurs maximum',
            'caracteristiques.etage' => 'étage',
            'caracteristiques.age' => 'âge',
            'caracteristiques.anciennete' => 'âge du bâtiment',
            'caracteristiques.annee_construction' => 'année de construction',
            'caracteristiques.etat' => 'état',
            'localisation' => 'localisation',
            'localisation.ville' => 'ville',
            'localisation.quartier' => 'quartier',
            'localisation.adresse' => 'adresse',
            'localisation.latitude' => 'latitude',
            'localisation.longitude' => 'longitude',
        ];
    }
}
