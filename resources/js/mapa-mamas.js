// Desenho das mamas do Exame Físico das Mamas (resources/views/patients/_mapa-mamas.blade.php).
// "right" é a mama direita da paciente, desenhada à esquerda de quem olha.

export const CHAVES_MAMAS = { right: 'right_mama_altered', left: 'left_mama_altered' };

const LADOS = Object.keys(CHAVES_MAMAS);

export function pintarMapaMamas(mapa, estado) {
    const leitura = mapa.dataset.modo === 'leitura';

    for (const lado of LADOS) {
        const alterada = Boolean(estado[lado]);
        mapa.querySelector(`[data-mama="${lado}"]`)?.classList.toggle('alterada', alterada);

        const caixa = mapa.querySelector(`[data-mama-lado="${lado}"]`);
        if (!caixa) continue;
        caixa.checked = alterada;

        if (leitura) {
            const situacao = caixa.closest('.lado')?.querySelector('[data-mama-situacao]');
            if (situacao) situacao.textContent = alterada ? 'alterada' : 'sem alteração';
        }
    }
}

export function mostrarMapaMamasLeitura(raiz, dadosClinicos) {
    const mapa = raiz.querySelector('[data-mapa-mamas][data-modo="leitura"]');
    if (!mapa) return false;

    const dados = dadosClinicos || {};
    const temChaves = LADOS.some((lado) => Object.hasOwn(dados, CHAVES_MAMAS[lado]));

    mapa.hidden = !temChaves;
    if (!temChaves) return false;

    pintarMapaMamas(mapa, {
        right: dados[CHAVES_MAMAS.right] === true,
        left: dados[CHAVES_MAMAS.left] === true,
    });

    return true;
}

export function ligarMapaMamasFormulario(formulario) {
    const mapa = formulario.querySelector('[data-mapa-mamas][data-modo="edicao"]');
    if (!mapa) return null;

    const caixas = Object.fromEntries(
        LADOS.map((lado) => [lado, mapa.querySelector(`[data-mama-lado="${lado}"]`)])
    );
    const resultado = formulario.querySelector('[data-clinico="exame_mamas_resultado"]');
    const alteracoes = formulario.querySelectorAll('[data-clinico-multiple="alteracoes_exame_mamas"]');
    const descricao = formulario.querySelector('[data-clinico="descricao_alteracoes_mamas"]');
    const aviso = formulario.querySelector('[data-aviso-mamas-normal]');
    const torax = mapa.querySelector('.torax');

    const repintar = () => {
        pintarMapaMamas(mapa, Object.fromEntries(LADOS.map((lado) => [lado, caixas[lado].checked])));
    };

    // limpar = false ao carregar uma ficha gravada: trava sem apagar o que já estava salvo.
    const atualizarTravas = ({ limpar = true } = {}) => {
        const normal = resultado?.value === 'Normal';
        const apagar = normal && limpar;

        for (const caixa of [...Object.values(caixas), ...alteracoes]) {
            if (apagar) caixa.checked = false;
            caixa.disabled = normal;
        }

        if (descricao) {
            if (apagar) descricao.value = '';
            descricao.disabled = normal;
        }

        if (aviso) aviso.hidden = !normal;
        torax?.classList.toggle('bloqueado', normal);
        repintar();
    };

    for (const lado of LADOS) {
        const caixa = caixas[lado];

        caixa.addEventListener('change', () => {
            if (caixa.checked && resultado && resultado.value !== 'Alterada') {
                resultado.value = 'Alterada';
            }
            repintar();
        });

        mapa.querySelector(`[data-mama="${lado}"]`)?.addEventListener('click', () => {
            if (caixa.disabled) return;
            caixa.checked = !caixa.checked;
            caixa.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    resultado?.addEventListener('change', () => atualizarTravas());

    return {
        ler: () => ({
            [CHAVES_MAMAS.right]: caixas.right.checked,
            [CHAVES_MAMAS.left]: caixas.left.checked,
        }),
        preencher: (dadosClinicos) => {
            const dados = dadosClinicos || {};
            for (const lado of LADOS) {
                caixas[lado].checked = dados[CHAVES_MAMAS[lado]] === true;
            }
            repintar();
        },
        atualizarTravas,
    };
}
