<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TelemetryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        $metadata = json_decode($this->device->metadata);
        return [
            "device_uid" => $this->device->device_uid,
            "timestamp" => $this->recorded_at,
            "readings" => [
                "voltage" => $this->voltage,
                "current" => $this->current,
                "temperature" => $this->temperature,
                "battery_level" => $this->battery_level
            ],
            "metadata" => $metadata
        ];
    }
}
