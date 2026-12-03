<?php

namespace PulkitJalan\IPGeolocation\Drivers;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class InternetDataDriver extends AbstractIPGeolocationDriver implements IPGeolocationInterface
{
    /**
     * Get array of data using InternetData.
     *
     * Without a key the answer is country level, so city, region,
     * postal code and coordinates are null.
     *
     * @param  string  $ip
     * @return array
     */
    public function get($ip)
    {
        $data = $this->getRaw($ip);

        if (empty($data) || Arr::get($data, 'is_bogon') || ! Arr::get($data, 'location.country')) {
            return $this->getDefault();
        }

        $latitude = Arr::get($data, 'location.latitude');
        $longitude = Arr::get($data, 'location.longitude');

        // a keyed answer without coordinates carries 0 and 0
        if ($latitude === null || $longitude === null || ((float) $latitude === 0.0 && (float) $longitude === 0.0)) {
            $latitude = $longitude = null;
        }

        return [
            'city' => Arr::get($data, 'location.city') ?: null,
            'country' => Arr::get($data, 'location.country_name'),
            'countryCode' => Arr::get($data, 'location.country'),
            'latitude' => $latitude === null ? null : round((float) $latitude, 5),
            'longitude' => $longitude === null ? null : round((float) $longitude, 5),
            'region' => Arr::get($data, 'location.region') ?: null,
            // InternetData returns ISO 3166-2 ("US-CA"), the other drivers the subdivision alone ("CA")
            'regionCode' => Str::after(Arr::get($data, 'location.region_code', ''), '-') ?: null,
            'timezone' => Arr::get($data, 'location.timezone') ?: null,
            'postalCode' => Arr::get($data, 'location.postal_code') ?: null,
        ];
    }

    /**
     * Get the raw IPGeolocation info using InternetData.
     *
     * @param  string  $ip
     * @return array
     */
    public function getRaw($ip)
    {
        $options = [];

        // the key is optional: it adds city, region, postal code and coordinates
        if ($key = Arr::get($this->config, 'key')) {
            $options['headers'] = ['Authorization' => 'Bearer '.$key];
        }

        return json_decode($this->guzzle->get('https://api.internetdata.io/'.$ip, $options)->getBody(), true);
    }
}
