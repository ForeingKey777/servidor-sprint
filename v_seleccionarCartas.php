<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Seleccionar Cartas</title>
        <link rel="icon" href="img/icono.png" type="image/png">
        <link rel="stylesheet" href="css/estilos.css">
    </head>
    <body>
        <div class="contenedor-formulario">
            <div class="tarjeta-formulario">
                <h1>Seleccionar cartas para la partida</h1>
                <p class="subtitulo-formulario">
                    <?php // muestra cuantas cartas hay que escoger y cuantas van marcadas ?>
                    Debes seleccionar exactamente <strong><?php echo $datos['maxCartas']; ?></strong> cartas 
                    <span class="badge-contador">(<span id="contador">0</span>/<?php echo $datos['maxCartas']; ?>)</span>
                </p>

                <?php // revisa si no hay cartas y si es verdad que no hay muestra un mensaje ?>
                <?php if (empty($datos['cartas'])) { ?>
                    <div class="tarjeta-mensaje">
                        <p class="subtitulo-formulario">No hay cartas disponibles en esta categoría.</p>
                        <a href="index.php?controlador=C_Sala&metodo=mostrarCrearSala" class="btn-volver">Volver</a>
                    </div>
                <?php } else { ?>
                    <?php // formulario que manda las cartas escogidas junto con la dificultad y categoria al controlador ?>
                    <form id="formCartas" action="index.php?controlador=C_Sala&metodo=guardarSala" method="POST">
                        <?php // guarda en oculto la dificultad y categoria que ya habiamos escogido atras ?>
                        <input type="hidden" name="idDificultad" value="<?php echo $datos['idDificultad']; ?>">
                        <input type="hidden" name="idCategoria" value="<?php echo $datos['idCategoria']; ?>">

                        <div class="lista-cartas-scroll">
                            <?php // recorre todas las cartas disponibles y crea un checkbox para cada una ?>
                            <?php foreach ($datos['cartas'] as $carta) { ?>
                                <div class="item-carta">
                                    <label>
                                        <input type="checkbox" class="check-carta" name="cartas[]" value="<?php echo $carta['idCarta']; ?>">
                                        <div class="info-carta">
                                            <?php // htmlspecialchars convierte simbolos raros en texto normal para que nadie nos meta codigo malicioso y porque tambien 
                                            // si metemos etiquetas el navegador las lee como si fueran reales y con eso evitamos ese error o alguna cosa que nos quieran hacer?>
                                            <strong><?php echo htmlspecialchars($carta['nombre']); ?></strong>
                                            <?php if (!empty($carta['mensaje'])) { ?>
                                                <span><?php echo htmlspecialchars($carta['mensaje']); ?></span>
                                            <?php } ?>
                                        </div>
                                    </label>
                                </div>
                            <?php } ?>
                        </div>

                        <?php // botones para crear la sala o echarse para atras ?>
                        <div class="botones-formulario">
                            <input type="submit" value="Crear Sala" id="btnCrear" class="btn-guardar">
                            <a href="index.php?controlador=C_Sala&metodo=mostrarCrearSala" class="btn-volver">Cancelar</a>
                        </div>
                    </form>
                <?php } ?>
            </div>
        </div>
    </body>
</html>