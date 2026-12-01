# UNIVERSIDAD TECNOLÓGICA DE PANAMÁ
## FACULTAD DE INGENIERÍA DE SISTEMAS COMPUTACIONALES
### DEPARTAMENTO DE INGENIERÍA DE SOFTWARE

**Materia:** Ingeniería Web  
**Grupo:** 1SF133  
**Docente:** Dra. Elba Valderrama Bahamóndez  
**Período:** II Semestre de 2026  
**Tema:** Proyecto Final – Birrias de One: sistema web para reserva de canchas e instalaciones deportivas  

**Integrantes:**
* Gonzalez, Walter — 8-1027-2220
* Sanchez, Jose — 8-1038-670
* Rozette, Jose — 8-1025-306
* Meneses, Alexander — 8-1035-623

---

## Avance del proyecto

* **Repositorio:** [github.com/WalterJoel18/Sw-para-reserva-de-canchas-e-instalaciones-deportivas](https://github.com/WalterJoel18/Sw-para-reserva-de-canchas-e-instalaciones-deportivas)
* **Sitio publicado (Fase 3):** [walterjoel18.github.io/Sw-para-reserva-de-canchas-e-instalaciones-deportivas](https://walterjoel18.github.io/Sw-para-reserva-de-canchas-e-instalaciones-deportivas/)
* **Prototipo en Figma:** [Prototipo Sistema Reserva Canchas](https://www.figma.com/make/EEvgplJ9O26WOvQ37D1Pan/Prototipo-Sistema-Reserva-Canchas)

> **Documento consolidado:** el informe completo de las cuatro fases (contenido de los PDF de
> Fase 1 y Fase 2, informe de Fase 3, documentación de Fase 4 y todas las tablas de auditoría)
> está en [`Documentacion Proyecto Birrias de One - Fases 1 a 4.docx`](Documentacion%20Proyecto%20Birrias%20de%20One%20-%20Fases%201%20a%204.docx).
> Este README queda como resumen y guía de navegación del repositorio.

---

## 1. El proyecto en breve

| Elemento | Descripción |
| :--- | :--- |
| **Nombre** | Birrias de One — Sistema web para reserva de canchas e instalaciones deportivas |
| **Problema** | Los usuarios pierden tiempo buscando canchas disponibles por falta de información centralizada, y los administradores controlan reservas, horarios y cancelaciones de forma manual |
| **Propósito** | Digitalizar y centralizar la información y la reserva de las instalaciones deportivas del complejo |
| **Objetivo general** | Diseñar e implementar una página web centralizada que mejore la búsqueda y reserva de canchas, con información actualizada de cada instalación |
| **Alcance** | Aplicación web responsiva con catálogo de instalaciones, módulo público de consulta y disponibilidad, módulo de cliente para reservas con abono del 30 % y módulo administrativo para control de estados, reserva asistida y liquidación en sitio |
| **Instalaciones** | 15 canchas de 6 disciplinas (fútbol, básquetbol, tenis, pádel, voleibol y bádminton), de 06:00 a 22:00 |

## 2. Usuarios

| Usuario | Qué necesita | Qué puede hacer |
| :--- | :--- | :--- |
| **Visitante** | Conocer las instalaciones, tarifas y horarios antes de registrarse | Navegar el catálogo, filtrar canchas, consultar la disponibilidad semanal y ser dirigido al registro al intentar reservar |
| **Cliente** | Reservar rápido, sin llamadas ni trámites presenciales | Registrarse, iniciar sesión, apartar turnos, enviar el comprobante del abono, consultar su historial y cancelar con más de 2 horas de anticipación |
| **Administrador** | Evitar la sobreocupación y controlar la operación diaria | Validar abonos, cobrar en sitio, registrar reservas asistidas, pausar canchas, bloquear turnos por mantenimiento y gestionar usuarios y mensajes |

## 3. Las cuatro fases

| Fase | Qué se entregó | Dónde verlo |
| :--- | :--- | :--- |
| **Fase 1** | Definición del proyecto, identificación de usuarios, requisitos funcionales (RF-01 a RF-11) y no funcionales (RNF-01 a RNF-08), escenarios de uso, casos de uso CU-01 a CU-11, modelo de clases, modelo de navegación y matriz de trazabilidad | `Fase 1 Proyecto reserva canchas.pdf` |
| **Fase 2** | Arquitectura de información, taxonomía del catálogo, sitemap, modelo de navegación, seis flujos de tareas críticas, wireframes de las seis pantallas y prototipo interactivo en Figma | `Fase 2 Proyecto reserva canchas.pdf` |
| **Fase 3** | Implementación del front-end en HTML5 semántico y CSS3 modular, sin JavaScript, con las ocho vistas del sistema y accesibilidad WCAG 2.1 AA | `Codigo del proyecto Fase 3/` y sitio publicado |
| **Fase 4** | Back-end en PHP 8 y MySQL: base de datos, vistas dinámicas, sesiones, reglas de negocio, panel administrativo y pruebas | `Codigo del proyecto fase 4/` |

## 4. Fase 4 en resumen

* **Stack:** PHP 8 con PDO, MySQL/MariaDB, sesiones nativas y cero JavaScript. Se ejecuta en XAMPP o con el servidor integrado de PHP.
* **Base de datos:** seis tablas (`usuarios`, `canchas`, `reservas`, `reserva_bloques`, `bloqueos`, `mensajes`) con restricción única por cancha, fecha y hora para impedir la doble reserva.
* **Reglas de negocio:** abono del 30 %, vencimiento de la reserva a los 45 minutos, cancelación solo con más de 2 horas de anticipación, máximo 4 turnos por reserva y turnos de mantenimiento bloqueados.
* **Seguridad:** sentencias preparadas, contraseñas con `password_hash()`, token CSRF en cada formulario, escapado de salida y control de acceso por rol. En el registro se validan el correo único y una contraseña de más de 6 caracteres.
* **Errores:** pantallas propias en lugar de errores de PHP para formularios vencidos, fallos internos y base de datos sin conexión.
* **Panel administrativo:** métricas del día, edición y pausa de canchas, validación de abonos, cobro en sitio, reserva asistida en mostrador, usuarios, mensajes y mantenimiento.

Instrucciones de instalación, modelo de datos y reglas detalladas: [`Codigo del proyecto fase 4/README.md`](Codigo%20del%20proyecto%20fase%204/README.md).

### Cómo ejecutar

1. Copia `Codigo del proyecto fase 4` dentro de `C:\xampp\htdocs\` (por ejemplo como `birrias-fase4`).
2. Inicia **Apache** y **MySQL** en XAMPP.
3. Importa `sql/birrias_de_one.sql` desde phpMyAdmin (crea la base, las tablas y los datos de demostración).
4. Si tu usuario o contraseña de MySQL son distintos, ajústalos en `config/config.php`.
5. Abre `http://localhost/birrias-fase4/index.php`.

Las cuentas de prueba usan la contraseña `123`: `admin@birrias.com` (administrador), `cliente@birrias.com`, `jrozette@birrias.com` y `alex@birrias.com` (clientes). El código corporativo `UTP2026` crea una cuenta de administrador desde el registro.

## 5. Estructura del repositorio

```text
Sw-para-reserva-de-canchas-e-instalaciones-deportivas/
├── Documentacion Proyecto Birrias de One - Fases 1 a 4.docx   Informe consolidado
├── Fase 1 Proyecto reserva canchas.pdf                        Informe de Fase 1
├── Fase 2 Proyecto reserva canchas.pdf                        Informe de Fase 2
├── Auditoria/                                                 Auditoría, prompts y anexos
├── Wireframes/                                                Wireframes de las 6 vistas
├── Codigo del proyecto Fase 3/                                Front-end HTML5 + CSS3
├── Codigo del proyecto fase 4/                                Back-end PHP + MySQL
├── index.html                                                 Portada publicada en GitHub Pages
└── README.md
```

## 6. Documentación y pruebas

| Documento | Contenido |
| :--- | :--- |
| [`Documentacion Proyecto Birrias de One - Fases 1 a 4.docx`](Documentacion%20Proyecto%20Birrias%20de%20One%20-%20Fases%201%20a%204.docx) | Informe consolidado de las cuatro fases, con diagramas, wireframes y auditoría |
| [`Codigo del proyecto fase 4/README.md`](Codigo%20del%20proyecto%20fase%204/README.md) | Instalación, estructura, modelo de datos, reglas y verificación del sistema |
| [`Codigo del proyecto fase 4/PRUEBAS.md`](Codigo%20del%20proyecto%20fase%204/PRUEBAS.md) | Lista de pruebas manuales: funcionamiento, seguridad, consistencia y caídas del servidor |
| [`Auditoria/Auditoria.md`](Auditoria/Auditoria.md) | Tablas de auditoría y uso de IA de las cuatro fases |
| [`Auditoria/prompts.md`](Auditoria/prompts.md) | Registro de las consultas hechas a los asistentes de IA |
| [`Auditoria/Anexos.pdf`](Auditoria/Anexos.pdf) | Material de clase sobre planificación de aplicaciones web |

## 7. Uso de inteligencia artificial

Gemini se usó como apoyo puntual en cada fase: revisión de redacción y sintaxis de diagramas
en la Fase 1, estructuración de tablas y flujos en la Fase 2, corrección de componentes
nativos en la Fase 3 y, en la Fase 4, apoyo para la estructura inicial de la base de datos,
la organización de los archivos y la corrección de errores. El análisis, las reglas de
negocio y la revisión final son trabajo del equipo. El detalle por integrante está en
[`Auditoria/Auditoria.md`](Auditoria/Auditoria.md).

## 8. Estado de la entrega

| Entregable | Estado |
| :--- | :--- |
| Fase 1 — Definición y modelado | Terminada |
| Fase 2 — Arquitectura de información y diseño | Terminada |
| Fase 3 — Front-end HTML5 y CSS3 | Terminada |
| Fase 4 — Back-end PHP y MySQL | Terminada |
| Documento consolidado | Terminado |
| Revisión visual en navegador de escritorio | Hecha en Chrome; la de móvil queda pendiente del equipo, guiada por `PRUEBAS.md` |
