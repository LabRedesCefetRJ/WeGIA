modal = "";
function modalSimples(titulo, msg, tipo) {
  switch (tipo) {
    case "erro": cor = "danger"; break;
    case "alerta": cor = "warning"; break;
    case "sucesso": cor = "success"; break;
    case "normal": cor = ""; break;
  }
  var id = "modal_" + Date.now() + "_" + Math.floor(Math.random() * 1000000);
  var html = '<div class="modal modal-' + cor + ' fade" id="' + id + '" tabindex="-1" role="dialog" aria-hidden="true">' +
    ' <div class="modal-dialog">' +
    '  <div class="modal-content">' +
    '   <div class="modal-header">' +
    '    <h4 class="modal-title">' + titulo + '</h4>' +
    '   </div>' +
    '   <div class="modal-body text-center">' +
    '    <div class="overlay"><i style="margin: 0 auto; font-size: 40px" class="fa fa-user-plus"></i></div>' +
    '    <h3>' + msg + '</h3>' +
    '   </div>' +
    '   <div class="modal-footer">' +
    '    <button type="button" class="btn btn-outline pull-left" data-dismiss="modal">Fechar</button>' +
    '   </div>' +
    '  </div>' +
    ' </div>' +
    '</div>';
  var $modal = $(html);

  $modal.on("hidden.bs.modal", function () {
    $(this).remove();

    if ($(".modal.in").length > 0) {
      $("body").addClass("modal-open");
    } else {
      $("body").removeClass("modal-open").css({
        overflow: "",
        paddingRight: ""
      });
      $(".modal-backdrop").remove();
    }
  });

  $("body").append($modal);
  $modal.modal("show");
}
function deletar_socio(id) {
  modalSimples('Comunicado', 'Funcionalidade indisponível no momento, aguardando revisões.', 'alerta');
  $.ajax({
    url: "../../contribuicao/controller/control.php",
    data: { "id_socio": id, "nomeClasse": "SocioController", "metodo": "deletarSocio" },
    type: "POST",
    success: function (resp) {
      var r = JSON.parse(resp);
      if (r) {
        modalSimples("Status", "Sócio deletado com sucesso.", "sucesso");
        setTimeout(function () {
          location.reload();
        }, 1000);
      } else {
        modalSimples("Status", "Não foi possível deletar o sócio.", "erro");
      }
    },
    error: function (e) {
      modalSimples("Status", "Não foi possível deletar o sócio.", "erro")
      console.dir(e);
    }
  });
}
function gerarTags(idNovaTag) {
  const selecionadas = ($('#tags').val() || []).map(String);
  const idDaNovaTag = idNovaTag ? String(idNovaTag) : null;
  if (idDaNovaTag && selecionadas.indexOf(idDaNovaTag) === -1) {
    selecionadas.push(idDaNovaTag);
  }

  return $.ajax({
    type: "POST",
    url: 'exibir_tags.php',
    success: function (tags) {
      const $tags = $('#tags').empty();
      $('#tagsT').empty();
      $.each(tags, function (i, item) {
        const id = String(item.id_sociotag);
        $('<option>')
          .val(id)
          .text(item.tag)
          .prop('selected', selecionadas.indexOf(id) !== -1)
          .appendTo($tags);
        $('#tagsT').append(`<tr><td>${item.id_sociotag}</td><td><input id='${item.id_sociotag}' type='text' value='${item.tag}'></td><td><a id='a_${item.id_sociotag}' class='btn btn-primary' href='salvar_tag.php?id_tag=${item.id_sociotag}&value=${item.tag}' disabled>Salvar</a><td><button class='btn btn-danger delete-tag' data-id='${item.id_sociotag}'>Deletar</button></td></tr>`); //substituir link href por form post
      });
    },
    dataType: 'json'
  });
}

function salvarTag(tag) {
  return $.ajax({
    type: 'POST',
    url: 'adicionar_tag.php',
    data: { tag: tag },
    dataType: 'json'
  });
}

function adicionar_tag() {
  const tag = window.prompt('Cadastre uma nova TAG:');
  if (!tag || !tag.trim()) return;

  salvarTag(tag.trim()).done(function (resposta) {
    gerarTags(resposta.id_sociotag).fail(function () {
      modalSimples('Status', 'A tag foi cadastrada, mas não foi possível atualizar a lista.', 'erro');
    });
  }).fail(function () {
    modalSimples('Status', 'Não foi possível cadastrar a tag.', 'erro');
  });
}

