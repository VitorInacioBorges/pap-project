# Desenho das mamas no Exame Físico das Mamas — Plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Pôr o desenho SVG do tórax na seção "Exame Físico das Mamas", com as caixas "Mama direita" e "Mama esquerda" gravando `right_mama_altered` e `left_mama_altered` em `dados_clinicos`, e mostrar o mesmo desenho nas duas telas de consulta.

**Architecture:** Os dois campos entram em `CamposAnamnese` com um tipo novo, `boolean`, que os laços genéricos de campos passam a pular. Um partial Blade único desenha o SVG e as caixas, em modo `edicao` ou `leitura`, e é incluído no formulário e nas duas consultas. Um módulo JS único (`resources/js/mapa-mamas.js`) liga o formulário (clique no desenho, regras Normal/Alterada, leitura e preenchimento) e pinta o desenho nas consultas.

**Tech Stack:** Laravel 13, Blade, Tailwind 4 (com CSS próprio em `resources/css/app.css`), JS puro com Vite, Pest 4.

**Spec:** `docs/superpowers/specs/2026-12-02-mapa-mamas-design.md` · prévia aprovada: `docs/superpowers/specs/2026-12-02-mapa-mamas-previa.html`

## Global Constraints

- Chaves exatas em `dados_clinicos`: `right_mama_altered` e `left_mama_altered`; valores `true` ou `false`. O formulário sempre envia as duas.
- `right_*` é a mama **direita da paciente**, desenhada à **esquerda** de quem olha, com a letra "D". `left_*` fica à direita, com "E".
- Sem migration e sem coluna nova em `anamnese`.
- Textos da interface, exatos: "Mama direita", "Mama esquerda", "alterada", "sem alteração"; aviso: `Com o resultado "Normal", as mamas e as alterações ficam desmarcadas.`
- Rótulos em `CamposAnamnese`: `'Mama direita alterada'` e `'Mama esquerda alterada'`.
- Geometria do SVG, cores e medidas: copiar da prévia (`<template id="desenho">` e o CSS de `.torax`, `.lado`, `.mapa`). Cores pelos tokens do tema: `--color-perigo`, `--color-pap`, `--color-pap-escuro`, `--color-pap-fundo`, `--color-tinta`.
- O partial pode aparecer várias vezes na mesma página (a lista de fichas clona o modelo): **nenhum atributo `id`** dentro dele.
- Validação no servidor: `nullable` + `boolean:strict` (só `true`/`false`); não recusar mama marcada com resultado "Normal".

## Review Focus

1. **Ficha antiga sem as chaves:** nas duas consultas o desenho fica oculto, e o resto da seção aparece como antes (Task 4, checagem manual 3).
2. **Ficha gravada como "Normal" aberta para editar:** já abre com mamas, alterações e descrição travadas (Task 3, checagem manual 4).
3. **`1`, `"1"` ou `"sim"` no lugar de booleano:** a API responde 422 no campo certo (Task 1, dataset de validação).
4. **Lados trocados:** no HTML, o grupo `data-mama="right"` tem a letra "D" e vem antes do `left`; a caixa `right` também vem antes (Task 2, teste de ordem).
5. **Várias fichas na lista:** o partial não tem `id`, e cada ficha clonada pinta só o próprio desenho (Task 2, teste sem `id`; Task 4, checagem manual 2).

---

### Task 1: Campos booleanos em `CamposAnamnese` e laços genéricos que os ignoram

**Files:**
- Modify: `app/Support/CamposAnamnese.php` (SECOES "Exame Físico das Mamas" ~linha 85; CATEGORIAS "Avaliação das mamas" ~linha 238; `regras()` ~linha 275)
- Modify: `resources/views/patients/fichas.blade.php` (laço de campos do formulário, ~linha 126; laço do modelo de consulta, ~linha 408)
- Modify: `resources/views/fichas/index.blade.php` (laço ~linha 124)
- Test: `tests/Feature/FichaTest.php`

**Interfaces:**
- Produces: tipo de campo `'boolean'` em `CamposAnamnese::SECOES`; chaves `right_mama_altered` e `left_mama_altered` listadas em `CATEGORIAS['Exame Físico das Mamas']['Avaliação das mamas']`, logo depois de `exame_mamas_resultado`.

