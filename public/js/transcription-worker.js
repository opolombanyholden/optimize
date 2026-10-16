/**
 * Transcription locale avec Whisper (open source) via transformers.js — exécutée dans le navigateur,
 * dans un Worker (l'interface reste fluide). L'audio n'est envoyé à aucun service : seul le modèle
 * est téléchargé une fois (Hugging Face) puis gardé en cache par le navigateur.
 *
 * Message reçu  : { id, audio: Float32Array (16 kHz mono), modele, langue }
 * Messages émis : { id, type: 'modele', progression } · { id, type: 'avancement', fait, total }
 *                 { id, type: 'segment', debut, fin, texte } · { id, type: 'fini' } · { id, type: 'erreur', message }
 */
import { pipeline, env } from 'https://cdn.jsdelivr.net/npm/@huggingface/transformers@3.7.6';

env.allowLocalModels = false;

const FREQ = 16000;
const BLOC = 60;            // secondes traitées par étape (progression régulière)
const transcripteurs = {};  // modèle → pipeline déjà chargé

async function charger(modele, id) {
    if (!transcripteurs[modele]) {
        const fichiers = {};
        transcripteurs[modele] = pipeline('automatic-speech-recognition', modele, {
            dtype: 'q8',
            device: 'wasm',
            progress_callback: (p) => {
                // Téléchargement du modèle : progression cumulée des fichiers
                // Seuls les fichiers du modèle (.onnx / données) comptent : les petits fichiers de configuration
                // finissent tout de suite et fausseraient le pourcentage
                if (p.status === 'progress' && p.file && /\.onnx(_data)?$/.test(p.file)) {
                    fichiers[p.file] = { charge: p.loaded || 0, total: p.total || 0 };
                    const t = Object.values(fichiers).reduce((a, f) => ({ c: a.c + f.charge, t: a.t + f.total }), { c: 0, t: 0 });
                    if (t.t) self.postMessage({ id, type: 'modele', progression: Math.round((t.c / t.t) * 100) });
                }
            },
        }).catch((e) => { delete transcripteurs[modele]; throw e; });
    }
    return transcripteurs[modele];
}

self.onmessage = async (ev) => {
    const { id, audio, modele, langue } = ev.data;
    try {
        const asr = await charger(modele || 'onnx-community/whisper-base', id);
        const parBloc = BLOC * FREQ;
        const total = Math.max(1, Math.ceil(audio.length / parBloc));
        self.postMessage({ id, type: 'avancement', fait: 0, total });
        for (let i = 0; i < total; i++) {
            const morceau = audio.subarray(i * parBloc, Math.min(audio.length, (i + 1) * parBloc));
            if (morceau.length < FREQ / 2) break; // moins d'une demi-seconde : rien à transcrire
            const res = await asr(morceau, {
                language: langue || 'french', task: 'transcribe',
                chunk_length_s: 30, stride_length_s: 5, return_timestamps: true,
            });
            for (const c of res.chunks || [{ timestamp: [0, null], text: res.text }]) {
                const texte = (c.text || '').trim();
                // Whisper produit parfois des marqueurs de silence ou de musique : ignorés
                if (!texte || /^[\[(].*[\])]$/.test(texte)) continue;
                self.postMessage({ id, type: 'segment', debut: i * BLOC + (c.timestamp?.[0] || 0), fin: c.timestamp?.[1] != null ? i * BLOC + c.timestamp[1] : null, texte });
            }
            self.postMessage({ id, type: 'avancement', fait: i + 1, total });
        }
        self.postMessage({ id, type: 'fini' });
    } catch (e) {
        self.postMessage({ id, type: 'erreur', message: (e && e.message) || String(e) });
    }
};
