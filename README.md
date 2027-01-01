# WP Vite

A lightweight integration between **WordPress** and **Vite** for
developing modern WordPress themes with a fast development server and
optimized production assets.

The package provides:

-   Vite configuration defaults through the `wpHot()` plugin.
-   A configurable source alias.
-   Development-server integration with WordPress.
-   Production asset loading through the Vite manifest.
-   Automatic production CSS enqueueing.
-   Optional WordPress script dependencies and localized application
    data.

## Requirements

-   PHP 8.0 or newer.
-   WordPress.
-   Node.js and npm.
-   Vite.

> Use a Vite version compatible with your installed Node.js version.

## Installation

Install the package with Composer from your project.

If you are using a local Composer path repository, add the package
repository to your theme or project `composer.json`. Adjust the path to
match your directory structure:

``` json
{
  "repositories": [
    {
      "type": "path",
      "url": "../../packages/wp-vite"
    }
  ],
  "require": {
    "abdulgidcoder/wp-vite": "@dev"
  }
}
```

Then run:

``` bash
composer update abdulgidcoder/wp-vite
```

If the package is available through a Composer repository, install it
using the corresponding Composer package version.

## Publishing on Packagist

To make the package installable with `composer require abdulgidcoder/wp-vite`:

1. Push the package to a public Git repository, such as GitHub.
2. Confirm the repository contains `composer.json`, `README.md`, the PHP class, and the Vite plugin file.
3. Add a valid `LICENSE` file and set the matching license identifier in `composer.json`.
4. Create and push a version tag, for example:

   ```bash
   git tag -a v1.0.0 -m "Release 1.0.0"
   git push origin v1.0.0
   ```

