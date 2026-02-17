<?php

namespace App\Exports;

use App\Models\Credito;
use App\Models\Pago;
use App\Models\Cliente;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Carbon\Carbon;

class ReporteExport implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    protected $tipo;
    protected $filtros;

    public function __construct(string $tipo, array $filtros = [])
    {
        $this->tipo = $tipo;
        $this->filtros = $filtros;
    }

    public function collection()
    {
        switch ($this->tipo) {
            case 'creditos':
                return $this->obtenerCreditos();
            case 'pagos':
                return $this->obtenerPagos();
            case 'clientes':
                return $this->obtenerClientes();
            case 'cartera_vencida':
                return $this->obtenerCarteraVencida();
            default:
                return collect([]);
        }
    }

    public function headings(): array
    {
        switch ($this->tipo) {
            case 'creditos':
                return [
                    'Número Crédito',
                    'Cliente',
                    'DNI',
                    'Monto Total',
                    'Saldo Pendiente',
                    'Plazo Días',
                    'Fecha Crédito',
                    'Fecha Vencimiento',
                    'Estado',
                    'Concepto',
                ];
            case 'pagos':
                return [
                    'Número Recibo',
                    'Número Crédito',
                    'Cliente',
                    'Monto',
                    'Fecha Pago',
                    'Método Pago',
                    'Referencia',
                    'Usuario',
                ];
            case 'clientes':
                return [
                    'Código',
                    'Nombre Completo',
                    'DNI',
                    'Teléfono',
                    'Ciudad',
                    'Límite Crédito',
                    'Crédito Disponible',
                    'Total Deuda',
                    'Estado',
                ];
            case 'cartera_vencida':
                return [
                    'Número Crédito',
                    'Cliente',
                    'DNI',
                    'Teléfono',
                    'Monto Total',
                    'Saldo Pendiente',
                    'Fecha Vencimiento',
                    'Días Vencidos',
                ];
            default:
                return [];
        }
    }

    public function map($row): array
    {
        switch ($this->tipo) {
            case 'creditos':
                return [
                    $row->numero_credito,
                    $row->cliente->nombre_completo,
                    $row->cliente->dni,
                    $row->monto_total,
                    $row->saldo_pendiente,
                    $row->plazo_dias,
                    $row->fecha_credito->format('Y-m-d'),
                    $row->fecha_vencimiento->format('Y-m-d'),
                    $row->estado,
                    $row->concepto,
                ];
            case 'pagos':
                return [
                    $row->numero_recibo,
                    $row->credito->numero_credito,
                    $row->credito->cliente->nombre_completo,
                    $row->monto,
                    $row->fecha_pago->format('Y-m-d'),
                    $row->metodo_pago,
                    $row->referencia_pago ?? '',
                    $row->usuario->name,
                ];
            case 'clientes':
                return [
                    $row->codigo_cliente,
                    $row->nombre_completo,
                    $row->dni,
                    $row->telefono,
                    $row->ciudad,
                    $row->limite_credito,
                    $row->credito_disponible,
                    $row->total_deuda,
                    $row->estado,
                ];
            case 'cartera_vencida':
                return [
                    $row->numero_credito,
                    $row->cliente->nombre_completo,
                    $row->cliente->dni,
                    $row->cliente->telefono,
                    $row->monto_total,
                    $row->saldo_pendiente,
                    $row->fecha_vencimiento->format('Y-m-d'),
                    $row->dias_vencidos,
                ];
            default:
                return [];
        }
    }

    public function title(): string
    {
        return ucfirst(str_replace('_', ' ', $this->tipo));
    }

    private function obtenerCreditos()
    {
        $query = Credito::with(['cliente']);

        if (isset($this->filtros['fecha_inicio']) && isset($this->filtros['fecha_fin'])) {
            $query->whereBetween('fecha_credito', [
                $this->filtros['fecha_inicio'],
                $this->filtros['fecha_fin']
            ]);
        }

        return $query->orderBy('fecha_credito', 'desc')->get();
    }

    private function obtenerPagos()
    {
        $query = Pago::with(['credito.cliente', 'usuario']);

        if (isset($this->filtros['fecha_inicio']) && isset($this->filtros['fecha_fin'])) {
            $query->whereBetween('fecha_pago', [
                $this->filtros['fecha_inicio'],
                $this->filtros['fecha_fin']
            ]);
        }

        return $query->orderBy('fecha_pago', 'desc')->get();
    }

    private function obtenerClientes()
    {
        return Cliente::orderBy('nombre')->get();
    }

    private function obtenerCarteraVencida()
    {
        return Credito::with(['cliente'])
            ->where('estado', 'vencido')
            ->orderBy('fecha_vencimiento')
            ->get();
    }
}
