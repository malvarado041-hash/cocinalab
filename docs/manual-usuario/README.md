# Manual de usuario de CocinaLab

Edición de noviembre de 2026, basada en la rama tercera y sus flujos por rol.

- [Manual para consultar o imprimir en PDF](Manual_de_usuario_CocinaLab.pdf)
- [Manual editable en Word](Manual_de_usuario_CocinaLab.docx)

El manual tiene 47 páginas, un índice con enlaces internos, responsabilidades por rol, procedimientos ilustrados, recorrido completo del servicio, solución de incidencias y estados de los registros.

## Organización

| Capítulo | Páginas |
| --- | --- |
| Acceso y funciones comunes | 4 a 7 |
| Mesero | 8 a 12 |
| Cocinero | 13 a 16 |
| Capitán | 17 a 20 |
| Cajero | 21 a 24 |
| Almacén | 25 a 29 |
| Administrador | 30 a 39 |
| Sistemas | 40 a 43 |
| Catálogo de recetas | 44 |
| Recorrido de mesa a ticket | 45 |
| Incidencias frecuentes | 46 |
| Estados y comprobaciones de turno | 47 |

## Fuentes editables

contenido.json contiene los procedimientos. generar_manual.py genera el DOCX con python-docx. La carpeta capturas conserva las imágenes reales obtenidas del navegador; mapa_paginas.json relaciona los procedimientos, páginas y capturas.

Las capturas se tomaron con las cuentas DEMO de cada rol. No se generaron pantallas simuladas ni se modificaron ventas o inventario para obtenerlas. Los registros preexistentes pueden aparecer junto a los ejemplos DEMO.

El formulario compartido de cobro se muestra con una cuenta administradora que ya tenía caja abierta; el texto lo identifica expresamente. La caja del cajero se conserva cerrada como quedó después del recorrido de prueba.

## Validación de esta edición

El DOCX se convirtió a PDF con el LibreOffice incluido en las herramientas de documentos, usando bibliotecas de compatibilidad aisladas en /tmp para no alterar el sistema. Se revisaron visualmente las 47 páginas renderizadas. El control de accesibilidad no detectó incidencias y se comprobó que los procedimientos y el índice coinciden con las páginas del PDF.

Para otra edición, actualizar el contenido y las capturas, ejecutar generar_manual.py con Python y python-docx y volver a renderizar y revisar todas las páginas antes de distribuir el documento.
