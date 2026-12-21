function gerarParentesco(parentescoSelecionado = '') {
    const url = './atendido_parentesco_listar.php';
    $.ajax({
        data: '',
        type: "POST",
        url: url,
        async: true,
        success: function (response) {
            var parentesco = response;
            $('#parentesco').empty();
            $('#parentesco').append('<option selected disabled>Selecionar...</option>');
            $.each(parentesco, function (i, item) {
                $('#parentesco').append(new Option(item.parentesco, item.idatendido_parentesco));
            });

            if (parentescoSelecionado !== '') {
                $('#parentesco').val(parentescoSelecionado);
            }
        },
        dataType: 'json'
    });
}

function adicionarParentesco() {
    const url = './atendido_parentesco_adicionar.php';
    var descricao = window.prompt("Cadastre um novo tipo de Parentesco:");
    if (!descricao) {
        return;
    }
    descricao = descricao.trim();
    if (descricao == '') {
        return;
    }
    const data = { descricao };

    $.ajax({
        type: "POST",
        url: url,
        data: data,
        success: function (response) {
            gerarParentesco();
        },
        error: function (xhr) {
            let mensagem = 'Erro ao adicionar parentesco.';
            try {
                mensagem = JSON.parse(xhr.responseText).erro || mensagem;
            } catch {
                // A sessão pode ter expirado e retornado HTML.
            }
            window.alert(mensagem);
        },
        dataType: 'text'
    });
}