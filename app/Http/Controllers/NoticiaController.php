<?php

namespace App\Http\Controllers;

use App\Models\Noticia;
use Illuminate\Http\Request;

class NoticiaController extends Controller
{
    public function index()
    {
        return view('noticias.index', [
            'noticias' => Noticia::latest('id')->paginate(10),
        ]);
    }

    public function panel()
    {
        return view('noticias.panel', ['noticias' => Noticia::latest('id')->paginate(10)]);
    }

    public function show(Noticia $noticia)
    {
        return view('noticias.show', compact('noticia'));
    }

    public function gestion()
    {
        return view('noticias.gestion', [
            'noticias' => Noticia::latest('id')->paginate(10),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'contenido' => ['required', 'string', 'max:20000'],
        ]);
        $datos['autor'] = $request->user()->name;

        Noticia::create($datos);

        return redirect()->route('noticias.gestion')->with('status', 'Noticia publicada en la portada.');
    }
}