- [ ] **Step 1: Escrever os testes que falham**

Em `FichaTest.php`:

```php
it('grava os lados das mamas alteradas como booleanos', function () {
    entrarComo('medico');
    $paciente = novaPaciente();
    $clinicos = [
        'queixa_principal' => 'Rotina', 'historia_atual' => 'Sem queixas.',
        'exame_mamas_resultado' => 'Alterada',
        'right_mama_altered' => true, 'left_mama_altered' => false,
    ];
    $resposta = $this->postJson("/api/pacientes/{$paciente->getKey()}/fichas", [
        'data_atendimento' => '2026-11-14T13:30:00.000Z', 'dados_clinicos' => $clinicos,
    ])->assertCreated();
    expect(Anamnese::findOrFail($resposta->json('id'))->dados_clinicos)->toBe($clinicos);
});
```

No dataset de `'valida campos clinicos antes de salvar com 422'`, acrescentar:

```php
'mama em texto' => [['right_mama_altered' => 'sim'], 'dados_clinicos.right_mama_altered'],
'mama numerica' => [['left_mama_altered' => 1], 'dados_clinicos.left_mama_altered'],
'mama em texto numerico' => [['left_mama_altered' => '1'], 'dados_clinicos.left_mama_altered'],
```

Novo teste: nas duas consultas, as chaves booleanas não viram linha de texto:

```php
it('nao lista os lados das mamas como texto nas consultas', function () {
    foreach (['/pacientes/123/fichas', '/fichas'] as $url) {
        $html = $this->get($url)->assertOk()->getContent();
        expect($html)->not->toContain('data-item-clinico="right_mama_altered"')
            ->and($html)->not->toContain('data-item-clinico="left_mama_altered"');
    }
});
```

Em `'organiza a anamnese em categorias mantendo cada campo uma unica vez'`, `$simplesEsperados` passa a excluir também os campos do tipo `boolean` (eles não usam `data-clinico`).

- [ ] **Step 2: Rodar e ver falhar**

Run: `php artisan test --compact --filter="booleanos|valida campos clinicos|nao lista os lados|organiza a anamnese" tests/Feature/FichaTest.php`
Expected: FAIL. A gravação e os casos novos de validação falham com 422 em `dados_clinicos` (chave desconhecida).

- [ ] **Step 3: Implementar**

- `SECOES['Exame Físico das Mamas']`: depois de `exame_mamas_resultado`, `'right_mama_altered' => ['Mama direita alterada', 'boolean']` e `'left_mama_altered' => ['Mama esquerda alterada', 'boolean']`.
- `CATEGORIAS`: as duas chaves logo depois de `exame_mamas_resultado`.
- `regras()`: braço `$tipo === 'boolean' => ['nullable', 'boolean:strict']` no `match`.
- Nos três laços de Blade listados em **Files**, `@continue($tipo === 'boolean')` como primeira linha do corpo. No formulário, isso fica no `@foreach ($nomes as $nome)`, logo depois de `[$rotulo, $tipo] = $campos[$nome];`.

- [ ] **Step 4: Rodar e ver passar**

Run: `php artisan test --compact tests/Feature/FichaTest.php`
Expected: PASS em todos.

- [ ] **Step 5: Commit**

```bash
git add app/Support/CamposAnamnese.php resources/views/patients/fichas.blade.php resources/views/fichas/index.blade.php tests/Feature/FichaTest.php
git commit -m "feat: adiciona campos de mama direita e esquerda alteradas na anamnese"
```

---

### Task 2: Partial do desenho e inclusão no formulário e nas consultas

**Files:**
- Create: `resources/views/patients/_mapa-mamas.blade.php`
- Modify: `resources/css/app.css` (novo bloco `.mapa-mamas`)
- Modify: `resources/views/patients/fichas.blade.php` (fieldset da categoria, ~linha 117; laço do formulário, aviso depois de `exame_mamas_resultado`; seção do modelo de consulta, ~linha 403)
- Modify: `resources/views/fichas/index.blade.php` (dentro do `<dl data-dados-clinicos>`, ~linha 122)
- Test: `tests/Feature/FichaTest.php`

