<?php

require_once __DIR__ . "/../config/configdb.php";

class M_Sala extends Conexion {

    public $error = "";

    // agarra los errores de la base de datos y pone un mensaje para que se entienda
    private function manejarError(mysqli_sql_exception $e) {
        switch ($e->getCode()) {
            case 1062:
                $this->error = "Dato repetido en la base de datos";
                break;
            case 1452:
                $this->error = "La clave foranea no existe";
                break;
            case 1048:
                $this->error = "No puedes dejar un campo vacio";
                break;
            case 1364:
                $this->error = "Falta introducir un campo obligatorio";
                break;
            case 1406:
                $this->error = "El texto introducido es demasiado largo";
                break;
            case 1366:
                $this->error = "El valor introducido no es correcto";
                break;
            case 1146:
                $this->error = "La tabla no existe";
                break;
            case 1054:
                $this->error = "La columna no existe";
                break;
            case 1064:
                $this->error = "Error en la sintaxis SQL";
                break;
            default:
                $this->error = "Error: " . $e->getMessage();
                break;
        }
    }

    // saca todas las dificultades de la base de datos
    function listarDificultades() {
        try {
            $consulta = "SELECT * FROM dificultad";
            $resultado = $this->conexion->query($consulta);

            $datos = [];

            // va metiendo fila por fila en el array
            while ($fila = $resultado->fetch_assoc()) {
                $datos[] = $fila;
            }

            return $datos;
        } catch (mysqli_sql_exception $e) {
            $this->manejarError($e);
            return false;
        }
    }

    // saca todas las categorias de la base de datos
    function listarCategorias() {
        try {
            $consulta = "SELECT * FROM categorias";
            $resultado = $this->conexion->query($consulta);

            $datos = [];
            while ($fila = $resultado->fetch_assoc()) {
                $datos[] = $fila;
            }

            return $datos;
        } catch (mysqli_sql_exception $e) {
            $this->manejarError($e);
            return false;
        }
    }

    // busca las cartas que son de la categoria que le pasamos
    function listarCartasPorCategoria($idCategoria) {
        try {
            // crea la consulta con el simbolo de ? 
            $consulta = "SELECT * FROM cartas WHERE idCategoria = ?";
            $stmt = $this->conexion->prepare($consulta);

            // mete el numero de la categoria en el simbolo de ? y manda la consulta
            $stmt->bind_param("i", $idCategoria);
            $stmt->execute();

            $resultado = $stmt->get_result();
            $datos = [];

            while ($fila = $resultado->fetch_assoc()) {
                $datos[] = $fila;
            }

            $stmt->close();
            return $datos;
        } catch (mysqli_sql_exception $e) {
            $this->manejarError($e);
            return false;
        }
    }

    // guarda la sala nueva y mete todas las cartas que escogimos adentro
    function guardarSala($codigo, $idAdmin, $idDificultad, $idCategoria, $cartasSeleccionadas) {
        try {
            // arranca una transaccion para que se guarde todo junto o no se guarde nada si falla
            $this->conexion->begin_transaction();

            $consultaSala = "INSERT INTO sala (codigo, idAdmin, idDificultad, idCategoria, estado) VALUES (?, ?, ?, ?, 'ESPERANDO')";
            $stmtSala = $this->conexion->prepare($consultaSala);
            $stmtSala->bind_param("siii", $codigo, $idAdmin, $idDificultad, $idCategoria);

            if ($stmtSala->execute()) {
                // agarra el id de la sala que se acaba de crear
                $idSala = $this->conexion->insert_id;
                $stmtSala->close();

                $consultaCarta = "INSERT INTO sala_carta (idSala, idCarta) VALUES (?, ?)";
                $stmtCarta = $this->conexion->prepare($consultaCarta);

                // recorre las cartas escogidas y las va guardando una por una con el id de la sala
                foreach ($cartasSeleccionadas as $idCarta) {
                    $idCartaInt = (int)$idCarta;

                    $stmtCarta->bind_param("ii", $idSala, $idCartaInt);
                    $stmtCarta->execute();
                }

                $stmtCarta->close();
                // confirma y guarda todo en la base de datos
                $this->conexion->commit();
                return $idSala;
            }

            // si algo sale mal deshace todo lo de atras
            $this->conexion->rollback();
            return false;
        } catch (mysqli_sql_exception $e) {
            $this->conexion->rollback();
            $this->manejarError($e);
            return false;
        }
    }

