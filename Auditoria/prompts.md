# Registro de Consultas y Uso de Asistentes IA

Aquí están los prompts principales que usamos con Gemini y Antigravity IDE durante las cuatro fases del proyecto.

---

## Fase 1: Definición y modelado

### Consulta 1: Diagrama de clases en Mermaid
* **Herramienta:** Gemini / Antigravity IDE
* **Objetivo:** Sacar la base en Mermaid para el diagrama de clases y navegación.
* **Prompt:**
  > "Tengo las clases Usuario, Cancha, Horario, Reserva y CodigoAcceso con sus atributos y métodos. Hazme un diagrama de clases en Mermaid donde Usuario tenga Reservas (1 a N), Cancha se relacione con Reservas y Horarios (1 a N), y CodigoAcceso valide al Administrador."
* **Qué usamos:** Tomamos la plantilla generada y corregimos a mano los tipos de datos, la visibilidad de los métodos y las relaciones según lo que pedía el proyecto.

### Consulta 2: Tablas de requisitos
* **Herramienta:** Gemini / Antigravity IDE
* **Objetivo:** Pasar los requisitos y escenarios a tablas ordenadas en Markdown.
* **Prompt:**
  > "Ordena los requisitos funcionales (RF-01 a RF-09) y los escenarios de uso en tablas Markdown con columnas para código, módulo, descripción y rol."
* **Qué usamos:** Dejamos el formato en tablas para que el README del repositorio quedara ordenado y fácil de leer.

---

## Fase 2: Arquitectura de información y navegación

### Consulta 3: Separación de filtros en el catálogo
* **Herramienta:** Antigravity IDE / Gemini
* **Objetivo:** Ordenar las categorías de las canchas para no mezclar deporte, superficie y tipo de cancha.
* **Prompt:**
  > "En el catálogo tengo fútbol, fútbol sala, pádel y tenis mezclando superficie y modalidad. Ayúdame a separar estas variables para usarlas en los filtros y en la base de datos."
* **Qué usamos:** Dividimos la clasificación en cuatro ejes independientes (disciplina, modalidad, superficie y cubierta) y la pusimos en la sección 1.2 B del informe.

### Consulta 4: Limpieza del mapa del sitio (Sitemap)
* **Herramienta:** Antigravity IDE / Gemini
* **Objetivo:** Dejar en el Sitemap solo las páginas reales y separar las ventanas emergentes.
* **Prompt:**
  > "Revisa este borrador del Sitemap. Quiero que las ventanas de confirmación o cancelación no aparezcan como páginas aparte con su propia URL, sino como avisos dentro de las pantallas principales."
* **Qué usamos:** Dejamos en el árbol únicamente las rutas navegables (1.0 a 8.2) y movimos las ventanas emergentes al Nivel 3.

### Consulta 5: Accesibilidad en horarios y vista móvil
* **Herramienta:** Antigravity IDE / Gemini
* **Objetivo:** Hacer que los horarios se entiendan sin depender solo del color y se vean bien en celular.
* **Prompt:**
  > "Para la tabla de horarios de las canchas, ¿cómo hago que los estados libre, ocupado y mantenimiento cumplan con WCAG 2.1 AA para personas con daltonismo, y cómo la adapto al celular para que no haya que deslizar de lado?"
* **Qué usamos:** Combinamos colores con buen contraste (4.5:1), texto visible en cada estado e íconos claros, y en móvil cambiamos la tabla por un selector de fecha con lista vertical (sección 1.4 B).

### Consulta 6: Doble reserva al mismo tiempo
* **Herramienta:** Antigravity IDE / Gemini
* **Objetivo:** Definir qué pasa si dos personas intentan apartar la misma cancha y hora al mismo tiempo.
* **Prompt:**
  > "Necesito explicar qué pasa si dos usuarios intentan confirmar la misma cancha a la misma hora a la vez. ¿Cómo justificamos la doble verificación en el servidor para que coincida con el flujo alterno de los casos de uso?"
