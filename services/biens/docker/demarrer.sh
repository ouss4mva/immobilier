#!/bin/sh
# Rôle : démarrage d'un conteneur du service biens.
# Ticket Jira : IMMO-22
#
# Conteneur web (commande par défaut : apache2-foreground) : met la configuration et les routes en cache,
# applique les migrations, puis lance Apache. Aucune donnée de démonstration n'est importée ici (voir README.md).
# Toute autre commande (la file d'attente : php artisan queue:work …) est lancée telle quelle.
set -e

if [ "$1" = "apache2-foreground" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan migrate --force
fi

exec "$@"
