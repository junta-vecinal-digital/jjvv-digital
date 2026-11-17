# Plan de sprints

## Sprint 1: MUST HAVE

**Objetivo:** Lo indispensable para que el sistema exista y resuelva el trámite central: cuentas, roles, socios y certificados.

**Entregables:**

- Configuración del entorno web y base de datos central.
- Roles y permisos: Administrador, Presidente, Secretario, Tesorero y Vecino. La condición de socio se deduce de la ficha activa.
- Parámetros configurables administrados exclusivamente por el administrador: horario de sede, bloques, vigencia y descarga de certificados, plazos. El certificado de residencia tiene un monto fijo de $1.000, no configurable.
- Registro de vecinos y solicitud de inscripción, con validación de antecedentes, rechazo con motivo y reapertura para corregir.
- Agenda de firma: presidente o secretario publica cupos por fecha, de 15 minutos por defecto; vecino aprobado reserva, cambia o cancela su propia cita, sin agendamiento en ventanilla. Agenda diaria con inasistencias e historial. Conservar horarios públicos de atención y firma sin cita; confirmar la firma desde gestión de socios cierra la cita pendiente. Validación manual pendiente.
- Gestión de socios: registro en ventanilla, búsqueda, edición, baja, reactivación y creación de cuenta vinculada. Baja de dirigentes reservada al administrador.
- Certificados de residencia: solicitud en línea o ventanilla, monto fijo de $1.000 y comprobante, revisión, emisión con folio y PDF, descarga con plazo, retiro, rechazo, anulación y validación pública.
- Certificado de socio gratuito: emisión autónoma para socios activos y emisión en ventanilla solo para impresión.
- Registro automático como ingreso del monto cobrado del certificado de residencia, sin ingresos de $0.
- Auditoría de socios, certificados y usuarios, consultable exclusivamente por el administrador.
- Gestión administrativa de cuentas y roles; eliminación de cuenta según permisos, conservando fichas e historial.

## Sprint 2: SHOULD HAVE

**Objetivo:** Funcionalidades de alto valor para la gestión diaria de la sede: quién la usa, cuándo y qué aportes y garantías se reciben.

**Entregables:**

- Agrupaciones con representante vigente, sin exigir ficha de socio ni cuenta de usuario.
- Calendario de consulta de ocupación, separado de la gestión de reservas, con impresión semanal y mensual.
- Reservas de sede en línea para socios activos y en ventanilla para vecinos sin ficha ni cuenta; actividades puntuales de agrupaciones, sin horarios fijos ni generación mensual.
- Toda reserva de sede: $40.000 de arriendo y $40.000 de garantía fija; comprobante, verificación de pago, confirmación, cancelación y vencimiento de pendientes.
- Finanzas: ingresos, cuotas y aportes de agrupaciones ordinarios o extraordinarios, egresos, devoluciones, anulaciones y saldo de caja.
- Garantías separadas de los ingresos, con devolución o retención total/parcial por daños.
- Ingresos automáticos al emitir residencia y al verificar pago y confirmar sede o insumos, sin aprobación contable separada. Garantías registradas por separado.
- Auditoría financiera y filtros por fecha, autor y tipo de registro.

## Sprint 3: COULD HAVE

**Objetivo:** Módulos complementarios de transparencia, gestión de insumos y generación de reportes.

**Entregables:**

- Actas de asamblea y directiva, con documentos opcionales y acceso según ficha activa o cargo.
- Proyectos postulados, adjudicados o rechazados, gestionados por el presidente y consultables por todo usuario con sesión iniciada.
- Catálogo de insumos administrado por el administrador y existencias gestionadas por presidente o secretario.
- Solicitudes de varios insumos en línea o ventanilla, aprobación con reserva de existencias, responsable automático, entrega, devolución completa, daños y avisos de atraso.
- Tarifas unitarias y tramos por volumen configurados por administrador, visibles antes de solicitar; garantía del 30 % y cobro único por préstamo. Aprobación habilita pago y entrega explícita, con devolución máxima a 7 días corridos desde entrega. Conservación de condiciones históricas y validación manual pendiente.
- Reportes con Resumen financiero, Garantías, Uso de recursos y Socios según permisos; saldos inicial/final, período y agrupación compartidos, exportación PDF de cada reporte y padrón activo también en Excel.

## Sprint 4: TESTING & BUFFER

**Objetivo:** Validar los flujos completos, corregir errores y ajustar el diseño antes de la entrega del MVP.

**Entregables:**

- Pruebas de permisos, validaciones y recorridos completos de socios, certificados, reservas, préstamos y finanzas.
- Corrección de errores y pruebas de regresión e integración.
- Ajustes de navegación, formularios, tablas, mensajes y presentación en distintas dimensiones de pantalla.
- Revisión de consistencia de existencias, saldo, garantías e históricos.
- Registro de resultados y pendientes de validación, evidencias.
