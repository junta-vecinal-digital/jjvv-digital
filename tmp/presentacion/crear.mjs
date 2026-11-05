import fs from 'node:fs/promises';
import path from 'node:path';
import { pathToFileURL } from 'node:url';
import { Presentation, PresentationFile } from 'file:///C:/Users/Usuario/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/@oai/artifact-tool/dist/artifact_tool.mjs';

const root = 'C:/Users/Usuario/Documents/GitHub/jjvv-digital';
const build = path.join(root, 'tmp/presentacion');
const output = path.join(root, 'output/presentacion');
const skill = 'C:/Users/Usuario/.codex/plugins/cache/openai-primary-runtime/presentations/26.1022.11436/skills/presentations';
const navy = '#00396C', blue = '#4778C7', yellow = '#FFB000', ink = '#20252A';
const p = Presentation.create({ slideSize: {width:960, height:540} });
const assets = {};
for (const n of ['portada-franja','logo','cabecera','pie']) {
  const b = await fs.readFile(path.join(build,n+'.png'));
  assets[n] = b.buffer.slice(b.byteOffset,b.byteOffset+b.byteLength);
}
function rect(s,x,y,w,h,fill) {
  return s.shapes.add({geometry:'rect',position:{left:x,top:y,width:w,height:h},fill,line:{fill:'none',width:0}});
}
function text(s,t,x,y,w,h,size=26,bold=false,color=ink) {
  const sh=s.shapes.add({geometry:'textbox',position:{left:x,top:y,width:w,height:h},fill:'none',line:{fill:'none',width:0}});
  sh.text=t;
  sh.text.style={fontSize:size,typeface:'Arial',bold,color,wrap:'square',autoFit:'none',insets:0,verticalAlignment:'top'};
  return sh;
}
function image(s,n,x,y,w,h) {s.images.add({blob:assets[n],contentType:'image/png',position:{left:x,top:y,width:w,height:h},fit:'contain',alt:'Elemento institucional de la presentación de referencia'});}
function slide(title,pages,note='') {
  const s=p.slides.add();s.background.fill='#FFFFFF';
  image(s,'cabecera',0,0,960,105);
  rect(s,70,20,655,73,navy);
  text(s,title.toUpperCase(),78,32,642,48,title.length>28?29:33,true,'#FFFFFF');
  image(s,'pie',0,470,960,70); rect(s,170,470,665,35,'#FFFFFF');
  text(s,String(p.slides.items.length).padStart(2,'0'),880,477,40,22,13,false,navy);
  s.speakerNotes.text=`Fuente: PT-Mejias-Suazo.pdf, ${pages}. Reglas de permisos contrastadas con REQUIREMENTS.md.\n${note}`;
  return s;
}
function lead(s,t){text(s,t,70,130,820,72,30,true,navy);}
function block(s,title,body,x,y,w=390) {
  rect(s,x,y,w,43,blue);text(s,title,x+14,y+8,w-28,31,24,true,'#FFFFFF');
  text(s,body,x+3,y+60,w-6,190,25);
}
function rows(s,items,y=224,size=27,gap=61) {
  items.forEach((t,i)=>{rect(s,73,y+i*gap+9,5,23,yellow);text(s,t,96,y+i*gap,782,gap-8,size);});
}
function table(s,values,x,y,w,h,widths,size=22) {
  const t=s.tables.add({rows:values.length,columns:values[0].length,left:x,top:y,width:w,height:h,values,columnWidths:widths});
  for(let r=0;r<values.length;r++)for(let c=0;c<values[0].length;c++){
    const cell=t.getCell(r,c);cell.fill=r===0?'#FBE3D1':r%2?'#E9EDF5':'#F3F5F9';
    cell.text.style={typeface:'Arial',fontSize:size,bold:r===0,color:ink,insets:10,verticalAlignment:'middle'};
  }
  t.borders.assign({fill:'#FFFFFF',width:1,style:'solid'});
  return t;
}

