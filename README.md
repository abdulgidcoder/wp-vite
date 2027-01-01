# WP Vite

![WP Vite — WordPress and Vite integration](assets/wp-vite.png)

A lightweight integration between **WordPress** and **Vite** for modern WordPress theme development.

WP Vite combines a PHP asset loader with a Vite plugin to connect your theme to the Vite development server and load optimized production assets.

## Features

- Vite development-server integration.
- Automatic Vite client loading in development.
- Production JavaScript loading through the Vite manifest.
- Automatic production CSS enqueueing.
- Configurable source entry, build directory, and server settings.
- Configurable source alias.
- WordPress script dependencies and localized application data.

## Requirements

- PHP 8.0+
- WordPress
- Composer
- Node.js and npm
- Vite installed in your theme project

> WP Vite does not install Node.js or Vite. Install Vite separately in your theme.

## Installation

Install the Composer package:

```bash
composer require abdulgidcoder/wp-vite
```

Install Vite in your theme if it is not already installed:

```bash
npm install --save-dev vite
```

## Quick Start

### 1. Initialize WP Vite

In your theme's `functions.php`:

```php
<?php

require_once get_theme_file_path('/vendor/autoload.php');

use AbdulgidCoder\WpVite\WpVite;

WpVite::init();
```

If Composer's `vendor` directory is outside your theme, load `autoload.php` from its actual location.

### 2. Configure Vite

Create `vite.config.js` in your theme root:

```js
import { defineConfig } from 'vite';
import wpHot from './vendor/abdulgidcoder/wp-vite/vite/wp-hot.mjs';

export default defineConfig({
  plugins: [wpHot()],
  server: {
    port: 5173,
    strictPort: true,
  },
});
```

Adjust the import path if your Composer `vendor` directory is located elsewhere.

### 3. Create the entry file

The default JavaScript entry is:

```text
src/js/app.js
```

You can import your styles from this file:

```js
import '../scss/app.scss';
```

### 4. Run Vite

Start the development server:

```bash
npm run dev
```

Build production assets:

```bash
npm run build
```

## PHP Configuration

All PHP options are optional:

```php
WpVite::init([
    'host' => 'localhost',
    'port' => 5173,
    'priority' => 100,
    'src' => 'src/js/app.js',
    'dist' => 'dist',
    'handle' => 'vite-app',
    'deps' => [],
    'localize' => [],
]);
```

| Option | Default | Description |
| --- | --- | --- |
| `host` | `localhost` | Vite development-server host. |
| `port` | `5173` | Vite development-server port. |
| `priority` | `100` | Priority of the `wp_enqueue_scripts` action. |
| `src` | `src/js/app.js` | JavaScript entry file WordPress loads. |
| `dist` | `dist` | Production build directory, relative to the theme. |
| `handle` | `vite-app` | WordPress script handle. |
| `deps` | `[]` | WordPress script dependencies. |
| `localize` | `[]` | Data passed to `wp_localize_script()`. |
| `localize_name` | `appData` | JavaScript object name for localized data. |
| `localize_filter` | `wp_framework_app_data` | Filter applied to localized data. |

### Localized application data

```php
WpVite::init([
    'localize' => [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'siteUrl' => home_url('/'),
    ],
]);
```

The data is available in JavaScript through `appData` by default:

```js
console.log(appData.ajaxUrl);
```

## Vite Plugin Configuration

The `wpHot()` plugin accepts these options:

| Option | Default | Description |
| --- | --- | --- |
| `alias` | `@` | Source alias. Set to `false` to disable it. |
| `src` | `src` | Source directory used by the alias and default entry. |
| `base` | `./` | Vite public base path. |
| `dist` | `dist` | Build output directory; maps to Vite's `build.outDir`. |
| `manifest` | `true` | Enables Vite manifest generation. |
| `input` | Derived from `src` | Rollup input; defaults to `src/js/app.js`. |
| `cors` | `true` | Development-server CORS setting. |
| `server` | `{}` | Additional Vite server options. |
| `build` | `{}` | Additional Vite build options. |

### Custom configuration

```js
import { defineConfig } from 'vite';
import wpHot from './vendor/abdulgidcoder/wp-vite/vite/wp-hot.mjs';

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

The PHP `src` option is the entry file WordPress loads. The Vite `src` option is the source directory. Keep the Vite `input` and PHP `src` values aligned.

### Source alias

The plugin uses `@` as the default alias:

```js
import Header from '@/js/components/Header.js';
```

You can change the alias or source directory:

```js
wpHot({
  alias: '@',
  src: 'src',
});
```

Disable the plugin alias with:

```js
wpHot({
  alias: false,
});
```

## Development and Production

The PHP integration uses development mode only when:

1. `WP_DEBUG` is enabled.
2. The configured Vite host and port are reachable.

In development, WP Vite loads `/@vite/client` and the configured JavaScript entry from the Vite server.

In production, WP Vite reads:

```text
dist/.vite/manifest.json
```

It uses the manifest to enqueue the generated JavaScript file and the CSS files associated with the configured entry.

If you change the Vite build output directory, set the PHP `dist` option to the same directory.

## Theme Structure

A basic theme structure:

```text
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
    └── autoload.php
```

Your actual structure may differ depending on where Composer is installed.

## License

MIT. See the [LICENSE](LICENSE) file.
