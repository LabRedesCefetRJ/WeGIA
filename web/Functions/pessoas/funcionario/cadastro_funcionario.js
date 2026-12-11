import { validarTelefone, exibirErroTelefone } from '../../valida_telefone.js';

const form = document.getElementById('formPrincipal');

form.addEventListener('submit', function(event) {
    const telefoneInput = document.getElementById('telefone');
    const telefone = telefoneInput.value;

    if (telefone !== '' && !validarTelefone(telefone)) {
        exibirErroTelefone(telefoneInput);
        event.preventDefault();
    }
});