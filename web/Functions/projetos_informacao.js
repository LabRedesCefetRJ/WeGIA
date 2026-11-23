// Dados dos projetos vindos do PHP
var projetos = window.projetosData || [];

// Função para preencher a tabela
function preencherTabela(listaProjetos) {
  var tbody = $('#tbody-projetos');
  tbody.empty();
  
  if (listaProjetos.length === 0) {
    tbody.append('<tr><td colspan="6" class="text-center">Nenhum projeto encontrado</td></tr>');
    return;
  }
  
  $.each(listaProjetos, function(i, projeto) {
    // Os textos vêm gravados com entidades HTML (ex.: "&#10;" no lugar da quebra de linha)
    var texto = WegiaTexto.decodificar;
    var descricao = texto(projeto.descricao) || 'Sem descrição';
    if (descricao.length > 80) {
      descricao = descricao.substring(0, 80) + '...';
    }

    var btnEditar = $('<button type="button" class="btn btn-primary btn-xs" title="Editar projeto">')
      .append('<i class="fa fa-pencil"></i>')
      .on('click', function() {
        var id = encodeURIComponent(projeto.id_projeto);
        window.location.href = 'editar_projeto.php?id_projeto=' + id;
      });

    var tr = $('<tr>')
      .append($('<td>').text(texto(projeto.nome)))
      .append($('<td>').text(texto(projeto.tipo)))
      .append($('<td>').text(texto(projeto.local)))
      .append($('<td>').text(texto(projeto.status)))
      .append($('<td style="white-space:pre-line">').text(descricao))
      .append($('<td class="text-center">').append(btnEditar));
    
    tbody.append(tr);
  });
}

// Função para filtrar por status
function filtrarPorStatus() {
  var statusSelecionado = $('#filtro_status').val();
  
  if (!statusSelecionado) {
    preencherTabela(projetos);
  } else {
    var filtrados = projetos.filter(function(projeto) {
      return projeto.id_status == statusSelecionado;
    });
    preencherTabela(filtrados);
  }
}

// Função para excluir um status
function excluirStatus() {
  var idStatus = $('#filtro_status').val();

  if (!idStatus) {
    alert('Selecione um status específico para excluir.');
    return;
  }

  var nomeStatus = $('#filtro_status option:selected').text();

  WegiaConfirmacao.perguntar({
    titulo: 'Excluir status',
    mensagem: 'Deseja excluir o status "' + nomeStatus + '"?',
    detalhe: 'Só é possível excluir status que não estejam sendo utilizados por nenhum projeto.',
    textoConfirmar: 'Excluir'
  }).then(function(confirmou) {
    if (confirmou) {
      enviarExclusaoStatus(idStatus);
    }
  });
}

function enviarExclusaoStatus(idStatus) {
  $.ajax({
    url: '../../controle/control.php',
    type: 'POST',
    data: {
      metodo: 'removerStatus',
      nomeClasse: 'ProjetoControle',
      id_status: idStatus,
      csrf_token: $('#csrf_token').val()
    },
    dataType: 'json',
    success: function(response) {
      if (response.success) {
        alert('Status excluído com sucesso.');
        location.reload();
      } else {
        WegiaAjax.alertarErro(response, 'Erro: Tente novamente.');
      }
    },
    error: function(xhr) {
      WegiaAjax.alertarErro(xhr);
    }
  });
}

// Carregar dados ao iniciar
$(document).ready(function() {
  preencherTabela(projetos);
  filtrarPorStatus();
});