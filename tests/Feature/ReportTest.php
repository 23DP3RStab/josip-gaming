<?php

use App\Models\Report;
use App\Models\User;

test('user can report another user with reason and details', function () {
    $reporter = User::factory()->create();
    $target = User::factory()->create();

    $this->actingAs($reporter)
        ->post(route('report.store'), [
            'reported_id' => $target->id,
            'reason' => 'Toxic language',
            'details' => 'Repeated insults in lobby chat.',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('reports', [
        'reporter_id' => $reporter->id,
        'reported_id' => $target->id,
        'reason' => 'Toxic language',
        'details' => 'Repeated insults in lobby chat.',
        'status' => Report::STATUS_PENDING,
    ]);
});

test('user cannot report themselves', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('report.store'), [
            'reported_id' => $user->id,
            'reason' => 'Testing',
        ])
        ->assertSessionHasErrors('reported_id');
});
