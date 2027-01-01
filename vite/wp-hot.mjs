import { dirname, isAbsolute, relative, resolve, sep } from "node:path";

/**
 * WordPress Vite Plugin
 *
 * Provides:
 * - WordPress-friendly Vite defaults.
 * - Environment-based source aliases.
 * - Configurable build and server options.
 *
 * @param {object} options
 * @param {string|false} [options.alias='@']
 * @param {string} [options.src='src']
 * @param {string} [options.base='./']
 * @param {string} [options.dist='dist']
 * @param {boolean|string} [options.manifest=true]
 * @param {object|string|array} [options.input]
 * @param {boolean} [options.cors=true]
 * @param {object} [options.server={}]
 * @param {object} [options.build={}]
 *
 * @returns {import('vite').Plugin}
 */
export default function wpHot({
  // src
  alias = "@",
  src = "src",

  // Vite defaults
  base = "./",
  dist = "dist",
  manifest = true,
  input,
  cors = true,

  // Custom configuration
  server = {},
  build = {},
} = {}) {
  let themeRoot;

  /**
   * Resolve WordPress theme root.
   */
  const resolveThemeRoot = (config) => {
    const configFile = config.configFile;

    if (configFile && configFile !== false) {
      return dirname(resolve(configFile));
    }

    return resolve(config.root ?? process.cwd());
  };

  /**
   * Resolve src alias based on environment.
   *
   * Development:
   * wp-content/themes/theme-name/src
   *
   * Production:
   * /src
   */
  const resolveSource = (isDevelopment) => {
    if (isAbsolute(src)) {
      return src;
    }

    if (!isDevelopment) {
      return `/${src.replace(/^[/\\]+/, "").replace(/\\/g, "/")}`;
    }

    const pathParts = themeRoot.split(sep);

    const wpContentIndex = pathParts.findIndex(
      (part) => part.toLowerCase() === "wp-content",
    );

    const themePath =
      wpContentIndex >= 0
        ? pathParts.slice(wpContentIndex).join(sep)
        : relative(process.cwd(), themeRoot);

    return resolve(themePath, src);
  };

  /**
   * Merge aliases without overriding user configuration.
   */
  const mergeAlias = (configuredAlias, aliasName, replacement) => {
    if (Array.isArray(configuredAlias)) {
      const exists = configuredAlias.some((item) =>
        typeof item === "object" ? item.find === aliasName : item === aliasName,
      );

      return exists
        ? configuredAlias
        : [
            ...configuredAlias,
            {
              find: aliasName,
              replacement,
            },
          ];
    }

    return {
      [aliasName]: replacement,
      ...(configuredAlias ?? {}),
    };
  };

  /**
   * Resolve default entry point.
   */
  const resolveInput = () => {
    if (input !== undefined) {
      return input;
    }

    return {
      app: `${src.replace(/[/\\]+$/, "")}/js/app.js`,
    };
  };

  /**
   * Merge default and custom input entries.
   */
  const mergeInput = (defaultInput, customInput) => {
    if (customInput === undefined || customInput === null) {
      return defaultInput;
    }

    if (
      typeof defaultInput === "object" &&
      !Array.isArray(defaultInput) &&
      typeof customInput === "object" &&
      !Array.isArray(customInput)
    ) {
      return {
        ...defaultInput,
        ...customInput,
      };
    }

    return customInput;
  };

  return {
    name: "wp-hot",

    /**
     * Apply WordPress Vite defaults.
     */
    config(userConfig, configEnv) {
      themeRoot = resolveThemeRoot(userConfig);
 
      const isDevelopment = configEnv.command === "serve";

      const configuredAlias = userConfig.resolve?.alias;

      const resolvedAlias =
        alias === false
          ? configuredAlias
          : mergeAlias(configuredAlias, alias, resolveSource(isDevelopment));

      const defaultInput = resolveInput();

      const userBuild = userConfig.build ?? {};
      const userRollupOptions = userBuild.rollupOptions ?? {};

      const pluginRollupOptions = build.rollupOptions ?? {};

      return {
        base: userConfig.base ?? base,

        ...(resolvedAlias
          ? {
              resolve: {
                ...userConfig.resolve,
                alias: resolvedAlias,
              },
            }
          : {}),

        server: {
          cors,
          ...server,
          ...userConfig.server,
        },

        build: {
          ...build,
          ...userBuild,

          manifest: userBuild.manifest ?? build.manifest ?? manifest,

          outDir: userBuild.outDir ?? build.outDir ?? dist,

          rollupOptions: {
            ...pluginRollupOptions,
            ...userRollupOptions,

            input: mergeInput(
              mergeInput(defaultInput, pluginRollupOptions.input),
              userRollupOptions.input,
            ),
          },
        },
      };
    },
  };
}