**Interfaces:**
- Consumes: Task 1 (as chaves existem e os laços genéricos as pulam).
- Produces: `@include('patients._mapa-mamas', ['modo' => 'edicao'|'leitura', 'classe' => string opcional])`, que gera:
  - raiz `<div data-mapa-mamas data-modo="edicao|leitura" class="mapa-mamas {{ $classe }}">`; em `leitura`, a raiz nasce com `hidden`;
  - `<svg class="torax" role="img" aria-label="Desenho do tórax em vista frontal. A mama direita da paciente aparece à esquerda do desenho.">`, com `<g class="mama" data-mama="right">` (letra D) antes de `<g class="mama" data-mama="left">` (letra E);
  - `<label class="lado">`, envolvendo `<input type="checkbox" data-mama-lado="right|left">`, o nome ("Mama direita"/"Mama esquerda") e `<small data-mama-situacao>alterada</small>`; em `leitura`, o input tem `disabled`;
  - no formulário, depois do select `exame_mamas_resultado`: `<p data-aviso-mamas-normal class="mt-1 text-sm text-black/60" hidden>` com o aviso exato.

- [ ] **Step 1: Escrever os testes que falham**

```php
it('mostra o desenho das mamas no formulario com o lado direito primeiro', function () {
    $html = $this->get('/pacientes/123/fichas/criar')->assertOk()->getContent();
    expect(substr_count($html, 'data-mapa-mamas data-modo="edicao"'))->toBe(1)
        ->and(strpos($html, 'data-mama-lado="right"'))->toBeLessThan(strpos($html, 'data-mama-lado="left"'))
        ->and(strpos($html, 'data-mama="right"'))->toBeLessThan(strpos($html, 'data-mama="left"'))
        ->and($html)->toContain('Mama direita')->toContain('Mama esquerda')
        ->toContain('Com o resultado "Normal", as mamas e as alterações ficam desmarcadas.');
    preg_match('/<g class="mama" data-mama="right">.*?<\/g>\s*<\/g>/s', $html, $direita);
    expect($direita[0])->toContain('>D<');
});

it('mostra o desenho das mamas em modo leitura nas duas consultas', function (string $url) {
    $this->get($url)->assertOk()->assertSee('data-mapa-mamas data-modo="leitura"', false);
})->with(['/pacientes/123/fichas', '/fichas']);

it('desenha as mamas sem atributos id para poder repetir na pagina', function () {
    $html = view('patients._mapa-mamas', ['modo' => 'leitura'])->render();
    expect($html)->not->toMatch('/\sid="/');
});
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `php artisan test --compact --filter="desenho das mamas|desenha as mamas" tests/Feature/FichaTest.php`
Expected: FAIL (view `patients._mapa-mamas` não existe; marcação ausente).

- [ ] **Step 3: Criar o partial e o CSS**

- Partial: o SVG de `<template id="desenho">` da prévia, com `class="torax"`, os mesmos `path`/`ellipse`/`circle` e o `aria-label` acima; o `fill` do umbigo vira `currentColor`, com a cor `--color-tinta` vinda do CSS. Abaixo, `<div class="lados">` com as duas `label.lado`. Em `leitura`, o `<small data-mama-situacao>` nasce vazio; o JS da Task 4 escreve o texto.
- CSS em `app.css`: copiar da prévia as regras de `.mapa` (como `.mapa-mamas`), `.torax *`, `.lados`, `.lado` (inclusive `:has(input:checked)`, `:has(input:disabled)`, `:has(input:focus-visible)`), o modo `editavel` (como `[data-modo='edicao']`), o modo `somente-leitura` (como `[data-modo='leitura']`, com o checkbox desenhado em `appearance: none`) e `.torax.bloqueado`. Trocar as variáveis da prévia pelos tokens do tema (`--pap` → `--color-pap` etc.). Grade da categoria: `.mapa-mamas-grade { display: grid; gap: 1.75rem; }` e, em `@container (min-width: 40rem)`, `grid-template-columns: minmax(0, 380px) minmax(0, 1fr)`.

- [ ] **Step 4: Incluir nas telas**

- Formulário: no fieldset, quando `$categoria === 'Avaliação das mamas'`, envolver o partial (`modo` `edicao`) e a `div.ficha-categoria-campos` num `<div class="mapa-mamas-grade">`. Nessa categoria a `div` de campos recebe também `ficha-categoria-campos--coluna`, para os campos ficarem empilhados à direita do desenho.
- Aviso: no laço do formulário, depois do `<select>` de `exame_mamas_resultado`, o `<p data-aviso-mamas-normal …>`.
- Modelo de consulta (`#modelo-ficha`): na `<section data-secao-clinica>` de "Exame Físico das Mamas", o partial `leitura` entre o `<h3>` e o `<dl>`, com `classe` `mb-4`.
- `fichas/index.blade.php`: no laço, antes do item `exame_mamas_resultado`, o partial `leitura` com `classe` `sm:col-span-2`.

