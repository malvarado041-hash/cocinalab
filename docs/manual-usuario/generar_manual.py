"""Genera el manual editable a partir del contenido y capturas verificadas.
Ejecutar con Python y python-docx del entorno de documentos de Codex.
"""
from pathlib import Path
import json
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

BASE = Path(__file__).resolve().parent
DATA = json.loads((BASE / 'contenido.json').read_text())
doc = Document()
sec = doc.sections[0]
sec.page_width, sec.page_height = Inches(8.2677), Inches(11.6929)
sec.top_margin, sec.bottom_margin = Inches(.60), Inches(.60)
sec.left_margin, sec.right_margin = Inches(.68), Inches(.68)
sec.footer_distance = Inches(.24)
for name in ['Normal','Title','Subtitle','Heading 1','Heading 2','Caption','List Number']:
    st = doc.styles[name]
    st.font.name = 'DejaVu Sans'
    st.font.color.rgb = RGBColor.from_string('172333')
    st.paragraph_format.space_after = Pt(5)
    st.paragraph_format.line_spacing = 1.06
normal = doc.styles['Normal']
normal.font.size = Pt(10.5)
normal.paragraph_format.widow_control = True
for name,size in [('Title',32),('Subtitle',16),('Heading 1',13),('Heading 2',19),('Caption',8.5)]:
    doc.styles[name].font.size = Pt(size)
doc.styles['Title'].font.color.rgb = RGBColor(0,0,0)
doc.styles['Heading 1'].font.color.rgb = RGBColor.from_string('9A460D')
doc.styles['Heading 2'].paragraph_format.space_before = Pt(0)
doc.styles['Heading 1'].paragraph_format.space_before = Pt(0)
doc.styles['Caption'].font.color.rgb = RGBColor.from_string('465466')
doc.styles['Caption'].font.italic = False
footer = sec.footer.paragraphs[0]
footer.alignment = WD_ALIGN_PARAGRAPH.RIGHT
r=footer.add_run('CocinaLab  |  Manual de usuario  |  ');r.font.size=Pt(8)
fld=OxmlElement('w:fldSimple');fld.set(qn('w:instr'),'PAGE');footer._p.append(fld)
props=doc.core_properties
props.title='Manual de usuario de CocinaLab'
props.subject='Operación por roles con capturas del sistema'
props.author='CocinaLab'
props.keywords='manual, restaurante, roles, operación, CocinaLab'

def bookmark(p,name,ident):
    a=OxmlElement('w:bookmarkStart');a.set(qn('w:id'),str(ident));a.set(qn('w:name'),name)
    z=OxmlElement('w:bookmarkEnd');z.set(qn('w:id'),str(ident));p._p.insert(0,a);p._p.append(z)

def link(p,text,anchor):
    h=OxmlElement('w:hyperlink');h.set(qn('w:anchor'),anchor)
    r=OxmlElement('w:r');pr=OxmlElement('w:rPr');c=OxmlElement('w:color');c.set(qn('w:val'),'9A460D');pr.append(c);r.append(pr)
    t=OxmlElement('w:t');t.text=text;r.append(t);h.append(r);p._p.append(h)

def paragraph(text='',style=None,bold=False):
    p=doc.add_paragraph(style=style);r=p.add_run(text);r.bold=bold;return p

def title(chapter,text,number):
    doc.add_page_break()
    p=doc.add_paragraph(chapter,style='Heading 1');bookmark(p,'page_'+str(number),number)
    doc.add_paragraph(text,style='Heading 2')

def table(headers,rows,widths=None):
    t=doc.add_table(rows=1,cols=len(headers));t.style='Light Shading Accent 1'
    for c,v in zip(t.rows[0].cells,headers): c.text=v
    trPr=t.rows[0]._tr.get_or_add_trPr();repeat=OxmlElement('w:tblHeader');trPr.append(repeat)
    for row in rows:
        cells=t.add_row().cells
        for c,v in zip(cells,row): c.text=str(v)
    for i,row in enumerate(t.rows):
        for cell in row.cells:
            for p in cell.paragraphs:
                p.paragraph_format.space_after=Pt(5);p.paragraph_format.space_before=Pt(3)
                for r in p.runs:r.font.size=Pt(9.5);r.bold=(i==0)
        pr=row._tr.get_or_add_trPr();cant=OxmlElement('w:cantSplit');pr.append(cant)
    return t

