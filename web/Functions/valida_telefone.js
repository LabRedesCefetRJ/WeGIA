const dddsValidos = [
    '11', '12', '13', '14', '15', '16', '17', '18', '19',
    '21', '22', '24', '27', '28',
    '31', '32', '33', '34', '35', '37', '38',
    '41', '42', '43', '44', '45', '46', '47', '48', '49',
    '51', '53', '54', '55',
    '61', '62', '64', '65', '66', '67', '68', '69',
    '71', '73', '74', '75', '77', '79',
    '81', '82', '83', '84', '85', '86', '87', '88', '89',
    '91', '92', '93', '94', '95', '96', '97', '98', '99'
];

function obterErroTelefone(telefone) {
    const numero = (telefone ?? '').replace(/\D/g, '');
    if (!numero) return 'Informe o telefone com DDD.';
    if (numero.length < 2) return 'DDD incompleto. Informe os dois dígitos do DDD antes do telefone.';

    const ddd = numero.slice(0, 2);
    if (!dddsValidos.includes(ddd)) return `O DDD ${ddd} não é válido. Confira o DDD do telefone.`;
    if (numero.length === 2) return 'Falta o número do telefone. Após o DDD, digite 8 dígitos para fixo ou 9 para celular.';
    if (numero.length > 11) return 'O telefone deve ter no máximo 11 dígitos, incluindo o DDD.';

    const local = numero.slice(2);
    if (local.startsWith('9') && local.length < 9) {
        return 'Telefone celular incompleto. Digite 9 dígitos após o DDD, contando o 9 inicial.';
    }
    if (local.length < 8) return 'Telefone incompleto. Digite 8 dígitos após o DDD para fixo ou 9 para celular.';
    if (local.length === 8 && !/^[2-5]/.test(local)) {
        return 'O telefone fixo deve começar com 2, 3, 4 ou 5 após o DDD.';
    }
    if (local.length === 9 && !local.startsWith('9')) {
        return 'O telefone celular deve começar com 9 após o DDD. Se for fixo, informe apenas 8 dígitos após o DDD.';
    }
    return null;
}

export function validarTelefone(telefone) {
    return obterErroTelefone(telefone) === null;
}

function formatarTelefone(valor) {
    const numero = valor.replace(/\D/g, '').slice(0, 11);
    if (numero.length <= 2) return numero;

    const ddd = numero.slice(0, 2);
    const parteLocal = numero.slice(2);
    const corte = parteLocal.length === 9 || parteLocal.startsWith('9') ? 5 : 4;
    const sufixo = parteLocal.length > corte ? '-' + parteLocal.slice(corte) : '';
    return '(' + ddd + ')' + parteLocal.slice(0, corte) + sufixo;
}

export function limparErroTelefone(input) {
    input.removeAttribute('aria-invalid');
    input.classList.remove('is-invalid');
    if (input.nextElementSibling?.classList.contains('alerta-telefone')) {
        input.nextElementSibling.remove();
    }
}

export function exibirErroTelefone(input, mensagem = obterErroTelefone(input.value)) {
    exibirAlertaTelefone(input, mensagem, 'danger');
}

function exibirAlertaTelefone(input, mensagem, tipo) {
    limparErroTelefone(input);
    if (!mensagem) return;
    const alerta = document.createElement('div');
    alerta.className = `alert alert-${tipo} alerta-telefone`;
    alerta.setAttribute('role', tipo === 'warning' ? 'status' : 'alert');
    alerta.textContent = mensagem;
    if (tipo === 'danger') input.setAttribute('aria-invalid', 'true');
    input.after(alerta);
}

const seletorTelefone = 'input[type="tel"][name="telefone"]';

export function preencherTelefone(input, valor) {
    limparErroTelefone(input);
    const telefone = String(valor ?? '').trim();
    input.value = telefone.toLowerCase() === 'null' ? '' : telefone;
    if (validarTelefone(input.value)) input.value = formatarTelefone(input.value);
}

function aplicarMascara(input) {
    limparErroTelefone(input);
    const valor = input.value;
    const formatado = formatarTelefone(valor);
    if (valor.replace(/\D/g, '').length > 11) {
        const erro = obterErroTelefone(formatado);
        if (erro) {
            exibirErroTelefone(input, erro);
        } else {
            exibirAlertaTelefone(input, 'O telefone aceita até 11 dígitos com o DDD. Os dígitos excedentes foram descartados. Confira o número.', 'warning');
        }
    }
    if (valor === formatado) return;

    // Preserve a posição do cursor quando a máscara inserir ou remover separadores.
    const digitosAntes = valor.slice(0, input.selectionStart).replace(/\D/g, '').length;
    input.value = formatado;
    let posicao = 0;
    let digitos = 0;
    while (posicao < formatado.length && digitos < digitosAntes) {
        if (/\d/.test(formatado[posicao])) digitos++;
        posicao++;
    }
    input.setSelectionRange(posicao, posicao);
}

// O limite do HTML protege o campo durante o carregamento. A máscara conta
// apenas os dígitos para permitir colar números com espaços e pontuação.
document.addEventListener('focusin', event => {
    const input = event.target;
    if (!input.matches(seletorTelefone)) return;
    input.removeAttribute('maxlength');
}, true);

document.addEventListener('input', event => {
    if (event.target.matches(seletorTelefone)) aplicarMascara(event.target);
}, true);

document.addEventListener('blur', event => {
    const input = event.target;
    if (!input.matches(seletorTelefone) || input.matches(':disabled') || input.readOnly) return;
    input.value = formatarTelefone(input.value);
    if (input.value) {
        const mensagem = obterErroTelefone(input.value);
        if (mensagem) exibirErroTelefone(input, mensagem);
    }
}, true);

document.addEventListener('invalid', event => {
    const input = event.target;
    if (!input.matches(seletorTelefone) || !input.validity.valueMissing) return;
    event.preventDefault();
    exibirErroTelefone(input);
}, true);

document.addEventListener('reset', event => {
    event.target.querySelectorAll(seletorTelefone).forEach(limparErroTelefone);
}, true);

export function validarCampoTelefone(input) {
    if (input.matches(':disabled') || input.readOnly) return true;
    const mensagem = input.required || input.value.trim() ? obterErroTelefone(input.value) : null;
    if (!mensagem) {
        limparErroTelefone(input);
        return true;
    }

    exibirErroTelefone(input, mensagem);
    input.focus();
    return false;
}

// Interceptar também formulários carregados em modais antes do envio por AJAX.
document.addEventListener('submit', event => {
    for (const input of event.target.querySelectorAll(seletorTelefone)) {
        if (validarCampoTelefone(input)) continue;
        event.preventDefault();
        event.stopImmediatePropagation();
        return;
    }
}, true);
