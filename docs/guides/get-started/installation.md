## Installation

### Requirements

The fastest way to start with enhavo is the
[enhavo/cms-skeleton](https://github.com/enhavo/enhavo-cms-skeleton) project
together with Docker. On your machine you only need:

- [Composer](https://getcomposer.org/download/) and PHP >= 8.3 to create the project
- [Docker](https://docs.docker.com/get-docker/) with Docker Compose

Everything else (Apache, PHP extensions, Node.js, Yarn and a MariaDB database)
runs inside the containers.

### Create a project

Create a new project from the skeleton with Composer:

```bash
$ composer create-project enhavo/cms-skeleton my-project "^0.15"
$ cd my-project
```

This creates the directory `my-project` with a ready to use enhavo CMS
application, including a `Dockerfile` and a `compose.yaml`.

### Start the webserver

The `compose.yaml` defines two services:

- `app`, a webserver based on the [enhavo/enhavo-app](https://hub.docker.com/r/enhavo/enhavo-app)
  image (Apache and PHP 8.3). Your project directory is mounted to `/var/www/current`.
- `db`, a MariaDB database. Its data is stored in `var/mysql` in your project.

Start both containers:

```bash
$ docker compose up -d
```

### Install the application

Run the remaining installation steps inside the `app` container:

```bash
$ docker compose exec app composer install
$ docker compose exec app yarn install
$ docker compose exec app yarn build
$ docker compose exec app bin/console doctrine:migrations:migrate
$ docker compose exec app bin/console enhavo:init
```

::: tip
Always run `yarn install` inside the container. Native node modules are compiled
for Linux there and won't work if you install them on your host.
:::

Now create your first backend user with super admin permissions:

```bash
$ docker compose exec app bin/console enhavo:user:create admin@example.com password --super-admin
```

::: tip
The following chapters and guides show the commands without Docker, e.g.
`bin/console cache:clear`. Run them inside the container, either with
`docker compose exec app bin/console cache:clear` or by opening a shell
in the container first:

```bash
$ docker compose exec app bash
```
:::

### Open the application

The website is now available at `http://localhost:8080`
and the admin at `http://localhost:8080/admin`.
Log in with the user you created before.

The database is published on `localhost:3306` (user `enhavo`, password `enhavo`,
database `enhavo`), so you can connect with your favourite database client.

If port `8080` or `3306` is already in use on your machine, change it with the
`HTTP_PORT` and `DB_PORT` environment variables, for example in your `.env.local`:

```
HTTP_PORT=8081
DB_PORT=3307
```

and restart the containers with `docker compose up -d`.

### Development

While developing, use the vite dev servers instead of `yarn build`. They rebuild
your assets on every change and support hot module replacement. There is one for
the admin and one for the theme:

```bash
$ docker compose exec app yarn admin:dev
$ docker compose exec app yarn theme:dev
```

The dev server ports are configured with `VITE_ADMIN_PORT` (default `15142`) and
`VITE_THEME_PORT` (default `5142`) and published with the same port number,
because the browser and PHP use the same URL.

Need more PHP extensions or system packages? Add them to the `Dockerfile` and
rebuild the container:

```bash
$ docker compose up -d --build
```

To stop the containers run:

```bash
$ docker compose down
```

### Without Docker

You can also run enhavo on your own webserver (Apache, nginx, etc.). Then you
need PHP >= 8.3, Node.js with Corepack enabled (`corepack enable`) and a
database like MySQL or MariaDB. Configure your database in a `.env.local`:

```
DATABASE_URL="mysql://db_user:db_password@127.0.0.1:3306/db_name?serverVersion=8.0&charset=utf8"
```

and run the installation steps on your machine:

```bash
$ composer install
$ yarn install
$ bin/console doctrine:database:create
$ bin/console doctrine:migrations:migrate
$ bin/console enhavo:init
$ yarn build
$ bin/console enhavo:user:create admin@example.com password --super-admin
```

Use the `public` directory of your project as the document root of your webserver.

::: tip
With the [enhavo-cli](https://github.com/enhavo/enhavo-cli) you can run all
installation steps at once with `enhavo init -a`.
:::
