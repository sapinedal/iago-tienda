<?php

/*
| Valores iniciales. Todo esto se cambia en el panel, en "Ajustes de la tienda";
| lo guardado allí reemplaza lo que está aquí.
*/
return [
    'whatsapp' => '',
    'indicativo' => '57',
    'prefijo_pedido' => 'IAGO',
    'instagram' => 'https://www.instagram.com/iagocol/',
    'facebook' => '',
    'tiktok' => '',
    'correo' => '',
    'aviso' => 'Piezas, imágenes y precios de ejemplo.',

    'seo_titulo' => 'iago · Joyas hechas a mano',
    'seo_descripcion' => 'Joyas hechas a mano, pensadas para heredarse. Elige tus piezas y haz tu pedido por WhatsApp.',
    'seo_imagen' => null,

    'logo' => null,
    'logo_claro' => null,
    'color_tinta' => '#1C1A17',
    'color_oro' => '#B08D57',
    'color_oro_claro' => '#D4B47C',
    'color_marfil' => '#F7F3EC',
    'color_arena' => '#EDE5D8',

    'portada_titulo' => 'Lo más pequeño es lo que más brilla.',
    'portada_texto' => 'Joyas hechas a mano, pensadas para heredarse.',
    'portada_boton' => 'Ver las piezas',
    'portada_imagen' => null,

    'piezas_titulo' => 'Las piezas',

    'pasos_visible' => true,
    'pasos_titulo' => 'Cómo pedir',
    'pasos' => [
        ['titulo' => 'Elige', 'texto' => 'Escoge tus piezas con su material y su talla.'],
        ['titulo' => 'Envía', 'texto' => 'Tu pedido se escribe solo en WhatsApp. Tú pulsas enviar.'],
        ['titulo' => 'Confirma', 'texto' => 'Acordamos contigo la talla, el pago y la entrega.'],
    ],

    'medida_visible' => true,
    'medida_titulo' => 'Una pieza solo tuya',
    'medida_texto' => 'Diseñamos joyas a medida, en una atención personal y sin prisa. Cuéntanos la idea, la fecha o la persona, y empezamos por ahí.',
    'medida_boton' => 'Contar mi idea por WhatsApp',
    'medida_mensaje' => 'Hola, iago. Quiero una pieza a medida. Mi idea es: ',

    'historia_visible' => true,
    'historia_titulo' => 'Un nombre con raíz',
    'historia_texto' => 'El destello sobre nuestra i nace de la yod, la letra más pequeña del hebreo y la primera de Ya’akov, el nombre hebreo de Thiago.',
    'historia_frase' => 'Una raíz antigua para joyas que se heredan.',

    'envio_valor' => null,
    'envio_gratis_desde' => null,

    'ganancia_porcentaje' => 15,
    'precio_redondeo' => null,
    'tejido_valor' => null,

    'recordatorio_correo' => '',
    'recordatorio_dias' => 3,

    'mensaje_pedido' => <<<'TXT'
        Hola, iago. Quiero hacer el pedido {numero}:

        {productos}

        Subtotal: {subtotal}
        Descuento: {descuento}
        Envío: {envio}
        Total: {total}

        Nombre: {nombre}
        Ciudad: {ciudad}
        Nota: {nota}
        TXT,

    'privacidad' => <<<'TXT'
        BORRADOR: revisa este texto antes de publicar la tienda.

        Usamos tu nombre, tu número de WhatsApp, tu ciudad y la nota que escribes solo para atender tu pedido, coordinar la entrega y responder tus preguntas.

        No vendemos tus datos. Tu pedido se envía por WhatsApp, un servicio de Meta que tiene su propia política de privacidad.

        Contamos las visitas a cada pieza de forma anónima, sin guardar tu dirección IP y sin cookies de publicidad.

        Puedes pedirnos consultar, corregir o eliminar tus datos escribiéndonos por WhatsApp.
        TXT,
];
