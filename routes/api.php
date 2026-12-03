<?php

use App\Models\User;
use App\Models\Usuario;
use App\Models\HistorialPago;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\MetabaseController; // <-- 1. IMPORTA EL CONTROLADOR AQUÍ

use App\Http\Controllers\DoctorController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MedicamentoController;
use App\Http\Controllers\EspecialidadController;
use App\Http\Controllers\MovimientoInventarioController;
use App\Http\Controllers\DistribuidorController;
use App\Http\Controllers\AltaPacienteController;
use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\DashboardFarmaciaController;
use App\Http\Controllers\RecetaController;
use App\Http\Controllers\AlmacenController;
use App\Http\Controllers\CitaController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\NotificacionesController;
use App\Http\Controllers\PlanesController;
use App\Http\Controllers\SuscripcionController;
use App\Http\Controllers\StripeController;
use App\Http\Controllers\ConsultorioController;
use App\Http\Controllers\TipoPagoDoctorController;
use App\Http\Controllers\PagoDoctorController;
use App\Http\Controllers\HorarioDoctorController;
use App\Http\Controllers\SesionDoctorController;
use App\Http\Controllers\MedicamentosCaducadosController;
use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\HabitacionController;
use App\Http\Controllers\InstrumentoMedicoController;
use App\Http\Controllers\ConsultorioInstrumentoController;
use App\Http\Controllers\OrdenCompraController;
use App\Http\Controllers\FormatoConsentimientoController;
use App\Http\Controllers\ConsentimientoController;
use App\Http\Controllers\ExpedienteArchivoController;
use App\Http\Controllers\FirmaRegistradaController;
use App\Http\Controllers\HospitalizacionController;
use App\Http\Controllers\ReporteHabitacionController;
use App\Http\Controllers\ControlAlimentoController;
use App\Http\Controllers\InsumoEstanciaController;
use App\Http\Controllers\EstanciaController;
use App\Http\Controllers\PuestoController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\HorarioEmpleadoController;
use App\Http\Controllers\PermisoEmpleadoController;
use App\Http\Controllers\VacacionEmpleadoController;
use App\Http\Controllers\HistorialLaboralController;
use App\Http\Controllers\SupersetController;


Route::prefix('personal')->group(function () {
 
    // Resumen / KPIs
    Route::get('/resumen', [EmpleadoController::class, 'resumen']);
 
    // CLIC-386 · Puestos
    Route::get('/puestos', [PuestoController::class, 'index']);
    Route::post('/puestos', [PuestoController::class, 'store']);
    Route::put('/puestos/{puesto}', [PuestoController::class, 'update']);
    Route::delete('/puestos/{puesto}', [PuestoController::class, 'destroy']);
 
    // CLIC-385 · Empleados
    Route::get('/empleados', [EmpleadoController::class, 'index']);
    Route::post('/empleados', [EmpleadoController::class, 'store']);
    Route::get('/empleados/{empleado}', [EmpleadoController::class, 'show']);
    Route::put('/empleados/{empleado}', [EmpleadoController::class, 'update']);
    Route::post('/empleados/{empleado}/baja', [EmpleadoController::class, 'baja']);
    Route::post('/empleados/{empleado}/reactivar', [EmpleadoController::class, 'reactivar']);
 
    // CLIC-387 · Horarios
    Route::get('/horarios', [HorarioEmpleadoController::class, 'index']);
    Route::put('/empleados/{empleado}/horarios', [HorarioEmpleadoController::class, 'sync']);
 
    // CLIC-388 · Permisos
    Route::get('/permisos', [PermisoEmpleadoController::class, 'index']);
    Route::post('/permisos', [PermisoEmpleadoController::class, 'store']);
    Route::post('/permisos/{permiso}/resolver', [PermisoEmpleadoController::class, 'resolver']);
 
    // CLIC-389 · Vacaciones
    Route::get('/vacaciones', [VacacionEmpleadoController::class, 'index']);
    Route::post('/vacaciones', [VacacionEmpleadoController::class, 'store']);
    Route::post('/vacaciones/{vacacion}/resolver', [VacacionEmpleadoController::class, 'resolver']);
    Route::get('/empleados/{empleado}/vacaciones-saldo', [VacacionEmpleadoController::class, 'saldo']);
 
    // CLIC-390 · Historial laboral
    Route::get('/historial', [HistorialLaboralController::class, 'index']);
    Route::post('/historial', [HistorialLaboralController::class, 'store']);
});
Route::get('/hospitalizaciones/{ocupacion}/doctores-vinculados', [InsumoEstanciaController::class, 'doctoresVinculados']);

