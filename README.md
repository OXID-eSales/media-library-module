# Media Library Module for OXID eShop

[![Development](https://github.com/OXID-eSales/media-library-module/actions/workflows/trigger.yaml/badge.svg?branch=b-7.7.x)](https://github.com/OXID-eSales/media-library-module/actions/workflows/trigger.yaml)
[![Latest Version](https://img.shields.io/packagist/v/OXID-eSales/media-library-module?logo=composer&label=latest&include_prereleases&color=orange)](https://packagist.org/packages/oxid-esales/media-library-module)
[![PHP Version](https://img.shields.io/packagist/php-v/oxid-esales/media-library-module)](https://github.com/oxid-esales/media-library-module)

[![Quality Gate Status](https://sonarcloud.io/api/project_badges/measure?project=OXID-eSales_media-library-module&metric=alert_status)](https://sonarcloud.io/dashboard?id=OXID-eSales_media-library-module)
[![Coverage](https://sonarcloud.io/api/project_badges/measure?project=OXID-eSales_media-library-module&metric=coverage)](https://sonarcloud.io/dashboard?id=OXID-eSales_media-library-module)
[![Technical Debt](https://sonarcloud.io/api/project_badges/measure?project=OXID-eSales_media-library-module&metric=sqale_index)](https://sonarcloud.io/dashboard?id=OXID-eSales_media-library-module)

Module provides basic media files management.

## Compatibility

### Versions
* v5.x is compatible with eShop compilation 7.5.x and higher
* v4.x is compatible with eShop compilation 7.4.x and higher
* v3.0.x is compatible with eShop compilation 7.3.x and higher
* v2.1.x is compatible with eShop compilation 7.2.x and higher
* v2.0.x is compatible with eShop compilation 7.1.x and higher
* v1.0.x is compatible with eShop compilation 7.1.x and higher

### Branches
* b-7.7.x is compatible with shop b-7.7.x branches
* b-7.6.x is compatible with shop b-7.6.x branches
* b-7.5.x is compatible with shop b-7.5.x branches
* b-7.4.x is compatible with shop b-7.4.x branches
* b-7.3.x is compatible with shop b-7.3.x branches
* b-7.2.x is compatible with shop b-7.2.x branches
* b-7.1.x is compatible with shop b-7.1.x branches

### Module installation via composer

Run the following commands in your shop base directory (where the shop's `composer.json` file resides).

1. Install the module via composer, choosing the version that matches your shop (see [Compatibility](#compatibility)),
   for example the latest release compatible with OXID eShop v7.5.x and higher:
```bash
composer require oxid-esales/media-library-module:^5.1.0
```

   To install a specific development version instead, for example the latest state of the `b-7.7.x` branch, require it explicitly:
```bash
composer require oxid-esales/media-library-module:dev-b-7.7.x
```

2. Run the module database migrations:
```bash
vendor/bin/oe-console oe:database:migrate
```

3. Activate the module:
```bash
vendor/bin/oe-console oe:module:activate ddoemedialibrary
```

## Migration

After updating the Media Library module, ensure you run the database migrations:

```bash
vendor/bin/oe-console oe:database:migrate
```

### Fallback image

The module ships a placeholder image. On activation it is added to the media library and stored in the
`"Fallback" media ID` setting, and it is shown in place of a media item that is referenced somewhere but
no longer exists.

If you updated the module rather than installing it for the first time, activate it once to get the
placeholder:

```bash
vendor/bin/oe-console oe:module:activate ddoemedialibrary
```

Activation never replaces a fallback you configured yourself. Clear the setting and activate again to get
the shipped placeholder back.

# Development installation on OXID eShop SDK

The installation instructions below are shown for the current [SDK](https://github.com/OXID-eSales/docker-eshop-sdk)
for shop 7.6. Make sure your system meets the requirements of the SDK.

0. Ensure all docker containers are down to avoid port conflicts

1. Clone the SDK for the new project
```shell
echo MyProject && git clone https://github.com/OXID-eSales/docker-eshop-sdk.git $_ && cd $_
```

2. Clone the repository to the source directory
```shell
git clone --recurse-submodules https://github.com/OXID-eSales/media-library-module.git --branch=b-7.7.x ./source
```

3. Run the recipe to setup the development environment
```shell
./source/recipes/setup-development.sh
```

You should be able to access the shop via
- Frontend http://localhost.local
- Admin Panel: http://localhost.local/admin
    - (credentials: noreply@oxid-esales.com / admin)

### Running the tests and quality tools

Check the "scripts" section in the `composer.json` file for the available commands. Those commands can be executed
by connecting to the php container and running the command from there, example:

```shell
make php
composer tests-coverage
```

Commands can be also triggered directly on the container with docker compose, example:

```shell
docker compose exec -T php composer tests-coverage
```
## Rebuilding the assets

### Requirements

> [!NOTE]
> If the environment was prepared with `recipes/setup-development.sh`, the node container is
> built with the correct versions, so everything is already prepared for you.

Otherwise, make sure the following versions are used:

- Node 26
- npm 11.21

On the SDK, set `NODE_VERSION=26` in the SDK's `.env` file and rebuild the container with
`docker compose build node`.

Everyone working on the module should use the same versions, so builds behave the same for everyone
and upgrades happen deliberately, not whenever a container gets rebuilt.

### Installing the dependencies

The SDK's node container opens in the module root, so the commands can run there directly:

```shell
make node
npm ci
```

`npm ci` installs exactly the versions from the committed `package-lock.json` and never changes the file.
Run it after cloning, after pulling, and when switching branches.

### Building

```shell
npm run build
```

To rebuild automatically on CSS/SCSS and JS changes during development, start the watcher:

```shell
npm run watch
```

### Updating the dependencies

Dependency updates are a separate change, not part of feature work:

```shell
npm outdated                  # list the outdated packages
npm update [<package>]        # update within the ranges from package.json
npm install <package>@latest  # move to a new major version
npm audit fix                 # apply security fixes
```

Commit `package.json` and `package-lock.json` together in their own commit. If a merge conflict
occurs in `package-lock.json`, resolve the conflicts in `package.json` first, then run `npm install`
to regenerate the lock file. Do not edit the lock file by hand.

## License

OXID Module and Component License, see [LICENSE file](LICENSE).

## Bugs and Issues

If you experience any bugs or issues, please report them in the section **module Media Library** of https://bugs.oxid-esales.com.
