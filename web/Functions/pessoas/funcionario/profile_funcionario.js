import { validarTelefone, exibirErroTelefone } from '../../valida_telefone.js';

function validarInterno() {
    const telefoneInput = document.getElementById('telefone');
    const telefone = telefoneInput.value;

    if (telefone !== '' && !validarTelefone(telefone)) {
        exibirErroTelefone(telefoneInput);
        return false;
    }

    return true;
}

const form = document.getElementById('form-informacoes-funcionario');

form.addEventListener('submit', function(event) {
    if (!validarInterno()) {
        event.preventDefault();
    }
});