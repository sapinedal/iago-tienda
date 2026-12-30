/* ============================================================
   AQUÍ SE EDITA LA TIENDA. No hace falta tocar otro archivo.

   whatsapp: número con indicativo de país, solo dígitos.
             Ejemplo para Colombia: "573001234567"
   avisoEjemplo: cámbialo a false cuando las piezas sean reales.
   ============================================================ */
const TIENDA = {
  whatsapp: "",
  instagram: "https://www.instagram.com/iagocol/",
  avisoEjemplo: true,
};

const TALLAS = ["5", "6", "7", "8", "9", "10", "No sé mi talla"];
const LARGOS = ["40 cm", "45 cm", "50 cm"];

/* Cada pieza:
   id          nombre corto, sin espacios ni tildes (sale en el enlace)
   categoria   Anillos, Colgantes, Aretes... (los filtros se crean solos)
   materiales  cada uno con su precio y su foto.
               precio: null muestra "Precio a consultar"
   opcion      talla o largo; se puede omitir
   agotada     true para que no se pueda pedir                      */
const PRODUCTOS = [
  {
    id: "anillo-legado", nombre: "Anillo Legado", categoria: "Anillos",
    descripcion: "Banda firme y una piedra central. La pieza que se entrega en un día importante y se queda en la familia.",
    materiales: [
      { nombre: "Oro 18k", precio: 2450000, foto: "img/anillo-legado-oro.svg" },
      { nombre: "Plata 925", precio: 320000, foto: "img/anillo-legado-plata.svg" },
    ],
    opcion: { nombre: "Talla", valores: TALLAS },
  },
  {
    id: "colgante-estrella", nombre: "Colgante Estrella", categoria: "Colgantes",
    descripcion: "El destello de nuestro logo, convertido en joya. Pequeño, con cadena fina.",
    materiales: [
      { nombre: "Oro 18k", precio: 1380000, foto: "img/colgante-estrella-oro.svg" },
      { nombre: "Plata 925", precio: 190000, foto: "img/colgante-estrella-plata.svg" },
    ],
    opcion: { nombre: "Largo de cadena", valores: LARGOS },
  },
  {
    id: "aretes-gota", nombre: "Aretes Gota", categoria: "Aretes",
    descripcion: "Una gota pulida que se mueve con la luz. Se venden en par.",
    materiales: [
      { nombre: "Plata 925", precio: 210000, foto: "img/aretes-gota-plata.svg" },
      { nombre: "Oro 18k", precio: 1650000, foto: "img/aretes-gota-oro.svg" },
    ],
  },
  {
    id: "anillo-destello", nombre: "Anillo Destello", categoria: "Anillos",
    descripcion: "Banda delgada con el destello en el centro. Para usar solo o junto a otros.",
    materiales: [
      { nombre: "Plata 925", precio: 165000, foto: "img/anillo-destello-plata.svg" },
      { nombre: "Oro 18k", precio: 1290000, foto: "img/anillo-destello-oro.svg" },
    ],
    opcion: { nombre: "Talla", valores: TALLAS },
  },
  {
    id: "colgante-yod", nombre: "Colgante Yod", categoria: "Colgantes",
    descripcion: "La yod, la letra más pequeña del hebreo y el origen de nuestro nombre.",
    materiales: [
      { nombre: "Oro 18k", precio: 1240000, foto: "img/colgante-yod-oro.svg" },
      { nombre: "Plata 925", precio: 175000, foto: "img/colgante-yod-plata.svg" },
    ],
    opcion: { nombre: "Largo de cadena", valores: LARGOS },
  },
  {
    id: "argollas-alba", nombre: "Argollas Alba", categoria: "Aretes",
    descripcion: "Argollas ovaladas de línea limpia, para todos los días. Se venden en par.",
    materiales: [
      { nombre: "Oro 18k", precio: 1520000, foto: "img/argollas-alba-oro.svg" },
      { nombre: "Plata 925", precio: 185000, foto: "img/argollas-alba-plata.svg" },
    ],
  },
  {
    id: "argolla-raiz", nombre: "Argolla Raíz", categoria: "Anillos",
    descripcion: "Argolla ancha con el destello grabado. Pensada para matrimonio o aniversario.",
    materiales: [
      { nombre: "Oro 18k", precio: null, foto: "img/argolla-raiz-oro.svg" },
      { nombre: "Plata 925", precio: 280000, foto: "img/argolla-raiz-plata.svg" },
    ],
    opcion: { nombre: "Talla", valores: TALLAS },
  },
  {
    id: "medalla-inicial", nombre: "Medalla Inicial", categoria: "Colgantes",
    descripcion: "Medalla con una inicial grabada. Escribe la letra que quieres en la nota del pedido.",
    materiales: [
      { nombre: "Plata 925", precio: 230000, foto: "img/medalla-inicial-plata.svg" },
      { nombre: "Oro 18k", precio: 1780000, foto: "img/medalla-inicial-oro.svg" },
    ],
    opcion: { nombre: "Largo de cadena", valores: LARGOS },
  },
  {
    id: "aretes-destello", nombre: "Aretes Destello", categoria: "Aretes",
    descripcion: "Dos destellos con una piedra mínima al centro. Se venden en par.",
    materiales: [
      { nombre: "Oro 18k", precio: 1190000, foto: "img/aretes-destello-oro.svg" },
      { nombre: "Plata 925", precio: 155000, foto: "img/aretes-destello-plata.svg" },
    ],
  },
];