let focoAnteriorModalGrupo = null;

$(function () {
  $(document).on('click', '.btn-novo-grupo', function (event) {
    event.preventDefault();
    focoAnteriorModalGrupo = this;
    $('#modalNovoGrupo').modal('show');
  });

  $('#modalNovoGrupo').on('show.bs.modal', function () {
    $('#erroNovoGrupo').hide().text('');
    $('#formNovoGrupo')[0].reset();

    const quantidadeModaisAbertos = $('.modal.in').length;
    if (quantidadeModaisAbertos === 0) {
      $(this).css('z-index', '');
      return;
    }

    const zIndex = 1050 + (10 * quantidadeModaisAbertos);
    $(this).css('z-index', zIndex);
    setTimeout(function () {
      $('.modal-backdrop').not('.modal-stack').last()
        .css('z-index', zIndex - 1)
        .addClass('modal-stack');
    }, 0);
  });

  $('#modalNovoGrupo').on('shown.bs.modal', function () {
    $('#descricaoNovoGrupo').trigger('focus');
  });

  $('#modalNovoGrupo').on('hidden.bs.modal', function () {
    const $modalAtivo = $('.modal.in').last();
    if ($modalAtivo.length) {
      $('body').addClass('modal-open');
      if (focoAnteriorModalGrupo && $.contains($modalAtivo[0], focoAnteriorModalGrupo)) {
        focoAnteriorModalGrupo.focus();
      } else {
        $modalAtivo.trigger('focus');
      }
    } else {
      if (focoAnteriorModalGrupo && document.documentElement.contains(focoAnteriorModalGrupo)) {
        focoAnteriorModalGrupo.focus();
      }
      focoAnteriorModalGrupo = null;
      $(this).css('z-index', '');
    }
  });

  $(document).on('focusin.socioModalStack', function (event) {
    const $modalAtivo = $('.modal.in').last();
    const $modalGrupo = $('#modalNovoGrupo');
    const grupoEmpilhado = $modalGrupo.hasClass('in') ||
      (focoAnteriorModalGrupo && $modalAtivo.length && $.contains($modalAtivo[0], focoAnteriorModalGrupo));
    if (!grupoEmpilhado) return;

    if ($modalAtivo.length && event.target !== $modalAtivo[0] && !$modalAtivo.has(event.target).length) {
      $modalAtivo.trigger('focus');
    }
  });

  $('#formNovoGrupo').on('submit', function (event) {
    event.preventDefault();

    const $campoDescricao = $('#descricaoNovoGrupo');
    const descricao = $campoDescricao.val().trim();
    const $botaoSalvar = $('#salvarNovoGrupo');

    if (!descricao) {
      $('#erroNovoGrupo').text('Informe a descrição do grupo.').show();
      $campoDescricao.trigger('focus');
      return;
    }

    $('#erroNovoGrupo').hide().text('');
    $botaoSalvar.prop('disabled', true);

    salvarTag(descricao).done(function (resposta) {
      gerarTags(resposta.id_sociotag).done(function () {
        $('#modalNovoGrupo').modal('hide');
      }).fail(function () {
        $('#erroNovoGrupo').text('Grupo cadastrado, mas não foi possível atualizar a lista. Recarregue a página para ver o grupo.').show();
      });
    }).fail(function () {
      $('#erroNovoGrupo').text('Não foi possível cadastrar o grupo. Tente novamente.').show();
    }).always(function () {
      $botaoSalvar.prop('disabled', false);
    });
  });
});
function deletar_socio_modal(del_obj) {
  console.log(del_obj);
  modal = `
    <div class="modal fade" id="excluirModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
      <div class="modal-header">
                  <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span></button>
                  <h4 class="modal-title">Deletar sócio</h4>
                </div>
        <div class="modal-body">
            <div class="alert alert-warning alert-dismissible">
            <h4><i class="icon fa fa-warning"></i> Atenção!</h4>
            Você quer realmente deletar o sócio `+ del_obj.nome + `? Ao confirmar essa ação você deletará todos os dados pertencentes a esse sócio do sistema, inclusive dados de contribuição.
        </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Não</button>
          <button type="button" onclick="deletar_socio(`+ del_obj.id + `);" class="btn btn-primary">Sim</button>
        </div>
      </div>
    </div>
  </div>
    `;
  $(modal).modal("toggle");

}

