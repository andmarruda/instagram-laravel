<?php

declare(strict_types=1);

$scopes = array_values(array_filter(
    array_map('trim', explode(',', env('INSTAGRAM_SCOPES', 'instagram_business_basic'))),
    static fn (string $scope): bool => $scope !== '',
));

return [
    /*
    |--------------------------------------------------------------------------
    | Instagram App Credentials
    |--------------------------------------------------------------------------
    |
    | Your Instagram App ID and App Secret from the Meta App Dashboard:
    | App Dashboard > Instagram > API setup with Instagram login >
    | Business login settings
    |
    */
    'client_id'     => env('INSTAGRAM_APP_ID'),
    'client_secret' => env('INSTAGRAM_APP_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | OAuth Redirect URI
    |--------------------------------------------------------------------------
    |
    | Must exactly match one of the OAuth redirect URIs registered in the
    | Meta App Dashboard.
    |
    */
    'redirect_uri'  => env('INSTAGRAM_REDIRECT_URI'),

    /*
    |--------------------------------------------------------------------------
    | Default Scopes
    |--------------------------------------------------------------------------
    |
    | Scopes requested by default when building the authorization URL.
    | Available: instagram_business_basic, instagram_business_content_publish,
    |            instagram_business_manage_messages, instagram_business_manage_comments
    |
    */
    'scopes' => $scopes ?: ['instagram_business_basic'],

    /*
    |--------------------------------------------------------------------------
    | Webhook
    |--------------------------------------------------------------------------
    |
    | Registers GET/POST {path}. In the Meta App Dashboard set the callback URL
    | to https://your-app/{path}, the same verify token, and subscribe to the
    | "comments" and "messages" fields. Signatures are checked with client_secret.
    |
    */
    'webhook' => [
        'enabled'      => env('INSTAGRAM_WEBHOOK_ENABLED', false),
        'path'         => env('INSTAGRAM_WEBHOOK_PATH', 'instagram/webhook'),
        'verify_token' => env('INSTAGRAM_WEBHOOK_VERIFY_TOKEN'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Access tokens (default resolver)
    |--------------------------------------------------------------------------
    |
    | [igAccountId => token]. '*' applies to any account. For multi-tenant apps,
    | bind your own Laravel\Contracts\AccessTokenResolver instead.
    |
    */
    'access_tokens' => array_filter([
        '*' => env('INSTAGRAM_ACCESS_TOKEN'),
    ]),

    /*
    |--------------------------------------------------------------------------
    | Comment to DM
    |--------------------------------------------------------------------------
    |
    | "Comment KIT and get the link in your DM". Needs the
    | instagram_business_manage_comments and instagram_business_manage_messages
    | scopes. For rules stored in a database, bind your own
    | Laravel\Contracts\CommentToDmRuleProvider.
    |
    | Rule keys: keywords (array|string), dm, public_reply?, media_id?, account_id?
    |
    */
    'comment_to_dm' => [
        'enabled' => env('INSTAGRAM_COMMENT_TO_DM_ENABLED', true),
        'rules'   => [
            // [
            //     'keywords'     => ['kit'],
            //     'public_reply' => 'Te mandei no direct 📩',
            //     'dm'           => 'Aqui está o kit: https://example.com/kit',
            // ],
        ],
    ],
];
