<?php

use App\Enums\ComicStatus;

test('comic status has expected cases', function () {
    expect(ComicStatus::cases())->toHaveCount(3);
    expect(ComicStatus::Draft->value)->toBe('draft');
    expect(ComicStatus::Scheduled->value)->toBe('scheduled');
    expect(ComicStatus::Published->value)->toBe('published');
});

test('comic status has label method', function () {
    expect(ComicStatus::Draft->label())->toBe('Draft');
    expect(ComicStatus::Scheduled->label())->toBe('Scheduled');
    expect(ComicStatus::Published->label())->toBe('Published');
});
