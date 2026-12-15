<?php

use App\Models\Intranet\Idee;
use App\Models\Intranet\Note;
use App\Models\Intranet\WikiCategorie;
use App\Support\HtmlSur;
use App\Support\TexteRiche;

beforeEach(function () {
    $this->withoutMiddleware(\App\Http\Middleware\RappelProfil::class);
    $this->user = actingAsSuperAdmin();
});

it('garde la mise en forme de l\'éditeur et retire le code dangereux', function () {
    $html = (string) HtmlSur::contenu(
        '<h2 style="text-align: center;">Titre</h2><p><span style="color: #ff0000; font-size: 14pt;">rouge</span></p>'
        .'<table style="border-collapse: collapse;"><tbody><tr><td style="border: 1px solid #000000;">A</td></tr></tbody></table>'
        .'<hr style="page-break-after: always;"><script>alert(1)</script><img src="x" onerror="alert(2)"><a href="javascript:alert(3)">lien</a>');

    expect($html)->toContain('text-align')->toContain('font-size')->toContain('<table')->toContain('page-break-after')
        ->not->toContain('<script')->not->toContain('onerror')->not->toContain('javascript:');
});

it('affiche les anciens textes simples avec leurs retours à la ligne', function () {
    expect(TexteRiche::html("Ligne 1\nSi a < b & c"))->toContain('<br')->toContain('&lt; b &amp; c')
        ->and(TexteRiche::html(null))->toBe('')
        ->and(TexteRiche::html('<p>ok</p><script>alert(1)</script>'))->toContain('<p>ok</p>')->not->toContain('script');
});

it('donne un texte sans balise pour les listes', function () {
    expect(TexteRiche::texte('<p>Un</p><p><strong>Deux</strong>&nbsp;&amp; trois</p>'))->toBe('Un Deux & trois')
        ->and(TexteRiche::texte('<p>'.str_repeat('a', 50).'</p>', 10))->toBe('aaaaaaaaaa...');
});

it('compte le texte visible et non les balises d\'une idée', function () {
    $this->post(route('intranet.idees.store'), ['titre' => 'Courte', 'description' => '<p><strong><em><u>Trop court</u></em></strong></p>'])
        ->assertSessionHasErrors('description');
    expect(Idee::where('titre', 'Courte')->exists())->toBeFalse();

    $this->post(route('intranet.idees.store'), ['titre' => 'Assez longue', 'description' => '<p>Installer des <strong>bacs de tri</strong> à chaque étage du siège.</p><script>alert(1)</script>'])
        ->assertSessionHasNoErrors();
    $idee = Idee::where('titre', 'Assez longue')->firstOrFail();
    expect($idee->description)->toContain('<strong>bacs de tri</strong>')->not->toContain('<script');
    $this->get(route('intranet.idees.show', $idee))->assertOk()->assertSee('<strong>bacs de tri</strong>', false);
});

it('enregistre une note mise en forme et lui ajoute une transcription', function () {
    $note = Note::create(['user_id' => $this->user->id, 'titre' => 'Réunion', 'contenu' => '']);
    $this->putJson(route('intranet.bloc-notes.notes.update', $note), ['contenu' => '<h2>Ordre du jour</h2><ul><li data-list="checked">Budget</li></ul><script>alert(1)</script>'])->assertOk();
    expect($note->fresh()->contenu)->toContain('<h2>Ordre du jour</h2>')->toContain('data-list="checked"')->not->toContain('<script');

    $this->postJson(route('intranet.bloc-notes.notes.transcription', $note), ['entete' => 'Discussion', 'lignes' => ['Bonjour <à tous>']])->assertOk();
    expect($note->fresh()->contenu)->toContain('Ordre du jour')->toContain('<strong>Discussion</strong>')->toContain('&lt;à tous&gt;');
});

it('nettoie les champs passés du texte simple au texte mis en forme', function () {
    $c = WikiCategorie::create(['nom' => 'Cat éditeur', 'slug' => 'cat-editeur-test', 'description' => '<p onclick="x()">Bon</p><iframe src="https://exemple.test"></iframe>']);
    expect($c->fresh()->description)->toContain('Bon')->not->toContain('onclick')->not->toContain('iframe');
});

it('charge l\'éditeur dans les formulaires', function (string $route, string $type) {
    $this->get(route($route))->assertOk()->assertSee('data-editeur="'.$type.'"', false)->assertSee('js/editeur.js', false);
})->with([
    'courrier'   => ['intranet.courriers.create', 'document'],
    'wiki'       => ['intranet.wiki.create', 'document'],
    'tâche'      => ['intranet.taches.create', 'standard'],
    'idée'       => ['intranet.idees.create', 'compact'],
    'bloc-notes' => ['intranet.bloc-notes.index', 'note'],
]);
