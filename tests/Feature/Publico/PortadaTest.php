<?php

use App\Models\Noticia;
use App\Models\User;

test('una noticia publicada se puede leer desde la portada sin iniciar sesión', function () {
    $noticia = Noticia::create(['titulo' => 'Asamblea del barrio', 'contenido' => 'La reunión será en la sede.', 'autor' => 'Directiva']);
    $this->get('/')->assertOk()->assertSee(route('noticias.show', $noticia));
    $this->get(route('noticias.index'))->assertOk()->assertSee($noticia->titulo);
    $this->get(route('noticias.show', $noticia))->assertOk()->assertSee($noticia->contenido);
});

test('presidente y secretario pueden publicar con su nombre', function (string $rol) {
    $autor = User::factory()->create(['role' => $rol]);
    $datos = ['titulo' => 'Asamblea del barrio', 'contenido' => 'La reunión será en la sede.'];
    $this->actingAs($autor)->post(route('noticias.store'), $datos)->assertRedirect(route('noticias.gestion'));
    $this->assertDatabaseHas('noticias', $datos + ['autor' => $autor->name]);
})->with(['presidente', 'secretario']);

test('los demás roles no pueden publicar noticias', function (string $rol) {
    $this->actingAs(User::factory()->create(['role' => $rol]))->post(route('noticias.store'), [
        'titulo' => 'Asamblea del barrio', 'contenido' => 'La reunión será en la sede.',
    ])->assertForbidden();
    $this->assertDatabaseCount('noticias', 0);
})->with(['vecino', 'tesorero', 'admin']);
