<?php

namespace App\Console\Commands;

use App\Casts\HtmlNettoye;
use App\Support\HtmlSur;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Nettoie le texte riche déjà enregistré (scripts, gestionnaires d'événements, URL javascript:…),
 * pour tous les champs déclarés avec le cast HtmlNettoye. Les nouveaux contenus le sont à l'enregistrement.
 *   php artisan securite:nettoyer-html --essai   → affiche ce qui changerait, sans rien modifier
 *   php artisan securite:nettoyer-html           → applique
 */
class NettoyerHtml extends Command
{
    protected $signature = 'securite:nettoyer-html {--essai : affiche les changements sans les enregistrer}';
    protected $description = 'Nettoie le texte riche déjà enregistré (protection contre le code injecté)';

    private const MODELES = [
        \App\Models\Intranet\Annonce::class, \App\Models\Intranet\News::class, \App\Models\Intranet\Tache::class,
        \App\Models\Intranet\WikiArticle::class, \App\Models\Intranet\Projet::class, \App\Models\Intranet\ProjetPhase::class,
        \App\Models\Intranet\Courrier::class, \App\Models\Intranet\Rapport::class, \App\Models\Intranet\Contact::class,
        \App\Models\Intranet\ContactOrganisation::class, \App\Models\Intranet\Evenement::class, \App\Models\Intranet\Opportunite::class,
        \App\Models\Intranet\Archive::class, \App\Models\Intranet\Ressource::class, \App\Models\Intranet\Media::class,
        \App\Models\Intranet\Idee::class, \App\Models\Intranet\Sondage::class, \App\Models\Intranet\Groupe::class, \App\Models\Intranet\MediaAlbum::class, \App\Models\Intranet\ArchiveDossier::class, \App\Models\Intranet\WikiCategorie::class,
        \App\Models\Intranet\Jalon::class, \App\Models\Intranet\ProjetProbleme::class, \App\Models\Intranet\ProjetRisque::class, \App\Models\Intranet\ProjetLivrable::class, \App\Models\Intranet\ProjetLecon::class, \App\Models\Intranet\ProjetChangement::class, \App\Models\Intranet\Note::class,
        \App\Models\Intranet\Template::class, \App\Models\Social\Post::class, \App\Models\Vitrine\SlideHero::class,
    ];

    public function handle(): int
    {
        $essai = (bool) $this->option('essai');
        $total = 0;
        foreach (self::MODELES as $classe) {
            $modele = new $classe;
            $champs = array_keys(array_filter($modele->getCasts(), fn($c) => $c === HtmlNettoye::class));
            $table = $modele->getTable();
            foreach ($champs as $champ) {
                $n = 0; $exemples = [];
                DB::table($table)->whereNotNull($champ)->where(fn($q) => $q->where($champ, 'like', '%<%')->orWhere($champ, 'like', '%&%'))
                    ->orderBy('id')->select(['id', $champ])->chunk(200, function ($lignes) use ($table, $champ, $essai, &$n, &$exemples) {
                        foreach ($lignes as $l) {
                            $avant = (string) $l->{$champ};
                            $apres = HtmlSur::contenu($avant);
                            if ($apres === $avant || self::equivalent($avant, $apres)) continue;
                            $n++;
                            if (count($exemples) < 2) $exemples[] = "#{$l->id} : ".mb_substr(trim(strip_tags(self::retire($avant, $apres))), 0, 120);
                            if (!$essai) DB::table($table)->where('id', $l->id)->update([$champ => $apres]);
                        }
                    });
                if ($n) {
                    $this->line(sprintf('%-28s %-12s %4d %s', $table, $champ, $n, $essai ? 'à nettoyer' : 'nettoyé(s)'));
                    foreach ($exemples as $e) $this->line('      '.$e);
                }
                $total += $n;
            }
        }
        $this->info($total ? "{$total} contenu(s) ".($essai ? 'à nettoyer (rien n\'a été modifié).' : 'nettoyé(s).') : 'Aucun contenu à nettoyer.');
        return self::SUCCESS;
    }

    /** Différence purement cosmétique (guillemets, espaces, attributs ajoutés aux liens) : ne compte pas. */
    private static function equivalent(string $a, string $b): bool
    {
        $norm = fn($h) => preg_replace(['/\s+/', '/ (target|rel)="[^"]*"/', "/'/"], [' ', '', '"'], html_entity_decode($h, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        return $norm($a) === $norm($b);
    }

    /** Aperçu de ce qui a été retiré (balises ou attributs dangereux). */
    private static function retire(string $avant, string $apres): string
    {
        preg_match_all('#<(script|iframe|object|embed|form|svg)\b[^>]*>|\bon[a-z]+\s*=\s*["\'][^"\']*["\']|javascript:[^"\'\s>]*#i', $avant, $m);
        return $m[0] ? implode(' · ', array_unique($m[0])) : 'mise en forme simplifiée';
    }
}