* **Qué usamos:** Se definió la validación final en el servidor justo antes de guardar la reserva, junto con el mensaje de error y la recarga de horarios en la sección 1.4 C y en el Flujo 1.

### Consulta 7: Paso a paso de los flujos principales
* **Integrante:** Sanchez, Jose
* **Herramienta:** Gemini
* **Objetivo:** Armar el paso a paso de los flujos con sus decisiones y errores posibles.
* **Prompt:**
  > "Tengo los escenarios para reservar y cancelar canchas. Ayúdame a armar un diagrama de flujo de 5 a 7 pasos, incluyendo qué pasa si el usuario no ha iniciado sesión o si falla algún dato del formulario."
* **Qué usamos:** Usamos la estructura de decisiones propuesta y ajustamos los códigos de pantalla (1.0 a 8.2), las precondiciones y la regla de no perder los datos escritos si hay un error.

### Consulta 8: Corrección de flujos del administrador
* **Integrante:** Sanchez, Jose
* **Herramienta:** Gemini
* **Objetivo:** Quitar pasos repetidos en los flujos de bloqueo por mantenimiento y reserva presencial.
* **Prompt:**
  > "Revisa estos flujos del panel de administración: bloqueo por mantenimiento y reserva presencial o por teléfono. Señala pasos repetidos o fallas lógicas, y dime qué validar si ese horario ya está ocupado."
* **Qué usamos:** Quitamos pasos redundantes y agregamos avisos cuando ya hay reservas activas en ese horario, conectando todo con los casos de uso CU-08 y CU-09.

### Consulta 9: Más deportes y reglas de calzado
* **Integrante:** Gonzalez, Walter
* **Herramienta:** Gemini / Antigravity IDE
* **Objetivo:** Ampliar el complejo a 6 deportes (Fútbol, Básquetbol, Tenis, Pádel, Voleibol y Bádminton) y detallar el calzado permitido por superficie.
* **Prompt:**
  > "Queremos agregar más deportes: fútbol sintético, fútbol sala techado, básquetbol, tenis, pádel, voleibol y bádminton. Ayúdame a definir qué calzado se permite según el piso (tabloncillo, césped sintético, cemento, etc.) y a ordenar las categorías."
* **Qué usamos:** Redactamos las reglas de calzado por tipo de piso (sección 1.1 A) y ordenamos las categorías del catálogo (sección 1.2 B).

### Consulta 10: Abono del 30 %, vencimiento (TTL) y cancelación
* **Integrante:** Gonzalez, Walter
* **Herramienta:** Gemini / Antigravity IDE
* **Objetivo:** Resolver cómo funciona el abono sin pasarela de pagos, evitar reservas fantasma y poner el límite de 2 horas para cancelar.
* **Prompt:**
  > "El proyecto no tiene pasarela de pagos en línea. ¿Cómo manejamos la reserva en estado Pendiente mientras el cliente transfiere por Yappy y manda el comprobante por WhatsApp? También necesito evitar que dejen turnos bloqueados sin pagar (TTL) y agregar la regla de más de 2 horas para cancelar en el diagrama."
* **Qué usamos:** Definimos los estados (Pendiente, Confirmada y Completada), el vencimiento a los 45 minutos que libera los horarios (sección 1.4 C), el desglose de montos en la tarjeta y el paso de validación de 2 horas en el Flujo 2.

### Consulta 11: Cobro en sitio y Flujo 6
* **Integrante:** Gonzalez, Walter
* **Herramienta:** Gemini / Antigravity IDE
* **Objetivo:** Diseñar el cobro del saldo restante cuando el cliente llega a jugar.
* **Prompt:**
  > "Cuando el cliente llega a la cancha todavía debe el saldo pendiente. Necesito diseñar una ventana de cobro para el recepcionista (efectivo o Yappy) que cierre la reserva como Completada, y su diagrama de flujo en Mermaid (Flujo 6)."
* **Qué usamos:** Agregamos la ventana de cobro en sitio en el Nivel 3 (sección 1.3), sus etiquetas en 1.4 A y el Flujo 6 completo en la sección 4.6.

