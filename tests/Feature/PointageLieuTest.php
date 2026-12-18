<?php

use App\Models\Employee;
use App\Models\Pointage;
use App\Models\PointPointage;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    seedRoles();
    $this->withoutMiddleware(\App\Http\Middleware\RappelProfil::class);
    config(['pointage.intranet_ips' => [], 'pointage.tolerate_local' => false]);
    $this->travelTo(\Carbon\Carbon::parse('2026-12-16 07:00:00', 'UTC'));   // 8 h à Libreville
    $this->point = PointPointage::create(['nom' => 'Siège', 'latitude' => 0.4162, 'longitude' => 9.4673, 'rayon' => 200]);
});

function agent(array $attrs = [], bool $avecCompte = true): Employee
{
    static $n = 0; $n++;
    $u = $avecCompte ? User::factory()->create(['statut' => 1]) : null;
    $u?->assignRole('user');
    return Employee::create($attrs + ['user_id' => $u?->id, 'noms' => 'AGENT'.$n, 'prenoms' => 'Test', 'matricule' => 'LIEU-'.$n, 'email' => "lieu$n@test.local",
        'salaire_base' => 1, 'type_contrat' => 'CDI', 'date_embauche' => '2020-01-01', 'statut' => 1]);
}
function scanner($t, PointPointage $p) { return $t->get(route('pointage.point.fixe', $p->token))->assertRedirect(route('pointage.point.ici')); }
const SUR_PLACE = ['lat' => 0.4163, 'lng' => 9.4674, 'precision' => 20];
const LOIN = ['lat' => 0.45, 'lng' => 9.50, 'precision' => 20];

it('valide l\'arrivée et le départ sur place, à l\'heure locale, avec les bonnes heures', function () {
    $e = agent(); $this->actingAs($e->user);
    scanner($this, $this->point);
    $this->get(route('pointage.point.ici'))->assertOk()->assertSee('Siège')->assertSee($e->noms)->assertDontSee('Votre PIN');
    $this->post(route('pointage.point.pointer'), ['type' => 'entree'] + SUR_PLACE)->assertRedirect(route('pointage.point.ici'));
    $this->get(route('pointage.point.ici'))->assertSee('Arrivée enregistrée à 08:00');

    $this->travel(9)->hours();
    scanner($this, $this->point);
    $this->post(route('pointage.point.pointer'), ['type' => 'sortie'] + SUR_PLACE);
    $p = Pointage::where('employee_id', $e->id)->sole();
    expect($p->heure_entree)->toStartWith('08:00')->and($p->heure_sortie)->toStartWith('17:00')
        ->and((float) $p->h_normales)->toBe(8.0)->and((float) $p->h_sup)->toBe(1.0)
        ->and($p->statut)->toBe(1)->and($p->requires_validation_n1)->toBeFalse()
        ->and($p->controle_entree)->toBe('ok')->and($p->distance_entree)->toBeLessThan(50)->and($p->point_sortie_id)->toBe($this->point->id);
});

it('met à valider un pointage loin du lieu ou sans position, et prévient le supérieur une fois', function () {
    $chef = agent(); $a = agent(['superieur_hierarchique' => $chef->id]); $b = agent(['superieur_hierarchique' => $chef->id]);
    foreach ([[$a, LOIN, 'loin'], [$b, [], 'absente']] as [$e, $position, $etat]) {
        $this->actingAs($e->user); scanner($this, $this->point);
        $this->post(route('pointage.point.pointer'), ['type' => 'entree'] + $position);
        $p = Pointage::where('employee_id', $e->id)->sole();
        expect($p->statut)->toBe(0)->and($p->requires_validation_n1)->toBeTrue()->and($p->controle_entree)->toBe($etat);
    }
    expect($chef->user->notifications()->count())->toBe(1);
    $this->actingAs($chef->user)->get(route('pointage.validation-n1'))->assertOk()->assertSee($a->noms)->assertSee('position non communiquée');
    $this->post(route('pointage.validation-n1.action', Pointage::where('employee_id', $a->id)->sole()), ['decision' => 'approuve'])->assertRedirect();
    expect(Pointage::where('employee_id', $a->id)->sole()->statut)->toBe(1);
    $this->actingAs($b->user)->post(route('pointage.validation-n1.action', Pointage::where('employee_id', $b->id)->sole()), ['decision' => 'approuve'])->assertForbidden();
});

it('ne vérifie pas la position quand le point ne le demande pas', function () {
    $this->point->update(['controle_position' => false]);
    $e = agent(); $this->actingAs($e->user); scanner($this, $this->point);
    $this->post(route('pointage.point.pointer'), ['type' => 'entree']);
    expect(Pointage::where('employee_id', $e->id)->sole()->statut)->toBe(1);
});

