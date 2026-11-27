<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/sesion.php';
require_once __DIR__ . '/includes/funciones.php';
requiere_sesion();

// Dar de baja: no se borra el equipo (Situación 4), solo cambia su estado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'baja') {
    requiere_admin();
    $idEquipo = entero($_POST['id_equipo'] ?? '');

    // un equipo prestado no se puede dar de baja hasta que regrese
    $baja = $pdo->prepare(
        "UPDATE equipos
            SET estado = 'BAJA', fecha_baja = NOW()
          WHERE id_equipo = :id AND estado IN ('DISPONIBLE', 'MANTENIMIENTO')"
    );
    $baja->execute(['id' => $idEquipo]);

    if ($baja->rowCount() === 1) {
        mensaje('exito', 'El equipo se dio de baja. Su historial se conserva.');
    } else {
        mensaje('error', 'No se pudo dar de baja: el equipo está prestado o ya estaba dado de baja.');
    }
    redirigir('equipos.php');
}

// Consulta 1: listado general con su categoría (JOIN)
$equipos = $pdo->query(
    'SELECT e.id_equipo, e.num_inventario, e.descripcion, e.marca, e.modelo, e.estado,
            c.nombre AS categoria
       FROM equipos e
      INNER JOIN categorias c ON c.id_categoria = e.id_categoria
      ORDER BY e.num_inventario'
)->fetchAll();

$categorias = $pdo->query('SELECT nombre FROM categorias ORDER BY nombre')->fetchAll(PDO::FETCH_COLUMN);

$titulo = 'Equipos';
$activa = 'equipos.php';
$estilos = ['tablas', 'formularios'];
$scripts = ['filtros', 'validacion'];
require __DIR__ . '/includes/encabezado.php';
?>
        <div class="encabezado-pagina">
            <h1>Equipos</h1>
            <p>Listado general de los equipos bajo resguardo y su situación actual.</p>
        </div>

        <section class="tarjeta">
            <div class="tarjeta-encabezado">
                <h2>Listado general</h2>
                <?php if (es_admin()): ?>
                    <a class="boton boton-primario" href="equipo-form.php">Nuevo equipo</a>
                <?php endif; ?>
            </div>

            <div class="barra-herramientas">
                <div class="buscador">
                    <label class="solo-lectores" for="buscar-equipo">Buscar equipo</label>
                    <input type="search" id="buscar-equipo" placeholder="Buscar equipo"
                           data-filtra="tabla-equipos">
                </div>
                <label class="solo-lectores" for="filtro-estado">Filtrar por estado</label>
                <select id="filtro-estado" data-filtra="tabla-equipos" data-campo="estado">
                    <option value="">Todos los estados</option>
                    <option value="DISPONIBLE">Disponible</option>
                    <option value="PRESTADO">Prestado</option>
                    <option value="MANTENIMIENTO">En mantenimiento</option>
                    <option value="BAJA">Baja</option>
                </select>
                <label class="solo-lectores" for="filtro-categoria">Filtrar por categoría</label>
                <select id="filtro-categoria" data-filtra="tabla-equipos" data-campo="categoria">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categorias as $categoria): ?>
                        <option value="<?= e($categoria) ?>"><?= e($categoria) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="contador" id="contador-tabla-equipos" data-nombre="equipos" aria-live="polite"></p>
            </div>

            <div class="tabla-contenedor">
                <table class="tabla" id="tabla-equipos">
                    <thead>
                        <tr>
                            <th>Inventario</th>
                            <th>Descripción</th>
                            <th>Categoría</th>
                            <th>Marca / modelo</th>
                            <th>Estado</th>
                            <th class="columna-acciones">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($equipos as $equipo): ?>
                        <tr data-estado="<?= e($equipo['estado']) ?>" data-categoria="<?= e($equipo['categoria']) ?>">
                            <td data-label="Inventario"><span class="codigo"><?= e($equipo['num_inventario']) ?></span></td>
                            <td data-label="Descripción"><?= e($equipo['descripcion']) ?></td>
                            <td data-label="Categoría"><?= e($equipo['categoria']) ?></td>
                            <td data-label="Marca / modelo"><?= e(trim($equipo['marca'] . ' ' . $equipo['modelo'])) ?></td>
                            <td data-label="Estado"><?= insignia_estado($equipo['estado']) ?></td>
                            <td class="columna-acciones" data-label="Acciones"><div class="acciones-fila">
                                <?php if (es_admin()): ?>
                                    <a class="boton boton-secundario boton-chico" href="equipo-form.php?id=<?= $equipo['id_equipo'] ?>">Editar</a>
                                <?php endif; ?>
                                <a class="boton boton-secundario boton-chico" href="historial.php?id_equipo=<?= $equipo['id_equipo'] ?>#por-equipo">Historial</a>
                                <?php if (es_admin() && in_array($equipo['estado'], ['DISPONIBLE', 'MANTENIMIENTO'], true)): ?>
                                    <form class="form-en-linea" method="post" action="equipos.php"
                                          data-confirmar="¿Dar de baja <?= e($equipo['num_inventario']) ?>? Dejará de prestarse, pero se conserva su historial.">
                                        <input type="hidden" name="accion" value="baja">
                                        <input type="hidden" name="id_equipo" value="<?= $equipo['id_equipo'] ?>">
                                        <button class="boton boton-peligro boton-chico" type="submit">Dar de baja</button>
                                    </form>
                                <?php endif; ?>
                            </div></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="vacio" hidden>
                            <td colspan="6">No hay equipos que coincidan con la búsqueda.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
