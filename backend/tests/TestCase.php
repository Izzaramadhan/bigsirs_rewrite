<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * RefreshDatabase mengosongkan database yang dipakai test. Supaya tidak pernah
     * menyentuh database kerja (big_simrs) atau database rumah sakit, test di MySQL
     * hanya boleh ke database yang namanya berakhiran _test atau _cek.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $config = $app->make('config');
        $connection = $config->get('database.default');
        $driver = $config->get("database.connections.{$connection}.driver");
        $database = (string) $config->get("database.connections.{$connection}.database");

        if ($driver !== 'sqlite' && preg_match('/_(test|cek)$/', $database) !== 1) {
            throw new RuntimeException(sprintf(
                'Test menolak berjalan di database "%s" (%s) karena isinya akan dihapus. '
                .'Pakai database terpisah berakhiran _test atau _cek, mis. DB_DATABASE=big_simrs_test.',
                $database,
                $driver,
            ));
        }

        return $app;
    }
}
