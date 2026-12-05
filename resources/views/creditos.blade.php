@extends('layouts.app')

@section('title', 'Créditos · Projeto PAP')

@push('scripts')
    @vite('resources/js/pages/creditos.js')
@endpush

@section('content')
    <h1 class="font-heading text-3xl font-bold leading-tight md:text-4xl">Créditos</h1>

    <div class="mt-6 max-w-3xl rounded-2xl border border-black/10 bg-white p-5 sm:p-8">
        <section aria-labelledby="equipe-desenvolvimento">
            <h2 id="equipe-desenvolvimento" class="font-heading text-xl font-bold text-pap-escuro">Equipe de desenvolvimento</h2>
            <ul class="mt-4 grid list-disc gap-x-8 gap-y-2 pl-5 text-lg sm:grid-cols-2">
                <li>Vitor Inacio Borges</li>
                <li>Allan Kwiatkowski Thomazini</li>
                <li>Rhaynan Oliveira Antunes</li>
                <li>Pedro Paulo Woytichoski Neto</li>
                <li>Otavio de Quadros Sonnenstrahl</li>
                <li>Leonardo de Almeida Ribas</li>
                <li>Nicollas Lian Lima dos Santos</li>
                <li>Luiz Gabriel Merotto De Lima</li>
                <li>Carlos Eduardo Hass Franco</li>
                <li>Luis Felipe da Rosa Teixeira</li>
                <li>Anna Carolina Strack Haus</li>
            </ul>
        </section>

        <section aria-labelledby="coordenacao" class="mt-6 border-t border-black/10 pt-6">
            <h2 id="coordenacao" class="font-heading text-xl font-bold text-pap-escuro">Coordenação e supervisão</h2>
            <p class="mt-2 text-lg">José Carlos Ferreira da Rocha</p>
        </section>
    </div>
@endsection
