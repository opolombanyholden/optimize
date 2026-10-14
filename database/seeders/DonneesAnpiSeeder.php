<?php

namespace Database\Seeders;

use App\Console\Commands\ExporterDonnees;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

/**
 * Rejoue les données exportées par `php artisan donnees:exporter` (database/seeders/donnees/*.json).
 *
 * Purement additif et ré-exécutable : une ligne déjà présente (même code, même libellé
 * ou même email) est laissée telle quelle — rien n'est modifié ni supprimé.
 */
class DonneesAnpiSeeder extends Seeder
{
    private array $bilan = [];

    public function run(): void
    {
        $dossier = database_path('seeders/donnees');
        if (!is_dir($dossier)) {
            $this->command?->warn("Dossier {$dossier} absent : rien à importer.");
            return;
        }
        $lire = fn(string $nom) => is_file("{$dossier}/{$nom}.json")
            ? json_decode(file_get_contents("{$dossier}/{$nom}.json"), true, flags: JSON_THROW_ON_ERROR) : [];

        DB::transaction(function () use ($lire) {
            foreach (ExporterDonnees::REFERENTIELS as $table => $cles) {
                $this->referentiel($table, $cles, $lire($table));
            }
            $this->organisations($lire('organisations'));
            $this->utilisateurs($lire('users'));
        });

        foreach ($this->bilan as $table => [$ajouts, $presents]) {
            $this->command?->line(sprintf('  %-32s %4d ajouté(s), %4d déjà présent(s)', $table, $ajouts, $presents));
        }
    }

    /** Ligne présente si une des colonnes clés (non vide) correspond, sans tenir compte de la casse. */
    private function existe(string $table, array $cles, array $ligne, bool $soft): bool
    {
        $q = DB::table($table);
        if ($soft) $q->whereNull('deleted_at');
        $q->where(function ($w) use ($cles, $ligne) {
            $aucune = true;
            foreach ($cles as $c) {
                if (($ligne[$c] ?? '') === '' || $ligne[$c] === null) continue;
                $w->orWhereRaw("LOWER({$c}) = ?", [mb_strtolower((string) $ligne[$c])]);
                $aucune = false;
            }
            if ($aucune) $w->whereRaw('1 = 0');
        });
        return $q->exists();
    }

    private function referentiel(string $table, array $cles, array $lignes): void
    {
        $colonnes = array_flip(Schema::getColumnListing($table));
        $soft = isset($colonnes['deleted_at']);
        $ajouts = $presents = 0;
        foreach ($lignes as $l) {
            if ($this->existe($table, $cles, $l, $soft)) { $presents++; continue; }
            $l = array_intersect_key($l, $colonnes);
            foreach ($l as $k => $v) if (is_array($v)) $l[$k] = json_encode($v);
            if (isset($colonnes['created_at'])) $l['created_at'] = $l['updated_at'] = now();
            DB::table($table)->insert($l);
            $ajouts++;
        }
        $this->bilan[$table] = [$ajouts, $presents];
    }

    private function organisations(array $lignes): void
    {
        $types = DB::table('typesorganisations')->whereNull('deleted_at')->get(['id', 'label'])
            ->mapWithKeys(fn($t) => [mb_strtolower($t->label) => $t->id]);
        $id = fn(string $label) => DB::table('organisations')->whereNull('deleted_at')
            ->whereRaw('LOWER(label) = ?', [mb_strtolower($label)])->value('id');
        $ajouts = $presents = 0;
        $nouvelles = [];
        foreach ($lignes as $o) {
            if ($id($o['label'])) { $presents++; continue; }
            $typeId = $types[mb_strtolower((string) $o['type'])] ?? null;
            if (!$typeId) { $this->command?->warn("  Organisation « {$o['label']} » ignorée : type « {$o['type']} » introuvable."); continue; }
            DB::table('organisations')->insert([
                'label' => $o['label'], 'introduction' => $o['introduction'], 'description' => $o['description'],
                'typesorganisation_id' => $typeId, 'statut' => $o['statut'] ?? 1,
                'chefs' => $o['responsable'] ? DB::table('users')->where('email', $o['responsable'])->value('id') : null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $nouvelles[] = $o;
            $ajouts++;
        }
        // Rattachement au parent une fois toutes les organisations créées (l'ordre du fichier n'importe pas)
        foreach ($nouvelles as $o) {
            if ($o['parent'] && ($parentId = $id($o['parent']))) {
                DB::table('organisations')->where('id', $id($o['label']))->update(['peres' => $parentId]);
            }
        }
        $this->bilan['organisations'] = [$ajouts, $presents];
    }

    private function utilisateurs(array $lignes): void
    {
        $rolesExistants = Role::pluck('name')->all();
        $ajouts = $presents = 0;
        foreach ($lignes as $u) {
            if (User::withTrashed()->whereRaw('LOWER(email) = ?', [mb_strtolower($u['email'])])->exists()) { $presents++; continue; }
            $matricule = $u['matricule'] && !User::withTrashed()->where('matricule', $u['matricule'])->exists() ? $u['matricule'] : null;
            // Insertion directe : l'empreinte du mot de passe est recopiée telle quelle (pas de re-hachage)
            $id = DB::table('users')->insertGetId([
                'name' => $u['name'], 'prenoms' => $u['prenoms'] ?? '', 'email' => $u['email'],
                'email_secondaire' => $u['email_secondaire'] ?? null, 'password' => $u['password'],
                'contact' => $u['contact'] ?? '', 'matricule' => $matricule, 'poste' => $u['poste'],
                'statut' => $u['statut'] ?? 1, 'must_change_password' => $u['must_change_password'] ?? true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $roles = array_values(array_intersect($u['roles'] ?? [], $rolesExistants));
            if ($roles) User::find($id)->syncRoles($roles);
            $ajouts++;
        }
        $this->bilan['users'] = [$ajouts, $presents];
    }
}