Route::get('/metabase-token', [MetabaseController::class, 'getToken']);
Route::post('/hospitalizaciones/{ocupacion}/traslado', [HospitalizacionController::class, 'trasladar']);
Route::get('/hospitalizaciones/{ocupacion}/traslados', [HospitalizacionController::class, 'historialTraslados']);
Route::post('/consentimientos/{consentimiento}/finalizar', [HospitalizacionController::class, 'finalizarConsentimiento']);
Route::post('/control-alimentos',[ControlAlimentoController::class,'postApiAddControlAlimento']);

/*NUEVO*/
Route::get('/hospitalizaciones/activas', [HospitalizacionController::class, 'activas']);
Route::get('/hospitalizaciones/doctor/{doctor}/activas', [EstanciaController::class, 'activasDoctor']);
Route::get('/hospitalizaciones/{ocupacion}/seguimiento', [EstanciaController::class, 'detalle']);
Route::post('/hospitalizaciones/{ocupacion}/evolucion', [EstanciaController::class, 'evolucion']);
Route::post('/hospitalizaciones/{ocupacion}/procedimientos', [EstanciaController::class, 'procedimiento']);
Route::post('/hospitalizaciones/{ocupacion}/observaciones', [EstanciaController::class, 'observacion']);
Route::post('/hospitalizaciones/{ocupacion}/consumos', [EstanciaController::class, 'consumo']);
Route::get('/hospitalizaciones/{ocupacion}/reporte-final', [EstanciaController::class, 'reporteFinal']);
Route::get('/hospitalizaciones/{ocupacion}/reporte-final/pdf', [EstanciaController::class, 'pdfFinal']);
Route::get('/hospitalizaciones/paciente/{paciente}/estancias', [EstanciaController::class, 'historialPaciente']);
Route::post('/hospitalizaciones', [HospitalizacionController::class, 'ingresar']);
Route::post('/hospitalizaciones/{ocupacion}/alta', [HospitalizacionController::class, 'darDeAlta']);
Route::get('/hospitalizaciones/paciente/{paciente}/historial', [HospitalizacionController::class, 'historialPaciente']);
Route::get('/hospitalizaciones/reporte', [HospitalizacionController::class, 'reporte']);
Route::get('/hospitalizacion-documentos', [HospitalizacionController::class, 'documentos']);
Route::get('/hospitalizacion-documentos/{documento}/pdf', [HospitalizacionController::class, 'descargarDocumento']);
Route::get('/habitaciones/disponibles', [HospitalizacionController::class, 'habitacionesDisponibles']);
Route::patch('/habitaciones/{habitacion}/estado', [HospitalizacionController::class, 'actualizarEstadoHabitacion']); // nuevo: control manual de limpieza/mantenimiento
Route::apiResource('insumos-estancia', InsumoEstanciaController::class)
    ->parameters(['insumos-estancia' => 'insumoEstancia']);
Route::get('/consentimientos',[ConsentimientoController::class, 'index']);

Route::post(
    '/consentimientos',
    [ConsentimientoController::class, 'store']
);

Route::get(
    '/consentimientos/{id}',
    [ConsentimientoController::class, 'show']
);

Route::get(
    '/consentimientos/{id}/historial',
    [ConsentimientoController::class, 'historial']
);


/*
|--------------------------------------------------------------------------
| Firmas de consentimiento
|--------------------------------------------------------------------------
*/

Route::post(
    '/consentimientos/{id}/firma',
    [ConsentimientoController::class, 'guardarFirma']
);

Route::get(
    '/consentimientos/{id}/firmas/{tipo}/imagen',
    [ConsentimientoController::class, 'firmaImagen']
);


/*
|--------------------------------------------------------------------------
| PDF
|--------------------------------------------------------------------------
*/

Route::get(
    '/consentimientos/{id}/pdf',
    [ConsentimientoController::class, 'pdf']
);


/*
|--------------------------------------------------------------------------
| Adjuntos
|--------------------------------------------------------------------------
*/

Route::post(
    '/consentimientos/{id}/adjuntos',
    [ConsentimientoController::class, 'subirAdjunto']
);

