<?php

namespace Tests\Feature;

use Tests\TestCase;

class DeleteAccountPageTest extends TestCase
{
    public function test_delete_account_page_is_accessible_without_authentication(): void
    {
        $this->get('/delete-account')
            ->assertOk()
            ->assertSee('Permintaan Penghapusan Akun')
            ->assertSee('mySBUM Polibatam');
    }
}
