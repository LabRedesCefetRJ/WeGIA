(function (global) {
  'use strict';

  global.validarEspecialidadeSaude = function (entrada) {
    const descricao = entrada.replace(/\p{White_Space}+/gu, ' ').replace(/^ | $/g, '');
    if (!descricao) {
      throw new Error('Informe a descrição da especialidade.');
    }
    if (Array.from(descricao).length > 128) {
      throw new Error('A especialidade deve ter no máximo 128 caracteres.');
    }
    if (!/^(?:\p{L}\p{M}*)+(?:[ -](?:\p{L}\p{M}*)+)*$/u.test(descricao)) {
      throw new Error('O nome da especialidade deve conter apenas letras, espaços e hífens entre palavras.');
    }

    return descricao;
  };

  global.adicionarEspecialidadeSaude = async function (selectId) {
    const select = document.getElementById(selectId);
    const form = select ? select.closest('form') : null;
    const token = form ? form.querySelector('[name="csrf_token"]') : null;
    if (!select || !token) {
      global.alert('Não foi possível preparar o cadastro da especialidade.');
      return;
    }

    const entrada = global.prompt('Cadastre uma nova especialidade de Saúde:');
    if (entrada === null) {
      return;
    }

    try {
      const descricao = global.validarEspecialidadeSaude(entrada);
      const resposta = await fetch('../../controle/control.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          nomeClasse: 'FuncionarioControle',
          metodo: 'incluirEspecialidadeSaude',
          descricao,
          csrf_token: token.value
        })
      });
      const dados = await resposta.json();
      if (!resposta.ok || dados.status !== 'sucesso') {
        throw new Error(dados.mensagem || 'Não foi possível cadastrar a especialidade.');
      }

      let opcao = Array.from(select.options).find((item) => item.value === String(dados.id));
      if (!opcao) {
        opcao = document.createElement('option');
        opcao.value = String(dados.id);
        opcao.textContent = dados.descricao;
        select.appendChild(opcao);
      }
      opcao.selected = true;
      select.dispatchEvent(new Event('change', { bubbles: true }));
      if (dados.reutilizada) {
        global.alert('Essa especialidade já existia e foi selecionada.');
      }
    } catch (erro) {
      global.alert(erro.message || 'Não foi possível cadastrar a especialidade.');
    }
  };
})(window);
