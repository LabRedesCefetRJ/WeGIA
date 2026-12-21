//Futuramente refatorar para servir tanto para funcionários quanto para atendidos
function gerarParentesco(parentescoSelecionado = null) {
    const url = '../../controle/control.php';
    $.ajax({
        data: 'nomeClasse=ParentescoControle&metodo=getAll',
        type: "GET",
        url: url,
        async: true,
        success: function (response) {
            var parentesco = response;
            const selecionado = parentescoSelecionado || sessionStorage.getItem('parentescoSelecionado');

            const filiacao = $('#filiacao_parentesco');
            const anterior = filiacao.val();
            filiacao.find('option:not(:first)').remove();
            $('#parentesco').empty();
            $('#parentesco').append('<option selected disabled>Selecionar...</option>');
            $.each(parentesco, function (i, item) {
                $('#parentesco').append(new Option(item.descricao, item.id_parentesco));
                filiacao.append(new Option(item.descricao, item.id_parentesco));
                if (item.id_parentesco == selecionado) {
                    $('#parentesco').val(selecionado);
                    sessionStorage.removeItem('parentescoSelecionado');
                }
            });
            filiacao.val(anterior);
        },
        dataType: 'json'
    });
}

function setParentescoSelecionado() {

    const parentescoSelecionado = $('#parentesco').val();
    sessionStorage.setItem('parentescoSelecionado', parentescoSelecionado);

}

function adicionarParentesco() {
    const url = 'dependente_parentesco_adicionar.php';
    var descricao = window.prompt("Cadastre um novo tipo de Parentesco:");
    if (!descricao) {
        return
    }
    descricao = descricao.trim();
    if (descricao == '') {
        return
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
    })
}
