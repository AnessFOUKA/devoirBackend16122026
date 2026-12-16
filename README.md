# API F1 — environnement Docker

## Pré-requis

- Docker avec Docker Compose

## Initialisation (première utilisation)

Les services exposent l’API sur `http://localhost:8000` et MySQL sur le port `3306`.
Les valeurs MySQL par défaut conviennent au développement local ; remplacez-les
avec un fichier `.env` à la racine avant tout usage hors développement.

```bash
docker compose build app
docker compose run --rm app composer create-project symfony/skeleton:"7.4.*" .
docker compose run --rm app composer require symfony/orm-pack symfony/validator symfony/serializer-pack lexik/jwt-authentication-bundle
docker compose run --rm app composer require --dev symfony/maker-bundle orm-fixtures
docker compose up -d
```

Le service `app` fournit PHP 8.3-FPM, Composer et les extensions nécessaires.
Nginx, dans le service `web`, sert l’application sur le port 8000. La variable
`DATABASE_URL` est injectée dans le conteneur PHP et pointe vers le service
`database`.

## Commandes utiles

```bash
docker compose up -d
docker compose logs -f app web
docker compose exec app php bin/console about
docker compose exec app php bin/console doctrine:database:create
docker compose down
```

Les données MySQL sont conservées dans le volume `mysql_data`. Pour supprimer ce
volume et les données associées, utilisez explicitement `docker compose down -v`.
