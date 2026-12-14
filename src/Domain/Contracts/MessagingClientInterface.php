<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Domain\Contracts;

interface MessagingClientInterface
{
    /**
     * Send a private reply (DM) to the author of a comment.
     * Meta allows ONE private reply per comment, within 7 days of the comment.
     *
     * @see https://developers.facebook.com/docs/instagram-platform/private-replies
     *
     * @return string Message ID
     */
    public function sendPrivateReply(string $igId, string $accessToken, string $commentId, string $text): string;

    /**
     * Send a text DM to a user (IGSID). Only works inside the 24h window
     * opened by the user's last message.
     *
     * @return string Message ID
     */
    public function sendMessage(string $igId, string $accessToken, string $recipientId, string $text): string;
}
