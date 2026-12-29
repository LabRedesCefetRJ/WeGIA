function gerarCargo() {
    url = '../../controle/control.php?nomeClasse=CargoControle&metodo=listarTodos';

    $.ajax({
        type: "GET",
        url: url,
        success: function (response) {
            var cargo = response;
            $('#cargo').empty();
            $('#cargo').append('<option selected disabled>Selecionar</option>');
            $.each(cargo, function (i, item) {
                $('<option>').val(item.id_cargo).text(item.cargo).appendTo('#cargo');
            });
        },
        dataType: 'json'
    });
}

function adicionar_cargo() {
    // Modal de cadastro rápido (Functions/cadastro_rapido.js), quando a página o carrega
    if (window.WegiaCadastroRapido) {
        WegiaCadastroRapido.cargo();
        return;
    }
    url = '../../controle/control.php';
    var cargo = window.prompt("Cadastre um Novo Cargo:");
    if (!cargo) {
        return
    }
    situacao = cargo.trim();
    if (cargo == '') {
        return
    }
    data = {
        nomeClasse: 'CargoControle',
        metodo: 'incluir',
        cargo: cargo,
        csrf_token: (document.querySelector('input[name="csrf_token"]') || {}).value || ''
    };

    $.ajax({
        type: "POST",
        url: url,
        data: JSON.stringify(data),
        contentType: "application/json",
        success: function (response) {
            gerarCargo();
        },
        dataType: 'text'
    });
}