<?php if (!empty($fieldErrors['telefone'])): ?>
    <div class="alert alert-danger alerta-telefone" role="alert">
        <?= htmlspecialchars($fieldErrors['telefone'], ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>
