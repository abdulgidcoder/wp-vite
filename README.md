# WP Vite

![WP Vite — WordPress and Vite integration](assets/wp-vite.png)

A lightweight integration between **WordPress** and **Vite** for
developing modern WordPress themes with a fast development server and
optimized production assets.

`abdulgidcoder/wp-vite` connects a WordPress theme to Vite. It provides
a PHP asset loader and a Vite plugin with WordPress-friendly defaults.

## Features

-   Vite development-server integration.
-   Automatic Vite client loading in development.
-   Production JavaScript loading through the Vite manifest.
-   Automatic production CSS enqueueing.
-   Configurable source entry, build directory, and development-server
    settings.
-   Configurable source alias.
-   WordPress script dependencies.
-   Optional application data localization with `wp_localize_script()`.

## Requirements

-   PHP 8.0 or newer.
-   WordPress.
-   Composer.
-   Node.js and npm.
-   Vite installed in your theme project.

> This Composer package does not install Vite or Node.js dependencies.
> Install Vite separately in your theme.

## Installation

Install the package in your WordPress project:

``` bash
composer require abdulgidcoder/wp-vite
```

Install Vite in your theme project if it is not already installed:

``` bash
npm install --save-dev vite
```

## Quick Start

### 1. Load Composer autoload and initialize the PHP integration

In your theme's `functions.php`:

``` php
<?php

require_once get_theme_file_path('/vendor/autoload.php');

use AbdulgidCoder\WpVite\WpVite;

WpVite::init();
```

The autoloader path depends on where Composer is run. If your Composer
`vendor` directory is outside the theme, require the autoloader from its
actual location.

The default PHP settings are:

-   Development host: `localhost`
-   Development port: `5173`
-   JavaScript entry: `src/js/app.js`
-   Production build directory: `dist`
-   WordPress script handle: `vite-app`

### 2. Configure Vite

Create `vite.config.js` in your theme root:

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

If your Composer vendor directory is located elsewhere, update the
import path to match your project.

### 3. Add npm scripts

In your theme's `package.json`:

``` json
{
  "scripts": {
    "dev": "vite",
    "build": "vite build"
  },
  "devDependencies": {
    "vite": "^6.0.0"
  }
}
```

Use a Vite version compatible with your Node.js version and project
setup. If Vite is already installed, keep your existing dependency
version.

### 4. Create the entry file

Create the default JavaScript entry:

``` text
src/
└── js/
    └── app.js
```

You can import your styles from the JavaScript entry, for example:

``` js
import '../scss/app.scss';
```

### 5. Run development or production

Start the development server:

``` bash
npm run dev
```

Build production assets:

``` bash
npm run build
```

## PHP Configuration

You can override the PHP defaults:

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

### PHP options

  ---------------------------------------------------------------------------
  Option                  Default                   Description
  ----------------------- ------------------------- -------------------------
  `host`                  `localhost`               Vite development-server
                                                    host.

  `port`                  `5173`                    Vite development-server
                                                    port.

  `priority`              `100`                     Priority used for the
                                                    `wp_enqueue_scripts`
                                                    action.

  `src`                   `src/js/app.js`           JavaScript entry file
                                                    that WordPress loads.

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
                                                    for localized data.

  `localize_filter`       `wp_framework_app_data`   Filter applied to
                                                    localized data.
  ---------------------------------------------------------------------------

### Localize application data

Pass data to the frontend using the `localize` option:

``` php
WpVite::init([
    'localize' => [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'siteUrl' => home_url('/'),
    ],
]);
```

The data is available in JavaScript through `appData` by default:

``` js
console.log(appData.ajaxUrl);
console.log(appData.siteUrl);
```

Customize the object name and filter if needed:

``` php
WpVite::init([
    'localize' => [
        'ajaxUrl' => admin_url('admin-ajax.php'),
    ],
    'localize_name' => 'themeData',
    'localize_filter' => 'my_theme_vite_data',
]);
```

