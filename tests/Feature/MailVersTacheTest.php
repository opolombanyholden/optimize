<?php

use App\Models\Intranet\MailCompte;
use App\Models\Intranet\MailSuivi;
use App\Models\Intranet\Priorite;
use App\Models\Intranet\Tache;
use App\Services\Mail\BoiteMail;
use App\Services\Mail\MailException;
use Illuminate\Support\Facades\Storage;

/** Boîte mail simulée : aucun serveur IMAP. */
class BoiteMailFactice extends BoiteMail
{
    public static array $mail = [];
    public static array $contenus = [];
    public static bool $panne = false;

    public function lire(string $dossier, int $uid, bool $marquerLu = true): array
    {
        if (self::$panne) throw new MailException('Serveur injoignable.');
        return self::$mail;
    }

    public function dossiers(): array { return []; }

    public function pieces(string $dossier, int $uid, array $parties): array
    {
        return array_intersect_key(self::$contenus, array_flip($parties));
    }
}

beforeEach(function () {
    $this->withoutMiddleware(\App\Http\Middleware\RappelProfil::class);   // rappel « complétez votre profil » à la première page
    Storage::fake('public');
    app()->bind(BoiteMail::class, fn($app, $p) => new BoiteMailFactice($p['compte']));
    foreach (['Basse', 'Normal', 'Haute', 'Urgente'] as $l) Priorite::firstOrCreate(['libelle' => $l], ['couleur' => '#000000']);

    $this->user = actingAsSuperAdmin();
    $this->compte = compteMail($this->user->id);
    $adr = fn($n, $e) => ['nom' => $n, 'email' => $e];
    BoiteMailFactice::$panne = false;
    BoiteMailFactice::$mail = [
        'uid' => 7, 'dossier' => 'INBOX', 'sujet' => 'RE: Fwd: Devis climatisation',
        'de' => [$adr('Paul Client', 'paul@exemple.test')], 'repondre_a' => [], 'a' => [$adr('', 'moi@exemple.test')], 'cc' => [],
        'date' => now(), 'message_id' => '<abc@exemple.test>', 'references' => null, 'en_reponse_a' => null,
        'html' => null, 'texte' => "Bonjour,\n\nMerci de chiffrer <script>alert(1)</script> le lot 2.", 'suivi' => false,
        'pieces' => [
            ['partie' => '2', 'nom' => 'plan.txt', 'mime' => 'text/plain', 'taille' => 12],
            ['partie' => '3', 'nom' => 'notes.txt', 'mime' => 'text/plain', 'taille' => 12],
            ['partie' => '4', 'nom' => 'virus.php', 'mime' => 'text/plain', 'taille' => 12],
        ],
    ];
    BoiteMailFactice::$contenus = [
        '2' => ['plan.txt', 'text/plain', 'contenu plan'],
        '3' => ['notes.txt', 'text/plain', 'contenu notes'],
        '4' => ['virus.php', 'text/plain', '<?php echo 1;'],
    ];
    $this->origine = ['mail_compte' => $this->compte->id, 'mail_uid' => 7, 'mail_dossier' => 'INBOX'];
});

function compteMail(int $userId): MailCompte
{
    return MailCompte::create(['nom' => 'Pro', 'email' => 'moi@exemple.test', 'protocole' => 'imap', 'serveur_entrant' => 'x', 'port_entrant' => 993,
        'serveur_sortant' => 'x', 'port_sortant' => 465, 'identifiant' => 'moi@exemple.test', 'mot_de_passe' => 'x', 'user_id' => $userId]);
}

it('affiche le bouton de conversion sur le mail', function () {
    $this->get(route('intranet.mails.show', ['compte' => $this->compte->id, 'uid' => 7, 'dossier' => 'INBOX']))
        ->assertOk()->assertSee('Convertir en tâche');
});

it('préremplit le formulaire sans rien créer', function () {
    $avant = Tache::count();
    $r = $this->get(route('intranet.taches.create', $this->origine))->assertOk()
        ->assertSee('value="Devis climatisation"', false)->assertSee('plan.txt')->assertSee('type de fichier non accepté')
        ->assertDontSee('<script>alert(1)</script>', false);
    $t = $r->viewData('tache');
    expect($t->responsable_id)->toBe($this->user->id)->and($t->description)->toContain('Paul Client')->toContain('lot 2');
    expect(Tache::count())->toBe($avant);
    expect(MailSuivi::count())->toBe(0);
});

