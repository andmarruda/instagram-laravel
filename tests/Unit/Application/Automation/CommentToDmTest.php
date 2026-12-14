<?php

declare(strict_types=1);

namespace Andmarruda\InstagramLaravel\Tests\Unit\Application\Automation;

use Andmarruda\InstagramLaravel\Application\Automation\CommentToDmAutomation;
use Andmarruda\InstagramLaravel\Application\Automation\CommentToDmRule;
use Andmarruda\InstagramLaravel\Application\Webhooks\IncomingComment;
use Andmarruda\InstagramLaravel\Domain\Contracts\CommentModerationClientInterface;
use Andmarruda\InstagramLaravel\Domain\Contracts\MessagingClientInterface;
use PHPUnit\Framework\TestCase;

class CommentToDmTest extends TestCase
{
    public function test_keyword_matching(): void
    {
        $rule = new CommentToDmRule(['kit', 'cardápio'], 'dm');

        $this->assertTrue($rule->matches('a', 'm', 'KIT'));
        $this->assertTrue($rule->matches('a', 'm', 'quero o kit!!'));
        $this->assertTrue($rule->matches('a', 'm', 'Kit 🔥'));
        $this->assertTrue($rule->matches('a', 'm', 'CARDAPIO por favor'));
        $this->assertFalse($rule->matches('a', 'm', 'kitchen'));
        $this->assertFalse($rule->matches('a', 'm', 'legal'));
    }

    public function test_media_and_account_filters(): void
    {
        $rule = new CommentToDmRule(['kit'], 'dm', mediaId: 'm1', accountId: 'a1');

        $this->assertTrue($rule->matches('a1', 'm1', 'kit'));
        $this->assertFalse($rule->matches('a1', 'm2', 'kit'));
        $this->assertFalse($rule->matches('a2', 'm1', 'kit'));
    }

    public function test_sends_dm_and_public_reply_once(): void
    {
        $messaging = $this->createMock(MessagingClientInterface::class);
        $messaging->expects($this->once())->method('sendPrivateReply')->with('acc', 'tok', 'c1', 'Aqui o link');

        $comments = $this->createMock(CommentModerationClientInterface::class);
        $comments->expects($this->once())->method('replyToComment')->with('c1', 'tok', 'Te mandei no direct');

        $automation = new CommentToDmAutomation($messaging, $comments);
        $rules      = [new CommentToDmRule(['kit'], 'Aqui o link', 'Te mandei no direct')];
        $seen       = [];
        $claim      = function (string $id) use (&$seen): bool {
            if (isset($seen[$id])) {
                return false;
            }

            return $seen[$id] = true;
        };

        $comment = new IncomingComment('acc', 'c1', 'kit', 'm1', 'u1', 'ana');

        $this->assertNotNull($automation->handle($comment, $rules, 'tok', $claim));
        $this->assertNull($automation->handle($comment, $rules, 'tok', $claim)); // webhook retry
    }

    public function test_ignores_own_comments_and_thread_replies(): void
    {
        $messaging = $this->createMock(MessagingClientInterface::class);
        $messaging->expects($this->never())->method('sendPrivateReply');

        $automation = new CommentToDmAutomation($messaging, $this->createMock(CommentModerationClientInterface::class));
        $rules      = [new CommentToDmRule(['kit'], 'dm')];
        $claim      = fn () => true;

        $this->assertNull($automation->handle(new IncomingComment('acc', 'c1', 'kit', 'm', 'acc', 'me'), $rules, 'tok', $claim));
        $this->assertNull($automation->handle(new IncomingComment('acc', 'c2', 'kit', 'm', 'u1', 'ana', 'c0'), $rules, 'tok', $claim));
    }
}
