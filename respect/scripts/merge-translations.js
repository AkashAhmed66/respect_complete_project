#!/usr/bin/env node
/**
 * Merge pending translation files into src/i18n/locales/*.json.
 *
 * Each file in src/i18n/pending/*.json has the shape:
 *   { "someKey": { "en": "...", "bn": "...", "hi": "...", "ur": "...", "zh": "...", "si": "...", "vi": "...", "km": "...", "my": "..." } }
 *
 * The language-first shape { "en": { "key": "..." }, "bn": { ... } } is accepted too and normalised.
 * Every key must have all nine languages. Merged files are deleted from `pending/`.
 */
const fs = require('fs');
const path = require('path');

const ROOT = path.join(__dirname, '..', 'src', 'i18n');
const LOCALES = path.join(ROOT, 'locales');
const PENDING = path.join(ROOT, 'pending');
const CODES = ['en', 'bn', 'hi', 'ur', 'zh', 'si', 'vi', 'km', 'my'];

/** Accept { lang: { key: text } } as well as { key: { lang: text } }. */
function normalise(pending) {
  const topKeys = Object.keys(pending);
  const languageFirst = topKeys.length > 0 && topKeys.every(key => CODES.includes(key));
  if (!languageFirst) {
    return pending;
  }
  const byKey = {};
  for (const code of topKeys) {
    for (const [key, text] of Object.entries(pending[code])) {
      (byKey[key] ||= {})[code] = text;
    }
  }
  return byKey;
}

const files = fs.existsSync(PENDING) ? fs.readdirSync(PENDING).filter(f => f.endsWith('.json')) : [];
if (files.length === 0) {
  console.log('Nothing to merge.');
  process.exit(0);
}

const locales = Object.fromEntries(
  CODES.map(code => [code, JSON.parse(fs.readFileSync(path.join(LOCALES, `${code}.json`), 'utf8'))]),
);

let added = 0;
const problems = [];
for (const file of files) {
  const pending = normalise(JSON.parse(fs.readFileSync(path.join(PENDING, file), 'utf8')));
  for (const [key, translations] of Object.entries(pending)) {
    const missing = CODES.filter(code => !translations[code]);
    if (missing.length) {
      problems.push(`${file}: "${key}" is missing ${missing.join(', ')}`);
      continue;
    }
    for (const code of CODES) {
      locales[code][key] = translations[code];
    }
    added++;
  }
}

if (problems.length) {
  console.error(problems.join('\n'));
  process.exit(1);
}

for (const code of CODES) {
  fs.writeFileSync(path.join(LOCALES, `${code}.json`), JSON.stringify(locales[code], null, 2) + '\n');
}
files.forEach(f => fs.unlinkSync(path.join(PENDING, f)));
console.log(`Merged ${added} keys from ${files.length} file(s).`);
