<?php

namespace Henrotaym\LaravelTrustupMediaIo\Tests\Unit;

use Henrotaym\LaravelTrustupMediaIo\Contracts\Endpoints\MediaEndpointContract;
use Henrotaym\LaravelTrustupMediaIo\Contracts\Models\MediaContract;
use Henrotaym\LaravelTrustupMediaIo\Resources\Models\Media as MediaResource;
use Henrotaym\LaravelTrustupMediaIo\Resources\Responses\Media\_Private\MediaResponse as MediaResponseResource;
use Henrotaym\LaravelTrustupMediaIo\Tests\TestCase;
use Henrotaym\LaravelTrustupMediaIoCommon\Contracts\Requests\Media\DestroyMediaRequestContract;
use Henrotaym\LaravelTrustupMediaIoCommon\Contracts\Requests\Media\GetMediaRequestContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;

class MediaEndpointResponseTest extends TestCase
{
    /** @var array<string, mixed> */
    protected array $rawMedia = [
        'id' => 12,
        'uuid' => 'uuid-1',
        'app_key' => 'worksite',
        'collection' => 'logo',
        'model_type' => 'company',
        'model_id' => '1',
        'name' => 'logo.png',
        'url' => 'https://media.test/uuid-1',
        'width' => 400,
        'height' => 300,
        'custom_properties' => ['alt' => 'Company logo'],
        'optimized' => ['name' => 'optimized', 'url' => 'https://media.test/uuid-1/optimized', 'width' => 200, 'height' => 150],
        'conversions' => [
            ['name' => 'thumbnail', 'url' => 'https://media.test/uuid-1/thumbnail', 'width' => 50, 'height' => 40],
        ],
    ];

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
    public function getting_media_hands_back_the_media_the_server_answered_with()
    {
        Http::fake(fn () => Http::response(['data' => [$this->rawMedia]]));

        $response = $this->app->make(MediaEndpointContract::class)->get($this->getMediaRequest());

        $media = $response->getFirstMedia();
        $this->assertTrue($response->ok());
        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($response->hasMedia());
        $this->assertSame($response->getResponse()->response()->get(true)['data'], [$this->rawMedia]);
        $this->assertSame(12, $media->getId());
        $this->assertSame('uuid-1', $media->getUuid());
        $this->assertSame('uuid-1', $media->getExternalRelationIdentifier());
        $this->assertSame('worksite', $media->getAppKey());
        $this->assertSame('logo', $media->getCollection());
        $this->assertSame('company', $media->getModelType());
        $this->assertSame('1', $media->getModelId());
        $this->assertSame('logo.png', $media->getName());
        $this->assertSame('https://media.test/uuid-1', $media->getUrl());
        $this->assertSame(400, $media->getWidth());
        $this->assertSame(300, $media->getHeight());
        $this->assertTrue($media->hasCustomProperties());
        $this->assertSame(['alt' => 'Company logo'], $media->getCustomProperties());
        $this->assertSame('optimized', $media->getOptimized()->getName());
        $this->assertTrue($media->hasConversions());
        $this->assertSame('thumbnail', $media->getThumbnail()->getName());
        $this->assertNull($media->getConversion('missing'));
        $this->assertEquals($this->rawMedia, $media->toArray());
    }

    #[Test]
    public function an_answer_without_media_hands_back_no_media()
    {
        Http::fake(fn () => Http::response(['data' => []]));

        $response = $this->app->make(MediaEndpointContract::class)->get($this->getMediaRequest());

        $this->assertTrue($response->ok());
        $this->assertFalse($response->hasMedia());
        $this->assertNull($response->getFirstMedia());
        $this->assertSame([], $response->toArray()['data'] ?? []);
    }

    #[Test]
    public function media_given_only_required_attributes_has_no_optional_data()
    {
        $raw = array_diff_key($this->rawMedia, array_flip(['app_key', 'collection', 'name', 'width', 'height', 'custom_properties', 'conversions']));
        Http::fake(fn () => Http::response(['data' => [$raw]]));

        $media = $this->app->make(MediaEndpointContract::class)->get($this->getMediaRequest())->getFirstMedia();

        $this->assertNull($media->getAppKey());
        $this->assertNull($media->getCollection());
        $this->assertNull($media->getName());
        $this->assertNull($media->getWidth());
        $this->assertFalse($media->hasCustomProperties());
        $this->assertFalse($media->hasConversions());
        $this->assertNull($media->getThumbnail());
    }

    #[Test]
    public function a_media_can_be_described_through_its_setters()
    {
        $media = $this->app->make(MediaContract::class);

        $this->assertTrue($media->getConversions()->isEmpty());
        $media->setName('a')->setCollection('b')->setCustomProperties(['c' => 1])->setAppKey('d');
        $this->assertSame(['a', 'b', ['c' => 1], 'd'], [$media->getName(), $media->getCollection(), $media->getCustomProperties(), $media->getAppKey()]);
    }

    #[Test]
    public function media_is_serialized_by_its_resources()
    {
        Http::fake(fn () => Http::response(['data' => [$this->rawMedia]]));
        $response = $this->app->make(MediaEndpointContract::class)->get($this->getMediaRequest());
        $request = Request::create('/');

        $mediaArray = (new MediaResource($response->getFirstMedia()))->toArray($request);
        $responseArray = (new class($response) extends MediaResponseResource {})->toArray($request);

        $this->assertEquals($this->rawMedia, $mediaArray);
        $this->assertSame($response->toArray(), $responseArray);
    }

    #[Test]
    public function a_failed_response_is_serialized_with_the_error_context()
    {
        Exceptions::fake();
        Http::fake(fn () => Http::response(['message' => 'nope'], 500));

        $response = $this->app->make(MediaEndpointContract::class)->get($this->getMediaRequest());

        $this->assertFalse($response->ok());
        $this->assertFalse($response->hasMedia());
        $this->assertIsArray($response->toArray());
    }

    #[Test]
    public function destroying_media_that_the_server_refuses_is_reported_and_failed()
    {
        Exceptions::fake();
        Http::fake(fn () => Http::response(['message' => 'nope'], 500));

        $response = $this->app->make(MediaEndpointContract::class)->destroy($this->destroyMediaRequest());

        $this->assertFalse($response->ok());
        Exceptions::assertReportedCount(1);
    }

    #[Test]
    public function a_request_explicitly_without_app_key_is_sent_without_one()
    {
        Http::fake(function ($request) use (&$sentUrl) {
            $sentUrl = $request->url();

            return Http::response(['data' => []]);
        });

        $this->app->make(MediaEndpointContract::class)->get($this->getMediaRequest()->setAppKey());

        $this->assertStringNotContainsString('app_key', $sentUrl);
    }

    #[Test]
    public function a_request_with_its_own_app_key_keeps_it()
    {
        Http::fake(function ($request) use (&$sentUrl) {
            $sentUrl = $request->url();

            return Http::response(['data' => []]);
        });

        $this->app->make(MediaEndpointContract::class)->get($this->getMediaRequest()->setAppKey('other'));

        $this->assertStringContainsString('app_key=other', $sentUrl);
    }

    protected function getMediaRequest(): GetMediaRequestContract
    {
        return $this->app->make(GetMediaRequestContract::class)
            ->setModelType('company')
            ->setModelId('1');
    }

    protected function destroyMediaRequest(): DestroyMediaRequestContract
    {
        return $this->app->make(DestroyMediaRequestContract::class)
            ->setModelType('company')
            ->setModelId('1')
            ->addUuid('uuid-1');
    }
}
