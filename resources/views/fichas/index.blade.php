@extends('layouts.app')

@section('title', 'Buscar Ficha · Projeto PAP')
@section('cargos', 'medico,academico,admin')

@push('scripts')
    @vite('resources/js/pages/busca-fichas.js')
@endpush

@section('content')
    <a href="{{ route('inicio') }}" class="inline-flex min-h-11 items-center rounded-lg font-semibold text-pap-escuro underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-pap">Voltar ao início</a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-heading text-3xl font-bold md:text-4xl">Fichas</h1>
            <p class="mt-1 text-base md:text-lg">Consulte uma ficha de atendimento pelo número de identificação (ID).</p>
        </div>
    </div>

    <div class="mt-6 rounded-2xl border-2 border-pap/20 bg-white p-5 md:p-6 shadow-sm">
        <form id="form-busca-ficha" class="flex flex-col sm:flex-row items-end gap-3" novalidate>
            <div class="w-full flex-1">
                <label for="campo-id-ficha" class="block font-heading text-sm font-bold md:text-base">
                    ID da Ficha<span class="text-perigo" aria-hidden="true">*</span>
                </label>
                <input id="campo-id-ficha" name="id" type="number" min="1" step="1" required autocomplete="off"
                       placeholder="Digite o número da ficha (ex: 1, 12, 105)..."
                       class="mt-1 h-12 w-full rounded-xl border-2 border-pap bg-white px-4 text-base font-semibold placeholder:font-normal placeholder:text-black/35 focus:outline-none focus-visible:ring-2 focus-visible:ring-pap/40">
            </div>

            <button type="submit" id="botao-buscar"
                    class="inline-flex min-h-12 w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-pap px-6 font-heading text-base font-bold text-white transition hover:-translate-y-0.5 hover:bg-pap-escuro hover:shadow-md active:translate-y-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-pap md:text-lg">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                </svg>
                Buscar
            </button>
        </form>
    </div>

    {{-- Estado de Carregamento --}}
    <div id="busca-carregando" role="status" class="mt-8 flex items-center justify-center gap-3 py-12 text-lg text-tinta/70" hidden>
        <span class="h-6 w-6 animate-spin rounded-full border-2 border-pap border-t-transparent" aria-hidden="true"></span>
        Buscando ficha…
    </div>

    {{-- Estado de Erro / Não encontrada --}}
    <div id="busca-erro" role="alert" class="mt-6 rounded-2xl border-2 border-perigo bg-white p-6" hidden>
        <p class="font-heading text-xl font-bold text-perigo" id="erro-titulo">Ficha não encontrada</p>
        <p class="mt-2 text-base text-tinta" id="erro-mensagem">Nenhuma ficha foi localizada com o número informado.</p>
    </div>

    {{-- Card com Detalhes da Ficha Encontrada --}}
    <article id="card-resultado" class="mt-6 rounded-2xl bg-white p-5 md:p-8 shadow-sm border border-black/10" hidden>
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-black/10 pb-5">
            <div>
                <span class="inline-block rounded-lg bg-pap-fundo px-3 py-1 font-heading text-sm font-bold text-pap-escuro">Atendimento Clínico</span>
                <h2 class="mt-2 font-heading text-2xl font-bold md:text-3xl text-tinta">
                    Ficha #<span data-ficha-id></span>
                </h2>
                <p class="mt-1 text-sm md:text-base text-black/70">
                    Realizada em: <time data-ficha-data class="font-semibold text-tinta"></time>
                </p>
            </div>

            <div class="text-right">
                <p class="text-xs uppercase tracking-wider text-black/50 font-bold">Profissional Responsável</p>
                <p class="mt-0.5 font-heading text-base font-bold text-tinta" data-ficha-responsavel></p>
            </div>
        </div>

        {{-- Caixa da Paciente Vinculada --}}
        <div class="mt-6 rounded-xl border border-pap/20 bg-pap-fundo/40 p-4 md:p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-pap-escuro">Paciente Vinculada</p>
            <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-heading text-xl font-bold text-tinta" data-paciente-nome></h3>
                    <p class="mt-1 text-sm text-black/70">
                        CPF: <span data-paciente-cpf class="font-semibold text-tinta"></span> · 
                        Código: <span data-paciente-codigo class="font-semibold text-tinta"></span> · 
                        E-mail: <span data-paciente-email class="text-tinta"></span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a id="link-editar-ficha" href="#" hidden
                       class="inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-pap px-4 font-heading text-sm font-bold text-white shadow-sm transition hover:bg-pap-escuro focus-visible:outline-2 focus-visible:outline-pap">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                        </svg>
                        <span>Editar esta ficha</span>
                    </a>
                    <a id="link-paciente-fichas" href="#"
                       class="inline-flex min-h-11 items-center gap-1 rounded-xl bg-white px-4 font-heading text-sm font-bold text-pap-escuro border border-pap/30 shadow-sm transition hover:bg-pap hover:text-white focus-visible:outline-2 focus-visible:outline-pap">
                        Ver todas as fichas da paciente →
                    </a>
                </div>
            </div>
        </div>

        {{-- Observações --}}
        <div class="mt-6">
            <h4 class="font-heading text-base font-bold text-tinta">Observações</h4>
            <p data-ficha-observacoes class="mt-1 whitespace-pre-wrap rounded-xl bg-campo/40 p-3 text-base text-tinta">Sem observações.</p>
        </div>

        {{-- Anamnese Clínica Completa --}}
        <details class="mt-6 rounded-xl border border-black/10 bg-white" open>
            <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 rounded-xl px-4 py-4 font-heading text-base font-bold text-pap-escuro transition hover:bg-pap-fundo/30 focus-visible:outline-2 focus-visible:outline-pap [&::-webkit-details-marker]:hidden">
                <span class="flex items-center gap-2">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                        <path d="M14 2v6h6" />
                    </svg>
                    <span>Anamnese Clínica Detalhada</span>
                </span>
                <span class="text-xs uppercase tracking-wider text-pap-escuro font-bold">Recolher / Expandir</span>
            </summary>

            <div class="border-t border-black/10 p-4 md:p-6">
                <dl data-dados-clinicos class="grid gap-4 sm:grid-cols-2">
                    @foreach (\App\Support\CamposAnamnese::SECOES as $titulo => $campos)
                        @foreach ($campos as $nome => [$rotulo, $tipo])
                            @continue($tipo === 'boolean')
                            @if ($nome === 'exame_mamas_resultado')
                                @include('patients._mapa-mamas', ['modo' => 'leitura', 'classe' => 'sm:col-span-2 max-w-sm'])
                            @endif
                            <div data-item-clinico="{{ $nome }}" class="rounded-lg bg-campo/20 p-3">
                                <dt class="text-xs font-bold uppercase tracking-wider text-black/50">{{ $rotulo }}</dt>
                                <dd class="mt-1 whitespace-pre-wrap break-words font-semibold text-tinta" data-valor-clinico="{{ $nome }}"></dd>
                            </div>
                        @endforeach
                    @endforeach
                </dl>
                <p id="aviso-legado" class="mt-4 text-sm text-black/60 italic" hidden>
                    Esta ficha foi cadastrada sem os campos clínicos estruturados.
                </p>
            </div>
        </details>
    </article>
@endsection