// 01. Portada institucional, con texto editable.
{
 const s=p.slides.add();s.background.fill=navy;
 image(s,'portada-franja',0,0,315,540);image(s,'logo',620,25,305,97.5);
 text(s,'PROYECTO DE\nMODERNIZACIÓN\nPARA JUNTA DE\nVECINOS',375,205,545,160,34,true,'#FFFFFF');
 rect(s,377,377,224,12,yellow);
 text(s,'Junta Vecinal Digital - Presentación final',378,405,515,30,20,false,'#FFFFFF');
 text(s,'Felipe Mejías G. y Felipe Suazo R.\nDocente guía: José Parra M.\n23-10-2026',378,451,540,71,18,false,'#FFFFFF');
 s.speakerNotes.text='Fuente: PT-Mejias-Suazo.pdf, portada y resumen. Presentar el proyecto como un MVP académico terminado en entorno local.';
}
{
 const s=slide('Agenda','índice y resumen');
 rows(s,['Contexto, problema y objetivos','Alternativas y diseño de la solución','Implementación y demostración en vivo','Resultados, aprendizajes y continuidad'],155,28,70);
}
{
 const s=slide('Contexto y origen','pp. 6–8','Explicar que la entrevista con los dirigentes permitió identificar los procesos. Los registros digitales complementan los trámites presenciales.');
 lead(s,'Una plataforma para la gestión de la junta');
 block(s,'La organización','La junta representa a los vecinos y apoya el desarrollo de su comunidad.',70,225);
 block(s,'La necesidad','La entrevista con la directiva identificó registros dispersos y trámites que requieren seguimiento.',500,225);
}
{
 const s=slide('Problema actual','pp. 7–9');
 text(s,'La información depende de carpetas y archivos separados.',70,133,820,62,28,true,navy);
 table(s,[['Situación','Consecuencia'],['Fichas y planillas','Datos incompletos o desactualizados'],['Documentos manuales','Demoras y riesgo de pérdida'],['Finanzas en archivos separados','Dificultad para seguir los movimientos'],['Canales informales','Información difícil de consultar']],70,214,820,235,[345,475],21);
}
{
 const s=slide('Objetivos del proyecto','pp. 9–10');
 text(s,'Modernizar los procesos administrativos y centralizar la información de la junta de vecinos.',70,134,820,95,32,true,navy);
 rows(s,['Organizar socios, documentos y operaciones.','Facilitar los trámites y la consulta de estados.','Mantener responsables e historial de cambios.'],265,26,62);
}
{
 const s=slide('Alcance del MVP','pp. 10–11 y 63');
 block(s,'Procesos incluidos','Socios y certificados\nAgrupaciones y reservas\nFinanzas e insumos\nActas, proyectos y reportes',70,155);
 block(s,'Límites de la entrega','Validación en entorno local\nSin aplicación móvil nativa\nSin pasarela de pago\nSin votación electrónica',500,155);
 text(s,'Los trámites digitales conservan los pasos presenciales acordados.',73,422,810,46,22,false,navy);
}
{
 const s=slide('Alternativas estudiadas','pp. 11–15','La comparación corresponde al estudio del informe. Los aspectos no publicados por proveedores se mantienen pendientes de confirmación.');
 table(s,[['Mi Junta Vecinal','JuntAPP','Propuesta del equipo'],['Socios, cuotas y certificados','Padrón, tesorería y comunicaciones','Flujos definidos para esta junta'],['Servicio de un proveedor','Servicio de un proveedor','Acceso al código y adaptación'],['Ajuste específico por confirmar','Ajuste específico por confirmar','Mantención y soporte a cargo del equipo']],65,160,830,264,[277,276,277],22);
}
{
 const s=slide('Comparación y elección','pp. 14–16');
 lead(s,'La elección responde al ajuste a los procesos');
 block(s,'Criterios del informe','Idoneidad funcional y usabilidad\nCompatibilidad y seguridad\nMantenibilidad y portabilidad',70,228);
 block(s,'Razón de la propuesta','Integrar firma presencial, certificados, reservas, préstamos y garantías con las reglas de la organización.',500,228);
}
{
 const s=slide('Viabilidad del proyecto','pp. 16–17','La estimación considera 100 horas de desarrollo en total para dos desarrolladores. No equivale a gasto efectivamente realizado. Hosting y dominio son una referencia futura.');
 text(s,'Dos desarrolladores y herramientas de código abierto.',70,132,820,62,28,true,navy);
 table(s,[['Recurso','Estimación'],['Desarrollo: 100 horas a 2 UF','200 UF'],['Herramientas y SQLite local','0 UF'],['Hosting y dominio anual, referencia futura','~3 UF'],['Total de referencia','~203 UF']],70,213,820,228,[640,180],22);
}
{
 const s=slide('Metodología y planificación','pp. 21–23 y 47–49');
 lead(s,'Cuatro sprints de una semana');
 rows(s,['Sprint 1: cuentas, socios y certificados.','Sprint 2: agrupaciones, sede y finanzas.','Sprint 3: actas, proyectos, insumos y reportes.','Sprint 4: integración, correcciones y cierre.'],218,25,53);
 text(s,'Priorización MoSCoW. Calendar para entregas y Git/GitHub para versiones.',73,447,815,28,19,false,navy);
}
{
 const s=slide('Usuarios y permisos','p. 41; REQUIREMENTS.md','El administrador no tiene acceso general a fichas ni finanzas. Ser representante no concede permisos. Los dirigentes requieren ficha activa para trámites personales.');
 table(s,[['Perfil','Responsabilidad principal'],['Administrador','Cuentas, roles, parámetros y catálogos'],['Presidente','Gestión vecinal, finanzas, proyectos y auditoría'],['Secretario','Socios, certificados, reservas, insumos y actas'],['Tesorero','Finanzas, reportes financieros y consulta de actas'],['Vecino','Inscripción y trámites según su ficha activa']],70,143,820,285,[230,590],21);
 text(s,'Cuenta, ficha de socio y cargo representan condiciones distintas.',73,443,815,38,21,true,navy);
}
{
 const s=slide('Arquitectura y tecnologías','pp. 42–43 y 68–69');
 lead(s,'Una aplicación web organizada por capas');
 table(s,[['Capa','Implementación'],['Presentación','Blade, HTML, Tailwind CSS y Alpine.js'],['Procesamiento','Laravel: rutas, permisos y controladores'],['Persistencia','Modelos Eloquent y SQLite en entorno local'],['Documentos','Archivos privados y generación de PDF/XLSX']],70,221,820,230,[250,570],23);
}
{
 const s=slide('Modelo de datos','pp. 44–47 y 70–71','Resumir los vínculos del modelo. Los registros pueden conservarse cuando se elimina una cuenta. Las garantías permanecen separadas del ingreso hasta la retención por daños.');
 lead(s,'Los módulos comparten datos y conservan historia');
 table(s,[['Grupo de entidades','Relación principal'],['Usuarios, socios y citas','Cuenta y ficha con vínculo opcional'],['Certificados','Solicitante, folio y otorgante histórico'],['Agrupaciones y reservas','Representantes, horarios y reservas'],['Insumos y préstamos','Solicitudes, líneas y existencias'],['Finanzas y garantías','Movimientos de cada operación']],70,205,820,246,[340,480],20);
}
{
 const s=slide('Sprint 1: base del sistema','pp. 51–53');
 lead(s,'Inscripción, socios y certificados');
 block(s,'Entregables','Cuentas y permisos\nInscripción y revisión\nCitas y activación presencial\nCertificados y validación pública',70,225);
 block(s,'Resultado','El sistema relaciona la ficha con sus trámites y conserva folio, fechas e identidad del otorgante al emitir.',500,225);
}
{
 const s=slide('Sprint 2: sede y finanzas','pp. 54–55');
 lead(s,'Reservas y movimientos financieros relacionados');
 block(s,'Entregables','Agrupaciones y representantes\nHorarios y reservas de sede\nIngresos, egresos y devoluciones\nRecepción y resolución de garantías',70,225);
 block(s,'Regla central','La confirmación de una reserva se separa del registro financiero. La garantía recibida se mantiene fuera del saldo de ingresos.',500,225);
}
{
 const s=slide('Sprint 3: insumos y reportes','pp. 56–57');
 lead(s,'Préstamos integrados con inventario y finanzas');
 block(s,'Entregables','Solicitudes de varios insumos\nAprobación, entrega y devolución\nDaños y existencias disponibles\nActas, proyectos y reportes',70,225);
 block(s,'Regla central','La aprobación reserva existencias. La entrega evita un segundo descuento y la devolución conserva los daños registrados.',500,225);
}
{
 const s=slide('Sprint 4: cierre local','pp. 58–59','Las comprobaciones descritas pertenecen al informe. No se han ejecutado pruebas del proyecto para preparar esta presentación.');
 lead(s,'Integración, correcciones y revisión de interfaz');
 rows(s,['Revisión de permisos y recorridos completos.','Ajustes de aportes de $0 y documentos privados.','Conservación de responsables y datos históricos.','Navegación, formularios y revisión de regresión.'],228,25,55);
}
{
 const s=slide('Demostración en vivo','capítulo IV','Cambiar a la aplicación local. Recorrido sugerido: inscripción y certificado; ocupación y reserva de sede; solicitud de varios insumos; revisión de aporte y garantía. Elegir los pasos según el tiempo disponible. Volver a la presentación para resultados y conclusiones.');
 text(s,'JUNTA VECINAL DIGITAL',70,150,820,65,39,true,navy);
 rect(s,73,228,205,8,yellow);
 text(s,'Del trámite del vecino a la gestión de la directiva',73,265,800,75,32);
 text(s,'Socios y certificados\nReservas e insumos\nFinanzas y trazabilidad',73,365,800,110,27,false,navy);
}
{
 const s=slide('Resultados y validación','p. 60','Distinguir resultados funcionales documentados de impacto real. No atribuir porcentajes de satisfacción ni reducción de tiempos.');
 lead(s,'El informe documenta un MVP funcional en local');
 block(s,'Resultados obtenidos','Centralización de registros\nTrámites con estados y antecedentes\nRelación entre operaciones y finanzas\nAccesos diferenciados por cargo',70,225);
 block(s,'Validación documentada','Comprobaciones por módulos, recorridos de integración y revisión manual de permisos, saldo, existencias e históricos.',500,225);
}
{
 const s=slide('Lecciones aprendidas','pp. 62–63');
 lead(s,'Una regla puede afectar varios módulos');
 rows(s,['Separar cuenta, ficha de socio y cargo.','Revisar solicitudes, garantías y finanzas en conjunto.','Conservar las condiciones de operaciones anteriores.','Comprobar los recorridos después de cambiar la interfaz.'],224,25,56);
}
{
 const s=slide('Limitaciones y continuidad','pp. 63–64');
 block(s,'Pendiente de evaluar','Operación en producción\nConcurrencia y carga real\nDisponibilidad del servicio\nAdopción por vecinos y dirigentes',70,157);
 block(s,'Siguientes pasos','Preparar HTTPS y alojamiento\nConfigurar respaldos y recuperación\nComprobar tareas programadas\nRealizar un piloto acompañado',500,157);
 text(s,'El piloto permitirá priorizar las mejoras para el uso habitual.',73,427,815,48,23,true,navy);
}
{
 const s=slide('Conclusión','pp. 62–64');
 text(s,'Junta Vecinal Digital reúne los principales procesos administrativos en una base funcional y documentada.',70,151,820,139,36,true,navy);
 rect(s,73,319,205,8,yellow);
 text(s,'El siguiente paso es preparar su operación y acompañar su uso en la junta de vecinos.',73,358,800,81,28);
 text(s,'Preguntas',73,432,400,36,24,true,navy);
}

