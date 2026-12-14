<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Unirse a una Sala</title>
        <link rel="stylesheet" href="css/estilos.css">
        <link rel="icon" href="img/icono.png" type="image/png">
    </head>
    <body>
        <main class="contenedor-formulario">
            <section class="tarjeta-formulario">
                <h1>UNIRSE A LA PARTIDA</h1>
                <p class="subtitulo-formulario">
                    Introduce el código PIN de la sala y el nombre de tu equipo
                </p>

                <?php // manda el codigo de la sala y el nombre del grupo al controlador para entrar ?>
                <form action="index.php?controlador=C_Sala&metodo=unirseASala" method="POST">
                    <div>
                        <label for="codigo">Código de la Sala (PIN):</label><br>
                        <?php // caja de texto obligatoria para meter el codigo de la sala ?>
                        <input type="text" id="codigo" name="codigo" maxlength="10" required placeholder="Ej: A4F9B2">
                    </div>
                    <br>
                    <div>
                        <label for="nombreGrupo">Nombre del Grupo o Equipo:</label><br>
                        <?php // caja de texto obligatoria para poner el nombre del equipo ?>
                        <input type="text" id="nombreGrupo" name="nombreGrupo" maxlength="100" required placeholder="Ej: Los Igualitarios">
                    </div>
                    <br>
                    <?php // boton para enviar el formulario y meterse en la sala ?>
                    <input type="submit" value="Entrar a la Sala">

                    <?php // Se que como tal no lleva algo php aparte del modelo de comentarios pero lo tenemos php por si queremos hacer ecos del algo ?>
                </form>
            </section>
        </main>
    </body>
</html>