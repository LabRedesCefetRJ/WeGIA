export function validarTelefone(telefone) {
    if (!telefone) return false;

    let numero = telefone.replace(/\D/g, '');
    let tamanho = numero.length;

    if (tamanho !== 10 && tamanho !== 11) {
        return false;
    }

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

    let ddd = numero.substring(0, 2);

    if (!dddsValidos.includes(ddd)) {
        return false;
    }

    let resto = numero.substring(2);

    if (tamanho === 11) {
        if (resto[0] !== '9') {
            return false;
        }
    }

    if (tamanho === 10) {
        if (!['2', '3', '4', '5'].includes(resto[0])) {
            return false;
        }
    }

    return true;
}

export function exibirErroTelefone(input){
    const alertaExistente = document.getElementById('alerta-telefone');
    if (alertaExistente) {
        alertaExistente.remove();
    }
    
    const divAlerta = document.createElement('div');
    divAlerta.id = 'alerta-telefone';


    divAlerta.className = 'alert alert-danger';
    divAlerta.textContent = 'Telefone inválido. Por favor, insira um número de telefone válido.';
    input.parentNode.insertBefore(divAlerta, input.nextSibling);
}
