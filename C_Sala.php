<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../modelo/M_Sala.php";
require_once __DIR__ . "/../modelo/M_Cartas.php";

class C_Sala {

    private $modeloSala;
    private $modeloCartas;
    public $vista;

    // crea los objetos de los modelos para poder usar sus consultas
    function __construct() {
        $this->modeloSala = new M_Sala();
        $this->modeloCartas = new M_Cartas();
    }

    // carga las dificultades y categorias para mostrar la pantalla de crear sala
    public function mostrarCrearSala() {
        $this->vista = __DIR__ . "/../vista/v_crearSala.php";
        $dificultades = $this->modeloSala->listarDificultades();
        $categorias = $this->modeloCartas->listarCategorias();

        return [
            'dificultades' => $dificultades,
            'categorias' => $categorias
        ];
    }

    // recibe la dificultad y categoria elegidas y carga las cartas de esa categoria
    public function seleccionarCartas() {
        if (!isset($_POST['idDificultad']) || !isset($_POST['idCategoria']) || empty($_POST['idDificultad']) || empty($_POST['idCategoria'])) {
            echo "Debes seleccionar una dificultad y una categoría.";
            return;
        }

        $idDificultad = (int)$_POST['idDificultad'];
        $idCategoria = (int)$_POST['idCategoria'];

        // define cuantas cartas tocan segun el nivel de dificultad
        $maxCartas = 4;
        if ($idDificultad === 2) {
            $maxCartas = 6;
        } elseif ($idDificultad === 3) {
            $maxCartas = 8;
        }

        $cartas = $this->modeloSala->listarCartasPorCategoria($idCategoria);

        if ($cartas === false) {
            echo "Error al cargar las cartas: " . $this->modeloSala->error;
            return;
        }

        $this->vista = __DIR__ . "/../vista/v_seleccionarCartas.php";

        return [
            'idDificultad' => $idDificultad,
            'idCategoria' => $idCategoria,
            'maxCartas' => $maxCartas,
            'cartas' => $cartas
        ];
    }

    // revisa que este todo bien genera un codigo aleatorio y guarda la sala en la base de datos
    public function guardarSala() {
        if (!isset($_POST['idDificultad']) || !isset($_POST['idCategoria']) || !isset($_POST['cartas']) || empty($_POST['cartas'])) {
            echo "Debes seleccionar las cartas para poder crear la sala.";
            echo "<br><a href='index.php?controlador=C_Sala&metodo=mostrarCrearSala'>Volver</a>";
            return;
        }

        $idDificultad = (int)$_POST['idDificultad'];
        $idCategoria = (int)$_POST['idCategoria'];
        $cartasSeleccionadas = $_POST['cartas'];

        $maxCartas = 4;
        if ($idDificultad === 2) {
            $maxCartas = 6;
        } elseif ($idDificultad === 3) {
            $maxCartas = 8;
        }

        if (count($cartasSeleccionadas) !== $maxCartas) {
            echo "Para esta dificultad debes seleccionar exactamente " . $maxCartas . " cartas.";
            echo "<br><a href='index.php?controlador=C_Sala&metodo=mostrarCrearSala'>Volver</a>";
            return;
        }

        // agarra el id del profesor desde la sesion
        $idAdmin = 0;
        if (isset($_SESSION['id'])) {
            $idAdmin = (int)$_SESSION['id'];
        } elseif (isset($_SESSION['idUsuario'])) {
            $idAdmin = (int)$_SESSION['idUsuario'];
        }

        if ($idAdmin <= 0) {
            echo "No se ha detectado sesión de profesor iniciada. Vuelve a iniciar sesión.";
            echo "<pre>";
            print_r($_SESSION);
            echo "</pre>";
            return;
        }

        // inventa un codigo unico de 6 letras o numeros para entrar a la sala
        $codigo = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
        $idSala = $this->modeloSala->guardarSala($codigo, $idAdmin, $idDificultad, $idCategoria, $cartasSeleccionadas);

        // si se guardo bien manda al profesor directo a la sala de espera
        if ($idSala) {
            header("Location: index.php?controlador=C_Sala&metodo=mostrarLobby&idSala=" . $idSala);
            exit();
        } else {
            echo "Error al guardar la sala: " . $this->modeloSala->error;
            echo "<br>idAdmin usado: " . $idAdmin . " | idDificultad: " . $idDificultad . " | idCategoria: " . $idCategoria;
        }
    }

    // busca los datos de la sala y los jugadores conectados para mostrar el lobby
    public function mostrarLobby() {
        $idSala = isset($_GET['idSala']) ? (int)$_GET['idSala'] : 0;

        if ($idSala <= 0) {
            echo "Sala no válida.";
            return;
        }

        $sala = $this->modeloSala->obtenerSalaPorId($idSala);

        if (!$sala) {
            echo "La sala no existe.";
            return;
        }

        $jugadores = $this->modeloSala->listarJugadoresSala($idSala);
        $this->vista = __DIR__ . "/../vista/v_lobby.php";

        return [
            'sala' => $sala,
            'jugadores' => $jugadores ? $jugadores : []
        ];
    }

    // muestra el formulario para que el alumno ponga el codigo y entre
    public function mostrarUnirseSala() {
        $this->vista = __DIR__ . "/../vista/v_unirseSala.php";
        return [];
    }

