# Requisitos del sistema

## Perfiles y permisos

| Perfil | Definición |
| --- | --- |
| Vecino | Residente de la unidad vecinal; es un rol de usuario. |
| Socio | Vecino con ficha activa; no es un rol adicional. |
| Representante | Persona designada por un grupo. |
| Dirigente | Presidente, secretario o tesorero. |
| Administrador | Gestiona usuarios, roles, parámetros y catálogos; no es dirigente. |

| Rol | Acceso |
| --- | --- |
| Presidente | Gestión vecinal, finanzas, actas, proyectos y reportes. |
| Secretario | Socios, atención al público, certificados, grupos, calendario, reservas, inventario, solicitudes y préstamos de insumos, y actas. |
| Tesorero | Finanzas, actas y reportes financieros. |
| Administrador | Usuarios, roles, parámetros, catálogos y auditoría. Ve nombre, correo y rol; puede dar de baja fichas de dirigentes con motivo y fecha, sin acceso general a fichas, finanzas o actas de directiva. |
| Vecino y socio | Registro e inscripción; trámites personales y consultas según el estado de su ficha y los permisos específicos. |

Todos los usuarios con sesión iniciada pueden consultar proyectos. Los dirigentes necesitan ficha activa para sus trámites personales, conservando los permisos operativos del cargo durante su regularización. Cualquier vecino sin ficha ni cuenta puede solicitar sede o insumos en ventanilla con los antecedentes exigidos. «Presidente o secretario» significa que basta con uno de ellos.

## Requisitos funcionales de usuario (RFU)

### 1. Registro e inscripción de socios

- **RFU-01** El vecino puede registrarse en el sistema.
- **RFU-02** El vecino puede solicitar inscripción con RUT, declaración de al menos 6 meses de residencia, carnet, boleta de servicio básico y teléfono.
- **RFU-03** El vecino puede consultar el estado de su solicitud y el motivo de rechazo.
- **RFU-04** El vecino puede corregir y reenviar una solicitud reabierta.
- **RFU-05** El presidente o secretario puede revisar, aprobar o rechazar solicitudes con motivo.
- **RFU-06** El presidente o secretario puede reabrir solicitudes rechazadas.
- **RFU-07** El vecino con inscripción aprobada y pendiente de firma puede reservar una hora disponible para firmar presencialmente el libro. No se agendan citas en ventanilla.
- **RFU-08** El vecino consulta su cita y los horarios generales de atención. Puede acudir sin cita, sujeto a disponibilidad. Reservar una hora no activa la ficha. Sin cupos, se indica contactar a directiva@contactojjvv.cl.
- **RFU-09** El vecino puede cambiar o cancelar su cita antes de su inicio. Presidente o secretario puede cancelarla con motivo visible para el vecino y registrar inasistencia al terminar el horario. Las cancelaciones, cambios de hora, firmas e inasistencias conservan historial.
- **RFU-10** Presidente o secretario publica cupos por fecha, hora inicial, hora final y duración por cita, con 15 minutos por defecto; consulta la agenda diaria y retira cupos libres. Los cupos reservados requieren cancelación explícita con motivo, sin eliminación silenciosa.
- **RFU-11** El presidente o secretario puede activar al socio tras la firma, registrando su fecha de ingreso.
- **RFU-12** El presidente o secretario puede inscribir en ventanilla con estado por firmar o activo; este último exige fecha de ingreso.
- **RFU-13** El presidente o secretario puede consultar el carnet y la boleta adjuntos.
- **RFU-14** El presidente o secretario puede buscar socios y editar sus datos.
- **RFU-15** El presidente o secretario puede dar de baja con motivo y fecha y reactivar a socios no dirigentes. Solo el administrador puede dar de baja la ficha de un dirigente, conservando sus permisos de cargo.
- **RFU-16** El presidente o secretario puede crear la cuenta de un socio de ventanilla con correo y contraseña.

### 2. Certificados

