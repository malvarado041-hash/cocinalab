<?php

namespace App\Http\Controllers;

use App\Models\Ingrediente;
use App\Models\Receta;
use App\Models\RecetaImagen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RecetaController extends Controller
{
    public function imagen(RecetaImagen $imagen)
    {
        abort_unless(Storage::disk('public')->exists($imagen->path), 404);

        return Storage::disk('public')->response($imagen->path);
    }

    private array $excluir = ['agua', 'aceite', 'aceite de oliva', 'sal', 'pimienta', 'azucar', 'canela', 'cebolla blanca', 'cebolla morada', 'cilantro', 'diente ajo', 'diente de ajo', 'ajo en polvo', 'chile serrano', 'chiles serranos', 'pan de caja', 'pan integral', 'tomate rojo', 'tomate verde', 'salsa al gusto', 'aderezo cesar', 'oregano', 'soja', 'arvejas', 'ciabatta', 'jugo de limon', 'vinagre balsamico', 'mayonesa'];

    // Ingredientes por tipo
    public function index()
    {
        $tipos = ['Desayuno', 'Comida', 'Cena', 'Postre'];
        $ingredientesPorTipo = [];
        foreach ($tipos as $tipo) {
            $ings = $this->ingredientesPorTipo($tipo);
            if ($ings->isNotEmpty()) {
                $ingredientesPorTipo[$tipo] = $ings;
            }
        }

        // Catálogo en tarjetas con imagen, agrupado por tipo.
        $catalogoPorTipo = [];
        foreach ($tipos as $tipo) {
            $catalogoPorTipo[$tipo] = Receta::with('imagenes')
                ->where('TipoC', $tipo)
                ->orderBy('Nombre')
                ->take(12)
                ->get();
        }
        $catalogoPorTipo = array_filter($catalogoPorTipo, fn ($c) => $c->isNotEmpty());

        return view('recetas.index', compact('ingredientesPorTipo', 'catalogoPorTipo'));
    }

    private function ingredientesPorTipo(string $tipo)
    {
        return Ingrediente::select('ingredientes.Nombre')
            ->distinct()
            ->join('receta_ingrediente as ri', 'ingredientes.id', '=', 'ri.ingrediente_id')
            ->join('recetas as r', 'r.id', '=', 'ri.receta_id')
            ->where('r.TipoC', $tipo)
            ->whereNotIn('ingredientes.Nombre', $this->excluir)
            ->orderBy('ingredientes.Nombre')
            ->pluck('Nombre');
    }

    // Filtrar
    public function filtrar(Request $request)
    {
        $data = $request->validate([
            'tipo' => 'required|string',
            'ingrediente' => 'required|string',
        ]);

        $recetas = Receta::select('recetas.id', 'recetas.Nombre', 'recetas.TipoC')
            ->distinct()
            ->with('imagenes')
            ->join('receta_ingrediente as ri', 'recetas.id', '=', 'ri.receta_id')
            ->join('ingredientes as i', 'ri.ingrediente_id', '=', 'i.id')
            ->where('recetas.TipoC', $data['tipo'])
            ->where('i.Nombre', $data['ingrediente'])
            ->orderBy('recetas.Nombre')
            ->get();

        return view('recetas.filtrar', [
            'tipo' => $data['tipo'],
            'ingrediente' => $data['ingrediente'],
            'recetas' => $recetas,
        ]);
    }

    // Detalle / buscar
    public function show(Request $request)
    {
        $receta = null;
        if ($request->filled('id') && is_numeric($request->query('id'))) {
            $receta = Receta::with(['imagenes', 'ingredientes.almacenProducto'])->find((int) $request->query('id'));
        } elseif ($request->filled('buscar') && trim($request->query('buscar')) !== '') {
            $buscar = trim($request->query('buscar'));
            $request->validate(['buscar' => 'required|string|max:100']);
            $recetas = Receta::with('imagenes')->where('Nombre', 'like', "%{$buscar}%")->orderBy('Nombre')->get();

            return view('recetas.buscar', compact('recetas', 'buscar'));
        } else {
            abort(400, 'ID de receta no proporcionado.');
        }

        if (! $receta) {
            abort(404, 'No se encontró la receta.');
        }

        $costo = $receta->costoEstimado();

        return view('recetas.show', compact('receta', 'costo'));
    }
}