it('ignore un second scan dans les 5 minutes et refuse une seconde arrivée', function () {
    $e = agent(); $this->actingAs($e->user); scanner($this, $this->point);
    $this->post(route('pointage.point.pointer'), ['type' => 'entree'] + SUR_PLACE);
    $this->travel(2)->minutes(); scanner($this, $this->point);
    $this->post(route('pointage.point.pointer'), ['type' => 'sortie'] + SUR_PLACE);
    expect(Pointage::where('employee_id', $e->id)->sole()->heure_sortie)->toBeNull();
    $this->travel(1)->hours(); scanner($this, $this->point);
    $this->post(route('pointage.point.pointer'), ['type' => 'entree'] + SUR_PLACE);
    expect(Pointage::where('employee_id', $e->id)->sole()->heure_entree)->toStartWith('08:00');
});

it('enregistre un départ sans arrivée, à valider', function () {
    $e = agent(); $this->actingAs($e->user); scanner($this, $this->point);
    $this->post(route('pointage.point.pointer'), ['type' => 'sortie'] + SUR_PLACE);
    $p = Pointage::where('employee_id', $e->id)->sole();
    expect($p->heure_entree)->toBeNull()->and($p->requires_validation_n1)->toBeTrue()->and((float) $p->h_normales)->toBe(0.0);
});

it('permet de pointer sans être connecté avec matricule et PIN', function () {
    $e = agent(['pointage_pin' => '4821'], false);
    scanner($this, $this->point);
    $this->get(route('pointage.point.ici'))->assertSee('Votre matricule');
    $this->post(route('pointage.point.pointer'), ['type' => 'entree', 'matricule' => $e->matricule, 'pin' => '0000'] + SUR_PLACE)->assertSessionHasErrors('pin');
    expect(session()->getOldInput('pin'))->toBeNull()->and(Pointage::where('employee_id', $e->id)->count())->toBe(0);
    $this->post(route('pointage.point.pointer'), ['type' => 'entree', 'matricule' => $e->matricule, 'pin' => '4821'] + SUR_PLACE)->assertRedirect();
    expect(Pointage::where('employee_id', $e->id)->sole()->statut)->toBe(1);
});

it('bloque les essais de PIN répétés', function () {
    $e = agent(['pointage_pin' => '4821'], false); scanner($this, $this->point);
    for ($i = 0; $i < 5; $i++) $this->post(route('pointage.point.pointer'), ['type' => 'entree', 'matricule' => $e->matricule, 'pin' => '0000']);
    $this->post(route('pointage.point.pointer'), ['type' => 'entree', 'matricule' => $e->matricule, 'pin' => '4821']);
    expect(Pointage::where('employee_id', $e->id)->count())->toBe(0);
});

it('refuse de pointer sans scan, ou avec un scan trop ancien', function () {
    $e = agent(); $this->actingAs($e->user);
    $this->post(route('pointage.point.pointer'), ['type' => 'entree'] + SUR_PLACE)->assertStatus(410);
    scanner($this, $this->point); $this->travel(11)->minutes();
    $this->post(route('pointage.point.pointer'), ['type' => 'entree'] + SUR_PLACE)->assertStatus(410);
    expect(Pointage::where('employee_id', $e->id)->count())->toBe(0);
});

it('renouvelle le QR de l\'écran et refuse un QR périmé ou falsifié', function () {
    $r = $this->getJson(route('pointage.point.ecran.qr', $this->point->ecran_token))->assertOk()->assertJsonPath('heure', '2026-12-16T08:00:00');
    expect($r->json('image'))->toStartWith('data:image/png;base64,');
    $url = $this->point->urlMomentanee();
    $this->get($url)->assertRedirect(route('pointage.point.ici'));
    $this->travel(31)->seconds(); expect($this->point->urlMomentanee())->not->toBe($url);
    $this->get($url)->assertRedirect();
    $this->travel(2)->minutes(); $this->get($url)->assertStatus(410);
    $this->get(route('pointage.point.momentane', [$this->point->id, PointPointage::creneauActuel(), str_repeat('a', 24)]))->assertStatus(410);
    $this->get(route('pointage.point.ecran', $this->point->ecran_token))->assertOk()->assertSee('Siège');
});

it('invalide les anciens QR après remplacement, fermeture ou désactivation', function () {
    actingAsSuperAdmin();
    $ancien = $this->point->token; $ecran = $this->point->ecran_token; $signe = $this->point->urlMomentanee();
    $this->post(route('rh.pointages.points.remplacer-qr', $this->point))->assertRedirect();
    $this->get(route('pointage.point.fixe', $ancien))->assertNotFound();
    $this->post(route('rh.pointages.points.remplacer-ecran', $this->point))->assertRedirect();
    $this->get(route('pointage.point.ecran', $ecran))->assertNotFound(); $this->get($signe)->assertStatus(410);
    $p = $this->point->fresh(); $p->update(['qr_imprime_actif' => false]);
    $this->get(route('pointage.point.fixe', $p->token))->assertStatus(410); $this->get($p->urlMomentanee())->assertRedirect();
    $p->update(['actif' => false]); $this->get($p->urlMomentanee())->assertStatus(410);
});

