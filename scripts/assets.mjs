import { copyFile, mkdir } from 'node:fs/promises';

await mkdir(new URL('../public/lib/', import.meta.url), { recursive: true });
for (const [source, target] of [
  ['bootstrap/dist/css/bootstrap.min.css', 'bootstrap.min.css'],
  ['chart.js/dist/chart.umd.min.js', 'chart.umd.min.js'],
]) {
  await copyFile(new URL('../node_modules/' + source, import.meta.url),
    new URL('../public/lib/' + target, import.meta.url));
}
