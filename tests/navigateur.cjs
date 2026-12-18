// B4 · P1 · Lanceur des tests navigateur.
// Usage : node tests/navigateur.cjs [origine] --clavier | --accessibilite
// Le site doit déjà tourner (par ex. php -S 127.0.0.1:8000 -t public).
const { chromium } = require('playwright');
const { join } = require('node:path');

const options = process.argv.slice(2);
const origine = (options.find(o => o.startsWith('http')) || process.env.SAFARI_ORIGINE || 'http://127.0.0.1:8000').replace(/\/$/, '');
const compte = { email: process.env.SAFARI_ADMIN_EMAIL, mot_de_passe: process.env.SAFARI_ADMIN_MOT_DE_PASSE };

(async () => {
    const navigateur = await chromium.launch();
    try {
        if (options.includes('--clavier')) {
            const contexte = await navigateur.newContext({ viewport: { width: 1440, height: 960 }, locale: 'fr-FR' });
            await require('./clavier.cjs')(await contexte.newPage(), origine, compte);
            await contexte.close();
        }
        if (options.includes('--accessibilite')) {
            await require('./accessibilite.cjs')(navigateur, origine, compte, join(__dirname, '..', 'docs'));
        }
        if (!options.includes('--clavier') && !options.includes('--accessibilite')) {
            console.log('Préciser --clavier ou --accessibilite');
            process.exitCode = 2;
        }
    } catch (erreur) {
        console.error('ÉCHEC :', erreur.message);
        process.exitCode = 1;
    } finally {
        await navigateur.close();
    }
})();
