# Especificación de requisitos de software · JJVV Digital

## 1. Objeto y alcance

JJVV Digital apoya la atención de vecinos y la gestión de una junta de vecinos. Comprende los trámites personales en línea, la atención en ventanilla, la administración de recursos y fondos, la documentación de la directiva y la publicación de información comunitaria.

Los requisitos funcionales de usuario (RFU) expresan qué debe poder hacer cada actor. Los requisitos funcionales de sistema (RFS) especifican los controles, registros y resultados que sustentan esas operaciones. Ambas secciones siguen el mismo orden de módulos. Cada RFS identifica el RFU al que da soporte.

## 2. Perfiles y permisos

| Actor | Facultades |
| --- | --- |
| Público general | Consultar noticias y horarios de atención y verificar certificados. |
| Vecino registrado | Gestionar su cuenta, tramitar su inscripción, seguir su ficha y consultar proyectos. |
| Socio activo | Realizar trámites personales de certificados, reservas y préstamos. Consultar el calendario y las actas de asamblea. Esta condición se determina por el estado de la ficha. |
| Presidente | Gestionar socios, agrupaciones, citas, certificados, sede, inventario, finanzas, actas, noticias y proyectos. Consultar todos los reportes operativos. |
| Secretario | Gestionar socios, agrupaciones, citas, certificados, sede, inventario, actas y noticias. Consultar y exportar el padrón. |
| Tesorero | Gestionar las finanzas y garantías. Consultar los reportes financieros, de garantías y de uso de recursos, y las actas de directiva y asamblea. |
| Administrador | Gestionar cuentas, roles, parámetros y catálogos. Consultar la auditoría y dar de baja fichas de dirigentes. |

En esta especificación, *dirigente* designa a quien ejerce la presidencia, la secretaría o la tesorería. Para los trámites personales de un dirigente se aplica la misma condición de socio activo que para los demás vecinos.

## 3. Requisitos funcionales de usuario (RFU)

### 3.1. Inscripción y padrón de socios

- **RFU-01** El vecino debe poder presentar sus antecedentes de identidad y residencia, consultar el resultado de su inscripción y corregir una solicitud reabierta.
- **RFU-02** El presidente o el secretario debe poder revisar antecedentes, aprobar o rechazar la inscripción y reabrirla para su corrección.
- **RFU-03** El vecino aprobado debe poder reservar, cambiar o cancelar su hora de firma. El presidente o el secretario debe poder publicar cupos y gestionar la agenda.
- **RFU-04** El presidente o el secretario debe poder inscribir en ventanilla, buscar y actualizar fichas, vincular una cuenta y tramitar bajas y reactivaciones.

### 3.2. Certificados

- **RFU-05** El socio activo debe poder solicitar un certificado de residencia en línea. El vecino atendido en ventanilla debe poder solicitarlo acreditando su identidad y residencia.
- **RFU-06** El presidente o el secretario debe poder revisar la solicitud, emitir el certificado de residencia, rechazar la solicitud o anular un certificado emitido.
- **RFU-07** El socio activo debe poder obtener su certificado de socio y descargar sus certificados disponibles. El presidente o el secretario debe poder imprimir certificados en ventanilla y registrar el retiro de los de residencia.
- **RFU-08** Cualquier persona debe poder verificar un certificado mediante su código.

### 3.3. Agrupaciones y representantes

- **RFU-09** El presidente o el secretario debe poder registrar agrupaciones y actualizar sus datos de contacto y representación.

### 3.4. Calendario y reservas de sede

- **RFU-10** El socio activo debe poder consultar la disponibilidad y solicitar la sede. El presidente o el secretario debe poder registrar actividades o solicitudes en ventanilla y consultar e imprimir la ocupación.
- **RFU-11** El solicitante debe poder consultar su solicitud y presentar el comprobante al recibir la aprobación. El presidente o el secretario debe poder aprobar, confirmar o cancelar la reserva.

### 3.5. Ingresos, egresos y garantías

- **RFU-12** El presidente o el tesorero debe poder registrar ingresos y egresos, identificar cuotas y aportes, consultar comprobantes y conocer el saldo de caja.
- **RFU-13** El presidente o el tesorero debe poder devolver cuotas y anular movimientos indicando el motivo.
- **RFU-14** El presidente o el tesorero debe poder consultar las garantías en custodia y registrar su devolución o retención total o parcial por daños.

### 3.6. Inventario y préstamos de insumos

