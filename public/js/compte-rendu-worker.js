/**
 * Compte rendu de réunion généré localement par un modèle de langage open source (Qwen2.5 Instruct,
 * licence Apache 2.0) via transformers.js — exécuté dans le navigateur, dans un Worker.
 * Rien n'est envoyé à un service : le modèle est téléchargé une fois (Hugging Face) puis mis en cache.
 *
 * Message reçu  : { id, texte, titre, modele, dtype, device }
 * Messages émis : { id, type: 'modele', progression } · { id, type: 'etape', fait, total, libelle }
 *                 { id, type: 'jeton', texte } · { id, type: 'fini', texte } · { id, type: 'erreur', message }
 */
import { pipeline, TextStreamer, env } from 'https://cdn.jsdelivr.net/npm/@huggingface/transformers@3.7.6';

env.allowLocalModels = false;

const TAILLE_MORCEAU = 3500;   // caractères par passage résumé (≈ 1 000 jetons)
const generateurs = {};

async function charger(modele, dtype, device, id) {
    const cle = modele + '|' + dtype + '|' + device;
    if (!generateurs[cle]) {
        const fichiers = {};
        generateurs[cle] = pipeline('text-generation', modele, {
            dtype, device,
            progress_callback: (p) => {
                // Seuls les fichiers du modèle (.onnx / données) comptent : les petits fichiers de configuration
                // finissent tout de suite et fausseraient le pourcentage
                if (p.status === 'progress' && p.file && /\.onnx(_data)?$/.test(p.file)) {
                    fichiers[p.file] = { charge: p.loaded || 0, total: p.total || 0 };
                    const t = Object.values(fichiers).reduce((a, f) => ({ c: a.c + f.charge, t: a.t + f.total }), { c: 0, t: 0 });
                    if (t.t) self.postMessage({ id, type: 'modele', progression: Math.round((t.c / t.t) * 100) });
                }
            },
        }).catch((e) => { delete generateurs[cle]; throw e; });
    }
    return generateurs[cle];
}

/** Découpe le texte en passages, sans couper une ligne. */
function decouper(texte) {
    const lignes = texte.split('\n'), morceaux = [];
    let courant = '';
    for (const l of lignes) {
        if ((courant + '\n' + l).length > TAILLE_MORCEAU && courant) { morceaux.push(courant); courant = ''; }
        courant += (courant ? '\n' : '') + l;
    }
    if (courant.trim()) morceaux.push(courant);
    return morceaux;
}

async function generer(gen, systeme, utilisateur, maxJetons, id, diffuser) {
    const messages = [{ role: 'system', content: systeme }, { role: 'user', content: utilisateur }];
    const streamer = diffuser ? new TextStreamer(gen.tokenizer, {
        skip_prompt: true, skip_special_tokens: true,
        callback_function: (t) => self.postMessage({ id, type: 'jeton', texte: t }),
    }) : undefined;
    // Réponses courtes, sans échantillonnage, répétitions interdites (les petits modèles bouclent sinon)
    const sortie = await gen(messages, { max_new_tokens: maxJetons, do_sample: false, repetition_penalty: 1.2, no_repeat_ngram_size: 6, streamer });
    const g = sortie[0].generated_text;
    return (Array.isArray(g) ? g.at(-1).content : String(g)).trim();
}

/** Nettoie une réponse : puces uniques, sans doublons ni boucles, 8 au plus. */
function puces(texte, max = 8) {
    const vues = new Set(), res = [];
    for (let l of texte.split('\n')) {
        l = l.replace(/^\s*(?:[-*•]|\d+[.)])\s*/, '').replace(/\*\*/g, '').trim();
        if (!l || /^#/.test(l) || l.length < 3) continue;
        const cle = l.toLowerCase().replace(/[^a-zà-ÿ0-9]/g, '');
        if (vues.has(cle)) break;          // le modèle recommence : on s'arrête là
        vues.add(cle); res.push(l);
        if (res.length >= max) break;
    }
    return res;
}

const SYSTEME = "Tu es un assistant de secrétariat de direction. Tu réponds en français, de façon factuelle et très concise. "
    + "Tu n'utilises que les informations présentes dans le texte fourni, sans rien inventer ni confondre les personnes. "
    + "Si une information (responsable, échéance) n'est pas dite, tu écris « à préciser ».";

/**
 * Rubriques factuelles extraites mot pour mot de la transcription (aucune invention possible) :
 * phrases contenant une décision, une action ou une suite prévue.
 */
