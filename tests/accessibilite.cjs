// B4 · P1 · Fichier tests/accessibilite.cjs
// Ce contrôle automatique complète les essais au clavier et la relecture visuelle.
// Il ne vaut pas certification d'accessibilité.
const { AxeBuilder } = require('@axe-core/playwright');
const { writeFileSync } = require('node:fs');
const { join } = require('node:path');
const verifier = require('node:assert/strict');

module.exports = async function accessibilite(navigateur, origine, compte, sortie) {
    // Axe doit pouvoir injecter sa sonde. Cette option ne modifie pas les en-têtes du site.
    const contexte = await navigateur.newContext({ bypassCSP: true, reducedMotion: 'reduce', locale: 'fr-FR' });
    const page = await contexte.newPage();
    page.setDefaultTimeout(7500);
    const bilan = [];
    const clic = selecteur => page.locator(selecteur).first().click();

    async function examiner(nom, selecteur, formats = [[1440, 960], [390, 844]]) {
        await page.waitForSelector(selecteur + ':visible');
        for (const [width, height] of formats) {
            await page.setViewportSize({ width, height });
            await page.evaluate(() => document.fonts.ready);
            await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
            const controle = await new AxeBuilder({ page })
                .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
            bilan.push({
                nom, width, height, version: controle.testEngine.version,
                reglesValidees: controle.passes.length,
                aVerifier: controle.incomplete.map(regle => regle.id),
                controlesManuels: controle.incomplete.map(regle => ({
                    id: regle.id, cibles: regle.nodes.map(noeud => noeud.target),
                })),
                erreurs: controle.violations.map(regle => ({
                    id: regle.id, impact: regle.impact, cibles: regle.nodes.map(noeud => noeud.target),
                })),
            });
        }
        await page.setViewportSize({ width: 1440, height: 960 });
    }

    try {
        await page.goto(origine + '/');
        await examiner('Accueil', '#accueil');
        await clic('a[data-mode="Noir"]');
        await examiner('Consentement', '#consentement');
        await clic('#accepter-cookies');
        await examiner('Compagnons', '#selection');
        await clic('.carte-compagnon');
        await clic('#confirmer-compagnon');
        await examiner('Carte', '#repere-1');
        await clic('#repere-1');
        await examiner('Lieu', '#rencontre');
        await clic('#rencontre');
        await examiner('Fiche', '#fiche');
        await clic('.ajouter');
        await page.waitForSelector('.ajouter.valide');
        await examiner('Fiche découverte', '#fiche', [[1440, 960]]);
        await clic('#fermer-fiche');
        await clic('#ouvrir-pokedex');
        await examiner('Collection', '#collection li > button');
        await clic('#filtrer');
        await examiner('Filtre', '#liste-types');
        await clic('#replier');
        await clic('#moment');
        // Dans un lieu, la carte reste masquée : on attend seulement la classe nuit.
        await page.waitForSelector('#carte.nuit', { state: 'attached' });
        await clic('#deplier');
        await examiner('Description', '#description');
        await clic('#mes-notes');
        await examiner('Journal', '#journal');
        await page.keyboard.press('Escape');
        await clic('#signaler');
        await examiner('Signalement', '#signalement');
        await page.fill('#probleme', 'Signalement de recette accessibilité');
        await clic('#signalement .envoyer');
        await examiner('Confirmation', '#confirmation');

        // Le back-office n'est examiné que si sa page de connexion et un compte de test existent.
        const connexion = await page.request.get(origine + '/admin/connexion.php');
        if (connexion.ok() && compte.email && compte.mot_de_passe) {
            await page.goto(origine + '/admin/connexion.php');
            await examiner('Connexion', '[name=email]');
            await page.fill('[name=email]', compte.email);
            await page.fill('[name=mot_de_passe]', compte.mot_de_passe);
            await page.locator('button[type=submit], form button').first().click();
            await examiner('Catalogue', '#gestion');
        } else {
            console.log('Back-office non examiné : page de connexion ou compte de test absent.');
        }

        console.log('axe-core', bilan[0].version, '—', bilan.length, 'affichages');
        console.log('À vérifier à la main', [...new Set(bilan.flatMap(c => c.aVerifier))]);
        const ecarts = bilan.filter(c => c.erreurs.length);
        for (const ecart of ecarts) console.log(ecart.nom, ecart.width + '×' + ecart.height, JSON.stringify(ecart.erreurs));
        verifier.deepEqual(ecarts, [], ecarts.length + ' affichages avec des violations');
    } finally {
        if (sortie) writeFileSync(join(sortie, 'accessibilite.json'), JSON.stringify(bilan, null, 2) + '\n');
        await contexte.close();
    }
};
