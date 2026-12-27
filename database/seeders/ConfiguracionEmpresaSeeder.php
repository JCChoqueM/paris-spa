<?php

namespace Database\Seeders;

use App\Models\ConfiguracionEmpresa;
use Illuminate\Database\Seeder;

class ConfiguracionEmpresaSeeder extends Seeder
{
    public function run(): void
    {
        ConfiguracionEmpresa::updateOrCreate(['id' => 1], [
            'nombre_empresa'      => 'Bella Estética & SPA',
            'razon_social'        => 'Bella Estética y SPA S.R.L.',
            'nit_rfc'             => '4582913017',
            'telefono'            => '+591 3 345-6789',
            'email'               => 'contacto@bellaspa.com.bo',
            'sitio_web'           => 'https://bellaspa.com.bo',
            'direccion'           => 'Av. San Martín #145, Equipetrol',
            'ciudad'              => 'Santa Cruz de la Sierra',
            'pais'                => 'Bolivia',
            'simbolo_moneda'      => 'Bs',
            'codigo_moneda'       => 'BOB',
            'formato_moneda'      => 'symbol_amount',
            'impuesto_porcentaje' => 13.00,
            'nombre_impuesto'     => 'IVA',
            'impuesto_incluido'   => true,
            'zona_horaria'        => 'America/La_Paz',
            'color_primario'      => '#d4a5c0',
            'color_secundario'    => '#8b6f8e',
            'hora_apertura'       => '09:00:00',
            'hora_cierre'         => '20:00:00',
            'dias_laborales'      => ['lun', 'mar', 'mie', 'jue', 'vie', 'sab'],
            'intervalo_citas_min' => 30,
            'mensaje_recibo'      => '¡Gracias por tu visita! Te esperamos pronto en Bella Estética & SPA.',
        ]);
    }
}
