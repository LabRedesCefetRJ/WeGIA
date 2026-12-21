import { validarTelefone, exibirErroTelefone } from '../../valida_telefone.js';

function validarInterno(idTelefone) {
    const telefoneInput = document.getElementById(idTelefone);
    const telefone = telefoneInput.value;

    if (telefone !== '' && !validarTelefone(telefone)) {
        exibirErroTelefone(telefoneInput);
        return false;
    }

    return true;
}

const form = document.getElementById('form-informacoes-funcionario');

form.addEventListener('submit', function(event) {
    if (!validarInterno('telefone')) {
        event.preventDefault();
    }
});

const formFiliacao = document.getElementById('form-filiacao');

formFiliacao.addEventListener('submit', function(event) {
    if (!validarInterno('filiacao_telefone')) {
        event.preventDefault();
    }
});