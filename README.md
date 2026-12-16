# API F1 — environnement Docker

## Pré-requis

- Docker avec Docker Compose

## Initialisation (première utilisation)

Les services exposent l’API sur `http://localhost:8000` et MySQL sur le port
`5472`. Les identifiants déclarés dans `docker-compose.yml` sont réservés au
développement local.

```bash
docker compose up --build
```

Le Dockerfile construit PHP 8.4 avec le pilote PDO MySQL. Dans le conteneur, la
variable `DATABASE_URL` pointe vers le service `database`; depuis l’hôte,
`.env` utilise le port publié `5472`.

## Commandes utiles

```bash
docker compose up -d
docker compose logs -f api database
docker compose run --rm --entrypoint php api /var/www/html/api/bin/console doctrine:migrations:migrate --no-interaction
docker compose down
```

Les données MySQL sont conservées dans le volume `mysql_data`. Pour supprimer ce
volume et les données associées, utilisez explicitement `docker compose down -v`.

## Fixtures de démonstration

Lors de l'initialisation, `install.sh` charge automatiquement les fixtures après
les migrations. Cette opération purge les données existantes : elle ne doit donc
être lancée que pour initialiser une base de développement. Elle ajoute cinq
écuries, leurs trois pilotes (deux titulaires et un réserviste), un moteur par
écurie, quatre infractions et deux comptes :

- Administrateur : `admin@f1.test` / `AdminPass123!`
- Utilisateur : `user@f1.test` / `UserPass123!`