- **RFU-17** El socio activo puede solicitar residencia en línea con destinatario, monto fijo de $1.000 y comprobante de transferencia; el monto no es editable.
- **RFU-18** El socio puede descargar su certificado de residencia durante 5 días desde la emisión; después desaparece el enlace.
- **RFU-19** El socio puede retirar en sede el certificado no descargado a tiempo. Si ya lo descargó, requiere otra solicitud de residencia con monto fijo de $1.000.
- **RFU-20** [Eliminado; emisión de certificado de socio en RFU-65].
- **RFU-21** El no socio puede solicitar residencia en sede acreditando 6 meses de residencia, con monto fijo de $1.000 pagado en efectivo o transferencia y opción de adjuntar comprobante.
- **RFU-22** El presidente o secretario puede verificar carnet, boleta y residencia del no socio, dejando constancia.
- **RFU-23** El presidente o secretario puede emitir residencia tras revisar antecedentes y verificar la recepción del monto correspondiente.
- **RFU-24** El presidente o secretario puede rechazar solicitudes con motivo.
- **RFU-25** El presidente o secretario puede anular certificados con motivo.
- **RFU-26** El presidente o secretario puede registrar el retiro en sede; el sistema asigna automáticamente la fecha actual.
- **RFU-27** El presidente o secretario puede consultar si el socio descargó el certificado.
- **RFU-28** Cualquier persona puede validar certificados por código, sin cuenta.
- **RFU-65** El socio activo puede emitir su certificado de socio autónomamente; presidente o secretario puede emitirlo en ventanilla solo para impresión.

### 3. Grupos y organizaciones

- **RFU-29** El presidente o secretario puede crear y editar agrupaciones y sus representantes y contactos. Los horarios fijos de sede no forman parte del módulo.
- **RFU-30** El presidente o secretario puede registrar y editar representantes con autocompletado desde socios o dirigentes, o datos manuales, sin exigir ficha ni cuenta.

### 4. Calendario y reservas de sede

- **RFU-31** El socio puede consultar horarios libres u ocupados.
- **RFU-32** El presidente o secretario puede consultar el detalle de reservas.
- **RFU-33** El presidente o secretario gestiona reservas de sede para particulares, agrupaciones y actividades de la junta. Toda reserva nueva cuesta $40.000 de arriendo más $40.000 de garantía. El calendario conserva la consulta de ocupación.
- **RFU-34** [Eliminado; no se crean ni editan horarios fijos de agrupaciones ni se generan reservas mensuales desde pautas. Se conservan las reservas ya generadas.]
- **RFU-35** El socio activo solicita sede en línea con tarifa fija y adjunta el comprobante de $80.000 después de que presidente o secretario apruebe la solicitud.
- **RFU-36** El presidente o secretario verifica el pago de arriendo y garantía y confirma la reserva; el sistema registra automáticamente $40.000 de ingreso y $40.000 de garantía separada. No hay aprobación contable posterior.
- **RFU-37** El presidente o secretario puede cancelar reservas y solicitudes pendientes.
- **RFU-38** El presidente o secretario puede imprimir horarios semanales o mensuales.
- **RFU-39** Solo el administrador configura horarios y bloques de sede, vigencia y descarga de certificados, plazos y catálogos, además de tarifas unitarias y tramos por volumen de insumos. Los cupos de firma los gestiona presidente o secretario. Sede cuesta $40.000 de arriendo más $40.000 de garantía y residencia $1.000.

### 5. Ingresos y egresos

- **RFU-40** Presidente o tesorero registra ingresos manuales de forma inmediata. Certificados de residencia, reservas de sede y préstamos de insumos generan sus ingresos automáticamente al emitir o verificar pago y confirmar la operación, sin aprobación financiera separada. Las garantías no son ingreso; solo las retenciones por daños lo son. No crear ingresos de $0.
- **RFU-41** El presidente o tesorero puede clasificar cuotas de socios y aportes de grupos como ordinarios o extraordinarios; sede y préstamos usan conceptos propios.
- **RFU-42** El presidente o tesorero puede gestionar garantías de insumos y sede hasta su resolución: recibida, devuelta, por devolver o retenida por daños.
- **RFU-43** El presidente o tesorero puede indicar manualmente el monto retenido por daños.
- **RFU-44** El presidente o tesorero puede registrar egresos de servicios y mantención con comprobante.
- **RFU-45** El presidente o tesorero puede devolver cuotas con motivo.
- **RFU-46** El presidente o tesorero puede anular movimientos con motivo.
- **RFU-47** El presidente o tesorero puede consultar el saldo de caja.

### 6. Inventario y préstamos de insumos

