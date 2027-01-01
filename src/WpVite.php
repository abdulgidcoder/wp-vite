<?php

namespace AbdulgidCoder\WpVite;

final class WpVite
{
    private string $host = 'localhost';
    private int $port = 5173;
    private int $priority = 100;

    private string $src = 'src/js/app.js';
    private string $dist = 'dist';
    private string $handle = 'vite-app';

    private array $deps = [];
    private array $localize = [];

    private string $localizeName = 'appData';
    private string $localizeFilter = 'wp_framework_app_data';

    private string $distPath = '';
    private string $distUri = '';

    private function __construct(array $config = [])
    {
        $this->host = $config['host'] ?? $this->host;
        $this->port = (int) ($config['port'] ?? $this->port);
        $this->priority = (int) ($config['priority'] ?? $this->priority);

        $this->src = $config['src'] ?? $this->src;
        $this->dist = trim($config['dist'] ?? $this->dist, '/\\');
        $this->handle = $config['handle'] ?? $this->handle;

        $this->deps = $config['deps'] ?? $this->deps;
        $this->localize = $config['localize'] ?? $this->localize;

        $this->localizeName = $config['localize_name'] ?? $this->localizeName;

        $this->localizeFilter = $config['localize_filter'] ?? $this->localizeFilter;

        $this->distPath = get_theme_file_path($this->dist);
        $this->distUri = rtrim(get_theme_file_uri($this->dist), '/');
    }

    /**
     * Initialize Vite.
     */
    public static function init(array $config = []): void
    {
        $instance = new self($config);  
        add_action(
            'wp_enqueue_scripts',
            [$instance, 'enqueue'],
            $instance->priority
        );

        add_filter(
            'script_loader_tag',
            [$instance, 'setModuleType'],
            10,
            2
        );
    }

    /**
     * Enqueue Vite assets.
     */
    public function enqueue(): void
    {
        $dev = $this->isDev();

        if ($dev) {
            $this->enqueueViteClient();

            wp_add_inline_script(
                'vite-client',
                'console.log("⚡WP Vite is Running");',
                'after'
            );
        }

        $src = $this->jsUri($this->src, $dev);

        if (!$src) {
            return;
        }

        $version = $this->version($this->src);

        wp_enqueue_script(
            $this->handle,
            $src,
            $this->deps,
            $version,
            true
        );

        // Enqueue CSS in production.
        if (!$dev) {
            foreach ($this->cssUris($this->src) as $index => $uri) {
                $cssHandle = $index === 0
                    ? "{$this->handle}-style"
                    : "{$this->handle}-style-{$index}";

                wp_enqueue_style(
                    $cssHandle,
                    $uri,
                    [],
                    $version
                );
            }
        }

        // Localize application data.
        if (!empty($this->localize)) {
            wp_localize_script(
                $this->handle,
                $this->localizeName,
                apply_filters(
                    $this->localizeFilter,
                    $this->localize
                )
            );
        }
    }

    /**
     * Enqueue Vite development client.
     */
    private function enqueueViteClient(): void
    {
        wp_enqueue_script(
            'vite-client',
            $this->viteServer() . '/@vite/client',
            [],
            null,
            false
        );
    }

    /**
     * Add type="module" to Vite scripts.
     */
    public function setModuleType(string $tag, string $handle): string
    {
        if (!in_array($handle, ['vite-client', $this->handle], true)) {
            return $tag;
        }

        if (str_contains($tag, 'type="module"')) {
            return $tag;
        }

        return str_replace(
            '<script ',
            '<script type="module" ',
            $tag
        );
    }

    /**
     * Get Vite development server URL.
     */
    public function viteServer(): string
    {
        return sprintf(
            'http://%s:%d',
            $this->host,
            $this->port
        );
    }

    /**
     * Check if Vite development server is active.
     */
    public function isDev(): bool
    {
        static $active = [];

        $key = $this->host . ':' . $this->port;

        if (isset($active[$key])) {
            return $active[$key];
        }

        if (!defined('WP_DEBUG') || !WP_DEBUG) {
            return $active[$key] = false;
        }

        $connection = @fsockopen(
            $this->host,
            $this->port,
            $errno,
            $errstr,
            0.2
        );

        $active[$key] = $connection !== false;

        if ($connection) {
            fclose($connection);
        }

        return $active[$key];
    }

    /**
     * Read Vite manifest.
     */
    public function manifest(): ?array
    {
        static $cache = [];

        $path = $this->distPath . '/.vite/manifest.json';

        if (array_key_exists($path, $cache)) {
            return $cache[$path];
        }

        if (!$this->distPath || !is_readable($path)) {
            return $cache[$path] = null;
        }

        $content = file_get_contents($path);

        if ($content === false) {
            return $cache[$path] = null;
        }

        $manifest = json_decode($content, true);

        return $cache[$path] = is_array($manifest)
            ? $manifest
            : null;
    }

    /**
     * Get JavaScript entry URI.
     */
    public function jsUri(string $entry, ?bool $dev = null): string
    {
        $dev ??= $this->isDev();

        $key = ltrim($entry, '/');

        if ($dev) {
            return $this->viteServer() . '/' . $key;
        }

        $manifest = $this->manifest();

        if (empty($manifest[$key]['file']) || !$this->distUri) {
            return '';
        }

        return $this->distUri . '/' . $manifest[$key]['file'];
    }

    /**
     * Get CSS files associated with an entry.
     */
    public function cssUris(string $entry): array
    {
        $manifest = $this->manifest();
        $key = ltrim($entry, '/');

        if (
            empty($manifest[$key]['css']) ||
            !$this->distUri
        ) {
            return [];
        }

        return array_map(
            fn($file) => $this->distUri . '/' . $file,
            $manifest[$key]['css']
        );
    }

    /**
     * Get asset version.
     */
    public function version(string $src): string
    {
        $manifest = $this->manifest();
        $key = ltrim($src, '/');

        if (empty($manifest[$key]['file'])) {
            return '1.0.0';
        }

        return basename($manifest[$key]['file']);
    }
}