paragraph('CocinaLab', 'Subtitle')
paragraph('Manual de usuario', 'Title')
paragraph('Operación del restaurante por roles', 'Subtitle')
paragraph('Edición de noviembre de 2026')
paragraph('Este manual explica cómo utilizar CocinaLab para atender el salón, preparar pedidos, administrar inventario, cobrar y supervisar la operación. Cada capítulo identifica las tareas que corresponden a un rol y cómo se coordinan con las demás áreas.')
paragraph('Lee primero Uso común y después el capítulo de tu puesto. El recorrido completo y las soluciones a incidencias se encuentran al final.')
p=doc.add_paragraph();p.alignment=WD_ALIGN_PARAGRAPH.CENTER
p.add_run().add_picture(str(BASE/'capturas/administrador-inicio.jpg'),width=Inches(4.7))
paragraph('Capturas reales del sistema local con cuentas y ejemplos de demostración. Las etiquetas DEMO y sus importes sirven para practicar.', 'Caption')

# Índice estático con enlaces internos y páginas verificables en la versión PDF.
title('Guía de lectura','Contenido por rol',2)
paragraph('Los nombres de botones aparecen como en la aplicación. Las instrucciones se refieren a la versión de la rama tercera; los datos visibles en las capturas pueden cambiar con la operación.')
groups=[]
for i,page in enumerate(DATA,4):
    if not groups or groups[-1][0]!=page['rol']:groups.append([page['rol'],i,i])
    else:groups[-1][2]=i
for role,start,end in groups:
    p=doc.add_paragraph();link(p,role+'  ·  '+str(start)+(' a '+str(end) if end!=start else ''),'page_'+str(start))
    if role=='Uso común':p.add_run('  Acceso, navegación, cuenta y asistencia')
    elif role=='Mesero':p.add_run('  Mesas, comandas, reservas y entregas')
    elif role=='Cocinero':p.add_run('  Estaciones, fichas, producción y controles')
    elif role=='Capitán':p.add_run('  Salón, asignaciones, personal y mantenimiento')
    elif role=='Cajero':p.add_run('  Apertura, cobro, ticket y arqueo')
    elif role=='Almacén':p.add_run('  Productos, proveedores, compras y existencias')
    elif role=='Administrador':p.add_run('  Configuración, autorizaciones y resultados')
    elif role=='Sistemas':p.add_run('  Usuarios, auditoría, recuperación y respaldos')
flowpage=4+len(DATA)
for txt,pg in [('Recorrido completo del servicio',flowpage),('Soluciones a incidencias frecuentes',flowpage+1),('Estados y comprobaciones de turno',flowpage+2)]:
    p=doc.add_paragraph();link(p,txt+'  ·  '+str(pg),'page_'+str(pg))
paragraph('Cómo seguir un procedimiento', 'Heading 2')
paragraph('Abre el módulo indicado, identifica el formulario en la captura y realiza los pasos en orden. Revisa los mensajes y el estado final antes de continuar. Si una opción no está disponible para tu rol, solicita la intervención del responsable señalado.')
paragraph('Las capturas muestran la parte visible de la pantalla; desplázate para encontrar las secciones inferiores. No se modificaron ventas ni inventario para obtener estas imágenes.')

# Matriz de responsabilidades.
title('Guía de lectura','Responsabilidades y límites',3)
table(['Rol','Responsabilidad principal','Acciones reservadas a otro rol'],[
['Mesero','Atender sus cuentas, registrar y servir pedidos, reservas y limpieza','Autorizaciones financieras y cambios del plano'],
['Cocinero','Preparar por estación, consultar fichas y registrar producción','Editar recetas y precios; cobrar'],
['Capitán','Supervisar salón, asignar meseros, cancelar platillos, turnos y tareas','Descuentos, devoluciones y reparto de propinas'],
['Cajero','Abrir y cerrar su caja, cobrar, imprimir y registrar movimientos','Autorizar descuentos o revisar cierres generales'],
['Almacén','Productos, proveedores, solicitudes, recepción, traslados y conteos','Aprobar compras, conciliar ajustes y pagar proveedores'],
['Administrador','Supervisión comercial y autorizaciones de todas las áreas','Restauraciones y eliminación definitiva de registros'],
['Sistemas','Gestión técnica, accesos, auditoría, bajas y respaldos','Caja, compras y resultados comerciales'],
])
paragraph('Todos los roles tienen Mi cuenta. Los roles operativos tienen Mi asistencia y Mis tareas. Administración dispone de las áreas comerciales; Sistemas utiliza un panel independiente.')
paragraph('Antes de un turno', 'Heading 2')
paragraph('Confirma el usuario y el rol en la cabecera, revisa el área asignada y registra la entrada. Cocina necesita recetas completas e inventario en la ubicación correcta; caja necesita fondo y una caja abierta para cobrar.')
paragraph('Entorno de las capturas', 'Heading 2')
paragraph('Las pantallas usan las cuentas DEMO de cada rol y datos ficticios. No se incluyen contraseñas. La dirección local funciona en el equipo que ejecuta la aplicación; en otros dispositivos utiliza la dirección de red entregada por Sistemas.')

