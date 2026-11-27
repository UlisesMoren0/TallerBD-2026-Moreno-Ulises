<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/sesion.php';
require_once __DIR__ . '/includes/funciones.php';
requiere_sesion();

// DELETE real: solo procede si la persona nunca pidió equipo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    requiere_admin();
    $idSolicitante = entero($_POST['id_solicitante'] ?? '');

    try {
        $borrar = $pdo->prepare('DELETE FROM solicitantes WHERE id_solicitante = :id');
        $borrar->execute(['id' => $idSolicitante]);
        mensaje('exito', 'Solicitante eliminado.');
    } catch (PDOException $e) {
        // 1451: la llave foránea de prestamos (ON DELETE RESTRICT) impide borrarlo
        if (codigo_error($e) !== 1451) {
            throw $e;
        }
        mensaje('error', 'No se puede eliminar porque tiene préstamos registrados. Desactívalo para conservar su historial.');
    }
    redirigir('solicitantes.php');
}

// LEFT JOIN para que también salgan quienes no tienen ningún préstamo
$solicitantes = $pdo->query(
    "SELECT s.id_solicitante, s.nombre, s.num_institucional, s.activo,
            d.nombre AS departamento,
            COUNT(p.id_prestamo) AS total_prestamos,
            SUM(CASE WHEN p.estado = 'ACTIVO' THEN 1 ELSE 0 END) AS prestamos_activos
       FROM solicitantes s
      INNER JOIN departamentos d ON d.id_departamento = s.id_departamento
       LEFT JOIN prestamos p ON p.id_solicitante = s.id_solicitante
      GROUP BY s.id_solicitante, s.nombre, s.num_institucional, s.activo, d.nombre
      ORDER BY s.nombre"
)->fetchAll();

$departamentos = $pdo->query('SELECT nombre FROM departamentos ORDER BY nombre')->fetchAll(PDO::FETCH_COLUMN);

$titulo = 'Solicitantes';
$activa = 'solicitantes.php';
$estilos = ['tablas', 'formularios'];
$scripts = ['filtros', 'validacion'];
require __DIR__ . '/includes/encabezado.php';
?>
        <div class="encabezado-pagina">
            <h1>Solicitantes</h1>
            <p>Personas que solicitan equipo y los préstamos que han realizado.</p>
        </div>

        <section class="tarjeta">
            <div class="tarjeta-encabezado">
                <h2>Listado de solicitantes</h2>
                <?php if (es_admin()): ?>
                    <a class="boton boton-primario" href="solicitante-form.php">Nuevo solicitante</a>
                <?php endif; ?>
            </div>

            <div class="barra-herramientas">
                <div class="buscador">
                    <label class="solo-lectores" for="buscar-solicitante">Buscar solicitante</label>
                    <input type="search" id="buscar-solicitante" placeholder="Buscar solicitante"
                           data-filtra="tabla-solicitantes">
                </div>
                <label class="solo-lectores" for="filtro-departamento">Filtrar por departamento</label>
                <select id="filtro-departamento" data-filtra="tabla-solicitantes" data-campo="departamento">
                    <option value="">Todos los departamentos</option>
                    <?php foreach ($departamentos as $departamento): ?>
                        <option value="<?= e($departamento) ?>"><?= e($departamento) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="contador" id="contador-tabla-solicitantes" data-nombre="solicitantes" aria-live="polite"></p>
            </div>

            <div class="tabla-contenedor">
                <table class="tabla" id="tabla-solicitantes">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>No. institucional</th>
                            <th>Departamento</th>
                            <th>Préstamos activos</th>
                            <th>Estado</th>
                            <th class="columna-acciones">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($solicitantes as $persona): ?>
                        <tr data-departamento="<?= e($persona['departamento']) ?>">
                            <td data-label="Nombre"><?= e($persona['nombre']) ?></td>
                            <td data-label="No. institucional"><span class="codigo"><?= e($persona['num_institucional']) ?></span></td>
                            <td data-label="Departamento"><?= e($persona['departamento']) ?></td>
                            <td data-label="Préstamos activos"><?= (int) $persona['prestamos_activos'] ?></td>
                            <td data-label="Estado">
                                <?= $persona['activo']
                                    ? '<span class="insignia insignia-disponible">Activo</span>'
                                    : '<span class="insignia insignia-baja">Inactivo</span>' ?>
                            </td>
                            <td class="columna-acciones" data-label="Acciones"><div class="acciones-fila">
                                <?php if (es_admin()): ?>
                                    <a class="boton boton-secundario boton-chico" href="solicitante-form.php?id=<?= $persona['id_solicitante'] ?>">Editar</a>
                                <?php endif; ?>
                                <a class="boton boton-secundario boton-chico" href="historial.php?id_solicitante=<?= $persona['id_solicitante'] ?>#por-persona">Historial</a>
                                <?php if (es_admin() && (int) $persona['total_prestamos'] === 0): ?>
                                    <form class="form-en-linea" method="post" action="solicitantes.php"
                                          data-confirmar="¿Eliminar a <?= e($persona['nombre']) ?>? Esta acción no se puede deshacer.">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id_solicitante" value="<?= $persona['id_solicitante'] ?>">
                                        <button class="boton boton-peligro boton-chico" type="submit">Eliminar</button>
                                    </form>
                                <?php endif; ?>
                            </div></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="vacio" hidden>
                            <td colspan="6">No hay solicitantes que coincidan con la búsqueda.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="ayuda">Solo se puede eliminar a quien nunca ha solicitado equipo. En los demás casos se desactiva, para conservar el historial.</p>
        </section>
<?php require __DIR__ . '/includes/pie.php'; ?>