5. Sign in to [Packagist](https://packagist.org/), submit the repository URL, and follow the instructions to enable the GitHub webhook.
6. Verify that Packagist detects the package and the `v1.0.0` release.

For later releases, update the package, create a new version tag, and push it. The Packagist webhook can then update the package metadata automatically.

### Example composer.json for the Package

The package's root `composer.json` should include metadata and PSR-4 autoloading. Make sure the namespace and path match the actual location of `WpVite.php`:

```json
{
  "name": "abdulgidcoder/wp-vite",
  "description": "A lightweight Vite integration for WordPress themes.",
  "type": "library",
  "require": {
    "php": "^8.0"
  },
  "autoload": {
    "psr-4": {
      "AbdulgidCoder\\WpVite\\": "src/"
    }
  }
}
```

Add the correct `license` and `authors` metadata before publishing. The example assumes `WpVite.php` is located at `src/WpVite.php`.

### Recommended Release Checklist

- [ ] The package name is `abdulgidcoder/wp-vite`.
- [ ] The PHP namespace and Composer PSR-4 mapping match.
- [ ] The package includes `vite/wp-hot.js`.
- [ ] The README examples match the released code.
- [ ] A license file is included and its identifier is correct.
- [ ] A stable Git tag has been pushed.
- [ ] Installation has been tested in a clean WordPress theme.

## WordPress Setup

Load Composer's autoloader and initialize the integration from your
theme's `functions.php`:

``` php
<?php

require_once get_theme_file_path('/vendor/autoload.php');

use AbdulgidCoder\WpVite\WpVite;

WpVite::init();
```

The default configuration expects the JavaScript entry file at:

``` text
src/js/app.js
```

and the production build directory at:

``` text
dist/
```

### Custom PHP Configuration

You can override the defaults:

``` php
WpVite::init([
    'host' => 'localhost',
    'port' => 5173,
    'priority' => 100,
    'src' => 'src/js/app.js',
    'dist' => 'dist',
    'handle' => 'vite-app',
    'deps' => [],
]);
```

Available PHP options:

  ---------------------------------------------------------------------------
  Option                  Default                   Description
  ----------------------- ------------------------- -------------------------
  `host`                  `localhost`               Vite development server
                                                    host.

  `port`                  `5173`                    Vite development server
                                                    port.

  `priority`              `100`                     Priority of the
                                                    `wp_enqueue_scripts`
                                                    action.

  `src`                   `src/js/app.js`           JavaScript entry file,
                                                    relative to the theme.

  `dist`                  `dist`                    Production build
                                                    directory, relative to
                                                    the theme.

  `handle`                `vite-app`                WordPress script handle
                                                    for the application
                                                    entry.

  `deps`                  `[]`                      WordPress script
                                                    dependencies.

  `localize`              `[]`                      Data passed to
                                                    `wp_localize_script()`.

  `localize_name`         `appData`                 JavaScript object name
                                                    used for localized data.

  `localize_filter`       `wp_framework_app_data`   WordPress filter applied
                                                    to localized data.
  ---------------------------------------------------------------------------

### Localized Application Data

Pass data to the frontend using the `localize` option:

``` php
WpVite::init([
    'localize' => [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'siteUrl' => home_url('/'),
    ],
]);
```

The data is exposed on the frontend through the `appData` object by
default. You can change the object name with `localize_name` and filter
the data with `localize_filter`.

## Vite Setup

Create or update `vite.config.js` in your theme root:

``` js
import { defineConfig } from 'vite';
import wpHot from './vendor/abdulgidcoder/wp-vite/vite/wp-hot.js';

export default defineConfig({
  plugins: [wpHot()],
  server: {
    port: 5173,
    strictPort: true,
  },
});
```

The plugin provides defaults for the build directory, manifest, source
alias, and development server. You can still use normal Vite
configuration options.

### Custom Vite Configuration

``` js
import { defineConfig } from 'vite';
import wpHot from './vendor/abdulgidcoder/wp-vite/vite/wp-hot.js';

export default defineConfig({
  plugins: [
    wpHot({
      src: 'src',
      input: 'src/js/app.js',
      dist: 'dist',
    }),
  ],
  server: {
    port: 5173,
    strictPort: true,
  },
});
```

Keep the Vite `input` entry aligned with the PHP `src` entry so
WordPress requests the same file that Vite builds.

## Vite Plugin Options

The `wpHot()` plugin accepts the following options:

  -----------------------------------------------------------------------
  Option                  Default                 Description
  ----------------------- ----------------------- -----------------------
  `alias`                 `@`                     Source alias name. Set
                                                  to `false` to disable
                                                  the plugin alias.

  `src`                   `src`                   Source directory used
                                                  to resolve the alias
                                                  and default entry.

  `base`                  `./`                    Vite public base path.

  `dist`                  `dist`                  Production output
                                                  directory. This maps to
                                                  Vite's `build.outDir`.

  `manifest`              `true`                  Enables Vite manifest
                                                  generation.

  `input`                 Derived from `src`      Custom Rollup input. By
                                                  default, the entry is
                                                  `src/js/app.js`.

  `cors`                  `true`                  Development-server CORS
                                                  setting.

  `server`                `{}`                    Additional Vite server
                                                  options.

  `build`                 `{}`                    Additional Vite build
                                                  options.
  -----------------------------------------------------------------------

### Source Alias

The plugin uses `@` as the default alias.

-   In development, the alias resolves to the theme source directory.
-   In production, the alias is configured as a root-relative source
    path.

You can change the alias name or disable it:

``` js
wpHot({
  alias: '@',
  src: 'src',
});
```

Disable the plugin alias:

``` js
wpHot({
  alias: false,
});
```

### Custom Entry

By default, the plugin creates this input:

``` js
{
  app: 'src/js/app.js'
}
```

You can provide a custom input. For example:

``` js
wpHot({
  src: 'src',
  input: {
    app: 'src/js/app.js',
    admin: 'src/js/admin.js',
  },
});
```

When using a custom entry, configure the PHP `src` option to the entry
WordPress should enqueue.

## Development

Start the Vite development server:

``` bash
npm run dev
```

Make sure the server port matches the PHP configuration. The default
port is `5173`.

When `WP_DEBUG` is enabled and the configured Vite server is reachable,
the PHP integration:

1.  Enqueues the Vite client.
2.  Enqueues the configured JavaScript entry from the development
    server.
3.  Adds the development console message:

``` text
⚡WP Vite is Running
```

The development-server detection is based on `WP_DEBUG` and a connection
check to the configured host and port.

## Production

Build the frontend assets:

``` bash
npm run build
```

The Vite plugin uses `dist` as the default output directory and enables
manifest generation.

In production, the PHP integration:

-   Reads `dist/.vite/manifest.json`.
-   Resolves the JavaScript entry from the manifest.
-   Enqueues CSS files listed for that entry.
-   Uses the generated asset filename as the script version.

Ensure the Vite build output directory and the PHP `dist` option match.

## Suggested Theme Structure

A basic theme structure can look like this:

``` text
your-theme/
├── functions.php
├── vite.config.js
├── package.json
├── src/
│   ├── js/
│   │   └── app.js
│   └── scss/
│       └── app.scss
├── dist/
│   └── .vite/
│       └── manifest.json
└── vendor/
    └── abdulgidcoder/
        └── wp-vite/
            └── vite/
                └── wp-hot.js
```

The exact structure may differ depending on your theme and Composer
setup.

## Important Configuration Notes

-   **PHP `src`** is the entry file WordPress enqueues, for example
    `src/js/app.js`.
-   **Vite `src`** is the source directory used by the Vite plugin, for
    example `src`.
-   **Vite `input`** is the build entry or entries. Keep it aligned with
    the PHP entry.
-   **`dist`** must refer to the same production output directory in the
    Vite and PHP configurations.
-   The PHP development integration is active only when `WP_DEBUG` is
    enabled and the Vite server is reachable.
-   The PHP integration expects the manifest at
    `dist/.vite/manifest.json`.

## License

Add the license that applies to your package before publishing or
distributing it.