function detalhar_socio(dados) { //<-- continuar daqui
  var dados_socio = null;
  $.post("get_detalhes_socio.php", { "id_socio": dados }).done(function (resultadoBusca) {
    dados_socio = JSON.parse(resultadoBusca);

    console.log(dados_socio);
    const nomeCompleto = dados_socio.nome + (dados_socio.sobrenome === null ? "" : " " + dados_socio.sobrenome);

    let modal_detalhes_html = `
  <div class="modal fade" id="detalharSocioModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="exampleModalLabel">Detalhes Sócio</h5>
      </div>
      <div class="modal-body">
      <!-- <div class="callout callout-info">
                <h4>Adicione um novo sócio</h4>
                <p>Preencha os dados corretamente para cadastrar um novo sócio.</p>
              </div> -->
              <div class="box box-info box-solid boxDetalhes">
            <div class="box-header">
              <h3 class="box-title"><i class="fa fa-list" aria-hidden="true"></i> Detalhes sócio</h3>
            </div>
            <div class="box-body">
            <form id="frm_novo_socio" method="POST">
        <div class="row">
        <div class="form-group mb-2 col-xs-4">
                  <label for="nome_cliente">Nome sócio</label>
                  <input type="text" class="form-control" id="socio_nome" value="`+ nomeCompleto + `" name="socio_nome" placeholder="" required disabled>
              </div>
       
        <div class="form-group col-xs-4 cpf_div">
          <label id="label_cpf_cnpj" for="valor">CPF/CNPJ</label>
          <input type="text"  class="form-control" id="cpf_cnpj" name="cpf" value="`+ (dados_socio.cpf ? dados_socio.cpf : '') + `"  required disabled>
        </div>
        <div class="form-group col-xs-4">
            <label for="valor">Data de nascimento</label>
            <input type="date" class="form-control" id="data_nasc" value="`+ (dados_socio.data_nascimento ? dados_socio.data_nascimento : '') + `" name="data_nasc" required disabled>
          </div>
        </div>
        <div class="row">
        <div class="form-group col-xs-6">
          <label for="obs">E-mail</label>
          <input type="email" class="form-control" id="email" name="email" value="`+ (dados_socio.email ? dados_socio.email : '') + `" placeholder="" disabled>
        </div>
        <div class="form-group col-xs-6">
          <label for="valor">Telefone</label>
          <input type="tel" min="0"  class="form-control" id="telefone" value="`+ (dados_socio.telefone ? dados_socio.telefone : '') + `" name="telefone" required disabled>
        </div>
        </div>
        <div class="row">
        <div class="form-group col-xs-7">
          <label for="pessoa">Tipo de sócio</label>
          <input type="text" class="form-control" name="pessoa" value="`+ dados_socio.tipo + `" id="pessoa" disabled>
        </div>
        <div class="form-group col-xs-5">
          <label for="pessoa">Status</label>
          <input type="text" class="form-control" name="pessoa" value="`+ dados_socio.status + `" id="pessoa" disabled>
        </div>
        </div>
        <div class="row">
        <div class="form-group col-xs-6">
            <label for="valor">Data referência (ínicio contribuição)</label>
            <input type="date" class="form-control" id="data_referencia" name="data_referencia" value="`+ dados_socio.data_referencia + `" disabled>
          </div>
          <div class="form-group col-xs-6">
            <label for="valor">Valor/período em R$</label>
            <input type="number" class="form-control" id="valor_periodo" name="valor_periodo" value="`+ dados_socio.valor_periodo + `" disabled>
          </div>
          <div style="margin-bottom: 1em" class="form-group col-xs-12">
            <label for="valor">Tags</label>
            <input type="text" class="form-control" id="tag" name="tag" value="`+ (dados_socio.tags_texto || '') + `" disabled>
          </div>
        </div>
        <div class="box box-info endereco">
            <div class="box-header with-border">
              <h3 class="box-title">Endereço</h3>
            </div>
            <div class="box-body">
            <div class="row">
            <div class="form-group mb-2 col-xs-6">
              <label for="cep">CEP</label>
              <div class="input-group">
                <span class="input-group-addon"><i class="fa fa-search"></i></span>
                <input type="text" id="cep" value="`+ (dados_socio.cep ? dados_socio.cep : '') + `" class="form-control" placeholder="" required disabled>
              </div>
              <div class="status_cep col-xs-12"></div>
              </div>
            </div>
            <div class="row">
              <div class="form-group mb-2 col-xs-8">
                        <label for="nome_cliente">Rua</label>
                        <input type="text" class="form-control" id="rua" value="`+ (dados_socio.logradouro ? dados_socio.logradouro : '') + `" name="nome" placeholder="" required disabled>
                    </div>
              <div class="form-group col-xs-4">
                <label for="data_corte">Número</label>
                <input type="text" class="form-control" id="numero" value="`+ (dados_socio.numero_endereco ? dados_socio.numero_endereco : '') + `" name="numero" placeholder="" required disabled>
              </div>
            </div>
            <div class="row">
            <div class="form-group mb-2 col-xs-6">
                        <label for="nome_cliente">Complemento</label>
                        <input type="text" class="form-control" id="complemento" value="`+ (dados_socio.complemento ? dados_socio.complemento : '') + `" name="complemento" placeholder="" disabled>
                    </div>
              <div class="form-group col-xs-6">
                <label for="data_corte">Bairro</label>
                <input type="text" class="form-control" id="bairro" name="bairro" value="`+ (dados_socio.bairro ? dados_socio.bairro : '') + `" placeholder="" required disabled>
              </div>
            </div>
            <div class="row">
            <div class="form-group mb-2 col-xs-6">
                        <label for="nome_cliente">Estado</label>
                        <input type="text" class="form-control" id="estado" value="`+ (dados_socio.estado ? dados_socio.estado : '') + `" name="estado" placeholder="" required disabled>
                    </div>
              <div class="form-group col-xs-6">
                <label for="data_corte">Cidade</label>
                <input type="text" class="form-control" id="cidade" name="cidade" value="`+ (dados_socio.cidade ? dados_socio.cidade : '') + `" placeholder="" required disabled>
              </div>
            </div>
            </div>
            <!-- /.box-body -->
          </div>
      <div class="modal-footer">

        <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
      </div>
        </form>
            </div>
            <!-- /.box-body -->
            <!-- Loading (remove the following to stop the loading)-->
            
            <!-- end loading -->
          </div>
       
        
    </div>
  </div>
</div>
  `;
    // inputs = $(modal_detalhes_html).find("input");
    // console.log(inputs);
    // for(input of inputs){
    //   console.log(input);
    // }
    $(".boxDetalhes").prepend(
      '<div class="overlay"> <i class="fa fa-refresh fa-spin"></i> </div>'
    );

    setTimeout(function () {
      $(".boxDetalhes .overlay").remove();
    }, 600);
    $(modal_detalhes_html).modal("toggle");

  })

}


