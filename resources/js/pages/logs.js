import { api, desabilitarEnquanto, protegerPagina, rotuloCargo } from '../api';

const usuario = await protegerPagina();

if (usuario) {
    const $ = (id) => document.getElementById(id);

    const corpoLogs = $('corpo-logs');
    const modeloLinha = $('modelo-linha-log');
    const carregando = $('logs-carregando');
    const vazio = $('logs-vazio');
    const erroBox = $('logs-erro');
    const erroTexto = $('logs-erro-texto');
    const botaoMais = $('botao-mais-logs');
    const campoBusca = $('campo-busca-logs');
    const filtroAcao = $('filtro-tipo-acao');

    const estado = {
        busca: '',
        acao: '',
        pagina: 1,
        ultimaPagina: 1,
        itens: [],
    };

    let requisicao = 0;
    let debounceBusca = null;

    const CONFIG_ACOES = {
        criar_ficha: { rotulo: 'Ficha Criada', classes: ['bg-emerald-50', 'text-emerald-700', 'border-emerald-300'] },
        editar_ficha: { rotulo: 'Ficha Editada', classes: ['bg-amber-50', 'text-amber-700', 'border-amber-300'] },
        excluir_ficha: { rotulo: 'Ficha Excluída', classes: ['bg-rose-50', 'text-rose-700', 'border-rose-300'] },
        cadastrar_paciente: { rotulo: 'Paciente Criado', classes: ['bg-emerald-50', 'text-emerald-700', 'border-emerald-300'] },
        editar_paciente: { rotulo: 'Paciente Editado', classes: ['bg-amber-50', 'text-amber-700', 'border-amber-300'] },
        desativar_paciente: { rotulo: 'Paciente Ocultado', classes: ['bg-rose-50', 'text-rose-700', 'border-rose-300'] },
        reativar_paciente: { rotulo: 'Paciente Reativado', classes: ['bg-cyan-50', 'text-cyan-700', 'border-cyan-300'] },
        excluir_paciente: { rotulo: 'Paciente Excluído', classes: ['bg-red-100', 'text-red-800', 'border-red-400'] },
        cadastrar_colaborador: { rotulo: 'Colaborador Criado', classes: ['bg-blue-50', 'text-blue-700', 'border-blue-300'] },
        desativar_colaborador: { rotulo: 'Colaborador Desativado', classes: ['bg-rose-50', 'text-rose-700', 'border-rose-300'] },
    };

    const formatarData = (iso) => {
        try {
            return new Intl.DateTimeFormat('pt-BR', {
                dateStyle: 'short',
                timeStyle: 'medium',
            }).format(new Date(iso));
        } catch {
            return iso || '';
        }
    };

    const montarLinha = (log) => {
        const linha = modeloLinha.content.firstElementChild.cloneNode(true);
        const dataFormatada = formatarData(log.created_at);

        linha.querySelectorAll('[data-log-data]').forEach((el) => {
            el.textContent = dataFormatada;
            el.dateTime = log.created_at;
        });

        const nomeUsuario = log.usuario?.nome || log.usuario?.alias || 'Sistema';
        linha.querySelectorAll('[data-log-usuario]').forEach((el) => {
            el.textContent = nomeUsuario;
            el.title = nomeUsuario;
        });

        const cargoUsuario = log.usuario ? rotuloCargo(log.usuario.cargo) : '';
        linha.querySelectorAll('[data-log-cargo]').forEach((el) => {
            el.textContent = cargoUsuario;
        });

        const conf = CONFIG_ACOES[log.acao] || { rotulo: log.acao, classes: ['bg-gray-100', 'text-gray-700', 'border-gray-200'] };
        linha.querySelectorAll('[data-log-badge]').forEach((el) => {
            el.textContent = conf.rotulo;
            el.classList.add(...conf.classes);
        });

        linha.querySelectorAll('[data-log-descricao]').forEach((el) => {
            el.textContent = log.descricao;
        });

        return linha;
    };

    const desenhar = () => {
        corpoLogs.replaceChildren(...estado.itens.map(montarLinha));
        vazio.hidden = estado.itens.length > 0;
        botaoMais.hidden = estado.pagina >= estado.ultimaPagina;
    };

    const carregar = async ({ acrescentar = false } = {}) => {
        const minha = ++requisicao;
        const params = new URLSearchParams({ page: String(estado.pagina) });
        if (estado.busca) params.set('busca', estado.busca);
        if (estado.acao) params.set('acao', estado.acao);

        erroBox.hidden = true;
        if (!acrescentar) {
            carregando.hidden = false;
            vazio.hidden = true;
        }

        try {
            const resposta = await api(`/logs?${params.toString()}`);
            if (minha !== requisicao) return;

            estado.itens = acrescentar ? [...estado.itens, ...resposta.data] : resposta.data;
            estado.ultimaPagina = resposta.last_page;
            desenhar();
        } catch (erro) {
            if (minha !== requisicao) return;
            erroTexto.textContent = erro.message || 'Não foi possível carregar o histórico de logs.';
            erroBox.hidden = false;
        } finally {
            if (minha === requisicao) carregando.hidden = true;
        }
    };

    campoBusca?.addEventListener('input', () => {
        clearTimeout(debounceBusca);
        debounceBusca = setTimeout(() => {
            estado.busca = campoBusca.value.trim();
            estado.pagina = 1;
            carregar();
        }, 300);
    });

    filtroAcao?.addEventListener('change', () => {
        estado.acao = filtroAcao.value;
        estado.pagina = 1;
        carregar();
    });

    botaoMais?.addEventListener('click', () => {
        if (estado.pagina >= estado.ultimaPagina) return;
        estado.pagina++;
        desabilitarEnquanto(botaoMais, () => carregar({ acrescentar: true }));
    });

    carregar();
}