- **RFU-15** El socio activo debe poder consultar las condiciones y solicitar varios insumos indicando cantidades. El presidente o el secretario debe poder registrar solicitudes en ventanilla.
- **RFU-16** El presidente o el secretario debe poder actualizar existencias, aprobar solicitudes y registrar la entrega de los insumos.
- **RFU-17** El solicitante debe poder presentar el comprobante del préstamo cuando corresponda. El presidente o el secretario debe poder verificar su recepción, consultar atrasos y registrar la devolución y los daños.

### 3.7. Actas

- **RFU-18** El presidente o el secretario debe poder registrar las actas. Los socios activos deben poder consultar las de asamblea y los dirigentes, además, las de directiva.

### 3.8. Proyectos

- **RFU-19** El presidente debe poder registrar y actualizar proyectos. Toda persona con sesión iniciada debe poder consultar sus antecedentes y estado.

### 3.9. Reportes

- **RFU-20** El presidente o el tesorero debe poder consultar y exportar el resumen financiero, la situación de las garantías y el uso de sede e insumos.
- **RFU-21** El presidente o el secretario debe poder consultar el padrón activo, buscar socios y exportar los resultados.

### 3.10. Cuentas, permisos, parámetros y auditoría

- **RFU-22** El vecino debe poder crear su cuenta e iniciar sesión. Los usuarios deben poder gestionar su perfil y contraseña. El vecino debe poder eliminar su propia cuenta.
- **RFU-23** El administrador debe poder gestionar cuentas, asignar roles y dar de baja la ficha de un dirigente.
- **RFU-24** El administrador debe poder mantener los parámetros operativos de la sede y de los trámites, los datos de transferencia y los catálogos de actividades e insumos.
- **RFU-25** El administrador debe poder consultar la auditoría por fecha, autor y tipo de registro.

### 3.11. Información comunitaria y acceso público

- **RFU-26** Cualquier persona debe poder leer las noticias y consultar los horarios de atención. El presidente o el secretario debe poder publicar noticias y mantener los horarios.

## 4. Requisitos funcionales de sistema (RFS)

### 4.1. Inscripción y padrón de socios

- **RFS-01** (RFU-01) El sistema debe vincular la solicitud con la cuenta del solicitante, validar su RUT y antecedentes e impedir fichas con el mismo RUT normalizado. La normalización elimina puntos y espacios, convierte la K a mayúscula y conserva los ceros iniciales.
- **RFS-02** (RFU-02) El sistema debe registrar el motivo del rechazo, mostrarlo al solicitante y dejar la inscripción aprobada pendiente de firma. Debe impedir que un dirigente resuelva su propia ficha.
- **RFS-03** (RFU-03) El sistema debe asignar cada cupo a una sola cita, conservar el historial de cambios y registrar las cancelaciones e inasistencias. La confirmación de la firma debe activar la ficha y cerrar la cita pendiente, si existe.
- **RFS-04** (RFU-04) El sistema debe distinguir las fichas pendientes de firma, activas e inactivas, registrar la fecha de ingreso y guardar el motivo y la fecha de baja. Al reactivar la ficha, los datos de la baja se conservan en la auditoría. La baja de un dirigente requiere intervención del administrador y conserva el rol de su cuenta.

### 4.2. Certificados

- **RFS-05** (RFU-05) El sistema debe registrar el titular, el destinatario y la constancia de pago según el canal. En la solicitud de residencia en línea, el socio puede indicar datos de identidad y domicilio distintos de su ficha. La solicitud queda vinculada a su cuenta.
- **RFS-06** (RFU-06) El sistema debe exigir la verificación del pago antes de emitir el certificado de residencia, asignar un folio al documento emitido y registrar el motivo de rechazo o anulación.
- **RFS-07** (RFU-07) El sistema debe exigir ficha activa y una única cuenta de presidente para la emisión en línea del certificado de socio, generar el documento en PDF y limitar la descarga personal a los documentos habilitados del titular. Debe registrar las descargas y retiros de certificados de residencia.
- **RFS-08** (RFU-08) La consulta pública debe mostrar el estado del certificado, enmascarar la identificación del titular y mantener privadas las solicitudes pendientes o rechazadas.

### 4.3. Agrupaciones y representantes

- **RFS-09** (RFU-09) El sistema debe admitir agrupaciones con o sin representante. La representación se considera vigente mientras haya un nombre registrado, sea de una persona vinculada al sistema o de un representante de ventanilla sin cuenta ni ficha.