### Consulta 12: Canchas fijas y ajuste general de reglas
* **Integrante:** Gonzalez, Walter
* **Herramienta:** Gemini / Antigravity IDE
* **Objetivo:** Dejar claro que las canchas vienen precargadas (sin crear ni borrar), fijar el abono al 30 % y unificar los estados de cancelación.
* **Prompt:**
  > "Ajusta la Fase 2 para que todo coincida: quita cualquier opción de crear, editar o borrar canchas (vienen precargadas y el admin solo las activa o pausa). Fija el abono en 30 %. Deja claro que no se puede reservar ni cancelar con 2 horas o menos, pide motivo al cancelar, separa el cobro en caja del fin del partido y unifica el vencimiento TTL como reserva cancelada por vencimiento."
* **Qué usamos:** Quitamos la pantalla extra de gestión de canchas, ajustamos el Flujo 3 a un interruptor de activar/pausar, corregimos los diagramas de los flujos 2, 5 y 6 y unificamos los textos en todo el informe.

### Consulta 13: Detalles finales de la Fase 2 y enlace a Figma
* **Integrante:** Gonzalez, Walter
* **Herramienta:** Gemini / Antigravity IDE
* **Objetivo:** Afinar la redacción del TTL, distinguir los dos comprobantes, dar ejemplos por horas y cerrar las secciones de wireframes, prototipo y auditoría.
* **Prompt:**
  > "Aclara que la reserva sigue Pendiente hasta que el admin valide el abono; si no se valida dentro del TTL, se cancela y libera el turno. Cambia 'cancelable hasta 2 h' por 'solo si faltan más de 2 horas'. Distingue el comprobante de abono del recibo final con saldo en $0.00, da ejemplos para reservas de 1 y 2 horas, y ordena las secciones finales de Wireframes, Prototipo en Figma y Auditoría."
* **Qué usamos:** Actualizamos las secciones 1 y 4 del informe y redactamos las secciones 5 (Wireframes), 6 (Prototipo en Figma) y 7 (Auditoría).

---

## Fase 3: Diseño web y pantallas

### Consulta 14: Botones y ventanas emergentes sin scripts externos
* **Integrante:** Gonzalez, Walter / Meneses, Alexander
* **Herramienta:** Gemini / Antigravity IDE
* **Objetivo:** Hacer que los botones, enlaces y ventanas emergentes funcionen usando solo HTML5 y CSS3.
* **Prompt:**
  > "Estamos armando la Fase 3 solo con HTML5 y CSS3. Algunos botones como 'Inhabilitar horario', 'Constancia de Abono' y 'Salir' no abren sus ventanas o no navegan bien. ¿Cómo podemos abrir y cerrar esas ventanas usando solo selectores de CSS y enlaces nativos?"
* **Qué usamos:** Aplicamos ventanas modales manejadas con enlaces internos y selectores de estado en las páginas de administración, detalle y reservas, y conectamos el botón "Salir" a la pantalla de acceso.

### Consulta 15: Limpieza de bloques repetidos en las pantallas
* **Integrante:** Sanchez, Jose / Rozette, Jose
* **Herramienta:** Gemini / Antigravity IDE
* **Objetivo:** Quitar contenedores repetidos en las tarjetas y tablas para dejar una estructura más limpia.
* **Prompt:**
  > "En las tarjetas del catálogo y la ficha de cancha hay muchos contenedores metidos unos dentro de otros para mostrar precios, botones y etiquetas. Ayúdanos a agrupar mejor estas partes y usar una estructura más clara con encabezados, secciones y pie de página."
* **Qué usamos:** Simplificamos las tarjetas de reservas, deportes y catálogo, reduciendo bloques innecesarios para que el código fuera más fácil de leer.

