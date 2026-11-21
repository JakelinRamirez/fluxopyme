<?php /** @var array $item @var array $sectores @var bool $esNuevo */ ?>
<div class="page-head">
    <div><h2><?= e($titulo) ?></h2><?php if (!empty($subtitulo)): ?><p><?= e($subtitulo) ?></p><?php endif; ?></div>
    <a href="<?= e(url('empresa/index')) ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
</div>
<div class="card" style="max-width:860px">
    <div class="card-body">
        <form method="post" action="<?= e(url($esNuevo ? 'empresa/guardar' : 'empresa/actualizar')) ?>">
            <?= csrf_field() ?>
            <?php if (!$esNuevo): ?><input type="hidden" name="id" value="<?= (int) $item['id_empresa'] ?>"><?php endif; ?>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Razón social *</label><input type="text" name="razon_social" maxlength="150" class="form-control<?= err_class('razon_social') ?>" value="<?= e(old('razon_social', $item['razon_social'] ?? '')) ?>" required><?= err('razon_social') ?></div>
                <div class="col-md-6"><label class="form-label">Nombre comercial *</label><input type="text" name="nombre_comercial" maxlength="150" class="form-control<?= err_class('nombre_comercial') ?>" value="<?= e(old('nombre_comercial', $item['nombre_comercial'] ?? '')) ?>" required><?= err('nombre_comercial') ?></div>
                <div class="col-md-4"><label class="form-label">NIT *</label><input type="text" name="nit" data-mask="0000-000000-000-0" placeholder="0614-010190-101-1" class="form-control<?= err_class('nit') ?>" value="<?= e(old('nit', $item['nit'] ?? '')) ?>" required><?= err('nit') ?></div>
                <div class="col-md-4"><label class="form-label">NRC</label><input type="text" name="nrc" placeholder="123456-7" class="form-control<?= err_class('nrc') ?>" value="<?= e(old('nrc', $item['nrc'] ?? '')) ?>"><?= err('nrc') ?></div>
                <div class="col-md-4">
                    <label class="form-label">Sector económico *</label>
                    <select name="id_sector" class="form-select<?= err_class('id_sector') ?>" required>
                        <option value="">Seleccione…</option>
                        <?php foreach ($sectores as $s): ?>
                            <option value="<?= (int) $s['id_sector'] ?>"<?= selected(old('id_sector', $item['id_sector'] ?? ''), $s['id_sector']) ?>><?= e($s['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= err('id_sector') ?>
                </div>
                <div class="col-md-8"><label class="form-label">Actividad económica</label><input type="text" name="actividad_economica" maxlength="150" class="form-control" value="<?= e(old('actividad_economica', $item['actividad_economica'] ?? '')) ?>"></div>
                <div class="col-md-4">
                    <label class="form-label">Tipo de contribuyente</label>
                    <select name="tipo_contribuyente" class="form-select">
                        <?php foreach (['PEQUEÑO', 'MEDIANO', 'GRANDE'] as $t): ?>
                            <option value="<?= $t ?>"<?= selected(old('tipo_contribuyente', $item['tipo_contribuyente'] ?? 'PEQUEÑO'), $t) ?>><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label">Capital social (US$) *</label><input type="number" step="0.01" min="0" name="capital_social" class="form-control<?= err_class('capital_social') ?>" value="<?= e(old('capital_social', $item['capital_social'] ?? '0.00')) ?>" required><?= err('capital_social') ?></div>
                <div class="col-md-4"><label class="form-label">Municipio</label><input type="text" name="municipio" maxlength="80" class="form-control" value="<?= e(old('municipio', $item['municipio'] ?? '')) ?>"></div>
                <div class="col-md-4"><label class="form-label">Teléfono</label><input type="text" name="telefono" placeholder="2222-3333" class="form-control<?= err_class('telefono') ?>" value="<?= e(old('telefono', $item['telefono'] ?? '')) ?>"><?= err('telefono') ?></div>
                <div class="col-md-7"><label class="form-label">Dirección</label><input type="text" name="direccion" maxlength="255" class="form-control" value="<?= e(old('direccion', $item['direccion'] ?? '')) ?>"></div>
                <div class="col-md-5"><label class="form-label">Correo de contacto</label><input type="email" name="email" maxlength="150" class="form-control<?= err_class('email') ?>" value="<?= e(old('email', $item['email'] ?? '')) ?>"><?= err('email') ?></div>
                <div class="col-md-6">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="aplica_reserva_legal" value="1" id="chkRes"<?= checked((int) old('aplica_reserva_legal', $item['aplica_reserva_legal'] ?? 1) === 1) ?>>
                        <label class="form-check-label" for="chkRes">Aplica reserva legal (7%, Código de Comercio art. 123)</label>
                    </div>
                </div>
                <?php if (!$esNuevo): ?>
                <div class="col-md-6">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="estado" value="1" id="chkEst"<?= checked((int) old('estado', $item['estado'] ?? 1) === 1) ?>>
                        <label class="form-check-label" for="chkEst">Empresa activa</label>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Guardar empresa</button>
                <a href="<?= e(url('empresa/index')) ?>" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