### 4.4. Calendario y reservas de sede

- **RFS-10** (RFU-10) El sistema debe comprobar que el intervalo solicitado respete los bloques de uso y esté disponible. El calendario de socios debe mostrar la ocupación y reservar el detalle de terceros a quienes gestionan la sede.
- **RFS-11** (RFU-11) El sistema debe distinguir solicitud, aprobación y confirmación, verificar el pago antes de confirmar el arriendo y liberar los bloques de las reservas canceladas o cuyo plazo de confirmación haya concluido.

### 4.5. Ingresos, egresos y garantías

- **RFS-12** (RFU-12) El sistema debe clasificar los movimientos por concepto, registrar su importe y vincular los ingresos automáticos a la emisión de residencia o a la verificación del pago de sede o insumos, según el trámite.
- **RFS-13** (RFU-13) El sistema debe conservar el movimiento original y reflejar las anulaciones y devoluciones en el cálculo del saldo.
- **RFS-14** (RFU-14) El sistema debe asociar cada garantía con la operación de origen, distinguir el importe recibido del devuelto o retenido y reconocer como ingreso solo la parte retenida por daños.

### 4.6. Inventario y préstamos de insumos

- **RFS-15** (RFU-15) El sistema debe presentar el desglose y el total antes del envío, identificar al solicitante y conservar las condiciones económicas registradas para el préstamo.
- **RFS-16** (RFU-16) El sistema debe comprobar la disponibilidad al aprobar y reservar todas las unidades aprobadas. Debe impedir que el inventario se reduzca por debajo de las unidades comprometidas o fuera de servicio.
- **RFS-17** (RFU-17) El sistema debe habilitar la entrega tras la aprobación y la verificación del pago aplicable, registrar al responsable y la fecha comprometida de devolución e identificar los préstamos atrasados. Al registrar la devolución completa, debe liberar las unidades utilizables y dejar fuera de servicio las dañadas.

### 4.7. Actas

- **RFS-18** (RFU-18) El sistema debe registrar el tipo de sesión, la fecha y los acuerdos, admitir un documento adjunto y aplicar al archivo los mismos permisos de consulta que al acta.

### 4.8. Proyectos

- **RFS-19** (RFU-19) El sistema debe registrar el organismo, la fecha y el estado de la postulación, distinguir al registrador del dirigente que postuló y guardar el nombre de este último. El presidente puede corregir el postulador al editar el proyecto.

### 4.9. Reportes

- **RFS-20** (RFU-20) El sistema debe aplicar los filtros de período y agrupación tanto a la consulta como al PDF, distinguir los saldos inicial y final y presentar las garantías en custodia por separado del saldo de caja. El reporte de insumos incluye las solicitudes creadas en el período y excluye los préstamos históricos sin solicitud.
- **RFS-21** (RFU-21) El sistema debe permitir la búsqueda por nombre o identificación, exportar el padrón filtrado en PDF o planilla sin datos de contacto y mostrar el resumen de agrupaciones y representantes vigentes.

### 4.10. Cuentas, permisos, parámetros y auditoría

- **RFS-22** (RFU-22) El sistema debe asignar el rol de vecino en el registro público, exigir autenticación para las operaciones personales y conservar la ficha y el historial al eliminar la cuenta.
- **RFS-23** (RFU-23) El sistema debe comprobar el rol para las operaciones de gestión y la ficha activa para los trámites personales de socio. Debe impedir que el administrador cambie su propio rol y que los dirigentes o el administrador eliminen su propia cuenta.
- **RFS-24** (RFU-24) El sistema debe exigir que el cierre de la sede sea posterior a la apertura y admitir bloques de 30 o 60 minutos. Solo se ofrecen los bloques completos que caben en la franja. El sistema debe validar los plazos operativos y las tarifas de insumos por unidad y tramo de cantidad. Las actualizaciones de tarifas deben conservar los importes de préstamos ya registrados.
- **RFS-25** (RFU-25) El sistema debe conservar la fecha, autoría disponible y cambios de las operaciones auditadas de socios, certificados, cuentas y finanzas, y ofrecer acceso de solo lectura al historial de auditoría.

### 4.11. Información comunitaria y acceso público

- **RFS-26** (RFU-26) El sistema debe presentar las publicaciones y los tramos de atención sin exigir una cuenta. Debe mantener los horarios generales de atención separados de los cupos individuales de firma.