it('laisse la RH créer, imprimer et suivre', function () {
    actingAsSuperAdmin();
    $this->post(route('rh.pointages.points.store'), ['nom' => 'Antenne', 'rayon' => 100, 'actif' => 1, 'qr_imprime_actif' => 1, 'controle_position' => 1])->assertSessionHasErrors('latitude');
    $this->post(route('rh.pointages.points.store'), ['nom' => 'Antenne', 'rayon' => 100, 'actif' => 1, 'qr_imprime_actif' => 1])->assertSessionHasNoErrors();
    $this->get(route('rh.pointages.points.index'))->assertOk()->assertSee('Antenne')->assertDontSee('Aucun point');
    $this->get(route('rh.pointages.points.create'))->assertOk(); $this->get(route('rh.pointages.points.edit', $this->point))->assertOk();
    foreach (['a4', 'a5', 'etiquettes'] as $f) {
        expect($this->get(route('rh.pointages.points.imprimer', ['point' => $this->point, 'format' => $f]))->assertOk()->getContent())->toStartWith('%PDF');
    }
    expect($this->get(route('rh.pointages.points.imprimer-tous'))->assertOk()->getContent())->toStartWith('%PDF');
    expect($this->get(route('rh.pointages.points.image', $this->point))->assertOk()->getContent())->toStartWith("\x89PNG");

    $present = agent(); $absent = agent();
    Pointage::create(['employee_id' => $present->id, 'date' => '2026-12-16', 'heure_entree' => '08:00:00', 'mode_pointage' => 'qr_generique', 'statut' => 1, 'point_entree_id' => $this->point->id, 'controle_entree' => 'ok', 'distance_entree' => 12]);
    $this->get(route('rh.pointages.suivi'))->assertOk()->assertSee($present->noms)->assertSee($absent->noms)->assertSee('à 12 m');
    $this->get(route('rh.pointages.suivi', ['etat' => 'present']))->assertSee($present->noms)->assertDontSee($absent->noms);
    foreach (['rh.pointages.index', 'pointage.validation-n1'] as $r) $this->get(route($r))->assertOk();
    $this->get(route('rh.employees.show', $present))->assertOk()->assertSee('Définir le PIN');
    $this->post(route('rh.employees.pointage-pin', $present), ['pin' => '1234'])->assertSessionHasErrors('pin');
    $this->post(route('rh.employees.pointage-pin', $present), ['pin' => '4821'])->assertSessionHasNoErrors();
    expect(Hash::check('4821', $present->fresh()->pointage_pin))->toBeTrue();
});

it('réserve la gestion et le suivi à la RH', function () {
    // Rôle agent de production (droits:agent) : seulement les droits sur ses propres données
    $role = \Spatie\Permission\Models\Role::findByName('user');
    $role->revokePermissionTo(['read:paie', 'read:employee']);
    foreach (['read:paie:propre', 'read:employee:propre', 'update:employee:propre'] as $d) $role->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($d));
    $e = agent(); $this->actingAs($e->user);
    foreach (['rh.pointages.points.index', 'rh.pointages.points.create', 'rh.pointages.points.imprimer-tous', 'rh.pointages.suivi', 'rh.pointages.index'] as $r) $this->get(route($r))->assertForbidden();
    $this->post(route('rh.pointages.points.store'), ['nom' => 'X', 'rayon' => 100])->assertForbidden();
    // Son propre QR personnel contournerait le contrôle de la position
    $this->get(route('rh.pointages.qr.image', $e))->assertForbidden();
});

it('laisse l\'agent choisir son PIN et pointer depuis l\'intranet', function () {
    $e = agent(); $this->actingAs($e->user);
    $this->put(route('mon-profil.pin'), ['pin' => '4821', 'pin_confirmation' => '4822'])->assertSessionHasErrors('pin');
    $this->put(route('mon-profil.pin'), ['pin' => '4821', 'pin_confirmation' => '4821'])->assertSessionHasNoErrors();
    expect(Hash::check('4821', $e->fresh()->pointage_pin))->toBeTrue();
    $this->get(route('mon-profil.index'))->assertOk()->assertSee('PIN de pointage');
    $this->get(route('dashboard'))->assertOk()->assertSee('Pointer mon arrivée');
    $this->get(route('pointage.self'))->assertOk();
    $this->post(route('pointage.self.pointer'), ['type' => 'entree'])->assertRedirect();
    expect(Pointage::where('employee_id', $e->id)->sole()->requires_validation_n1)->toBeTrue();
    $this->get(route('dashboard'))->assertSee('Arrivé à 08:00');
});
