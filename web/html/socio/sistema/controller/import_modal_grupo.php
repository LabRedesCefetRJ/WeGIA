<div class="modal fade" id="modalNovoGrupo" tabindex="-1" role="dialog" aria-labelledby="modalNovoGrupoLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form id="formNovoGrupo">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
            <span aria-hidden="true">&times;</span>
          </button>
          <h4 class="modal-title" id="modalNovoGrupoLabel">Cadastrar grupo</h4>
        </div>
        <div class="modal-body">
          <div id="erroNovoGrupo" class="alert alert-danger" role="alert" style="display: none;"></div>
          <div class="form-group">
            <label for="descricaoNovoGrupo">Descrição</label>
            <input type="text" class="form-control" id="descricaoNovoGrupo" name="tag" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary" id="salvarNovoGrupo">Cadastrar</button>
        </div>
      </form>
    </div>
  </div>
</div>
