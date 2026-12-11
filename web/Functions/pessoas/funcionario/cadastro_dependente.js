import { validarTelefone, exibirErroTelefone } from '../../valida_telefone.js';

function validarInterno() {
    const telefoneInput = document.getElementById('telefone');
    const telefone = telefoneInput.value;

    if (!validarTelefone(telefone)) {
        exibirErroTelefone(telefoneInput);
        return false;
    }

    return true;
}

document.getElementById('form-cadastro-dependente').addEventListener('submit', function(event) {
    if (!validarInterno()) {
        event.preventDefault();
    }
});