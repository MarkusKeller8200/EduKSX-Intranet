// Barrierefreiheit: axe-core prüft alle Seiten der Sitemap einer laufenden Test-Installation, hell und dunkel.
// «serious» und «critical» lassen die Prüfung scheitern, «moderate» und «minor» sind Warnungen.
//   node scripts/barrierefreiheit.mjs <adresse> <e-mail> <passwort>
// Das Konto ist neu angelegt (intranet:konto-anlegen); das Script richtet den zweiten Faktor selbst ein.
// playwright und @axe-core/playwright sind keine Abhängigkeiten des Projekts (npm install --no-save).
import { createHmac } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');
const { AxeBuilder } = require('@axe-core/playwright');

const [base, email, password] = process.argv.slice(2);
const pages = JSON.parse(
    readFileSync(new URL('../resources/js/lib/pages.json', import.meta.url)),
).filter(
    (page) =>
        ![
            'login',
            'login-code',
            'two-factor',
            'recovery',
            // Dateien statt Seiten
            'openapi',
            'document-file',
            'contacts-export',
            'admin-archive-file',
        ].includes(page.id),
);

/** Einmalcode nach RFC 6238 */
function totp(secret) {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    const bits = [...secret.replace(/\s/g, '')]
        .map((char) => alphabet.indexOf(char).toString(2).padStart(5, '0'))
        .join('');
    const key = Buffer.from(bits.match(/.{8}/g).map((b) => parseInt(b, 2)));
    const time = Buffer.alloc(8);
    time.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000)));
    const hash = createHmac('sha1', key).update(time).digest();
    const code = hash.readUInt32BE(hash[19] & 15) & 0x7fffffff;

    return String(code % 1e6).padStart(6, '0');
}

const browser = await chromium.launch();
const context = await browser.newContext({
    locale: 'de-CH',
    viewport: { width: 1360, height: 900 },
    reducedMotion: 'reduce',
});
const page = await context.newPage();
const findings = new Map();
let failed = 0;

async function check(name, scheme) {
    const result = await new AxeBuilder({ page })
        // Schriftzüge der Marke: Logos sind nach WCAG 1.4.3 vom Kontrast ausgenommen
        .exclude('[aria-label^="EduKSX"]')
        .exclude('[data-tone]')
        // Eingebettete Fachanwendung: fremde Seite, hier nicht zu beheben
        .exclude('iframe[sandbox]')
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        .analyze();
    for (const v of result.violations) {
        // Bekannter Befund im Kalender von @eduksx/ui, dort Issue 273: Name ohne den sichtbaren Text in gleicher Folge
        if (v.id === 'label-content-name-mismatch') {
            v.nodes = v.nodes.filter(
                (n) => !n.html.includes('data-slot="calendar-event"'),
            );
            if (v.nodes.length === 0) {
                continue;
            }
        }
        const hard = ['serious', 'critical'].includes(v.impact);
        failed += hard ? 1 : 0;
        const key = `${hard ? 'error' : 'warning'} ${v.id}: ${v.help}`;
        const place = `${name} (${scheme}): ${v.nodes.length} × ${v.nodes[0].target.join(' ')}`;
        findings.set(key, [...(findings.get(key) ?? []), place]);
    }
}

await page.goto(`${base}/anmelden`);
await check('Anmelden', 'hell');
await page.fill('input[type=email]', email);
await page.fill('input[type=password]', password);
await page.click('button[type=submit]');
await page.waitForURL('**/zwei-faktor');
await check('Zweiter Faktor', 'hell');
const secret = await page.locator('input[readonly]').first().inputValue();
await page.fill('input[autocomplete=one-time-code]', totp(secret));
await page.click('button[type=submit]');
await page.waitForURL('**/wiederherstellungscodes');
await check('Wiederherstellungscodes', 'hell');
await page.goto(`${base}/`);
await page.waitForURL('**/passwort');
await check('Eigenes Passwort', 'hell');
const own = page.locator('input[type=password]');
await own.nth(0).fill(password);
await own.nth(1).fill(`${password}-eigenes`);
await own.nth(2).fill(`${password}-eigenes`);
await page.click('button[type=submit]');
await page.waitForURL(`${base}/`);

// Seiten mit Platzhalter: den ersten passenden Link der Übersicht nehmen
const details = {
    '/mitteilungen/{announcement}': ['/mitteilungen', 'mitteilungen'],
    '/umfragen/{poll}': ['/umfragen', 'umfragen'],
    '/handbuch/{page}': ['/handbuch', 'handbuch'],
    '/anwendungen/{app}': ['/anwendungen', 'anwendungen'],
};
const found = {};
for (const [path, [list, area]] of Object.entries(details)) {
    await page.goto(base + list);
    await page.locator('h1').first().waitFor();
    found[path] = await page
        .locator(`main a[href^="/${area}/"]`)
        .first()
        .getAttribute('href');
}
found['/handbuch/{page}/fassungen/{number}'] =
    `${found['/handbuch/{page}']}/fassungen/1`;

for (const scheme of ['light', 'dark']) {
    await page.emulateMedia({ colorScheme: scheme });
    for (const { path, label } of pages) {
        const url = found[path] ?? path;
        await page.goto(base + url);
        await page.locator('h1').first().waitFor();
        await check(label ?? url, scheme === 'light' ? 'hell' : 'dunkel');
    }
}
await browser.close();

for (const [text, places] of findings) {
    console.log(`::${text.replace(' ', ' title=axe::')}`);
    for (const place of places.slice(0, 8)) {
        console.log(`    ${place}`);
    }
}
console.log(
    `${pages.length} Seiten hell und dunkel geprüft, ${failed} Befunde`,
);
process.exit(failed > 0 ? 1 : 0);
