// B4 · P1 · Fichier tests/clavier.cjs
// Aucune commande ne reçoit le focus par script. On la cherche avec Tab.
const verifier = require('node:assert/strict');

module.exports = async function verifierClavier(page, origine, compte = {}) {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    page.setDefaultTimeout(7500);
    let nombre = 0;
    const touche = nom => page.keyboard.press(nom);

    // sens vaut 'Shift+Tab' pour remonter vers une commande placée avant le focus.
    async function atteindre(selecteur, sens = 'Tab') {
        await page.waitForSelector(selecteur);
        for (let i = 0; i < 36; i++) {
            if (await page.evaluate(s => document.activeElement.matches(s), selecteur)) {
                // Le champ de recherche dessine son focus sur la barre qui l'entoure (:focus-within).
                const contour = await page.evaluate(() => {
                    const actif = document.activeElement;
                    const style = getComputedStyle(actif).outlineStyle;
                    const barre = actif.closest('.barre');
                    return style === 'none' && barre ? getComputedStyle(barre).outlineStyle : style;
                });
                verifier.notEqual(contour, 'none', 'Pas de contour pour ' + selecteur);
                nombre++;
                return;
            }
            await touche(sens);
        }
        throw new Error('Commande inaccessible par Tabulation ' + selecteur);
    }

    async function activer(selecteur, sens) {
        await atteindre(selecteur, sens);
        await touche('Enter');
    }

    await page.goto(origine + '/');
    await activer('a[data-mode="Noir"]');
    // On accepte le cookie pour pouvoir reprendre la visite à la fin du test.
    await activer('#accepter-cookies');
    await page.waitForSelector('#selection:not([hidden])');
    // Carrousel (T4c) : le focus arrive sur le compagnon central, les flèches le font tourner.
    const vedette = () => page.evaluate(() => document.activeElement.querySelector('.nom-compagnon')?.textContent);
    const premier = await vedette();
    await touche('ArrowRight');
    verifier.notEqual(await vedette(), premier, 'La flèche droite ne change pas de compagnon');
    verifier.equal(await page.evaluate(() => document.activeElement.getAttribute('aria-pressed')), 'true');
    await touche('ArrowLeft');
    verifier.equal(await vedette(), premier, 'La flèche gauche ne revient pas au compagnon');
    await activer('#liste-compagnons .suivant');
    const choisi = await page.textContent('.carte-compagnon[aria-pressed="true"] .nom-compagnon');
    verifier.notEqual(choisi, premier);
    await activer('#confirmer-compagnon');
    // Grotte verrouillée (T4g) : l'explication du compagnon, puis le retour au conseil.
    await activer('#destinations .verrouille');
    await page.waitForSelector('#info-grotte:has-text("Grotte verrouillée")');
    await activer('#suite-carte');
    await page.waitForSelector('#suite-carte', { state: 'hidden' });
    await activer('#repere-1');
    await page.waitForSelector('#scene:not([hidden])');
    await activer('#rencontre');
    await page.waitForSelector('#fiche[open]');
    await activer('.ajouter');
    await page.waitForSelector('.ajouter.valide');
    await touche('Escape');
    await page.waitForSelector('#fiche', { state: 'hidden' });
    // L'étoile n'existe que pour un compagnon shiny (1 chance sur 500).
    if (await page.locator('#guide-scene .etoile').isVisible()) {
        await activer('#guide-scene .etoile');
        console.log('Compagnon shiny : étoile activée au clavier');
    }
    await activer('#mes-notes');
    await atteindre('#texte-note');
    await page.keyboard.type('Test du clavier');
    await activer('#journal .enregistrer');
    await page.waitForSelector('#journal', { state: 'hidden' });
    await activer('#signaler');
    await page.waitForSelector('#signalement[open]');
    await touche('Escape');
    await activer('#deplier');
    await page.waitForSelector('#description:visible');
    await activer('#ouvrir-pokedex');
    await page.waitForSelector('#compteur:has-text("1/9")');
    await atteindre('input[name=q]');
    await page.keyboard.type('chin');
    await touche('Enter');
    await page.waitForSelector('#collection li > button');
    await activer('#filtrer');
    await touche('ArrowDown');
    await touche('Escape');
    await page.waitForSelector('#liste-types', { state: 'hidden' });
    await activer('#collection li > button');
    await page.waitForSelector('#fiche[open]');
    await touche('Escape');
    await page.waitForSelector('#fiche', { state: 'hidden' });
    await touche('Escape');
    await page.waitForSelector('#pokedex', { state: 'hidden' });
    await activer('#retour-carte');
    await page.waitForSelector('#destinations .destination');
    await activer('#moment');
    await page.waitForSelector('#carte.nuit');
    verifier.equal(await page.getAttribute('#moment', 'aria-pressed'), 'true');

    // Panne simulée (T4j) : le bouton Réessayer relance la demande, la croix ferme le message.
    let panne = true;
    await page.route('**/api/moment.php', route => panne
        ? route.fulfill({ status: 503, contentType: 'application/json', body: '{"erreur":"Service indisponible."}' })
        : route.continue());
    await activer('.moment [data-moment="Jour"]');
    await page.waitForSelector('#erreur-visite:not([hidden])');
    panne = false;
    await activer('#reessayer');
    await page.waitForSelector('#erreur-visite', { state: 'hidden' });
    await page.waitForSelector('#carte:not(.nuit)');
    panne = true;
    await activer('#moment');
    await page.waitForSelector('#erreur-visite:not([hidden])');
    await activer('#fermer-alerte');
    await page.waitForSelector('#erreur-visite', { state: 'hidden' });
    await page.unroute('**/api/moment.php');

    // Reprise après actualisation, grâce au cookie (T4l).
    await page.reload();
    await activer('#reprendre');
    await page.waitForSelector('#destinations .destination');
    verifier.match(await page.textContent('#bilan-visite'), /1 \/ 9/);

    // Back-office : lien d'évitement, connexion, menu et fenêtre d'une fiche.
    if (compte.email && compte.mot_de_passe) {
        await page.goto(origine + '/admin/connexion.php');
        await atteindre('[name=email]');
        await page.keyboard.type(compte.email);
        await atteindre('[name=mot_de_passe]');
        await page.keyboard.type(compte.mot_de_passe);
        await touche('Enter');
        await page.waitForURL('**/admin/');
        await page.waitForSelector('#lieux:not([hidden])');
        await activer('.evitement');
        verifier.equal(await page.evaluate(() => document.activeElement.id), 'titre');
        await activer('nav a[href="#fiches"]');
        await page.waitForSelector('#fiches:not([hidden])');
        await activer('#nouvelle-fiche');
        await page.waitForSelector('#fiche[open]');
        await atteindre('#fiche [name=nom]');
        await touche('Escape');
        await page.waitForSelector('#fiche', { state: 'hidden' });
        // Échap rend le focus au bouton « Ajouter une fiche » : on remonte jusqu'au menu.
        await activer('nav a[href="#signalements"]', 'Shift+Tab');
        await page.waitForSelector('#signalements:not([hidden])');
        await atteindre('#statut');
        await activer('aside form button', 'Shift+Tab');
        await page.waitForURL('**/admin/connexion.php');
    } else {
        console.log('Back-office non testé au clavier : compte de test absent.');
    }
    console.log('OK — ' + nombre + ' commandes atteintes uniquement au clavier');
    await page.close();
};
