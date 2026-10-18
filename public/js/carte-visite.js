/**
 * Analyse du texte d'une carte de visite lu par OCR (Tesseract) : repère nom, poste, société,
 * email, téléphones, site, réseaux, adresse, ville et pays. Utilisé quand aucune IA n'est connectée.
 */
(function (racine) {
    'use strict';

    const POSTES = /\b(directeur|directrice|dg|dga|pdg|ceo|cfo|cto|coo|pr[ée]sident|vice|manager|g[ée]rant|chef|responsable|ing[ée]nieur|consultant|conseill[eè]re?|charg[ée]e?|assistant|assistante|secr[ée]taire|comptable|avocat|notaire|docteur|m[ée]decin|pharmacien|expert|analyste|d[ée]velopp|architecte|coordinat|commercial|attach[ée]|agent|technicien|officer|head|lead|senior|junior|associ[ée]|partner|fondat|founder|administrat|d[ée]l[ée]gu[ée]|inspect|contr[ôo]leur|auditeur|juriste|professeur|enseignant|ministre|conseiller|sp[ée]cialiste|business|sales|marketing|project|account)\w*/i;
    const SOCIETES = /\b(s\.?a\.?r\.?l|s\.?a\.?s|s\.?a\b|sarl|sas|ltd|llc|inc|gmbh|group|groupe|holding|soci[ée]t[ée]|company|agence|agency|banque|bank|minist[eè]re|cabinet|universit[ée]|institut|office|fondation|association|consulting|services|solutions|technolog|international|corporation|corp|compagnie|entreprises?|ets|[ée]tablissements?|direction|autorit[ée]|caisse|h[ôo]pital|clinique|lyc[ée]e|[ée]cole|ong|programme|projet)\b/i;
    const ADRESSE = /\b(b\.?\s?p\.?|bo[iî]te postale|rue|avenue|av\.|boulevard|bd|quartier|qt|immeuble|imm\.?|r[ée]sidence|lot|lotissement|zone|carrefour|face|derri[eè]re|pr[eè]s|route|cit[ée]|plateau|centre|building|tour|[ée]tage|bureau|po box|street|road)\b/i;
    const VILLES = ['Libreville', 'Port-Gentil', 'Franceville', 'Oyem', 'Moanda', 'Mouila', 'Lambaréné', 'Tchibanga', 'Koulamoutou', 'Makokou',
        'Bitam', 'Gamba', 'Owendo', 'Akanda', 'Ntoum', 'Lastourville', 'Douala', 'Yaoundé', 'Malabo', 'Bata', 'Brazzaville', 'Pointe-Noire',
        'Kinshasa', 'Abidjan', 'Dakar', 'Lomé', 'Cotonou', 'Bamako', 'Ouagadougou', 'Niamey', "N'Djamena", 'Bangui', 'Lagos', 'Abuja', 'Accra',
        'Casablanca', 'Rabat', 'Tunis', 'Alger', 'Le Caire', 'Johannesburg', 'Nairobi', 'Kigali', 'Addis-Abeba', 'Paris', 'Lyon', 'Marseille',
        'Bruxelles', 'Genève', 'Londres', 'London', 'Montréal', 'New York', 'Washington', 'Dubaï', 'Dubai', 'Beijing', 'Pékin', 'Shanghai'];
    const PAYS = ['Gabon', 'Cameroun', 'Congo', 'RDC', 'Guinée équatoriale', 'Tchad', 'Centrafrique', 'Sénégal', "Côte d'Ivoire", 'Bénin', 'Togo',
        'Mali', 'Burkina Faso', 'Niger', 'Nigeria', 'Ghana', 'Maroc', 'Tunisie', 'Algérie', 'Égypte', 'Afrique du Sud', 'Kenya', 'Rwanda',
        'France', 'Belgique', 'Suisse', 'Royaume-Uni', 'Canada', 'États-Unis', 'USA', 'Chine', 'Émirats arabes unis', 'Liban', 'Allemagne', 'Espagne', 'Italie'];
    const JURIDIQUE = /\b(s\.?a\.?r\.?l|sarl|sas|s\.a\.|ltd|llc|inc|gmbh|plc|sasu|eurl|group|groupe)\b/i;
    const MESSAGERIES = /^(gmail|yahoo|hotmail|outlook|live|icloud|aol|proton|protonmail|msn|orange|free|laposte|gmx|ymail)\./i;

    const sansAccent = s => s.normalize('NFD').replace(/[̀-ͯ]/g, '');
    const nettoyer = s => s.replace(/[|•·®©™]+/g, ' ').replace(/\s{2,}/g, ' ').trim();
    const majuscules = mot => mot.length > 1 && mot === mot.toUpperCase() && /[A-ZÀ-Ý]/.test(mot);
    const titre = s => s.toLowerCase().replace(/(^|[\s'-])(\p{L})/gu, (m, a, b) => a + b.toUpperCase());

    function analyser(texte) {
        const r = {};
        let lignes = String(texte || '').split(/\r?\n/).map(nettoyer).filter(l => l.length > 1);
        const pris = new Set();
        const prendre = i => pris.add(i);

        // Email (OCR : « @ » parfois lu « (at) » ou « © »)
        const brut = lignes.join('\n').replace(/\s*(\(at\)|\[at\]|©)\s*/gi, '@')
            .replace(/([\w.+-]+)[ \t]*@[ \t]*([\w-]+\.[\w.-]+)/g, '$1@$2');   // « nom @domaine.ga » (espace parasite de l'OCR)
        const mail = brut.match(/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i);
        if (mail) r.email = mail[0].replace(/[.,;]+$/, '').toLowerCase();

        // Réseaux et site web
        const li = brut.match(/(https?:\/\/)?([a-z]{2,3}\.)?linkedin\.com\/[^\s,;]+/i);
        if (li) r.linkedin = (li[1] ? '' : 'https://') + li[0].replace(/^https?:\/\//i, m => m).replace(/[.,;]+$/, '');
        const tw = brut.match(/(?:twitter\.com\/|x\.com\/|(?:^|\s)@)([A-Za-z0-9_]{2,15})\b(?![.@])/m);
        if (tw && !(r.email || '').includes(tw[1].toLowerCase() + '@')) r.twitter = '@' + tw[1];
        const sites = (brut.match(/\b(https?:\/\/)?(www\.)?[a-z0-9-]+(\.[a-z0-9-]+)*\.(com|org|net|ga|fr|cm|cg|cd|sn|ci|bj|tg|ma|tn|be|ch|ca|io|co|africa|gov|edu|info|biz|int)(\/[^\s,;]*)?\b/gi) || [])
            .filter(s => !/linkedin|twitter|facebook|instagram|x\.com/i.test(s) && !(r.email && r.email.endsWith(s.replace(/^https?:\/\/(www\.)?/i, '').toLowerCase())));
        const site = sites.find(s => /^(https?:\/\/|www\.)/i.test(s)) || sites[0];
        if (site) r.site_web = /^https?:\/\//i.test(site) ? site : 'https://' + site.toLowerCase();

        // Téléphones : « Tél », « Mob », « Fax »… ; sinon devinés d'après le numéro
        const telephones = [];
        lignes.forEach((l, i) => {
            const motif = /(\+?\(?\d[\d\s().\/-]{6,}\d)/g; let m;
            while ((m = motif.exec(l))) {
                const num = m[1].replace(/[^\d+]/g, '');
                if (num.replace('+', '').length < 8 || num.replace('+', '').length > 15) continue;
                if (/\b(b\.?\s?p|bp|po box)\b/i.test(l.slice(Math.max(0, m.index - 6), m.index + 2))) continue;   // boîte postale
                const avant = sansAccent(l.slice(0, m.index)).toLowerCase();
                const type = /fax/.test(avant.slice(-12)) ? 'fax' : /(mob|cel|port|gsm|cell|whatsapp|m\s*[:.]|m$)/.test(avant.slice(-14)) ? 'mobile'
                    : /(tel|tél|phone|fixe|bur|office|direct|t\s*[:.]|t$|std)/.test(avant.slice(-14)) ? 'fixe' : null;
                telephones.push({ texte: m[1].trim().replace(/\s{2,}/g, ' '), num, type, ligne: i });
                if (/^[\s\d+().\/:-]*$|^(t[ée]l|tel|mob|cel|gsm|fax|phone|port|m|t|f)\b/i.test(sansAccent(l).replace(/(\+?\(?\d[\d\s().\/-]{6,}\d)/g, ''))) prendre(i);
            }
        });
        const estMobile = t => {
            const local = t.num.replace(/^\+?241/, '0').replace(/^\+?\d{2,3}(?=[67]\d{7,8}$)/, '0');
            return /^0?[67]\d{6,8}$/.test(local) || /^\+?2410?[67]/.test(t.num);
        };
        const nonFax = telephones.filter(t => t.type !== 'fax');
        const mob = nonFax.find(t => t.type === 'mobile') || nonFax.find(t => !t.type && estMobile(t));
        const fixe = nonFax.find(t => t !== mob && t.type === 'fixe') || nonFax.find(t => t !== mob && !t.type && !estMobile(t)) || nonFax.find(t => t !== mob);
        if (mob) r.mobile = mob.texte;
        if (fixe) r.telephone = fixe.texte;

        // Lignes déjà reconnues (contact, web)
        lignes.forEach((l, i) => {
            if ((r.email && l.toLowerCase().includes(r.email.split('@')[0])) || /linkedin|www\.|https?:|@/i.test(l)) prendre(i);
        });

        // Pays : nommé sur la carte, sinon d'après l'indicatif téléphonique
        const tout = sansAccent(brut).toLowerCase();
        // (pas dans le nom d'une société : « TotalEnergies EP Gabon » n'indique pas le pays de la personne)
        const horsSocietes = sansAccent(lignes.filter(l => !SOCIETES.test(sansAccent(l)) && !JURIDIQUE.test(l) && !POSTES.test(sansAccent(l))).join('\n')).toLowerCase();
        const pays = PAYS.find(p => new RegExp('\\b' + sansAccent(p).toLowerCase().replace(/[-\s]/g, '[-\\s]') + '\\b').test(horsSocietes));
        if (pays) r.pays = pays === 'USA' ? 'États-Unis' : pays;
        const indicatif = (telephones.find(t => t.num.startsWith('+') || t.num.startsWith('00')) || {}).num;
        if (indicatif) r.indicatif = indicatif.replace(/^00/, '+');

        // Ville
        const ville = VILLES.find(v => new RegExp('\\b' + sansAccent(v).toLowerCase().replace(/[-\s]/g, '[-\\s]?') + '\\b').test(tout));
        if (ville) r.ville = ville;

        // Adresse : lignes avec BP, rue, quartier, immeuble…
        const adresse = [];
        lignes.forEach((l, i) => {
            if (pris.has(i) || !ADRESSE.test(sansAccent(l)) || JURIDIQUE.test(l)) return;
            let a = l;
            if (ville) a = a.replace(new RegExp('[\\s,-]*' + ville.replace(/[-\s]/g, '[-\\s]?') + '\\b.*$', 'i'), '').trim();
            if (pays) a = a.replace(new RegExp('[\\s,-]*' + pays + '\\b', 'i'), '').trim();
            if (a) adresse.push(a.replace(/[,;\s-]+$/, ''));
            prendre(i);
        });
        if (adresse.length) r.adresse = adresse.join(', ');
        lignes.forEach((l, i) => { if ((ville && new RegExp('^\\W*' + ville + '\\W*(' + (pays || '') + ')?\\W*$', 'i').test(l)) || (pays && new RegExp('^\\W*' + pays + '\\W*$', 'i').test(l))) prendre(i); });

        // Poste, société, nom parmi les lignes restantes
        const restantes = lignes.map((l, i) => ({ l, i })).filter(x => !pris.has(x.i) && !/\d{3,}/.test(x.l));
        const poste = restantes.find(x => POSTES.test(sansAccent(x.l)) && !SOCIETES.test(sansAccent(x.l).replace(/direction/i, '')));
        if (poste) { r.poste = poste.l; prendre(poste.i); }
        const societe = restantes.find(x => !pris.has(x.i) && SOCIETES.test(sansAccent(x.l)));
        if (societe) { r.organisation = societe.l; prendre(societe.i); }

        // Nom : 2 à 4 mots, lettres seulement, de préférence près du haut, souvent juste avant le poste
        const candidats = restantes.filter(x => !pris.has(x.i))
            .map(x => ({ ...x, mots: x.l.replace(/^(m\.|mr\.?|mme|mlle|dr\.?|pr\.?|monsieur|madame|docteur|professeur)\s+/i, '').split(/\s+/) }))
            .filter(x => x.mots.length >= 2 && x.mots.length <= 4 && x.mots.every(m => /^[\p{L}][\p{L}'’.-]*$/u.test(m)));
        candidats.forEach(x => {
            x.score = (poste && x.i === poste.i - 1 ? 3 : 0) + (poste && x.i === poste.i + 1 ? 1 : 0) + (x.mots.some(majuscules) ? 2 : 0) - x.i * 0.3;
        });
        const nom = candidats.sort((a, b) => b.score - a.score)[0];
        if (nom) {
            const civ = nom.l.match(/^(m\.|mr\.?|mme|mlle|dr\.?|pr\.?|monsieur|madame|docteur|professeur)\s+/i);
            if (civ) r.civilite = { 'm.': 'M.', 'mr': 'M.', 'mr.': 'M.', 'monsieur': 'M.', 'mme': 'Mme', 'madame': 'Mme', 'mlle': 'Mlle', 'dr': 'Dr', 'dr.': 'Dr', 'docteur': 'Dr', 'pr': 'Pr', 'pr.': 'Pr', 'professeur': 'Pr' }[civ[1].toLowerCase()];
            // Nom de famille : le mot en MAJUSCULES s'il y en a un (convention africaine et française), sinon le dernier
            const iNom = nom.mots.findIndex(majuscules) >= 0 && !nom.mots.every(majuscules) ? nom.mots.findIndex(majuscules) : nom.mots.length - 1;
            const nomFamille = nom.mots.filter((m, k) => k === iNom || (k > iNom && majuscules(m) && !nom.mots.every(majuscules)));
            r.nom = nomFamille.join(' ').toUpperCase();
            r.prenoms = titre(nom.mots.filter(m => !nomFamille.includes(m)).join(' '));
            prendre(nom.i);
        }
        // Société devinée depuis le domaine de l'email professionnel
        if (!r.organisation && r.email && !MESSAGERIES.test(r.email.split('@')[1])) {
            const libre = restantes.find(x => !pris.has(x.i) && x.l.length >= 2 && x.l.length <= 60);
            r.organisation = libre ? libre.l : r.email.split('@')[1].split('.')[0].toUpperCase();
        }
        return r;
    }

    const api = { analyser };
    if (typeof module === 'object' && module.exports) module.exports = api; else racine.CarteVisite = api;
})(typeof self !== 'undefined' ? self : this);
