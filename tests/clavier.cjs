// B4 · P1 · Fichier tests/clavier.cjs
// Aucune commande ne reçoit le focus par script. On la cherche avec Tab.
const verifier = require('node:assert/strict');

module.exports = async function verifierClavier(page, origine) {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    page.setDefaultTimeout(7500);
    let nombre = 0;
    const touche = nom => page.keyboard.press(nom);

    async function atteindre(selecteur) {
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
            await touche('Tab');
        }
        throw new Error('Commande inaccessible par Tabulation ' + selecteur);
    }

    async function activer(selecteur) {
        await atteindre(selecteur);
        await touche('Enter');
    }

    await page.goto(origine + '/');
    await activer('a[data-mode="Noir"]');
    await activer('#refuser-cookies');
    await page.waitForSelector('#selection:not([hidden])');
    // Le focus arrive sur le premier compagnon : on choisit le deuxième au clavier.
    await atteindre('.carte-compagnon:nth-child(3)');
    await touche('Enter');
    verifier.equal(await page.getAttribute('.carte-compagnon:nth-child(3)', 'aria-pressed'), 'true');
    await activer('#confirmer-compagnon');
    await activer('#repere-1');
    await page.waitForSelector('#scene:not([hidden])');
    await activer('#rencontre');
    await page.waitForSelector('#fiche[open]');
    await activer('.ajouter');
    await page.waitForSelector('.ajouter.valide');
    await touche('Escape');
    await page.waitForSelector('#fiche', { state: 'hidden' });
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
    console.log('OK — ' + nombre + ' commandes atteintes uniquement au clavier');
    await page.close();
};
