<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\deviceRequest;
use App\Models\Alert;
use App\Models\Dailyaggregates;
use App\Models\Devices;
use App\Models\Telemetry;
use Carbon\Carbon;

class DataController extends Controller
{


    public function deviceInformation(deviceRequest $request)
    {
        $validated = $request->validated();

        $devices = Devices::with('location')
            ->when(!empty($validated['status']), function ($query) use ($validated) {
                $status = $validated['status'];
                $query->where('status', 'like', "%{$status}%");
            })
            ->whereHas('location', function ($query) use ($validated) {

                $query->when(!empty($validated['region']) || !empty($validated['country']), function ($q) use ($validated) {

                    $region = $validated['region'] ?? null;
                    $country = $validated['country'] ?? null;
                    $q->where(function ($sub) use ($region, $country) {
                        if ($region) {
                            $sub->where('region', 'like', "%{$region}%");
                        }
                        if ($country) {
                            $sub->orWhere('country', 'like', "%{$country}%");
                        }
                    });
                });
            })
            ->when(!empty($validated['device_type']), function ($query) use ($validated) {
                $device_type =  $validated['device_type'];
                $query->where('device_type', 'like', "%{$device_type}%");
            })
            ->orderBy('id', $validated['orderby'] ?? 'desc')
            ->paginate($validated['limit'] ?? 10);

        if (!$devices) {
            return response()->json(["message" => "Success", "data" => []], 404);
        }

        return response()->json(["message" => "Success", "data" => $devices], 200);
    }


    public function latestTelemetry()
    {
        $since = Carbon::now();
        $telemetry = Alert::with('device')->orderBy("created_at", 'desc')->paginate(10);
        return response()->json(["message" => "Success", "data" => $telemetry], 200);
    }

    public function telemetryHistory(Request $request)
    {
        $validated = $request->validate([
            "device_uid" => "nullable|string|exists:devices,device_uid",  //d34f8b5c-e4bc-451b-9bda-fe941d454d8c
            'from_date' => "nullable|date_format:Y-m-d",
            'to_date' => "nullable|date_format:Y-m-d"
        ]);
        $device =  Devices::with('alert')->when(!empty($validated['device_uid']), function ($query) use ($validated) {
            $query->where('device_uid', $validated['device_uid']);
        })
            ->whereHas('alert', function ($query) use ($validated) {
                $query->when(!empty($validated['from_date']) && !empty($validated['to_date']), function ($q) use ($validated) {
                    $from_date =  Carbon::parse($validated['from_date']);
                    $to_date =  Carbon::parse($validated['to_date']) > Carbon::now() ? Carbon::now() : Carbon::parse($validated['to_date']);
                    $q->whereBetween("created_at", [$from_date, $to_date]);
                });
            })
            ->paginate(10);
        return response()->json(["message" => "Success", "data" => $device], 200);
    }


    public function daily_aggregated(Request $request)
    {
        $validated = $request->validate([
            'from_date' => "nullable|date_format:Y-m-d",
            'to_date' => "nullable|date_format:Y-m-d"
        ]);
        $device =  Dailyaggregates::with('device')

            ->when(!empty($validated['from_date']) && !empty($validated['to_date']), function ($q) use ($validated) {
                $from_date =  Carbon::parse($validated['from_date']);
                $to_date =  Carbon::parse($validated['to_date']) > Carbon::now() ? Carbon::now() : Carbon::parse($validated['to_date']);
                $q->whereBetween("date", [$from_date, $to_date]);
            })

            ->paginate(10);
        return response()->json(["message" => "Success", "data" => $device], 200);
    }
}
