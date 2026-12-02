# Auditoría y Uso de la IA

## Tabla 1. Fase 1 (Mini Avance 1)

| Sección | Integrante | Herramienta y prompts | Aporte de la IA | Aporte del equipo |
| :--- | :--- | :--- | :--- | :--- |
| Repositorio, despliegue y descripción | Gonzalez, Walter | Antigravity / Gemini ([ver prompts](./prompts.md)) | Ayudó a ordenar el documento inicial y revisar la redacción. | Creación del repositorio en GitHub, publicación en GitHub Pages y redacción del problema, objetivo y alcance. |
| Identificación de usuarios | Sanchez, Jose | Ninguna | Ninguno | Definición de los perfiles de Cliente y Administrador con sus funciones principales. |
| Requisitos funcionales | Rozette, Jose | Ninguna | Ninguno | Redacción y organización de los requisitos funcionales (RF-01 a RF-09). |
| Requisitos no funcionales y escenarios | Meneses, Alexander | Ninguna | Ninguno | Definición de los requisitos no funcionales (RNF-01 a RNF-08) y escenarios de uso paso a paso. |

---

## Tabla 2. Fase 1 (Parte 2)

| Sección | Integrante | Herramienta y prompts | Aporte de la IA | Aporte del equipo |
| :--- | :--- | :--- | :--- | :--- |
| Casos de uso, clases, navegación y trazabilidad | Gonzalez, Walter | Antigravity / Gemini ([ver prompts](./prompts.md)) | Apoyo para redactar el documento y revisar que los modelos coincidieran entre sí. | Diseño de casos de uso, diagrama de clases, mapa de navegación y matriz de trazabilidad. |
| Revisión de ortografía y redacción | Sanchez, Jose | Ninguna | Ninguno | Revisión ortográfica y de estilo de los entregables. |
| Validación de requisitos | Rozette, Jose | Ninguna | Ninguno | Revisión cruzada para comprobar que cada requisito quedara cubierto en los modelos. |
| Control de estructura | Meneses, Alexander | Ninguna | Ninguno | Revisión del formato y orden del documento según lo pedido en clase. |

---

## Tabla 3. Fase 2

| Sección | Integrante | Herramienta | Aporte de la IA | Aporte del equipo |
| :--- | :--- | :--- | :--- | :--- |
| Arquitectura de información y reglas de negocio | Gonzalez, Walter | Antigravity / Gemini ([ver prompts](./prompts.md)) | Apoyo en el formato del documento, diagramas y revisión de coherencia. | Organización del sitio y reglas principales: deportes, vencimiento a los 45 min, cancelación con más de 2 h, abono del 30 % y canchas fijas. |
| Modelo y flujos de navegación | Sanchez, Jose | Gemini ([ver prompts](./prompts.md)) | Ayuda para ordenar y revisar los flujos. | Diseño de los 6 flujos principales, permisos por rol y revisión de consistencia con las pantallas. |
| Wireframes | Rozette, Jose | Figma / Draw.io (sin IA) | Ninguno | Bocetos en escala de grises de las 6 pantallas principales para computadora y celular. |
| Prototipo interactivo | Meneses, Alexander | Figma (sin IA) | Ninguno | Diseño visual accesible y prototipo navegable en Figma. |

---

## Tabla 4. Fase 3 (Diseño web y pantallas)

| Sección | Integrante | Herramienta y prompts | Aporte de la IA | Aporte del equipo |
| :--- | :--- | :--- | :--- | :--- |
| Diseño visual, estilos e imágenes | Gonzalez, Walter | Antigravity / Gemini ([ver prompts 14, 16 y 17](./prompts.md)) | Sugirió páginas de referencia para botones modernos, propuso separar los estilos en archivos ordenados y ayudó a ajustar sombras y transiciones. | Diseño completo del sitio, contraste accesible, versión móvil, búsqueda de fotos de las 15 canchas e íconos uniformes en toda la página. |
| Páginas públicas y catálogo | Sanchez, Jose | Gemini ([ver prompt 15](./prompts.md)) | Ayudó a simplificar bloques repetidos en el catálogo y ordenar la estructura de las páginas. | Armado de la portada, el catálogo de 15 canchas con filtros y la página de normas de uso y calzado. |
| Vistas de reserva y contacto | Rozette, Jose | Gemini ([ver prompts 14 y 15](./prompts.md)) | Ayudó a corregir botones y ventanas emergentes que fallaban al abrirse sin usar scripts externos. | Armado de la ficha de cada cancha con calendario de horarios, la vista de "Mis Reservas" con cálculo del 30 % de abono y la página de contacto con Yappy y WhatsApp. |
| Acceso y panel administrativo | Meneses, Alexander | Gemini ([ver prompt 14](./prompts.md)) | Ayudó a corregir botones de acción (como "Salir" y bloqueos de horario) y a limpiar tablas repetitivas. | Armado del inicio de sesión y registro en una sola pantalla, y del panel administrativo con estado de canchas, validación de abonos y cobro en sitio. |

### Uso de la IA en la Fase 3

Usamos Antigravity IDE y Google Gemini como apoyo en cuatro cosas concretas:
1. Corregir botones, enlaces y ventanas emergentes que no abrían bien.
2. Simplificar la estructura de las tarjetas y tablas para quitar bloques repetidos.
3. Organizar mejor los archivos de diseño para que fuera más fácil editarlos.
4. Buscar referencias visuales para botones modernos, tarjetas redondeadas y contraste accesible.

---

## Tabla 5. Fase 4 (Base de datos, servidor y publicación)

| Sección | Integrante | Herramienta | Aporte de la IA | Aporte del equipo |
| :--- | :--- | :--- | :--- | :--- |
| Base de datos y reservas | Gonzalez, Walter | Gemini ([ver prompts 18 y 19](./prompts.md)) | Ayudó a plantear la estructura inicial de las tablas y revisar las consultas de horarios. | Diseño de las 6 tablas y aplicación de las reglas de negocio: abono del 30 %, vencimiento a los 45 min, cancelación con más de 2 h y máximo 4 turnos. |
| Conexión del sitio y formularios | Gonzalez, Walter | Gemini ([ver prompt 20](./prompts.md)) | Apoyo para organizar archivos y resolver un conflicto con otro proyecto abierto. | Paso de las 8 pantallas a páginas dinámicas conectadas a la base de datos, con validaciones y seguridad en formularios. |
| Panel administrativo | Gonzalez, Walter | Gemini ([ver prompt 20](./prompts.md)) | Apoyo puntual en tablas y formularios del panel. | Validación de abonos, cobro manual en sitio, reserva asistida, pausa de canchas, bloqueos de mantenimiento y gestión de usuarios y mensajes. |
| Pruebas, documentación y hosting | Gonzalez, Walter | Gemini ([ver prompts 20 y 21](./prompts.md)) | Ayuda para ordenar la documentación, revisar coherencia y guiarnos paso a paso para subir el sitio a InfinityFree. | Pruebas en todas las pantallas, creación e importación de la base en InfinityFree y puesta en línea del proyecto. |

### Uso de la IA en la Fase 4

En esta fase usamos Gemini como guía puntual para armar la estructura inicial de la base de datos, resolver un error causado por otro proyecto abierto y ordenar la documentación. También nos fue guiando paso a paso para crear la cuenta en InfinityFree, importar la base de datos y dejar la página funcionando en línea. Las reglas de negocio, el flujo de reservas y la revisión de cada pantalla son trabajo propio del equipo.
