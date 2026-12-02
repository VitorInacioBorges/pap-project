<?php

namespace App\Support;

class CamposAnamnese
{
    public const SECOES = [
        'Motivo do atendimento' => [
            'queixa_principal' => ['Queixa principal e duração', 'text'],
            'historia_atual' => ['História da doença atual', 'textarea'],
        ],
        'Identificação da coleta' => [
            'requisicao_numero' => ['Requisição número', 'text'],
            'local_coleta' => ['Local da coleta', 'text'],
            'data_coleta' => ['Data da coleta', 'date'],
            'hora_coleta' => ['Hora da coleta', 'time'],
            'pedido_medico' => ['Pedido médico', 'textarea'],
            'material_coleta' => ['Material', 'text'],
        ],
        'Sinais vitais e exame físico' => [
            'pressao_arterial' => ['Pressão arterial (mmHg)', 'text'],
            'frequencia_cardiaca' => ['Frequência cardíaca (bpm)', 'decimal'],
            'frequencia_respiratoria' => ['Frequência respiratória (irpm)', 'decimal'],
            'temperatura' => ['Temperatura (°C)', 'decimal'],
            'saturacao' => ['Saturação de O₂ (%)', 'decimal'],
            'peso' => ['Peso (kg)', 'decimal'],
            'altura' => ['Altura (m)', 'decimal'],
            'circunferencia_abdominal' => ['Circunferência abdominal (cm)', 'decimal'],
            'exame_geral' => ['Estado geral e exame físico por sistemas', 'textarea'],
            'exame_ginecologico' => ['Exame das mamas e ginecológico, se realizado e consentido', 'textarea'],
        ],
        'Preparo pré-exame' => [
            'data_ultimo_preventivo' => ['Data do último preventivo', 'date'],
            'relacao_sexual_48h' => ['Manteve relação sexual nas últimas 48 horas?', 'select'],
            'ducha_ou_usg_transvaginal' => ['Fez ducha intravaginal ou realizou ultrassom transvaginal?', 'select'],
            'uso_pomada_intravaginal' => ['Está fazendo uso de pomada intravaginal?', 'select'],
        ],
        'Antecedentes obstétricos' => [
            'menarca' => ['Menarca', 'date'],
            'menopausa' => ['Menopausa', 'date'],
            'primeira_relacao_sexual' => ['Primeira relação sexual', 'date'],
            'gestacoes' => ['Número de gestações', 'number'],
            'numero_partos' => ['Número de partos', 'number'],
            'tipo_parto' => ['Tipo de parto', 'text'],
            'aborto' => ['Houve aborto?', 'select'],
            'numero_abortos' => ['Número de abortos', 'number'],
            'ultima_menstruacao' => ['DUM (Data da última menstruação)', 'date'],
            'ciclo_menstrual' => ['Ciclo, fluxo, duração, dor e alterações menstruais', 'textarea'],
            'atividade_sexual' => ['Atividade sexual', 'select'],
            'tempo_atividade_sexual' => ['Há quanto tempo?', 'text'],
            'resultado_ultimo_preventivo' => ['Resultado do último preventivo', 'select'],
            'alteracao_preventivo' => ['Especificar alteração', 'text'],
        ],
        'Queixas ginecológicas' => [
            'queixas_ginecologicas' => ['Queixas ginecológicas', 'multiselect'],
            'leucorreia_especificacao' => ['Leucorreia (cor, quantidade e aspecto)', 'textarea'],
            'outras_queixas_ginecologicas' => ['Outras queixas (especificar)', 'text'],
            'antecedentes_ginecologicos' => ['Antecedentes ginecológicos, ISTs e tratamentos', 'textarea'],
        ],
        'Método contraceptivo' => [
            'metodos_contraceptivos' => ['Métodos contraceptivos utilizados', 'multiselect'],
            'tempo_contraceptivo_oral' => ['Contraceptivo oral: tempo de uso', 'text'],
            'outro_metodo_contraceptivo' => ['Outros métodos (especificar)', 'text'],
        ],
        'Eliminações' => [
            'eliminacoes' => ['Alterações urinárias e intestinais', 'multiselect'],
        ],
        'Hábitos' => [
            'habitos' => ['Hábitos e estilo de vida', 'multiselect'],
            'sono_saude_mental' => ['Sono, humor e saúde mental', 'textarea'],
            'contexto_social' => ['Trabalho, moradia, rede de apoio e segurança', 'textarea'],
        ],
        'Saúde das mamas' => [
            'habitos_saude' => ['Hábitos de saúde (selecione todas as opções aplicáveis)', 'multiselect'],
            'nome_medicamento_saude' => ['Nome do medicamento', 'text'],
            'especificacao_outra_doenca' => ['Outra doença (especificar)', 'text'],
            'especificacao_cirurgia_ginecologica' => ['Especificar cirurgia ginecológica', 'text'],
            'especificacao_cirurgia_mamas' => ['Especificar cirurgia das mamas', 'text'],
            'autoexame_mamas' => ['Faz o autoexame das mamas?', 'select'],
            'frequencia_autoexame' => ['Frequência do autoexame', 'text'],
            'mamografia' => ['Já fez mamografia?', 'select'],
            'ano_mamografia' => ['Ano da mamografia', 'number'],
        ],
        // exames fisicos
        'Exame Físico das Mamas' => [
            'exame_mamas_resultado' => ['Resultado do exame físico das mamas', 'select'],
            'right_mama_altered' => ['Mama direita alterada', 'boolean'],
            'left_mama_altered' => ['Mama esquerda alterada', 'boolean'],
            'alteracoes_exame_mamas' => ['Alterações identificadas', 'multiselect'],
            'descricao_alteracoes_mamas' => ['Descrever e localizar alterações', 'textarea'],
        ],
        'Inspeção da genitália' => [
            'alteracoes_inspecao_genitalia' => ['Alterações identificadas na inspeção', 'multiselect'],
        ],
        'Exame especular' => [
            'secrecao_alterada' => ['Presença de secreção alterada', 'multiselect'],
            'descricao_secrecao' => ['Descrever aspecto e quantidade da secreção', 'textarea'],
            'achados_exame_especular' => ['Achados do exame especular', 'multiselect'],
            'sinal_dst' => ['Sinal de DST', 'multiselect'],
            'descricao_sinal_dst' => ['Descrever sinal de DST', 'textarea'],
            'observacoes_exame_especular' => ['Observações do exame especular', 'textarea'],
        ],
        // outros
        'Antecedentes e cuidados de saúde' => [
            'antecedentes_pessoais' => ['Doenças prévias e atuais', 'textarea'],
            'cirurgias_internacoes' => ['Cirurgias, internações, traumas e transfusões', 'textarea'],
            'alergias' => ['Alergias e reações (medicamentos, alimentos, látex e outras)', 'textarea'],
            'medicamentos' => ['Medicamentos, suplementos e fitoterápicos (dose, via e frequência)', 'textarea'],
            'antecedentes_familiares' => ['Antecedentes familiares e grau de parentesco', 'textarea'],
            'vacinacao' => ['Vacinação e cuidados preventivos', 'textarea'],
        ],
        'Revisão de sistemas' => [
            'sintomas_gerais' => ['Sintomas gerais e constitucionais', 'textarea'],
            'cardiorrespiratorio' => ['Cardiovascular e respiratório', 'textarea'],
            'digestivo_urinario' => ['Digestivo e urinário', 'textarea'],
            'neurologico_musculoesqueletico' => ['Neurológico e musculoesquelético', 'textarea'],
            'pele_endocrino' => ['Pele, mucosas e endócrino', 'textarea'],
        ],
        'Avaliação e plano' => [
            'hipoteses_diagnosticas' => ['Avaliação e hipóteses diagnósticas', 'textarea'],
            'exames' => ['Exames solicitados e resultados avaliados', 'textarea'],
            'conduta' => ['Conduta, orientações e tratamento', 'textarea'],
            'encaminhamentos' => ['Encaminhamentos', 'textarea'],
            'retorno' => ['Retorno e plano de acompanhamento', 'textarea'],
        ],
    ];

