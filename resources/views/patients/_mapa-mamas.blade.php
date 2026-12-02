@php
    $leitura = $modo === 'leitura';
@endphp
<div data-mapa-mamas data-modo="{{ $modo }}" class="mapa-mamas {{ $classe ?? '' }}" @if ($leitura) hidden @endif>
    <svg class="torax" viewBox="0 0 240 250" role="img" aria-label="Desenho do tórax em vista frontal. A mama direita da paciente aparece à esquerda do desenho.">
        <path class="contorno" d="M98 6 C 99 26 94 36 76 41" />
        <path class="contorno" d="M142 6 C 141 26 146 36 164 41" />
        <path class="contorno" d="M76 41 C 50 46 28 52 20 72 C 13 92 13 130 17 172" />
        <path class="contorno" d="M164 41 C 190 46 212 52 220 72 C 227 92 227 130 223 172" />
        <path class="contorno contorno--suave" d="M60 58 C 78 62 96 60 110 55" />
        <path class="contorno contorno--suave" d="M180 58 C 162 62 144 60 130 55" />
        <path class="contorno" d="M34 98 C 33 142 38 196 46 248" />
        <path class="contorno" d="M206 98 C 207 142 202 196 194 248" />
        <circle class="umbigo" cx="120" cy="226" r="2.2" />

        <g class="mama" data-mama="right">
            <ellipse class="area" cx="76" cy="140" rx="40" ry="35" />
            <path class="contorno" d="M38 112 C 39 160 66 176 90 168 C 104 163 112 150 114 134" />
            <path class="cruz" d="M76 127 V153 M63 140 H89" />
            <g class="lado-letra"><circle cx="76" cy="90" r="10" /><text x="76" y="90">D</text></g>
        </g>
        <g class="mama" data-mama="left">
            <ellipse class="area" cx="164" cy="140" rx="40" ry="35" />
            <path class="contorno" d="M202 112 C 201 160 174 176 150 168 C 136 163 128 150 126 134" />
            <path class="cruz" d="M164 127 V153 M151 140 H177" />
            <g class="lado-letra"><circle cx="164" cy="90" r="10" /><text x="164" y="90">E</text></g>
        </g>
    </svg>
    <div class="lados">
        @foreach (['right' => 'Mama direita', 'left' => 'Mama esquerda'] as $lado => $nome)
            <label class="lado">
                <input type="checkbox" data-mama-lado="{{ $lado }}" @disabled($leitura)>
                <span>{{ $nome }}<small data-mama-situacao>{{ $leitura ? '' : 'alterada' }}</small></span>
            </label>
        @endforeach
    </div>
</div>
