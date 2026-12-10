<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class DatosInicialesSeeder extends Seeder
{
    private array $columnasPorTabla = [];

    public function run(): void
    {
        $tablas = [
            'categorias',
            'proveedores',
            'productos',
            'usuarios',
            'roles',
            'facturas',
            'detalle_facturas',
            'inmuebles',
            'contratos',
            'actas',
            'presupuestos_mensuales',
            'historial_presupuestos',
            'egresos_mensuales',
            'mermas_productos',
            'reportes_generados',
            'notificaciones',
            'notificacion_usuario',
        ];

        foreach ($tablas as $tabla) {
            if (! Schema::hasTable($tabla)) {
                throw new RuntimeException("No existe la tabla {$tabla}. Ejecuta primero las migraciones.");
            }
        }

        DB::transaction(function (): void {
            $categorias = $this->crearCategorias();
            $proveedores = $this->crearProveedores();
            $roles = $this->obtenerRoles();
            $productos = $this->crearProductos($categorias, $proveedores);
            $usuarios = $this->crearUsuarios($roles);
            $this->crearFacturas($productos, $usuarios);
            $inmuebles = $this->crearInmuebles();
            $this->crearContratos($inmuebles);
            $this->crearActas($usuarios, $roles, $inmuebles, $productos);
            $this->crearDatosFinancieros($productos, $proveedores, $usuarios);
            $this->crearReportes($usuarios);
            $this->crearAlertas($productos, $usuarios);
        });

        $this->command?->info('Datos comerciales y operativos creados o verificados.');
        $this->command?->info('Incluye 200 usuarios, 50 proveedores, 300 productos y registros relacionados.');
    }

    private function columnas(string $tabla, array $datos): array
    {
        if (! isset($this->columnasPorTabla[$tabla])) {
            $this->columnasPorTabla[$tabla] = Schema::getColumnListing($tabla);
        }

        return array_intersect_key($datos, array_flip($this->columnasPorTabla[$tabla]));
    }

    private function insertar(string $tabla, array $datos, string $clave): int
    {
        $datos = $this->columnas($tabla, $datos);
        $columnas = $this->columnasPorTabla[$tabla];

        if (in_array('created_at', $columnas, true) && ! array_key_exists('created_at', $datos)) {
            $datos['created_at'] = now();
        }
        if (in_array('updated_at', $columnas, true) && ! array_key_exists('updated_at', $datos)) {
            $datos['updated_at'] = now();
        }

        return (int) DB::table($tabla)->insertGetId($datos, $clave);
    }

    private function crearCategorias(): array
    {
        $nombres = [
            'Abarrotes', 'Arroz y granos', 'Pastas', 'Café y bebidas', 'Lácteos',
            'Aceites y grasas', 'Enlatados', 'Aseo del hogar', 'Aseo personal',
            'Confitería', 'Panadería', 'Galletas y snacks', 'Bebidas gaseosas',
            'Jugos', 'Condimentos', 'Salsas', 'Productos congelados',
            'Frutas y verduras', 'Carnes y embutidos', 'Papelería',
        ];
        $ids = [];

        foreach ($nombres as $indice => $nombre) {
            $registro = DB::table('categorias')->where('nombre', $nombre)->first();
            $ids[] = $registro
                ? (int) $registro->id_categoria
                : $this->insertar('categorias', [
                    'nombre' => $nombre,
                    'descripcion' => 'Productos de la categoría ' . mb_strtolower($nombre) . '.',
                    'activa' => true,
                ], 'id_categoria');
        }

        return $ids;
    }

    private function crearProveedores(): array
    {
        $razonesSociales = [
            'Distribuciones Andinas S.A.S.', 'Comercializadora del Valle S.A.S.',
            'Abastecimientos del Caribe S.A.S.', 'Mercantil Central Ltda.',
            'Alimentos y Suministros del Norte S.A.S.', 'Distribuidora La Cosecha S.A.S.',
            'Comercializadora San José S.A.S.', 'Surtidora Metropolitana Ltda.',
            'Insumos y Abarrotes La 14 S.A.S.', 'Grupo Logístico Colombiano S.A.S.',
        ];
        $contactos = [
            'Camila Restrepo', 'Andrés Molina', 'Valentina Ríos', 'Mateo Cárdenas',
            'Lucía Herrera', 'Samuel Pardo', 'Mariana Gil', 'Tomás Vélez',
            'Elena Castro', 'Nicolás Rojas',
        ];
        $ids = [];

        for ($indice = 1; $indice <= 50; $indice++) {
            $nit = '900' . str_pad((string) (200000 + $indice), 6, '0', STR_PAD_LEFT) . '-' . (($indice % 9) + 1);
            $registro = DB::table('proveedores')->where('nit', $nit)->first();
            $ids[] = $registro
                ? (int) $registro->id_proveedor
                : $this->insertar('proveedores', [
                    'razon_social' => $razonesSociales[($indice - 1) % count($razonesSociales)] . ' - Sede ' . ceil($indice / 10),
                    'nit' => $nit,
                    'contacto_nombre' => $contactos[($indice - 1) % count($contactos)],
                    'correo' => 'compras.' . str_pad((string) $indice, 3, '0', STR_PAD_LEFT) . '@example.com',
                    'telefono' => null,
                    'direccion' => 'Centro de distribución, sede ' . $indice,
                    'activo' => true,
                    'fecha_registro' => now()->subDays($indice),
                ], 'id_proveedor');
        }

        return $ids;
    }

    private function obtenerRoles(): array
    {
        $roles = DB::table('roles')
            ->whereRaw('LOWER(TRIM(nombre_rol)) NOT IN (?, ?)', ['administrador', 'pendiente'])
            ->orderBy('id_rol')
            ->get();

        if ($roles->isEmpty()) {
            $id = $this->insertar('roles', [
                'nombre_rol' => 'operaciones',
                'descripcion' => 'Gestión operativa de inventario y registros comerciales.',
            ], 'id_rol');
            $roles = DB::table('roles')->where('id_rol', $id)->get();
        }

        return $roles->all();
    }

    private function crearProductos(array $categorias, array $proveedores): array
    {
        $catalogo = [
            ['Arroz Diana', 'Diana'], ['Arroz Roa', 'Roa'], ['Pasta Doria', 'Doria'],
            ['Aceite Gourmet', 'Gourmet'], ['Azúcar Manuelita', 'Manuelita'],
            ['Sal Refisal', 'Refisal'],             ["Atún Van Camp's", "Van Camp's"],
            ['Leche Alpina', 'Alpina'], ['Yogur Alpina', 'Alpina'],
            ['Café Sello Rojo', 'Sello Rojo'], ['Chocolate Corona', 'Corona'],
            ['Galletas Festival', 'Festival'], ['Gaseosa Coca-Cola', 'Coca-Cola'],
            ['Gaseosa Postobón', 'Postobón'], ['Jugo Hit', 'Hit'],
            ['Agua Cristal', 'Cristal'], ['Detergente Ariel', 'Ariel'],
            ['Jabón Dove', 'Dove'], ['Papel Higiénico Familia', 'Familia'],
            ['Shampoo Head & Shoulders', 'Head & Shoulders'],
            ['Crema dental Colgate', 'Colgate'], ['Desodorante Rexona', 'Rexona'],
            ['Chocolate Jet', 'Jet'], ['Margarina Rama', 'Rama'],
            ["Cereal Kellogg's", "Kellogg's"], ['Mayonesa Fruco', 'Fruco'],
            ['Salsa de tomate Fruco', 'Fruco'], ['Avena Quaker', 'Quaker'],
            ['Jabón líquido Fab', 'Fab'], ['Bebida Pony Malta', 'Pony Malta'],
        ];
        $presentaciones = ['500 g', '1 kg', '900 ml', '1 litro', 'unidad', 'paquete x 4', '250 g', '2 kg'];
        $ids = [];

        for ($indice = 1; $indice <= 300; $indice++) {
            [$nombreBase, $marca] = $catalogo[($indice - 1) % count($catalogo)];
            $presentacion = $presentaciones[($indice * 3) % count($presentaciones)];
            $nombre = $nombreBase . ' ' . $presentacion . ' ' . ceil($indice / count($catalogo));
            $registro = DB::table('productos')->where('nombre', $nombre)->first();

            if ($registro) {
                $ids[] = (int) $registro->id;
                continue;
            }

            $stockMinimo = 8 + ($indice % 8);
            $stock = match (true) {
                $indice % 6 === 0 => 0,
                $indice % 4 === 0 => 2,
                $indice % 9 === 0 => 5,
                default => 20 + ($indice % 140),
            };
            $fechaCaducidad = match (true) {
                $indice % 5 === 0 => now()->addDays(7 + ($indice % 20))->toDateString(),
                $indice % 17 === 0 => now()->subDays(4 + ($indice % 10))->toDateString(),
                default => now()->addMonths(6 + ($indice % 12))->toDateString(),
            };
            $precioCompra = 1800 + (($indice * 275) % 65000);
            $ids[] = $this->insertar('productos', [
                'nombre' => $nombre,
                'descripcion' => $nombreBase . ' en presentación de ' . $presentacion . '.',
                'marca' => $marca,
                'id_categoria' => $categorias[($indice - 1) % count($categorias)],
                'id_proveedor' => $proveedores[($indice - 1) % count($proveedores)],
                'stock_actual' => $stock,
                'stock_minimo' => $stockMinimo,
                'unidad_base' => 'unidad',
                'precio_base' => round($precioCompra * 1.24, 2),
                'precio_compra' => $precioCompra,
                'activo' => true,
                'fecha_caducidad' => $fechaCaducidad,
                'fecha_registro' => now()->subDays($indice % 300),
                'fecha_actualizacion' => now(),
            ], 'id');
        }

        return $ids;
    }

    private function crearUsuarios(array $roles): array
    {
        $nombres = [
            'Camila', 'Andrés', 'Valentina', 'Mateo', 'Lucía', 'Samuel', 'Mariana',
            'Tomás', 'Elena', 'Nicolás', 'Isabella', 'Daniel', 'Gabriela', 'Felipe',
            'Sofía', 'Julián', 'Paula', 'Sebastián', 'Natalia', 'Martín',
        ];
        $apellidos = [
            'Restrepo Gómez', 'Molina Pérez', 'Ríos Cárdenas', 'Herrera Pardo',
            'Gil Vélez', 'Castro Rojas', 'Moreno Silva', 'Vargas León',
            'Torres Ramírez', 'Díaz Muñoz', 'Pineda Ortiz', 'Cruz Sánchez',
            'Gutiérrez Mejía', 'Navarro Ruiz', 'López Acosta', 'Suárez Medina',
            'Cárdenas Rivera', 'Pérez Calderón', 'Gómez Arias', 'Rojas Valencia',
        ];
        $ids = [];

        for ($indice = 0; $indice < 200; $indice++) {
            $numero = $indice + 1;
            $correo = 'sofstock.colaborador.' . str_pad((string) $numero, 3, '0', STR_PAD_LEFT) . '@example.com';
            $existente = DB::table('usuarios')->where('correo', $correo)->first();
            if ($existente) {
                $ids[] = (int) $existente->id;
                continue;
            }

            $nombre = $nombres[$indice % count($nombres)];
            $apellido = $apellidos[intdiv($indice, count($nombres)) % count($apellidos)];
            $rol = $roles[$indice % count($roles)];
            $ids[] = $this->insertar('usuarios', [
                'nombre' => $nombre,
                'apellido' => $apellido,
                'correo' => $correo,
                'contrasena' => Hash::make(Str::random(48)),
                'contrasena_cifrada' => null,
                'id_rol' => $rol->id_rol,
                'activo' => true,
                'fecha_registro' => now()->subDays($indice % 365),
                'fecha_actualizacion' => now(),
                'estado_aprobacion' => 'aprobado',
                'telefono' => null,
                'direccion' => 'Sede administrativa ' . $numero,
                'tipo_documento' => null,
                'documento' => null,
            ], 'id');
        }

        return $ids;
    }

    private function crearFacturas(array $productos, array $usuarios): void
    {
        $catalogo = DB::table('productos')->whereIn('id', $productos)->get(['id', 'nombre', 'precio_base']);
        $clientes = DB::table('usuarios')
            ->whereIn('id', $usuarios)
            ->get(['id', 'nombre', 'apellido'])
            ->keyBy('id');

        for ($indice = 1; $indice <= 170; $indice++) {
            $numero = 'FV-' . now()->format('Y') . '-' . str_pad((string) $indice, 5, '0', STR_PAD_LEFT);
            $factura = DB::table('facturas')->where('numero', $numero)->first();
            $fecha = now()->subDays(($indice * 3) % 360)->toDateString();
            $lineas = [];
            $subtotal = 0.0;

            for ($linea = 0; $linea < 2; $linea++) {
                $producto = $catalogo[($indice * 2 + $linea) % $catalogo->count()];
                $cantidad = 1 + (($indice + $linea) % 5);
                $precio = (float) $producto->precio_base;
                $totalLinea = round($cantidad * $precio, 2);
                $subtotal += $totalLinea;
                $lineas[] = [
                    'id_producto' => $producto->id,
                    'producto_nombre' => $producto->nombre,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'porcentaje_impuesto' => 19,
                    'descuento' => 0,
                    'subtotal' => $totalLinea,
                ];
            }

            $impuesto = round($subtotal * 0.19, 2);
            $total = round($subtotal + $impuesto, 2);
            if (! $factura) {
                $cliente = $clientes->get($usuarios[$indice % count($usuarios)]);
                $idFactura = $this->insertar('facturas', [
                    'numero' => $numero,
                    'cliente_nombre' => trim($cliente->nombre . ' ' . $cliente->apellido),
                    'cliente_documento' => null,
                    'fecha' => $fecha,
                    'descuento' => 0,
                    'subtotal' => $subtotal,
                    'impuesto' => $impuesto,
                    'total' => $total,
                    'estado' => $indice % 8 === 0 ? 'emitida' : 'pagada',
                    'observaciones' => null,
                ], 'id_factura');
            } else {
                $idFactura = (int) $factura->id_factura;
            }

            if (! DB::table('detalle_facturas')->where('id_factura', $idFactura)->exists()) {
                foreach ($lineas as $linea) {
                    $this->insertar('detalle_facturas', array_merge($linea, [
                        'id_factura' => $idFactura,
                    ]), 'id_detalle_factura');
                }
            }
        }
    }

    private function crearInmuebles(): array
    {
        $ciudades = ['Bogotá', 'Medellín', 'Cali', 'Barranquilla', 'Bucaramanga', 'Pereira'];
        $tipos = ['Bodega', 'Local comercial', 'Oficina', 'Centro de distribución'];
        $ids = [];

        for ($indice = 1; $indice <= 12; $indice++) {
            $codigo = 'INM-' . now()->format('Y') . '-' . str_pad((string) $indice, 3, '0', STR_PAD_LEFT);
            $registro = DB::table('inmuebles')->where('codigo', $codigo)->first();
            $ids[] = $registro
                ? (int) $registro->id_inmueble
                : $this->insertar('inmuebles', [
                    'codigo' => $codigo,
                    'tipo_inmueble' => $tipos[($indice - 1) % count($tipos)],
                    'nombre' => $tipos[($indice - 1) % count($tipos)],
                    'descripcion' => 'Inmueble comercial destinado a operaciones y almacenamiento.',
                    'direccion' => 'Zona comercial ' . ($indice + 20) . ', sede ' . $indice,
                    'ciudad' => $ciudades[($indice - 1) % count($ciudades)],
                    'area_m2' => 80 + ($indice * 17.5),
                    'estado' => $indice % 5 === 0 ? 'En mantenimiento' : 'Disponible',
                    'observaciones' => null,
                ], 'id_inmueble');
        }

        return $ids;
    }

    private function crearContratos(array $inmuebles): void
    {
        for ($indice = 1; $indice <= 8; $indice++) {
            $numero = 'CTR-' . now()->format('Y') . '-' . str_pad((string) $indice, 4, '0', STR_PAD_LEFT);
            if (DB::table('contratos')->where('numero_contrato', $numero)->exists()) {
                continue;
            }

            $inicio = now()->subMonths($indice)->startOfMonth();
            $this->insertar('contratos', [
                'id_inmueble' => $inmuebles[($indice - 1) % count($inmuebles)],
                'numero_contrato' => $numero,
                'tipo_contrato' => $indice % 2 === 0 ? 'Arrendamiento' : 'Mantenimiento',
                'nombre_contraparte' => 'Servicios Integrales ' . $indice . ' S.A.S.',
                'cargo_contraparte' => 'Representante legal',
                'documento_contraparte' => null,
                'fecha_inicio' => $inicio->toDateString(),
                'fecha_fin' => $inicio->copy()->addYear()->toDateString(),
                'valor' => 2500000 + ($indice * 375000),
                'estado' => 'Vigente',
                'observaciones' => 'Acuerdo de prestación de servicios para operación comercial.',
                'firmantes' => json_encode([], JSON_THROW_ON_ERROR),
            ], 'id_contrato');
        }
    }

    private function crearActas(array $usuarios, array $roles, array $inmuebles, array $productos): void
    {
        $rolesPorId = collect($roles)->keyBy('id_rol');
        $tipos = [
            ['entrega_bienes', 'entrega'],
            ['junta_directiva', 'junta_directiva'],
            ['asamblea', 'asamblea'],
            ['entrega_inmueble', 'entrega'],
        ];

        for ($indice = 1; $indice <= 24; $indice++) {
            $codigo = 'ACT-' . now()->format('Y') . '-' . str_pad((string) $indice, 4, '0', STR_PAD_LEFT);
            if (DB::table('actas')->where('codigo', $codigo)->exists()) {
                continue;
            }

            $usuario = DB::table('usuarios')->where('id', $usuarios[($indice - 1) % count($usuarios)])->first();
            $rol = $rolesPorId->get($usuario->id_rol);
            $segundoUsuario = DB::table('usuarios')->where('id', $usuarios[$indice % count($usuarios)])->first();
            $segundoRol = $rolesPorId->get($segundoUsuario->id_rol);
            [$tipo, $tipoActa] = $tipos[($indice - 1) % count($tipos)];
            $productoId = $productos[($indice * 3) % count($productos)];
            $producto = DB::table('productos')->where('id', $productoId)->first();
            $firmantes = [
                [
                    'usuario_id' => $usuario->id,
                    'rol_id' => $rol->id_rol,
                    'rol' => $rol->nombre_rol,
                    'nombre' => trim($usuario->nombre . ' ' . $usuario->apellido),
                    'cargo' => $rol->nombre_rol,
                ],
                [
                    'usuario_id' => $segundoUsuario->id,
                    'rol_id' => $segundoRol->id_rol,
                    'rol' => $segundoRol->nombre_rol,
                    'nombre' => trim($segundoUsuario->nombre . ' ' . $segundoUsuario->apellido),
                    'cargo' => $segundoRol->nombre_rol,
                ],
            ];
            $productosActa = [[
                'producto_id' => $producto->id,
                'nombre' => $producto->nombre,
                'cantidad' => 5 + ($indice % 20),
                'observaciones' => 'Verificación de existencia y estado del producto.',
            ]];
            $this->insertar('actas', [
                'codigo' => $codigo,
                'tipo' => $tipo,
                'tipo_acta' => $tipoActa,
                'fecha' => now()->subDays($indice * 2)->toDateString(),
                'hora' => '09:30:00',
                'lugar' => 'Sede administrativa',
                'titulo' => match ($tipo) {
                    'entrega_bienes' => 'Entrega y verificación de bienes',
                    'entrega_inmueble' => 'Entrega de inmueble comercial',
                    'asamblea' => 'Asamblea ordinaria',
                    default => 'Reunión de junta directiva',
                },
                'objetivo' => 'Dejar constancia de los acuerdos y actividades realizadas.',
                'desarrollo' => 'Se revisaron los antecedentes, el estado de los bienes y los compromisos de seguimiento.',
                'conclusiones' => 'Los asistentes aprobaron las acciones y fechas consignadas en el acta.',
                'estado' => $indice % 4 === 0 ? 'pendiente_aprobacion' : 'firmada',
                'usuario_id' => $usuario->id,
                'usuario_nombre' => trim($usuario->nombre . ' ' . $usuario->apellido),
                'rol_id' => $rol->id_rol,
                'rol_nombre' => $rol->nombre_rol,
                'inmueble_id' => $tipo === 'entrega_inmueble' ? $inmuebles[($indice - 1) % count($inmuebles)] : null,
                'firmante_1_usuario_id' => $usuario->id,
                'firmante_1_rol_id' => $rol->id_rol,
                'firmante_1_rol' => $rol->nombre_rol,
                'firmante_1_nombre' => $firmantes[0]['nombre'],
                'firmante_1_cargo' => $firmantes[0]['cargo'],
                'firmante_2_usuario_id' => $segundoUsuario->id,
                'firmante_2_rol_id' => $segundoRol->id_rol,
                'firmante_2_rol' => $segundoRol->nombre_rol,
                'firmante_2_nombre' => $firmantes[1]['nombre'],
                'firmante_2_cargo' => $firmantes[1]['cargo'],
                'productos' => json_encode($productosActa, JSON_THROW_ON_ERROR),
                'firmantes' => json_encode($firmantes, JSON_THROW_ON_ERROR),
                'archivos' => json_encode([], JSON_THROW_ON_ERROR),
            ], 'id');
        }
    }

    private function crearDatosFinancieros(array $productos, array $proveedores, array $usuarios): void
    {
        for ($mesesAtras = 11; $mesesAtras >= 0; $mesesAtras--) {
            $mes = now()->subMonths($mesesAtras)->startOfMonth();
            $fechaMes = $mes->toDateString();
            $presupuesto = 12000000 + (($mesesAtras % 4) * 1500000);

            if (! DB::table('presupuestos_mensuales')->whereDate('mes', $fechaMes)->exists()) {
                $this->insertar('presupuestos_mensuales', [
                    'mes' => $fechaMes,
                    'presupuesto_inicial' => $presupuesto,
                ], 'id');
            }

            if (! DB::table('historial_presupuestos')
                ->whereDate('mes', $fechaMes)
                ->where('presupuesto_nuevo', $presupuesto)
                ->exists()) {
                $this->insertar('historial_presupuestos', [
                    'mes' => $fechaMes,
                    'presupuesto_anterior' => $presupuesto - 1000000,
                    'presupuesto_nuevo' => $presupuesto,
                    'id_usuario' => $usuarios[$mesesAtras % count($usuarios)],
                ], 'id');
            }

            for ($gasto = 1; $gasto <= 4; $gasto++) {
                $fecha = $mes->copy()->addDays(2 + ($gasto * 5))->toDateString();
                $descripcion = 'Abastecimiento de inventario del período';
                $existe = DB::table('egresos_mensuales')->whereDate('fecha', $fecha)->where('descripcion', $descripcion)->exists();
                if (! $existe) {
                    $this->insertar('egresos_mensuales', [
                        'fecha' => $fecha,
                        'tipo' => $gasto % 2 === 0 ? 'compra_producto' : 'gasto',
                        'descripcion' => $descripcion,
                        'monto' => 350000 + (($mesesAtras + $gasto) * 87500),
                        'id_producto' => $productos[($mesesAtras * 4 + $gasto) % count($productos)],
                        'id_proveedor' => $proveedores[($mesesAtras + $gasto) % count($proveedores)],
                    ], 'id');
                }
            }
        }

        for ($indice = 1; $indice <= 24; $indice++) {
            $productoId = $productos[($indice * 7) % count($productos)];
            $fecha = now()->subDays($indice * 9)->toDateString();
            $motivo = $indice % 2 === 0 ? 'Producto deteriorado durante almacenamiento' : 'Ajuste por vencimiento de lote';
            if (! DB::table('mermas_productos')->where('id_producto', $productoId)->whereDate('fecha', $fecha)->where('motivo', $motivo)->exists()) {
                $this->insertar('mermas_productos', [
                    'id_producto' => $productoId,
                    'fecha' => $fecha,
                    'cantidad' => 1 + ($indice % 6),
                    'valor_perdida' => 12000 + ($indice * 4600),
                    'motivo' => $motivo,
                ], 'id');
            }
        }
    }

    private function crearReportes(array $usuarios): void
    {
        for ($mesesAtras = 11; $mesesAtras >= 0; $mesesAtras--) {
            $desde = now()->subMonths($mesesAtras)->startOfMonth();
            $hasta = $desde->copy()->endOfMonth();
            $existe = DB::table('reportes_generados')
                ->where('tipo_reporte', 'mensual')
                ->whereDate('fecha_desde', $desde->toDateString())
                ->whereDate('fecha_hasta', $hasta->toDateString())
                ->exists();
            if ($existe) {
                continue;
            }

            $facturas = DB::table('facturas')
                ->where('estado', 'pagada')
                ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()]);
            $ingresos = (float) $facturas->sum('total');
            $egresos = (float) DB::table('egresos_mensuales')
                ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
                ->sum('monto');
            $perdidas = (float) DB::table('mermas_productos')
                ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
                ->sum('valor_perdida');
            $presupuesto = DB::table('presupuestos_mensuales')->whereDate('mes', $desde->toDateString())->value('presupuesto_inicial');

            $this->insertar('reportes_generados', [
                'tipo_reporte' => 'mensual',
                'fecha_desde' => $desde->toDateString(),
                'fecha_hasta' => $hasta->toDateString(),
                'id_usuario' => $usuarios[$mesesAtras % count($usuarios)],
                'datos' => json_encode([
                    'etiqueta' => $desde->translatedFormat('F Y'),
                    'resumen' => [
                        'presupuesto_inicial' => $presupuesto,
                        'ingresos' => $ingresos,
                        'inversiones' => 0,
                        'gastos' => $egresos,
                        'otros_gastos' => $egresos,
                        'perdida_productos' => $perdidas,
                        'resultado' => $ingresos - $egresos - $perdidas,
                        'presupuesto_final' => $presupuesto === null ? null : (float) $presupuesto + $ingresos - $egresos,
                    ],
                    'facturas' => [],
                    'movimientos' => [],
                    'mermas' => [],
                ], JSON_THROW_ON_ERROR),
            ], 'id');
        }
    }

    private function crearAlertas(array $productos, array $usuarios): void
    {
        $productosBajoStock = DB::table('productos')
            ->whereIn('id', $productos)
            ->whereColumn('stock_actual', '<', 'stock_minimo')
            ->orderBy('id')
            ->limit(20)
            ->get(['id', 'nombre', 'stock_actual', 'stock_minimo']);
        $productosPorVencer = DB::table('productos')
            ->whereIn('id', $productos)
            ->whereNotNull('fecha_caducidad')
            ->whereDate('fecha_caducidad', '>=', today())
            ->whereDate('fecha_caducidad', '<=', today()->addDays(30))
            ->where('stock_actual', '>', 0)
            ->orderBy('fecha_caducidad')
            ->limit(20)
            ->get(['id', 'nombre', 'fecha_caducidad']);

        foreach ($productosBajoStock as $producto) {
            $this->crearNotificacionAlerta(
                (int) $producto->id,
                'stock_bajo',
                'Existencias bajas: ' . $producto->nombre,
                'Quedan ' . $producto->stock_actual . ' unidades; el mínimo configurado es ' . $producto->stock_minimo . '.',
                ['stock_actual' => $producto->stock_actual, 'stock_minimo' => $producto->stock_minimo],
                $usuarios
            );
        }

        foreach ($productosPorVencer as $producto) {
            $this->crearNotificacionAlerta(
                (int) $producto->id,
                'caducidad',
                'Próximo vencimiento: ' . $producto->nombre,
                'El lote registrado tiene fecha de vencimiento ' . $producto->fecha_caducidad . '.',
                ['fecha_caducidad' => $producto->fecha_caducidad],
                $usuarios
            );
        }
    }

    private function crearNotificacionAlerta(
        int $productoId,
        string $tipo,
        string $titulo,
        string $mensaje,
        array $datos,
        array $usuarios
    ): void {
        $notificacion = DB::table('notificaciones')
            ->where('id_producto', $productoId)
            ->where('tipo', $tipo)
            ->where('titulo', $titulo)
            ->first();

        $idNotificacion = $notificacion
            ? (int) $notificacion->id
            : $this->insertar('notificaciones', [
                'id_producto' => $productoId,
                'titulo' => $titulo,
                'mensaje' => $mensaje,
                'tipo' => $tipo,
                'fecha_evento' => now(),
                'datos' => json_encode($datos, JSON_THROW_ON_ERROR),
            ], 'id');

        foreach (array_slice($usuarios, 0, 5) as $usuarioId) {
            DB::table('notificacion_usuario')->insertOrIgnore([
                'id_notificacion' => $idNotificacion,
                'id_usuario' => $usuarioId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