    public const CATEGORIAS = [
        'Motivo do atendimento' => [
            'Relato do atendimento' => ['queixa_principal', 'historia_atual'],
        ],
        'Identificação da coleta' => [
            'Dados da requisição' => [
                'requisicao_numero',
                'local_coleta',
                'pedido_medico',
            ],
            'Dados da amostra' => [
                'data_coleta',
                'hora_coleta',
                'material_coleta',
            ],
        ],
        'Sinais vitais e exame físico' => [
            'Sinais vitais' => ['pressao_arterial', 'frequencia_cardiaca', 'frequencia_respiratoria', 'temperatura', 'saturacao'],
            'Medidas corporais' => ['peso', 'altura', 'circunferencia_abdominal'],
            'Exame físico' => ['exame_geral', 'exame_ginecologico'],
        ],
        'Preparo pré-exame' => [
            'Preparo para o exame' => [
                'data_ultimo_preventivo',
                'relacao_sexual_48h',
                'ducha_ou_usg_transvaginal',
                'uso_pomada_intravaginal',
            ],
        ],
        'Antecedentes e cuidados de saúde' => [
            'Histórico de saúde' => ['antecedentes_pessoais', 'cirurgias_internacoes'],
            'Alergias e medicamentos' => ['alergias', 'medicamentos'],
            'Família e prevenção' => ['antecedentes_familiares', 'vacinacao'],
        ],
        'Antecedentes obstétricos' => [
            'Histórico obstétrico' => [
                'menarca',
                'menopausa',
                'primeira_relacao_sexual',
                'gestacoes',
                'numero_partos',
                'tipo_parto',
                'aborto',
                'numero_abortos',
            ],
            'Ciclo menstrual' => [
                'ultima_menstruacao',
                'ciclo_menstrual',
            ],
            'Atividade sexual' => [
                'atividade_sexual',
                'tempo_atividade_sexual',
            ],
            'Resultado do preventivo' => [
                'resultado_ultimo_preventivo',
                'alteracao_preventivo',
            ],
        ],
        'Queixas ginecológicas' => [
            'Seleção de queixas' => [
                'queixas_ginecologicas',
            ],
            'Detalhamento das queixas' => [
                'leucorreia_especificacao',
                'outras_queixas_ginecologicas',
            ],
            'Antecedentes e saúde' => [
                'antecedentes_ginecologicos',
            ],
        ],
        'Método contraceptivo' => [
            'Métodos utilizados' => [
                'metodos_contraceptivos',
                'tempo_contraceptivo_oral',
                'outro_metodo_contraceptivo',
            ],
        ],
        'Eliminações' => [
            'Sintomas urinários e intestinais' => [
                'eliminacoes',
            ],
        ],
        'Hábitos' => [
            'Hábitos e estilo de vida' => [
                'habitos',
            ],
            'Rotina e bem-estar' => [
                'sono_saude_mental',
            ],
            'Contexto social' => [
                'contexto_social',
            ],
        ],
        'Saúde das mamas' => [
            'Hábitos de saúde' => [
                'habitos_saude',
                'nome_medicamento_saude',
                'especificacao_outra_doenca',
                'especificacao_cirurgia_ginecologica',
                'especificacao_cirurgia_mamas',
            ],
            'Autoexame das mamas' => [
                'autoexame_mamas',
                'frequencia_autoexame',
            ],
            'Mamografia' => [
                'mamografia',
                'ano_mamografia',
            ],
        ],
        // exames fisicos
        'Exame Físico das Mamas' => [
            'Avaliação das mamas' => [
                'exame_mamas_resultado',
                'right_mama_altered',
                'left_mama_altered',
                'alteracoes_exame_mamas',
                'descricao_alteracoes_mamas',
            ],
        ],
        'Inspeção da genitália' => [
            'Avaliação da genitália' => [
                'alteracoes_inspecao_genitalia',
            ],
        ],
        'Exame especular' => [
            'Avaliação da secreção' => [
                'secrecao_alterada',
                'descricao_secrecao',
            ],
            'Avaliação do colo e parede vaginal' => [
                'achados_exame_especular',
            ],
            'Sinais de DST' => [
                'sinal_dst',
                'descricao_sinal_dst',
            ],
            'Observações' => [
                'observacoes_exame_especular',
            ],
        ],
        'Revisão de sistemas' => [
            'Avaliação geral e cardiorrespiratória' => ['sintomas_gerais', 'cardiorrespiratorio'],
            'Demais sistemas' => ['digestivo_urinario', 'neurologico_musculoesqueletico', 'pele_endocrino'],
        ],
        'Avaliação e plano' => [
            'Avaliação clínica' => ['hipoteses_diagnosticas', 'exames'],
            'Conduta e acompanhamento' => ['conduta', 'encaminhamentos', 'retorno'],
        ],
    ];

