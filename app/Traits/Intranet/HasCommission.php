<?php

namespace App\Traits\Intranet;

use App\Models\Intranet\Jalon;
use App\Models\Intranet\ProjetCommission;
use App\Models\Intranet\ProjetPhase;
use App\Models\Intranet\Tache;
use App\Services\Notifier;

/** Élément de projet (phase, jalon, tâche) qui peut être confié à une commission du même projet. */
trait HasCommission
{
    protected static function bootHasCommission(): void
    {
        // Une commission ne sert que dans son projet
        static::saving(function ($m) {
            if ($m->commission_id && (!$m->exists || $m->isDirty(['commission_id', 'projet_id', 'phase_id']))) {
                $projet = $m->projet_id ?? ($m instanceof Tache ? ProjetPhase::whereKey($m->phase_id)->value('projet_id') ?? Jalon::whereKey($m->jalon_id)->value('projet_id') : null);
                if (!$projet || !ProjetCommission::whereKey($m->commission_id)->where('projet_id', $projet)->exists()) $m->commission_id = null;
            }
        });
        static::saved(function ($m) {
            if ($m->commission_id && ($m->wasRecentlyCreated || $m->wasChanged('commission_id'))) {
                $m->load('commission.personnes');
                if (!$m->commission) return;
                Notifier::envoyer($m->commission->personnes, 'taches', [
                    'titre' => 'Confié à la commission '.$m->commission->nom.' : '.$m->libelleCommission(),
                    'corps' => $m->projet ? 'Projet '.$m->projet->nom.'.' : '',
                    'url' => $m->adresseCommission(),
                    'tag' => 'commission-'.$m->getTable().'-'.$m->getKey(),
                ]);
            }
        });
    }

    public function commission() { return $this->belongsTo(ProjetCommission::class, 'commission_id'); }

    public function libelleCommission(): string
    {
        return match (true) {
            $this instanceof ProjetPhase => 'phase « '.$this->nom.' »',
            $this instanceof Jalon       => 'jalon « '.$this->titre.' »',
            default                      => 'tâche « '.$this->titre.' »',
        };
    }

    public function adresseCommission(): string
    {
        return match (true) {
            $this instanceof ProjetPhase => route('projet.wbs.show', [$this->projet_id, $this]),
            $this instanceof Jalon       => route('projet.jalons.show', [$this->projet_id, $this]),
            default                      => route('intranet.taches.show', $this),
        };
    }
}