    // valida el codigo que metio el alumno y lo mete dentro de la sala
    public function unirseSala() {
        if (!isset($_POST['codigo']) || empty(trim($_POST['codigo'])) || !isset($_POST['nombreGrupo']) || empty(trim($_POST['nombreGrupo']))) {
            echo "Debes escribir el código de la sala y el nombre de tu grupo.";
            echo "<br><a href='index.php?controlador=C_Sala&metodo=mostrarUnirseSala'>Volver</a>";
            return;
        }

        $codigo = strtoupper(trim($_POST['codigo']));
        $nombreGrupo = trim($_POST['nombreGrupo']);
        $sala = $this->modeloSala->buscarSalaPorCodigo($codigo);

        if (!$sala) {
            echo "No existe ninguna sala disponible con ese código.";
            echo "<br><a href='index.php?controlador=C_Sala&metodo=mostrarUnirseSala'>Volver</a>";
            return;
        }

        // agarra el id del alumno desde la sesion
        $idJugador = 0;
        if (isset($_SESSION['id'])) {
            $idJugador = (int)$_SESSION['id'];
        } elseif (isset($_SESSION['idUsuario'])) {
            $idJugador = (int)$_SESSION['idUsuario'];
        }

        if ($idJugador <= 0) {
            echo "No se ha detectado sesión de alumno iniciada. Vuelve a iniciar sesión.";
            return;
        }

        $idSala = (int)$sala['idSala'];

        // guarda al alumno en la sala y lo manda a la pantalla de espera
        if ($this->modeloSala->unirJugadorSala($idJugador, $idSala, $nombreGrupo)) {
            header("Location: index.php?controlador=C_Sala&metodo=mostrarEsperaAlumno&idSala=" . $idSala);
            exit();
        } else {
            echo "No se pudo unir a la sala: " . $this->modeloSala->error;
        }
    }

    // carga la vista donde el alumno espera a que el profesor le de a empezar el juego
    public function mostrarEsperaAlumno() {
        $idSala = isset($_GET['idSala']) ? (int)$_GET['idSala'] : 0;

        if ($idSala <= 0) {
            echo "Sala no válida.";
            return;
        }

        $sala = $this->modeloSala->obtenerSalaPorId($idSala);

        if (!$sala) {
            echo "La sala no existe.";
            return;
        }

        $this->vista = __DIR__ . "/../vista/v_esperaAlumno.php";

        return [
            'sala' => $sala
        ];
    }

    // devuelve en formato json como va la sala y quienes entraron para actualizar la pantalla sin recargar la pagina
    public function obtenerEstadoLobby() {
        $idSala = isset($_GET['idSala']) ? (int)$_GET['idSala'] : 0;

        $sala = $this->modeloSala->obtenerSalaPorId($idSala);
        $jugadores = $this->modeloSala->listarJugadoresSala($idSala);

        header('Content-Type: application/json');
        echo json_encode([
            'estado' => $sala ? $sala['estado'] : null,
            'jugadores' => $jugadores ? $jugadores : []
        ]);
        exit();
    }

    // cambia el estado de la sala a jugando si ya hay al minimo un grupo adentro
    public function iniciarPartida() {
        $idSala = isset($_POST['idSala']) ? (int)$_POST['idSala'] : 0;

        if ($idSala <= 0) {
            echo "Sala no válida.";
            return;
        }

        $jugadores = $this->modeloSala->listarJugadoresSala($idSala);
        if (empty($jugadores)) {
            echo "Debe haber al menos un grupo conectado para iniciar la partida.";
            echo "<br><a href='index.php?controlador=C_Sala&metodo=mostrarLobby&idSala=" . $idSala . "'>Volver al lobby</a>";
            return;
        }

        if ($this->modeloSala->cambiarEstadoSala($idSala, 'JUGANDO')) {
            header("Location: index.php?controlador=C_Sala&metodo=mostrarSeguimiento&idSala=" . $idSala);
            exit();
        } else {
            echo "Error al iniciar la partida: " . $this->modeloSala->error;
        }
    }

    // muestra la pantalla donde el profesor va viendo como avanza la partida
    public function mostrarSeguimiento() {
        $idSala = isset($_GET['idSala']) ? (int)$_GET['idSala'] : 0;

        if ($idSala <= 0) {
            echo "Sala no válida.";
            return;
        }

        $sala = $this->modeloSala->obtenerSalaPorId($idSala);
        $jugadores = $this->modeloSala->listarJugadoresSala($idSala);

        if (!$sala) {
            echo "La sala no existe.";
            return;
        }

        $this->vista = __DIR__ . "/../vista/v_seguimientoProfesor.php";

        return [
            'sala' => $sala,
            'jugadores' => $jugadores ? $jugadores : []
        ];
    }

    // marca la sala como finalizada cuando termina el juego
    public function finalizarPartida() {
        $idSala = isset($_POST['idSala']) ? (int)$_POST['idSala'] : 0;

        if ($idSala <= 0) {
            echo "Sala no válida.";
            return;
        }

        if ($this->modeloSala->cambiarEstadoSala($idSala, 'FINALIZADA')) {
            header("Location: index.php?controlador=C_Sala&metodo=mostrarSeguimiento&idSala=" . $idSala);
            exit();
        } else {
            echo "Error al finalizar la partida: " . $this->modeloSala->error;
        }
    }

}
?>