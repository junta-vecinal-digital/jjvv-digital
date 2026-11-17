# Datos para la presentación académica

La carga local se ejecutó con `php artisan db:seed --class=DemoSeeder`.
No elimina tablas ni modifica contraseñas o roles existentes. Solo funciona con
`APP_ENV=local`. Si encuentra `ana.munoz@example.test`, omite toda la carga para
conservar los cambios manuales. No usar `migrate:fresh` para repetirla.

Las personas, RUT, domicilios, operaciones y postulaciones son ficticios.
Los nombres no llevan prefijos de demostración. Los respaldos privados PDF
indican expresamente que no acreditan identidad, residencia, pagos ni acuerdos.
Valdivia y Los Ríos son únicamente el contexto elegido para los proyectos.

## Cuentas

Se conservan las cinco cuentas predeterminadas y sus contraseñas actuales.
Presidente, secretario y tesorero tienen fichas activas vinculadas; administrador
no tiene ficha y `vecino@jjvv.cl` queda sin ficha para recorrer la inscripción.

Las cuentas nuevas usan la contraseña local `Vecinos2026!`:

| Correo | Nombre | Estado de ficha |
| --- | --- | --- |
| ana.munoz@example.test | Ana Muñoz | Activa, representante de agrupación |
| carlos.riquelme@example.test | Carlos Riquelme | Activa |
| lucia.soto@example.test | Lucía Soto | Pendiente de revisión |
| pedro.alarcon@example.test | Pedro Alarcón | Pendiente de firma |
| marta.fuentes@example.test | Marta Fuentes | Rechazada con motivo |
| jose.cardenas@example.test | José Cárdenas | Inactiva con motivo y fecha |

Elena Vargas tiene ficha activa sin cuenta para atención en ventanilla.

## Contenido y recorridos manuales

- 10 fichas: todos los estados de socios y los tres dirigentes activos.
- 3 agrupaciones: representante socio, representante externo y sin representante.
- 11 certificados: los cuatro estados; residencia vigente, vencida, descargada,
  retirada, plazo de descarga agotado, ventanilla en efectivo; socio autónomo y
  solo impresión. Residencia cuesta $1.000 y socio es gratuito.
- 11 reservas: todos los estados, aprobación pendiente, comprobante pendiente,
  comprobante por verificar y operaciones confirmadas. Incluye actividad privada,
  de agrupación y de la junta, siempre $40.000 más $40.000 de garantía.
- 10 insumos en las cuatro categorías del catálogo. Sillas y mesas muestran
  existencias reservadas, prestadas y fuera de servicio por daños.
- 12 solicitudes de insumos, con dos líneas cada una: todos los estados, sin
  comprobante, por validar, aprobada pagada, aporte y garantía $0, solo garantía,
  entregada, atrasada y devoluciones en buen estado, con desgaste y con daños.
- 35 ingresos, 4 egresos, 15 garantías y 2 devoluciones de aportes: movimientos
  vigentes y anulados, cuotas ordinarias y extraordinarias, efectivo y transferencia,
  reingreso de arriendo sin duplicar garantía, garantías recibidas, por devolver,
  devueltas y retenidas parcial o totalmente. No hay ingresos de $0.
- 4 actas: dos de asamblea y dos de directiva, con y sin adjunto.
- 3 proyectos: uno postulado, uno adjudicado y uno rechazado.
- 3 noticias y 4 tramos de atención: martes 10–12 y 16–18, jueves 16–19,
  sábado 10–12. No se crean citas ni horarios fijos de agrupaciones.

Las fechas operativas se calculan al cargar los datos; los pendientes pueden
vencer y los préstamos entregados pueden atrasarse con el paso de los días.
Las postulaciones referencian convocatorias históricas de 2025.

No se ejecutaron pruebas automatizadas. Para la revisión manual, entrar con cada
rol, desplegar fichas y operaciones, revisar los respaldos y comparar los permisos
de consulta de actas, finanzas, auditoría y reportes. Ana permite recorrer trámites
personales y representación; Carlos, trámites sin representación. Los dirigentes
pueden usar sus trámites personales gracias a sus fichas activas.

## Investigación de los proyectos

Los títulos solicitados se conservaron. Los montos, fechas de postulación y
resultados de esta junta son inventados para cubrir estados; no representan una
adjudicación real ni una convocatoria abierta.

1. **Fondo de subvención municipal para la reparación de la sede**: referencia
   Municipalidad de Valdivia, FONDEVE 2025. La publicación municipal incluye
   reparación y mejoramiento de sedes, con tope de $4.000.000 por iniciativa.
   La carga usa $3.500.000 y estado adjudicado, ambos ficticios.
   Fuente: https://munivaldivia.cl/2025/04/07/municipio-de-valdivia-lanzo-seis-fondos-concursables-de-la-direccion-de-desarrollo-comunitario/
2. **Fondo Gobierno Regional: televigilancia**: referencia Gobierno Regional de
   Los Ríos, Fondo Vida en Comunidad, Seguridad Ciudadana 2025. La Resolución
   Exenta 688/2025 documenta su evaluación e iniciativas de sistemas de vigilancia
   y televigilancia. No se atribuye un tope de financiamiento sin bases verificadas.
   La carga usa $5.000.000 y estado postulado como escenario ficticio.
   Fuente: https://www.goredelosrios.cl/dideso/wp-content/plugins/download-attachments/includes/download.php?id=544
3. **Talleres de actividad física para personas mayores**: referencia FONDAM 2025
   de Valdivia, publicado por el municipio con tope de $1.000.000. La carga usa
   $900.000 y estado rechazado como escenario ficticio. Fuente municipal del punto 1.
