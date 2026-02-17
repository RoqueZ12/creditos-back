<?php

namespace App\Models;

use App\Traits\RegistraActividad;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cliente extends Model
{
    use HasFactory, RegistraActividad, SoftDeletes;

    protected $fillable = [
        'codigo_cliente',
        'nombre',
        'apellido',
        'dni',
        'telefono',
        'email',
        'direccion',
        'ciudad',
        'departamento',
        'limite_credito',
        'credito_disponible',
        'total_deuda',
        'estado',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'limite_credito' => 'decimal:2',
            'credito_disponible' => 'decimal:2',
            'total_deuda' => 'decimal:2',
            'score_crediticio' => 'integer',
            'ingreso_mensual' => 'decimal:2',
            'gastos_mensuales' => 'decimal:2',
        ];
    }

    // Relaciones
    public function creditos()
    {
        return $this->hasMany(Credito::class);
    }

    public function creditosActivos()
    {
        return $this->hasMany(Credito::class)->whereIn('estado', ['pendiente', 'parcial', 'vencido']);
    }

    public function creditosVencidos()
    {
        return $this->hasMany(Credito::class)->where('estado', 'vencido');
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('estado', 'activo');
    }

    public function scopeBloqueados($query)
    {
        return $query->where('estado', 'bloqueado');
    }

    public function scopeConDeuda($query)
    {
        return $query->where('total_deuda', '>', 0);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('nombre', 'ILIKE', "%{$search}%")
                ->orWhere('apellido', 'ILIKE', "%{$search}%")
                ->orWhere('dni', 'ILIKE', "%{$search}%")
                ->orWhere('codigo_cliente', 'ILIKE', "%{$search}%");
        });
    }

    // Accessors
    public function getNombreCompletoAttribute(): string
    {
        return "{$this->nombre} {$this->apellido}";
    }

    public function getPorcentajeCreditoUtilizadoAttribute(): float
    {
        if ($this->limite_credito == 0) {
            return 0;
        }
        return round((($this->limite_credito - $this->credito_disponible) / $this->limite_credito) * 100, 2);
    }

    // Métodos de utilidad
    public function tieneCreditoDisponible(float $monto): bool
    {
        return $this->credito_disponible >= $monto && $this->estado === 'activo';
    }

    public function reducirCreditoDisponible(float $monto): void
    {
        $this->credito_disponible -= $monto;
        $this->total_deuda += $monto;
        $this->save();
    }

    public function restaurarCreditoDisponible(float $monto): void
    {
        $this->credito_disponible += $monto;
        $this->total_deuda -= $monto;
        $this->save();
    }

    public function calcularTotalDeuda(): float
    {
        return $this->creditos()
            ->whereIn('estado', ['pendiente', 'parcial', 'vencido'])
            ->sum('saldo_pendiente');
    }

    public function actualizarTotalDeuda(): void
    {
        $this->total_deuda = $this->calcularTotalDeuda();
        $this->save();
    }
    // ⭐ RELACIONES NUEVAS
    public function referencias()
    {
        return $this->hasMany(Referencia::class);
    }

    public function referenciasVerificadas()
    {
        return $this->hasMany(Referencia::class)->where('verificada', true);
    }

    public function garantias()
    {
        return $this->hasManyThrough(Garantia::class, Credito::class);
    }

    // ⭐ NUEVOS SCOPES
    public function scopeBuenScore($query)
    {
        return $query->where('score_crediticio', '>=', 60);
    }

    public function scopeScoreExcelente($query)
    {
        return $query->where('score_crediticio', '>=', 80);
    }

    public function scopeBajoRiesgo($query)
    {
        return $query->where('nivel_riesgo', 'bajo');
    }

    public function scopeAltoRiesgo($query)
    {
        return $query->where('nivel_riesgo', 'alto');
    }

    // ⭐ NUEVOS ACCESSORS
    public function getIngresoNetoAttribute(): float
    {
        return max(0, $this->ingreso_mensual - $this->gastos_mensuales);
    }

    public function getCapacidadPagoAttribute(): float
    {
        return round($this->ingreso_neto * 0.30, 2);
    }

    public function getClasificacionScoreAttribute(): string
    {
        if ($this->score_crediticio >= 80) return 'Excelente';
        if ($this->score_crediticio >= 60) return 'Bueno';
        if ($this->score_crediticio >= 40) return 'Regular';
        return 'Malo';
    }

    public function getCreditosActivosCountAttribute(): int
    {
        return $this->creditosActivos()->count();
    }

    public function getTieneCreditosVencidosAttribute(): bool
    {
        return $this->creditosVencidos()->exists();
    }

    // ⭐ NUEVOS MÉTODOS
    public function calcularScore(): int
    {
        $score = 100;
        $score -= ($this->creditosVencidos()->count() * 10);
        $score += ($this->creditos()->where('estado', 'pagado')->count() * 3);
        if ($this->porcentaje_credito_utilizado > 80) $score -= 15;
        elseif ($this->porcentaje_credito_utilizado > 60) $score -= 10;
        return max(0, min(100, $score));
    }

    public function actualizarScore(): void
    {
        $this->score_crediticio = $this->calcularScore();
        $this->save();
    }

    public function calcularNivelRiesgo(): string
    {
        $p = 0;
        if ($this->score_crediticio < 40)            $p += 3;
        elseif ($this->score_crediticio < 60)         $p += 2;
        if ($this->tiene_creditos_vencidos)           $p += 3;
        if ($this->porcentaje_credito_utilizado > 80) $p += 2;
        if ($this->capacidad_pago < 500)              $p += 2;
        if ($this->creditos_activos_count >= 3)       $p += 1;
        if ($p >= 5) return 'alto';
        if ($p >= 3) return 'medio';
        return 'bajo';
    }

    public function actualizarNivelRiesgo(): void
    {
        $this->nivel_riesgo = $this->calcularNivelRiesgo();
        $this->save();
    }

    public function puedeObtenerCredito(float $monto, int $plazoDias): array
    {
        $errores = [];
        if ($this->estado !== 'activo')
            $errores[] = 'Cliente no está activo';
        if ($this->tiene_creditos_vencidos)
            $errores[] = 'Cliente tiene créditos vencidos';
        $max = config('creditos.max_creditos_simultaneos', 3);
        if ($this->creditos_activos_count >= $max)
            $errores[] = "Cliente ya tiene {$max} créditos activos";
        if ($monto > $this->credito_disponible)
            $errores[] = 'Monto excede el crédito disponible';
        $scoreMin = config('creditos.score_minimo_aprobacion', 40);
        if ($this->score_crediticio < $scoreMin)
            $errores[] = "Score insuficiente (mínimo: {$scoreMin})";
        return ['puede_obtener' => empty($errores), 'errores' => $errores];
    }

    public function getPerfilCrediticio(): array
    {
        return [
            'codigo_cliente'          => $this->codigo_cliente,
            'nombre_completo'         => $this->nombre_completo,
            'score_crediticio'        => $this->score_crediticio,
            'clasificacion_score'     => $this->clasificacion_score,
            'nivel_riesgo'            => $this->nivel_riesgo,
            'limite_credito'          => $this->limite_credito,
            'credito_disponible'      => $this->credito_disponible,
            'porcentaje_utilizado'    => $this->porcentaje_credito_utilizado,
            'total_deuda'             => $this->total_deuda,
            'ingreso_mensual'         => $this->ingreso_mensual,
            'gastos_mensuales'        => $this->gastos_mensuales,
            'ingreso_neto'            => $this->ingreso_neto,
            'capacidad_pago'          => $this->capacidad_pago,
            'creditos_activos'        => $this->creditos_activos_count,
            'tiene_vencidos'          => $this->tiene_creditos_vencidos,
            'referencias_verificadas' => $this->referenciasVerificadas()->count(),
            'estado'                  => $this->estado,
        ];
    }

    public function actualizarIndicadores(): void
    {
        $this->actualizarTotalDeuda();
        $this->actualizarScore();
        $this->actualizarNivelRiesgo();
    }
}
