<a data-fichas data-url="{{ route('fichas.index', ['paciente' => '__PACIENTE__'], false) }}"
   class="group inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl border border-pap/25 bg-pap-fundo/60 px-3 py-1.5 text-sm font-semibold text-pap-escuro shadow-xs transition hover:bg-pap hover:text-white hover:border-pap active:scale-95 focus-visible:outline-2 focus-visible:outline-pap">
    {{-- Desenho de Ficha/Prontuário Clínico --}}
    <svg class="h-4 w-4 shrink-0 transition-transform group-hover:scale-110" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
        <rect x="8" y="2" width="8" height="4" rx="1" ry="1" />
        <path d="M9 12h6" />
        <path d="M9 16h6" />
    </svg>
    <span data-fichas-texto>0 fichas</span>
</a>