const MOTIFS = {
    decisions: /\b(?:est|sont|a été|ont été)\s+(?:validée?s?|adoptée?s?|approuvée?s?|actée?s?|retenue?s?|décidée?s?|confirmée?s?|reportée?s?|arrêtée?s?|rejetée?s?)|\b(?:il est|il a été|nous avons|on a)\s+décidé|\bdécision\b|\bà l['’]unanimité\b/i,
    actions: /\b(?:se charge(?:ra)?|doit|doivent|devra|devront|est chargée?|sont chargée?s|va (?:contacter|préparer|envoyer|organiser|rédiger|transmettre)|vont|à faire|d['’]ici|avant le|au plus tard)\b/i,
    suite: /\b(?:prochaine?s? (?:réunion|séance|comité|étape|rencontre)|à suivre|sera revue?|reviendra|ultérieurement)\b/i,
};
function phrases(texte) {
    return texte.split('\n')
        .map(l => l.replace(/^\s*\[\d{1,2}:\d{2}(?::\d{2})?\]\s*/, '').trim())  // retire l'horodatage
        .filter(l => l && !/^[🎙📝]/u.test(l))
        .flatMap(l => l.split(/(?<=[.!?])\s+(?=[A-ZÀ-Ý])/))
        .map(l => l.trim().replace(/\s+/g, ' '))
        .filter(l => l.length > 8);
}
function extraire(liste, motif, exclure) {
    const vues = new Set(), res = [];
    for (const p of liste) {
        if (!motif.test(p) || (exclure && exclure.has(p))) continue;
        const cle = p.toLowerCase(); if (vues.has(cle)) continue;
        vues.add(cle); res.push(p.charAt(0).toUpperCase() + p.slice(1));
        if (res.length >= 12) break;
    }
    return res;
}

/** Rubriques rédigées par le modèle (reformulation courte uniquement). */
const RUBRIQUES = [
    { titre: 'Objet', liste: false, jetons: 60, question: "Donne en une phrase courte (moins de 20 mots) le sujet principal de cette réunion. N'ajoute aucune information absente du texte." },
    { titre: 'Points abordés', liste: true, jetons: 160, question: "Liste les sujets abordés : une puce « - » par sujet, 2 à 8 mots chacun, sans dates ni chiffres inventés." },
];

self.onmessage = async (ev) => {
    const { id, texte, titre, modele, dtype, device } = ev.data;
    try {
        const gen = await charger(modele, dtype, device, id);
        const morceaux = decouper(texte);
        let matiere = texte;
        const total = (morceaux.length > 1 ? morceaux.length : 0) + RUBRIQUES.length;
        let fait = 0;

        // Réunion longue : chaque passage est d'abord résumé, puis on travaille sur les résumés
        if (morceaux.length > 1) {
            const resumes = [];
            for (let i = 0; i < morceaux.length; i++) {
                self.postMessage({ id, type: 'etape', fait: fait++, total, libelle: 'Lecture du passage ' + (i + 1) + ' / ' + morceaux.length });
                resumes.push(puces(await generer(gen, SYSTEME,
                    "Voici un passage de la transcription d'une réunion. Résume-le en puces courtes « - » : sujets, décisions, actions (qui, quoi, quand).\n\n"
                    + morceaux[i], 260, id, false), 10).map(l => '- ' + l).join('\n'));
            }
            matiere = resumes.join('\n');
        }

        let compteRendu = '';
        for (const r of RUBRIQUES) {
            self.postMessage({ id, type: 'etape', fait: fait++, total, libelle: 'Rédaction : ' + r.titre.toLowerCase() });
            self.postMessage({ id, type: 'jeton', texte: '\n## ' + r.titre + '\n' });
            const reponse = await generer(gen, SYSTEME, "Réunion « " + (titre || 'réunion') + " ».\n\nTexte :\n" + matiere + "\n\nQuestion : " + r.question, r.jetons, id, true);
            let brut = puces(reponse);
            // Liste rendue sur une seule ligne séparée par des virgules : une puce par élément
            if (r.liste && brut.length === 1 && brut[0].includes(',')) brut = brut[0].split(/\s*,\s*/).filter(Boolean).map(x => x.charAt(0).toUpperCase() + x.slice(1)).slice(0, 8);
            const lignes = r.liste ? brut.filter(l => l.length > 2) : [brut[0] || reponse.split('\n')[0]];
            compteRendu += '## ' + r.titre + '\n' + (r.liste ? (lignes.length ? lignes : ['À préciser.']).map(l => '- ' + l).join('\n') : (lignes[0] || 'À préciser.')) + '\n';
        }

        // Décisions, actions, suites : phrases exactes de la transcription
        const toutes = phrases(texte);
        const decisions = extraire(toutes, MOTIFS.decisions);
        const actions = extraire(toutes, MOTIFS.actions, new Set(decisions));
        const suite = extraire(toutes, MOTIFS.suite, new Set([...decisions, ...actions]));
        const rubrique = (t, l) => '## ' + t + '\n' + (l.length ? l.map(x => '- ' + x).join('\n') : '- Aucune relevée dans la transcription.') + '\n';
        compteRendu += rubrique('Décisions', decisions) + rubrique('Actions à mener', actions) + rubrique('Prochaines étapes', suite);
        self.postMessage({ id, type: 'jeton', texte: '\n## Décisions, actions, prochaines étapes (repris de la transcription)\n' });
        self.postMessage({ id, type: 'fini', texte: compteRendu.trim() });
    } catch (e) {
        self.postMessage({ id, type: 'erreur', message: (e && e.message) || String(e) });
    }
};
