@extends('layouts.app')

@section('title', 'Histórico de Ações · Projeto PAP')
@section('cargos', 'admin')

@push('scripts')
    @vite('resources/js/pages/logs.js')
@endpush

@section('content')
    <a href="{{ route('inicio') }}" class="inline-flex min-h-11 items-center rounded-lg font-semibold text-pap-escuro underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-pap">Voltar ao início</a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="font-heading text-3xl font-bold md:text-4xl">Histórico de Ações</h1>
                <span class="inline-flex items-center rounded-full bg-pap/15 px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-pap-escuro">
                    Exclusivo Administrador
                </span>
            </div>
            <p class="mt-1 text-base md:text-lg">Auditoria e rastreamento de ações realizadas no sistema.</p>
        </div>
    </div>

    {{-- Filtros e Busca --}}
    <div class="mt-6 rounded-2xl border-2 border-pap/20 bg-white p-4 md:p-5 shadow-sm">
        <form id="form-filtros-logs" class="flex flex-col sm:flex-row gap-3 items-end" role="search">
            <div class="w-full flex-1">
                <label for="campo-busca-logs" class="block font-heading text-sm font-bold">Buscar no histórico</label>
                <input id="campo-busca-logs" type="search" autocomplete="off"
                       placeholder="Pesquise por colaborador, paciente ou descrição..."
                       class="mt-1 h-11 w-full rounded-xl border-2 border-pap/30 bg-white px-3 text-base placeholder:text-black/35 focus:border-pap focus:outline-none">
            </div>

            <div class="w-full sm:w-64">
                <label for="filtro-tipo-acao" class="block font-heading text-sm font-bold">Tipo de Ação</label>
                <select id="filtro-tipo-acao"
                        class="mt-1 h-11 w-full rounded-xl border-2 border-pap/30 bg-white px-3 text-base font-medium focus:border-pap focus:outline-none">
                    <option value="">Todas as ações</option>
                    <optgroup label="Fichas Clínicas">
                        <option value="criar_ficha">Criação de Ficha</option>
                        <option value="editar_ficha">Edição de Ficha</option>
                        <option value="excluir_ficha">Exclusão de Ficha</option>
                    </optgroup>
                    <optgroup label="Pacientes">
                        <option value="cadastrar_paciente">Cadastro de Paciente</option>
                        <option value="editar_paciente">Edição de Paciente</option>
                        <option value="desativar_paciente">Ocultação/Desativação</option>
                        <option value="reativar_paciente">Reativação de Paciente</option>
                        <option value="excluir_paciente">Exclusão Definitiva</option>
                    </optgroup>
                    <optgroup label="Colaboradores">
                        <option value="cadastrar_colaborador">Cadastro de Colaborador</option>
                        <option value="desativar_colaborador">Desativação de Colaborador</option>
                    </optgroup>
                </select>
            </div>
        </form>
    </div>

    {{-- Tabela de Logs --}}
    <div class="mt-6 overflow-hidden rounded-2xl bg-white shadow-sm border border-black/10">
        <table class="w-full table-fixed border-collapse">
            <caption class="sr-only">Histórico de ações dos colaboradores</caption>
            <thead class="bg-pap font-heading text-base text-white">
                <tr>
                    <th scope="col" class="h-12 w-[18%] px-4 text-left font-bold hidden md:table-cell">Data/Hora</th>
                    <th scope="col" class="h-12 w-[22%] px-4 text-left font-bold hidden md:table-cell">Colaborador</th>
                    <th scope="col" class="h-12 w-[18%] px-3 text-center font-bold hidden md:table-cell">Ação</th>
                    <th scope="col" class="h-12 w-[42%] px-4 text-left font-bold hidden md:table-cell">Descrição</th>
                    <th scope="col" class="h-12 px-3 text-left font-bold md:hidden">Registro de Auditoria</th>
                </tr>
            </thead>
            <tbody id="corpo-logs" class="text-sm md:text-base"></tbody>
        </table>

        <div id="logs-carregando" role="status" class="flex items-center justify-center gap-3 px-4 py-12 text-black/60">
            <span class="h-5 w-5 animate-spin rounded-full border-2 border-pap border-t-transparent" aria-hidden="true"></span>
            Carregando histórico…
        </div>

        <p id="logs-vazio" class="px-4 py-12 text-center text-black/60" hidden>
            Nenhum registro de log encontrado para os critérios selecionados.
        </p>

        <div id="logs-erro" role="alert" class="px-4 py-8 text-center" hidden>
            <p class="font-semibold text-perigo" id="logs-erro-texto">Não foi possível carregar os logs.</p>
        </div>
    </div>

    {{-- Paginação --}}
    <div class="mt-4 flex justify-center">
        <button type="button" id="botao-mais-logs" hidden
                class="min-h-11 rounded-xl border-2 border-pap bg-white px-5 font-heading font-bold text-pap transition hover:bg-pap-fundo active:scale-[0.98] disabled:cursor-wait disabled:opacity-70">
            Carregar mais registros
        </button>
    </div>

    {{-- Template de Linha de Log --}}
    <template id="modelo-linha-log">
        <tr class="border-b border-black/10 last:border-b-0 hover:bg-pap-fundo/20 transition-colors">
            {{-- Versão Mobile --}}
            <td class="p-4 md:hidden">
                <div class="flex items-center justify-between gap-2">
                    <span data-log-badge class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold border"></span>
                    <time data-log-data class="text-xs text-black/60"></time>
                </div>
                <p data-log-descricao class="mt-2 text-sm font-semibold text-tinta"></p>
                <p class="mt-1 text-xs text-black/70">
                    Por: <span data-log-usuario class="font-bold"></span>
                </p>
            </td>

            {{-- Versão Desktop --}}
            <td class="hidden px-4 py-3.5 text-left text-sm text-black/70 md:table-cell whitespace-nowrap">
                <time data-log-data></time>
            </td>
            <td class="hidden px-4 py-3.5 text-left md:table-cell">
                <span class="block truncate font-heading font-bold text-tinta" data-log-usuario></span>
                <span class="block text-xs text-black/50" data-log-cargo></span>
            </td>
            <td class="hidden px-3 py-3.5 text-center md:table-cell">
                <span data-log-badge class="inline-flex items-center justify-center rounded-full px-3 py-0.5 text-xs font-bold border"></span>
            </td>
            <td class="hidden px-4 py-3.5 text-left md:table-cell">
                <p data-log-descricao class="font-medium text-tinta break-words"></p>
            </td>
        </tr>
    </template>
@endsection
