<?php
session_start();
require_once '../config/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Parámetros de búsqueda, filtro y paginación
$busqueda = trim($_GET['q'] ?? '');
$filtro_juego = trim($_GET['juego'] ?? '');
$filtro_estado = trim($_GET['estado'] ?? '');
$pagina = max(1, filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1);
$por_pagina = 10;
$offset = ($pagina - 1) * $por_pagina;

// Construcción dinámica de consulta segura
$where = [];
$params = [];

if ($busqueda !== '') {
    $where[] = "(nombre LIKE ? OR organizador LIKE ? OR sede LIKE ?)";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}
if ($filtro_juego !== '') {
    $where[] = "videojuego = ?";
    $params[] = $filtro_juego;
}
if ($filtro_estado !== '') {
    $where[] = "estado = ?";
    $params[] = $filtro_estado;
}

$sql_where = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Total para paginación
$stmt_count = $pdo->prepare("SELECT COUNT(*) FROM torneos $sql_where");
$stmt_count->execute($params);
$total_registros = $stmt_count->fetchColumn();
$total_paginas = max(1, ceil($total_registros / $por_pagina));

// Consulta principal (Entidad Fuerte)
$stmt = $pdo->prepare("SELECT * FROM torneos $sql_where ORDER BY id DESC LIMIT $por_pagina OFFSET $offset");
$stmt->execute($params);
$torneos = $stmt->fetchAll();

