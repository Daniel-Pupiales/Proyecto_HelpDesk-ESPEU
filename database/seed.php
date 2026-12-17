<?php

declare(strict_types=1);

/**
 * Script de carga de datos semilla (usuarios, técnicos, 12 activos con QR y 18 tickets con SLA y documentos anidados).
 * Ejecutar desde CLI: php database/seed.php
 */

require_once dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/config/app.php';
require_once __DIR__ . '/init_indexes.php';

use App\Config\DatabaseConnection;
use App\Models\BaseModel;
use App\Services\QrService;
use App\Services\SlaService;
use MongoDB\BSON\ObjectId;

try {
    $db = DatabaseConnection::getDatabase();
    $usuariosCol = $db->selectCollection('usuarios');
    $activosCol = $db->selectCollection('activos');
    $ticketsCol = $db->selectCollection('tickets');

    // Limpiar colecciones previas para una carga semilla limpia
    $ticketsCol->deleteMany([]);
    $activosCol->deleteMany([]);
    $usuariosCol->deleteMany([]);

    $now = new DateTimeImmutable('now');
    $nowUtc = BaseModel::toUtcDateTime($now);
    $demoPassword = password_hash('espe123', PASSWORD_BCRYPT);

    // 1. Insertar Usuarios (4 Administrador/Técnico + 2 Usuario Final)
    $usersSeed = [
        [
            '_id' => new ObjectId(),
            'nombre' => 'Daniel Pupiales',
            'email' => 'admin.ti@espeu.edu.ec',
            'password_hash' => $demoPassword,
            'rol' => 'admin_tecnico',
            'departamento' => 'Dirección de TI - Soporte Técnico',
            'especialidad' => 'Infraestructura, Redes y Servidores',
            'telefono' => '0991001001',
            'activo' => true,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ],
        [
            '_id' => new ObjectId(),
            'nombre' => 'Jackeline Rodriguez',
            'email' => 'jackeline.tecnico@espeu.edu.ec',
            'password_hash' => $demoPassword,
            'rol' => 'admin_tecnico',
            'departamento' => 'Soporte Técnico Campus Matriz',
            'especialidad' => 'Laptops, Estaciones de Trabajo y SO',
            'telefono' => '0991001002',
            'activo' => true,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ],
        [
            '_id' => new ObjectId(),
            'nombre' => 'Daniel Andres',
            'email' => 'andres.tecnico@espeu.edu.ec',
            'password_hash' => $demoPassword,
            'rol' => 'admin_tecnico',
            'departamento' => 'Soporte Técnico Aulas y Labs',
            'especialidad' => 'Proyectores, Impresoras y Periféricos',
            'telefono' => '0991001003',
            'activo' => true,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ],
        [
            '_id' => new ObjectId(),
            'nombre' => 'Jackeline Nicole',
            'email' => 'nicole.inactivo@espeu.edu.ec',
            'password_hash' => $demoPassword,
            'rol' => 'admin_tecnico',
            'departamento' => 'Soporte Técnico Campus Matriz',
            'especialidad' => 'Soporte General (Inactiva)',
            'telefono' => '0991001004',
            'activo' => false,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ],
        [
            '_id' => new ObjectId(),
            'nombre' => 'Darwin Arias',
            'email' => 'docente@espeu.edu.ec',
            'password_hash' => $demoPassword,
            'rol' => 'usuario_final',
            'departamento' => 'Departamento de Ciencias de la Computación',
            'especialidad' => '',
            'telefono' => '0992002001',
            'activo' => true,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ],
        [
            '_id' => new ObjectId(),
            'nombre' => 'Alpa Cino',
            'email' => 'estudiante@espeu.edu.ec',
            'password_hash' => $demoPassword,
            'rol' => 'usuario_final',
            'departamento' => 'Laboratorio de Redes y Electrónica',
            'especialidad' => '',
            'telefono' => '0992002002',
            'activo' => true,
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ],
    ];

    $usuariosCol->insertMany($usersSeed);
    echo '[OK] ' . count($usersSeed) . " usuarios insertados.\n";

    // 2. Insertar 12 Activos Tecnológicos y generar sus QR PNG reales
    $qrService = new QrService();
    $assetsRaw = [
        ['ACT-LAB01-001', 'Laptop Dell Latitude 5430 #01', 'Laptops', 'Dell', 'Latitude 5430', 'DL5430-2026-001', 'Laboratorio Cómputo A-101', 'Operativo'],
        ['ACT-LAB01-002', 'Laptop HP ProBook 450 G9 #02', 'Laptops', 'HP', 'ProBook 450 G9', 'HP450G9-2026-002', 'Laboratorio Cómputo A-101', 'Con Falla'],
        ['ACT-DOC02-003', 'Laptop Lenovo ThinkPad T14', 'Laptops', 'Lenovo', 'ThinkPad T14 Gen 3', 'LNT14-2026-003', 'Sala de Docentes Bloque B', 'Operativo'],
        ['ACT-IMP01-004', 'Impresora Multifunción HP LaserJet Pro', 'Impresoras', 'HP', 'LaserJet Pro MFP M428fdw', 'HPLJ428-2026-004', 'Secretaría Académica Bloque A', 'En Mantenimiento'],
        ['ACT-IMP02-005', 'Impresora Epson EcoTank L6270', 'Impresoras', 'Epson', 'EcoTank L6270', 'EP6270-2026-005', 'Coordinación TI Piso 2', 'Operativo'],
        ['ACT-PRO01-006', 'Proyector Epson PowerLite X49', 'Proyectores', 'Epson', 'PowerLite X49', 'EPX49-2026-006', 'Aula Magna B-201', 'Con Falla'],
        ['ACT-PRO02-007', 'Proyector BenQ MW560', 'Proyectores', 'BenQ', 'MW560', 'BQ560-2026-007', 'Aula Posgrado C-304', 'Operativo'],
        ['ACT-SWI01-008', 'Switch Cisco Catalyst 2960-X 48P', 'Switches', 'Cisco', 'Catalyst 2960-X', 'CSC2960-2026-008', 'Rack Principal DataCenter', 'Operativo'],
        ['ACT-SWI02-009', 'Switch Aruba Instant On 1930 24G', 'Switches', 'HPE Aruba', 'Instant On 1930', 'AR1930-2026-009', 'Rack Laboratorio Redes A-204', 'En Mantenimiento'],
        ['ACT-OTR01-010', 'UPS APC Smart-UPS 3000VA', 'Otros dispositivos tecnológicos', 'APC', 'SMT3000RM2U', 'APC3000-2026-010', 'Rack Principal DataCenter', 'Operativo'],
        ['ACT-OTR02-011', 'Punto de Acceso Ubiquiti UniFi U6 Pro', 'Otros dispositivos tecnológicos', 'Ubiquiti', 'UniFi U6 Pro', 'UBU6P-2026-011', 'Biblioteca Central Piso 1', 'Con Falla'],
        ['ACT-LAB02-012', 'Laptop Asus ExpertBook B1', 'Laptops', 'Asus', 'ExpertBook B1502', 'ASB1502-2026-012', 'Laboratorio Software A-105', 'Operativo'],
    ];

    $assetsSeed = [];
    foreach ($assetsRaw as $idx => $a) {
        $qrInfo = $qrService->generateForAsset($a[0], $a[0]);
        $regDate = BaseModel::toUtcDateTime($now->modify('-' . (30 - $idx) . ' days'));
        $assetsSeed[] = [
            '_id' => new ObjectId(),
            'codigo' => $a[0],
            'nombre' => $a[1],
            'categoria' => $a[2],
            'marca' => $a[3],
            'modelo' => $a[4],
            'numero_serie' => $a[5],
            'ubicacion' => $a[6],
            'estado' => $a[7],
            'qr_contenido' => $qrInfo['qr_contenido'],
            'qr_imagen_path' => $qrInfo['qr_imagen_path'],
            'fecha_registro' => $regDate,
            'updated_at' => $nowUtc,
        ];
    }

    $activosCol->insertMany($assetsSeed);
    echo '[OK] ' . count($assetsSeed) . " activos insertados y códigos QR generados.\n";

    // Helpers de referencia para armar los 18 tickets
    $carlos = $usersSeed[0];
    $lucia = $usersSeed[1];
    $javier = $usersSeed[2];
    $maria = $usersSeed[4];
    $mateo = $usersSeed[5];

    // Definición de 18 tickets realistas con distintos estados, fechas, prioridades y SLA
    $ticketSpecs = [
        // 1. Abierto Crítica dentro de tiempo (hace 30 min)
        [
            'titulo' => 'Caída intermitente de enlaces en puerto troncal',
            'descripcion' => 'Los puertos 12 al 24 pierden conectividad cada 10 minutos en el laboratorio de redes.',
            'prioridad' => 'Crítica',
            'estado' => 'Abierto',
            'activo' => $assetsSeed[8],
            'solicitante' => $mateo,
            'tecnico' => $carlos,
            'creado_offset' => '-30 minutes',
            'resuelto_offset' => null,
            'comentarios' => [
                [$carlos, 'Se revisa monitoreo SNMP inicial para aislar el bucle en capa 2.', '-15 minutes'],
            ],
        ],
        // 2. En Proceso Alta próximo a vencer (hace 3h 20m de 4h -> amarillo!)
        [
            'titulo' => 'Proyector no detecta señal HDMI en Aula Magna',
            'descripcion' => 'Durante la clase magistral el proyector enciende pero muestra pantalla azul sin señal HDMI.',
            'prioridad' => 'Alta',
            'estado' => 'En Proceso',
            'activo' => $assetsSeed[5],
            'solicitante' => $maria,
            'tecnico' => $javier,
            'creado_offset' => '-200 minutes',
            'resuelto_offset' => null,
            'comentarios' => [
                [$javier, 'En sitio probando cableado HDMI y puerto VGA de respaldo.', '-90 minutes'],
            ],
        ],
        // 3. Abierto Crítica vencido (hace 3h de 2h -> rojo!)
        [
            'titulo' => 'Access Point biblioteca sin emisión SSID institucional',
            'descripcion' => 'Estudiantes reportan pérdida total de Wi-Fi en el ala norte de la biblioteca.',
            'prioridad' => 'Crítica',
            'estado' => 'Abierto',
            'activo' => $assetsSeed[10],
            'solicitante' => $mateo,
            'tecnico' => null,
            'creado_offset' => '-3 hours',
            'resuelto_offset' => null,
            'comentarios' => [],
        ],
        // 4. En Proceso Media dentro de tiempo (hace 2h de 12h -> verde)
        [
            'titulo' => 'Atasco recurrente en bandeja de impresión Dúplex',
            'descripcion' => 'La impresora de Secretaría detiene la impresión al girar la hoja en modo doble cara.',
            'prioridad' => 'Media',
            'estado' => 'En Proceso',
            'activo' => $assetsSeed[3],
            'solicitante' => $maria,
            'tecnico' => $javier,
            'creado_offset' => '-2 hours',
            'resuelto_offset' => null,
            'comentarios' => [
                [$javier, 'Se realiza limpieza de rodillos de alimentación y revisión de fusor.', '-1 hour'],
            ],
        ],
        // 5. En Proceso Baja próximo a vencer (hace 20h de 24h -> amarillo)
        [
            'titulo' => 'Actualización de compiladores y Docker en estación de lab',
            'descripcion' => 'Se requiere actualizar JDK 21 y herramientas de virtualización para prácticas.',
            'prioridad' => 'Baja',
            'estado' => 'En Proceso',
            'activo' => $assetsSeed[0],
            'solicitante' => $maria,
            'tecnico' => $lucia,
            'creado_offset' => '-20 hours',
            'resuelto_offset' => null,
            'comentarios' => [
                [$lucia, 'Descargando paquetes aprobados en imagen institucional.', '-4 hours'],
            ],
        ],
        // 6. Abierto Media vencido (hace 16h de 12h -> rojo)
        [
            'titulo' => 'Pantalla parpadea al mover la bisagra de la laptop',
            'descripcion' => 'Posible falso contacto en cable flex de video al abrir la tapa.',
            'prioridad' => 'Media',
            'estado' => 'Abierto',
            'activo' => $assetsSeed[1],
            'solicitante' => $mateo,
            'tecnico' => $lucia,
            'creado_offset' => '-16 hours',
            'resuelto_offset' => null,
            'comentarios' => [],
        ],
        // 7. Resuelto Alta cumplido (semana actual)
        [
            'titulo' => 'Error de controlador de red Ethernet tras actualización',
            'descripcion' => 'El equipo perdió conectividad cableada luego del reinicio automático.',
            'prioridad' => 'Alta',
            'estado' => 'Resuelto',
            'activo' => $assetsSeed[2],
            'solicitante' => $maria,
            'tecnico' => $lucia,
            'creado_offset' => '-2 days',
            'resuelto_offset' => '+2 hours',
            'comentarios' => [
                [$lucia, 'Se reinstaló el driver Intel Ethernet v28.2 y se validó navegación.', '+90 minutes'],
                [$maria, 'Confirmado, ya tengo acceso al aula virtual.', '+110 minutes'],
            ],
        ],
        // 8. Cerrado Crítica cumplido (semana actual)
        [
            'titulo' => 'Alerta de sobrecarga en UPS del rack principal',
            'descripcion' => 'El panel frontal del UPS mostró advertencia de batería baja tras corte eléctrico.',
            'prioridad' => 'Crítica',
            'estado' => 'Cerrado',
            'activo' => $assetsSeed[9],
            'solicitante' => $mateo,
            'tecnico' => $carlos,
            'creado_offset' => '-3 days',
            'resuelto_offset' => '+80 minutes',
            'comentarios' => [
                [$carlos, 'Se recalibró banco de baterías y se verificó autonomía al 98%.', '+70 minutes'],
            ],
        ],
        // 9. Cerrado Media incumplido (semana -1)
        [
            'titulo' => 'Cabezal de impresión obstruido en color magenta',
            'descripcion' => 'Los reportes impresos salen con líneas horizontales y color alterado.',
            'prioridad' => 'Media',
            'estado' => 'Cerrado',
            'activo' => $assetsSeed[4],
            'solicitante' => $maria,
            'tecnico' => $javier,
            'creado_offset' => '-8 days',
            'resuelto_offset' => '+15 hours',
            'comentarios' => [
                [$javier, 'Limpieza profunda de inyectores completada tras reposición de tinta.', '+14 hours'],
            ],
        ],
        // 10. Cerrado Baja cumplido (semana -1)
        [
            'titulo' => 'Calibración de enfoque y trapezoide en proyector',
            'descripcion' => 'Imagen proyectada ligeramente inclinada respecto al telón.',
            'prioridad' => 'Baja',
            'estado' => 'Cerrado',
            'activo' => $assetsSeed[6],
            'solicitante' => $maria,
            'tecnico' => $javier,
            'creado_offset' => '-9 days',
            'resuelto_offset' => '+5 hours',
            'comentarios' => [
                [$javier, 'Soporte de techo ajustado y geometría calibrada.', '+4 hours'],
            ],
        ],
        // 11. Resuelto Alta cumplido (semana -1)
        [
            'titulo' => 'Configuración de VLAN académica en puertos 1-12',
            'descripcion' => 'Se requiere segmentar el tráfico del laboratorio de seguridad informática.',
            'prioridad' => 'Alta',
            'estado' => 'Resuelto',
            'activo' => $assetsSeed[7],
            'solicitante' => $mateo,
            'tecnico' => $carlos,
            'creado_offset' => '-10 days',
            'resuelto_offset' => '+3 hours',
            'comentarios' => [
                [$carlos, 'VLAN 120 configurada y validada con pruebas de ping y trunking.', '+150 minutes'],
            ],
        ],
        // 12. Cerrado Crítica incumplido (semana -2)
        [
            'titulo' => 'Fallo de arranque en SSD de laptop de laboratorio',
            'descripcion' => 'El equipo muestra error No Bootable Device al encender.',
            'prioridad' => 'Crítica',
            'estado' => 'Cerrado',
            'activo' => $assetsSeed[11],
            'solicitante' => $mateo,
            'tecnico' => $lucia,
            'creado_offset' => '-15 days',
            'resuelto_offset' => '+4 hours',
            'comentarios' => [
                [$lucia, 'Se reemplazó unidad NVMe y se restauró imagen base del laboratorio.', '+3 hours'],
            ],
        ],
        // 13. Cerrado Media cumplido (semana -2)
        [
            'titulo' => 'Sustitución de batería agotada en laptop docente',
            'descripcion' => 'La batería no retiene carga más de 10 minutos.',
            'prioridad' => 'Media',
            'estado' => 'Cerrado',
            'activo' => $assetsSeed[2],
            'solicitante' => $maria,
            'tecnico' => $lucia,
            'creado_offset' => '-17 days',
            'resuelto_offset' => '+6 hours',
            'comentarios' => [
                [$lucia, 'Batería nueva instalada y ciclos verificados.', '+5 hours'],
            ],
        ],
        // 14. Cerrado Alta cumplido (mes anterior)
        [
            'titulo' => 'Mantenimiento preventivo y limpieza de filtro de aire',
            'descripcion' => 'Alerta térmica preventiva en el proyector de Aula Magna.',
            'prioridad' => 'Alta',
            'estado' => 'Cerrado',
            'activo' => $assetsSeed[5],
            'solicitante' => $maria,
            'tecnico' => $javier,
            'creado_offset' => '-25 days',
            'resuelto_offset' => '+2 hours',
            'comentarios' => [
                [$javier, 'Filtro reemplazado y contador de horas de lámpara reiniciado.', '+95 minutes'],
            ],
        ],
        // 15. Cerrado Baja cumplido (mes anterior)
        [
            'titulo' => 'Respaldo de configuración running-config del switch core',
            'descripcion' => 'Respaldo programado previo a auditoría interna TI.',
            'prioridad' => 'Baja',
            'estado' => 'Cerrado',
            'activo' => $assetsSeed[7],
            'solicitante' => $carlos,
            'tecnico' => $carlos,
            'creado_offset' => '-32 days',
            'resuelto_offset' => '+3 hours',
            'comentarios' => [
                [$carlos, 'Configuración respaldada en servidor TFTP institucional.', '+2 hours'],
            ],
        ],
        // 16. Cerrado Media incumplido (mes anterior)
        [
            'titulo' => 'Ruido mecánico en ventilador de laptop HP ProBook',
            'descripcion' => 'Ventilador CPU genera vibración excesiva durante compilaciones.',
            'prioridad' => 'Media',
            'estado' => 'Cerrado',
            'activo' => $assetsSeed[1],
            'solicitante' => $mateo,
            'tecnico' => $lucia,
            'creado_offset' => '-36 days',
            'resuelto_offset' => '+18 hours',
            'comentarios' => [
                [$lucia, 'Cambio de cooler y renovación de pasta térmica completados.', '+17 hours'],
            ],
        ],
        // 17. Resuelto Media cumplido (semana actual)
        [
            'titulo' => 'Configuración de escáner a carpeta de red SMB',
            'descripcion' => 'Los documentos escaneados no se guardan en el recurso compartido de Secretaría.',
            'prioridad' => 'Media',
            'estado' => 'Resuelto',
            'activo' => $assetsSeed[3],
            'solicitante' => $maria,
            'tecnico' => $javier,
            'creado_offset' => '-1 day',
            'resuelto_offset' => '+5 hours',
            'comentarios' => [
                [$javier, 'Actualizadas credenciales de servicio SMBv2 en el panel web del equipo.', '+4 hours'],
            ],
        ],
        // 18. Abierto Baja dentro de tiempo (hace 2 horas)
        [
            'titulo' => 'Instalación de cliente Git y VS Code en equipo #01',
            'descripcion' => 'Preparación de entorno de desarrollo para asignatura Aplicaciones Web.',
            'prioridad' => 'Baja',
            'estado' => 'Abierto',
            'activo' => $assetsSeed[0],
            'solicitante' => $mateo,
            'tecnico' => $lucia,
            'creado_offset' => '-2 hours',
            'resuelto_offset' => null,
            'comentarios' => [],
        ],
    ];

    $ticketsSeed = [];
    foreach ($ticketSpecs as $index => $spec) {
        $creadoDt = $now->modify($spec['creado_offset']);
        $slaHoras = SlaService::getHoursForPriority($spec['prioridad']);
        $limiteDt = SlaService::calculateDeadline($creadoDt, $slaHoras);

        $resueltoDt = $spec['resuelto_offset'] !== null
            ? $creadoDt->modify($spec['resuelto_offset'])
            : null;

        $slaCumplido = $resueltoDt !== null
            ? ($resueltoDt->getTimestamp() <= $limiteDt->getTimestamp())
            : null;

        $creadoUtc = BaseModel::toUtcDateTime($creadoDt);
        $limiteUtc = BaseModel::toUtcDateTime($limiteDt);
        $resueltoUtc = $resueltoDt !== null ? BaseModel::toUtcDateTime($resueltoDt) : null;

        $primeraAtencionUtc = in_array($spec['estado'], ['En Proceso', 'Resuelto', 'Cerrado'], true)
            ? BaseModel::toUtcDateTime($creadoDt->modify('+25 minutes'))
            : null;

        $historial = [
            [
                'estado_anterior' => null,
                'estado_nuevo' => 'Abierto',
                'usuario_id' => $spec['solicitante']['_id'],
                'usuario_nombre' => $spec['solicitante']['nombre'],
                'observacion' => 'Ticket registrado en el sistema.',
                'fecha' => $creadoUtc,
            ],
        ];

        if ($spec['tecnico'] !== null) {
            $historial[] = [
                'estado_anterior' => 'Abierto',
                'estado_nuevo' => 'Abierto',
                'usuario_id' => $carlos['_id'],
                'usuario_nombre' => $carlos['nombre'],
                'observacion' => 'Técnico asignado: ' . $spec['tecnico']['nombre'] . '.',
                'fecha' => BaseModel::toUtcDateTime($creadoDt->modify('+10 minutes')),
            ];
        }

        if (in_array($spec['estado'], ['En Proceso', 'Resuelto', 'Cerrado'], true)) {
            $actor = $spec['tecnico'] ?? $carlos;
            $historial[] = [
                'estado_anterior' => 'Abierto',
                'estado_nuevo' => 'En Proceso',
                'usuario_id' => $actor['_id'],
                'usuario_nombre' => $actor['nombre'],
                'observacion' => 'Inicio de diagnóstico y atención técnica.',
                'fecha' => $primeraAtencionUtc,
            ];
        }

        if (in_array($spec['estado'], ['Resuelto', 'Cerrado'], true) && $resueltoUtc !== null) {
            $actor = $spec['tecnico'] ?? $carlos;
            $historial[] = [
                'estado_anterior' => 'En Proceso',
                'estado_nuevo' => 'Resuelto',
                'usuario_id' => $actor['_id'],
                'usuario_nombre' => $actor['nombre'],
                'observacion' => 'Incidencia solucionada y verificada.',
                'fecha' => $resueltoUtc,
            ];
            if ($spec['estado'] === 'Cerrado') {
                $historial[] = [
                    'estado_anterior' => 'Resuelto',
                    'estado_nuevo' => 'Cerrado',
                    'usuario_id' => $actor['_id'],
                    'usuario_nombre' => $actor['nombre'],
                    'observacion' => 'Cierre administrativo y generación de acta disponible.',
                    'fecha' => BaseModel::toUtcDateTime($resueltoDt->modify('+15 minutes')),
                ];
            }
        }

        $comentarios = [];
        foreach ($spec['comentarios'] as $c) {
            $cFecha = str_starts_with($c[2], '+')
                ? $creadoDt->modify($c[2])
                : $now->modify($c[2]);
            $comentarios[] = [
                'id' => bin2hex(random_bytes(8)),
                'usuario_id' => $c[0]['_id'],
                'usuario_nombre' => $c[0]['nombre'],
                'usuario_rol' => $c[0]['rol'],
                'mensaje' => $c[1],
                'fecha' => BaseModel::toUtcDateTime($cFecha),
            ];
        }

        $ticketsSeed[] = [
            '_id' => new ObjectId(),
            'codigo_ticket' => sprintf('TKT-%s-%04d', date('Y'), $index + 1),
            'titulo' => $spec['titulo'],
            'descripcion' => $spec['descripcion'],
            'prioridad' => $spec['prioridad'],
            'estado' => $spec['estado'],
            'activo_id' => $spec['activo']['_id'],
            'activo_codigo' => $spec['activo']['codigo'],
            'activo_nombre' => $spec['activo']['nombre'],
            'solicitante_id' => $spec['solicitante']['_id'],
            'solicitante_nombre' => $spec['solicitante']['nombre'],
            'solicitante_email' => $spec['solicitante']['email'],
            'tecnico_id' => $spec['tecnico']['_id'] ?? null,
            'tecnico_nombre' => $spec['tecnico']['nombre'] ?? null,
            'sla_horas' => $slaHoras,
            'fecha_creacion' => $creadoUtc,
            'fecha_limite_sla' => $limiteUtc,
            'fecha_primera_atencion' => $primeraAtencionUtc,
            'fecha_resolucion' => $resueltoUtc,
            'sla_cumplido' => $slaCumplido,
            'comentarios' => $comentarios,
            'historial_estados' => $historial,
            'updated_at' => $resueltoUtc ?? $nowUtc,
        ];
    }

    $ticketsCol->insertMany($ticketsSeed);
    echo '[OK] ' . count($ticketsSeed) . " tickets insertados con SLA y documentos anidados.\n";
    echo "[LISTO] Base de datos semilla cargada completamente.\n";
} catch (Throwable $e) {
    fwrite(STDERR, '[ERROR] ' . $e->getMessage() . "\n");
    exit(1);
}