function codigo_barras(codigo_cobranca) {
  console.log(codigo_cobranca);
  $.post("get_codigobarras_cobranca.php", { "codigo": codigo_cobranca }).done(function (resultadoBusca) {
    console.log(resultadoBusca);
    codigodebarras = JSON.parse(resultadoBusca)[0].linha_digitavel;
    console.log(codigodebarras);


    var modal_codigo_html = `
    <div class="modal fade" id="detalharSocioModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
<div class="modal-dialog" role="document">
   <div class="modal-content">
      <div class="modal-header">
         <h5 class="modal-title" id="exampleModalLabel"></h5>
      </div>
      <div class="modal-body">
         <div class="box box-info box-solid boxDetalhes">
            <div class="box-header">
               <h3 class="box-title"><i class="fa fa-list" aria-hidden="true"></i> Linha digitável</h3>
            </div>
            <div class="box-body">
               
                    <h4>Boleto (código digitável):</h4>
                    <input type="text" class="form-control" id="email" name="email" value="`+ codigodebarras + `" placeholder="" disabled>

                  </div>
                  <div class="modal-footer">
                     <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
                  </div>
               </form>
            </div>
            <!-- /.box-body -->
            <!-- Loading (remove the following to stop the loading)-->
            <!-- end loading -->
         </div>
      </div>
   </div>
</div>
    `;
    // inputs = $(modal_detalhes_html).find("input");
    // console.log(inputs);
    // for(input of inputs){
    //   console.log(input);
    // }
    $(".boxCodigo").prepend(
      '<div class="overlay"> <i class="fa fa-refresh fa-spin"></i> </div>'
    );

    setTimeout(function () {
      $(".boxCodigo .overlay").remove();
    }, 600);
    $(modal_codigo_html).modal("toggle");

  })

}