- **RFU-48** El presidente o secretario puede registrar insumos del catálogo y editar existencias sin bajar de las unidades comprometidas o fuera de servicio.
- **RFU-49** Presidente o secretario gestiona solicitudes de insumos y registra vecinos en ventanilla sin ficha ni cuenta con nombre, RUT válido, domicilio y teléfono, identificando su agrupación cuando corresponda. El responsable se asigna automáticamente. El arriendo se calcula según tarifas del administrador, admite $0 y tiene garantía global del 30 %.
- **RFU-50** El presidente o secretario puede registrar entrega y devolución completa, estados de salida/regreso, daños y consultar atrasos.
- **RFU-67** El socio activo puede solicitar varios insumos y cantidades, consultar precios, desglose y total antes de enviar e indicar su agrupación si es representante. Presidente o secretario aprueba para habilitar el comprobante de pago. La devolución se compromete dentro de 7 días corridos desde la entrega efectiva.

### 7. Actas

- **RFU-51** El presidente o secretario puede registrar actas de asamblea y directiva con escaneo opcional.
- **RFU-52** El socio activo puede consultar actas de asamblea.
- **RFU-53** Los dirigentes pueden consultar actas de asamblea y directiva.

### 8. Proyectos

- **RFU-54** El presidente puede registrar y editar proyectos postulados por la junta.
- **RFU-55** Todo usuario con sesión puede consultar proyectos y estados en modo lectura.

### 9. Reportes

- **RFU-56** Presidente o tesorero consulta Reportes en Resumen financiero, Garantías y Uso de recursos, filtrando por período y agrupación y descargando PDF con los mismos filtros. Consultar no concede permisos para gestionar operaciones.
- **RFU-57** Presidente o secretario consulta el padrón activo y un resumen actual de agrupaciones en la pestaña Socios; exporta el padrón filtrado en PDF o Excel, sin datos de contacto. El presidente accede a las cuatro pestañas.

### 10. Auditoría

- **RFU-58** El administrador puede consultar autor y fecha de cambios en datos de socios.
- **RFU-59** El administrador puede consultar emisión, descarga, retiro y anulación de certificados.
- **RFU-60** El administrador puede consultar trazabilidad financiera y garantías, filtrando por fecha, autor y tipo de movimiento.
- **RFU-61** El administrador puede consultar altas y cambios de rol y correo de usuarios.

### 11. Administración, cuenta y atención al público

- **RFU-62** El administrador puede gestionar usuarios y consultar nombre, correo y rol.
- **RFU-63** El administrador puede gestionar roles.
- **RFU-64** El vecino puede eliminar su cuenta. Solo un administrador puede eliminar cuentas de dirigentes, conservando ficha e historial; ningún administrador puede eliminar su propia cuenta.
- **RFU-66** Presidente o secretario gestiona horarios públicos semanales, con varios tramos diarios, visibles en portada y en la ficha por firmar. Sin horarios, informar directiva@contactojjvv.cl. Estos horarios informan la atención general y no generan automáticamente cupos de firma.

## Requisitos funcionales de sistema (RFS)

### 1. Registro, inscripción y socios

