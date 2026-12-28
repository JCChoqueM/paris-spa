<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionEmpresa extends Model
{
    public const METODOS_PAGO_CATALOGO = [
        'efectivo' => [
            'label'       => 'Efectivo',
            'descripcion' => 'Pago en billetes y monedas (múltiplos de 0.10 Bs).',
            'ico'         => 'bi-cash-stack',
            'color'       => '#4d8b58',
            'step'        => '0.10',
            'min'         => '0.10',
            'es_efectivo' => true,
        ],
        'qr' => [
            'label'       => 'QR',
            'descripcion' => 'Pago móvil por código QR (admite centavos exactos).',
            'ico'         => 'bi-qr-code-scan',
            'color'       => '#2577c4',
            'step'        => '0.01',
            'min'         => '0.01',
            'es_efectivo' => false,
        ],
        'tarjeta' => [
            'label'       => 'Tarjeta',
            'descripcion' => 'Tarjeta de débito o crédito con terminal POS.',
            'ico'         => 'bi-credit-card',
            'color'       => '#6b4c9a',
            'step'        => '0.01',
            'min'         => '0.01',
            'es_efectivo' => false,
        ],
        'transferencia' => [
            'label'       => 'Transferencia',
            'descripcion' => 'Transferencia bancaria directa.',
            'ico'         => 'bi-bank',
            'color'       => '#a87f48',
            'step'        => '0.01',
            'min'         => '0.01',
            'es_efectivo' => false,
        ],
        'otro' => [
            'label'       => 'Otro',
            'descripcion' => 'Canje, vale u otro método personalizado.',
            'ico'         => 'bi-three-dots',
            'color'       => '#5d4858',
            'step'        => '0.01',
            'min'         => '0.01',
            'es_efectivo' => false,
        ],
    ];

    protected $table = 'configuracion_empresa';

    protected $fillable = [
        'nombre_empresa',
        'razon_social',
        'nit_rfc',
        'telefono',
        'email',
        'sitio_web',
        'direccion',
        'ciudad',
        'pais',
        'logo',
        'simbolo_moneda',
        'codigo_moneda',
        'formato_moneda',
        'impuesto_porcentaje',
        'nombre_impuesto',
        'impuesto_incluido',
        'zona_horaria',
        'color_primario',
        'color_secundario',
        'hora_apertura',
        'hora_cierre',
        'dias_laborales',
        'metodos_pago',
        'intervalo_citas_min',
        'mensaje_recibo',
        'terminos_condiciones',
    ];

    protected $casts = [
        'impuesto_porcentaje' => 'decimal:2',
        'impuesto_incluido' => 'boolean',
        'dias_laborales' => 'array',
        'metodos_pago' => 'array',
    ];

    /**
     * Devuelve la única fila de configuración (la crea si no existe).
     */
    public static function obtener(): self
    {
        return self::firstOrCreate([], [
            'nombre_empresa' => 'TPV Estética y SPA',
            'simbolo_moneda' => 'Bs',
            'codigo_moneda' => 'BOB',
            'impuesto_porcentaje' => 13.00,
            'nombre_impuesto' => 'IVA',
            'pais' => 'Bolivia',
            'zona_horaria' => 'America/La_Paz',
            'color_primario' => '#d4a5c0',
            'color_secundario' => '#8b6f8e',
            'hora_apertura' => '09:00:00',
            'hora_cierre' => '20:00:00',
            'intervalo_citas_min' => 30,
            'dias_laborales' => ['lun', 'mar', 'mie', 'jue', 'vie', 'sab'],
            'metodos_pago' => ['efectivo', 'qr'],
        ]);
    }

    /**
     * Devuelve los códigos de métodos de pago simples activos (en orden de catálogo).
     */
    public function metodosPagoActivos(): array
    {
        $guardados = is_array($this->metodos_pago) ? $this->metodos_pago : [];
        $validos = [];
        foreach (array_keys(self::METODOS_PAGO_CATALOGO) as $key) {
            if (in_array($key, $guardados, true)) {
                $validos[] = $key;
            }
        }
        return empty($validos) ? ['efectivo', 'qr'] : $validos;
    }

    /**
     * Devuelve el catálogo completo (key + metadatos) solo de los métodos activos.
     */
    public function metodosPagoCatalogoActivos(): array
    {
        $activos = [];
        foreach ($this->metodosPagoActivos() as $key) {
            $activos[$key] = array_merge(['key' => $key], self::METODOS_PAGO_CATALOGO[$key]);
        }
        return $activos;
    }

    public function permitePagoMixto(): bool
    {
        return count($this->metodosPagoActivos()) >= 2;
    }

    public function formatearMoneda(float|int|string $monto): string
    {
        $monto = number_format((float) $monto, 2, '.', ',');
        return $this->formato_moneda === 'amount_symbol'
            ? "{$monto} {$this->simbolo_moneda}"
            : "{$this->simbolo_moneda} {$monto}";
    }

    public function logoUrl(): ?string
    {
        return $this->logo
            ? asset('storage/' . $this->logo)
            : null;
    }
}
