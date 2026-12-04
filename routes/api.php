<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DirectorCarrerasController;
use App\Http\Controllers\InformacionPersonal_DController;
use App\Http\Controllers\PeiController;
use App\Http\Controllers\Subsistemas_peiController;
use App\Http\Controllers\Politicas_peiController;
use App\Http\Controllers\Objetivos_peiController;
use App\Http\Controllers\PlandneController;
use App\Http\Controllers\Obj_pol_plandneController;
use App\Http\Controllers\Politicas_plandneController;
use App\Http\Controllers\Invi_proyectosController;
use App\Http\Controllers\InformacionPersonalController;
use App\Http\Controllers\Agenda_ODSController;
use App\Http\Controllers\ODSController;
use App\Http\Controllers\Invi_dom_humaController;
use App\Http\Controllers\Invi_linea_investigaController;
use App\Http\Controllers\Invi_sub_linea_invesController;
use App\Http\Controllers\SubAreaUnescoController;
use App\Http\Controllers\Zona_planificacionController;
use App\Http\Controllers\PraempresaController;
use App\Http\Controllers\Invi_convocatoriaController;
use App\Http\Controllers\Invi_grupos_investigacionController;
use App\Http\Controllers\DepartamentoController;
use App\Http\Controllers\Invi_tip_proyectController;
use App\Http\Controllers\Invi_equipo_rolesController;
use App\Http\Controllers\Invi_equipo_departController;
use App\Http\Controllers\Invi_responsableController;
use App\Http\Controllers\DepartamentoDetalleController;
use App\Http\Controllers\Invi_programaController;
use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\InviDetalleIntegranteController;
use App\Http\Controllers\Invi_normativasController;
use App\Http\Controllers\Invi_tipos_normativasController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::prefix('inves')->group(function () {
    Route::get('getFotoDocente/{ci}', [InformacionPersonal_DController::class, 'getFotografia']);
    Route::get('getFotoEmpresa/{ci}', [PraempresaController::class, 'getFotografia']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('2fa/webauthn/register-options', [AuthController::class, 'webauthnRegisterOptions']);
    Route::post('2fa/webauthn/register-verify', [AuthController::class, 'webauthnRegisterVerify']);
    Route::post('2fa/webauthn/login-options', [AuthController::class, 'webauthnLoginOptions']);
    Route::post('2fa/webauthn/login-verify', [AuthController::class, 'webauthnLoginVerify']);
    Route::post('2fa/totp/setup', [AuthController::class, 'totpSetup']);
    Route::post('2fa/totp/verify', [AuthController::class, 'totpVerify']);
    //Definición de endpoint para obtener a los directores de proyectos Investigacion
    Route::get('getDirectoresProyectosInvestigacion', [Invi_proyectosController::class, 'getDirectoresProyectosInvestigacion']);
    //Definición de endpoint para obtener a los subdirectores de proyectos de Investigacion
    Route::get('getSubdirectoresProyectosInvestigacion', [Invi_proyectosController::class, 'getSubDireProyectosInvestigacion']);
    //Definición de endpoint para obtener a los docentes de proyectos de Investigacion
    Route::get('getDocentesProyectosInvestigacion', [Invi_proyectosController::class, 'getDocentesProyectosInvestigacion']);
    //Definición de endpoint para obtener a los estudiantes de proyectos de Investigacion
    Route::get('getEstudiantesProyectosInvestigacion', [Invi_proyectosController::class, 'getEstProyectosInvestigacion']);
    //Definición de endpoint para obtener a los proyectos de Investigacion
    Route::get('getProyectosInvestigacionInfo', [Invi_proyectosController::class, 'getProyectosInvestigacionInfo']);
    //Definición de enndpoint para obtener a los directores de carreras
    Route::get('getDirectoresCarreras', [DirectorCarrerasController::class, 'getCarrerasDirectores']);
    Route::middleware('auth:api,docente,estudiante')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('logout', [AuthController::class, 'logout'])->name('logout');
        Route::apiResource("directorescarr", DirectorCarrerasController::class);
        /**Apis PEI */
        //Definición de endpoint para el recurso Pei, perimitiendo operaciones CRUD
        Route::apiResource("pei", PeiController::class);
        //Definición de la ruta endpoint para habilitar un pei
        Route::delete('habilitar_pei/{id}', [PeiController::class, 'habilitar']);
        //Definición de la ruta endpoint para deshabilitar un pei
        Route::delete('inhabilitar_pei/{id}', [PeiController::class, 'destroy']);
        //Definición de la ruta endpoint para subir un archivo
        Route::post('subir_archivo_pei', [PeiController::class, 'uploadArchivo']);
        //Definición de la ruta endpoint para ver un archivo
        Route::get('ver-archivo-pei', [PeiController::class, 'verArchivoPei']);
        //Definición de la ruta endpoint para eliminar un archivo
        Route::post('eliminar_archivo', [PeiController::class, 'deleteArchivo']);
        //Definición de la ruta endpoint para el recurso Subsistemas_pei, perimitiendo operaciones CRUD
        Route::apiResource("subsistemas_pei", Subsistemas_peiController::class);
        //Definición de la ruta endpoint para el recurso politicas_pei, perimitiendo operaciones CRUD
        Route::apiResource("politicas_pei", Politicas_peiController::class);
        //Definición de la ruta endpoint para el recurso Objetivos_pei, perimitiendo operaciones CRUD
        Route::apiResource("objetivos_pei", Objetivos_peiController::class);
        Route::get('objetivos_por_pei/{id_pei}', [Objetivos_peiController::class, 'listarPorPei']);
        /**Apis Plandne */
        //Definición de la ruta endpoint para el recurso Plandne, perimitiendo operaciones CRUD
        Route::apiResource("plandne", PlandneController::class);
        //Definicio de endpoint para habilitar un plandne
        Route::delete('habilitar_plandne/{id}', [PlandneController::class, 'habilitar']);
        //Definición de endpoint para deshabilitar un plandne
        Route::delete('inhabilitar_plandne/{id}', [PlandneController::class, 'destroy']);
        //Definición de ruta endpoint para el recurso Obj_pol_plandne, perimitiendo operaciones CRUD
        Route::apiResource("obj_pol_plandne", Obj_pol_plandneController::class);
        //Definición de ruta endpoint para el recurso Politicas_plandne, perimitiendo operaciones CRUD
        Route::apiResource("politicas_plandne", Politicas_plandneController::class);
        //Definición de ruta endpoint para listar las politicas de un plandne
        Route::get('politicas_por_plandne/{id_pladne}', [Politicas_plandneController::class, 'listarPorPlandne']);
        /**
         * API AGENDA ODS
         */
        //Definición de endpoint para el recurso Agenda_ODS, perimitiendo operaciones CRUD
        Route::apiResource("agenda_ods", Agenda_ODSController::class);
        //Definición de endpoint para el recurso ODS, perimitiendo operaciones CRUD
        Route::apiResource("ods", ODSController::class);
        //Denificion de endpoint para habilitar e inhabilitar un Agenda ODS
        Route::delete('habilitar_agenda_ods/{id}', [Agenda_ODSController::class, 'habilitar']);
        Route::delete('inhabilitar_agenda_ods/{id}', [Agenda_ODSController::class, 'destroy']);
        Route::post('subir_archivo_agenda_ods', [Agenda_ODSController::class, 'uploadArchivo']);
        //Definición de la ruta endpoint para eliminar un archivo
        Route::post('eliminar_archivo_agenda_ods', [Agenda_ODSController::class, 'deleteArchivo']);
        //Definición de ruta para obtener los anexos de una agenda ods
        Route::get('ver-agenda-ods', [Agenda_ODSController::class, 'verAnexo']);
        /**
         * API DOMINIO HUMANISTICO
         */
        //Definción del recurso Dominio Humano, perimitiendo operaciones CRUD
        Route::apiResource("invi_dom_huma", Invi_dom_humaController::class);
        /**
         * API Programas
         */
        //Definción del recurso Programas, perimitiendo operaciones CRUD
        Route::apiResource("invi_programa", Invi_programaController::class);
        //Definición de endpoint para habilitar Programas
        Route::delete('habilitar_programa/{id}', [Invi_programaController::class, 'habilitar']);
        //Definición de endpoint para deshabilitar Programas
        Route::delete('inhabilitar_programa/{id}', [Invi_programaController::class, 'destroy']);
        /**
         * API INVESTIGACIÓN
         */
        //Definición del recurso Línea de Investigación, perimitiendo operaciones CRUD
        Route::apiResource("invi_linea_investiga", Invi_linea_investigaController::class);
        //Definición de endpoint para habilitar una línea de investigación
        Route::delete('habilitar_linea_investiga/{id}', [Invi_linea_investigaController::class, 'habilitar']);
        //Definición de endpoint para deshabilitar una línea de investigación
        Route::delete('inhabilitar_linea_investiga/{id}', [Invi_linea_investigaController::class, 'destroy']);
        //Definición de endpoint para obtener las facultades de una sede
        Route::get('getFacultades', [Invi_linea_investigaController::class, 'getFacultades']);
        //Definición de endpoint para obtener las carreras de una facultad
        Route::get('getCarreras/{idfacultad}', [Invi_sub_linea_invesController::class, 'getCarrerasPorFacultad']);
        //Definición de endpoint para obtener las sublineas de una línea de investigación
        Route::get('getSublineas/{id_lin_investiga}', [Invi_sub_linea_invesController::class, 'getSublineasPorLinea']);
        Route::get('getSublineasopcio/{id_lin_investiga}', [Invi_sub_linea_invesController::class, 'getObciSublineasPorLinea']);
        //Definición de recurso para las sublineas de una línea de investigación
        Route::apiResource("invi_sub_linea_inves", Invi_sub_linea_invesController::class);
        /**
         * API UNESCO
         */
        //Definición para obtener las Subareas de UNESCO
        Route::get('getSubareas', [SubAreaUnescoController::class, 'index']);
        /**
         * API ZONA DE PLANIFICACIÓN
         */
        //Definición de recurso para las zonas de planificación, perimitiendo operaciones CRUD
        Route::apiResource("zona_planificacion", Zona_planificacionController::class);
        //Definición de endpoint para obtener las provincias
        Route::get('getProvincias', [Zona_planificacionController::class, 'getProvincias']);
        //Definición de endpoint para obtener las provincias asignadas a una zona de planificación
        Route::get('getProvinciasPorZona/{id_zona_plan}', [Zona_planificacionController::class, 'getProvinciasPorZona']);
        //Definición de endpoint para guardar las provincias asignadas a una zona de planificación
        Route::post('guardarProvincias', [Zona_planificacionController::class, 'guardarProvincias']);

        /**
         * API EMPRESAS
         */
        //Definiciónd del recurso Empresa, perimitiendo operaciones CRUD
        Route::apiResource("empresa", PraempresaController::class);
        //Definición de endpoint para subir un archivo
        Route::post('subir_archivo', [PraempresaController::class, 'uploadArchivo']);
        //Definición de endpoint para obtener los anexos de una empresa
        Route::get('ver-archivo-empresa', [PraempresaController::class, 'verArchivoEmpresa']);
        //Definición de endpoint para habilitar un empresa
        Route::delete('habilitar_empresa/{id}', [PraempresaController::class, 'habilitar']);
        //Definición de endpoint para inhabilitar un empresa
        Route::delete('inhabilitar_empresa/{id}', [PraempresaController::class, 'destroy']);
        //Definición de endpoint para buscar una empresa
        Route::get('buscar_empresa', [PraempresaController::class, 'buscarEmpresa']);
        Route::get('buscar_red', [PraempresaController::class, 'buscarRed']);
        //Definición de endpoint para obtener los paises
        Route::get('getPais', [PraempresaController::class, 'getPais']);
        /**
         * --------------------------------------------------------------------------
         * Rutas de Gestión de Convocatorias (Invi_convocatoriaController)
         * --------------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones CRUD estandarizadas, gestión de estados (activación/desactivación)
         * y carga de archivos adjuntos al servidor.
         */
        // Registra de forma automática los endpoints CRUD para la API (index, store, show, update, destroy)
        Route::apiResource("invi_convocatoria", Invi_convocatoriaController::class);
        //Definición de endpoint para habilitar una convocatoria
        Route::delete('habilitar_convocatoria/{id}', [Invi_convocatoriaController::class, 'habilitar']);
        //Definición de endpoint para inhabilitar una convocatoria
        Route::delete('inhabilitar_convocatoria/{id}', [Invi_convocatoriaController::class, 'destroy']);
        //Definición de endpoint para subir un archivo
        Route::post('subir_archivo_convocatoria', [Invi_convocatoriaController::class, 'uploadArchivo']);
        //Definición de endpoint para obtener los anexos de una convocatoria
        Route::get('ver-archivo-convocatoria', [Invi_convocatoriaController::class, 'verArchivoConvocatoria']);
        //Definición de endpoint para listar convocatorias
        Route::get('listar_convocatorias', [Invi_convocatoriaController::class, 'listconvocatoria']);

         /**
         * --------------------------------------------------------------------------
         * Rutas de Gestión de Normativas (Invi_normativasController)
         * --------------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones CRUD estandarizadas, un endpoint para habilitar, inhabilitar registros y subir archivos adjuntos.
         */
        // Registra de forma automática los endpoints CRUD para la API (index, store, show, update, destroy)
        Route::apiResource("invi_normativas", Invi_normativasController::class);
        //Endpoint para habilitar una normativa
        Route::delete('habilitar_normativa/{id}', [Invi_normativasController::class, 'habilitar']);
        //Endpoint para inhabilitar una normativa
        Route::delete('inhabilitar_normativa/{id}', [Invi_normativasController::class, 'destroy']);
        //Endpoint para subir el archivo
        Route::post('subir_archivo_normativa', [Invi_normativasController::class, 'uploadArchivo']);
        //Endpoint para visualizar el archivo
        Route::get('ver-archivo-normativa', [Invi_normativasController::class, 'verArchivoNormativa']);

         /**
         * --------------------------------------------------------------------------
         * Rutas de Gestión de Tipos de Normativas (Invi_tipos_normativasController)
         * --------------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones CRUD estandarizadas..
         */
        // Registra de forma automática los endpoints CRUD para la API (index, store, show, update)
        Route::apiResource("invi_tipos_normativas", Invi_tipos_normativasController::class);
        //Endpoint para habilitar un tipo de normativa
        Route::delete('habilitar_tipo_normativa/{id}', [Invi_tipos_normativasController::class, 'habilitar']);
        //Endpoint para inhabilitar un tipo de normativa
        Route::delete('inhabilitar_tipo_normativa/{id}', [Invi_tipos_normativasController::class, 'destroy']);

        /**
         * --------------------------------------------------------------------------
         * Rutas de Gestión de Departamentos (DepartamentoController)
         * --------------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones para obtener la lista de departamentos y para obtener
         * la información de un departamento específico.
         * 
         */
        //Definición de endpoint para obtener la lista de departamentos
        Route::get('listar_departamentos', [DepartamentoController::class, 'index']);
        //Definición de endpint para obtener a un docente por su cédula
        Route::get('getDocente/{cedula}', [InformacionPersonal_DController::class, 'getDocente']);
        Route::get('getalldoce/{cedula}', [InformacionPersonal_DController::class, 'getAllDocente']);

        /**
         * --------------------------------------------------------------------------
         * Rutas de Gestión de Tipos de Proyectos (Invi_tip_proyectController)
         * --------------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones CRUD estandarizadas
         */
        Route::apiResource("invi_tipo_proyecto", Invi_tip_proyectController::class);
        //Definición de ruta endpoint para el recurso Invi_proyectos, perimitiendo operaciones CRUD
        Route::apiResource("invi_proyectos", Invi_proyectosController::class);
        //Definición de endpoint para obtener datos para el modal de edición de proyectos
        Route::get('getEdicionDatos/{id}', [Invi_proyectosController::class, 'getEdicionDatos']);
        Route::get('getDirectoresIndProyectosInvestigacion/{id}', [Invi_proyectosController::class, 'getDirectoresiNDProyectosInvestigacion']);
        Route::get('getSubDirectoresIndProyectosInvestigacion/{id}', [Invi_proyectosController::class, 'getSubDireIndProyectosInvestigacion']);
        Route::get('getDocentesIndProyectosInvestigacion/{id}', [Invi_proyectosController::class, 'getDocentesIndProyectosInvestigacion']);
        Route::get('getEstudiantesIndProyectosInvestigacion/{id}', [Invi_proyectosController::class, 'getEstIndvProyectosInvestigacion']);
        Route::get('getResponsablesIndInfo/{id}', [Invi_responsableController::class, 'getResponsablesIndInfo']);
        Route::get('getdirectinv', [Invi_equipo_departController::class, 'getDirectorInfo']);
        Route::get('getvicerect', [Invi_equipo_departController::class, 'getViceRecInfo']);
        Route::get('getCarrerasFacultad/{idfacultad}', [DirectorCarrerasController::class, 'ObtCarrerasFacultad']);
        Route::get('obtnercarreraindv/{id}', [DirectorCarrerasController::class, 'obtnercarreraindv']);

        /**
         * --------------------------------------------------------------------------
         * Rutas de Gestión de Roles del equipo de INVESTIGACIÓN (Invi_equipo_rolesController)
         * --------------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones CRUD estandarizadas
         */

        //Definición de recurso para el Equipo de Roles, perimitiendo operaciones CRUD
        Route::apiResource("invi_equipo_roles", Invi_equipo_rolesController::class);
        //Definición de endpoint para habilitar un Equipo de Roles
        Route::delete('habilitar_equipo_roles/{id}', [Invi_equipo_rolesController::class, 'habilitar']);
        //Definición de endpoint para inhabilitar un Equipo de Roles
        Route::delete('inhabilitar_equipo_roles/{id}', [Invi_equipo_rolesController::class, 'destroy']);

        /**
         * --------------------------------------------------------------------------
         * Rutas de Gestión equipo de INVESTIGACIÓN (Invi_equipo_departController)
         * --------------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones CRUD estandarizadas
         */
        //Definición de recurso para el Equipo de Departamento, perimitiendo operaciones CRUD
        Route::apiResource("invi_equipo_depart", Invi_equipo_departController::class);
        //Definición de endpoint para habilitar un Equipo de Departamento
        Route::delete('habilitar_equipo_depart/{id}', [Invi_equipo_departController::class, 'habilitar']);
        //Definición de endpoint para inhabilitar un Equipo de Departamento
        Route::delete('inhabilitar_equipo_depart/{id}', [Invi_equipo_departController::class, 'destroy']);
        //Definición de endpoint para obtener los roles INVESTIGACIÓN
        Route::get('getRolesInvestigacion', [Invi_equipo_departController::class, 'getRolesInvestigacion']);
        //Definición de endpoint para subir un archivo
        Route::post('subir_archivo_quipoinves', [Invi_equipo_departController::class, 'uploadArchivo']);
        //Definición de endpoint para obtener el archivo del equipo de investigación
        Route::get('ver-equipo-invest', [Invi_equipo_departController::class, 'verArchivoEquipo']);
        /**
         * * --------------------------------------------------------------------------
         * Rutas de Gestión de Detalle de Departamentos (DepartamentoDetalleController)
         * --------------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones para obtener la lista de detalle de departamentos específicos,
         * Incluye creacion, actualizacion y eliminacion del detalle de un depatamento específico
         */
        // Registra de forma automática los endpoints CRUD para la API (index, store, show, update, destroy)
        Route::apiResource("detalle_departamentos", DepartamentoDetalleController::class);
        Route::delete('elimi_detalle_departamentos/{id}', [DepartamentoDetalleController::class, 'destroy']);

        /**
         * --------------------------------------------------------------------------
         * Rutas de Gestión Responsables de Investigación (Invi_responsableController)
         * --------------------------------------------------------------------------
         * Los endpoints aquí son de tipo: API Resource el cual permite la creación (post), 
         * lectura (get), actualización (put) y eliminación (delete) de recursos.
         * Y un endpoint de tipo delete que permite la habilitación (habilitar) y inhabilitación (inhabilitar) de registros.
         */
        //Definición de endpoint para obtener información de los responsables de INVESTIGACIÓN
        Route::get('getResponsablesInfo', [Invi_responsableController::class, 'getResponsablesInfo']);

        Route::apiResource("invi_responsable", Invi_responsableController::class);
        //Definición de endpoint para habilitar un Responsible
        Route::delete('habilitar_responsable/{id}', [Invi_responsableController::class, 'habilitar']);
        //Definición de endpoint para inhabilitar un Responsible
        Route::delete('inhabilitar_responsable/{id}', [Invi_responsableController::class, 'destroy']);
        //Definición de endpoint para subir un archivo
        Route::post('subir_archivo_responsable', [Invi_responsableController::class, 'uploadArchivo']);
        //Definición de endpoint para obtener los anexos de los responsables de investigación por facultad
        Route::get('ver-anexo-responsable', [Invi_responsableController::class, 'verArchivoResponsable']);
        Route::post('uploadArchivoInstitucion', [Invi_proyectosController::class, 'uploadArchivoInstitucion']);
        //Definición de endpoint para obtener las facultades de Investigacion
        Route::get('getFacultadesInvestigacion', [Invi_responsableController::class, 'getFacultadesInvestigacion']);
        Route::get('getResponsablesIndInfo/{id}', [Invi_responsableController::class, 'getResponsablesIndInfo']);

        //definción de ruta para el catalogo de integrantes
        Route::get('catalogos-integrantes', [Invi_proyectosController::class, 'catalogos']);
        Route::put('actualizar-integrante/{id}', [Invi_proyectosController::class, 'actualizarIntegrante']);
        //Definición de la ruta para buscar integrantes
        Route::get('buscar-integrantes', [Invi_proyectosController::class, 'buscarIntegrante']);
        //Definición de la ruta para inhabilitar un integrante
        Route::post('inhabilitar-integrante', [Invi_proyectosController::class, 'inhabilitar']);
        //Definición de la ruta para reemplazar un integrante
        Route::post('reemplazar-integrante', [Invi_proyectosController::class, 'reemplazarIntegrante']);
        //Definicion para obtener foto del estudiante
        Route::get('getFoto/{ci}', [InformacionPersonalController::class, 'getFoto']);
        //Definicion para obtener la foto del docente

        //Definición de ruta para subir un archivo
        Route::post('subir_archivo_anexo', [Invi_proyectosController::class, 'uploadArchivo']);
        //Definición de ruta para subir un archivo
        Route::post('subir_archivo_anexo_darbaja', [Invi_proyectosController::class, 'uploadArchivoDarBaja']);
        //Definición de ruta para obtener los anexos de integrantes de un proyecto
        Route::get('ver-anexo-integrante/{ci}/{filename}', [Invi_proyectosController::class, 'verAnexoIntegrante']);
        //Definición de ruta para obtener los anexos baja de integrantes  de un proyecto
        Route::get('ver-anexo-bajas-integrante/{ci}/{filename}', [Invi_proyectosController::class, 'verAnexoBajasIntegrante']);
        //Definición de ruta para obtener los anexos de un proyecto
        Route::get('ver-evidencia-proyecto/{codigoProyecto}/{filename}', [Invi_proyectosController::class, 'verEvidenciaProyecto']);
        
        //Definición de ruta para subir la evidencia del proyecto
        Route::post('subir_pdf_proyecto', [Invi_proyectosController::class, 'uploadPDFProyectArchivo']);
        //Definición de endpoint para guardar/reemplazar un integrante (modo nuevo o reemplazo)
        Route::post('integrantes/guardar', [Invi_proyectosController::class, 'guardarCambios']);
        //Definción de endpoint para obtener los grupos de investigación de un proyecto
        Route::get('proyectos/{id}/grupos', [Invi_proyectosController::class, 'getGruposProyecto']);
        //Definición de endpoint para generar un reporte de participantes en formato CACES
        Route::get('proyectos/{id}/exportar-caces', [Invi_proyectosController::class, 'exportarParticipantesCACES']);
        Route::get('proyectos/exportar-caces-general', [Invi_proyectosController::class, 'exportarParticipantesCACESGeneral']);
        Route::get('proyectos/exportar-caces-presupuesto', [Invi_proyectosController::class, 'exportarPresupuestoCACESGeneral']);
        Route::get('proyectos/exportar-caces-proyectos', [Invi_proyectosController::class, 'exportarProyectosCACES']);
        //Definición de endpoint para asignar un grupo de investigación a un integrante de un proyecto
        Route::post('integrantes/asignar-grupo', [Invi_proyectosController::class, 'asignarGrupoIntegrantes']);
        //Definición de endpoint para obtener las estadísticas de proyectos y integrantes
        Route::get('dashboard/stats', [Invi_proyectosController::class, 'getStats']);
        //Definición de endpoint para obtener la foto del docente

        /**
         * ----------------------------------------------------------------------
         * Rutas de Gestión de Bitácora (BitacoraController)
         * ----------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones para obtener la lista de bitácoras y para obtener
         * la información de una bitácora específica.
         */
        //Definición de endpoint para obtener las acciones de la bitácora de investigación
        Route::get('bitacora-investigacion/{identificador}', [BitacoraController::class, 'obtenerBitacoraInvestigacion']);

        /**
         * ----------------------------------------------------------------------
         * Rutas de Gestión de Grupos de Investigación (Invi_grupos_investigacionController)
         * ----------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         * Incluye operaciones CRUD estandarizadas, gestión de estados (activación/desactivación)
         * 
         */
        //Definición de recurso para los Grupos de Investigación, perimitiendo operaciones CRUD
        Route::apiResource("invi_grupos_investigacion", Invi_grupos_investigacionController::class);
        //Definición de endpoint para habilitar un Grupo de Investigación
        Route::delete('habilitar_grupo_investigacion/{id}', [Invi_grupos_investigacionController::class, 'habilitar']);
        //Definición de endpoint para inhabilitar un Grupo de Investigación
        Route::delete('inhabilitar_grupo_investigacion/{id}', [Invi_grupos_investigacionController::class, 'destroy']);
        /**
         * ----------------------------------------------------------------------
         * Rutas de Gestión de Los integrantes de los proyectos de investigación (Invi_deta_inteController)
         * ----------------------------------------------------------------------
         * Define los puntos de acceso (endpoints) para el ciclo de vida del recurso.
         */
        Route::get('invi_detalle_integrante', [InviDetalleIntegranteController::class, 'index']);
    });
}); 

//Route::get('/',[AuthController::class,'unauthorized'])->name('login');
