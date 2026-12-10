<?php

namespace Henrotaym\LaravelTrustupMediaIo\Tests\Unit;

use Henrotaym\LaravelApiClient\Exceptions\RequestRelatedException;
use Henrotaym\LaravelTrustupMediaIo\Contracts\Endpoints\MediaEndpointContract;
use Henrotaym\LaravelTrustupMediaIo\Tests\TestCase;
use Henrotaym\LaravelTrustupMediaIoCommon\Contracts\Models\StorableMediaContract;
use Henrotaym\LaravelTrustupMediaIoCommon\Contracts\Requests\Media\DestroyMediaRequestContract;
use Henrotaym\LaravelTrustupMediaIoCommon\Contracts\Requests\Media\GetMediaRequestContract;
use Henrotaym\LaravelTrustupMediaIoCommon\Contracts\Requests\Media\StoreMediaRequestContract;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;

class MediaEndpointTimeoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'laravel_trustup_media_io.media_url' => 'https://media.test',
            'laravel_trustup_media_io.app_key' => 'worksite',
            'trustup-server-authorization.authorization_value' => 'secret',
        ]);
    }

    #[Test]
    public function getting_media_stops_waiting_after_the_default_read_limit_of_3_seconds()
    {
        $this->fakeMediaServerCapturingTimeouts($timeouts);

        $this->app->make(MediaEndpointContract::class)->get($this->getMediaRequest());

        $this->assertSame([3], $timeouts);
    }

    #[Test]
    public function searching_media_stops_waiting_after_the_default_read_limit_of_3_seconds()
    {
        $this->fakeMediaServerCapturingTimeouts($timeouts);

        $this->app->make(MediaEndpointContract::class)->search($this->getMediaRequest());

        $this->assertSame([3], $timeouts);
    }

    #[Test]
    public function storing_media_stops_waiting_after_the_default_upload_limit_of_10_seconds()
    {
        $this->fakeMediaServerCapturingTimeouts($timeouts);

        $this->app->make(MediaEndpointContract::class)->store($this->storeMediaRequest());

        $this->assertSame([10], $timeouts);
    }

    #[Test]
    public function destroying_media_keeps_the_default_wait_of_30_seconds()
    {
        $this->fakeMediaServerCapturingTimeouts($timeouts);

        $this->app->make(MediaEndpointContract::class)->destroy($this->destroyMediaRequest());

        $this->assertSame([30], $timeouts);
    }

    #[Test]
    public function configured_limits_replace_the_defaults()
    {
        config([
            'laravel_trustup_media_io.read_timeout' => 5,
            'laravel_trustup_media_io.upload_timeout' => 20,
        ]);
        $this->fakeMediaServerCapturingTimeouts($timeouts);
        $endpoint = $this->app->make(MediaEndpointContract::class);

        $endpoint->get($this->getMediaRequest());
        $endpoint->search($this->getMediaRequest());
        $endpoint->store($this->storeMediaRequest());

        $this->assertSame([5, 5, 20], $timeouts);
    }

    #[Test]
    public function a_search_and_a_store_sent_the_same_way_keep_their_own_limit()
    {
        $this->fakeMediaServerCapturingTimeouts($timeouts);
        $endpoint = $this->app->make(MediaEndpointContract::class);

        $endpoint->search($this->getMediaRequest());
        $endpoint->store($this->storeMediaRequest());

        $this->assertSame([3, 10], $timeouts);
    }

    #[Test]
    public function an_unanswered_call_gives_a_failed_response_and_is_reported()
    {
        Exceptions::fake();
        Http::fake(fn () => Http::failedConnection());
        $endpoint = $this->app->make(MediaEndpointContract::class);

        $searchResponse = $endpoint->search($this->getMediaRequest());
        $storeResponse = $endpoint->store($this->storeMediaRequest());

        $this->assertFalse($searchResponse->ok());
        $this->assertFalse($storeResponse->ok());
        Exceptions::assertReportedCount(2);
        Exceptions::assertReported(RequestRelatedException::class);
    }

    #[Test]
    public function an_answer_within_the_limit_gives_a_successful_response()
    {
        Http::fake(fn () => Http::response(['data' => []]));

        $response = $this->app->make(MediaEndpointContract::class)->get($this->getMediaRequest());

        $this->assertTrue($response->ok());
    }

    protected function fakeMediaServerCapturingTimeouts(?array &$timeouts): void
    {
        $timeouts = [];

        Http::fake(function ($request, array $options) use (&$timeouts) {
            $timeouts[] = $options['timeout'] ?? null;

            return Http::response(['data' => []]);
        });
    }

    protected function storeMediaRequest(): StoreMediaRequestContract
    {
        $media = $this->app->make(StorableMediaContract::class)
            ->setResource('logo content')
            ->setAsString()
            ->setName('logo.png');

        return $this->app->make(StoreMediaRequestContract::class)
            ->setModelType('company')
            ->setModelId('1')
            ->addMedia($media);
    }

    protected function destroyMediaRequest(): DestroyMediaRequestContract
    {
        return $this->app->make(DestroyMediaRequestContract::class)
            ->setModelType('company')
            ->setModelId('1')
            ->addUuid('uuid-1');
    }

    protected function getMediaRequest(): GetMediaRequestContract
    {
        return $this->app->make(GetMediaRequestContract::class)
            ->setModelType('company')
            ->setModelId('1');
    }
}
