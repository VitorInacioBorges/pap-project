import { api, desabilitarEnquanto, protegerPagina } from '../api';
import { mostrarMapaMamasLeitura } from '../mapa-mamas';

const usuario = await protegerPagina();

if (usuario) {
    const $ = (id) => document.getElementById(id);
    const formulario = $('form-busca-ficha');
    const campoId = $('campo-id-ficha');
    const botaoBuscar = $('botao-buscar');
    const carregando = $('busca-carregando');
    const erroBox = $('busca-erro');
    const erroTitulo = $('erro-titulo');
    const erroMensagem = $('erro-mensagem');
    const cardResultado = $('card-resultado');

    const formatarData = (iso) => {
        try {
            return new Intl.DateTimeFormat('pt-BR', {
                dateStyle: 'long',
                timeStyle: 'short',
            }).format(new Date(iso));
        } catch {
            return iso || '';
        }
    };

    const buscarFicha = async (id) => {
        carregando.hidden = false;
        erroBox.hidden = true;
        cardResultado.hidden = true;

        await desabilitarEnquanto(botaoBuscar, async () => {
            try {
                const ficha = await api(`/fichas/${encodeURIComponent(id)}`);

                // Preenche dados da ficha
                document.querySelectorAll('[data-ficha-id]').forEach((el) => {
                    el.textContent = ficha.id;
                });

                const dataEl = document.querySelector('[data-ficha-data]');
                if (dataEl) {
                    dataEl.textContent = formatarData(ficha.data_atendimento);
                    dataEl.dateTime = ficha.data_atendimento;
                }

                const respEl = document.querySelector('[data-ficha-responsavel]');
                if (respEl) {
                    respEl.textContent = ficha.usuario?.nome || ficha.usuario?.alias || 'Profissional não identificado';
                }

                const obsEl = document.querySelector('[data-ficha-observacoes]');
                if (obsEl) {
                    obsEl.textContent = ficha.observacoes || 'Sem observações adicionais.';
                }

                // Preenche dados da paciente
                const paciente = ficha.paciente || {};
                const dadosPessoais = paciente.dados_pessoais || {};

                const nomeEl = document.querySelector('[data-paciente-nome]');
                if (nomeEl) {
                    nomeEl.textContent = dadosPessoais.nome || paciente.email || `Paciente #${ficha.paciente_id}`;
                }

                const cpfEl = document.querySelector('[data-paciente-cpf]');
                if (cpfEl) {
                    cpfEl.textContent = paciente.cpf || 'Não informado';
                }

                const codEl = document.querySelector('[data-paciente-codigo]');
                if (codEl) {
                    codEl.textContent = paciente.codigo_paciente || 'Não disponível';
                }

                const emailEl = document.querySelector('[data-paciente-email]');
                if (emailEl) {
                    emailEl.textContent = paciente.email || 'Não informado';
                }

                const linkFichas = $('link-paciente-fichas');
                if (linkFichas) {
                    linkFichas.href = `/pacientes/${encodeURIComponent(ficha.paciente_id)}/fichas`;
                }

                const linkEditar = $('link-editar-ficha');
                if (linkEditar) {
                    if (['medico', 'academico', 'admin'].includes(usuario.cargo)) {
                        linkEditar.href = `/pacientes/${encodeURIComponent(ficha.paciente_id)}/fichas/criar?editar=${ficha.id}`;
                        linkEditar.hidden = false;
                    } else {
                        linkEditar.hidden = true;
                    }
                }

                // Preenche dados clínicos
                const clinicos = ficha.dados_clinicos || {};
                let preenchidos = 0;

                document.querySelectorAll('[data-item-clinico]').forEach((linha) => {
                    const chave = linha.dataset.itemClinico;
                    const valor = clinicos[chave];
                    const temValor = valor !== null && valor !== undefined && valor !== '';

                    linha.hidden = !temValor;
                    const valorEl = linha.querySelector('[data-valor-clinico]');
                    if (valorEl) {
                        valorEl.textContent = temValor ? valor : '';
                    }

                    if (temValor) preenchidos++;
                });

                if (mostrarMapaMamasLeitura(document, clinicos)) preenchidos++;

                const avisoLegado = $('aviso-legado');
                if (avisoLegado) {
                    avisoLegado.hidden = Boolean(ficha.dados_clinicos && preenchidos > 0);
                }

                cardResultado.hidden = false;
                cardResultado.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            } catch (erro) {
                erroTitulo.textContent = 'Ficha não encontrada';
                if (erro.status === 404) {
                    erroMensagem.textContent = `Nenhuma ficha foi localizada com o número #${id}. Verifique o ID e tente novamente.`;
                } else if (erro.status === 403) {
                    erroTitulo.textContent = 'Acesso não autorizado';
                    erroMensagem.textContent = 'Você não possui permissão para visualizar fichas clínicas.';
                } else {
                    erroMensagem.textContent = erro.message || 'Ocorreu um erro ao consultar a ficha.';
                }
                erroBox.hidden = false;
            } finally {
                carregando.hidden = true;
            }
        });
    };

    formulario?.addEventListener('submit', (evento) => {
        evento.preventDefault();
        const id = campoId.value.trim();
        if (!id) {
            campoId.focus();
            return;
        }

        // Atualiza a URL sem recarregar para permitir compartilhar/recarregar a busca
        const url = new URL(window.location.href);
        url.searchParams.set('id', id);
        window.history.replaceState({}, '', url);

        buscarFicha(id);
    });

    // Se a página for aberta já com ?id=X, dispara a busca automaticamente
    const urlParams = new URLSearchParams(window.location.search);
    const idInicial = urlParams.get('id');
    if (idInicial) {
        campoId.value = idInicial;
        buscarFicha(idInicial);
    }
}
