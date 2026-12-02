# Accesibilidad: pruebas y resultados

Pruebas realizadas sobre las cinco vistas públicas de la Fase 4 (`index.php`, `catalogo.php`,
`normas.php`, `contacto.php`, `login.php`). Mis Reservas y el panel administrativo piden sesión,
así que se revisaron de forma manual.

---

## A. Contraste y color (Adobe Color Contrast Analyzer)

| Texto | Fondo | Ratio | Nivel |
| :--- | :--- | :--- | :--- |
| Texto principal `#0f172a` | Blanco `#ffffff` | 17.85:1 | AAA |
| Cabecera `#ffffff` | Azul `#1a2634` | 15.32:1 | AAA |
| Texto suave `#475569` | Blanco `#ffffff` | 7.58:1 | AAA |
| Botón verde `#ffffff` | `#2e7d32` | 5.13:1 | AA |
| Alerta de cancelación `#ffffff` | `#c62828` | 5.62:1 | AA |
| Texto atenuado `#64748b` | Blanco `#ffffff` | 4.76:1 | AA |
| Texto atenuado `#64748b` | Gris `#f8fafc` | 4.55:1 | AA |
| Etiqueta ámbar `#ffffff` | `#e65100` | 3.79:1 | Texto grande / etiqueta |
| Pie de página `#cbd5e1` | Azul `#1a2634` | 10.32:1 | AAA (antes 2.02:1) |
| Botón WhatsApp `#0f172a` | `#25d366` | 9.00:1 | AAA (antes 1.98:1) |

**Correcciones:**
* En `.footer-inferior` el texto heredaba `#475569` sobre azul oscuro (`2.02:1`); se cambió a `#cbd5e1` (`10.32:1`).
* En el botón de WhatsApp el texto blanco daba `1.98:1`; se cambió a `#0f172a` (`9.00:1`).
* El ámbar (`3.79:1`) solo se usa en bordes y avisos cortos. En el calendario el estado siempre aparece escrito (Libre, Ocupado, Mantenimiento), sin depender solo del color.

---

## B. Navegación por teclado

Se probó el recorrido completo con `Tab`, `Shift+Tab`, `Enter`, `Espacio` y flechas, sin usar ratón:

* El primer `Tab` cae en «Ir al contenido principal».
* El foco recorre la página en orden lógico (logo, menú, buscador, contenido, pie) con contorno verde visible (`:focus-visible` de 3 px).
* Los turnos del calendario se marcan con `Espacio` y los formularios se envían con `Enter`.
* No hay trampas de foco ni `tabindex` positivos.

**Corrección:** se devolvió el foco visible a tres controles que tenían `outline: none`: el resumen de preguntas frecuentes y los dos selectores del buscador.

---

## C. Estructura para lectores de pantalla

* `lang="es"` y regiones semánticas con `aria-label` donde hacía falta.
* Un `h1` por página y encabezados en orden (se corrigió un salto de `h1` a `h3` en el catálogo).
* Todos los campos de formulario, búsqueda y filtros tienen su `label` asociado.
* Fotos con texto alternativo descriptivo e íconos decorativos con `alt=""`.
* Tablas con encabezados `th` y `caption` en los calendarios.
* Alertas del sistema con `role="status"` y texto oculto en el botón del menú móvil en lugar de `aria-label`.

---

## D. Lighthouse (Accessibility)

Resultados antes y después de las correcciones en Chrome/Edge:

| Vista | Antes | Después |
| :--- | :---: | :---: |
| `index.php` | 90 | 100 |
| `catalogo.php` | 88 | 100 |
| `normas.php` | 89 | 100 |
| `contacto.php` | 91 | 100 |
| `login.php` | 90 | 100 |

Fallos corregidos que detectó Lighthouse: `aria-label` sobre un `label` sin rol en el menú móvil, texto alternativo repetido en el logo, salto de encabezados en los filtros del catálogo, y los contrastes del pie de página y del botón de WhatsApp.

---

## Pendiente antes de exponer

* Correr la prueba con **Narrador de Windows** y monitor tapado en el equipo de la exposición sobre el flujo completo (catálogo, ficha, reserva de dos turnos, acceso y panel) para confirmar el anuncio de alertas.
