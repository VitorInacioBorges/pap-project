import { api, desabilitarEnquanto, ErroValidacao, limparErros, mostrarErros, protegerPagina } from '../api';
import { revelarSecao } from '../rolagem-secao';
import { fecharOutrasSecoes, lerSecaoUnica, salvarSecaoUnica } from '../preferencias-ficha';
import { ligarMapaMamasFormulario, mostrarMapaMamasLeitura } from '../mapa-mamas';

const usuario = await protegerPagina();

if (usuario) {
    const $ = (id) => document.getElementById(id);
    const pagina = $('pagina-fichas');
    const cadastro = pagina.dataset.cadastro === 'true';
    const caminho = `/pacientes/${encodeURIComponent(pagina.dataset.paciente)}`;
    const formulario = $('form-ficha');
    const mapaMamas = formulario ? ligarMapaMamasFormulario(formulario) : null;

    // Destaca os campos cujo valor foi alterado pelo usuário.
    const valoresIniciais = new Map();

    const obterValorCampo = (campo) => {
        return campo.type === 'checkbox'
            ? campo.checked
            : campo.value;
    };

    const registrarValoresIniciais = () => {
        valoresIniciais.clear();

        formulario.querySelectorAll(
            'input:not([type="hidden"]):not([type="submit"]):not([type="button"]), select, textarea'
        ).forEach((campo) => {
            valoresIniciais.set(campo, obterValorCampo(campo));
            campo.classList.remove('ficha-controle-alterado');
        });
    };

    const atualizarDestaqueCampo = (campo) => {
        if (!valoresIniciais.has(campo)) return;

        const alterado = obterValorCampo(campo) !== valoresIniciais.get(campo);

        campo.classList.toggle('ficha-controle-alterado', alterado);
    };

    const atualizarDestaqueTodosCampos = () => {
        formulario.querySelectorAll(
            'input:not([type="hidden"]):not([type="submit"]):not([type="button"]), select, textarea'
        ).forEach(atualizarDestaqueCampo);
    };

    formulario?.addEventListener('input', (evento) => {
        atualizarDestaqueCampo(evento.target);
    });

    formulario?.addEventListener('change', (evento) => {
        atualizarDestaqueCampo(evento.target);
    });

    // Registra os valores iniciais quando a página é carregada.
    const secoes = formulario?.querySelectorAll('[data-secao-ficha]') ?? [];
    const chavePreferencia = `pap.ficha.secao-unica.${usuario.alias || usuario.email}`;
    let secaoUnica = lerSecaoUnica(chavePreferencia);
    let ultimaSecao = [...secoes].find((secao) => secao.open);
    const editarId = new URLSearchParams(window.location.search).get('editar');

    if (cadastro && editarId) {
        const titulo = $('titulo-fichas');
        if (titulo) titulo.textContent = `Editar ficha #${editarId}`;
        const botaoSalvar = $('salvar-ficha');
        if (botaoSalvar) botaoSalvar.textContent = 'Salvar alterações';
    }

    const btnReenviarSenha = $('botao-reenviar-senha-fichas');
    const avisoReenviarSenha = $('aviso-reenviar-senha-fichas');
    if (btnReenviarSenha) {
        btnReenviarSenha.addEventListener('click', () => {
            desabilitarEnquanto(btnReenviarSenha, async () => {
                avisoReenviarSenha.hidden = true;
                try {
                    const resposta = await api(`${caminho}/reenviar-senha`, { method: 'POST' });
                    avisoReenviarSenha.textContent = resposta.message;
                    avisoReenviarSenha.hidden = false;
                } catch (erro) {
                    avisoReenviarSenha.textContent = erro.message;
                    avisoReenviarSenha.hidden = false;
                }
            });
        });
    }
    pagina.addEventListener('click', (evento) => {
        const resumo = evento.target.closest('summary');
        if (!resumo) return;
        const secao = resumo.parentElement;
        requestAnimationFrame(() => {
            if (!evento.defaultPrevented && secao.open) {
                if (secao.matches('[data-secao-ficha]')) {
                    ultimaSecao = secao;
                    fecharOutrasSecoes(secao, secoes, secaoUnica);
                }
                revelarSecao(secao, formulario?.contains(secao) ? $('acoes-ficha') : null);
            }
        });
    });
    let proximaPagina = 1;

    const mostrarErro = (erro) => {
        $('erro-fichas-texto').textContent = erro.message;
        $('erro-fichas').hidden = false;
    };

    const carregarFichas = async (numero = 1) => {
        $('erro-fichas').hidden = true;
        const resposta = await api(`${caminho}/fichas?page=${numero}`);
        if (numero === 1) $('lista-fichas').replaceChildren();
        for (const ficha of resposta.data) {
            const item = $('modelo-ficha').content.firstElementChild.cloneNode(true);
            item.querySelector('[data-numero]').textContent = `Ficha #${ficha.id}`;
            const data = item.querySelector('[data-data]');
            data.dateTime = ficha.data_atendimento;
            data.textContent = new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(ficha.data_atendimento));
            item.querySelector('[data-responsavel]').textContent = ficha.usuario?.nome || ficha.usuario?.alias || 'Responsável indisponível';
            item.querySelector('[data-observacoes]').textContent = ficha.observacoes || 'Sem observações.';
            
            const dados = ficha.dados_clinicos || {};

            item.querySelectorAll('[data-item-clinico]').forEach((linha) => {
                const valor = dados[linha.dataset.itemClinico];
                const resposta = linha.querySelector('[data-valor-clinico]');

                const vazio = valor === null || valor === undefined || valor === '';

                linha.hidden = vazio;

                if (vazio) return;

                resposta.replaceChildren();

                if (linha.dataset.tipoClinico === 'multiselect') {
                    const opcoes = String(valor)
                        .split(',')
                        .map((opcao) => opcao.trim())
                        .filter(Boolean);

                    opcoes.forEach((opcao) => {
                        const etiqueta = document.createElement('span');

                        etiqueta.className =
                            'inline-flex rounded-lg bg-pap-fundo px-2.5 py-1 text-sm font-medium text-pap-escuro';

                        etiqueta.textContent = opcao;
                        resposta.append(etiqueta);
                    });

                    resposta.classList.add('flex', 'flex-wrap', 'gap-2');
                } else {
                    let texto = String(valor);

                    if (linha.dataset.tipoClinico === 'date' && /^\d{4}-\d{2}-\d{2}/.test(texto)) {
                        const [ano, mes, dia] = texto.slice(0, 10).split('-');
                        texto = `${dia}/${mes}/${ano}`;
                    }

                    resposta.textContent = texto;
                }
            });

            mostrarMapaMamasLeitura(item, ficha.dados_clinicos);

            item.querySelectorAll('[data-secao-clinica]').forEach((secao) => {
                const campos = secao.querySelectorAll('[data-item-clinico]');
                secao.hidden = !Array.from(campos).some((campo) => !campo.hidden)
                    && !secao.querySelector('[data-mapa-mamas]:not([hidden])');
            });

            item.querySelector('[data-legado]').hidden = Boolean(ficha.dados_clinicos);
            const btnEditar = item.querySelector('[data-editar-ficha]');
            if (btnEditar) {
                if (['medico', 'academico', 'admin'].includes(usuario.cargo)) {
                    btnEditar.href = `${window.location.pathname}/criar?editar=${ficha.id}`;
                    btnEditar.hidden = false;
                } else {
                    btnEditar.hidden = true;
                }
            }
            $('lista-fichas').append(item);
        }
        proximaPagina = resposta.current_page + 1;
        $('mais-fichas').hidden = resposta.current_page >= resposta.last_page;
        $('fichas-vazias').hidden = resposta.total > 0;
    };

    const dependenciasSaude = {
        nome_medicamento_saude: 'Usa medicamento',
        especificacao_outra_doenca: 'Outra doença',
        especificacao_cirurgia_ginecologica: 'Fez cirurgia ginecológica',
        especificacao_cirurgia_mamas: 'Fez cirurgia das mamas',
    };

    const atualizarCamposDependentesSaude = () => {
        for (const [nomeCampo, opcao] of Object.entries(dependenciasSaude)) {
            const campo = formulario.querySelector(`[data-clinico="${nomeCampo}"]`);
            const marcado = [...formulario.querySelectorAll('[data-clinico-multiple="habitos_saude"]')]
                .some((checkbox) => checkbox.value === opcao && checkbox.checked);

            if (campo) {
                campo.disabled = !marcado;
                if (!marcado) campo.value = '';
            }
        }
    };

    const atualizarCampoAbortos = () => {
        const campoAborto = formulario?.querySelector(
            '[data-clinico="aborto"]'
        );

        const campoNumeroAbortos = formulario?.querySelector(
            '[data-clinico="numero_abortos"]'
        );

        if (!campoAborto || !campoNumeroAbortos) return;

        const houveAborto = campoAborto.value === 'Sim';

        campoNumeroAbortos.disabled = !houveAborto;

        if (!houveAborto) {
            campoNumeroAbortos.value = '';
            campoNumeroAbortos.blur();
        }
    };

    const atualizarCamposDependentesMamas = () => {
        const dependencias = {
            autoexame_mamas: 'frequencia_autoexame',
            mamografia: 'ano_mamografia',
        };

        for (const [nomePergunta, nomeCampo] of Object.entries(dependencias)) {
            const pergunta = formulario.querySelector(
                `[data-clinico="${nomePergunta}"]`
            );

            const campo = formulario.querySelector(
                `[data-clinico="${nomeCampo}"]`
            );

            if (!pergunta || !campo) continue;

            const respostaSim = pergunta.value === 'Sim';

            campo.disabled = !respostaSim;

            if (!respostaSim) {
                campo.value = '';
                campo.blur();
            }
        }
    };

    const atualizarCamposDependentesExames = () => {
        const dependencias = {
            descricao_secrecao: {
                grupo: 'secrecao_alterada',
                opcao: 'Presença de secreção alterada',
            },
            descricao_sinal_dst: {
                grupo: 'sinal_dst',
                opcao: 'Sinal de DST',
            },
        };

        for (const [nomeCampo, dependencia] of Object.entries(dependencias)) {
            const campo = formulario.querySelector(
                `[data-clinico="${nomeCampo}"]`
            );

            const marcado = [
                ...formulario.querySelectorAll(
                    `[data-clinico-multiple="${dependencia.grupo}"]`
                ),
            ].some((checkbox) =>
                checkbox.value === dependencia.opcao && checkbox.checked
            );

            if (campo) {
                campo.disabled = !marcado;

                if (!marcado) {
                    campo.value = '';
                }
            }
        }
    };

    formulario?.addEventListener('change', (evento) => {
        if (evento.target.matches('[data-clinico="aborto"]')) {
            atualizarCampoAbortos();
        }

        if (evento.target.matches(
            '[data-clinico="autoexame_mamas"], [data-clinico="mamografia"]'
        )) {
            atualizarCamposDependentesMamas();
        }

        atualizarDestaqueTodosCampos();
    });

    const carregar = async () => {
        $('erro-fichas').hidden = true;
        try {
            const paciente = await api(caminho);
            $('identificacao-paciente').textContent = `${paciente.dados_pessoais?.nome || paciente.email} · CPF ${paciente.cpf}`;
            const dados = paciente.dados_pessoais || {};
            const nascimento = dados.data_nascimento?.slice(0, 10).split('-').reverse().join('/');
            const identificacao = { ...dados, nascimento, email: paciente.email };
            document.querySelectorAll('[data-identificacao]').forEach((campo) => {
                campo.textContent = identificacao[campo.dataset.identificacao] || 'Não informado';
            });
            $('identificacao-adicional').hidden = false;
            if (cadastro) {
                if (!paciente.ativo) {
                    throw new Error('Reative a paciente antes de cadastrar uma ficha.');
                }
                if (!editarId) {
                    const agora = new Date();
                    const pad = (n) => String(n).padStart(2, '0');

                    $('data-atendimento').value =
                        `${agora.getFullYear()}-${pad(agora.getMonth() + 1)}-${pad(agora.getDate())}T${pad(agora.getHours())}:${pad(agora.getMinutes())}`;
                }
                if (editarId) {
                    try {
                        const ficha = await api(`/fichas/${encodeURIComponent(editarId)}`);
                        if (ficha.data_atendimento) {
                            const d = new Date(ficha.data_atendimento);
                            if (!isNaN(d.getTime())) {
                                const pad = (n) => String(n).padStart(2, '0');
                                $('data-atendimento').value = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
                            }
                        }
                        if ($('observacoes')) {
                            $('observacoes').value = ficha.observacoes || '';
                        }
                        const clinicos = ficha.dados_clinicos || {};
                        formulario.querySelectorAll('[data-clinico]').forEach((campo) => {
                            const valor = clinicos[campo.dataset.clinico];
                            campo.value = valor !== null && valor !== undefined ? valor : '';
                        });
                        // Recupera as opções múltiplas selecionadas anteriormente.
                        formulario.querySelectorAll('[data-clinico-multiple]').forEach((campo) => {
                            const selecionados = clinicos[campo.dataset.clinicoMultiple] || [];

                            campo.checked = Array.isArray(selecionados)
                                && selecionados.includes(campo.value);
                        });
                        mapaMamas?.preencher(clinicos);
                    } catch (erro) {
                        mostrarErro(erro);
                        return;
                    }
                }
                formulario.hidden = false;
                atualizarCampoAbortos();
                atualizarCamposDependentesMamas();
                mapaMamas?.atualizarTravas({ limpar: false });
                atualizarCamposDependentesSaude();
                atualizarCamposDependentesExames();

                // Registra os valores originais após carregar a ficha.
                registrarValoresIniciais();
            } else {
                $('criar-ficha').hidden = !paciente.ativo;
                await carregarFichas();
            }
        } catch (erro) {
            $('identificacao-paciente').textContent = 'Não foi possível carregar a paciente.';
            mostrarErro(erro);
        }
    };

    $('tentar-fichas').addEventListener('click', (evento) => desabilitarEnquanto(evento.currentTarget, carregar));

    if (cadastro) {
        formulario.addEventListener('change', (evento) => {
            if (evento.target.matches('[data-clinico-multiple="habitos_saude"]')) {
                atualizarCamposDependentesSaude();
            }
            if (
                evento.target.matches(
                    '[data-clinico-multiple="secrecao_alterada"], [data-clinico-multiple="sinal_dst"]'
                )
            ) {
                atualizarCamposDependentesExames();
            }
            atualizarDestaqueTodosCampos();
        });

        const preferencias = $('preferencias-ficha');
        const opcaoSecaoUnica = $('preferencia-secao-unica');
        opcaoSecaoUnica.checked = secaoUnica;
        $('abrir-preferencias-ficha').addEventListener('click', () => preferencias.showModal());
        $('fechar-preferencias-ficha').addEventListener('click', () => preferencias.close());
        opcaoSecaoUnica.addEventListener('change', () => {
            secaoUnica = opcaoSecaoUnica.checked;
            salvarSecaoUnica(chavePreferencia, secaoUnica);
            const aberta = ultimaSecao?.open ? ultimaSecao : [...secoes].find((secao) => secao.open);
            fecharOutrasSecoes(aberta, secoes, secaoUnica);
        });
        formulario.addEventListener('invalid', (evento) => {
            const secao = evento.target.closest('details');
            if (secao) secao.open = true;
        }, true);
        formulario.addEventListener('submit', (evento) => {
            evento.preventDefault();
            if (!formulario.reportValidity()) return;
            desabilitarEnquanto($('salvar-ficha'), async () => {
                limparErros(formulario);
                $('erro-salvar-ficha').hidden = true;
                try {
                    const endpoint = editarId ? `/fichas/${encodeURIComponent(editarId)}` : `${caminho}/fichas`;
                    const metodo = editarId ? 'PUT' : 'POST';
                    const dadosClinicos = Object.fromEntries(
                        [...formulario.querySelectorAll('[data-clinico]')].map((campo) => [
                            campo.dataset.clinico,
                            campo.value.trim() === ''
                                ? null
                                : campo.type === 'number'
                                    ? Number(campo.value)
                                    : campo.value.trim(),
                        ])
                    );

                    // Agrupa as caixas marcadas em arrays.
                    formulario.querySelectorAll('[data-clinico-multiple]').forEach((campo) => {
                        const chave = campo.dataset.clinicoMultiple;

                        if (!dadosClinicos[chave]) {
                            dadosClinicos[chave] = [];
                        }

                        if (campo.checked) {
                            dadosClinicos[chave].push(campo.value);
                        }
                    });
                    Object.assign(dadosClinicos, mapaMamas?.ler() ?? {});
                    await api(endpoint, {
                        method: metodo,
                        body: {
                            data_atendimento: new Date($('data-atendimento').value).toISOString(),
                            observacoes: $('observacoes').value.trim() || null,
                            /*
                            dados_clinicos: Object.fromEntries([...formulario.querySelectorAll('[data-clinico]')].map((campo) => [
                                campo.dataset.clinico,
                                campo.value.trim() === '' ? null : campo.type === 'number' ? Number(campo.value) : campo.value.trim(),
                            ])),
                            */
                            dados_clinicos: dadosClinicos,
                        },
                    });
                    window.location.assign(`${pagina.dataset.lista}?${editarId ? 'editada=1' : 'salva=1'}`);
                } catch (erro) {
                    if (erro instanceof ErroValidacao) {
                        for (const campo of Object.keys(erro.erros)) {
                            const secao = formulario.querySelector(`[data-erro="${CSS.escape(campo)}"]`)?.closest('details');
                            if (secao) secao.open = true;
                        }
                    }
                    if (!(erro instanceof ErroValidacao) || !mostrarErros(formulario, erro.erros)) {
                        $('erro-salvar-ficha').textContent = erro.message;
                        $('erro-salvar-ficha').hidden = false;
                    }
                }
            });
        });
    } else {
        $('ficha-salva').hidden = new URLSearchParams(window.location.search).get('salva') !== '1';
        const elEditada = $('ficha-editada');
        if (elEditada) elEditada.hidden = new URLSearchParams(window.location.search).get('editada') !== '1';
        $('mais-fichas').addEventListener('click', (evento) => desabilitarEnquanto(evento.currentTarget, async () => {
            try {
                await carregarFichas(proximaPagina);
            } catch (erro) {
                mostrarErro(erro);
            }
        }));
    }

    carregar();
}
