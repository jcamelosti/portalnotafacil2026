<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcessoCertificado;
use App\Models\AcessoCertificadoLog;
use App\Services\CertificadoDigital\AcessoCertificadoService;
use Illuminate\Http\Request;

class AcessoCertificadoController extends Controller
{
    public function index(Request $request)
    {
        $cnpj = preg_replace('/\D/', '', (string) $request->query('cnpj'));
        $evento = (string) $request->query('evento');
        $evento = array_key_exists($evento, AcessoCertificadoLog::EVENTOS) ? $evento : '';

        $porCnpj = function ($query) use ($cnpj) {
            $query->where('cnpj', 'like', $cnpj . '%');
        };

        return view('admin.acessos-certificado.index', [
            'acessos' => AcessoCertificado::with('user')
                ->when($cnpj !== '', $porCnpj)
                ->orderByDesc('id')->paginate(15, ['*'], 'vinculos')->withQueryString(),
            'logs' => AcessoCertificadoLog::with('user')
                ->when($cnpj !== '', $porCnpj)
                ->when($evento !== '', function ($query) use ($evento) {
                    $query->where('evento', $evento);
                })
                ->orderByDesc('id')->paginate(30, ['*'], 'historico')->withQueryString(),
            'eventos' => AcessoCertificadoLog::EVENTOS,
            'filtros' => ['cnpj' => $cnpj, 'evento' => $evento],
        ]);
    }

    public function destroy(Request $request, AcessoCertificadoService $acessos, $id)
    {
        $acessos->revogar(AcessoCertificado::with('user')->findOrFail($id), $request->user());

        return redirect()->route('admin.acessos-certificado.index')->with('message', 'Vínculo removido.');
    }
}
