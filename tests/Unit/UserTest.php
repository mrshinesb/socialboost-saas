<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function test_only_explicitly_active_accounts_are_enabled(): void
    {
        $user = new User;
        $this->assertFalse($user->isActive());
        $user->status = 'suspended';
        $this->assertFalse($user->isActive());
        $user->status = 'active';
        $this->assertTrue($user->isActive());
    }
}
