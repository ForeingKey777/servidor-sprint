<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Crear Sala</title>
        <link rel="stylesheet" href="css/estilos.css">
        <link rel="icon" href="img/icono.png" type="image/png">
    </head>
    <body>
        <main class="contenedor-formulario">
            <section class="tarjeta-formulario">
                <h1>SELECCIONA DIFICULTAD Y CATEGORÍA</h1>
                <p class="subtitulo-formulario">
                    Configura los parámetros de la sala antes de continuar
                </p>
                <?php // Formulario que envia la dificultad y categoria al controlador ?>
                <form action="index.php?controlador=C_Sala&metodo=seleccionarCartas" method="POST">
                    <div class="campo-formulario">
                        <label for="idDificultad">Dificultad:</label>
                        <select id="idDificultad" name="idDificultad" required>
                            <option value="">Selecciona una Dificultad</option>
                            <?php 
                            // Rellenamos las opciones con las dificultades de la base de datos
                            foreach($datos['dificultades'] as $dif){ ?>
                                <option value="<?php echo $dif['idDificultad']; ?>">
                                    <?php echo $dif['nombre']; ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="campo-formulario">
                        <label for="idCategoria">Categoría:</label>
                        <select id="idCategoria" name="idCategoria" required>
                            <option value="">Selecciona una Categoria</option>
                            <?php 
                            // Rellenamos las opciones con las categorias de la base de datos
                            foreach($datos['categorias'] as $cat){ ?>
                                <option value="<?php echo $cat['idCategoria']; ?>">
                                    <?php echo $cat['nombre']; ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <?php // Botones para avanzar a la seleccion de cartas o volver al inicio ?>
                    <div class="botones-formulario">
                        <input type="submit" value="Siguiente" class="btn-guardar">
                        <a href="index.php" class="btn-volver">Volver</a>
                    </div>
                </form>
            </section>
        </main>
    </body>
</html>