- **RFS-01** Registrar vecinos con nombre, correo y contraseña, asignando rol vecino.
- **RFS-02** Exigir RUT con dígito verificador válido y rechazar uno ya registrado como socio, indicando acudir a sede.
- **RFS-03** Exigir RUT, declaración de 6 meses de residencia, carnet, boleta y teléfono antes de enviar la inscripción.
- **RFS-04** Manejar fichas pendientes, por firmar, activas, rechazadas e inactivas.
- **RFS-05** Exigir motivo de rechazo y mostrarlo al vecino.
- **RFS-06** Permitir a presidente o secretario reabrir rechazos como pendientes para corregir y reenviar.
- **RFS-07** Ofrecer cupos futuros habilitados y libres solo para fichas por firmar. Permitir una persona por cupo y una cita pendiente por persona, también ante solicitudes simultáneas. El vecino gestiona únicamente su cita; no se permite agendar en ventanilla. Conservar registros anteriores sin inventar resultados de asistencia.
- **RFS-08** La ficha por firmar muestra su cita, el acceso a la agenda personal y los horarios generales publicados. Sin cupos, indicar contacto con directiva@contactojjvv.cl. No exigir cita para confirmar la firma presencial ni activar al socio por reservar. Al confirmar firma, cerrar la cita pendiente como firmada; al rechazar la inscripción, cancelarla con el motivo de rechazo.
- **RFS-09** Reservar y cambiar hora en una transacción: si el nuevo cupo dejó de estar disponible, conservar la cita anterior. Permitir al vecino cancelar o cambiar solo antes del inicio. Una cita iniciada requiere resolución por la directiva antes de reservar otra. Registrar cancelación con motivo, cambio de hora, firma o inasistencia, con persona, horario, autor y fecha. La cancelación del vecino libera el cupo; la cancelación de la directiva lo retira. Registrar inasistencia solo después del término de la cita. Mostrar al vecino su historial y motivos, sin enviar notificaciones externas ni mostrar el aviso de comunicación manual en la cancelación.
- **RFS-10** Generar cupos por fecha y tramo futuro, con duración de 10, 15, 20, 30 o 60 minutos, seleccionando 15 por defecto. Exigir que el tramo sea múltiplo de la duración y evitar superposiciones. Consultar la agenda por día y retirar solo cupos futuros libres; cancelar expresamente los reservados con motivo. Una pantalla desactualizada no debe permitir cancelar o registrar inasistencia de otra persona que haya ocupado el cupo.
- **RFS-11** Permitir a presidente o secretario activar la ficha tras la firma, con fecha de ingreso.
- **RFS-12** Registrar socios en ventanilla sin cuenta, por firmar o activos con fecha de ingreso; correo y adjuntos opcionales, RUT y 6 meses de residencia validados.
- **RFS-13** Permitir a presidente o secretario consultar carnet y boleta adjuntos.
- **RFS-14** Permitir a presidente o secretario buscar por nombre/RUT, filtrar por estado y editar datos; revalidar residencia solo si cambia su fecha.
- **RFS-15** Permitir a presidente o secretario crear una cuenta de rol vecino con correo y contraseña y vincularla a la ficha de ventanilla.
- **RFS-16** Permitir baja con motivo y fecha y reactivación de socios no dirigentes; reservar al administrador la baja de dirigentes desde Usuarios, incluida la prohibición de autobaja para presidente y secretario.
- **RFS-17** Retirar accesos de socio al darlo de baja, conservando permisos de cargo; exigir ficha activa también a dirigentes para solicitudes personales de insumos.
- **RFS-18** Registrar autor, fecha y dato modificado en cambios de socios.
- **RFS-102** Exigir a dirigentes ficha y antecedentes validados como a los demás socios, reutilizando registros. Permitir regularizar inscripción y firma presencial sin perder permisos de cargo; otro presidente o secretario resolverá la inscripción, sin autoaprobación, activación automática ni duplicados.

### 2. Certificados

- **RFS-19** Solicitar residencia en línea con ficha activa, destinatario y monto fijo de $1.000 establecido en servidor, sin campo editable ni parámetro configurable. Exigir número de transferencia y comprobante privado PDF/JPG/PNG de hasta 5 MB. Conservar importes de solicitudes históricas.
- **RFS-20** Limitar a 3 solicitudes pendientes por usuario.
- **RFS-21** Permitir a presidente o secretario emitir tras revisar documentos y verificar la recepción del monto guardado en la solicitud, conservando condiciones históricas.
- **RFS-22** Permitir a presidente o secretario rechazar solicitudes con motivo obligatorio.
- **RFS-23** Permitir a presidente o secretario anular certificados con motivo obligatorio.
- **RFS-24** Habilitar descarga por 5 días desde emisión, configurables, y retirar el enlace al vencer.
- **RFS-25** Registrar fecha/hora de cada descarga de residencia y mostrarla a presidente/secretario; excluir descargas de certificado de socio del registro y auditoría.
- **RFS-26** Permitir retiro del certificado de residencia emitido, no descargado y cuyo plazo de descarga terminó, sin ampliar vigencia. Si fue descargado, exigir nueva solicitud con monto fijo de $1.000.
- **RFS-27** Permitir a presidente o secretario emitir residencia al no socio verificando carnet, boleta y 6 meses de residencia; registrar datos, destinatario y monto fijo de $1.000 establecido por servidor. Verificar recepción y talonario o transacción, con adjunto opcional de comprobante privado PDF/JPG/PNG de hasta 5 MB en ventanilla.
- **RFS-28** Asignar folio único correlativo anual AAAA-NNNN al emitir, sin consumir folios en rechazos.
- **RFS-29** Asignar código aleatorio de validación pública distinto del folio.
- **RFS-30** Guardar solicitante, fechas, folio, código, destinatario y copia del nombre/cargo del otorgante al emitir; conservarlos en el PDF pese a cambios de cuenta. Mantener históricos sin identidad registrada e informar su ausencia sin inventarla.
- **RFS-31** Fijar emisión y caducidad al emitir, con vigencia configurable de 90 días, sin alterarla por descarga o retiro.
- **RFS-32** Registrar el retiro en sede con fecha actual automática, sin ingreso manual, sin duplicar retiros y solo si no hay descargas y el plazo de descarga terminó.
- **RFS-33** [Eliminado; consultar RFS-90].
- **RFS-34** [Eliminado; consultar RFS-90].
- **RFS-35** Validar públicamente autenticidad y estado vigente/vencido/anulado por código, sin sesión, con datos mínimos, RUT enmascarado y límite de consultas por minuto.
- **RFS-36** No generar ni permitir descargar PDF borradores de solicitudes pendientes o rechazadas. El PDF corresponde únicamente a certificados emitidos o anulados.
- **RFS-37** Al emitir residencia, registrar automáticamente el aporte positivo guardado como ingreso de certificados, sin permiso financiero del emisor ni recalcular desde Parámetros. No crear ingresos de $0.
- **RFS-90** Emitir certificado de socio inmediatamente desde cuenta con ficha activa y presidente vigente como otorgante; en ventanilla, presidente/secretario lo emitirá solo para impresión, sin descargas personales. Residencia conserva revisión documental y verificación solo de aportes positivos.