Route::get(
    '/consentimientos/adjuntos/{adjuntoId}',
    [ConsentimientoController::class, 'descargarAdjunto']
);

Route::delete(
    '/consentimientos/adjuntos/{adjuntoId}',
    [ConsentimientoController::class, 'eliminarAdjunto']
);


/*
|--------------------------------------------------------------------------
| Firmas registradas
|--------------------------------------------------------------------------
*/

Route::get(
    '/firmas-registradas',
    [FirmaRegistradaController::class, 'index']
);

Route::post(
    '/firmas-registradas',
    [FirmaRegistradaController::class, 'store']
);

Route::get(
    '/firmas-registradas/{tipo}/{referenciaId}/imagen',
    [FirmaRegistradaController::class, 'imagen']
);

Route::delete(
    '/firmas-registradas/{tipo}/{referenciaId}',
    [FirmaRegistradaController::class, 'destroy']
);


Route::apiResource(
    'habitaciones',
    HabitacionController::class
);

Route::apiResource(
    'instrumentos',
    InstrumentoMedicoController::class
);
Route::get(
    '/consultorio-instrumentos/inventario',
    [ConsultorioInstrumentoController::class, 'inventario']
);
Route::apiResource(
    'consultorio-instrumentos',
    ConsultorioInstrumentoController::class
);


Route::get('/consultorio-instrumentos',[ConsultorioInstrumentoController::class, 'index']);




Route::get(
    '/pagos-doctores',
    [PagoDoctorController::class,'index']
);

Route::post(
    '/pagos-doctores',
    [PagoDoctorController::class,'store']
);

Route::post(
    '/asignar-doctor-consultorio',
    [HorarioDoctorController::class,'store']
);

Route::delete(
    '/pagos-doctores/{id}',
    [PagoDoctorController::class,'destroy']
);

Route::get('/doctores-completo', [DoctorController::class,'listarConUsuario']);

Route::get('/tipos-pago', [TipoPagoDoctorController::class, 'index']);

Route::post('/tipos-pago', [TipoPagoDoctorController::class, 'store']);

Route::delete('/tipos-pago/{id}', [TipoPagoDoctorController::class, 'destroy']);

Route::get('/consultorios', [ConsultorioController::class,'index']);

Route::post('/consultorios', [ConsultorioController::class,'store']);

Route::post('/pagos-doctores', [PagoDoctorController::class, 'store']);
/*Nuevo*/ 


Route::get('/recetas/clinica/catalogos', [RecetaController::class, 'catalogosClinica']);
Route::get('/recetas/clinica/stats', [RecetaController::class, 'statsClinica']);
Route::get('/recetas/clinica', [RecetaController::class, 'todasClinica']);
Route::post('/recetas/clinica', [RecetaController::class, 'enviarReceta']);
Route::post('/recetas/{id}/reenviar-externo', [RecetaController::class, 'reenviarExterno']);
Route::put('/recetas/{id}', [RecetaController::class, 'actualizarEstado']);
Route::get('/almacen/medicamentos', [AlmacenController::class, 'index']);
Route::post('/almacen/medicamentos/importar', [AlmacenController::class, 'importar']);
Route::get('/farmacia/recetas-hoy', [DashboardFarmaciaController::class, 'recetasHoy']);

Route::get('/recetas/paciente/{id}', [ConsultaController::class, 'recetasPorPaciente']);
Route::get('/consulta/paciente/{id}/ultima', [ConsultaController::class, 'ultimaConsultaConReceta']);

Route::get('/citas/paciente/{id}/futuras', [CitaController::class, 'citasFuturas']);
Route::get('/citas/paciente/{id}/pasadas', [CitaController::class, 'citasPasadas']);
Route::get('/citas/hoy', [CitaController::class, 'citasHoy']);
Route::get('/paciente/doctores/{usuarioId}', [CitaController::class, 'getDoctores']);
Route::get('/paciente/doctor/{usuario_id}', [CitaController::class, 'obtenerDoctorPaciente']);
Route::get('/citas/paciente/{paciente_id}', [CitaController::class, 'citasDelDoctorPorPaciente']);
Route::post('/citas/paciente', [CitaController::class, 'storeDesdePaciente']);
Route::get('/tratamientos-largos/{doctor_id}', [ConsultaController::class, 'tratamientosLargos']);
Route::get('/usuario/foto/{nombre}', [UsuarioController::class, 'obtenerFotoUsuario']);

