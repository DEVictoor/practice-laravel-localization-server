<?php

namespace App\Console\Commands;

use App\Events\PositionUpdated;
use Illuminate\Console\Command;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Redis;
use Carbon\Carbon;

class FleetSimulator extends Command
{
    protected $signature = 'fleet:simulate';
    protected $description = 'Simula tráfico orbital fluido';
    protected $varial_ok = "No encuentro fallas en su logica";

    public function handle()
    {
        $vehicleCount = Vehicle::count();

        // 1. HEADER BONITO (Usando componentes de Laravel UI)
        $this->newLine();
        $this->components->info("🚀 INICIANDO SIMULADOR DE FLOTA ORBITAL");

        $this->components->twoColumnDetail('Vehículos Activos', $vehicleCount);
        $this->components->twoColumnDetail('Centro', 'Tacna, PE');
        $this->components->twoColumnDetail('Modo', 'Trigonometría (Seno/Coseno)');
        $this->components->twoColumnDetail('Destino', 'Redis + Reverb (WebSockets)');

        $this->newLine();

        // Cargar datos iniciales...
        $vehicles = Vehicle::all();
        $centerLat = -18.0146;
        $centerLng = -70.2536;
        $fleetState = [];

        // Inicialización de estados...
        foreach ($vehicles as $index => $v) {
            $fleetState[$v->id] = [
                'radius' => 0.005 + ($index % 20) * 0.001,
                'angle' => deg2rad($index * (360 / count($vehicles))),
                'speed' => ($index % 2 == 0 ? 1 : -1) * (random_int(30, 80) / 1000),
                'plate' => $v->plate,
            ];
        }

        // BUCLE PRINCIPAL
        while (true) {
            $startTime = microtime(true); // Cronómetro inicio
            $totalSpeed = 0;

            // INICIO PIPELINE: Preparamos todos los comandos para enviarlos juntos
            Redis::pipeline(function ($pipe) use (&$fleetState, $centerLat, $centerLng, &$totalSpeed) {
                foreach ($fleetState as $id => &$state) {
                    // --- LÓGICA DE MOVIMIENTO ---
                    $state['angle'] += $state['speed'];
                    $newLat = $centerLat + ($state['radius'] * cos($state['angle']));
                    $newLng = $centerLng + ($state['radius'] * sin($state['angle']));

                    $degrees = rad2deg($state['angle']);

                    $offset = $state['speed'] > 0 ? 180 : 0;
                    $heading = ($degrees + $offset) % 360;

                    $currentSpeed = rand(30, 90); // Asegúrate de calcularla
                    $totalSpeed += $currentSpeed;

                    $payload = [
                        'heading' => $heading ?? 0,
                        'vehicle_id' => $id,
                        'plate' => $state['plate'],
                        'lat' => $newLat,
                        'speed' => $totalSpeed,
                        'lng' => $newLng,
                        'reported_at' => Carbon::now()->toIso8601String(),
                    ];

                    // USAMOS $pipe EN LUGAR DE Redis::
                    // Esto solo "encola" el comando en memoria, no lo envía todavía
                    $pipe->rpush('gps_ingest_queue', json_encode($payload));

                    // El evento de Reverb SI lo enviamos ya (es UDP/rápido)
                    PositionUpdated::dispatch($payload);
                }
            }); // <--- AQUÍ SE ENVÍAN LOS 250 COMANDOS A REDIS DE GOLPE

            // --- DISPARAR WORKER SI ES NECESARIO ---
            $queueSize = Redis::llen('gps_ingest_queue');
            if ($queueSize >= 1000) {
                \App\Jobs\ProcessPositionBatch::dispatch();
            }

            // --- CÁLCULO DE MÉTRICAS ---
            $executionTime = round((microtime(true) - $startTime) * 1000); // en ms
            $memoryUsage = round(memory_get_usage() / 1024 / 1024, 2); // en MB
            $avgSpeed = round($totalSpeed / count($vehicles));
            $timestamp = Carbon::now()->format('H:i:s');

            // --- LOG PROFESIONAL ---
            // Usamos colores para identificar salud del sistema
            // Verde = Todo bien. Rojo = Cola llena o Lento.

            if ($queueSize < 2000) {
                $queueColor = 'info';    // Verde/Azul
            } elseif ($queueSize < 5000) {
                $queueColor = 'comment'; // Amarillo
            } else {
                $queueColor = 'error';   // Rojo
            }

            $timeColor = $executionTime < 500 ? 'comment' : 'error';

            $this->line(sprintf(
                "[%s] 📡 <info>%d</info> Autos | 💨 Vel: <comment>%d</comment> km/h | 📥 Cola: <%s>%d</%s> | 💾 %s MB | ⏱️ <%s>%s ms</%s>",
                $timestamp,
                count($vehicles),
                $avgSpeed,
                $queueColor,
                $queueSize,
                $queueColor, // <--- Aquí usa la nueva variable
                $memoryUsage,
                $timeColor,
                $executionTime,
                $timeColor
            ));

            // Ajusta el sleep según tu preferencia (aquí 1 segundo)
            sleep(1);
        }
    }
}