### 3. Grupos y organizaciones

- **RFS-38** Crear y editar agrupaciones con nombre, representante y contacto, sin gestión de horarios fijos.
- **RFS-39** Asignar un representante vigente por grupo, sin ficha ni cuenta obligatorias, con autocompletado o ingreso manual y RUT válido obligatorio. Conservar históricos sin RUT y exigir completarlo al volver a operar.
- **RFS-40** Copiar nombre, correo, teléfono y dirección del representante al grupo y permitir editarlos sin cambiar su ficha.
- **RFS-41** Conservar representantes dados de baja como socios; retirarlos o reemplazarlos solo por acción explícita.
- **RFS-42** Impedir nuevas reservas del grupo sin representante, conservando las existentes.
- **RFS-94** Mostrar etiqueta informativa de representante en fichas existentes, sin conceder permisos ni exigir ficha/cuenta a representantes externos.

### 4. Calendario y reservas de sede

- **RFS-43** Mostrar ocupación en el calendario y gestionar reservas por separado en Reservas, con apartado de insumos.
- **RFS-44** Registrar día, hora, actividad, solicitante y autor; derivar el motivo de la actividad y conservar los nombres históricos del catálogo. Toda reserva nueva de sede tiene tarifa fija de $40.000 de arriendo y $40.000 de garantía, incluidas agrupaciones y actividades de la junta.
- **RFS-45** Limitar reservas al horario de sede y bloques configurables, por defecto 09:00–22:00 y 1 hora.
- **RFS-46** Rechazar reservas superpuestas.
- **RFS-47** [Eliminado; no generar nuevas reservas mensuales desde horarios fijos. Conservar las reservas e historial existentes.]
- **RFS-48** Los horarios fijos históricos dejan de bloquear disponibilidad por sí mismos. Las reservas existentes pendientes o confirmadas siguen ocupando el horario según sus estados.
- **RFS-49** [Eliminado; no crear, editar ni eliminar horarios fijos desde la aplicación. Conservar sus datos históricos sin borrar reservas.]
- **RFS-50** Admitir sede en línea con ficha activa y en ventanilla sin ficha/cuenta con los datos exigidos. Fijar en servidor $40.000 de arriendo y $40.000 de garantía, sin campos editables. Presidente/secretario aprueba la solicitud para habilitar al titular online un comprobante privado PDF/JPG/PNG de hasta 5 MB. En ventanilla puede adjuntarse al crear o después. Exigir respaldo del total antes de verificar pago y confirmar.
- **RFS-51** Las solicitudes pendientes bloquean horarios hasta confirmación o vencimiento; omitir el texto explicativo de este bloqueo en el calendario. Aprobar la solicitud habilita el comprobante, pero no genera ingresos ni confirma el pago. No crear nuevas reservas gratuitas de sede.
- **RFS-52** Liberar automáticamente solicitudes pendientes no confirmadas en 48 horas, configurables, además de permitir cancelación manual.
- **RFS-53** Presidente/secretario verifica arriendo y garantía y confirma con respaldo de $80.000. Dentro de la misma transacción registrar $40.000 como ingreso de arriendo y $40.000 como garantía recibida y registrada, sin una segunda aprobación y sin duplicar movimientos.
- **RFS-54** Cancelar reservas liberando el horario y dejar garantías recibidas por devolver, conservando su resolución financiera.
- **RFS-55** Mostrar a socios solo ocupación libre u ocupada.
- **RFS-56** Mostrar detalles de reservas a presidente y secretario en una ventana flotante anclada al evento, con cierre por botón, Escape o clic fuera.
- **RFS-57** Permitir a presidente o secretario imprimir horarios semanales y mensuales.
- **RFS-106** Iniciar actividades con Actividad de la junta, comunitaria, de agrupación, privada y Taller, sin «Reserva de sede». Habilitar «En representación de» solo para actividad de agrupación, mostrando grupos y limpiando el vínculo al cambiar. En línea exigir ficha activa y representación del grupo elegido; conservar catálogo administrable, históricos y tarifa fija en todas las actividades de sede.

