<?php

namespace App\Services;

use App\Models\Affilie;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * « Mon profil » : fiche RH du collaborateur et niveau de complétude de son profil.
 * Éléments obligatoires : photo (non refusée), email secondaire, contact en cas d'urgence.
 */
class Profil
{
    /** Fiche RH du collaborateur : existante, rattachée (même email ou matricule), ou créée. */
    public static function employe(User $u, bool $creer = true): ?Employee
    {
        if ($u->employee) return $u->employee;
        if (!$creer) {
            $e = self::ficheCorrespondante($u);
            if ($e) { $e->update(['user_id' => $u->id]); $u->setRelation('employee', $e); }
            return $e;
        }
        return self::ficheEmploye($u)[0];
    }

    /** Fiche sans compte portant le même email ou le même matricule que le compte. */
    public static function ficheCorrespondante(User $u): ?Employee
    {
        return Employee::query()->whereNull('user_id')->where(function ($q) use ($u) {
            $q->whereRaw('lower(email) = ?', [mb_strtolower($u->email)]);
            if ($u->matricule) $q->orWhere('matricule', $u->matricule);
        })->orderBy('id')->first();
    }

    /**
     * Lie le compte à sa fiche employé : la fiche déjà liée, sinon une fiche sans compte au même email
     * ou matricule, sinon une fiche créée à partir du compte.
     * @return array{0: Employee, 1: 'existante'|'rattachee'|'creee'}
     */
    public static function ficheEmploye(User $u): array
    {
        if ($e = $u->employee()->first()) return [$u->setRelation('employee', $e)->employee, 'existante'];
        if ($e = self::ficheCorrespondante($u)) {
            $e->update(['user_id' => $u->id]);
            return [$u->setRelation('employee', $e)->employee, 'rattachee'];
        }
        // Matricule déjà porté par une autre fiche (liée à un autre compte) : fiche créée sans matricule
        $matricule = $u->matricule && !Employee::query()->where('matricule', $u->matricule)->exists() ? $u->matricule : null;
        $e = Employee::create([
            'user_id' => $u->id, 'noms' => $u->name, 'prenoms' => $u->prenoms ?: '-', 'email' => $u->email,
            'contact' => $u->contact ?: null, 'matricule' => $matricule, 'poste' => $u->poste,
            'date_naissance' => $u->date_naissance, 'date_embauche' => $u->date_embauche, 'statut' => 1,
        ]);
        return [$u->setRelation('employee', $e)->employee, 'creee'];
    }

    /** Contacts d'urgence du collaborateur (affiliés RH marqués). */
    public static function contactsUrgence(User $u)
    {
        $e = $u->employee;
        return $e ? Affilie::where('employee_id', $e->id)->where('contact_urgence', true)->orderBy('id')->get() : collect();
    }

    /** Éléments obligatoires manquants, mis en cache pour le bandeau affiché sur chaque page. */
    public static function manquantsEnCache(User $u): array
    {
        return Cache::remember(self::cle($u), 600, fn() => self::completude($u)['manquants']);
    }

    public static function oublier(User|int $u): void
    {
        Cache::forget(self::cle($u));
    }

    private static function cle(User|int $u): string
    {
        return 'profil_manquants_'.($u instanceof User ? $u->id : $u);
    }

    /**
     * @return array{pourcentage:int, complet:bool, obligatoires_ok:bool, manquants:string[], elements:array}
     */
    public static function completude(User $u): array
    {
        $e = $u->employee;
        $urgence = $e ? Affilie::where('employee_id', $e->id)->where('contact_urgence', true)->whereNotNull('contact1')->exists() : false;
        $nbExp = $e ? $e->experiencesProfessionnelles()->count() : 0;
        $nbQualif = $e ? $e->qualifications()->count() : 0;
        $nbComp = $e ? $e->competences()->count() : 0;
        $photo = $u->profile_photo_path && $u->photo_statut !== 'refusee';

        $elements = [
            ['cle' => 'photo', 'libelle' => 'Photo de profil', 'poids' => 20, 'ok' => $photo, 'obligatoire' => true, 'ancre' => 'photo',
             'note' => $u->photo_statut === 'refusee' ? 'refusée : '.$u->photo_motif : ($u->photo_statut === 'en_attente' ? 'en attente de validation' : null)],
            ['cle' => 'email_secondaire', 'libelle' => 'Email secondaire', 'poids' => 15, 'ok' => (bool) $u->email_secondaire, 'obligatoire' => true, 'ancre' => 'coordonnees'],
            ['cle' => 'urgence', 'libelle' => "Contact en cas d'urgence", 'poids' => 20, 'ok' => $urgence, 'obligatoire' => true, 'ancre' => 'urgence'],
            ['cle' => 'telephone', 'libelle' => 'Téléphone', 'poids' => 5, 'ok' => (bool) $u->contact, 'obligatoire' => false, 'ancre' => 'coordonnees'],
            ['cle' => 'adresse', 'libelle' => 'Adresse', 'poids' => 5, 'ok' => (bool) $e?->adresse, 'obligatoire' => false, 'ancre' => 'coordonnees'],
            ['cle' => 'identite', 'libelle' => 'Informations personnelles', 'poids' => 10, 'obligatoire' => false, 'ancre' => 'identite',
             'ok' => $e && $e->sexe && ($e->date_naissance || $u->date_naissance) && $e->lieu_naissance && $e->nationalite && $e->situation_matrimoniale],
            ['cle' => 'presentation', 'libelle' => 'Présentation', 'poids' => 5, 'ok' => (bool) trim((string) $u->bio), 'obligatoire' => false, 'ancre' => 'identite'],
            ['cle' => 'experience', 'libelle' => 'Expérience professionnelle', 'poids' => 10, 'ok' => $nbExp > 0, 'obligatoire' => false, 'ancre' => 'experiences'],
            ['cle' => 'qualification', 'libelle' => 'Qualifications', 'poids' => 5, 'ok' => $nbQualif > 0, 'obligatoire' => false, 'ancre' => 'qualifications'],
            ['cle' => 'competence', 'libelle' => 'Compétences', 'poids' => 5, 'ok' => $nbComp > 0, 'obligatoire' => false, 'ancre' => 'competences'],
        ];
        $pct = (int) array_sum(array_map(fn($x) => $x['ok'] ? $x['poids'] : 0, $elements));
        $manquantsObl = array_values(array_map(fn($x) => $x['libelle'], array_filter($elements, fn($x) => $x['obligatoire'] && !$x['ok'])));
        return ['pourcentage' => $pct, 'complet' => $pct >= 100, 'obligatoires_ok' => !$manquantsObl, 'manquants' => $manquantsObl, 'elements' => $elements];
    }
}
