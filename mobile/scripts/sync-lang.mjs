// Copies the UI text from the website (../lang/*.json, Amharic first) into the app,
// so both speak with the same words. Run by `npm start` and `npm run lang`; the
// copies are committed, so a build never depends on the website folder.
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const from = path.resolve(here, '../../lang');
const to = path.resolve(here, '../src/i18n/lang');

if (!fs.existsSync(from)) {
  console.log('sync-lang: ../lang not found, keeping the committed copies');
  process.exit(0);
}
fs.mkdirSync(to, { recursive: true });
for (const file of fs.readdirSync(from).filter((f) => f.endsWith('.json'))) {
  const lines = JSON.parse(fs.readFileSync(path.join(from, file), 'utf8'));
  fs.writeFileSync(path.join(to, file), JSON.stringify(lines, null, 4) + '\n');
  console.log(`sync-lang: ${file} (${Object.keys(lines).length} lines)`);
}