### 5. Ingresos, egresos y garantías

- **RFS-58** Registrar concepto, fecha de pago, monto, medio efectivo/transferencia, autor y comprobante; conceptos: sede, insumos, cuotas, grupos, certificados y otros. Conservar conceptos históricos sin reclasificación automática.
- **RFS-59** Exigir talonario en efectivo y archivo o número de transacción en transferencias. Permitir respaldo manual PDF/JPG/PNG de hasta 5 MB, privado para presidente/tesorero y conservado tras anulación.
- **RFS-60** Clasificar cuotas de socios y aportes de grupos como ordinarios/extraordinarios, sin asociarlos a proyectos; sede e insumos usan conceptos propios sin esa clasificación.
- **RFS-61** Todas las reservas nuevas de sede cuestan $40.000 de arriendo y $40.000 de garantía, sin selección manual ni parámetro configurable. Separar garantía del ingreso y conservar los importes y condiciones históricos sin recalcularlos.
- **RFS-62** Gestionar garantías de sede e insumos, nuevas o históricas, fuera de ingresos: recibida, devuelta, por devolver o retenida por daños.
- **RFS-63** Convertir en ingreso solo la retención por daños indicada manualmente, sin superar lo recibido; admitir retención parcial y devolución restante juntas, con montos, fecha, motivo y autor.
- **RFS-64** Registrar automáticamente ingresos vinculados de sede e insumos al verificar pago y confirmar la operación, con sus garantías aparte, sin ingresos de $0 ni aprobación contable adicional. Presidente/tesorero consulta y puede anular con motivo o reingresar cobros anulados sin repetir garantías.
- **RFS-65** Registrar egresos de servicios y mantención con fecha, transacción, comprobante y persona que pagó.
- **RFS-66** Devolver cuotas con motivo obligatorio y descontarlas de caja.
- **RFS-67** Impedir borrar movimientos y permitir solo anulación con motivo.
- **RFS-68** Calcular saldo desde ingresos, egresos y devoluciones.
- **RFS-104** Presentar importes recibidos de certificados, sede, préstamos, socios y grupos como montos comunitarios; identificar garantías como devolvibles y egresos como gastos, sin reclasificar ni recalcular históricos.
- **RFS-108** Los ingresos manuales ingresan a caja al registrarse. Al emitir residencia o verificar pago y confirmar sede/insumos, registrar automáticamente el ingreso positivo y la garantía separada en la misma transacción y sin duplicados. Eliminar la aprobación contable y su bandeja. Mantener anulación con motivo, reingreso explícito de cobros anulados sin duplicar garantía y resolución de garantías en Finanzas.

### 6. Inventario y préstamos de insumos

