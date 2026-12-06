const config = require('flarum-webpack-config');

const base = config();

// Two deviations every Link Robins extension needs:
// 1. `mithril` externalized to the global `m` — flarum-webpack-config does not
//    do it, and a bundled second Mithril never repaints Flarum's root.
// 2. No code-splitting — Flarum publishes only the named entry bundles, so any
//    extra chunk 404s at runtime.
module.exports = {
  ...base,
  externals: [...(Array.isArray(base.externals) ? base.externals : [base.externals]), { mithril: 'm' }],
  optimization: {
    ...(base.optimization || {}),
    splitChunks: false,
    runtimeChunk: false,
  },
};