    public static function regras(): array
    {
        $campos = array_merge(...array_values(self::SECOES));
        $regras = ['dados_clinicos' => ['required', 'array:'.implode(',', array_keys($campos))]];
        foreach ($campos as $nome => [$rotulo, $tipo]) {
            $obrigatorio = in_array($nome, ['queixa_principal', 'historia_atual'], true);
            $regras['dados_clinicos.'.$nome] = match (true) {
                $nome === 'ano_mamografia' => [
                    'nullable',
                    'integer',
                    'min:1900',
                    'max:'.now()->year,
                ],

                $tipo === 'number' => [
                    'nullable',
                    'integer',
                    'min:0',
                    'max:120',
                ],

                $tipo === 'decimal' => [
                    'nullable',
                    'numeric',
                    'min:0',
                    'max:1000',
                ],

                $tipo === 'date' => ['nullable', 'date_format:Y-m-d'],
                $tipo === 'time' => ['nullable', 'date_format:H:i'],

                $tipo === 'multiselect' => ['nullable', 'array'],

                $tipo === 'boolean' => ['nullable', 'boolean:strict'],

                default => [
                    $obrigatorio ? 'required' : 'nullable',
                    'string',
                    'max:10000',
                ],
            };
        }
        $regras['dados_clinicos.saturacao'] = ['nullable', 'numeric', 'between:0,100'];
        $regras['dados_clinicos.altura'] = ['nullable', 'numeric', 'gt:0', 'max:3'];

        return $regras;
    }
}
