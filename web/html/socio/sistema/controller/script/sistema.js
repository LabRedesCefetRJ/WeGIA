function obterTagsSelecionadas() {
    return ($("#tags").val() || []).filter(function (tagId) {
        return tagId !== null && tagId !== "" && tagId !== "none";
    });
}

$(document).ready(function () {
    // Cadastro de cobraças/sócios/pessoa
    function cadastro_cobrancas_socio_xlsx(tabela) {
        log = {
            cadastrados: tabela.length,
            html_log: ""
        };
        for (linha of tabela) {
            if (valida_cpf_cnpj(linha['CPF/CNPJ Cliente'])) {

                if (linha['CPF/CNPJ Cliente'].length == 14) {
                    var pessoa = "fisica";
                } else var pessoa = "juridica";
                if (typeof linha['E-mail'] == 'undefined') {
                    var email = "";
                } else var email = linha['E-mail'];
                if (typeof linha['Telefone'] == 'undefined') {
                    var telefone = '';
                } else var telefone = linha['Telefone'];
                if (typeof linha['Descrição'] == 'undefined') {
                    var descricao = '';
                } else var descricao = linha['Descrição'];
                if (typeof linha['Emissão'] == 'undefined') {
                    var data_emissao = '';
                } else var data_emissao = linha['Emissão'];
                if (typeof linha['Vencimento'] == 'undefined') {
                    var data_vencimento = '';
                } else var data_vencimento = linha['Vencimento'];
                if (typeof linha['Valor'] == 'undefined') {
                    var valor = '';
                } else var valor = linha['Valor'];
                if (typeof linha['Valor Pago'] == 'undefined') {
                    var valor_pago = '';
                } else var valor_pago = linha['Valor Pago'];
                if (typeof linha['Data Pgto.'] == 'undefined') {
                    var data_pagamento = '';
                } else var data_pagamento = linha['Data Pgto.'];
                if (typeof linha['Link da Cobrança'] == 'undefined') {
                    var link_cobranca = '';
                } else var link_cobranca = linha['Link da Cobrança'];
                if (typeof linha['Link do Boleto'] == 'undefined') {
                    var link_boleto = '';
                } else var link_boleto = linha['Link do Boleto'];
                if (typeof linha['Linha Digitável'] == 'undefined') {
                    var linha_digitavel = '';
                } else var linha_digitavel = linha['Linha Digitável'];
                if (typeof linha['Código'] == 'undefined') {
                    var codigo = '';
                } else var codigo = linha['Código'];
                if (typeof linha['Status'] == 'undefined') {
                    var status = '';
                } else var status = linha['Status'];





                var dados = {
                    "socio_nome": linha['Nome Cliente'],
                    "pessoa": pessoa,
                    "email": email,
                    "telefone": telefone,
                    "cpf_cnpj": linha['CPF/CNPJ Cliente'],
                    "descricao": descricao,
                    "data_emissao": data_emissao,
                    "data_vencimento": data_vencimento,
                    "data_pagamento": data_pagamento,
                    "valor": valor,
                    "valor_pago": valor_pago,
                    "link_cobranca": link_cobranca,
                    "link_boleto": link_boleto,
                    "linha_digitavel": linha_digitavel,
                    "status": status,
                    "codigo": codigo,
                    "valor_periodo": null,
                    "data_referencia": null
                };
                // var dados = JSON.stringify(dados);

                $.ajax({
                    async: false,
                    url: "cadastro_cobranca.php",
                    data: dados,
                    type: "POST",
                    success: function (resp) {
                        var r = JSON.parse(resp);
                        if (r) {
                            log.html_log += "<p style='margin: 0.2em' class='text-green'> <b>[CADASTRADO]</b> - " + linha['Nome Cliente'] + "</p> ";
                        } else {
                            log.cadastrados--;
                            log.html_log += "<p style='margin: 0.2em' class='text-danger'> <b>[ERRO: POSSUI CAD/ARQUIVO MAL FORMATADO.]</b> - " + linha['Nome Cliente'] + " </p>";
                        }
                    },
                    error: function (e) {
                        log.cadastrados--;
                        log.html_log += "<p style='margin: 0.2em' class='danger'> <b>[ERRO: CON.]</b> - " + linha['Nome Cliente'] + " </p>";
                        console.dir(e);
                    }
                });
            } else {
                console.log("erro cpf");
                log.cadastrados--;
                log.html_log += "<p style='margin: 0.2em' class='text-danger'> <b>[ERRO: CPF/CNPJ]</b> - " + linha['Nome Cliente'] + " </p>";
            }
        }
        log.html_log = "Total cadastrados = " + log.cadastrados + "/" + tabela.length + log.html_log;
        return log;
    }

    // Função de cadastro de sócios
    function cadastro_socios_xlsx(tabela) {
        log = {
            cadastrados: tabela.length,
            html_log: ""
        };
        for (linha of tabela) {
            if (valida_cpf_cnpj(linha['CPF/CNPJ'])) {

                if (linha['CPF/CNPJ'].length == 14) {
                    var pessoa = "fisica";
                } else var pessoa = "juridica";
                if (typeof linha['EMAIL'] == 'undefined' || linha['EMAIL'] == '' || linha['EMAIL'] == undefined || typeof linha['EMAIL'] == undefined) {
                    var email = "";
                } else var email = linha['EMAIL'];
                if (typeof linha['COMPLEMENTO'] == 'undefined') {
                    var complemento = "";
                } else var complemento = linha['COMPLEMENTO'];
                var data_nasc = "imp";
                if (typeof linha['TELEFONE'] == 'undefined') {
                    var telefone = '';
                } else var telefone = linha['TELEFONE'].replace(" ", "");



                var dados = {
                    "socio_nome": linha['NOME/RAZÃO SOCIAL'],
                    "pessoa": pessoa,
                    "email": email,
                    "telefone": telefone,
                    "cpf_cnpj": linha['CPF/CNPJ'],
                    "rua": linha['ENDEREÇO'],
                    "numero": linha['NÚMERO'],
                    "complemento": complemento,
                    "bairro": linha['BAIRRO'],
                    "estado": linha['UF'],
                    "cidade": linha['CIDADE'],
                    "status": 4,
                    "contribuinte": null,
                    "data_nasc": data_nasc,
                    "cep": linha['CEP'],
                    "valor_periodo": null,
                    "data_referencia": null
                };
                // var dados = JSON.stringify(dados);

                $.ajax({
                    async: false,
                    url: "cadastro_socio.php",
                    data: dados,
                    type: "POST",
                    success: function (resp) {
                        var r = JSON.parse(resp);
                        if (r) {
                            log.html_log += "<p style='margin: 0.2em' class='text-green'> <b>[CADASTRADO]</b> - " + linha['NOME/RAZÃO SOCIAL'] + "</p> ";
                        } else {
                            log.cadastrados--;
                            log.html_log += "<p style='margin: 0.2em' class='text-danger'> <b>[ERRO: POSSUI CAD/ARQUIVO MAL FORMATADO.]</b> - " + linha['NOME/RAZÃO SOCIAL'] + " </p>";
                        }
                    },
                    error: function (e) {
                        log.cadastrados--;
                        log.html_log += "<p style='margin: 0.2em' class='danger'> <b>[ERRO: CON.]</b> - " + linha['NOME/RAZÃO SOCIAL'] + " </p>";
                        console.dir(e);
                    }
                });
            } else {
                console.log("erro cpf");
                log.cadastrados--;
                log.html_log += "<p style='margin: 0.2em' class='text-danger'> <b>[ERRO: CPF/CNPJ]</b> - " + linha['NOME/RAZÃO SOCIAL'] + " </p>";
            }
        }
        log.html_log = "Total cadastrados = " + log.cadastrados + "/" + tabela.length + log.html_log;
        return log;
    }
    // Setando máscaras dos inputs
    if (!$("#check_veri_cpf").prop("checked")) {
        if ($("#pessoa").val() == "fisica") {
            $("#cpf_cnpj").mask("999.999.999-99");
        } else {
            $("#cpf_cnpj").mask("99.999.999/9999-99");
        }
    }


    $("#cep").mask("99999-999");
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
    // if(tipo == "sucesso"){
    //     setTimeout(function(){
    //         location.reload();
    //     },1000);
    // }
    }
    function resetaForm(form) {
        $(form).each(function () {
            this.reset();
        });
    }
    function valida_cpf(cpf_inp) {
        var exp = /\.|\-/g;

        var cpf = cpf_inp.replace(exp, '').toString();

        if (cpf.length == 11) {

            var v = [];

            //Calcula o primeiro dígito de verificação.
            v[0] = 1 * cpf[0] + 2 * cpf[1] + 3 * cpf[2];
            v[0] += 4 * cpf[3] + 5 * cpf[4] + 6 * cpf[5];
            v[0] += 7 * cpf[6] + 8 * cpf[7] + 9 * cpf[8];
            v[0] = v[0] % 11;
            v[0] = v[0] % 10;

            //Calcula o segundo dígito de verificação.
            v[1] = 1 * cpf[1] + 2 * cpf[2] + 3 * cpf[3];
            v[1] += 4 * cpf[4] + 5 * cpf[5] + 6 * cpf[6];
            v[1] += 7 * cpf[7] + 8 * cpf[8] + 9 * v[0];
            v[1] = v[1] % 11;
            v[1] = v[1] % 10;

            //Retorna Verdadeiro se os dígitos de verificação são os esperados.

            if ((v[0] != cpf[9]) || (v[1] != cpf[10])) { return false }

            else if (cpf[0] == cpf[1] && cpf[1] == cpf[2] && cpf[2] == cpf[3] && cpf[3] == cpf[4] && cpf[4] == cpf[5] && cpf[5] == cpf[6] && cpf[6] == cpf[7] && cpf[7] == cpf[8] && cpf[8] == cpf[9] && cpf[9] == cpf[10]) { return false }

            else { return true }


        } else { return false }
    }
    $(document).on("submit", "#frm_novo_socio", function (e) {
        e.preventDefault();

        const DesabilitaverificaCpf = $("#check_veri_cpf").prop("checked");

        const socio_nome = $("#socio_nome").val();
        const socio_sobrenome = $("#socio_sobrenome").val();
        const pessoa_tipo = $("#pessoa").val();
        const contribuinte = $("#contribuinte").val();
        const status = $("#status").val();
        const email = $("#email").val();
        const telefone = $("#telefone").val();
        let cpf_cnpj = $("#cpf_cnpj").val();
        const rua = $("#rua").val();
        const numero = $("#numero").val();
        const complemento = $("#complemento").val();
        const bairro = $("#bairro").val();
        const estado = $("#estado").val();
        const cidade = $("#cidade").val();
        const tags = obterTagsSelecionadas();
        const data_nasc = $("#data_nasc").val();
        const cep = $("#cep").val();
        const data_referencia = $("#data_referencia").val();
        const valor_periodo = $("#valor_periodo").val();
        const tipo_contribuicao = $("#tipo_contribuicao").val();
        const auto_status_contribuicoes = $("#auto_status_contribuicoes").prop("checked") ? 1 : 0;
        const auto_renovation = $("#auto_renovation").prop("checked") ? 1 : 0;
        const csrf = document.querySelector('input[name="csrf_token"]').value;

        // ============================================
        // Validação da data de referência
        // ============================================
        if (data_nasc && data_referencia) {
            const nascimento = new Date(data_nasc + "T00:00:00");
            const referencia = new Date(data_referencia + "T00:00:00");

            if (referencia < nascimento) {
                modalSimples(
                    "Status",
                    "A data de referência não pode ser anterior à data de nascimento.",
                    "erro"
                );
                return;
            }
        }

        // ============================================
        // Validação do CPF/CNPJ
        // ============================================
        if (!DesabilitaverificaCpf && !valida_cpf_cnpj(cpf_cnpj)) {
            modalSimples(
                "Status",
                "O CPF/CNPJ informado é inválido!",
                "erro"
            );
            return;
        }

        // Quando a validação do documento estiver desabilitada,
        // envia null caso o campo esteja vazio.
        if (DesabilitaverificaCpf && !cpf_cnpj) {
            cpf_cnpj = null;
        }

        // ============================================
        // Requisição AJAX
        // ============================================
        $.post("./cadastro_socio.php", {
            socio_nome,
            socio_sobrenome,
            pessoa: pessoa_tipo,
            contribuinte,
            status,
            email,
            tags,
            telefone,
            cpf_cnpj,
            verificar_documento: !DesabilitaverificaCpf,
            rua,
            numero,
            complemento,
            bairro,
            estado,
            cidade,
            data_nasc,
            cep,
            data_referencia,
            valor_periodo,
            tipo_contribuicao,
            auto_status_contribuicoes,
            auto_renovation,
            csrf_token: csrf
        })
            .done(function (resultadoCadastro) {
                const resultado = JSON.parse(resultadoCadastro);

                if (resultado) {
                    $(".socioModal").append(
                        '<div class="overlay"><i style="font-size:72px;color:green;" class="fa fa-refresh fa-spin"></i></div>'
                    );

                    setTimeout(function () {
                        $("#adicionarSocioModal").modal("toggle");
                        $(".socioModal .overlay").remove();
                        $("#qtd_socios").html(Number($("#qtd_socios").html()) + 1);
                        resetaForm("#frm_novo_socio");
                    }, 1000);
                }
            })
            .fail(function (resposta) {
                console.log(resposta);

                resposta = JSON.parse(resposta.responseText);

                modalSimples(
                    "Status",
                    `Erro ao cadastrar sócio, ${resposta.erro}.`,
                    "erro"
                );
            });
    });

    $(document).on("submit", "#frm_editar_socio", function (e) {
        e.preventDefault();

        const DesabilitaverificaCpf = $("#check_veri_cpf").prop("checked");

        const id_socio = $("#id_socio").val();
        const socio_nome = $("#socio_nome").val();
        const socio_sobrenome = $("#socio_sobrenome").val();
        const pessoa_tipo = $("#pessoa").val();
        const contribuinte = $("#contribuinte").val();
        const status = $("#status").val();
        const email = $("#email").val();
        const telefone = $("#telefone").val();
        let cpf_cnpj = $("#cpf_cnpj").val();
        const rua = $("#rua").val();
        const numero = $("#numero").val();
        const complemento = $("#complemento").val();
        const bairro = $("#bairro").val();
        const tags = obterTagsSelecionadas();
        const estado = $("#estado").val();
        const cidade = $("#cidade").val();
        const data_nasc = $("#data_nasc").val();
        const cep = $("#cep").val();
        const data_referencia = $("#data_referencia").val();
        const valor_periodo = $("#valor_periodo").val();
        const tipo_contribuicao = $("#tipo_contribuicao").val();
        const auto_status_contribuicoes = $("#auto_status_contribuicoes").prop("checked") ? 1 : 0;
        const auto_renovation = $("#auto_renovation").prop("checked") ? 1 : 0;

        // ============================================
        // Validação da data de referência
        // ============================================
        if (data_nasc && data_referencia) {
            const nascimento = new Date(data_nasc + "T00:00:00");
            const referencia = new Date(data_referencia + "T00:00:00");

            if (referencia < nascimento) {
                modalSimples(
                    "Status",
                    "A data de referência não pode ser anterior à data de nascimento.",
                    "erro"
                );
                return;
            }
        }

        // ============================================
        // Validação do CPF/CNPJ
        // ============================================
        if (!DesabilitaverificaCpf && !valida_cpf_cnpj(cpf_cnpj)) {
            modalSimples(
                "Status",
                "O CPF/CNPJ informado é inválido!",
                "erro"
            );
            return;
        }

        // Quando a validação do documento estiver desabilitada,
        // envia null caso o campo esteja vazio.
        if (DesabilitaverificaCpf && !cpf_cnpj) {
            cpf_cnpj = null;
        }

        // ============================================
        // Requisição AJAX
        // ============================================
        $.post("./processa_edicao_socio.php", {
            id_socio,
            socio_nome,
            socio_sobrenome,
            pessoa: pessoa_tipo,
            contribuinte,
            status,
            email,
            telefone,
            cpf_cnpj,
            verificar_documento: !DesabilitaverificaCpf,
            rua,
            tags,
            numero,
            complemento,
            bairro,
            estado,
            cidade,
            data_nasc,
            cep,
            data_referencia,
            valor_periodo,
            tipo_contribuicao,
            auto_status_contribuicoes,
            auto_renovation
        })
            .done(function (resultadoCadastro) {
                const resultado = JSON.parse(resultadoCadastro);

                if (resultado) {
                    $(".socioModal").append(
                        '<div class="overlay"><i style="font-size:72px;color:green;" class="fa fa-refresh fa-spin"></i></div>'
                    );

                    setTimeout(function () {
                        resetaForm("#frm_editar_socio");
                        window.location.replace("./");
                    }, 1000);
                } else {
                    modalSimples(
                        "Status",
                        "Erro ao editar sócio, verifique os dados e tente novamente.",
                        "erro"
                    );
                }
            })
            .fail(function (resposta) {
                console.log(resposta);

                modalSimples(
                    "Status",
                    "Erro ao editar sócio, tente novamente mais tarde.",
                    "erro"
                );
            });
    });

    // Validação de CEP e API de CEP
    $("#cep").blur(function () {
        //Nova variável "cep" somente com dígitos.
        var cep = $(this).val().replace(/\D/g, '');
        //Verifica se campo cep possui valor informado.
        if (cep != "") {

            //Expressão regular para validar o CEP.
            var validacep = /^[0-9]{8}$/;

            //Valida o formato do CEP.
            if (validacep.test(cep)) {

                //simbolo de carregando enquanto consulta webservice.
                $(".endereco").prepend(
                    '<div class="overlay"> <i class="fa fa-refresh fa-spin"></i> </div>'
                );

                setTimeout(function () {
                    $(".endereco .overlay").remove();
                }, 600);

                //Consulta o webservice viacep.com.br/
                $.getJSON("https://viacep.com.br/ws/" + cep + "/json/?callback=?", function (dados) {

                    if (!("erro" in dados)) {
                        //Atualiza os campos com os valores da consulta.
                        $("#rua").val(dados.logradouro);
                        $("#bairro").val(dados.bairro);
                        $("#cidade").val(dados.localidade);
                        $("#estado").val(dados.uf);
                        $(".status_cep").html('');
                    } //end if.
                    else {
                        //CEP pesquisado não foi encontrado.
                        $("#cep").val("");
                        // modalSimples("Erro", "Cep não encontrado.", "erro");
                        $(".status_cep").html('<p class="text-red animacao2">Cep não encontrado.</p>');
                    }
                });
            } //end if.
            else {
                //cep é inválido.
                $("#cep").val("");
                // modalSimples("Erro", "Cep inválido.", "erro");
                $(".status_cep").html('<p class="text-red animacao2">Cep inválido.</p>');
            }
        }
    });
    $("#pessoa").change(function () {
        if ($(this).val() == "juridica") {
            $("#label_cpf_cnpj").html("CNPJ");
            if (!$("#check_veri_cpf").prop("checked")) {
                $("#cpf_cnpj").mask("99.999.999/9999-99");
            } else $("#cpf_cnpj").unmask();
            $("#cpf_cnpj").val("");
            $(".div_nasc").html("");
        } else {
            $("#label_cpf_cnpj").html("CPF");
            if (!$("#check_veri_cpf").prop("checked")) {
                $("#cpf_cnpj").mask("999.999.999-99");
            } else $("#cpf_cnpj").unmask();
            $("#cpf_cnpj").val("");
            $(".div_nasc").append('<div class="form-group col-xs-4 animacao2"> <label for="valor">Data de nascimento</label> <input type="date" class="form-control" id="data_nasc" name="data_nasc"> </div>');
        }
    })
    // Removendo máscara ao apertar opção de desligar máscara
    $("#check_veri_cpf").change(function () {
        if ($(this).prop("checked")) {
            $("#cpf_cnpj").unmask();
            $("#label_cpf_cnpj").html("Identificação");
            $("#cpf_cnpj").val("");
        } else {
            if ($("#pessoa").val() == "juridica") {
                $("#label_cpf_cnpj").html("CNPJ");
                $("#cpf_cnpj").mask("99.999.999/9999-99");
                $("#cpf_cnpj").val("");
            } else {
                $("#label_cpf_cnpj").html("CPF");
                $("#cpf_cnpj").mask("999.999.999-99");
                $("#cpf_cnpj").val("");
            }
        }
    })
    // Máscara telefone/celular
    $("#telefone").keydown(function () {
        try {
            $("#telefone").unmask();
        } catch (e) { }

        var tamanho = $("#telefone").val().length;

        if (tamanho <= 9) {
            $("#telefone").mask("(99)9999-9999");

        } else {
            $("#telefone").mask("(99)99999-9999");
        }

        // ajustando foco
        var elem = this;
        setTimeout(function () {
            // mudo a posição do seletor
            elem.selectionStart = elem.selectionEnd = 10000;
        }, 0);
        // reaplico o valor para mudar o foco
        var currentValue = $(this).val();
        $(this).val('');
        $(this).val(currentValue);
    });
    // Configuração tabela sócios
    // Filtro customizado para desconsiderar caracteres antes do termo de busca
    $.fn.dataTable.ext.afnFiltering.push(
        function (settings, data, dataIndex) {
            // Aplica apenas à tabela #example
            if (settings.nTable.id !== 'example') {
                return true;
            }

            var searchTerm = settings.oPreviousSearch.sSearch.toLowerCase();

            // Se não há termo de busca, retorna true (mostra a linha)
            if (!searchTerm) {
                return true;
            }

            // Procura em todas as colunas
            for (var i = 0; i < data.length; i++) {
                var cellData = data[i].toLowerCase();
                // Verifica se começa com o termo de busca ou aparece após espaço
                if (cellData.indexOf(searchTerm) === 0 ||
                    cellData.indexOf(' ' + searchTerm) >= 0) {
                    return true;
                }
            }

            return false;
        }
    );

    $(document).ready(function () {
        $('#example').DataTable({
            "processing": true,
            "columnDefs": [{
                "targets": -1,
                "visible": false,
                "searchable": true,
                "orderable": false
            }],
            "language": {
                "sEmptyTable": "Nenhum sócio encontrado no sistema.",
                "sInfo": "Mostrando de _START_ até _END_ de _TOTAL_ registros",
                "sInfoEmpty": "Mostrando 0 até 0 de 0 registros",
                "sInfoFiltered": "(Filtrados de _MAX_ registros)",
                "sInfoPostFix": "",
                "sInfoThousands": ".",
                "sLengthMenu": "_MENU_ sócios por página",
                "sLoadingRecords": "Carregando...",
                "sProcessing": "Processando...",
                "sZeroRecords": "Nenhum sócio encontrado",
                "sSearch": "Pesquisar",
                "oPaginate": {
                    "sNext": "Próximo",
                    "sPrevious": "Anterior",
                    "sFirst": "Primeiro",
                    "sLast": "Último"
                },
                "oAria": {
                    "sSortAscending": ": Ordenar colunas de forma ascendente",
                    "sSortDescending": ": Ordenar colunas de forma descendente"
                }
            }
        });
    });
    // Tabela aniversariantes
    $(document).ready(function () {
        var filtroAniversariantes = {
            valido: true,
            modo: 'mes',
            mes: ''
        };

        $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
            if (settings.nTable.id !== 'tb_aniversario') {
                return true;
            }
            if (!filtroAniversariantes.valido) {
                return false;
            }

            var aniversario = settings.aoData[dataIndex].nTr.getAttribute('data-aniversario');
            if (!aniversario) {
                return false;
            }
            if (filtroAniversariantes.modo === 'mes') {
                return parseInt(aniversario.substring(0, 2), 10) === filtroAniversariantes.mes;
            }

            var inicioDiaMes = parseInt(filtroAniversariantes.inicio.substring(5, 7) + filtroAniversariantes.inicio.substring(8, 10), 10);
            var fimDiaMes = parseInt(filtroAniversariantes.fim.substring(5, 7) + filtroAniversariantes.fim.substring(8, 10), 10);
            var aniversarioDiaMes = parseInt(aniversario.replace('-', ''), 10);
            var diferencaAnos = parseInt(filtroAniversariantes.fim.substring(0, 4), 10) -
                parseInt(filtroAniversariantes.inicio.substring(0, 4), 10);

            if (diferencaAnos === 0) {
                return aniversarioDiaMes >= inicioDiaMes && aniversarioDiaMes <= fimDiaMes;
            }
            if (diferencaAnos > 1) {
                return true;
            }
            return aniversarioDiaMes >= inicioDiaMes || aniversarioDiaMes <= fimDiaMes;
        });

        var tabelaAniversariantes = $('#tb_aniversario').DataTable({
            "processing": true,
            "language": {
                "sEmptyTable": "Nenhum aniversariante encontrado.",
                "sInfo": "Mostrando de _START_ até _END_ de _TOTAL_ registros",
                "sInfoEmpty": "Mostrando 0 até 0 de 0 registros",
                "sInfoFiltered": "(Filtrados de _MAX_ registros)",
                "sInfoPostFix": "",
                "sInfoThousands": ".",
                "sLengthMenu": "_MENU_ sócios por página",
                "sLoadingRecords": "Carregando...",
                "sProcessing": "Processando...",
                "sZeroRecords": "Nenhum aniversariante encontrado para o filtro selecionado.",
                "sSearch": "Pesquisar",
                "oPaginate": {
                    "sNext": "Próximo",
                    "sPrevious": "Anterior",
                    "sFirst": "Primeiro",
                    "sLast": "Último"
                },
                "oAria": {
                    "sSortAscending": ": Ordenar colunas de forma ascendente",
                    "sSortDescending": ": Ordenar colunas de forma descendente"
                }
            }
        });

        function atualizarMediaIdade() {
            var linhas = tabelaAniversariantes.rows({ search: 'applied' }).nodes().toArray();
            var somaIdades = 0;
            var quantidadeIdades = 0;

            $.each(linhas, function (_, linha) {
                var idade = parseInt(linha.getAttribute('data-idade'), 10);
                if (!isNaN(idade)) {
                    somaIdades += idade;
                    quantidadeIdades++;
                }
            });

            var textoMedia = quantidadeIdades
                ? (somaIdades / quantidadeIdades).toFixed(1).replace('.', ',') + ' anos'
                : 'indisponível';
            $('#media_idade_aniversariantes').text('Média de idade dos aniversariantes exibidos: ' + textoMedia);
        }

        function atualizarFiltroAniversariantes() {
            var modo = $('#modo_filtro_aniversariantes').val();
            var mensagemErro = '';
            filtroAniversariantes = { valido: true, modo: modo };

            $('#filtro_mes_aniversariantes').toggle(modo === 'mes');
            $('#filtro_intervalo_aniversariantes').toggle(modo === 'intervalo');

            if (modo === 'mes') {
                var mesSelecionado = $('#mes_aniversariantes').val();
                if (!mesSelecionado) {
                    filtroAniversariantes.valido = false;
                    mensagemErro = 'Selecione um mês para filtrar os aniversariantes.';
                } else {
                    filtroAniversariantes.mes = parseInt(mesSelecionado, 10);
                }
            } else {
                var inicio = $('#inicio_aniversariantes').val();
                var fim = $('#fim_aniversariantes').val();
                if (!inicio || !fim) {
                    filtroAniversariantes.valido = false;
                    mensagemErro = 'Informe as datas inicial e final para aplicar o intervalo.';
                } else if (inicio > fim) {
                    filtroAniversariantes.valido = false;
                    mensagemErro = 'A data inicial deve ser anterior ou igual à data final.';
                } else {
                    filtroAniversariantes.inicio = inicio;
                    filtroAniversariantes.fim = fim;
                }
            }

            $('#erro_filtro_aniversariantes').text(mensagemErro).toggle(!!mensagemErro);
            tabelaAniversariantes.draw();
        }

        tabelaAniversariantes.on('draw.dt', atualizarMediaIdade);
        $('#modo_filtro_aniversariantes, #mes_aniversariantes, #inicio_aniversariantes, #fim_aniversariantes')
            .on('change input', atualizarFiltroAniversariantes);
        atualizarFiltroAniversariantes();
    });
    // Tabela doações
    $(document).ready(function () {
        $('#tbDoacoes').DataTable({
            "processing": true,
            "searching": false,
            "language": {
                "sEmptyTable": "Nenhuma doação encontrada no sistema.",
                "sInfo": "Mostrando de _START_ até _END_ de _TOTAL_ registros",
                "sInfoEmpty": "Mostrando 0 até 0 de 0 registros",
                "sInfoFiltered": "(Filtrados de _MAX_ registros)",
                "sInfoPostFix": "",
                "sInfoThousands": ".",
                "sLengthMenu": "_MENU_ doações por página",
                "sLoadingRecords": "Carregando...",
                "sProcessing": "Processando...",
                "sZeroRecords": "Nenhuma doação encontrada no sistema.",
                "sSearch": "Pesquisar",
                "oPaginate": {
                    "sNext": "Próximo",
                    "sPrevious": "Anterior",
                    "sFirst": "Primeiro",
                    "sLast": "Último"
                },
                "oAria": {
                    "sSortAscending": ": Ordenar colunas de forma ascendente",
                    "sSortDescending": ": Ordenar colunas de forma descendente"
                }
            }
        });
    });
    // Tabela contribuições
    //Ajustar sobrenome
    $(document).ready(function () {
        $('#tabela-contribuicoes').DataTable({
            "processing": true,
            "searching": true,
            "ajax": "../../contribuicao/controller/control.php?nomeClasse=ContribuicaoLogController&metodo=getContribuicoesLogJSON",
            "columns": [
                { "data": "codigo" },
                {
                    "data": "nomeSocio" + " " + "sobrenomeSocio", "render": function (data, type, row) {
                        return row.nomeSocio + (row.sobrenomeSocio != null ? " " + row.sobrenomeSocio : "");
                    }
                },
                { "data": "plataforma" },
                {
                    "data": "meio", "render": function (data, type, row) {
                        switch (data) {
                            case 'Carne':
                                return 'Carnê';
                                break;
                            case 'Recorrencia':
                                return 'Recorrência';
                                break;
                            case 'CartaoCredito':
                                return 'Cartão de crédito';
                                break;
                            default:
                                return data;
                        }
                    }
                },
                { "data": "dataGeracao", "render": (data, type) => { return formataDataBr(data, type) } },
                { "data": "dataVencimento", "render": (data, type) => { return formataDataBr(data, type) } },
                { "data": "dataPagamento", "render": (data, type) => { return formataDataBr(data, type) } },
                { "data": "valor", "render": (data, type) => { return parseFloat(data).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' }) } },
                {
                    "data": "status", "render": function (data, type, row) {
                        return data == 1 ? "Pago" : "Pendente";
                    }
                },
            ],
            "order": [[4, 'desc']],  // Ordena pela primeira coluna (dataGeracao) de forma decrescente
            "language": {
                "sEmptyTable": "Nenhuma contribuição encontrada no sistema.",
                "sInfo": "Mostrando de _START_ até _END_ de _TOTAL_ registros",
                "sInfoEmpty": "Mostrando 0 até 0 de 0 registros",
                "sInfoFiltered": "(Filtrados de _MAX_ registros)",
                "sInfoPostFix": "",
                "sInfoThousands": ".",
                "sLengthMenu": "_MENU_ contribuições por página",
                "sLoadingRecords": "Carregando...",
                "sProcessing": "Processando...",
                "sZeroRecords": "Nenhuma contribuição encontrada no sistema.",
                "sSearch": "Pesquisar",
                "oPaginate": {
                    "sNext": "Próximo",
                    "sPrevious": "Anterior",
                    "sFirst": "Primeiro",
                    "sLast": "Último"
                },
                "oAria": {
                    "sSortAscending": ": Ordenar colunas de forma ascendente",
                    "sSortDescending": ": Ordenar colunas de forma descendente"
                }
            }
        });
    });

    function formataDataBr(data, type) {
        if (type === 'display' || type === 'filter') {
            if (!data) {
                return data;
            }
            let dateParts = data.split("-");
            return `${dateParts[2]}/${dateParts[1]}/${dateParts[0]}`;
        }
        return data;
    }

    // Modal tabela sócios
    $("#btn_socios").click(function () {
        $("#modalSocios").modal("toggle");
    });
    // Modal opções bd
    $("#btn_bd").click(function () {
        $("#bdModal").modal("toggle");
        $("#bdModal .modal-body").prepend(
            '<div class="alert alert-warning animacao3 alerta_bd" role="alert"> <i class="fa fa-question-circle"></i> Atenção! As modificações feitas aqui são permanentes. </div>'
        );
        setTimeout(function () {
            $(".alerta_bd").hide();
        }, 5700);
    });
    // Botão deletar sócios
    $("#btn_deletarSocios").click(function () {
        $(".bd_box").prepend('<div class="overlay"> <i class="fa fa-refresh fa-spin"></i> </div>');
        $.get("./controller/deletar_socios.php", { "chave": "h)8^#w4T<HaN-GSc&BM3[<?mvG[R?b" })
            .done(function (resultado) {
                var r = JSON.parse(resultado);
                if (r) {
                    console.log("teste");
                    setTimeout(function () {
                        $(".bd_box .overlay").hide();
                    }, 1000);
                    $("#bdModal").modal("toggle");
                    location.reload();
                }
            });
    });
    $("#btn_add_socio").on("click", function () {
        $("#adicionarSocioModal").modal("toggle");
    });
    $("#btn_importar_xlsx").click(function () {
        $("#modal_importar_xlsx").modal("toggle");
    });
    var arquivo = document.getElementById('arquivo_xlsx');
    if (typeof arquivo !== 'undefined' && arquivo !== null) {
        arquivo.onchange = function (e) {
            var ext = this.value.match(/\.([^\.]+)$/)[1];
            switch (ext) {
                case 'xlsx':
                case 'xls':
                    console.log("extensão ok");
                    break;
                default:
                    modalSimples("Status", "Extensão inválida!", "erro");
                    this.value = '';
            }
        }
    }

    //   Função para deletar o diretório de tabelas de sócios e cobranças por motivos de segurança
    function deletar_diretorio_tabelas() {
        $.post('./controller/deletar_diretorio_tabelas.php')
            .done(function (r) {
                if (r) {
                    return true;
                }
                return false;
            })
    }

    $("#btn_perfil").click(function () {
        $("#modalPerfil").modal("toggle");
    });
    $("#btn_Boletofacil").click(function () {
        $("#modalBoletofacil").modal("toggle");
    });
    $("#btn_aniversariantes").click(function () {
        $("#modal_aniversariantes").modal("toggle");
    });
    // $("#btn_graficos").click(function(){
    //      $("#modal_graficos").modal("toggle");
    // });
});