- **RFS-69** Registrar insumos del catálogo y cantidad total; permitir a presidente/secretario editarla según RFS-101.
- **RFS-70** Registrar varios insumos por préstamo, cantidades y estados de salida/regreso; fechas de solicitud, entrega y devolución comprometida/efectiva; solicitante, contacto y grupo cuando corresponda. Distinguir responsable automático presidente/secretario del solicitante y conservar nombre/cargo históricos.
- **RFS-71** Permitir solicitudes en línea de socios activos, incluidos dirigentes, y en ventanilla de cualquier vecino con nombre, RUT válido, domicilio y teléfono, sin ficha/cuenta. Exigir grupo a representantes seleccionados, no a particulares manuales; admitir varios insumos y cantidades.
- **RFS-72** Validar stock en servidor y ante simultaneidad al aprobar/entregar. Pendientes no reservan; aprobadas reservan todas las líneas. Disponibles = total − reservadas sin entregar − prestadas sin devolver − fuera de servicio, sin doble descuento.
- **RFS-95** El administrador gestiona el catálogo por categorías mobiliario/eventos, equipamiento, herramientas y ayudas técnicas. Configura precio unitario por préstamo, incluido $0, y tramos de cantidad por tipo con precios no crecientes. Un insumo sin tarifa configurada no admite nuevas solicitudes.
- **RFS-96** Manejar pendiente, aprobado con reserva, entregado y devuelto; presidente/secretario aprueba todas las líneas y registra luego la entrega sin doble descuento. Consultar o solicitar no habilita autoaprobación; gestionar exige permiso de presidente/secretario.
- **RFS-97** Calcular el arriendo una vez por préstamo: sumar cantidades de cada tipo y aplicar el precio del tramo alcanzado a todas sus unidades. Guardar precio unitario de cada línea y total al enviar, sin cambios posteriores de tarifas ni edición por presidente/secretario. Garantía global del 30 % del arriendo, redondeada al peso. Mostrar desglose y total antes de solicitar y exigir revisión si cambia el precio antes del envío. Aprobar reserva existencias y habilita pago; verificar pago permite entrega. Si el total es $0, aprobar permite registrar entrega explícita sin pago ni entrega automática. Para nuevas solicitudes, exigir devolución comprometida no anterior a la entrega y como máximo 7 días corridos después de ella, validando al entregar. Conservar condiciones históricas.
- **RFS-98** Recordar horarios públicos de retiro sin crear citas. Marcar atrasados los entregados no devueltos cuya fecha comprometida ya pasó; indicar atrasos y pendientes a presidente/secretario con puntos rojos en sus accesos/bandejas, sin contadores, correos ni lectura.
- **RFS-99** Registrar devolución completa única, sin parciales, con fecha efectiva, estado, daños por insumo y autor. Liberar utilizables y dejar dañados fuera de servicio, sin superar lo prestado; sin reparación/reincorporación en esta entrega.
- **RFS-101** Permitir a presidente/secretario editar totales no negativos ni inferiores a reservados, prestados y fuera de servicio; comprobar consistencia simultánea con aprobación, entrega y devolución, conservando historial.
- **RFS-107** Asignar automáticamente responsable presidente/secretario: quien registra en ventanilla o aprueba en línea, sin selector. Conservar nombre/cargo aunque cambie su cuenta/rol y no reasignar préstamos históricos aprobados.

### 7. Actas

- **RFS-73** Registrar fecha, tipo asamblea/directiva, acuerdos y escaneo opcional.
- **RFS-74** Mostrar actas de asamblea solo a socios activos y dirigentes.
- **RFS-75** Mostrar actas de directiva solo a presidente, secretario y tesorero.

### 8. Proyectos

- **RFS-76** Permitir al presidente registrar/editar título, organismo, fecha de postulación, estado postulado/adjudicado/rechazado y monto opcional.
- **RFS-77** Seleccionar un dirigente como postulador externo al crear o cambiarlo, sin texto libre; registrar automáticamente quién ingresa el proyecto, pudiendo ser la misma persona. Conservar nombres históricos al consultar o editar otros datos, sin reasignación automática.
- **RFS-78** Mostrar proyectos a usuarios con sesión en modo lectura, sin permitir postular.

### 9. Reportes

- **RFS-79** Reportes para presidente/tesorero con Resumen financiero (saldo inicial, ingresos, egresos, cuotas devueltas, resultado, saldo final y desglose por concepto), Garantías (recibidas, devueltas y retenidas en el período y en custodia al cierre, separadas de caja) y Uso de recursos (sede por fecha de uso e insumos por fecha de solicitud, con estados actuales). Conservar período y agrupación al cambiar entre estas pestañas y usar exactamente los mismos datos y filtros en PDF. Excluir movimientos anulados según su estado vigente; no inferir agrupaciones por nombres o conceptos, ni inventar fechas o montos históricos. Los saldos filtrados no representan la caja completa. No ampliar permisos operativos.
- **RFS-80** Pestaña Socios para presidente/secretario: total actual de socios activos, agrupaciones registradas y representantes vigentes, padrón activo con búsqueda por nombre/RUT y descarga PDF/Excel de todos los resultados filtrados, sin contactos. El resumen de agrupaciones es independiente de la búsqueda. Tesorero no accede a datos ni exportaciones del padrón. Secretario solo accede a esta pestaña de Reportes.

