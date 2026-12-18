// B4 · P1 · Fichier tests/accessibilite.cjs
// Ce contrôle automatique complète les essais au clavier et la relecture visuelle.
// Il ne vaut pas certification d'accessibilité.
const { AxeBuilder } = require('@axe-core/playwright');
const { writeFileSync } = require('node:fs');
const { join } = require('node:path');
const verifier = require('node:assert/strict');

// Ordinateur, mobile en portrait et mobile en paysage (T4k, T4o).
const ORDINATEUR = [1440, 960];
const FORMATS = [ORDINATEUR, [390, 844], [844, 390]];

module.exports = async function accessibilite(navigateur, origine, compte, sortie) {
    // Axe doit pouvoir injecter sa sonde. Cette option ne modifie pas les en-têtes du site.
    const contexte = await navigateur.newContext({ bypassCSP: true, reducedMotion: 'reduce', locale: 'fr-FR' });
    const page = await contexte.newPage();
    page.setDefaultTimeout(7500);
    const bilan = [];
    const clic = selecteur => page.locator(selecteur).first().click();

    async function examiner(nom, selecteur, formats = FORMATS) {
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
        await page.setViewportSize({ width: ORDINATEUR[0], height: ORDINATEUR[1] });
    }

    try {
        // ---------- Visite ----------
        await page.goto(origine + '/');
        await examiner('Accueil', '#accueil');
        await clic('a[data-mode="Noir"]');
        await examiner('Consentement', '#consentement');
        await clic('#accepter-cookies');
        await examiner('Compagnons (carrousel)', '#selection');
        await clic('#liste-compagnons .suivant');
        await clic('#confirmer-compagnon');
        await examiner('Carte', '#repere-1');
        // La grotte reste verrouillée tant que les huit Pokémon ordinaires manquent.
        await clic('#destinations .verrouille');
        await examiner('Grotte verrouillée', '#suite-carte');
        await clic('#suite-carte');
        await clic('#repere-1');
        await examiner('Lieu', '#rencontre');
        await clic('#rencontre');
        await examiner('Fiche', '#fiche');
        await clic('.ajouter');
        await page.waitForSelector('.ajouter.valide');
        await examiner('Fiche découverte', '#fiche', [ORDINATEUR]);
        await clic('#fermer-fiche');
        // L'étoile n'existe que pour un compagnon shiny (1 chance sur 500).
        if (await page.locator('#guide-scene .etoile').isVisible()) {
            await examiner('Étoile du compagnon shiny', '#guide-scene .etoile', [ORDINATEUR]);
        }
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
        await page.keyboard.press('Escape');

        // Panne simulée : le message d'erreur et le bouton Réessayer (T4j).
        await page.route('**/api/moment.php', route => route.fulfill({
            status: 503, contentType: 'application/json', body: '{"erreur":"Service indisponible."}',
        }));
        await clic('.moment [data-moment="Jour"]');
        await examiner('Alerte et Réessayer', '#erreur-visite');
        await page.unroute('**/api/moment.php');
        await clic('#fermer-alerte');

        // Reprise après actualisation, grâce au cookie accepté.
        await page.reload();
        await examiner('Reprise de la progression', '#reprendre');
        await clic('#reprendre');
        await examiner('Carte après reprise', '#repere-1', [ORDINATEUR]);

        // ---------- Back-office ----------
        // Il n'est examiné que si sa page de connexion et un compte de test existent.
        const connexion = await page.request.get(origine + '/admin/connexion.php');
        if (connexion.ok() && compte.email && compte.mot_de_passe) {
            await page.goto(origine + '/admin/connexion.php');
            await examiner('Connexion', '[name=email]');
            await page.fill('[name=mot_de_passe]', 'mauvais mot de passe');
            await page.fill('[name=email]', compte.email);
            await clic('button[type=submit]');
            await examiner('Connexion refusée', '.connexion .erreur', [ORDINATEUR]);
            await page.fill('[name=mot_de_passe]', compte.mot_de_passe);
            await clic('button[type=submit]');
            await page.waitForURL('**/admin/');
            for (const [ancre, nom] of [
                ['lieux', 'Lieux'], ['rencontres', 'Rencontres et anecdotes'], ['fiches', 'Fiches Pokémon'],
                ['statistiques', 'Statistiques'], ['signalements', 'Signalements'],
            ]) {
                await clic(`nav a[href="#${ancre}"]`);
                await examiner('Admin · ' + nom, '#' + ancre, [ORDINATEUR, [390, 844]]);
            }
            await clic('nav a[href="#fiches"]');
            await clic('#nouvelle-fiche');
            await examiner('Admin · Nouvelle fiche', '#fiche', [ORDINATEUR, [390, 844]]);
            await clic('#fiche [data-image]');
            await examiner('Admin · Médiathèque', '#mediatheque', [ORDINATEUR, [390, 844]]);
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
