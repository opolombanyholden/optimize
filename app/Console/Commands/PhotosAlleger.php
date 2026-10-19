<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\ImageLegere;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Allège les photos de profil déjà enregistrées (400 px, 100 Ko au plus). Sans risque : relançable. */
class PhotosAlleger extends Command
{
    protected $signature = 'photos:alleger {--essai : affiche ce qui serait fait, sans rien modifier} {--utilisateur= : un seul utilisateur (id)}';
    protected $description = 'Réduit les photos de profil trop lourdes (400 × 400 px, 100 Ko au plus)';

    public function handle(): int
    {
        if (!function_exists('imagecreatefromstring')) { $this->error("L'extension PHP GD est absente : impossible de réduire les images."); return self::FAILURE; }
        $disque = Storage::disk('public');
        [$n, $avant, $apres] = [0, 0, 0];
        User::withTrashed()->when($this->option('utilisateur'), fn($q, $id) => $q->whereKey($id))->whereNotNull('profile_photo_path')->where('profile_photo_path', 'not like', 'http%')->orderBy('id')
            ->each(function (User $u) use ($disque, &$n, &$avant, &$apres) {
                $chemin = $u->profile_photo_path;
                if (!$disque->exists($chemin) || $disque->size($chemin) <= ImageLegere::OCTETS) return;
                $taille = $disque->size($chemin);
                $jpeg = ImageLegere::reduire($disque->get($chemin), $disque->path($chemin));
                if ($jpeg === null) { $this->warn("Illisible : {$chemin} ({$u->email})"); return; }
                $n++; $avant += $taille; $apres += strlen($jpeg);
                $this->line(sprintf('%-40s %7s Ko → %4s Ko', Str::limit($u->email, 38), round($taille / 1024), round(strlen($jpeg) / 1024)));
                if ($this->option('essai')) return;
                $nouveau = 'avatars/'.Str::random(40).'.jpg';
                $disque->put($nouveau, $jpeg);
                $u->forceFill(['profile_photo_path' => $nouveau])->saveQuietly();
                $disque->delete($chemin);
            });
        $this->info(sprintf('%d photo(s) %s : %s Mo → %s Mo', $n, $this->option('essai') ? 'à alléger' : 'allégée(s)', round($avant / 1048576, 1), round($apres / 1048576, 1)));
        return self::SUCCESS;
    }
}
