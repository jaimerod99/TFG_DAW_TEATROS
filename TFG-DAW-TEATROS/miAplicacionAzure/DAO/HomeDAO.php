<?php
// app/DAO/HomeDAO.php

declare(strict_types=1);

function dao_getProvincias(PDO $pdo): array {
    try {
        return $pdo->query("SELECT DISTINCT Provincia FROM teatros ORDER BY Provincia")
                   ->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) {
        return [];
    }
}

function dao_getTeatrosDestacados(PDO $pdo, ?int $limit = null): array {
    try {
        // SQL Server: TOP y OUTER APPLY para traer 1 imagen por teatro
        $top = ($limit !== null) ? "TOP (:lim)" : "";

        $sql = "
            SELECT $top
              t.idTeatro AS id, t.Sala, t.Provincia, t.Municipio, t.Direccion, t.CapacidadMax,
              img.RutaImagen AS img
            FROM teatros t
            OUTER APPLY (
                SELECT TOP 1 RutaImagen
                FROM imagenes_teatros it
                WHERE it.idTeatro = t.idTeatro
                ORDER BY it.idImagenTeatro ASC
            ) img
            ORDER BY t.Provincia, t.Municipio, t.Sala
        ";

        $st = $pdo->prepare($sql);
        if ($limit !== null) {
            $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        }
        $st->execute();
        return $st->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}


function dao_getCartelera(PDO $pdo, ?int $limit = null): array {
    try {
        $top = ($limit !== null) ? "TOP (:lim)" : "";

        $sql = "
            SELECT $top
              h.idHorario,
              h.FechaHora,
              t.idTeatro AS idTeatro, t.Sala AS teatro, t.Provincia, t.Municipio,
              o.idObra AS idObra, o.Titulo AS titulo, o.Autor AS autor, o.Anio AS anio, o.UrlDracor AS url,
              img.RutaImagen AS img
            FROM horarios h
            INNER JOIN teatros t ON t.idTeatro = h.idTeatro
            INNER JOIN obras o   ON o.idObra   = h.idObra
            OUTER APPLY (
                SELECT TOP 1 RutaImagen
                FROM imagenes_obras io
                WHERE io.idObra = o.idObra
                ORDER BY io.idImagenObra ASC
            ) img
            ORDER BY h.FechaHora ASC
        ";

        $st = $pdo->prepare($sql);
        if ($limit !== null) {
            $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        }
        $st->execute();
        return $st->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function dao_countTeatros(PDO $pdo): int {
    try {
        return (int)$pdo->query("SELECT COUNT(DISTINCT idTeatro) FROM teatros")->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function dao_countObras(PDO $pdo): int {
    try {
        return (int)$pdo->query("SELECT COUNT(DISTINCT idObra) FROM obras")->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}


//borrar luego

function dao_getGaleriaAleatoria(PDO $pdo, int $limit = 4): array {
    $sql = "
        SELECT TOP (:lim)
            g.RutaImagen, t.Sala, u.Nombre as NombreUsuario
        FROM galeria_revision g
        JOIN teatros t ON g.idTeatro = t.idTeatro
        JOIN usuarios u ON g.idUsuario = u.idUsuario
        WHERE g.Estado = N'aprobada'
        ORDER BY NEWID()
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerEnlaceWikipedia($busqueda) {
    $busqueda = urlencode($busqueda);
    $url = "https://es.wikipedia.org/w/api.php?action=opensearch&search=$busqueda&limit=1&format=json";
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'TuProyectoTFG/1.0'); // Wikipedia requiere un User-Agent
    $resultado = curl_exec($ch);
    curl_close($ch);

    $datos = json_decode($resultado, true);
    // El formato de opensearch devuelve: [término, [títulos], [descripciones], [enlaces]]
    return $datos[3][0] ?? null; 
}