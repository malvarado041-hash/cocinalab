<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class SistemaController extends Controller
{
    public function index()
    {
        DB::connection()->getPdo();
        $respaldos = collect(File::exists(storage_path('app/private/backups')) ? File::files(storage_path('app/private/backups')) : [])
            ->filter(fn ($f) => $f->getExtension() === 'sql')->map(fn ($f) => ['nombre' => $f->getFilename(), 'fecha' => date('Y-m-d H:i', $f->getMTime())])->values();
        return view('admin.restaurante.sistemas', ['usuarios' => DB::table('users')->whereNull('deleted_at')->where('status', 'pendiente')->count(), 'respaldos' => $respaldos]);
    }
}
