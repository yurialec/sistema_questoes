<?php

namespace App\Http\Controllers;

use App\Services\MetaAprovacaoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MetaAprovacaoController extends Controller
{
    protected $metaAprovacaoService;

    public function __construct(MetaAprovacaoService $metaAprovacaoService)
    {
        $this->metaAprovacaoService = $metaAprovacaoService;
    }

    public function store(Request $request)
    {
        $request->validate([
            'tipo_meta' => ['required', 'in:cargo,banca'],
            'cargo_id' => ['nullable', 'required_if:tipo_meta,cargo', 'prohibited_if:tipo_meta,banca', 'integer', 'exists:cargos,id'],
            'banca_id' => ['nullable', 'required_if:tipo_meta,banca', 'prohibited_if:tipo_meta,cargo', 'integer', 'exists:bancas,id'],
            'anos' => ['nullable', 'array'],
            'anos.*' => ['integer', 'exists:anos,id'],
        ]);

        try {
            $this->metaAprovacaoService->criarMeta(
                Auth::id(),
                $request->filled('cargo_id') ? (int) $request->cargo_id : null,
                $request->filled('banca_id') ? (int) $request->banca_id : null,
                $request->input('anos', [])
            );

            return redirect()->back()->with('success', 'Meta de aprovação criada com sucesso!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy()
    {
        try {
            $this->metaAprovacaoService->excluirMeta(Auth::id());

            return redirect()->back()->with('success', 'Meta excluída com sucesso!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
