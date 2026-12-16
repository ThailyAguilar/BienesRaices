<?php
/** Catálogo público: no requiere iniciar sesión. */
$pdo = getDB();
$search = trim($_GET['q'] ?? '');
$operation = $_GET['modalidad'] ?? '';
$sql = "SELECT i.*,
        (SELECT f.ruta FROM fotos_inmuebles f
         WHERE f.inmueble_id = i.id ORDER BY f.portada DESC, f.id LIMIT 1) AS foto
        FROM inmuebles i WHERE i.activo = 1 AND i.estado = 'disponible'";
$params = [];
if ($search !== '') {
    $sql .= ' AND (i.titulo LIKE ? OR i.descripcion LIKE ? OR i.ciudad LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if (in_array($operation, ['venta', 'renta'], true)) {
    $sql .= ' AND i.modalidad = ?';
    $params[] = $operation;
}
$sql .= ' ORDER BY i.creado_en DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$properties = $stmt->fetchAll();

startLayout('Catálogo', true);
?>
<section class="hero">
    <div class="eyebrow">BIENES RAÍCES QUINTA AVENIDA</div>
    <h1>Encuentra tu próximo espacio.</h1>
    <p>Conoce las propiedades disponibles para venta y renta.</p>
    <a class="button" href="?p=catalogo">Ver catálogo</a>
</section>
<section>
    <div class="sectionhead">
        <div><div class="eyebrow">PROPIEDADES DISPONIBLES</div><h2>Catálogo</h2></div>
    </div>
    <form class="formgrid" method="get">
        <input type="hidden" name="p" value="catalogo">
        <label>Buscar<input name="q" value="<?= h($search) ?>" placeholder="Ciudad o propiedad"></label>
        <label>Tipo de operación<select name="modalidad">
            <option value="">Todas</option>
            <option value="venta" <?= $operation === 'venta' ? 'selected' : '' ?>>Venta</option>
            <option value="renta" <?= $operation === 'renta' ? 'selected' : '' ?>>Renta</option>
        </select></label>
        <button>Buscar</button>
    </form>
    <div class="grid">
        <?php foreach ($properties as $property): ?>
            <article class="card">
                <?php if (!empty($property['foto'])): ?>
                    <img src="<?= h($property['foto']) ?>" alt="<?= h($property['titulo']) ?>">
                <?php else: ?>
                    <div class="placeholder">QUINTA AVENIDA</div>
                <?php endif; ?>
                <div class="pad">
                    <span class="pill"><?= h(ucfirst($property['modalidad'])) ?></span>
                    <span class="muted">· <?= h(ucfirst($property['tipo'])) ?></span>
                    <h3><?= h($property['titulo']) ?></h3>
                    <p><?= h($property['ciudad']) ?> · <?= h($property['direccion']) ?></p>
                    <p><?= h($property['descripcion']) ?></p>
                    <strong class="price">$<?= number_format((float)$property['precio'], 2) ?> MXN<?= $property['modalidad'] === 'renta' ? ' / mes' : '' ?></strong>
                    <p><a class="button small" href="?p=solicitar-cita&amp;id=<?= (int)$property['id'] ?>">Solicitar visita</a></p>
                    <?php if (isLoggedIn() && in_array(currentUser()['rol'], ['admin','asistente'], true)): ?>
                    <p><a class="button secondary small" href="?p=inmuebles&amp;editar=<?= (int)$property['id'] ?>">Modificar propiedad</a></p>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$properties): ?><p class="muted">No hay propiedades disponibles con esos datos.</p><?php endif; ?>
    </div>
</section>
<?php endLayout(); ?>
