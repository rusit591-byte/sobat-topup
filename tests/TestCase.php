<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Jaring pengaman: tes TIDAK PERNAH boleh menghubungi layanan sungguhan
        // (Midtrans, Google, supplier). Setiap request HTTP wajib dipalsukan dengan Http::fake().
        Http::preventStrayRequests();
    }
}
