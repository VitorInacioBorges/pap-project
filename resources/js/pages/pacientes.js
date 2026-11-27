import { api, desabilitarEnquanto, ErroValidacao, limparErros, mostrarErros, protegerPagina } from '../api';
import { formatarTelefone, mascararTelefone } from '../telefone';
import { confirmarReenvio, limparConfirmacaoReenvio } from '../confirmacao-reenvio';

const usuario = await protegerPagina();

if (usuario) {
    const $ = (id) => document.getElementById(id);

    const corpoTabela = $('corpo-tabela');
    const modeloLinha = $('linha-paciente');
    const carregando = $('lista-carregando');
    const vazia = $('lista-vazia');
    const erroLista = $('lista-erro');
    const botaoMais = $('botao-mais');
    const aviso = $('aviso-lista');
    const menuAcoes = $('menu-acoes');
    const painelFiltros = $('painel-filtros');
    const botaoFiltros = $('botao-filtros');
    const janela = $('janela-paciente');
    const formulario = $('form-paciente');
    const confirmar = $('confirmar-exclusao');

    const estado = { busca: '', ordem: 'recentes', status: ['ativos'], pagina: 1, ultimaPagina: 1, itens: [] };
    let requisicao = 0;
    let pacienteDoMenu = null;
    let botaoDoMenu = null;
    let emEdicao = null;
    let temporizadorAviso;

    const nomeDe = (p) => p.dados_pessoais?.nome || p.email;

    const formatarData = (iso) => {
        if (!iso) return '—';
        const [ano, mes, dia] = String(iso).slice(0, 10).split('-');
        return `${dia}/${mes}/${ano}`;
    };

    const avisar = (texto) => {
        aviso.textContent = texto;
        aviso.hidden = false;
        clearTimeout(temporizadorAviso);
        temporizadorAviso = setTimeout(() => {
            aviso.hidden = true;
        }, 4000);
    };

    // ---------- Lista ----------

    const montarLinha = (paciente) => {
        const linha = modeloLinha.content.firstElementChild.cloneNode(true);
        linha.querySelectorAll('[data-campo="nome"]').forEach((el) => {
            el.textContent = nomeDe(paciente);
            el.title = nomeDe(paciente);
        });
        linha.querySelectorAll('[data-campo="cpf"]').forEach((el) => {
            el.textContent = paciente.cpf;
        });
        linha.querySelectorAll('[data-campo="nascimento"]').forEach((el) => {
            el.textContent = formatarData(paciente.dados_pessoais?.data_nascimento);
        });
        linha.querySelectorAll('[data-fichas]').forEach((link) => {
            const quantidade = paciente.fichas_count ?? 0;
            const texto = `${quantidade} ${quantidade === 1 ? 'ficha' : 'fichas'}`;
            const spanTexto = link.querySelector('[data-fichas-texto]');
            if (spanTexto) {
                spanTexto.textContent = texto;
            } else {
                link.textContent = texto;
            }
            link.href = link.dataset.url.replace('__PACIENTE__', paciente.id_paciente);
            if (!['medico', 'academico', 'admin'].includes(usuario.cargo)) link.removeAttribute('href');
            link.setAttribute('aria-label', `${texto} de ${nomeDe(paciente)}`);
        });
        linha.querySelectorAll('[data-criar-ficha]').forEach((link) => {
            link.href = link.dataset.url.replace('__PACIENTE__', paciente.id_paciente);
            link.setAttribute('aria-label', `Criar ficha para ${nomeDe(paciente)}`);
            link.hidden = !paciente.ativo || !['medico', 'academico', 'admin'].includes(usuario.cargo);
        });
        const status = linha.querySelector('[data-campo="status"]');
        status.textContent = paciente.ativo ? 'Ativo' : 'Inativo';
        status.classList.add(...(paciente.ativo ? ['border-ativo', 'text-ativo'] : ['border-perigo', 'text-perigo']));
        const botao = linha.querySelector('[data-acao="menu"]');
        botao.hidden = false;
        botao.setAttribute('aria-label', `Ações de ${nomeDe(paciente)}`);
        botao.addEventListener('click', () => abrirMenu(paciente, botao));
        return linha;
    };

    const desenhar = () => {
        corpoTabela.replaceChildren(...estado.itens.map(montarLinha));
        vazia.hidden = estado.itens.length > 0;
        botaoMais.hidden = estado.pagina >= estado.ultimaPagina;
    };

    const carregar = async ({ acrescentar = false } = {}) => {
        const minha = ++requisicao;
        const parametros = new URLSearchParams({ ordem: estado.ordem, page: String(estado.pagina) });
        if (estado.busca) parametros.set('busca', estado.busca);
        estado.status.forEach((s) => parametros.append('status[]', s));

        erroLista.hidden = true;
        if (!acrescentar) {
            carregando.hidden = false;
            vazia.hidden = true;
        }

        try {
            const resposta = await api(`/pacientes?${parametros}`);
            if (minha !== requisicao) return;
            estado.itens = acrescentar ? [...estado.itens, ...resposta.data] : resposta.data;
            estado.ultimaPagina = resposta.last_page;
            desenhar();
        } catch (erro) {
            if (minha !== requisicao) return;
            $('lista-erro-texto').textContent = erro.message;
            erroLista.hidden = false;
            if (!acrescentar) corpoTabela.replaceChildren();
            botaoMais.hidden = true;
        } finally {
            if (minha === requisicao) carregando.hidden = true;
        }
    };

    const recarregar = () => {
        estado.pagina = 1;
        return carregar();
    };

    // DECISAO: quando a busca dispara — escolhido: ao digitar com espera de 300 ms; alternativas: só no Enter ou na lupa
    let esperaBusca;
    $('campo-busca').addEventListener('input', (evento) => {
        clearTimeout(esperaBusca);
        esperaBusca = setTimeout(() => {
            estado.busca = evento.target.value.trim();
            recarregar();
        }, 300);
    });

    botaoMais.addEventListener('click', () =>
        desabilitarEnquanto(botaoMais, async () => {
            estado.pagina += 1;
            await carregar({ acrescentar: true });
        }),
    );

    $('botao-tentar').addEventListener('click', () => carregar());

    // ---------- Filtros ----------

    const abrirFiltros = (aberto) => {
        painelFiltros.hidden = !aberto;
        botaoFiltros.setAttribute('aria-expanded', aberto ? 'true' : 'false');
        if (aberto) painelFiltros.querySelector('input:checked')?.focus();
    };

    botaoFiltros.addEventListener('click', () => abrirFiltros(painelFiltros.hidden));

    painelFiltros.addEventListener('change', (evento) => {
        const alvo = evento.target;
        if (alvo.name === 'ordem') estado.ordem = alvo.value;
        if (alvo.name === 'status') {
            const marcados = [...painelFiltros.querySelectorAll('input[name="status"]:checked')].map((el) => el.value);
            if (marcados.length === 0) {
                alvo.checked = true;
                return;
            }
            estado.status = marcados;
        }
        recarregar();
    });

    // ---------- Menu de ações ----------

    const fecharMenu = (devolverFoco = true) => {
        if (menuAcoes.hidden) return;
        menuAcoes.hidden = true;
        botaoDoMenu?.setAttribute('aria-expanded', 'false');
        if (devolverFoco) botaoDoMenu?.focus();
        pacienteDoMenu = null;
    };

    function abrirMenu(paciente, botao) {
        if (!menuAcoes.hidden && pacienteDoMenu === paciente) {
            fecharMenu();
            return;
        }
        fecharMenu(false);
        pacienteDoMenu = paciente;
        botaoDoMenu = botao;
        const itemEditar = menuAcoes.querySelector('[data-item="editar"]');
        const itemReenviar = menuAcoes.querySelector('[data-item="reenviar"]');
        const itemAlternar = menuAcoes.querySelector('[data-item="alternar"]');
        const itemExcluir = menuAcoes.querySelector('[data-item="excluir"]');

        if (itemEditar) itemEditar.hidden = usuario.cargo === 'academico';
        if (itemReenviar) itemReenviar.hidden = false;
        if (itemAlternar) {
            itemAlternar.textContent = paciente.ativo ? 'Ocultar' : 'Reativar';
            itemAlternar.hidden = ['medico', 'academico'].includes(usuario.cargo);
        }
        if (itemExcluir) {
            itemExcluir.hidden = ['medico', 'academico'].includes(usuario.cargo);
        }
        menuAcoes.hidden = false;
        const caixa = botao.getBoundingClientRect();
        const largura = menuAcoes.offsetWidth;
        const altura = menuAcoes.offsetHeight;
        const topo = caixa.bottom + 6 + altura > window.innerHeight ? caixa.top - altura - 6 : caixa.bottom + 6;
        menuAcoes.style.top = `${Math.max(8, topo)}px`;
        menuAcoes.style.left = `${Math.min(window.innerWidth - largura - 8, caixa.right - largura)}px`;
        botao.setAttribute('aria-expanded', 'true');
        menuAcoes.querySelector('[role="menuitem"]').focus();
    }

    menuAcoes.addEventListener('keydown', (evento) => {
        const itens = [...menuAcoes.querySelectorAll('[role="menuitem"]')];
        const atual = itens.indexOf(document.activeElement);
        if (evento.key === 'ArrowDown' || evento.key === 'ArrowUp') {
            evento.preventDefault();
            const passo = evento.key === 'ArrowDown' ? 1 : -1;
            itens[(atual + passo + itens.length) % itens.length].focus();
        } else if (evento.key === 'Tab') {
            fecharMenu(false);
        }
    });

    const reenviarSenhaDaLinha = async (paciente) => {
        if (!paciente.ativo) {
            avisar('Reative a paciente antes de reenviar a senha.');
            return;
        }
        try {
            const resposta = await api(`/pacientes/${paciente.id_paciente}/reenviar-senha`, { method: 'POST' });
            avisar(resposta.message);
        } catch (erro) {
            avisar(erro.message);
        }
    };

    menuAcoes.addEventListener('click', (evento) => {
        const item = evento.target.closest('[data-item]')?.dataset.item;
        const paciente = pacienteDoMenu;
        if (!item || !paciente) return;
        fecharMenu(false);
        if (item === 'editar') abrirJanela(paciente);
        if (item === 'reenviar') reenviarSenhaDaLinha(paciente);
        if (item === 'alternar') alternarStatus(paciente);
        if (item === 'excluir') pedirExclusao(paciente);
    });

    document.addEventListener('click', (evento) => {
        if (!menuAcoes.hidden && !menuAcoes.contains(evento.target) && !evento.target.closest('[data-acao="menu"]')) {
            fecharMenu(false);
        }
        if (!painelFiltros.hidden && !painelFiltros.contains(evento.target) && !botaoFiltros.contains(evento.target)) {
            abrirFiltros(false);
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;
        if (!menuAcoes.hidden) fecharMenu();
        if (!painelFiltros.hidden) {
            abrirFiltros(false);
            botaoFiltros.focus();
        }
    });

    window.addEventListener('resize', () => fecharMenu(false));
    window.addEventListener('scroll', () => fecharMenu(false), { passive: true });

    const alternarStatus = async (paciente) => {
        try {
            if (paciente.ativo) {
                await api(`/pacientes/${paciente.id_paciente}`, { method: 'DELETE' });
                avisar(`${nomeDe(paciente)} foi ocultada.`);
            } else {
                await api(`/pacientes/${paciente.id_paciente}/reativar`, { method: 'POST' });
                avisar(`${nomeDe(paciente)} foi reativada.`);
            }
            await recarregar();
        } catch (erro) {
            avisar(erro.message);
        }
    };

    const campoConfirmacao = $('confirmacao-nome');
    const botaoExcluir = $('botao-confirmar-exclusao');
    const erroConfirmacao = $('erro-confirmacao-nome');
    const podeExcluir = () => Boolean(confirmar.dataset.nomeCompleto) && campoConfirmacao.value.trim() === confirmar.dataset.nomeCompleto;
    campoConfirmacao.addEventListener('input', () => {
        if (botaoExcluir.getAttribute('aria-busy') !== 'true') botaoExcluir.disabled = !podeExcluir();
        erroConfirmacao.hidden = true;
        campoConfirmacao.removeAttribute('aria-invalid');
    });

    const pedirExclusao = (paciente) => {
        $('nome-exclusao').textContent = nomeDe(paciente);
        confirmar.dataset.id = paciente.id_paciente;
        confirmar.dataset.nome = nomeDe(paciente);
        confirmar.dataset.nomeCompleto = paciente.dados_pessoais?.nome?.trim() || '';
        campoConfirmacao.value = '';
        botaoExcluir.disabled = true;
        campoConfirmacao.removeAttribute('aria-invalid');
        erroConfirmacao.textContent = 'Cadastre o nome completo da paciente antes de excluí-la.';
        erroConfirmacao.hidden = Boolean(confirmar.dataset.nomeCompleto);
        confirmar.showModal();
        campoConfirmacao.focus();
    };

    $('botao-confirmar-exclusao').addEventListener('click', (evento) =>
        desabilitarEnquanto(evento.currentTarget, async () => {
            if (!podeExcluir()) return;
            try {
                await api(`/pacientes/${confirmar.dataset.id}/excluir`, { method: 'POST', body: { confirmacao_nome: campoConfirmacao.value.trim() } });
                confirmar.close();
                avisar(`${confirmar.dataset.nome} foi excluída.`);
                await recarregar();
            } catch (erro) {
                erroConfirmacao.textContent = erro instanceof ErroValidacao ? (erro.erros.confirmacao_nome?.[0] || erro.message) : erro.message;
                erroConfirmacao.hidden = false;
                campoConfirmacao.setAttribute('aria-invalid', 'true');
                campoConfirmacao.focus();
            }
        }).finally(() => { botaoExcluir.disabled = !podeExcluir(); }),
    );

    // ---------- Janela de cadastro e edição ----------

    const campoCpf = $('campo-cpf');
    const campoTelefone = $('campo-dados-pessoais-telefone');
    campoTelefone.addEventListener('input', () => mascararTelefone(campoTelefone));
    campoCpf.addEventListener('input', () => {
        const d = campoCpf.value.replace(/\D/g, '').slice(0, 11);
        const partes = [d.slice(0, 3), d.slice(3, 6), d.slice(6, 9)].filter(Boolean).join('.');
        campoCpf.value = d.length > 9 ? `${partes}-${d.slice(9)}` : partes;
    });

    const camposDoFormulario = () => [...formulario.querySelectorAll('input[name], select[name]')];

    function abrirJanela(paciente = null) {
        emEdicao = paciente;
        formulario.reset();
        limparErros(formulario);
        $('mensagem-janela').hidden = true;
        $('titulo-janela').textContent = paciente ? 'Editar Paciente' : 'Nova Paciente';
        const avisoSenhaAutomatica = $('aviso-senha-automatica');
        if (avisoSenhaAutomatica) avisoSenhaAutomatica.hidden = Boolean(paciente);
        $('reenvio-senha').hidden = !paciente;
        $('sucesso-reenvio-senha').hidden = true;
        limparConfirmacaoReenvio($('botao-reenviar-senha'), $('aviso-reenvio-senha'));
        $('botao-reenviar-senha').disabled = !paciente?.ativo;
        $('dica-reenvio-senha').textContent = paciente?.ativo
            ? `Envia uma nova senha para ${paciente.email}. Os acessos anteriores serão encerrados.`
            : 'Reative a paciente para reenviar a senha.';

        formulario.querySelectorAll('option[data-temporaria]').forEach((opcao) => opcao.remove());

        if (paciente) {
            const dados = paciente.dados_pessoais ?? {};
            for (const campo of camposDoFormulario()) {
                const [grupo, chave] = campo.name.split('.');
                let valor = chave ? dados[chave] : paciente[grupo];
                if (campo.name === 'senha') valor = '';
                if (campo.type === 'date' && valor) valor = String(valor).slice(0, 10);
                if (campo.tagName === 'SELECT' && valor && ![...campo.options].some((opcao) => opcao.value === valor)) {
                    // Valor de cadastro antigo fora da lista: mantido para não ser apagado sem aviso.
                    const antiga = new Option(`${valor} (valor antigo)`, valor);
                    antiga.dataset.temporaria = '';
                    campo.add(antiga);
                }
                campo.value = valor ?? '';
            }
            campoTelefone.value = formatarTelefone(campoTelefone.value);
        }

        janela.showModal();
        formulario.querySelector('input')?.focus();
    }

    $('botao-nova').addEventListener('click', () => abrirJanela());

    $('botao-reenviar-senha').addEventListener('click', (evento) => {
        const paciente = emEdicao;
        if (!paciente?.ativo) return;
        $('sucesso-reenvio-senha').hidden = true;
        $('mensagem-janela').hidden = true;
        if (!confirmarReenvio(evento.currentTarget, $('aviso-reenvio-senha'))) return;
        desabilitarEnquanto(evento.currentTarget, async () => {
            $('sucesso-reenvio-senha').hidden = true;
            $('mensagem-janela').hidden = true;
            try {
                const resposta = await api(`/pacientes/${paciente.id_paciente}/reenviar-senha`, { method: 'POST' });
                paciente.first_login = true;
                if (emEdicao?.id_paciente !== paciente.id_paciente) return;
                $('sucesso-reenvio-senha').textContent = resposta.message;
                $('sucesso-reenvio-senha').hidden = false;
            } catch (erro) {
                if (emEdicao?.id_paciente !== paciente.id_paciente) return;
                $('mensagem-janela').textContent = erro.message;
                $('mensagem-janela').hidden = false;
            }
        });
    });

    $('cancelar-reenvio-senha').addEventListener('click', () => {
        limparConfirmacaoReenvio($('botao-reenviar-senha'), $('aviso-reenvio-senha'));
        $('botao-reenviar-senha').focus();
    });

    document.querySelectorAll('dialog [data-fechar]').forEach((botao) => {
        botao.addEventListener('click', () => botao.closest('dialog').close());
    });

    const montarCorpo = () => {
        const corpo = { dados_pessoais: {} };
        for (const campo of camposDoFormulario()) {
            const [grupo, chave] = campo.name.split('.');
            let valor = campo.value.trim();
            if (chave) {
                corpo.dados_pessoais[chave] = valor === '' ? null : valor;
            } else if (grupo === 'senha') {
                if (campo.value !== '') corpo.senha = campo.value;
            } else {
                corpo[grupo] = valor;
            }
        }
        return corpo;
    };

    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        limparErros(formulario);
        $('mensagem-janela').hidden = true;

        const corpo = montarCorpo();
        const faltando = {};
        if (!corpo.dados_pessoais.nome) faltando['dados_pessoais.nome'] = ['Informe o nome completo.'];
        if (!corpo.cpf) faltando.cpf = ['Informe o CPF.'];
        if (!corpo.dados_pessoais.data_nascimento) faltando['dados_pessoais.data_nascimento'] = ['Informe a data de nascimento.'];
        if (!corpo.email) faltando.email = ['Informe o e-mail.'];
        if (Object.keys(faltando).length > 0) {
            mostrarErros(formulario, faltando);
            return;
        }

        desabilitarEnquanto($('botao-salvar-paciente'), async () => {
            try {
                if (emEdicao) {
                    await api(`/pacientes/${emEdicao.id_paciente}`, { method: 'PUT', body: corpo });
                } else {
                    await api('/pacientes', { method: 'POST', body: corpo });
                }
                janela.close();
                avisar(emEdicao ? 'Dados da paciente atualizados com sucesso.' : 'Paciente cadastrada com sucesso! A senha temporária foi enviada para o e-mail informado.');
                await recarregar();
            } catch (erro) {
                if (erro instanceof ErroValidacao) {
                    if (!mostrarErros(formulario, erro.erros)) {
                        $('mensagem-janela').textContent = erro.message;
                        $('mensagem-janela').hidden = false;
                    }
                } else {
                    $('mensagem-janela').textContent = erro.message;
                    $('mensagem-janela').hidden = false;
                }
            }
        });
    });

    carregar();
}
