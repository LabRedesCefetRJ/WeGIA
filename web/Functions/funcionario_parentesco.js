//Futuramente refatorar para servir tanto para funcionários quanto para atendidos
function gerarParentesco() {
    url = '../../controle/control.php';
    $.ajax({
        data: 'nomeClasse=ParentescoControle&metodo=getAll',
        type: "GET",
        url: url,
        async: true,
        success: function (response) {
            var parentesco = response;
            const selecionado = sessionStorage.getItem('parentescoSelecionado');
            
            $('#parentesco').empty();
            $('#parentesco').append('<option selected disabled>Selecionar...</option>');
            $.each(parentesco, function (i, item) {
                $('#parentesco').append('<option value="' + item.id_parentesco + '">' + item.descricao + '</option>');
                if (item.id_parentesco == selecionado) {
                    $('#parentesco').val(selecionado);
                    sessionStorage.removeItem('parentescoSelecionado');
                }
            });
        },
        dataType: 'json'
    });
}

function setParentescoSelecionado() {
    
    const parentescoSelecionado = $('#parentesco').val();
    sessionStorage.setItem('parentescoSelecionado', parentescoSelecionado);

}

function adicionarParentesco() {
    url = 'dependente_parentesco_adicionar.php';
    var descricao = window.prompt("Cadastre um novo tipo de Parentesco:");
    if (!descricao) {
        return
    }
    descricao = descricao.trim();
    if (descricao == '') {
        return
    }
    data = 'descricao=' + descricao;
    $.ajax({
        type: "POST",
        url: url,
        data: data,
        success: function (response) {
            gerarParentesco();
        },
        dataType: 'text'
    })
}