// Consulta JOIN (Entidad Fuerte + Entidad Débil)
$stmt_join = $pdo->query("
    SELECT t.nombre AS torneo, t.videojuego, p.numero_partida, p.equipo_local, p.equipo_visitante, 
           p.puntaje_local, p.puntaje_visitante, p.fase, p.fecha_hora
    FROM partidas p
    INNER JOIN torneos t ON p.torneo_id = t.id
    ORDER BY p.fecha_hora DESC LIMIT 15
");
$partidas_join = $stmt_join->fetchAll();

// Alerta flash
$alerta = $_SESSION['alerta'] ?? null;
unset($_SESSION['alerta']);
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Esports Arena Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg border-bottom sticky-top bg-body-tertiary">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="bi bi-controller text-primary me-2"></i><span data-i18n="brand">Esports Manager</span>
        </a>
        <div class="d-flex gap-2">
            <button id="btnLang" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-translate"></i> <span id="langLabel">EN</span>
            </button>
            <button id="btnTheme" class="btn btn-outline-secondary btn-sm">
                <i id="themeIcon" class="bi bi-moon-stars-fill"></i>
            </button>
        </div>
    </div>
</nav>

<div class="container my-4">
    <?php if ($alerta): ?>
        <div class="alert alert-<?= htmlspecialchars($alerta['tipo']) ?> alert-dismissible fade show" role="alert">
            <span class="alert-text" data-es="<?= htmlspecialchars($alerta['msg_es']) ?>" data-en="<?= htmlspecialchars($alerta['msg_en']) ?>">
                <?= htmlspecialchars($alerta['msg_es']) ?>
            </span>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Encabezado y botón Nuevo -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h2 class="h4 mb-0" data-i18n="title_tournaments">Gestión de Torneos</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTorneo" onclick="nuevoTorneo()">
            <i class="bi bi-plus-circle me-1"></i> <span data-i18n="btn_new">Nuevo Torneo</span>
        </button>
    </div>

    <!-- Buscador y Filtros -->
    <form method="GET" class="row g-2 mb-4 bg-body-secondary p-3 rounded">
        <div class="col-md-4">
            <input type="text" name="q" class="form-control" value="<?= htmlspecialchars($busqueda) ?>" data-i18n-placeholder="search_ph" placeholder="Buscar por nombre, organizador o sede...">
        </div>
        <div class="col-md-3">
            <select name="juego" class="form-select">
                <option value="" data-i18n="all_games">Todos los videojuegos</option>
                <?php foreach (['League of Legends', 'Valorant', 'Counter-Strike 2', 'Dota 2', 'Rocket League'] as $g): ?>
                    <option value="<?= $g ?>" <?= $filtro_juego === $g ? 'selected' : '' ?>><?= $g ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="estado" class="form-select">
                <option value="" data-i18n="all_status">Todos los estados</option>
                <option value="Programado" <?= $filtro_estado === 'Programado' ? 'selected' : '' ?> data-i18n="st_scheduled">Programado</option>
                <option value="En Curso" <?= $filtro_estado === 'En Curso' ? 'selected' : '' ?> data-i18n="st_ongoing">En Curso</option>
                <option value="Finalizado" <?= $filtro_estado === 'Finalizado' ? 'selected' : '' ?> data-i18n="st_finished">Finalizado</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-dark w-100"><i class="bi bi-search"></i></button>
            <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
    </form>

    <!-- Tabla Principal (Entidad Fuerte) -->
    <div class="table-responsive shadow-sm rounded mb-3">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th data-i18n="col_name">Nombre</th>
                    <th data-i18n="col_game">Videojuego</th>
                    <th data-i18n="col_org">Organizador</th>
                    <th data-i18n="col_region">Región</th>
                    <th data-i18n="col_prize">Premio (USD)</th>
                    <th data-i18n="col_date">Inicio</th>
                    <th data-i18n="col_status">Estado</th>
                    <th class="text-end" data-i18n="col_actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$torneos): ?>
                    <tr><td colspan="9" class="text-center py-4" data-i18n="no_records">No se encontraron registros.</td></tr>
                <?php endif; ?>
                <?php foreach ($torneos as $t): ?>
                <tr>
                    <td><?= (int)$t['id'] ?></td>
                    <td class="fw-semibold"><?= htmlspecialchars($t['nombre']) ?></td>
                    <td><?= htmlspecialchars($t['videojuego']) ?></td>
                    <td><?= htmlspecialchars($t['organizador']) ?></td>
                    <td><?= htmlspecialchars($t['region']) ?></td>
                    <td>$<?= number_format((float)$t['premio_usd'], 2) ?></td>
                    <td><?= htmlspecialchars($t['fecha_inicio']) ?></td>
                    <td>
                        <span class="badge bg-<?= $t['estado'] === 'En Curso' ? 'success' : ($t['estado'] === 'Programado' ? 'warning text-dark' : 'secondary') ?>">
                            <?= htmlspecialchars($t['estado']) ?>
                        </span>
                    </td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-outline-primary" onclick='editarTorneo(<?= json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' data-bs-toggle="modal" data-bs-target="#modalTorneo">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger" onclick="confirmarEliminar(<?= (int)$t['id'] ?>, '<?= htmlspecialchars($t['nombre'], ENT_QUOTES) ?>')" data-bs-toggle="modal" data-bs-target="#modalEliminar">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <nav class="d-flex justify-content-between align-items-center mb-5">
        <small class="text-muted"><span data-i18n="total_lbl">Total:</span> <?= $total_registros ?></small>
        <ul class="pagination pagination-sm mb-0">
            <?php for ($p = 1; $p <= $total_paginas; $p++): ?>
                <li class="page-item <?= $p === $pagina ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $p ?>&q=<?= urlencode($busqueda) ?>&juego=<?= urlencode($filtro_juego) ?>&estado=<?= urlencode($filtro_estado) ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>

    <!-- Sección Consulta JOIN (Entidad Fuerte + Entidad Débil) -->
    <hr class="my-4">
    <h3 class="h5 mb-3"><i class="bi bi-diagram-3 text-primary me-2"></i><span data-i18n="title_join">Partidas Programadas por Torneo (Consulta Relacional JOIN)</span></h3>
    <div class="table-responsive shadow-sm rounded">
        <table class="table table-sm table-striped align-middle mb-0">
            <thead>
                <tr>
                    <th data-i18n="col_tournament">Torneo</th>
                    <th data-i18n="col_game">Videojuego</th>
                    <th data-i18n="col_match"># Partida</th>
                    <th data-i18n="col_versus">Enfrentamiento</th>
                    <th data-i18n="col_score">Marcador</th>
                    <th data-i18n="col_phase">Fase</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($partidas_join as $pj): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($pj['torneo']) ?></td>
                    <td><?= htmlspecialchars($pj['videojuego']) ?></td>
                    <td>#<?= (int)$pj['numero_partida'] ?></td>
                    <td><?= htmlspecialchars($pj['equipo_local']) ?> <strong>vs</strong> <?= htmlspecialchars($pj['equipo_visitante']) ?></td>
                    <td><span class="badge bg-primary"><?= (int)$pj['puntaje_local'] ?> - <?= (int)$pj['puntaje_visitante'] ?></span></td>
                    <td><?= htmlspecialchars($pj['fase']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear / Editar (10 campos) -->
<div class="modal fade" id="modalTorneo" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="guardar.php" class="modal-content needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="id" id="torneo_id">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitulo" data-i18n="modal_new_title">Registrar Torneo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" data-i18n="col_name">Nombre del Torneo</label>
                    <input type="text" name="nombre" id="nombre" class="form-control" required maxlength="120">
                </div>
                <div class="col-md-6">
                    <label class="form-label" data-i18n="col_game">Videojuego</label>
                    <select name="videojuego" id="videojuego" class="form-select" required>
                        <option value="League of Legends">League of Legends</option>
                        <option value="Valorant">Valorant</option>
                        <option value="Counter-Strike 2">Counter-Strike 2</option>
                        <option value="Dota 2">Dota 2</option>
                        <option value="Rocket League">Rocket League</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" data-i18n="col_org">Organizador</label>
                    <input type="text" name="organizador" id="organizador" class="form-control" required maxlength="100">
                </div>
                <div class="col-md-6">
                    <label class="form-label" data-i18n="col_region">Región</label>
                    <select name="region" id="region" class="form-select" required>
                        <option value="LATAM">LATAM</option>
                        <option value="Norteamérica">Norteamérica</option>
                        <option value="Europa">Europa</option>
                        <option value="Asia">Asia</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" data-i18n="col_prize">Premio (USD)</label>
                    <input type="number" step="0.01" min="0" name="premio_usd" id="premio_usd" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" data-i18n="col_teams">Cupo de Equipos</label>
                    <input type="number" min="2" max="128" name="cupo_equipos" id="cupo_equipos" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" data-i18n="col_format">Formato</label>
                    <input type="text" name="formato" id="formato" class="form-control" required maxlength="50">
                </div>
                <div class="col-md-4">
                    <label class="form-label" data-i18n="col_date">Fecha de Inicio</label>
                    <input type="date" name="fecha_inicio" id="fecha_inicio" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" data-i18n="col_status">Estado</label>
                    <select name="estado" id="estado" class="form-select" required>
                        <option value="Programado">Programado</option>
                        <option value="En Curso">En Curso</option>
                        <option value="Finalizado">Finalizado</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" data-i18n="col_venue">Sede</label>
                    <input type="text" name="sede" id="sede" class="form-control" required maxlength="100">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-i18n="btn_cancel">Cancelar</button>
                <button type="submit" class="btn btn-primary" data-i18n="btn_save">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Confirmación Eliminar -->
<div class="modal fade" id="modalEliminar" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="eliminar.php" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="id" id="eliminar_id">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" data-i18n="del_title">Confirmar Eliminación</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p data-i18n="del_msg">¿Estás seguro de eliminar este torneo? Se borrarán también sus partidas asociadas:</p>
                <strong id="eliminar_nombre"></strong>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-i18n="btn_cancel">Cancelar</button>
                <button type="submit" class="btn btn-danger" data-i18n="btn_delete">Eliminar</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="app.js"></script>
</body>
</html>