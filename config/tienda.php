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
    'aviso' => 'Entrega en menos de 24 horas en el área metropolitana · Garantía de por vida',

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

    'cuidados_texto' => 'Póntela después del perfume y las cremas. Quítatela para nadar, hacer ejercicio o limpiar con productos químicos. Límpiala con un paño suave y guárdala separada de otras joyas.',
    'garantia_corta' => 'De por vida',
    'garantia_texto' => 'Tu joya tiene garantía de por vida. Escríbenos por WhatsApp con tu nombre o tu número de pedido y la revisamos.',

    'entregas' => [
        ['zona' => 'Área metropolitana', 'tiempo' => 'Menos de 24 horas'],
        ['zona' => 'Resto del país', 'tiempo' => 'Lo acordamos por WhatsApp'],
    ],

    // El cliente elige uno al hacer su pedido. El crédito no se ofrece: se pone en el panel, con el pedido ya confirmado.
    'medios_pago' => [
        ['nombre' => 'Contraentrega', 'detalle' => 'Pagas cuando recibes tu joya.'],
        ['nombre' => 'Transferencia Bre-B', 'detalle' => 'Desde cualquier banco o billetera.'],
        ['nombre' => 'Efectivo', 'detalle' => 'En persona.'],
    ],
    'bancos' => array_map(fn (string $nombre) => ['nombre' => $nombre, 'logo' => null], [
        'Bre-B', 'Bancolombia', 'Nequi', 'Daviplata', 'Davivienda', 'BBVA', 'Banco de Bogotá',
    ]),

    'envio_valor' => null,
    'envio_gratis_desde' => null,

    'ganancia_porcentaje' => 15,
    'precio_redondeo' => null,
    'tejido_valor' => null,

    'recordatorio_correo' => '',
    'recordatorio_dias' => 3,

    'mensaje_cobro' => 'Hola, {nombre}. Te escribimos de iago: tienes un pago pendiente de tu pedido {numero}, que venció el {fecha}. El valor es {valor}. ¿Cómo prefieres pagarlo? Si ya lo hiciste, envíanos el comprobante. ¡Gracias!',

    'responsable_nombre' => '',
    'responsable_documento' => '',
    'responsable_direccion' => '',

    'mensaje_pedido' => <<<'TXT'
        Hola, iago. Quiero hacer el pedido {numero}:

        {productos}

        Subtotal: {subtotal}
        Descuento: {descuento}
        Envío: {envio}
        Total: {total}
        Pago: {pago}

        Nombre: {nombre}
        Ciudad: {ciudad}
        Nota: {nota}
        TXT,

    'privacidad' => <<<'TXT'
        En iago cuidamos tus datos igual que cuidamos una joya. Aquí te contamos qué guardamos, para qué lo usamos y cómo puedes pedirnos que lo corrijamos o lo borremos.

        ## Quién responde por tus datos

        - Responsable: {responsable}
        - Documento o NIT: {documento}
        - Dirección: {direccion}
        - Correo: {correo}
        - WhatsApp: {whatsapp}

        ## Qué datos guardamos

        - **Cuando haces un pedido:** tu nombre y tu número de WhatsApp. Si los escribes, también tu ciudad y tu nota.
        - **De tu compra:** las piezas, los valores, la forma de pago que elegiste, los pagos que hagas y la red o página desde la que llegaste.
        - **Cuando visitas la tienda:** contamos las visitas a cada pieza con un código anónimo que cambia cada día. No guardamos tu dirección IP en ese conteo ni usamos cookies de publicidad.

        No te pedimos ni guardamos números de tarjeta, claves bancarias ni datos sensibles.

        ## Para qué los usamos

        - Preparar, confirmar y entregar tu pedido.
        - Llevar la cuenta de tus pagos y recordarte los que estén pendientes.
        - Responder tus preguntas y atender la garantía, los cambios y los reclamos.
        - Cumplir nuestras obligaciones contables y legales.
        - Saber qué piezas gustan más, sin identificarte.

        No vendemos ni alquilamos tus datos, y no te enviaremos publicidad si no nos autorizas antes.

        ## Quién más interviene

        - **WhatsApp**, de Meta, recibe el mensaje de tu pedido cuando tú lo envías. Puede guardar datos fuera de Colombia y tiene su propia política.
        - **El servicio donde está alojada la tienda** guarda la información por encargo nuestro.
        - **Google Fonts** entrega las letras de esta página y, para hacerlo, recibe tu dirección IP.
        - **Quien hace la entrega** recibe solo lo necesario para llevarte la joya.

        También los entregaremos si una autoridad los pide de acuerdo con la ley.

        ## Lo que queda en tu celular o computador

        Tu navegador recuerda las piezas que elegiste y los datos de tu último pedido, para que no los escribas otra vez. Si usas un equipo prestado, borra los datos del sitio en el navegador al terminar.

        ## Tu autorización

        Al pulsar "Pedir por WhatsApp" nos autorizas a usar tus datos para lo que explicamos aquí. Guardamos la fecha y la hora de esa autorización.

        ## Tus derechos

        La Ley 1581 de 2012 te permite, gratis y en cualquier momento:

        - Conocer, actualizar y corregir tus datos.
        - Pedir prueba de la autorización que nos diste.
        - Saber cómo los hemos usado.
        - Pedir que los borremos o retirar tu autorización, salvo cuando la ley o un pago pendiente nos obliguen a conservarlos.
        - Quejarte ante la Superintendencia de Industria y Comercio si crees que no cumplimos, después de habernos hecho la consulta o el reclamo.

        ## Cómo ejercerlos

        Escríbenos por los medios que aparecen arriba. Dinos tu nombre, el número con el que hiciste el pedido y qué necesitas. {responsable_o_iago} atiende estas solicitudes.

        - **Consultas:** respondemos en máximo 10 días hábiles. Si necesitamos más tiempo, te avisamos el motivo y respondemos en los 5 días hábiles siguientes.
        - **Reclamos para corregir, actualizar o borrar:** respondemos en máximo 15 días hábiles. Si necesitamos más tiempo, te avisamos el motivo y respondemos en los 8 días hábiles siguientes. Si falta información, te la pedimos en los 5 días siguientes.

        ## Menores de edad

        La tienda es para mayores de edad. Si eres menor, pide a tu mamá, tu papá o tu representante que haga el pedido.

        ## Cuánto tiempo los guardamos

        Mientras los necesitemos para tu pedido, tu garantía y nuestras obligaciones legales. Después los borramos.

        ## Vigencia y cambios

        Esta política rige desde el 30 de diciembre de 2026. Si cambia algo importante, lo publicaremos en esta página antes de aplicarlo.
        TXT,
];
