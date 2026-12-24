import { validarTelefone, exibirErroTelefone } from '../../valida_telefone.js';

const form = document.querySelector('form#formInfoPessoal');
const telefoneInput = document.getElementById('telefone');

form.addEventListener('submit', function (event) {
    const telefone = telefoneInput.value;

    if (telefone !== '' && !validarTelefone(telefone)) {
        event.preventDefault();
        exibirErroTelefone(telefoneInput);
    }
});

telefoneInput.addEventListener('input', function () {
    document.getElementById('alerta-telefone')?.remove();
});