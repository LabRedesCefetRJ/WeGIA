(function (global) {
  'use strict';

  global.adicionarEspecialidadeSaude = async function (selectId) {
    const select = document.getElementById(selectId);
    const form = select ? select.closest('form') : null;
    const token = form ? form.querySelector('[name="csrf_token"]') : null;
    if (!select || !token) {
      global.alert('Não foi possível preparar o cadastro da especialidade.');
      return;
    }

    const descricao = global.prompt('Cadastre uma nova especialidade de Saúde:');
    if (!descricao || !descricao.trim()) {
      return;
    }

    try {
      const resposta = await fetch('../../controle/control.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          nomeClasse: 'FuncionarioControle',
          metodo: 'incluirEspecialidadeSaude',
          descricao: descricao.trim(),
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