Route::put('/citas/{id}/estado', [CitaController::class, 'cambiarEstado']);
Route::get('/pacientes-doctor/{doctor_id}', [CitaController::class, 'pacientesPorDoctor']);
Route::post('/citas', [CitaController::class, 'store']);
Route::get('/citas-doctor/{doctor_id}', [CitaController::class, 'citasPorDoctor']);

///////////RUTAS MOVIMIENTO INVENTARIO//////////
Route::get('/medicamentosselct', [MedicamentoController::class, 'index']);
Route::get('/proveedores', [DistribuidorController::class, 'proveedores']);
Route::get('/recetas', [RecetaController::class, 'recetas']);
Route::get('/recetas/farmacia', [RecetaController::class, 'index']);
Route::get('/recetas/stats', [RecetaController::class, 'stats']);
Route::get('/movimientos', [MovimientoInventarioController::class, 'index']);
Route::post('/guardarMovimientos', [MovimientoInventarioController::class, 'store']);
///////////RUTAS MOVIMIENTO INVENTARIO//////////


//Dashboard Farmacia
Route::get('/dashboard-farmacia', [DashboardFarmaciaController::class, 'index']);
Route::get('/dashboard-farmacia/imagen/{nombre_imagen}', [DashboardFarmaciaController::class, 'mostrar_imagen_usuario']);

////////especialidades//////////
Route::get('/especialidades', [EspecialidadController::class, 'index']);
Route::post('/especialidades', [EspecialidadController::class, 'store']);
////////especialidades//////////

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/login-rostro', [AuthController::class, 'loginRostro']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

/////medicamentos////////////////
Route::get('/medicamentos', [MedicamentoController::class, 'listado'])->name('index_medicamentos');
Route::get('/medicamentos/formulario/{id?}', [MedicamentoController::class, 'formulario']);
Route::post('/medicamentos/operaciones', [MedicamentoController::class, 'operaciones']);
Route::get('/medicamentos/imagen/{nombre}', [MedicamentoController::class, 'mostrar_imagen']); 
Route::get('/categorias', [MedicamentoController::class, 'categorias']);

/////medicamentos////////////////






//-------------------------------------------prueba farmacias-------------------------------------------------


Route::post('/distribuidores', [DistribuidorController::class, 'addDistribuidor']);
Route::get('/MostrarDistribuidor', [DistribuidorController::class, 'getApiDistribuidor']);
Route::delete('/DeleteDistribuidor/{id}', [DistribuidorController::class, 'deleteDistribuidor']);
Route::get('/distribuidores/select', [DistribuidorController::class, 'getDistribuidoresSelect']);
Route::put("UpdateDistribuidor/{id}",[DistribuidorController::class, "putApiUpdateDistribuidor"]);


//-------------------------------------------prueba Doctores-------------------------------------------------
Route::post('/AltaPaciente', [AltaPacienteController::class, 'addPaciente']);
Route::get('/MostrarPaciente', [AltaPacienteController::class, 'getApiPaciente']);


//-------------------------------------------Consulta--------------------------------------------------------
Route::post('/AddConsulta', [ConsultaController::class, 'addConsulta']);
Route::get('/MostrarConsulta', [ConsultaController::class, 'getApiConsulta']);
Route::post('/finalizar-consulta', [ConsultaController::class, 'finalizarConsulta']);


///erick
Route::get('/consultas/{pacienteId}', [ConsultaController::class, 'getByPaciente']);
use App\Http\Controllers\PerfilController;

Route::post('/perfil/actualizar', [PerfilController::class, 'actualizarPerfil']);

// Obtener notificaciones del usuario
Route::get('/notificaciones/{usuario_id}', [NotificacionesController::class, 'obtenerNotificaciones']);

// Activar / desactivar notificación
Route::post('/notificaciones/toggle', [NotificacionesController::class, 'toggleNotificacion']);

Route::post('/perfil/cambiar-password', [PerfilController::class, 'cambiarPassword']);


Route::get('/perfil/doctor/{usuario_id}', [PerfilController::class, 'obtenerDoctor']);

Route::get('/perfil/{id}', [PerfilController::class, 'obtenerPerfil']);