### Consulta 16: Organización de los archivos de estilos
* **Integrante:** Gonzalez, Walter
* **Herramienta:** Gemini / Antigravity IDE
* **Objetivo:** Separar un archivo de estilos muy grande en varios archivos ordenados.
* **Prompt:**
  > "Al principio teníamos todos los estilos juntos en un solo archivo grande. Propón una forma limpia de dividirlos para separar la base general, los componentes y la versión móvil."
* **Qué usamos:** Dividimos el diseño en tres hojas: una para colores y tipografía general, otra para tarjetas, botones y tablas, y una tercera para la adaptación a celular y tableta.

### Consulta 17: Referencias visuales para botones y tarjetas
* **Integrante:** Gonzalez, Walter
* **Herramienta:** Gemini / Antigravity IDE
* **Objetivo:** Buscar ideas visuales para botones, tarjetas y efectos al pasar el cursor usando solo CSS.
* **Prompt:**
  > "Recomiéndanos páginas para inspirarnos en botones modernos, tarjetas y efectos visuales en CSS puro (como Uiverse.io). También dinos cómo hacer sombras verdes suaves acorde a nuestra paleta (#2E7D32) al pasar el cursor por las tarjetas."
* **Qué usamos:** Revisamos ideas de Uiverse.io para el botón de limpiar filtros, las tarjetas redondeadas, las sombras verdes y las transiciones suaves.

---

## Fase 4: Base de datos y servidor

### Consulta 18: Estructura de la base de datos
* **Integrante:** Gonzalez, Walter
* **Herramienta:** Gemini
* **Objetivo:** Pasar el modelo de clases de la Fase 1 a tablas de MySQL para reservas por hora.
* **Prompt:**
  > "Tengo el modelo de clases del sistema (Usuario, Cancha, Reserva, Horario, Bloqueo y Mensaje). Ayúdame a convertirlo en tablas de MySQL, tomando en cuenta que una reserva puede tener varios turnos de una hora y que no puede haber dos reservas en la misma cancha a la misma hora."
* **Qué usamos:** Separamos la reserva principal de sus bloques horarios y agregamos una restricción única por cancha, fecha y hora para evitar reservas duplicadas.

### Consulta 19: Consultas de horarios y abono
* **Integrante:** Gonzalez, Walter
* **Herramienta:** Gemini
* **Objetivo:** Consultar en SQL la disponibilidad de la semana y calcular el abono.
* **Prompt:**
  > "Necesito una consulta que, para una cancha y una semana, devuelva cada turno de 06:00 a 22:00 con su estado: libre, ocupado, pendiente o mantenimiento. También necesito calcular el total, el abono del 30 % y el saldo cuando eligen varias horas."
* **Qué usamos:** Ajustamos la consulta para leer reservas, bloques y mantenimientos juntos por semana y dejamos el cálculo del abono redondeado a dos decimales.

### Consulta 20: Orden de carpetas y error en XAMPP
* **Integrante:** Gonzalez, Walter
* **Herramienta:** Gemini
* **Objetivo:** Ordenar el proyecto en carpetas, resolver un error de conexión y aclarar comentarios.
* **Prompt:**
  > "El proyecto me daba un error porque chocaba con otro que tengo en XAMPP. Además tengo todos los archivos sueltos. Ayúdame a separarlos en carpetas para configuración, estilos, imágenes y base de datos, y a dejar comentarios claros."
* **Qué usamos:** Organizamos el proyecto en sus carpetas correspondientes, arreglamos el conflicto de conexión y dejamos comentarios que explican la lógica principal.

### Consulta 21: Revisión final y pruebas
* **Integrante:** Gonzalez, Walter
* **Herramienta:** Gemini
* **Objetivo:** Verificar que la documentación coincida con el programa y probar todo antes de entregar.
* **Prompt:**
  > "Revisa todo el proyecto: que la documentación coincida con lo que hace el programa, que los errores se muestren claros para el usuario, y prueba el registro, las reservas, cancelaciones y el panel con la base de datos real."
* **Qué usamos:** Mejoramos los mensajes de error para formularios vencidos o fallos de conexión, comparamos las seis tablas con las consultas del programa y corregimos textos desactualizados en la documentación.
