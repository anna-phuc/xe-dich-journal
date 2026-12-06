// Minify the child theme stylesheets (T13): assets/css/<name>.css -> assets/css/<name>.min.css.
// No dependencies (Node 18+). Run from the project root after editing a stylesheet:
//   node sites/xe-dich-journal/tools/minify-css.mjs
// The theme loads <name>.min.css only when it is newer than <name>.css and SCRIPT_DEBUG is off
// (inc/setup.php), so a stale minified file is never served.
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const dir = path.join(here, '..', 'wp-content', 'themes', 'xdj-child', 'assets', 'css');

// Conservative: drop comments, collapse whitespace (strings kept as they are), trim around { } ; , and drop the last ; of a block.
// Spaces around : + - > ~ / are kept (selectors such as `.a :focus` and calc() depend on them).
function minify(css) {
  const strings = [];
  // Comments first (an apostrophe in a comment must not start a "string"), then protect strings.
  let out = css
    .replace(/\/\*[\s\S]*?\*\//g, '')
    .replace(/"(?:[^"\\\n]|\\.)*"|'(?:[^'\\\n]|\\.)*'/g, (m) => `\u0000${strings.push(m) - 1}\u0000`);
  out = out
    .replace(/\s+/g, ' ')
    .replace(/\s*([{};,])\s*/g, '$1')
    .replace(/;}/g, '}')
    .trim();
  return out.replace(/\u0000(\d+)\u0000/g, (_, i) => strings[Number(i)]) + '\n';
}

for (const name of ['main', 'forms']) {
  const src = path.join(dir, `${name}.css`);
  const dest = path.join(dir, `${name}.min.css`);
  const css = fs.readFileSync(src, 'utf8');
  const min = minify(css);
  fs.writeFileSync(dest, min);
  console.log(`${name}.css ${css.length} B -> ${name}.min.css ${min.length} B`);
}