it('extrait le texte d\'un mail en HTML seul', function () {
    BoiteMailFactice::$mail['texte'] = null;
    BoiteMailFactice::$mail['html'] = "<html><head><title>T</title><style>p{color:red}</style></head><body><p>Ligne\nune</p><img src=\"https://x.test/p.png\"><p>Ligne deux</p></body></html>";
    $d = $this->get(route('intranet.taches.create', $this->origine))->assertOk()->viewData('tache')->description;
    expect($d)->toContain('Ligne une')->toContain('Ligne deux')->not->toContain('color:red')->not->toContain('<img');
});

it('crée la tâche, copie les pièces choisies et lie le mail', function () {
    $this->post(route('intranet.taches.store'), $this->origine + ['titre' => 'Chiffrer', 'mail_pieces' => ['2']])
        ->assertSessionHasNoErrors()->assertSessionMissing('error')->assertRedirect();
    $t = Tache::where('titre', 'Chiffrer')->firstOrFail();
    expect($t->piecesJointes()->pluck('nom_original')->all())->toBe(['plan.txt']);
    Storage::disk('public')->assertExists($t->piecesJointes()->first()->chemin);
    $s = MailSuivi::sole();
    expect($s->statut)->toBe('a_traiter')->and($s->sens)->toBe('recu')->and($s->liens()->sole()->liable_id)->toBe($t->id);
    $this->get(route('intranet.taches.show', $t))->assertOk()->assertSee('RE: Fwd: Devis climatisation');
    $this->get(route('intranet.taches.create', $this->origine))->assertSee('Ce mail est déjà lié à');
});

it('reprend puis conserve le classement existant', function () {
    $s = MailSuivi::create(['compte_id' => $this->compte->id, 'user_id' => $this->user->id, 'message_id' => '<abc@exemple.test>', 'sujet' => 'x', 'sens' => 'recu',
        'priorite' => 'haute', 'statut' => 'traite', 'echeance' => '2027-01-15', 'note' => 'N', 'confidentiel' => true]);
    $t = $this->get(route('intranet.taches.create', $this->origine))->assertSee('classé confidentiel')->viewData('tache');
    expect($t->priorite->libelle)->toBe('Haute')->and($t->date_fin->toDateString())->toBe('2027-01-15');
    $this->post(route('intranet.taches.store'), $this->origine + ['titre' => 'Chiffrer']);
    $s->refresh();
    expect([$s->priorite, $s->statut, $s->note, $s->confidentiel])->toBe(['haute', 'traite', 'N', true])->and($s->liens()->count())->toBe(1);
});

it('refuse une pièce dangereuse mais garde la tâche', function () {
    $this->post(route('intranet.taches.store'), $this->origine + ['titre' => 'Chiffrer', 'mail_pieces' => ['4', '3']])->assertSessionHas('error');
    expect(Tache::where('titre', 'Chiffrer')->sole()->piecesJointes()->pluck('nom_original')->all())->toBe(['notes.txt']);
});

it('crée la tâche même si la boîte est injoignable', function () {
    BoiteMailFactice::$panne = true;
    $this->post(route('intranet.taches.store'), $this->origine + ['titre' => 'Chiffrer', 'mail_pieces' => ['2']])->assertSessionHas('error')->assertSessionHas('success');
    expect(Tache::where('titre', 'Chiffrer')->count())->toBe(1);
    $this->get(route('intranet.taches.create', $this->origine))->assertRedirect()->assertSessionHas('error');
});

it('interdit de convertir le mail d\'un autre', function () {
    $autre = compteMail(\App\Models\User::factory()->create()->id);
    $o = ['mail_compte' => $autre->id] + $this->origine;
    $this->get(route('intranet.taches.create', $o))->assertForbidden();
    $this->post(route('intranet.taches.store'), $o + ['titre' => 'Vol'])->assertForbidden();
    expect(Tache::where('titre', 'Vol')->exists())->toBeFalse();
});

it('laisse la création ordinaire inchangée', function () {
    $this->get(route('intranet.taches.create'))->assertOk()->assertDontSee('À partir du mail');
    $this->post(route('intranet.taches.store'), ['titre' => 'Ordinaire'])->assertSessionHas('success', 'Tâche créée.');
});
