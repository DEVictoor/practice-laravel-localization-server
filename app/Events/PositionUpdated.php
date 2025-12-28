<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow; // <--- IMPORTANTE
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PositionUpdated implements ShouldBroadcastNow // <--- IMPLEMENTAR ESTO
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public $data;

    // Recibimos los datos crudos del vehículo
    public function __construct($data)
    {
        $this->data = $data;
    }

    // Definimos el nombre del canal de radio: "fleet"
    public function broadcastOn(): array
    {
        return [
            new Channel('fleet'),
        ];
    }

    // El nombre del evento que escuchará Angular
    public function broadcastAs(): string
    {
        return 'position.moved';
    }
}
