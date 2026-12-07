<?php

/** Datos del negocio (caso de estudio ficticio). Se muestran en la página pública. */
return [
    'nombre' => 'Pizzería Ráfaga',
    'direccion' => 'Av. Principal, Yapacaní',
    'horario' => 'Lunes a domingo · 11:30 a 14:30 y 18:00 a 23:00',
    'telefono' => '7700-1234',
    // Pedidos web: cuántos puede tener un mismo teléfono esperando confirmación (anti-broma).
    'max_web_por_confirmar' => 2,
];
