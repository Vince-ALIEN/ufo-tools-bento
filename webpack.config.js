const defaultConfig = require("@wordpress/scripts/config/webpack.config");
const TerserPlugin = require("terser-webpack-plugin");

const defaultEntryPoints = defaultConfig.entry();

module.exports = {
  ...defaultConfig,
  entry: {
    ...defaultEntryPoints,
    // Panneau « Vidéo au survol » (includes/class-ufo-tools-bento-hover-video.php)
    "hover-video/index": "./src/hover-video/index.js",
  },
  optimization: {
    ...defaultConfig.optimization,
    minimizer: [
      new TerserPlugin({
        terserOptions: {
          compress: {
            drop_console: true,
            drop_debugger: true,
            pure_funcs: ['console.info', 'console.debug', 'console.warn'],
          },
          mangle: {
            reserved: ['wp', 'jQuery', '$', 'React', 'ReactDOM'],
          },
          format: {
            comments: false,
          },
        },
        extractComments: false,
        parallel: true,
      }),
    ],
  },
};
