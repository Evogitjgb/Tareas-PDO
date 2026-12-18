<?php

    require_once __DIR__ . "/src/Tarea.php";
    require_once __DIR__ . "/src/TareaUrgente.php";
    require_once __DIR__ . "/src/TareaConFecha.php";
    require_once __DIR__ . "/src/Almacen.php";
    require_once __DIR__ . "/src/AlmacenJson.php";
    require_once __DIR__ . "/src/AlmacenCsv.php";
    require_once __DIR__ . "/src/AlmacenPdo.php";
    
    //$almacen = new AlmacenJson(__DIR__ . "/tareas.json");
    //$almacen = new AlmacenCsv(__DIR__ . "/tareas.csv");
    $almacen = new AlmacenPdo("localhost", "tareas", "root", "");
    $tareas = $almacen->cargar();
    
    $hechas = 0;
    $pendientes = 0;
    foreach ($tareas as $tarea) {
        if ($tarea->estaHecha()) {
            $hechas++;
        } else {
            $pendientes++;
        }
    }

    $filtro = $_GET['filtro'] ?? 'todas';
    $visibles = [];

    foreach ($tareas as $tarea) {
        if (($filtro === "pendientes" && $tarea->estaHecha()) || ($filtro === "hechas" && !$tarea->estaHecha())) {
            continue;
        } else {
            $visibles[] = $tarea;
        }
    }

    $error = "";
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        if (($_POST["accion"] ?? "") === "nueva") {
            $texto = trim($_POST["texto"] ?? "");
            if ($texto === "") {
                $error = "Escribe el texto de la tarea";
            } else {
                $maxId = 0;
                foreach ($tareas as $tarea) {
                    $maxId = max($tarea->getId(), $maxId);
                }
                $id = $maxId + 1;

               $fecha = trim($_POST["fecha"] ?? "");
                if (isset($_POST["urgente"])) {
                    $urgente = new TareaUrgente($id, $texto);
                    $tareas[] = $urgente;
                } elseif ($fecha !== "") {
                    $conFecha = new TareaConFecha($id, $texto, $fecha);
                    $tareas[] = $conFecha;
                } else {
                    $normal = new Tarea($id, $texto);
                    $tareas[] = $normal;
                }

                $almacen->guardar($tareas);
            }
        } elseif (($_POST["accion"] ?? "") === "completar") {
            $id = (int)($_POST["id"] ?? 0);
            foreach ($tareas as $tarea) {
                if ($tarea->getId() === $id) {
                    $tarea->marcarHecha();
                }
            }
            $almacen->guardar($tareas);
        } elseif (($_POST["accion"] ?? "") === "borrar") {
            $id = (int)($_POST["id"] ?? 0);
            $nuevasTareas = [];
            foreach ($tareas as $tarea) {
                if ($tarea->getId() !== $id) {
                    $nuevasTareas[] = $tarea;
                }
            }
            $almacen->guardar($nuevasTareas);
        }
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        .hecha {
            text-decoration: line-through;
        }

        .urgente {
            color: red;
        }
</style>
    <title>Lista de tareas</title>
</head>
<body>
    <h1>Lista de tareas</h1>

    <h2>Mis tareas</h2>

    <form method="post">

        <label for="texto">Nueva tarea:</label>
        <input type="text" name="texto" id="texto">
        <br>
        <label for="fecha">Fecha límite:</label>
        <input type="date" name="fecha" id="fecha">
        <br>
        <label>
            <input type="checkbox" name="urgente" value="1">
            Tarea urgente
        </label>
        
        <input type="hidden" name="accion" value="nueva">
        <button type="submit">Añadir</button>
    </form>
    <?php if ($error !== ""): ?>
        <p><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></p>
    <?php endif; ?>
    <nav>
        <a href="?filtro=todas">Todas (<?= count($tareas) ?>)</a>
        <a href="?filtro=pendientes">Pendientes (<?= $pendientes ?>)</a>
        <a href="?filtro=hechas">Hechas (<?= $hechas ?>)</a>
    </nav>
    <ul>
    <?php foreach ($visibles as $tarea): ?>
        <li class="<?= ($tarea->estaHecha() ? "hecha" : "") . ($tarea->getTipo() === "urgente" ? " urgente" : "") ?>">
            <?= $tarea->getId() ?> - 
            <?= htmlspecialchars($tarea->getEtiqueta(), ENT_QUOTES, "UTF-8") ?> 
            (<?= $tarea->estaHecha() ? "Hecha" : "Pendiente" ?>)
            <?php if (!$tarea->estaHecha()): ?>
                <form method="post">
                    <input type="hidden" name="accion" value="completar">
                    <input type="hidden" name="id" value="<?= $tarea->getId() ?>">
                    <button type="submit">Hecha</button>
                </form>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="accion" value="borrar">
                <input type="hidden" name="id" value="<?= $tarea->getId() ?>">
                <button type="submit">Borrar</button>
            </form>
            <br>
        </li>
    <?php endforeach; ?>
    </ul>
</body>
</html>