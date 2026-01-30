<?php

use App\Enums\AssetCategory;

test('asset category has expected cases', function () {
    expect(AssetCategory::cases())->toHaveCount(5);
    expect(AssetCategory::Character->value)->toBe('character');
    expect(AssetCategory::Background->value)->toBe('background');
    expect(AssetCategory::Prop->value)->toBe('prop');
    expect(AssetCategory::Bubble->value)->toBe('bubble');
    expect(AssetCategory::Effect->value)->toBe('effect');
});

test('asset category has label method', function () {
    expect(AssetCategory::Character->label())->toBe('Character');
    expect(AssetCategory::Bubble->label())->toBe('Bubble');
});