    // busca una sala por su codigo siempre que siga esperando gente
    function buscarSalaPorCodigo($codigo) {
        try {
            $consulta = "SELECT * FROM sala WHERE codigo = ? AND estado = 'ESPERANDO'";
            $stmt = $this->conexion->prepare($consulta);
            $stmt->bind_param("s", $codigo);
            $stmt->execute();

            $resultado = $stmt->get_result();
            $sala = $resultado->fetch_assoc();
            $stmt->close();
            return $sala ? $sala : false;
        } catch (mysqli_sql_exception $e) {
            $this->manejarError($e);
            return false;
        }
    }

    // saca los datos de una sala buscando por su id
    function obtenerSalaPorId($idSala) {
        try {
            $consulta = "SELECT * FROM sala WHERE idSala = ?";
            $stmt = $this->conexion->prepare($consulta);
            $stmt->bind_param("i", $idSala);
            $stmt->execute();

            $resultado = $stmt->get_result();
            $sala = $resultado->fetch_assoc();
            $stmt->close();

            return $sala ? $sala : false;
        } catch (mysqli_sql_exception $e) {
            $this->manejarError($e);
            return false;
        }
    }

    // mete a un jugador adentro de la sala con su nombre de equipo
    function unirJugadorSala($idJugador, $idSala, $nombreGrupo) {
        try {
            $consulta = "INSERT INTO jugador_sala (idJugador, idSala, nombreGrupo) VALUES (?, ?, ?)";
            $stmt = $this->conexion->prepare($consulta);
            $stmt->bind_param("iis", $idJugador, $idSala, $nombreGrupo);
            $resultado = $stmt->execute();
            $stmt->close();

            return $resultado;
        } catch (mysqli_sql_exception $e) {
            $this->manejarError($e);
            return false;
        }
    }

    // junta varias tablas para sacar el nombre y grupo de los jugadores que estan en la sala
    function listarJugadoresSala($idSala) {
        try {
            $consulta = "SELECT js.idJugador, js.nombreGrupo, u.nickname 
                         FROM jugador_sala js
                         INNER JOIN jugador j ON js.idJugador = j.idUsuario
                         INNER JOIN usuario u ON j.idUsuario = u.idUsuario
                         WHERE js.idSala = ?";
            $stmt = $this->conexion->prepare($consulta);
            $stmt->bind_param("i", $idSala);
            $stmt->execute();

            $resultado = $stmt->get_result();
            $datos = [];
            while ($fila = $resultado->fetch_assoc()) {
                $datos[] = $fila;
            }

            $stmt->close();
            return $datos;
        } catch (mysqli_sql_exception $e) {
            $this->manejarError($e);
            return false;
        }
    }

    // actualiza el estado de la sala por ejemplo cuando arranca la partida
    function cambiarEstadoSala($idSala, $nuevoEstado) {
        try {
            $consulta = "UPDATE sala SET estado = ? WHERE idSala = ?";
            $stmt = $this->conexion->prepare($consulta);
            $stmt->bind_param("si", $nuevoEstado, $idSala);
            $resultado = $stmt->execute();
            $stmt->close();

            return $resultado;
        } catch (mysqli_sql_exception $e) {
            $this->manejarError($e);
            return false;
        }
    }

    // cambia el codigo de acceso de la sala por uno nuevo
    function modificarCodigoSala($idSala, $nuevoCodigo) {
        try {
            $consulta = "UPDATE sala SET codigo = ? WHERE idSala = ?";
            $stmt = $this->conexion->prepare($consulta);
            $stmt->bind_param("si", $nuevoCodigo, $idSala);
            $resultado = $stmt->execute();
            $stmt->close();

            return $resultado;
        } catch (mysqli_sql_exception $e) {
            $this->manejarError($e);
            return false;
        }
    }

    // saca todas las cartas de esa sala junto con su pareja opuesta para jugar
    function listarCartasSala($idSala) {
        try {
            $consulta = "SELECT c.*, co.idCartaOpuesta, co.nombre AS nombreOpuesta, co.mensaje AS mensajeOpuesta, co.foto AS fotoOpuesta 
                         FROM sala_carta sc 
                         INNER JOIN cartas c ON sc.idCarta = c.idCarta 
                         INNER JOIN cartasopuestas co ON c.idCarta = co.idCarta 
                         WHERE sc.idSala = ?";
            $stmt = $this->conexion->prepare($consulta);
            $stmt->bind_param("i", $idSala);
            $stmt->execute();

            $resultado = $stmt->get_result();
            $datos = [];
            while ($fila = $resultado->fetch_assoc()) {
                $datos[] = $fila;
            }

            $stmt->close();
            return $datos;
        } catch (mysqli_sql_exception $e) {
            $this->manejarError($e);
            return false;
        }
    }

}
?>