## Vite Plugin Configuration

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
                                                  directory. Maps to
                                                  Vite's `build.outDir`.

  `manifest`              `true`                  Enables Vite manifest
                                                  generation.

  `input`                 Derived from `src`      Custom Rollup input.
                                                  Default entry:
                                                  `src/js/app.js`.

  `cors`                  `true`                  Development-server CORS
                                                  setting.

  `server`                `{}`                    Additional Vite server
                                                  options.

  `build`                 `{}`                    Additional Vite build
                                                  options.
  -----------------------------------------------------------------------

### Custom Vite configuration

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

### Source alias

The plugin uses `@` as the default alias.

``` js
import Header from '@/js/components/Header.js';
```

The alias is resolved differently depending on the Vite command:

-   During development, it resolves from the theme source directory.
-   During production builds, the plugin configures it as a
    root-relative path.

Change the alias name or source directory:

``` js
wpHot({
  alias: '@',
  src: 'src',
});
```

Disable the plugin-provided alias:

``` js
wpHot({
  alias: false,
});
```

### Multiple entry points

By default, the plugin creates this Rollup input:

``` js
{
  app: 'src/js/app.js'
}
```

You can provide multiple entries:

``` js
wpHot({
  src: 'src',
  input: {
    app: 'src/js/app.js',
    admin: 'src/js/admin.js',
  },
});
```

The PHP integration loads one configured entry through its `src` option.
Set PHP `src` to the entry that WordPress should enqueue.

## Development Mode

The PHP integration detects the development server when both conditions
are true:

1.  `WP_DEBUG` is enabled.
2.  A connection to the configured Vite host and port succeeds.

In development mode, the integration:

-   Enqueues the Vite client from `/@vite/client`.
-   Loads the configured JavaScript entry from the Vite server.
-   Adds this message to the browser console:

``` text
⚡WP Vite is Running
```

Make sure the Vite server port in `vite.config.js` matches the PHP
`port` option.

## Production Build

Run:

``` bash
npm run build
```

By default, the Vite plugin writes the build to `dist` and generates a
manifest.

The PHP integration expects the manifest at:

``` text
dist/.vite/manifest.json
```

In production, it:

-   Finds the configured JavaScript entry in the manifest.
-   Enqueues the generated JavaScript file.
-   Enqueues CSS files listed for that entry.
-   Uses the generated JavaScript filename as the script version.

If you customize the output directory in Vite, set the PHP `dist` option
to the same directory.

## Configuration Reference: PHP `src` vs. Vite `src`

These two options have different meanings:

-   **PHP `src`** is the JavaScript entry file WordPress should load,
    such as `src/js/app.js`.
-   **Vite `src`** is the source directory used by the Vite plugin, such
    as `src`.
-   **Vite `input`** is the Rollup entry or entries used for the
    production build.
-   **PHP `dist` and Vite `dist`** must point to the same production
    output directory.

For a custom source directory such as `assets`, keep the settings
aligned:

``` php
WpVite::init([
    'src' => 'assets/js/app.js',
    'dist' => 'dist',
]);
```

``` js
wpHot({
  src: 'assets',
  input: 'assets/js/app.js',
  dist: 'dist',
});
```

## Suggested Theme Structure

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

Your actual structure may differ depending on where Composer is
installed and how your theme is organized.

## Vite Native Config Loader Note

The package's current Vite plugin entry file uses ESM syntax in
`vite/wp-hot.js`. If Vite reports that the file is being loaded as
CommonJS while using `configLoader: 'native'`, rename the plugin file to
`wp-hot.mjs` in the package and update the import path accordingly:

``` js
import wpHot from './vendor/abdulgidcoder/wp-vite/vite/wp-hot.mjs';
```

The published package file must also be renamed and released for this
import to work. Do not change only the README import while the package
still contains `wp-hot.js`.

## License

This package is licensed under the [MIT License](LICENSE).
