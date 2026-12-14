<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Laravel;

use Andmarruda\InstagramLaravel\Application\Automation\CommentToDmAutomation;
use Andmarruda\InstagramLaravel\Application\UseCases\CheckContainerStatusUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\CreateCarouselContainerUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\CreateImageContainerUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\CreateVideoContainerUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\DeleteCommentUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\ExchangeCodeForTokenUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\GetAuthorizationUrlUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\GetCommentRepliesUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\GetLongLivedTokenUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\GetAccountInsightsUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\GetMediaCommentsUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\GetMediaInsightsUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\GetPublishingLimitUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\GetMediaUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\HideCommentUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\ListMediaUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\PublishContainerUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\RefreshLongLivedTokenUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\ReplyToCommentUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\SendDirectMessageUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\SendPrivateReplyUseCase;
use Andmarruda\InstagramLaravel\Application\UseCases\ToggleMediaCommentsUseCase;
use Andmarruda\InstagramLaravel\Domain\Contracts\CommentModerationClientInterface;
use Andmarruda\InstagramLaravel\Domain\Contracts\ContentPublishingClientInterface;
use Andmarruda\InstagramLaravel\Domain\Contracts\InsightsClientInterface;
use Andmarruda\InstagramLaravel\Domain\Contracts\MediaClientInterface;
use Andmarruda\InstagramLaravel\Domain\Contracts\MessagingClientInterface;
use Andmarruda\InstagramLaravel\Domain\Contracts\OAuthClientInterface;
use Andmarruda\InstagramLaravel\Infrastructure\Http\InstagramCommentModerationHttpAdapter;
use Andmarruda\InstagramLaravel\Infrastructure\Http\InstagramContentPublishingHttpAdapter;
use Andmarruda\InstagramLaravel\Infrastructure\Http\InstagramInsightsHttpAdapter;
use Andmarruda\InstagramLaravel\Infrastructure\Http\InstagramMediaHttpAdapter;
use Andmarruda\InstagramLaravel\Infrastructure\Http\InstagramMessagingHttpAdapter;
use Andmarruda\InstagramLaravel\Laravel\Contracts\AccessTokenResolver;
use Andmarruda\InstagramLaravel\Laravel\Contracts\CommentToDmRuleProvider;
use Andmarruda\InstagramLaravel\Laravel\Events\InstagramCommentReceived;
use Andmarruda\InstagramLaravel\Laravel\Listeners\HandleCommentToDm;
use Andmarruda\InstagramLaravel\Infrastructure\Http\InstagramOAuthHttpAdapter;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class InstagramServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/config/instagram.php',
            'instagram'
        );

        // Shared HTTP client with sensible timeouts.
        $this->app->singleton(ClientInterface::class, fn () => new Client([
            'timeout'         => 30,
            'connect_timeout' => 5,
        ]));

        // --- OAuth ---

        $this->app->singleton(OAuthClientInterface::class, function ($app) {
            $config = $app->make('config')->get('instagram');

            return new InstagramOAuthHttpAdapter(
                httpClient: $app->make(ClientInterface::class),
                clientId: $config['client_id'] ?? '',
                clientSecret: $config['client_secret'] ?? '',
            );
        });

        $this->app->bind(GetAuthorizationUrlUseCase::class, fn ($app) =>
            new GetAuthorizationUrlUseCase($app->make(OAuthClientInterface::class)));

        $this->app->bind(ExchangeCodeForTokenUseCase::class, fn ($app) =>
            new ExchangeCodeForTokenUseCase($app->make(OAuthClientInterface::class)));

        $this->app->bind(GetLongLivedTokenUseCase::class, fn ($app) =>
            new GetLongLivedTokenUseCase($app->make(OAuthClientInterface::class)));

        $this->app->bind(RefreshLongLivedTokenUseCase::class, fn ($app) =>
            new RefreshLongLivedTokenUseCase($app->make(OAuthClientInterface::class)));

        // --- Content Publishing ---

        $this->app->singleton(ContentPublishingClientInterface::class, fn ($app) =>
            new InstagramContentPublishingHttpAdapter($app->make(ClientInterface::class)));

        $this->app->bind(CreateImageContainerUseCase::class, fn ($app) =>
            new CreateImageContainerUseCase($app->make(ContentPublishingClientInterface::class)));

        $this->app->bind(CreateVideoContainerUseCase::class, fn ($app) =>
            new CreateVideoContainerUseCase($app->make(ContentPublishingClientInterface::class)));

        $this->app->bind(CreateCarouselContainerUseCase::class, fn ($app) =>
            new CreateCarouselContainerUseCase($app->make(ContentPublishingClientInterface::class)));

        $this->app->bind(CheckContainerStatusUseCase::class, fn ($app) =>
            new CheckContainerStatusUseCase($app->make(ContentPublishingClientInterface::class)));

        $this->app->bind(PublishContainerUseCase::class, fn ($app) =>
            new PublishContainerUseCase($app->make(ContentPublishingClientInterface::class)));

        $this->app->bind(GetPublishingLimitUseCase::class, fn ($app) =>
            new GetPublishingLimitUseCase($app->make(ContentPublishingClientInterface::class)));

        // --- Insights ---

        $this->app->singleton(InsightsClientInterface::class, fn ($app) =>
            new InstagramInsightsHttpAdapter($app->make(ClientInterface::class)));

        $this->app->bind(GetAccountInsightsUseCase::class, fn ($app) =>
            new GetAccountInsightsUseCase($app->make(InsightsClientInterface::class)));

        $this->app->bind(GetMediaInsightsUseCase::class, fn ($app) =>
            new GetMediaInsightsUseCase($app->make(InsightsClientInterface::class)));

        // --- Comment Moderation ---

        $this->app->singleton(CommentModerationClientInterface::class, fn ($app) =>
            new InstagramCommentModerationHttpAdapter($app->make(ClientInterface::class)));

        $this->app->bind(GetMediaCommentsUseCase::class, fn ($app) =>
            new GetMediaCommentsUseCase($app->make(CommentModerationClientInterface::class)));

        $this->app->bind(GetCommentRepliesUseCase::class, fn ($app) =>
            new GetCommentRepliesUseCase($app->make(CommentModerationClientInterface::class)));

        $this->app->bind(ReplyToCommentUseCase::class, fn ($app) =>
            new ReplyToCommentUseCase($app->make(CommentModerationClientInterface::class)));

        $this->app->bind(HideCommentUseCase::class, fn ($app) =>
            new HideCommentUseCase($app->make(CommentModerationClientInterface::class)));

        $this->app->bind(DeleteCommentUseCase::class, fn ($app) =>
            new DeleteCommentUseCase($app->make(CommentModerationClientInterface::class)));

        $this->app->bind(ToggleMediaCommentsUseCase::class, fn ($app) =>
            new ToggleMediaCommentsUseCase($app->make(CommentModerationClientInterface::class)));

        // --- Media (list posts) ---

        $this->app->singleton(MediaClientInterface::class, fn ($app) =>
            new InstagramMediaHttpAdapter($app->make(ClientInterface::class)));

        $this->app->bind(ListMediaUseCase::class, fn ($app) =>
            new ListMediaUseCase($app->make(MediaClientInterface::class)));

        $this->app->bind(GetMediaUseCase::class, fn ($app) =>
            new GetMediaUseCase($app->make(MediaClientInterface::class)));

        // --- Messaging (DM) ---

        $this->app->singleton(MessagingClientInterface::class, fn ($app) =>
            new InstagramMessagingHttpAdapter($app->make(ClientInterface::class)));

        $this->app->bind(SendPrivateReplyUseCase::class, fn ($app) =>
            new SendPrivateReplyUseCase($app->make(MessagingClientInterface::class)));

        $this->app->bind(SendDirectMessageUseCase::class, fn ($app) =>
            new SendDirectMessageUseCase($app->make(MessagingClientInterface::class)));

        // --- Comment to DM automation ---

        $this->app->bind(CommentToDmAutomation::class, fn ($app) => new CommentToDmAutomation(
            $app->make(MessagingClientInterface::class),
            $app->make(CommentModerationClientInterface::class),
        ));

        // Override these two in your app to read tokens/rules from the database.
        $this->app->bindIf(AccessTokenResolver::class, fn ($app) =>
            new ConfigAccessTokenResolver((array) $app->make('config')->get('instagram.access_tokens', [])));

        $this->app->bindIf(CommentToDmRuleProvider::class, fn ($app) =>
            new ConfigCommentToDmRuleProvider((array) $app->make('config')->get('instagram.comment_to_dm.rules', [])));

        // --- Manager ---

        $this->app->singleton(InstagramManager::class, fn ($app) => new InstagramManager(
            $app->make(GetAuthorizationUrlUseCase::class),
            $app->make(ExchangeCodeForTokenUseCase::class),
            $app->make(GetLongLivedTokenUseCase::class),
            $app->make(RefreshLongLivedTokenUseCase::class),
            $app->make(CreateImageContainerUseCase::class),
            $app->make(CreateVideoContainerUseCase::class),
            $app->make(CreateCarouselContainerUseCase::class),
            $app->make(CheckContainerStatusUseCase::class),
            $app->make(PublishContainerUseCase::class),
            $app->make(GetPublishingLimitUseCase::class),
            $app->make(GetAccountInsightsUseCase::class),
            $app->make(GetMediaInsightsUseCase::class),
            $app->make(GetMediaCommentsUseCase::class),
            $app->make(GetCommentRepliesUseCase::class),
            $app->make(ReplyToCommentUseCase::class),
            $app->make(HideCommentUseCase::class),
            $app->make(DeleteCommentUseCase::class),
            $app->make(ToggleMediaCommentsUseCase::class),
            $app->make(SendPrivateReplyUseCase::class),
            $app->make(SendDirectMessageUseCase::class),
            $app->make(ListMediaUseCase::class),
            $app->make(GetMediaUseCase::class),
        ));
    }

    public function boot(): void
    {
        if ($this->app->make('config')->get('instagram.webhook.enabled')) {
            $this->loadRoutesFrom(__DIR__ . '/routes/webhook.php');
        }

        if ($this->app->make('config')->get('instagram.comment_to_dm.enabled', true)) {
            Event::listen(InstagramCommentReceived::class, HandleCommentToDm::class);
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/config/instagram.php' => config_path('instagram.php'),
            ], 'instagram-config');
        }
    }
}
