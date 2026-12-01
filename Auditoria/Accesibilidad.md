# Accesibilidad: pruebas y resultados

Registro de las pruebas de accesibilidad que se corrieron sobre el sistema, con el método, los
números medidos y lo que quedó corregido. Sirve como respaldo de la prueba de los ojos vendados
de la exposición.

**Alcance:** las cinco vistas públicas de la Fase 4 (`index.php`, `catalogo.php`, `normas.php`,
`contacto.php`, `login.php`) servidas con PHP 8.3 en `http://127.0.0.1:8099`. El panel
administrativo y Mis Reservas piden sesión, así que se revisaron a mano.

---

## A. Contraste y color (Adobe Color Contrast Analyzer)

Se compararon los pares texto/fondo de `estilos.css`, `componentes.css` y `extra.css` en la
herramienta de Adobe. El mínimo de WCAG 2.1 AA es 4.5:1 para texto normal y 3:1 para texto
grande (18 px o 14 px en negrita) y para componentes de interfaz.

| Texto | Fondo | Ratio | Nivel |
| :--- | :--- | :--- | :--- |
| Texto principal `#0f172a` | Blanco `#ffffff` | 17.85:1 | AAA |
| Texto de cabecera `#ffffff` | Azul `#1a2634` | 15.32:1 | AAA |
| Texto suave `#475569` | Blanco `#ffffff` | 7.58:1 | AAA |
| Botón verde `#ffffff` | `#2e7d32` | 5.13:1 | AA |
| Alerta de cancelación `#ffffff` | `#c62828` | 5.62:1 | AA |
| Texto atenuado `#64748b` | Blanco `#ffffff` | 4.76:1 | AA |
| Texto atenuado `#64748b` | Gris `#f8fafc` | 4.55:1 | AA |
| Etiqueta ámbar `#ffffff` | `#e65100` | 3.79:1 | Solo texto grande o etiqueta |
| Pie de página `#cbd5e1` | Azul `#1a2634` | 10.32:1 | AAA (antes 2.02:1) |
| Botón de WhatsApp `#0f172a` | `#25d366` | 9.00:1 | AAA (antes 1.98:1) |

Dos pares no cumplían y se corrigieron:

* **Pie de página.** El texto heredaba `#475569` sobre el azul de fondo y daba 2.02:1. Se fijó
  `#cbd5e1` en `.footer-inferior`, que sube a 10.32:1.
* **Botón de WhatsApp.** Blanco sobre el verde de la marca daba 1.98:1. Se cambió el texto a
  `#0f172a`, que da 9.00:1 sin tocar el color del botón.

Sobre el ámbar: `#ffffff` sobre `#e65100` (3.79:1) alcanza para etiquetas y texto grande, no para
texto pequeño. En el sistema el ámbar solo se usa en bordes y avisos cortos, y el estado de cada
turno siempre está escrito (Libre, Ocupado, Mantenimiento), así que el color nunca es la única
señal. Eso también cubre el requisito 1.4.1 (uso del color) y aguanta la simulación de daltonismo
de la herramienta.

**Cómo repetirla:** entrar a `color.adobe.com/create/color-contrast-analyzer`, pegar el color del
texto y el de fondo de cada fila de la tabla y leer el ratio que aparece bajo la muestra.

---

## B. Navegación por teclado

Se revisó el orden de tabulación de las vistas públicas y el recorrido de una reserva sin usar el
mouse: Tab y Shift+Tab para avanzar y retroceder, Enter para enviar, Espacio para marcar turnos y
abrir el menú, y flechas dentro de los campos de selección.

| Punto revisado | Resultado |
| :--- | :--- |
| Primer Tab de la página | Cae en «Ir al contenido principal», el enlace de salto de `extra.css` |
| Orden del recorrido | Sigue el orden del documento: logo, navegación, buscador, contenido, pie |
| Foco visible | `:focus-visible` global con contorno verde de 3 px y separación de 2 px |
| Turnos del calendario | Son casillas con su etiqueta; se marcan con Espacio y el foco se ve en el chip |
| Trampas de foco | Ninguna: no hay modales con JavaScript ni contenedores que capturen el Tab |
| Envío con teclado | Los formularios de acceso, reserva y cancelación se envían con Enter |
| `tabindex` positivos | Ninguno; el orden lo da el HTML |

Se agregó foco visible a tres controles que lo perdían por un `outline: none` en su clase: el
resumen de las preguntas frecuentes, el selector del buscador del inicio y el selector de la
tarjeta del buscador. Antes el navegador no dibujaba nada al llegar a ellos con Tab.

**Lo que falta:** la pasada con el teclado y el monitor tapado sobre el equipo de la exposición,
que es la prueba que se hace en vivo. El recorrido a cubrir es catálogo, ficha, reserva de dos
turnos, acceso y panel.

---

## C. Estructura para lectores de pantalla

| Punto revisado | Resultado |
| :--- | :--- |
| Idioma del documento | `lang="es"` en todas las vistas |
| Regiones | `header`, `nav`, `main`, `footer` y `aside` con `aria-label` donde hacía falta |
| Jerarquía de títulos | Un `h1` por vista; en el catálogo se corrigió un salto de `h1` a `h3` |
| Campos de formulario | Todos con `label` asociado; los de búsqueda y filtros también |
| Imágenes | Texto alternativo descriptivo en las fotos; los iconos decorativos van con `alt=""` |
| Tablas | Encabezados `th` en la primera fila y `caption` en las tablas del calendario |
| Mensajes del sistema | La zona de alertas usa `role="status"` y se anuncia al recargar |
| Texto solo visual | El botón del menú móvil suma un texto oculto para lectores en lugar de `aria-label` |

**Lo que falta:** una sesión con Narrador de Windows o NVDA para confirmar el anuncio de los
mensajes de éxito y error. Se recomienda hacerla junto con la prueba de los ojos vendados.

---

## D. Auditoría automática (Lighthouse)

Se ejecutó Lighthouse en Chrome/Edge, solo la categoría Accessibility, contra las vistas públicas
servidas en local, antes y después de las correcciones.

| Vista | Antes | Después |
| :--- | :--- | :--- |
| `index.php` | 90 | 100 |
| `catalogo.php` | 88 | 100 |
| `normas.php` | 89 | 100 |
| `contacto.php` | 91 | 100 |
| `login.php` | 90 | 100 |

Las cuatro reglas que fallaban en todas las vistas:

1. `aria-label` sobre un `label` sin rol, en el botón del menú móvil.
2. Contraste insuficiente en el texto del pie (2.02:1).
3. Texto alternativo repetido en el logo, que ya va acompañado del nombre.
4. Salto de jerarquía de títulos en el panel de filtros del catálogo.

Además, en `contacto.php` fallaba el contraste del botón de WhatsApp (1.98:1).

**Cómo repetirla:** abrir la vista en Chrome o Edge, F12, pestaña Lighthouse, marcar solo
Accessibility y analizar. La extensión WAVE muestra los mismos avisos dibujados sobre la página.

**Lo que falta:** las vistas con sesión (Mis Reservas y el panel) no se pueden analizar sin
entrar, y su revisión fue manual.

---

## Resumen

| Prueba | Herramienta | Resultado |
| :--- | :--- | :--- |
| Contraste | Adobe Color Contrast Analyzer | Cumple AA; dos pares corregidos |
| Teclado | Recorrido manual con Tab y Enter | Cumple; foco agregado a tres controles |
| Lector de pantalla | Revisión de estructura y etiquetas | Cumple en HTML; falta la sesión con Narrador |
| Automática | Lighthouse (Accessibility) | 100 en las cinco vistas públicas |