figure=0
manifest=[]
for i,item in enumerate(DATA,4):
    title(item['rol'],item['title'],i)
    paragraph(item['intro'])
    if item['img']:
        figure+=1
        p=doc.add_paragraph();p.alignment=WD_ALIGN_PARAGRAPH.CENTER
        p.paragraph_format.space_after=Pt(2);p.paragraph_format.keep_with_next=True
        inline=p.add_run().add_picture(str(BASE/'capturas'/(item['img']+'.jpg')),width=Inches(5.25))
        inline._inline.docPr.set('descr','Captura real de CocinaLab. '+item['caption'])
        cp=paragraph('Figura '+str(figure)+'  '+item['caption'],'Caption');cp.alignment=WD_ALIGN_PARAGRAPH.CENTER
    for j,step in enumerate(item['steps'],1):
        p=doc.add_paragraph();p.paragraph_format.space_after=Pt(4)
        p.add_run(str(j)+'. ').bold=True;p.add_run(step)
    if item['note']:
        p=doc.add_paragraph();p.paragraph_format.space_before=Pt(3)
        p.add_run('Ten en cuenta  ').bold=True;p.add_run(item['note'])
    manifest.append({'pagina':i,'rol':item['rol'],'titulo':item['title'],'captura':item['img']})

title('Recorrido completo','De abrir la mesa a emitir el ticket',flowpage)
paragraph('Este recorrido enlaza a los responsables de cada área. Se puede practicar con datos de prueba sin confundir la operación de un rol con la de otro.')
table(['Paso y responsable','Acción','Comprobación'],[
['Preparación · Administrador y almacén','Completar recetas, precios, usuarios y stock por área','Sin pendientes que bloqueen venta o consumo'],
['Apertura · Mesero','Elegir mesa libre, personas, platillos y notas; abrir cuenta','Mesa ocupada y cuenta asignada al mesero'],
['Envío · Mesero','Revisar pedido y enviar platillos nuevos','Productos visibles en la estación correspondiente'],
['Preparación · Cocinero','Tomar y marcar Listo al terminar','Inventario descontado una vez y platillos listos'],
['Servicio · Mesero','Servir los platillos y completar el servicio','Cuenta servida disponible para caja'],
['Nueva ronda · Mesero y cocina','Agregar nuevos productos, enviar, preparar y servir','Total actualizado sin reenviar la ronda anterior'],
['Cobro · Cajero','Abrir caja, confirmar propina y pagos y registrar cobro','Ticket con total, pago y cambio correctos'],
['Limpieza · Mesero o capitán','Limpiar físicamente y confirmar disponibilidad','La mesa vuelve a ofrecer Abrir cuenta'],
['Cierre · Cajero y administrador','Contar efectivo, cerrar caja y revisar diferencias','Cierre conciliado y observaciones registradas'],
])
paragraph('Ejemplo del ticket DEMO', 'Heading 2')
paragraph('Dos pollos con arroz a $150, dos limonadas a $40, una ensalada a $90 y un flan a $60 suman $530. Con $53 de propina se aplican $583. Si se reciben $600 en efectivo, el cambio es $17. Con fondo inicial de $500 y sin otros movimientos, el efectivo esperado es $1,083.')
paragraph('Si se divide la cuenta, cada cuenta resultante se cobra por separado. La mesa sigue ocupada mientras exista alguna cuenta abierta vinculada a ella.')

