<?php

namespace Tests\Unit;

use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Note: with Http::fake() the first matching stub wins, so each scenario is a separate test. */
class ExternalApiTest extends TestCase
{
    public function test_geocoding_success(): void
    {
        Http::fake(['*' => Http::response([['lat' => '51.95', 'lon' => '4.14', 'display_name' => 'Rotterdam', 'address' => ['country_code' => 'nl']]], 200)]);

        $r = (new GeocodingService)->geocode('Port of Rotterdam');

        $this->assertSame(51.95, $r['lat']);
        $this->assertSame(4.14, $r['lng']);
        $this->assertSame('NL', $r['country_code']);
    }

    public function test_geocoding_returns_null_on_empty_result(): void
    {
        Http::fake(['*' => Http::response([], 200)]);

        $this->assertNull((new GeocodingService)->geocode('nowhere'));
    }

    public function test_geocoding_returns_null_on_http_error(): void
    {
        Http::fake(['*' => Http::response('boom', 500)]);

        $this->assertNull((new GeocodingService)->geocode('nowhere'));
    }

    public function test_geocoding_returns_null_on_timeout(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->assertNull((new GeocodingService)->geocode('nowhere'));
    }

    public function test_weather_success(): void
    {
        Http::fake(['*' => Http::response(['current' => ['temperature_2m' => 28.4, 'wind_speed_10m' => 12.1, 'weather_code' => 63, 'time' => '2026-01-01T10:00']], 200)]);

        $w = (new WeatherService)->current(1.26, 103.84);

        $this->assertSame('Rain', $w['condition']);
        $this->assertSame(28.4, $w['temperature']);
    }

    public function test_weather_returns_null_on_http_error(): void
    {
        Http::fake(['*' => Http::response('down', 503)]);

        $this->assertNull((new WeatherService)->current(50.5, 5.5));
    }

    public function test_weather_returns_null_when_data_is_missing(): void
    {
        Http::fake(['*' => Http::response(['current' => null], 200)]);

        $this->assertNull((new WeatherService)->current(60.1, 6.1));
    }

    public function test_weather_returns_null_on_timeout(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->assertNull((new WeatherService)->current(10.0, 10.0));
    }
}