await fs.writeFile(path.join(build,'contenido.json'),JSON.stringify(p.toProto()));
await (await PresentationFile.exportPptx(p)).save(path.join(build,'borrador.pptx'));
console.log('PPTX draft exported',p.slides.items.length);
for(let i=0;i<p.slides.items.length;i++){
 const blob=await p.export({slide:p.slides.items[i],format:'png',scale:2});
 await fs.writeFile(path.join(build,`slide-${String(i+1).padStart(2,'0')}.png`),new Uint8Array(await blob.arrayBuffer()));
 console.log('Rendered',i+1);
}
/* PDF se genera desde las páginas renderizadas para conservar el diseño. */

const {finalizePresentation}=await import(pathToFileURL(path.join(skill,'container_tools/artifact_tool_utils.mjs')).href);
const result=await finalizePresentation({
 workspaceDir:root,candidatePath:path.join(build,'borrador.pptx'),finalPath:path.join(output,'Junta-Vecinal-Digital-Final.pptx'),
 pythonExecutable:'C:/Users/Usuario/.cache/codex-runtimes/codex-primary-runtime/dependencies/python/python.exe',
 integrityValidatorPath:path.join(skill,'container_tools/inspect_presentation_package_integrity.py'),
 layoutValidatorPath:path.join(skill,'container_tools/inspect_presentation_layout_geometry.py'),
 layoutArgs:['--expected-slide-size-emu','9144000,5143500','--validate-heading-fit',...[4,7,9,11,12,13].flatMap(n=>['--require-native-table-slide',String(n)])],
 explicitTotalSlideCount:22,requiredNativeTableOwnerSlides:[4,7,9,11,12,13],
 fontPolicy:{basis:'design',families:['Arial']},verifyArtifactToolImport:true,
 receiptPath:path.join(build,'validacion-final.json')
});
console.log(JSON.stringify(result));