Route::get('/sesiones-doctores', [SesionDoctorController::class, 'historial']);

Route::get('/doctores',[DoctorController::class,'index']);
Route::post('/doctores',[DoctorController::class,'store']);
Route::put('/doctores/{id}',[DoctorController::class,'update']);
Route::delete('/doctores/{id}',[DoctorController::class,'destroy']);



//->middleware('check.suscripcion');

Route::post('/AddPlanes', [PlanesController::class, 'AddPlanes']);



// Ruta para cargar las cards de los planes en React
Route::get('/Getplanes', [PlanesController::class, 'getPlanes']);
Route::get('/suscripcion-activa', [SuscripcionController::class, 'activa']);

// El cobro con Stripe vive en StripeController (Checkout o PaymentIntent).
Route::post('/add-suscripcion', [SuscripcionController::class, 'AddSuscripcion']);

/*
Route::post('/pacientes', [PacienteController::class, 'store'])
    ->middleware('check.suscripcion');
*/



Route::post('/stripe-session', [StripeController::class, 'crearSesion']);
Route::post('/stripe-webhook', [StripeController::class, 'webhook']);


Route::post('/pago', [StripeController::class, 'pagar']);




Route::post('/medicamentoCaducado', [MedicamentosCaducadosController::class, 'store']);
Route::get('/getcaducados', [MedicamentosCaducadosController::class, 'getCaducados']);


///erick

Route::get('/doctores', [DoctorController::class, 'index']);

Route::get('/especialidades', [DoctorController::class, 'getEspecialidades']);

// Historial global para el módulo de clínicas
Route::get('/clinic/asistencias', [AsistenciaController::class, 'clinicIndex']);

// Acciones de autogestión de asistencia del doctor
Route::post('/asistencias', [AsistenciaController::class, 'stores']);
Route::get('/doctores/{id}/asistencias', [AsistenciaController::class, 'doctorIndex']);




Route::post('/ordenes-compra', [OrdenCompraController::class, 'addOrdenCompra']);
Route::get('/ordenes-compra', [OrdenCompraController::class, 'getOrdenesCompra']);
Route::get('/ordenes-compra/{id}', [OrdenCompraController::class, 'getOrdenCompra']);
Route::delete('/ordenes-compra/{id}', [OrdenCompraController::class, 'deleteOrdenCompra']);

















//-------------------------------------------nuevo-------------------------------------------------
  Route::get('/formatos-consentimiento', [FormatoConsentimientoController::class, 'index']);
    Route::get('/formatos-consentimiento/activos', [FormatoConsentimientoController::class, 'activos']);
    Route::post('/formatos-consentimiento', [FormatoConsentimientoController::class, 'store']);
    Route::get('/formatos-consentimiento/{id}', [FormatoConsentimientoController::class, 'show']);
    Route::put('/formatos-consentimiento/{id}', [FormatoConsentimientoController::class, 'update']);
    Route::patch('/formatos-consentimiento/{id}/estado', [FormatoConsentimientoController::class, 'cambiarEstado']);
    Route::delete('/formatos-consentimiento/{id}', [FormatoConsentimientoController::class, 'destroy']);
 
    // ---- Consentimientos ----
    Route::get('/consentimientos', [ConsentimientoController::class, 'index']);
    Route::post('/consentimientos', [ConsentimientoController::class, 'store']);
    Route::get('/consentimientos/{id}', [ConsentimientoController::class, 'show']);
    Route::post('/consentimientos/{id}/firma', [ConsentimientoController::class, 'guardarFirma']);
    Route::get('/consentimientos/{id}/historial', [ConsentimientoController::class, 'historial']);


    Route::get('/expediente-archivos/paciente/{id}', [ExpedienteArchivoController::class, 'porPaciente']);
Route::post('/expediente-archivos', [ExpedienteArchivoController::class, 'store']);
Route::delete('/expediente-archivos/{id}', [ExpedienteArchivoController::class, 'destroy']);



Route::post('/reporte-habitacion', [ReporteHabitacionController::class, 'postApiAddRegistro']);
Route::get('/reportes-completo', [ReporteHabitacionController::class, 'postApiGetRegistros']);
Route::put(
    '/reporte-habitacion/{id}/status',
    [ReporteHabitacionController::class, 'actualizarStatus']
);

Route::get('/superset/guest-token', [SupersetController::class, 'guestToken']);