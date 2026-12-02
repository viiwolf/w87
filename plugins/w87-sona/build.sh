#!/bin/sh
# Minify assets. Run from the plugin folder: sh build.sh
set -e
npx --yes esbuild@0.28.2 assets/js/sona.js --minify --legal-comments=inline --target=es2017 --outfile=assets/js/sona.min.js
npx --yes esbuild@0.28.2 assets/css/sona.css --minify --legal-comments=inline --outfile=assets/css/sona.min.css
npx --yes esbuild@0.28.2 assets/admin/admin.js --minify --target=es2017 --outfile=assets/admin/admin.min.js
npx --yes esbuild@0.28.2 assets/admin/admin.css --minify --outfile=assets/admin/admin.min.css
