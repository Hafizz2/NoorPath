// Lists app text (t('…') in app/ and src/) that lang/am.json doesn't translate yet.
// Run: node scripts/missing-lang.mjs   (exits 1 when something is missing)
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const am = JSON.parse(fs.readFileSync(path.join(root, 'src/i18n/lang/am.json'), 'utf8'));
const keys = new Set();

function walk(dir) {
  for (const name of fs.readdirSync(dir)) {
    const file = path.join(dir, name);
    if (fs.statSync(file).isDirectory()) walk(file);
    else if (/\.tsx?$/.test(name)) {
      const source = fs.readFileSync(file, 'utf8');
      for (const match of source.matchAll(/\b(?:t|tr)\(\s*'((?:[^'\\]|\\.)*)'/g)) keys.add(match[1].replace(/\\'/g, "'"));
    }
  }
}
walk(path.join(root, 'app'));
walk(path.join(root, 'src'));

const missing = [...keys].filter((key) => !(key in am)).sort();
console.log(JSON.stringify(missing, null, 1));
console.error(`${missing.length} missing of ${keys.size}`);
process.exit(missing.length ? 1 : 0);
