<?php

namespace App\Models\Challenge;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Challenge d'adoption de la plateforme (affiché sous le titre « Les plus actifs »).
 * Barème hebdomadaire plafonné par action et par parcours (interne / ambassadeur), prix mensuels.
 */
class Challenge extends Model
{
    protected $fillable = ['nom', 'signature', 'debut', 'fin', 'actif', 'cagnotte', 'bareme', 'prix', 'regles', 'reglement', 'created_by'];

    protected $casts = [
        'debut' => 'date', 'fin' => 'date', 'actif' => 'boolean',
        'bareme' => 'array', 'prix' => 'array', 'regles' => 'array',
    ];

    private static array $courant = [];

    /** Challenge actif à une date (aujourd'hui par défaut). */
    public static function courant(?Carbon $jour = null): ?self
    {
        $j = ($jour ?? today())->toDateString();
        if (!array_key_exists($j, self::$courant)) {
            self::$courant[$j] = self::where('actif', true)->whereDate('debut', '<=', $j)->whereDate('fin', '>=', $j)->orderByDesc('debut')->first();
        }
        return self::$courant[$j];
    }

    /** Dernier challenge (en cours, sinon le plus récent) : pour l'affichage. */
    public static function affiche(): ?self
    {
        return self::courant() ?? self::where('actif', true)->orderByDesc('debut')->first();
    }

    public static function oublier(): void
    {
        self::$courant = [];
    }

    /** Créé à partir des valeurs de config/challenge.php. */
    public static function nouveau(Carbon $debut, ?User $par = null): self
    {
        $c = config('challenge');
        return self::create([
            'nom' => $c['nom'], 'signature' => $c['signature'], 'debut' => $debut->copy()->startOfDay(),
            'fin' => $debut->copy()->addMonthsNoOverflow($c['duree_mois'])->subDay(), 'actif' => true,
            'cagnotte' => $c['cagnotte'], 'bareme' => $c['bareme'], 'prix' => $c['prix'],
            'regles' => $c['regles'] + ['plafonds' => array_map(fn($p) => $p['plafond'], $c['parcours'])],
            'created_by' => $par?->id,
        ]);
    }

    public function action(string $code): ?array
    {
        return $this->bareme[$code] ?? null;
    }

    public function actionsDuParcours(string $parcours): array
    {
        return array_filter($this->bareme, fn($a) => $a['parcours'] === $parcours);
    }

    public function plafond(string $parcours): int
    {
        return (int) ($this->regles['plafonds'][$parcours] ?? config("challenge.parcours.$parcours.plafond"));
    }

    public function regle(string $cle)
    {
        return $this->regles[$cle] ?? config("challenge.regles.$cle");
    }

    public static function libelleParcours(string $parcours): string
    {
        return config("challenge.parcours.$parcours.libelle", $parcours);
    }

    /** Lundi de la semaine d'une date. */
    public static function semaine(Carbon $jour): Carbon
    {
        return $jour->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    /**
     * Semaines (lundis) d'un mois du challenge : une semaine appartient au mois de son jeudi
     * (chaque semaine compte dans un seul mois), limitée à la durée du challenge.
     */
    public function semainesDuMois(string $periode): array
    {
        $debut = Carbon::createFromFormat('Y-m-d', $periode.'-01')->startOfDay();
        $l = self::semaine($debut);
        if ($l->copy()->addDays(3)->month !== $debut->month) $l->addWeek();
        $res = [];
        for (; $l->copy()->addDays(3)->month === $debut->month; $l->addWeek()) {
            if ($l->copy()->addDays(6)->lt($this->debut) || $l->gt($this->fin)) continue;
            $res[] = $l->copy();
        }
        return $res;
    }

    /** Mois (AAAA-MM) couverts par le challenge. */
    public function mois(): array
    {
        $res = [];
        for ($m = $this->debut->copy()->startOfMonth(); $m->lte($this->fin); $m->addMonthNoOverflow()) {
            if ($this->semainesDuMois($m->format('Y-m'))) $res[] = $m->format('Y-m');
        }
        return $res;
    }

    /** Mois du challenge contenant une date (le mois du jeudi de sa semaine). */
    public static function periodeDe(Carbon $jour): string
    {
        return self::semaine($jour)->addDays(3)->format('Y-m');
    }

    public function participations() { return $this->hasMany(Participation::class); }
    public function missions() { return $this->hasMany(Mission::class); }
    public function points() { return $this->hasMany(Point::class); }
    public function declarations() { return $this->hasMany(Declaration::class); }
    public function palmares() { return $this->hasMany(Palmares::class); }
}
