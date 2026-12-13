<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var bool $accepted
 */
?>
<section class="card">
    <h1>Aviso de privacidad</h1>
    <p>Este aviso resume cómo trata La Cochera Studio tus datos en La Cochera Horarios. Es una versión inicial que conviene revisar con la asesoría laboral.</p>
    <h2>Qué datos guardamos</h2>
    <ul>
        <li>Identificación y contacto: nombre, usuario y email.</li>
        <li>Datos laborales: tipo de relación, jornada pactada, días laborables, fechas de alta y baja y días de vacaciones.</li>
        <li>Registro de jornada: día, hora de entrada y de salida, pausas y modalidad (oficina o teletrabajo). No guardamos geolocalización ni dirección IP en los fichajes.</li>
        <li>Ausencias: tipo, fechas, motivo opcional y quién las aprobó. En las bajas médicas guardamos únicamente el tipo y las fechas, nunca diagnósticos ni documentos médicos.</li>
        <li>Seguridad: intentos de acceso (usuario e IP) durante un tiempo limitado, para evitar accesos indebidos.</li>
    </ul>
    <h2>Para qué y con qué base</h2>
    <ul>
        <li>Registro de jornada: obligación legal del artículo 34.9 del Estatuto de los Trabajadores.</li>
        <li>Gestión de vacaciones, permisos y bajas y calendario del equipo: ejecución de la relación laboral o societaria y obligaciones legales.</li>
        <li>Seguridad de la aplicación: interés legítimo.</li>
    </ul>
    <h2>Quién ve tus datos</h2>
    <p>Tú ves todo tu registro. Las personas administradoras ven los datos del equipo. El resto del equipo ve en el calendario que estás ausente y, salvo en bajas, duelos y hospitalizaciones, el tipo de ausencia. Los datos pueden entregarse a la Inspección de Trabajo cuando lo exija la ley.</p>
    <h2>Cuánto tiempo</h2>
    <p>Los registros de jornada se conservan como mínimo cuatro años. Los demás datos, mientras dure la relación y los plazos legales posteriores.</p>
    <h2>Tus derechos</h2>
    <p>Puedes pedir acceso, rectificación, supresión (cuando la ley lo permita), oposición y limitación escribiendo a <a href="mailto:rrhh@lacocherastudio.com">rrhh@lacocherastudio.com</a>. Si no estás conforme con la respuesta, puedes reclamar ante la Agencia Española de Protección de Datos.</p>
    <?php if (!$accepted) : ?>
        <form method="post" action="/privacy">
            <?= $this->csrfField() ?>
            <button class="button" type="submit">He leído el aviso</button>
        </form>
    <?php endif; ?>
</section>