- [ ] **Step 5: Rodar e ver passar**

Run: `php artisan test --compact tests/Feature/FichaTest.php && npm run build`
Expected: PASS; build sem erro.

- [ ] **Step 6: Commit**

```bash
git add resources/views/patients/_mapa-mamas.blade.php resources/css/app.css resources/views/patients/fichas.blade.php resources/views/fichas/index.blade.php tests/Feature/FichaTest.php
git commit -m "feat: adiciona desenho das mamas no exame fisico da ficha"
```

---

### Task 3: Comportamento do desenho no formulário

**Files:**
- Create: `resources/js/mapa-mamas.js`
- Modify: `resources/js/pages/fichas.js` (montagem do envio, ~linha 440; preenchimento na edição, ~linha 340; chamadas `atualizar*` depois da carga, ~linha 360)

**Interfaces:**
- Consumes: marcação da Task 2 (`[data-mapa-mamas][data-modo="edicao"]`, `[data-mama]`, `[data-mama-lado]`, `[data-aviso-mamas-normal]`); campos existentes `[data-clinico="exame_mamas_resultado"]`, `[data-clinico-multiple="alteracoes_exame_mamas"]`, `[data-clinico="descricao_alteracoes_mamas"]`.
- Produces, em `resources/js/mapa-mamas.js`:
  - `export const CHAVES_MAMAS = { right: 'right_mama_altered', left: 'left_mama_altered' };`
  - `export function pintarMapaMamas(mapa: HTMLElement, estado: { right: boolean, left: boolean }): void`: alterna a classe `alterada` em cada `[data-mama]` e o `checked` de cada `[data-mama-lado]`; em `data-modo="leitura"`, escreve "alterada" ou "sem alteração" em `[data-mama-situacao]`.
  - `export function ligarMapaMamasFormulario(formulario: HTMLFormElement): { ler(): { right_mama_altered: boolean, left_mama_altered: boolean }, preencher(dadosClinicos: object): void, atualizarTravas(): void } | null` (`null` quando o formulário não tem o mapa).

- [ ] **Step 1: Implementar `mapa-mamas.js`**

As regras de `ligarMapaMamasFormulario`, da spec:
- Clique num `[data-mama]` alterna a caixa do mesmo lado e dispara `change` nela (assim o destaque de campo alterado do `fichas.js` continua funcionando). Se a caixa estiver `disabled`, o clique não faz nada.
- `change` numa caixa: repinta e, se ela ficou marcada, põe "Alterada" no select de resultado.
- `change` no select de resultado: chama `atualizarTravas()`.
- `atualizarTravas()`: com "Normal", desmarca e desativa as duas caixas, as alterações e a descrição (`value = ''`), mostra o aviso e põe a classe `bloqueado` no `svg.torax`; com outro valor, reativa tudo e esconde o aviso. Repinta no fim.
- `preencher(d)`: marca cada caixa com `d[chave] === true` e repinta.
- `ler()`: `{ right_mama_altered: caixaRight.checked, left_mama_altered: caixaLeft.checked }`.

- [ ] **Step 2: Ligar no `fichas.js`**

