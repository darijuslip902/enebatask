// Production build with esbuild (bundles TypeScript + React + CSS into hashed files).
//   node build.mjs                      -> dist/
//   node build.mjs --outdir=../backend/public --watch   -> local development
import * as esbuild from 'esbuild';
import fs from 'node:fs';
import path from 'node:path';

const args = Object.fromEntries(process.argv.slice(2).map((a) => a.replace(/^--/, '').split('=')));
const outdir = path.resolve(args.outdir ?? 'dist');
const watch = 'watch' in args;

/** After every build, write index.html that points at the freshly hashed JS/CSS files. */
const htmlPlugin = {
  name: 'html',
  setup(build) {
    build.onEnd((result) => {
      if (result.errors.length) return;
      const outputs = Object.keys(result.metafile.outputs).map((file) => '/' + path.relative(outdir, file));
      const js = outputs.find((f) => f.endsWith('.js'));
      const css = outputs.find((f) => f.endsWith('.css'));
      const html = fs.readFileSync('index.html', 'utf8')
        .replace('<!-- CSS -->', css ? `<link rel="stylesheet" href="${css}">` : '')
        .replace('<!-- JS -->', `<script type="module" src="${js}"></script>`);
      fs.writeFileSync(path.join(outdir, 'index.html'), html);
      fs.copyFileSync('public/favicon.svg', path.join(outdir, 'favicon.svg'));
      console.log(`[build] ${new Date().toLocaleTimeString()} -> ${outdir}`);
    });
  },
};

fs.rmSync(path.join(outdir, 'assets'), { recursive: true, force: true });
fs.mkdirSync(path.join(outdir, 'assets'), { recursive: true });

const ctx = await esbuild.context({
  entryPoints: ['src/main.tsx'],
  bundle: true,
  outdir: path.join(outdir, 'assets'),
  entryNames: '[name]-[hash]',
  format: 'esm',
  target: 'es2020',
  jsx: 'automatic',
  minify: !watch,
  sourcemap: watch,
  metafile: true,
  // Optional: API on another domain (split deploy). Empty = same domain as the site.
  define: {
    __API_BASE__: JSON.stringify(process.env.API_BASE_URL ?? ''),
    'process.env.NODE_ENV': JSON.stringify(watch ? 'development' : 'production'),
  },
  plugins: [htmlPlugin],
  logLevel: 'warning',
});

if (watch) {
  await ctx.watch();
  console.log('[build] watching for changes...');
} else {
  await ctx.rebuild();
  await ctx.dispose();
}
