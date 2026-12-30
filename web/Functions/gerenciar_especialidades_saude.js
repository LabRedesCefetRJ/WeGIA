(function ($) {
  'use strict';

  const form = document.getElementById('form-especialidade');
  const feedback = document.getElementById('feedback-especialidades');

  function informar(mensagem, tipo) {
    feedback.className = 'alert alert-' + tipo;
    feedback.textContent = mensagem;
    feedback.hidden = false;
  }

  async function requisicao(metodo, dados = {}) {
    const resposta = await fetch('../../controle/control.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ nomeClasse: 'SaudeEspecialidadeControle', metodo, ...dados })
    });
    const resultado = await resposta.json();
    if (!resposta.ok || resultado.status !== 'sucesso') {
      throw new Error(resultado.mensagem || 'Não foi possível concluir a operação.');
    }
    return resultado;
  }

  const colunas = [
    {
      data: 'descricao',
      render: valor => $('<span>').text(valor || 'Sem descrição').html()
    },
    { data: 'funcionarios', className: 'text-center' }
  ];

  if (form) {
    colunas.push({
      data: null,
      orderable: false,
      searchable: false,
      className: 'text-center text-nowrap',
      render(valor, tipo, item) {
        if (tipo !== 'display') return '';
        const editar = $('<button type="button" data-acao="editar" class="btn btn-primary btn-sm" title="Editar" aria-label="Editar"><i class="fa fa-pencil"></i></button>');
        const excluir = $('<button type="button" data-acao="excluir" class="btn btn-danger btn-sm" title="Excluir" aria-label="Excluir"><i class="fa fa-trash"></i></button>');
        const grupo = $('<span>');
        if (item.impedimento) {
          excluir.prop('disabled', true).css('pointer-events', 'none');
          grupo.attr({ title: item.impedimento, tabindex: 0, 'aria-label': item.impedimento });
          grupo.addClass('exclusao-bloqueada');
        }
        return $('<div>').append(editar, ' ', grupo.append(excluir)).html();
      }
    });
  }

  $('#especialidades').one('init.dt', function () {
    const rotulo = document.querySelector('#especialidades_filter label');
    const busca = rotulo.querySelector('input');
    busca.setAttribute('aria-label', 'Buscar');
    rotulo.replaceChildren(busca);
  });

  const tabela = $('#especialidades').DataTable({
    autoWidth: false,
    columns: colunas,
    language: { url: '../../assets/vendor/jquery-datatables/i18n/pt-BR.json' },
    ajax: async function (_, carregar) {
      try {
        const resultado = await requisicao('listar');
        carregar({ data: resultado.especialidades });
      } catch (erro) {
        informar(erro.message, 'danger');
        carregar({ data: [] });
      }
    }
  });

  if (!form) return;

  $('#especialidades')
    .on('click', 'tbody button[data-acao]:enabled', function () {
      const item = tabela.row($(this).closest('tr')).data();
      abrir(this.dataset.acao, item);
    })
    .on('click focusin', '.exclusao-bloqueada', function () {
      informar(this.title, 'warning');
    });

  const modal = $('#modal-especialidade');
  const campo = document.getElementById('descricao-especialidade');
  const erro = document.getElementById('erro-especialidade');
  const confirmar = form.querySelector('[type="submit"]');
  let metodo;
  let id;

  function abrir(acao, item = {}) {
    metodo = acao;
    id = item.id;
    const excluir = acao === 'excluir';
    const cadastrar = acao === 'cadastrar';
    feedback.hidden = true;
    erro.hidden = true;
    campo.disabled = excluir;
    campo.value = item.descricao || '';
    document.getElementById('campo-descricao').hidden = excluir;
    document.getElementById('titulo-especialidade').textContent = excluir ? 'Excluir especialidade' : cadastrar ? 'Nova especialidade' : 'Editar especialidade';
    const aviso = document.getElementById('aviso-especialidade');
    aviso.textContent = excluir
      ? 'Deseja realmente excluir a especialidade “' + (item.descricao || 'Sem descrição') + '”? Esta ação não poderá ser desfeita.'
      : item.impedimento ? 'A alteração será refletida nas consultas dos registros vinculados.' : '';
    aviso.hidden = !aviso.textContent;
    confirmar.textContent = excluir ? 'Excluir' : cadastrar ? 'Cadastrar' : 'Salvar alterações';
    confirmar.className = excluir ? 'btn btn-danger' : 'btn btn-primary';
    modal.modal('show');
  }

  $('#nova-especialidade').on('click', () => abrir('cadastrar'));
  modal.on('shown.bs.modal', () => {
    if (!campo.disabled) campo.focus();
  }).on('hide.bs.modal', evento => {
    if (confirmar.disabled) evento.preventDefault();
  }).on('hidden.bs.modal', () => {
    form.reset();
    erro.textContent = '';
    id = metodo = null;
  });

  form.addEventListener('submit', async evento => {
    evento.preventDefault();
    if (!metodo || confirmar.disabled) return;
    confirmar.disabled = true;
    try {
      const dados = { id, csrf_token: form.elements.csrf_token.value };
      if (metodo !== 'excluir') dados.descricao = window.validarEspecialidadeSaude(campo.value);
      const resultado = await requisicao(metodo, dados);
      confirmar.disabled = false;
      modal.modal('hide');
      informar(resultado.mensagem, 'success');
      tabela.ajax.reload(null, false);
    } catch (e) {
      erro.textContent = e.message;
      erro.hidden = false;
    } finally {
      confirmar.disabled = false;
    }
  });
})(jQuery);
