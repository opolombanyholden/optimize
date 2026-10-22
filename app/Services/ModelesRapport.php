<?php

namespace App\Services;

use App\Models\Intranet\Evenement;
use App\Models\Mission;

/**
 * Modèles de rédaction (texte de départ de l'éditeur) : compte rendu, rapport de réunion,
 * rapport de mission. Pré-remplis avec ce que l'on sait déjà de la réunion ou de la mission.
 */
class ModelesRapport
{
    /** Types qui ont un modèle. */
    public const AVEC_MODELE = ['cr', 'reunion', 'mission'];

    /** Titre proposé. */
    public static function titre(string $type, ?Evenement $e = null, ?Mission $m = null): string
    {
        return match (true) {
            $type === 'mission' && $m => 'Rapport de mission — '.$m->label,
            $type === 'reunion' && $e => 'Rapport de réunion — '.$e->titre,
            $type === 'cr' && $e      => 'Compte rendu — '.$e->titre,
            default                   => '',
        };
    }

    /** Texte de départ (HTML de l'éditeur), vide si le type n'a pas de modèle. */
    public static function contenu(string $type, ?Evenement $e = null, ?Mission $m = null): string
    {
        $esc = fn($v) => e((string) $v);
        $titre = fn($t) => "<h2>{$t}</h2>";
        $vide = '<p><br></p>';
        $puces = fn(array $l) => '<ul>'.implode('', array_map(fn($x) => '<li>'.$x.'</li>', $l ?: ['…'])).'</ul>';

        if ($type === 'mission') {
            $infos = [];
            if ($m) {
                $agent = $m->employee ? trim($m->employee->prenoms.' '.$m->employee->noms) : null;
                if ($agent) $infos[] = '<strong>Agent :</strong> '.$esc($agent);
                if ($m->lieu) $infos[] = '<strong>Lieu :</strong> '.$esc($m->lieu);
                if ($m->debut) $infos[] = '<strong>Période :</strong> du '.$m->debut->format('d/m/Y').($m->fin ? ' au '.$m->fin->format('d/m/Y') : '');
                if ($m->budget) $infos[] = '<strong>Budget prévu :</strong> '.number_format((float) $m->budget, 0, ',', ' ').' XAF';
            }
            return $titre('Contexte de la mission').($infos ? '<p>'.implode('<br>', $infos).'</p>' : $vide)
                .$titre('Objectifs').$puces([])
                .$titre('Déroulement').$vide
                .$titre('Résultats obtenus').$puces([])
                .$titre('Difficultés rencontrées').$vide
                .$titre('Recommandations').$puces([])
                .$titre('Frais engagés').'<p>Montant réel : … XAF (voir justificatifs en pièces jointes).</p>';
        }

        if (in_array($type, ['cr', 'reunion'], true)) {
            $infos = [];
            $participants = [];
            if ($e) {
                $infos[] = '<strong>Réunion :</strong> '.$esc($e->titre);
                if ($e->date_debut) $infos[] = '<strong>Date :</strong> '.$e->date_debut->translatedFormat('l j F Y'.($e->journee_entiere ? '' : ' \à H\hi'));
                if ($e->lieu) $infos[] = '<strong>Lieu :</strong> '.$esc($e->lieu);
                if ($e->est_visio) $infos[] = '<strong>Format :</strong> visioconférence';
                $participants = $e->participants()->wherePivotIn('statut', ['confirme', 'invite', 'peut_etre'])->get()
                    ->map(fn($u) => $esc(trim(($u->prenoms ?? '').' '.$u->name)))->all();
            }
            $base = ($infos ? '<p>'.implode('<br>', $infos).'</p>' : $vide)
                .$titre('Participants').$puces($participants);
            if ($type === 'cr') {
                return $base
                    .$titre('Ordre du jour').'<ol><li>…</li></ol>'
                    .$titre('Points discutés').$vide
                    .$titre('Décisions').$puces([])
                    .$titre('Prochaine réunion').'<p>Date, lieu et points à préparer : …</p>';
            }
            return $base
                .$titre('Objet de la réunion').$vide
                .$titre('Synthèse des échanges').$vide
                .$titre('Analyse').$vide
                .$titre('Conclusions et recommandations').$puces([]);
        }
        return '';
    }
}
