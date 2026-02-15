<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessTelemetryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $deviceId,
        public mixed $psi,
        public int $t3
    ) {}

    public function handle(): void
    {
        // Edge-side processing placeholder: filtering, hazard inference, aggregation, forwarding to cloud, etc.
        Log::info('Telemetry processed', [
            'device_id' => $this->deviceId,
            't3' => $this->t3,
            'psi' => $this->psi,
        ]);

        // Persist to Monitor Log
        \App\Models\TelemetryLog::create([
            'device_id' => $this->deviceId,
            'type' => 'TELEMETRY',
            'payload' => [
                't3' => $this->t3,
                'data' => $this->psi
            ]
        ]);

        // Optional: forward to cloud microservice endpoint or publish to Kafka/MQTT, etc.
    }
}
