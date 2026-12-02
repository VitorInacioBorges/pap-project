# Desenho das mamas no Exame Físico das Mamas

Data: 2026-12-02 · Situação: aprovado pelo Vitor (prévia e formato gravado)

## Intenção

A ficha em papel do exame físico das mamas tem um desenho do tórax em que o
examinador indica qual mama está alterada. A ficha digital tem o resultado
(Normal ou Alterada), a lista de alterações e a descrição, mas não diz **qual
mama** está alterada. Esta mudança traz o desenho para a ficha, como SVG, e grava
o lado em dois campos booleanos. Quem consulta a ficha depois vê o mesmo
desenho com as mamas marcadas.

## Objetivos

- Desenho SVG do tórax em vista frontal, no estilo da ficha em papel, dentro da
  seção "Exame Físico das Mamas", categoria "Avaliação das mamas".
- Duas caixas que podem ser marcadas juntas: "Mama direita alterada" e "Mama
  esquerda alterada".
- Gravar em `dados_clinicos` as chaves `right_mama_altered` e `left_mama_altered`,
  com `true` quando marcada e `false` quando desmarcada.
- Nas duas telas de consulta, mostrar o desenho com as caixas no estado gravado.

## Fora do escopo

- Marcar o ponto exato ou o quadrante da alteração no desenho. A localização
  continua no campo de texto "Descrever e localizar alterações".
- Colunas novas na tabela `anamnese` ou migration.
- Mudar as outras seções da ficha.

## O que tornaria isto um fracasso

- Trocar os lados. O desenho é a paciente vista de frente: a mama **direita da
  paciente** fica à **esquerda de quem olha**, como na ficha em papel. As letras
  "D" e "E" no desenho deixam isso explícito. `right_mama_altered` é sempre a
  mama direita da paciente.
- A consulta mostrar `true` ou `false` como texto solto.
- Fichas antigas, sem as chaves novas, quebrarem ou aparecerem como "sem
  alteração".

## Abordagens consideradas

1. **Chaves novas dentro de `dados_clinicos` (escolhida).** Seguem o mesmo
   caminho dos outros campos clínicos: definição em `CamposAnamnese`,
   validação, gravação pelo JSON. Não precisa de migration.
2. **Colunas booleanas na tabela `anamnese`.** Facilitariam consultas SQL por
   lado, mas criam um segundo caminho de gravação e leitura só para dois campos.
   O Vitor aprovou gravar em `dados_clinicos`.

## Como funciona (aprovado na prévia)

Referência visual: a prévia aprovada,
[2026-12-02-mapa-mamas-previa.html](2026-12-02-mapa-mamas-previa.html), que
abre direto no navegador. O SVG, as cores e as medidas dela são o alvo.

### Formulário (`/pacientes/{id}/fichas/criar`, inclusive `?editar=`)

- A categoria "Avaliação das mamas" ganha duas colunas a partir de telas
  médias: o desenho à esquerda (cerca de 380px) e os campos atuais (resultado,
  alterações, descrição) à direita. Em tela estreita, uma coluna, com o desenho
  em cima.
- Abaixo do desenho, as duas caixas como botões de 48px de altura: "Mama
  direita" à esquerda e "Mama esquerda" à direita, alinhadas às mamas do
  desenho. Marcada, a caixa fica com borda e fundo vermelhos (`perigo`).
- A mama marcada fica destacada no desenho: preenchimento vermelho claro,
  contorno tracejado, cruz e letra em vermelho.
- Clicar na mama do desenho marca ou desmarca a caixa do mesmo lado. A caixa é
  o controle acessível; o desenho só repete o clique.
- Marcar qualquer mama muda o "Resultado do exame físico das mamas" para
  "Alterada".
- Escolher "Normal" desmarca as duas mamas, as alterações e a descrição, e
  trava esses campos, com um aviso curto abaixo do resultado. Voltar para
  "Alterada" ou "Selecione" destrava.
- Ao abrir uma ficha para editar, as caixas vêm marcadas conforme o gravado. Se
  o resultado gravado for "Normal", os campos já abrem travados.

### Gravação

`dados_clinicos` passa a ter, por exemplo:

```json
{
  "exame_mamas_resultado": "Alterada",
  "right_mama_altered": true,
  "left_mama_altered": false,
  "alteracoes_exame_mamas": ["Nódulo palpável", "Retração de mamilo"],
  "descricao_alteracoes_mamas": "Nódulo de cerca de 1 cm no quadrante superior externo."
}
```

O formulário sempre envia as duas chaves, com `true` ou `false`.

### Consulta

Vale para as duas telas: "Ver anamnese completa", na lista de fichas da
paciente, e a busca de ficha por número (`/fichas`).

- A seção "Exame Físico das Mamas" mostra o mesmo desenho, só para leitura, com
  as duas caixas desenhadas no estado gravado ("alterada" ou "sem alteração").
  A caixa marcada aparece vermelha, não no cinza padrão de caixa desativada.
- As chaves `right_mama_altered` e `left_mama_altered` não aparecem na lista de
  texto da seção. Elas só aparecem no desenho.

## Decisões tomadas por mim (o Vitor pode revisar)

- **Ficha sem as chaves novas** (todas as fichas atuais): o desenho não aparece
  na consulta, porque não dá para saber o lado. O resto da seção continua igual.
  Se só uma chave existir, a outra conta como `false`.
- **Validação no servidor:** as duas chaves aceitam `true`, `false` ou nulo
  (`nullable|boolean`). O servidor não recusa uma mama marcada com o resultado
  "Normal"; quem garante essa regra é o formulário. Assim, uma ficha antiga
  editada não é bloqueada.
- **Um só desenho:** o SVG fica num partial Blade, usado no formulário e nas
  duas telas de consulta, para os três não divergirem.
- **Nomes das chaves em inglês,** como o Vitor pediu, mesmo com o resto de
  `dados_clinicos` em português.

## O que fica para quem implementa

- Onde exatamente separar o layout da categoria "Avaliação das mamas" do laço
  genérico de campos em `patients/fichas.blade.php`.
- Como marcar o tipo novo em `CamposAnamnese` (por exemplo, tipo `boolean`) e
  como o JS identifica as caixas (atributo próprio, fora de `data-clinico`, para
  não entrar na leitura de `campo.value`).
- O teste "organiza a anamnese em categorias…" de `FichaTest` conta os
  atributos `data-clinico` e `data-clinico-multiple`; ele precisa passar a contar
  o tipo novo também.
