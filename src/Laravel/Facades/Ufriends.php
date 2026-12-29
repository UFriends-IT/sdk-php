<?php

declare(strict_types=1);

namespace Ufriends\Sdk\Laravel\Facades;

use Ufriends\Sdk\UfriendsClient;

if (class_exists(\Illuminate\Support\Facades\Facade::class)) {
    /**
     * @method static \Ufriends\Sdk\Resources\DiscoveryResource discovery()
     * @method static \Ufriends\Sdk\Resources\ServicesResource services()
     * @method static \Ufriends\Sdk\Resources\IdentityResource identity()
     * @method static \Ufriends\Sdk\Resources\ManualServicesResource manualServices()
     * @method static \Ufriends\Sdk\Resources\PinsResource pins()
     * @method static \Ufriends\Sdk\Resources\WalletResource wallet()
     * @method static \Ufriends\Sdk\Resources\BulkResource bulk()
     * @method static \Ufriends\Sdk\Resources\WebhooksResource webhooks()
     * @see \Ufriends\Sdk\UfriendsClient
     */
    class Ufriends extends \Illuminate\Support\Facades\Facade
    {
        protected static function getFacadeAccessor(): string
        {
            return UfriendsClient::class;
        }
    }
}