title('Ayuda','Soluciones a incidencias frecuentes',flowpage+1)
table(['Situación','Qué hacer','Responsable'],[
['No puedo entrar','Revisar nombre de usuario y contraseña; solicitar recuperación si hace falta. Cuenta pendiente o inactiva requiere atención.','Usuario y administración'],
['No encuentro un botón','Revisar rol y estado de la cuenta. Desplazarse y consultar el módulo correcto.','Usuario'],
['Acceso no permitido o 403','Volver al menú y pedir al responsable autorizado que realice la acción.','Encargado del área'],
['Sesión vencida o página expirada','Volver a entrar; revisar si el registro ya existe antes de enviarlo de nuevo.','Usuario'],
['Mesa no disponible','Comprobar cuentas abiertas, reserva actual y limpieza. No abrir otra cuenta para forzar disponibilidad.','Mesero y capitán'],
['No se puede marcar Listo','Revisar existencias del área, lotes y caducidades, vínculos, cantidades y unidades de receta.','Cocina, almacén y administrador'],
['El cobro no coincide','Sumar cuenta y propina, revisar filas de pago y quitar la fila mixta si no se utiliza.','Cajero'],
['No aparece una cuenta en caja','Comprobar que esté servida y no cobrada.','Mesero y cajero'],
['Referencia duplicada','Buscar la operación anterior. Si ya se guardó, no repetirla con otra referencia.','Área que registra'],
['Stock cambió durante el conteo','Actualizar saldos, volver a contar y enviar otra solicitud.','Almacén y administrador'],
['Diferencia al cerrar caja','Verificar fondo, cambio, retiros, gastos, devoluciones y efectivo contado; registrar revisión.','Cajero y administrador'],
['No imprime el ticket','Revisar destino de impresión y conexión de la impresora; puede guardarse como PDF desde el navegador.','Cajero y Sistemas'],
])
paragraph('Para pedir soporte comunica módulo, número de cuenta u operación, mensaje exacto, hora aproximada y los pasos realizados. No envíes tu contraseña ni información de tarjetas.')

title('Consulta rápida','Estados y comprobaciones de turno',flowpage+2)
table(['Registro','Estados de uso habitual'],[
['Mesa','Libre, reservada, ocupada, pendiente de cobro y pendiente de limpieza'],
['Cuenta','Abierta → en cocina → lista → servida. Cerrada al cobrar; cancelada cuando corresponde'],
['Platillo','Pendiente → en preparación → listo → servido; cancelado si lo autoriza el encargado'],
['Compra','Solicitada → aprobada → parcial o recibida según las entregas'],
['Conteo enviado','Pendiente → aprobada. Se aplica una sola vez y exige stock teórico vigente'],
['Tarea','Pendiente → realizada → verificada'],
['Entrega para recoger','Confirmado → preparando → listo → entregado, con cuenta cobrada'],
['Entrega a domicilio','Confirmado → preparando → listo → en ruta → entregado, con cuenta cobrada'],
['Caja','Abierta para registrar cobros y movimientos; cerrada con arqueo y diferencia'],
])
paragraph('Al comenzar', 'Heading 2')
paragraph('Usar la cuenta propia, registrar entrada, revisar turno y tareas, verificar disponibilidad del área y comunicar faltantes. El cajero cuenta fondo; cocina confirma recetas e inventario; el capitán revisa reservas y asignaciones.')
paragraph('Al terminar', 'Heading 2')
paragraph('Revisar pedidos pendientes, completar las tareas realizadas, dejar las mesas atendidas, conciliar la caja o inventario que corresponda, informar incidencias, marcar salida y cerrar sesión.')
paragraph('Términos del sistema', 'Heading 2')
paragraph('Comanda: cuenta y pedido del cliente. Lote: grupo de inventario con código y posible caducidad. Merma: pérdida registrada de producto. Arqueo: recuento físico de efectivo. Teórico: saldo registrado antes de contar. Real: cantidad física contada. Referencia única: identificador que evita duplicar una operación.')

out=BASE/'Manual_de_usuario_CocinaLab.docx'
# Evitar bordes heredados de los estilos integrados bajo títulos.
for root in [doc.styles.element, doc.element.body]:
    for border in list(root.iter(qn('w:pBdr'))):
        border.getparent().remove(border)
for inline in doc.inline_shapes:
    if not inline._inline.docPr.get('descr'):
        inline._inline.docPr.set('descr', 'Captura real del panel de operación de CocinaLab')
doc.save(out)
(BASE/'mapa_paginas.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n')
print(str(out))
print('Páginas esperadas:',flowpage+2,'Figuras:',figure)