### 10. Roles, cuenta, auditoría y parámetros

- **RFS-81** Aplicar los permisos de la tabla inicial; reservar usuarios, roles, parámetros y catálogos al administrador y auditoría al administrador. Solicitudes personales de dirigentes no conceden gestión de inventario ni préstamos ajenos al tesorero; administrador solo puede operar fichas para baja de dirigentes.
- **RFS-82** Autorizar trámites de socio por ficha activa, no por rol; exigirla también a dirigentes para residencia, sede e insumos, conservando permisos operativos del cargo.
- **RFS-83** Reservar usuarios, roles y parámetros al administrador, con acceso a nombre/correo/rol pero no a fichas, finanzas ni actas de directiva, salvo baja de dirigente con motivo y fecha.
- **RFS-84** Impedir que el administrador cambie su propio rol.
- **RFS-85** Auditar fecha, autor, cambios e IP en socios, certificados, usuarios, finanzas y cuotas devueltas; incluir descargas de residencia y excluir las de certificado de socio.
- **RFS-86** Impedir editar o eliminar trazabilidad.
- **RFS-87** Reservar consulta de auditoría al administrador con filtros por fecha, autor y tipo socio/certificado/usuario/finanzas.
- **RFS-88** Reservar al administrador horarios y bloques de reserva de sede, vigencia/descarga de certificados, plazo de confirmación y catálogos. Presidente o secretario gestiona los cupos de firma por fecha según RFS-10. Mantener residencia fija en $1.000 y sede en $40.000 de arriendo más $40.000 de garantía. El administrador configura tarifas y tramos de insumos según RFS-95/97.
- **RFS-89** Permitir al vecino eliminar su cuenta y al administrador otras cuentas, conservando fichas e historial sin vínculo al usuario. Prohibir autoeliminación a dirigentes y administradores.
- **RFS-91** Presidente/secretario publica atención semanal con varios tramos diarios, visible en portada y ficha por firmar, separada de los cupos de firma por fecha. Si no hay horarios, mostrar directiva@contactojjvv.cl. Presidente/secretario confirma la firma y activa al socio con o sin cita, sin permitir confirmar la propia firma. Cambiar los horarios generales no elimina ni modifica citas reservadas.

### 11. Navegación, presentación y conservación histórica

- **RFS-92** Navegación por Atención a vecinos (Socios y agrupaciones, Certificados, Reservas y Calendario, este último debajo de Reservas), Gestión directiva (Inventario, Ingresos y egresos, Reportes) e Informaciones (Horarios de atención, Noticias y Actas), según permisos. Socios y agrupaciones integra Pendientes, Activos, Archivo y Agrupaciones. Noticias integra Noticias y Proyectos sin cambiar el nombre del módulo. Finanzas integra Ingresos, Egresos y Garantías, sin aprobación contable ni bandeja de ingresos por aprobar. Horarios no incluye agenda. Conservar diseño del Calendario. Mantener Inventario con Existencias e Historial; nombre de sesión con Mi perfil y Cerrar sesión; ficha y certificados dentro del perfil; JJVV Digital enlaza a portada; Auditoría exclusiva del administrador.
- **RFS-93** Colocar el control mostrar/ocultar contraseña junto al campo en la edición administrativa de usuarios.
- **RFS-100** Conservar reservas, pagos, garantías, préstamos y proyectos históricos sin borrar ni recalcular montos, autores o condiciones. Mantener resolución de garantías de sede e historial anterior, sin habilitar nuevas operaciones contrarias a reglas vigentes.
- **RFS-103** Permitir elegir mes/año y mostrar dd/mm/aaaa independientemente del navegador; separar texto y flecha en desplegables, usar identidad JJVV Digital en acceso, destacar verificación pública y ocultar filtros de proyectos.
- **RFS-105** Omitir en reservas el texto sobre destino comunitario y último paso del aporte; ocultar a presidente/secretario los horarios de retiro de insumos, conservando el recordatorio para solicitantes personales.
