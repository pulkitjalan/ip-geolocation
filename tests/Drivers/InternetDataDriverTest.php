<?php

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Response;
use PulkitJalan\IPGeolocation\IPGeolocation;
use PulkitJalan\IPGeolocation\Exceptions\InvalidDriverException;

test('internetdata driver without a key', function () {
    $config = [
        'driver' => 'internetdata',
    ];

    /** @var \Mockery\MockInterface|\GuzzleHttp\Client $client */
    $client = Mockery::mock(Client::class);

    $client->shouldReceive('get')
        ->withArgs(function ($url, $options) {
            return $url === 'https://api.internetdata.io/81.2.69.160' && ! isset($options['headers']);
        })
        ->once()
        ->andReturn(
            new Response(200, [], file_get_contents(__DIR__.'/../data/internetdata-81.2.69.160.json'))
        );

    $ip = new IPGeolocation($config, $client);
    $ip = $ip->setIp($this->validIp);

    expect($ip->get())->toEqual([
        'city' => null,
        'country' => 'United Kingdom',
        'countryCode' => 'GB',
        'latitude' => null,
        'longitude' => null,
        'region' => null,
        'regionCode' => null,
        'timezone' => 'Europe/London',
        'postalCode' => null,
    ]);

    expect($ip->getCountry())->toEqual('United Kingdom');
    expect($ip->getCity())->toEqual('');
});

test('internetdata driver with a key', function () {
    $config = [
        'driver' => 'internetdata',
        'internetdata' => [
            'key' => 'test-key',
        ],
    ];

    /** @var \Mockery\MockInterface|\GuzzleHttp\Client $client */
    $client = Mockery::mock(Client::class);

    $client->shouldReceive('get')
        ->withArgs(function ($url, $options) {
            return $url === 'https://api.internetdata.io/8.8.8.8'
                && $options['headers']['Authorization'] === 'Bearer test-key';
        })
        ->once()
        ->andReturn(
            new Response(200, [], json_encode([
                'ip' => '8.8.8.8',
                'is_bogon' => false,
                'location' => [
                    'country' => 'US',
                    'country_name' => 'United States',
                    'timezone' => 'America/Los_Angeles',
                    'region' => 'California',
                    'region_code' => 'US-CA',
                    'city' => 'Mountain View',
                    'postal_code' => '94040',
                    'latitude' => 37.38605,
                    'longitude' => -122.08385,
                ],
            ]))
        );

    $ip = new IPGeolocation($config, $client);
    $ip = $ip->setIp('8.8.8.8');

    expect($ip->get())
        ->toHaveKey('city', 'Mountain View')
        ->toHaveKey('country', 'United States')
        ->toHaveKey('countryCode', 'US')
        ->toHaveKey('latitude', 37.38605)
        ->toHaveKey('longitude', -122.08385)
        ->toHaveKey('region', 'California')
        ->toHaveKey('regionCode', 'CA')
        ->toHaveKey('timezone', 'America/Los_Angeles')
        ->toHaveKey('postalCode', '94040');
});

test('internetdata driver ignores coordinates of 0 and 0', function () {
    $config = [
        'driver' => 'internetdata',
    ];

    /** @var \Mockery\MockInterface|\GuzzleHttp\Client $client */
    $client = Mockery::mock(Client::class);

    $client->shouldReceive('get')
        ->once()
        ->andReturn(
            new Response(200, [], json_encode([
                'is_bogon' => false,
                'location' => [
                    'country' => 'GB',
                    'country_name' => 'United Kingdom',
                    'timezone' => 'Europe/London',
                    'region' => '',
                    'region_code' => '',
                    'city' => '',
                    'postal_code' => '',
                    'latitude' => 0,
                    'longitude' => 0,
                ],
            ]))
        );

    $ip = new IPGeolocation($config, $client);
    $ip = $ip->setIp($this->validIp);

    expect($ip->get())
        ->toHaveKey('countryCode', 'GB')
        ->toHaveKey('city', null)
        ->toHaveKey('latitude', null)
        ->toHaveKey('longitude', null)
        ->toHaveKey('regionCode', null);
});

test('internetdata driver returns default values for a private address', function () {
    $config = [
        'driver' => 'internetdata',
    ];

    /** @var \Mockery\MockInterface|\GuzzleHttp\Client $client */
    $client = Mockery::mock(Client::class);

    $client->shouldReceive('get')
        ->once()
        ->andReturn(
            new Response(200, [], json_encode([
                'ip' => '127.0.0.1',
                'is_bogon' => true,
                'location' => [
                    'continent' => '',
                    'country' => '',
                    'country_name' => '',
                    'timezone' => '',
                ],
            ]))
        );

    $ip = new IPGeolocation($config, $client);
    $ip = $ip->setIp($this->invalidIp);

    expect($ip->get())->toEqual([
        'city' => null,
        'country' => null,
        'countryCode' => null,
        'latitude' => null,
        'longitude' => null,
        'region' => null,
        'regionCode' => null,
        'timezone' => null,
        'postalCode' => null,
    ]);

    expect($ip->getCountry())->toEqual('');
});

test('internetdata is a supported driver', function () {
    expect(new IPGeolocation(['driver' => 'internetdata']))->toBeInstanceOf(IPGeolocation::class);
    expect(fn () => new IPGeolocation(['driver' => 'internetdata-typo']))->toThrow(InvalidDriverException::class);
});
