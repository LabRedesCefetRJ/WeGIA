<link rel="stylesheet" href="../../../css/pessoas/erro-telefone.css">
<script>
    const moduloTelefone = import('../../../Functions/valida_telefone.js?v=<?= filemtime(dirname(__DIR__, 4) . '/Functions/valida_telefone.js') ?>');
    function exibirErroTelefoneSocio(form, resposta) {
        if (resposta?.campo !== 'telefone') return false;
        moduloTelefone.then(({ exibirErroTelefone }) => {
            exibirErroTelefone(form.elements.telefone, resposta.erro ?? resposta.error);
        });
        return true;
    }

    document.addEventListener('DOMContentLoaded', async () => {
        const { limparErroTelefone, preencherTelefone } = await moduloTelefone;
        $(document).on('hidden.bs.modal', '#adicionarSocioModal, #modalCriarParceiro, #modalEditarParceiro', function () {
            this.querySelectorAll('input[name="telefone"]').forEach(limparErroTelefone);
        });
        const telefoneEdicao = document.querySelector('#frm_editar_socio input[name="telefone"]');
        if (telefoneEdicao) preencherTelefone(telefoneEdicao, telefoneEdicao.value);
    });
</script>