- Depois de `const formulario = $('form-ficha');`: `const mapaMamas = formulario ? ligarMapaMamasFormulario(formulario) : null;`.
- Na edição, depois de recuperar as opções múltiplas: `mapaMamas?.preencher(clinicos);`.
- Junto de `atualizarCamposDependentesMamas();` (depois da carga): `mapaMamas?.atualizarTravas();`.
- No envio, depois de agrupar as caixas múltiplas: `Object.assign(dadosClinicos, mapaMamas?.ler() ?? {});`.

- [ ] **Step 3: Build e testes**

Run: `npm run build && php artisan test --compact`
Expected: build sem erro; todos os testes PASS.

- [ ] **Step 4: Checagem manual no navegador** (servidor em `http://127.0.0.1:8001`, login como `admin`)

1. Criar ficha → seção "Exame Físico das Mamas": clicar na mama "D" do desenho marca "Mama direita" e põe o resultado em "Alterada".
2. Marcar as duas e salvar → abrir a ficha para editar: as duas vêm marcadas.
3. Escolher "Normal": mamas, alterações e descrição desmarcam e travam, e o aviso aparece; voltar para "Alterada" destrava.
4. Salvar com "Normal" e reabrir para editar: os campos já abrem travados.
5. Na aba Rede do navegador, o corpo do POST/PUT traz `"right_mama_altered"` e `"left_mama_altered"` como booleanos.

- [ ] **Step 5: Commit**

```bash
git add resources/js/mapa-mamas.js resources/js/pages/fichas.js
git commit -m "feat: liga o desenho das mamas ao formulario da ficha"
```

---

### Task 4: Desenho pintado nas duas consultas

**Files:**
- Modify: `resources/js/mapa-mamas.js`
- Modify: `resources/js/pages/fichas.js` (render de cada ficha da lista, ~linha 121-167)
- Modify: `resources/js/pages/busca-fichas.js` (preenchimento, ~linha 97-117)

**Interfaces:**
- Consumes: `pintarMapaMamas` e `CHAVES_MAMAS` (Task 3); partial `leitura` (Task 2).
- Produces: `export function mostrarMapaMamasLeitura(raiz: ParentNode, dadosClinicos: object | null): boolean`: acha o `[data-mapa-mamas][data-modo="leitura"]` dentro de `raiz`. Se nenhuma das duas chaves existir em `dadosClinicos`, deixa o mapa `hidden` e devolve `false`. Se existir, pinta (chave ausente conta como `false`), tira o `hidden` e devolve `true`.

- [ ] **Step 1: Implementar `mostrarMapaMamasLeitura`** em `mapa-mamas.js`.

- [ ] **Step 2: Ligar nas consultas**

- `fichas.js`, no render de cada ficha clonada: `const temMapa = mostrarMapaMamasLeitura(item, ficha.dados_clinicos);`. A regra que esconde seção vazia passa a ser: a seção fica visível se tiver algum campo visível **ou** contiver um `[data-mapa-mamas]` sem `hidden`.
- `busca-fichas.js`, depois do laço `[data-item-clinico]`: `mostrarMapaMamasLeitura(document, clinicos)`. Se ele devolver `true`, contar 1 em `preenchidos`.

- [ ] **Step 3: Build e testes**

Run: `npm run build && php artisan test --compact`
Expected: build sem erro; todos os testes PASS.

- [ ] **Step 4: Checagem manual**

1. Lista de fichas da paciente → "Ver anamnese completa" da ficha salva na Task 3: o desenho mostra as mamas marcadas em vermelho, com "alterada" ou "sem alteração" em cada caixa.
2. Com duas ou mais fichas na lista, cada uma mostra o próprio estado.
3. Uma ficha antiga (sem as chaves): o desenho não aparece, e o resto da seção aparece como antes.
4. `/fichas?id=<número>` da ficha salva: o mesmo desenho, ocupando a largura toda da grade.
5. Nenhuma das telas mostra o texto "true" ou "false".

- [ ] **Step 5: Commit**

```bash
git add resources/js/mapa-mamas.js resources/js/pages/fichas.js resources/js/pages/busca-fichas.js
git commit -m "feat: mostra o desenho das mamas nas consultas de ficha"
```
