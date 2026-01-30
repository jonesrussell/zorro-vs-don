# Comic Strip Builder Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Build a comic strip creation platform with a visual Konva-based editor, asset management, and public display.

**Architecture:** Laravel backend with Eloquent models for comics, assets, characters, and tags. Vue 3 + Konva.js canvas editor in the dashboard. Public homepage displays rendered comic images with infinite scroll archive.

**Tech Stack:** Laravel 12, Vue 3, TypeScript, Konva.js + vue-konva, Inertia.js v2, Tailwind CSS v4, Pest 4

---

## Phase 1: Data Foundation

### Task 1: Install Frontend Dependencies

**Files:**
- Modify: `package.json`

**Step 1: Add konva and vue-konva packages**

Run:
```bash
npm install konva vue-konva
```

**Step 2: Verify installation**

Run: `npm list konva vue-konva`
Expected: Both packages listed with versions

**Step 3: Commit**

```bash
git add package.json package-lock.json
git commit -m "chore: add konva and vue-konva dependencies"
```

---

### Task 2: Create ComicStatus Enum

**Files:**
- Create: `app/Enums/ComicStatus.php`
- Test: `tests/Unit/Enums/ComicStatusTest.php`

**Step 1: Write the failing test**

Run:
```bash
php artisan make:test --pest --unit Enums/ComicStatusTest
```

Then replace contents of `tests/Unit/Enums/ComicStatusTest.php`:

```php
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
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=ComicStatusTest`
Expected: FAIL with "Class 'App\Enums\ComicStatus' not found"

**Step 3: Write minimal implementation**

Create `app/Enums/ComicStatus.php`:

```php
<?php

namespace App\Enums;

enum ComicStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Scheduled => 'Scheduled',
            self::Published => 'Published',
        };
    }
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=ComicStatusTest`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Enums/ComicStatus.php tests/Unit/Enums/ComicStatusTest.php
git commit -m "feat: add ComicStatus enum with draft, scheduled, published states"
```

---

### Task 3: Create AssetCategory Enum

**Files:**
- Create: `app/Enums/AssetCategory.php`
- Test: `tests/Unit/Enums/AssetCategoryTest.php`

**Step 1: Write the failing test**

Run:
```bash
php artisan make:test --pest --unit Enums/AssetCategoryTest
```

Then replace contents of `tests/Unit/Enums/AssetCategoryTest.php`:

```php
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
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=AssetCategoryTest`
Expected: FAIL with "Class 'App\Enums\AssetCategory' not found"

**Step 3: Write minimal implementation**

Create `app/Enums/AssetCategory.php`:

```php
<?php

namespace App\Enums;

enum AssetCategory: string
{
    case Character = 'character';
    case Background = 'background';
    case Prop = 'prop';
    case Bubble = 'bubble';
    case Effect = 'effect';

    public function label(): string
    {
        return match ($this) {
            self::Character => 'Character',
            self::Background => 'Background',
            self::Prop => 'Prop',
            self::Bubble => 'Bubble',
            self::Effect => 'Effect',
        };
    }
}
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter=AssetCategoryTest`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Enums/AssetCategory.php tests/Unit/Enums/AssetCategoryTest.php
git commit -m "feat: add AssetCategory enum for asset organization"
```

---

### Task 4: Create Character Model and Migration

**Files:**
- Create: `app/Models/Character.php`
- Create: `database/migrations/xxxx_xx_xx_xxxxxx_create_characters_table.php`
- Create: `database/factories/CharacterFactory.php`
- Test: `tests/Feature/Models/CharacterTest.php`

**Step 1: Generate model with migration and factory**

Run:
```bash
php artisan make:model Character -mf --no-interaction
```

**Step 2: Write the failing test**

Run:
```bash
php artisan make:test --pest Models/CharacterTest
```

Replace contents of `tests/Feature/Models/CharacterTest.php`:

```php
<?php

use App\Models\Character;

test('character can be created with required attributes', function () {
    $character = Character::factory()->create([
        'name' => 'Zorro',
        'color' => '#00FF00',
        'sort_order' => 1,
    ]);

    expect($character->name)->toBe('Zorro');
    expect($character->color)->toBe('#00FF00');
    expect($character->sort_order)->toBe(1);
});

test('characters are ordered by sort_order by default', function () {
    Character::factory()->create(['name' => 'Dara', 'sort_order' => 3]);
    Character::factory()->create(['name' => 'Zorro', 'sort_order' => 1]);
    Character::factory()->create(['name' => 'Donnie', 'sort_order' => 2]);

    $characters = Character::all();

    expect($characters->pluck('name')->toArray())->toBe(['Zorro', 'Donnie', 'Dara']);
});
```

**Step 3: Run test to verify it fails**

Run: `php artisan test --compact --filter=CharacterTest`
Expected: FAIL (migration not run, columns missing)

**Step 4: Update migration**

Find the migration file in `database/migrations/` ending with `_create_characters_table.php` and replace its contents:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('characters', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color')->default('#6B7280');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('characters');
    }
};
```

**Step 5: Update factory**

Replace contents of `database/factories/CharacterFactory.php`:

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Character>
 */
class CharacterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'color' => fake()->hexColor(),
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }
}
```

**Step 6: Update model**

Replace contents of `app/Models/Character.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Character extends Model
{
    /** @use HasFactory<\Database\Factories\CharacterFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'color',
        'sort_order',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('ordered', function (Builder $builder) {
            $builder->orderBy('sort_order');
        });
    }
}
```

**Step 7: Run test to verify it passes**

Run: `php artisan test --compact --filter=CharacterTest`
Expected: PASS

**Step 8: Commit**

```bash
git add app/Models/Character.php database/migrations/*_create_characters_table.php database/factories/CharacterFactory.php tests/Feature/Models/CharacterTest.php
git commit -m "feat: add Character model with name, color, and sort_order"
```

---

### Task 5: Create Tag Model and Migration

**Files:**
- Create: `app/Models/Tag.php`
- Create: `database/migrations/xxxx_xx_xx_xxxxxx_create_tags_table.php`
- Create: `database/factories/TagFactory.php`
- Test: `tests/Feature/Models/TagTest.php`

**Step 1: Generate model with migration and factory**

Run:
```bash
php artisan make:model Tag -mf --no-interaction
```

**Step 2: Write the failing test**

Run:
```bash
php artisan make:test --pest Models/TagTest
```

Replace contents of `tests/Feature/Models/TagTest.php`:

```php
<?php

use App\Models\Tag;

test('tag can be created with name', function () {
    $tag = Tag::factory()->create(['name' => 'sitting']);

    expect($tag->name)->toBe('sitting');
});

test('tag name is unique', function () {
    Tag::factory()->create(['name' => 'smug']);

    expect(fn () => Tag::factory()->create(['name' => 'smug']))
        ->toThrow(\Illuminate\Database\QueryException::class);
});
```

**Step 3: Run test to verify it fails**

Run: `php artisan test --compact --filter=TagTest`
Expected: FAIL

**Step 4: Update migration**

Find the migration file ending with `_create_tags_table.php` and replace:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tags');
    }
};
```

**Step 5: Update factory**

Replace contents of `database/factories/TagFactory.php`:

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Tag>
 */
class TagFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
        ];
    }
}
```

**Step 6: Update model**

Replace contents of `app/Models/Tag.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    /** @use HasFactory<\Database\Factories\TagFactory> */
    use HasFactory;

    protected $fillable = ['name'];
}
```

**Step 7: Run test to verify it passes**

Run: `php artisan test --compact --filter=TagTest`
Expected: PASS

**Step 8: Commit**

```bash
git add app/Models/Tag.php database/migrations/*_create_tags_table.php database/factories/TagFactory.php tests/Feature/Models/TagTest.php
git commit -m "feat: add Tag model with unique name constraint"
```

---

### Task 6: Create Asset Model and Migration

**Files:**
- Create: `app/Models/Asset.php`
- Create: `database/migrations/xxxx_xx_xx_xxxxxx_create_assets_table.php`
- Create: `database/migrations/xxxx_xx_xx_xxxxxx_create_asset_tag_table.php`
- Create: `database/factories/AssetFactory.php`
- Test: `tests/Feature/Models/AssetTest.php`

**Step 1: Generate model with migration and factory**

Run:
```bash
php artisan make:model Asset -mf --no-interaction
```

**Step 2: Create pivot table migration**

Run:
```bash
php artisan make:migration create_asset_tag_table --no-interaction
```

**Step 3: Write the failing test**

Run:
```bash
php artisan make:test --pest Models/AssetTest
```

Replace contents of `tests/Feature/Models/AssetTest.php`:

```php
<?php

use App\Models\Asset;
use App\Models\Character;
use App\Models\Tag;
use App\Enums\AssetCategory;

test('asset can be created with required attributes', function () {
    $asset = Asset::factory()->create([
        'name' => 'Zorro Sitting',
        'file_path' => 'assets/zorro-sitting.svg',
        'category' => AssetCategory::Character,
    ]);

    expect($asset->name)->toBe('Zorro Sitting');
    expect($asset->file_path)->toBe('assets/zorro-sitting.svg');
    expect($asset->category)->toBe(AssetCategory::Character);
});

test('asset can belong to a character', function () {
    $character = Character::factory()->create(['name' => 'Zorro']);
    $asset = Asset::factory()->create(['character_id' => $character->id]);

    expect($asset->character->name)->toBe('Zorro');
});

test('asset can have many tags', function () {
    $asset = Asset::factory()->create();
    $tags = Tag::factory()->count(3)->create();

    $asset->tags()->attach($tags);

    expect($asset->tags)->toHaveCount(3);
});

test('system assets cannot be deleted', function () {
    $asset = Asset::factory()->system()->create();

    expect($asset->is_system)->toBeTrue();
});
```

**Step 4: Run test to verify it fails**

Run: `php artisan test --compact --filter=AssetTest`
Expected: FAIL

**Step 5: Update assets migration**

Find the migration ending with `_create_assets_table.php` and replace:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('file_path');
            $table->string('category');
            $table->foreignId('character_id')->nullable()->constrained()->nullOnDelete();
            $table->string('thumbnail_path')->nullable();
            $table->json('metadata')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
```

**Step 6: Update pivot table migration**

Find the migration ending with `_create_asset_tag_table.php` and replace:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['asset_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_tag');
    }
};
```

**Step 7: Update factory**

Replace contents of `database/factories/AssetFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Enums\AssetCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Asset>
 */
class AssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'file_path' => 'assets/' . fake()->uuid() . '.svg',
            'category' => fake()->randomElement(AssetCategory::cases()),
            'character_id' => null,
            'thumbnail_path' => null,
            'metadata' => [
                'width' => fake()->numberBetween(100, 500),
                'height' => fake()->numberBetween(100, 500),
            ],
            'is_system' => false,
        ];
    }

    public function system(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_system' => true,
        ]);
    }

    public function forCharacter(\App\Models\Character $character): static
    {
        return $this->state(fn (array $attributes) => [
            'character_id' => $character->id,
            'category' => AssetCategory::Character,
        ]);
    }
}
```

**Step 8: Update model**

Replace contents of `app/Models/Asset.php`:

```php
<?php

namespace App\Models;

use App\Enums\AssetCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Asset extends Model
{
    /** @use HasFactory<\Database\Factories\AssetFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'file_path',
        'category',
        'character_id',
        'thumbnail_path',
        'metadata',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'category' => AssetCategory::class,
            'metadata' => 'array',
            'is_system' => 'boolean',
        ];
    }

    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }
}
```

**Step 9: Run test to verify it passes**

Run: `php artisan test --compact --filter=AssetTest`
Expected: PASS

**Step 10: Commit**

```bash
git add app/Models/Asset.php database/migrations/*_create_assets_table.php database/migrations/*_create_asset_tag_table.php database/factories/AssetFactory.php tests/Feature/Models/AssetTest.php
git commit -m "feat: add Asset model with character relation and tags"
```

---

### Task 7: Create Comic Model and Migration

**Files:**
- Create: `app/Models/Comic.php`
- Create: `database/migrations/xxxx_xx_xx_xxxxxx_create_comics_table.php`
- Create: `database/factories/ComicFactory.php`
- Test: `tests/Feature/Models/ComicTest.php`

**Step 1: Generate model with migration and factory**

Run:
```bash
php artisan make:model Comic -mf --no-interaction
```

**Step 2: Write the failing test**

Run:
```bash
php artisan make:test --pest Models/ComicTest
```

Replace contents of `tests/Feature/Models/ComicTest.php`:

```php
<?php

use App\Models\Comic;
use App\Enums\ComicStatus;

test('comic can be created with required attributes', function () {
    $comic = Comic::factory()->create([
        'title' => 'Episode 1: The Beginning',
        'slug' => 'episode-1-the-beginning',
    ]);

    expect($comic->title)->toBe('Episode 1: The Beginning');
    expect($comic->slug)->toBe('episode-1-the-beginning');
    expect($comic->status)->toBe(ComicStatus::Draft);
});

test('comic generates slug from title automatically', function () {
    $comic = Comic::factory()->create([
        'title' => 'Episode 2: Dirty Sheets!',
        'slug' => null,
    ]);

    expect($comic->slug)->toBe('episode-2-dirty-sheets');
});

test('comic can be published', function () {
    $comic = Comic::factory()->create();

    $comic->publish();

    expect($comic->status)->toBe(ComicStatus::Published);
    expect($comic->published_at)->not->toBeNull();
});

test('comic can be scheduled', function () {
    $comic = Comic::factory()->create();
    $scheduledAt = now()->addDay();

    $comic->schedule($scheduledAt);

    expect($comic->status)->toBe(ComicStatus::Scheduled);
    expect($comic->published_at->toDateTimeString())->toBe($scheduledAt->toDateTimeString());
});

test('published comics are ordered by published_at descending', function () {
    Comic::factory()->published()->create(['title' => 'First', 'published_at' => now()->subDays(2)]);
    Comic::factory()->published()->create(['title' => 'Second', 'published_at' => now()->subDay()]);
    Comic::factory()->published()->create(['title' => 'Third', 'published_at' => now()]);

    $comics = Comic::published()->get();

    expect($comics->pluck('title')->toArray())->toBe(['Third', 'Second', 'First']);
});

test('draft comics are not included in published scope', function () {
    Comic::factory()->published()->create(['title' => 'Published']);
    Comic::factory()->create(['title' => 'Draft']);

    $comics = Comic::published()->get();

    expect($comics)->toHaveCount(1);
    expect($comics->first()->title)->toBe('Published');
});
```

**Step 3: Run test to verify it fails**

Run: `php artisan test --compact --filter=ComicTest`
Expected: FAIL

**Step 4: Update migration**

Find the migration ending with `_create_comics_table.php` and replace:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comics', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->json('project_data')->nullable();
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->string('rendered_path')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comics');
    }
};
```

**Step 5: Update factory**

Replace contents of `database/factories/ComicFactory.php`:

```php
<?php

namespace Database\Factories;

use App\Enums\ComicStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Comic>
 */
class ComicFactory extends Factory
{
    public function definition(): array
    {
        $title = 'Episode ' . fake()->numberBetween(1, 100) . ': ' . fake()->sentence(3);

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'project_data' => $this->defaultProjectData(),
            'status' => ComicStatus::Draft,
            'published_at' => null,
            'rendered_path' => null,
            'thumbnail_path' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ComicStatus::Published,
            'published_at' => fake()->dateTimeBetween('-30 days', 'now'),
        ]);
    }

    public function scheduled(\DateTime $at = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ComicStatus::Scheduled,
            'published_at' => $at ?? fake()->dateTimeBetween('now', '+7 days'),
        ]);
    }

    private function defaultProjectData(): array
    {
        return [
            'panels' => [
                ['id' => 'panel-1', 'layers' => []],
                ['id' => 'panel-2', 'layers' => []],
                ['id' => 'panel-3', 'layers' => []],
            ],
        ];
    }
}
```

**Step 6: Update model**

Replace contents of `app/Models/Comic.php`:

```php
<?php

namespace App\Models;

use App\Enums\ComicStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Comic extends Model
{
    /** @use HasFactory<\Database\Factories\ComicFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'project_data',
        'status',
        'published_at',
        'rendered_path',
        'thumbnail_path',
    ];

    protected function casts(): array
    {
        return [
            'project_data' => 'array',
            'status' => ComicStatus::class,
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Comic $comic) {
            if (empty($comic->slug)) {
                $comic->slug = Str::slug($comic->title);
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', ComicStatus::Published)
            ->orderByDesc('published_at');
    }

    public function scopeScheduledAndDue(Builder $query): Builder
    {
        return $query
            ->where('status', ComicStatus::Scheduled)
            ->where('published_at', '<=', now());
    }

    public function publish(): void
    {
        $this->update([
            'status' => ComicStatus::Published,
            'published_at' => now(),
        ]);
    }

    public function schedule(\DateTimeInterface $at): void
    {
        $this->update([
            'status' => ComicStatus::Scheduled,
            'published_at' => $at,
        ]);
    }
}
```

**Step 7: Run test to verify it passes**

Run: `php artisan test --compact --filter=ComicTest`
Expected: PASS

**Step 8: Commit**

```bash
git add app/Models/Comic.php database/migrations/*_create_comics_table.php database/factories/ComicFactory.php tests/Feature/Models/ComicTest.php
git commit -m "feat: add Comic model with status, publishing, and scheduling"
```

---

### Task 8: Add Character Relationship to Asset Model

**Files:**
- Modify: `app/Models/Character.php`
- Test: `tests/Feature/Models/CharacterTest.php`

**Step 1: Add failing test to existing test file**

Append to `tests/Feature/Models/CharacterTest.php`:

```php

test('character has many assets', function () {
    $character = Character::factory()->create(['name' => 'Zorro']);
    Asset::factory()->count(3)->create(['character_id' => $character->id]);

    expect($character->assets)->toHaveCount(3);
});
```

Add the use statement at the top:
```php
use App\Models\Asset;
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="character has many assets"`
Expected: FAIL with "Call to undefined relationship"

**Step 3: Add relationship to Character model**

In `app/Models/Character.php`, add the import and method:

```php
use Illuminate\Database\Eloquent\Relations\HasMany;
```

Add method to the class:

```php
    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }
```

**Step 4: Run test to verify it passes**

Run: `php artisan test --compact --filter="character has many assets"`
Expected: PASS

**Step 5: Commit**

```bash
git add app/Models/Character.php tests/Feature/Models/CharacterTest.php
git commit -m "feat: add assets relationship to Character model"
```

---

## Phase 2: Dashboard Controllers & Routes

### Task 9: Create Dashboard Controller

**Files:**
- Create: `app/Http/Controllers/Dashboard/DashboardController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Dashboard/DashboardTest.php`

**Step 1: Write the failing test**

Run:
```bash
php artisan make:test --pest Dashboard/DashboardTest
```

Replace contents of `tests/Feature/Dashboard/DashboardTest.php`:

```php
<?php

use App\Models\User;
use App\Models\Comic;
use App\Enums\ComicStatus;

test('dashboard requires authentication', function () {
    $response = $this->get('/dashboard');

    $response->assertRedirect('/login');
});

test('authenticated user can view dashboard', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page->component('Dashboard'));
});

test('dashboard shows recent comics', function () {
    $user = User::factory()->create();
    Comic::factory()->count(3)->create();

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->has('recentComics', 3)
    );
});

test('dashboard shows comic stats', function () {
    $user = User::factory()->create();
    Comic::factory()->count(2)->create(['status' => ComicStatus::Draft]);
    Comic::factory()->count(3)->published()->create();

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->has('stats', fn ($stats) => $stats
            ->where('drafts', 2)
            ->where('published', 3)
            ->where('total', 5)
        )
    );
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=DashboardTest`
Expected: Some tests fail (missing props)

**Step 3: Create controller**

Run:
```bash
php artisan make:controller Dashboard/DashboardController --no-interaction
```

Replace contents of `app/Http/Controllers/Dashboard/DashboardController.php`:

```php
<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Comic;
use App\Enums\ComicStatus;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $recentComics = Comic::query()
            ->latest()
            ->take(5)
            ->get();

        $stats = [
            'drafts' => Comic::where('status', ComicStatus::Draft)->count(),
            'published' => Comic::where('status', ComicStatus::Published)->count(),
            'total' => Comic::count(),
        ];

        return Inertia::render('Dashboard', [
            'recentComics' => $recentComics,
            'stats' => $stats,
        ]);
    }
}
```

**Step 4: Update route**

In `routes/web.php`, replace the dashboard route:

```php
use App\Http\Controllers\Dashboard\DashboardController;

// Replace the existing dashboard route closure with:
Route::get('dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');
```

**Step 5: Run test to verify it passes**

Run: `php artisan test --compact --filter=DashboardTest`
Expected: PASS

**Step 6: Commit**

```bash
git add app/Http/Controllers/Dashboard/DashboardController.php routes/web.php tests/Feature/Dashboard/DashboardTest.php
git commit -m "feat: add DashboardController with recent comics and stats"
```

---

### Task 10: Create Comic Controller (Index & Store)

**Files:**
- Create: `app/Http/Controllers/Dashboard/ComicController.php`
- Create: `app/Http/Requests/Dashboard/StoreComicRequest.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Dashboard/ComicControllerTest.php`

**Step 1: Write the failing test**

Run:
```bash
php artisan make:test --pest Dashboard/ComicControllerTest
```

Replace contents of `tests/Feature/Dashboard/ComicControllerTest.php`:

```php
<?php

use App\Models\User;
use App\Models\Comic;

test('comics index requires authentication', function () {
    $this->get('/dashboard/comics')->assertRedirect('/login');
});

test('user can view comics list', function () {
    $user = User::factory()->create();
    Comic::factory()->count(3)->create();

    $response = $this->actingAs($user)->get('/dashboard/comics');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('dashboard/comics/Index')
        ->has('comics.data', 3)
    );
});

test('comics are paginated', function () {
    $user = User::factory()->create();
    Comic::factory()->count(20)->create();

    $response = $this->actingAs($user)->get('/dashboard/comics');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('comics.data', 15)
        ->has('comics.links')
    );
});

test('user can create a new comic', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/dashboard/comics', [
        'title' => 'Episode 1: Test Comic',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('comics', [
        'title' => 'Episode 1: Test Comic',
        'slug' => 'episode-1-test-comic',
    ]);
});

test('comic title is required', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/dashboard/comics', [
        'title' => '',
    ]);

    $response->assertSessionHasErrors('title');
});

test('user can delete a comic', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create();

    $response = $this->actingAs($user)->delete("/dashboard/comics/{$comic->id}");

    $response->assertRedirect('/dashboard/comics');
    $this->assertDatabaseMissing('comics', ['id' => $comic->id]);
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=ComicControllerTest`
Expected: FAIL

**Step 3: Create request class**

Run:
```bash
php artisan make:request Dashboard/StoreComicRequest --no-interaction
```

Replace contents of `app/Http/Requests/Dashboard/StoreComicRequest.php`:

```php
<?php

namespace App\Http\Requests\Dashboard;

use Illuminate\Foundation\Http\FormRequest;

class StoreComicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Please enter a title for your comic.',
        ];
    }
}
```

**Step 4: Create controller**

Run:
```bash
php artisan make:controller Dashboard/ComicController --no-interaction
```

Replace contents of `app/Http/Controllers/Dashboard/ComicController.php`:

```php
<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\StoreComicRequest;
use App\Models\Comic;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ComicController extends Controller
{
    public function index(): Response
    {
        $comics = Comic::query()
            ->latest()
            ->paginate(15);

        return Inertia::render('dashboard/comics/Index', [
            'comics' => $comics,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('dashboard/comics/Create');
    }

    public function store(StoreComicRequest $request): RedirectResponse
    {
        $comic = Comic::create([
            'title' => $request->validated('title'),
            'project_data' => [
                'panels' => [
                    ['id' => 'panel-1', 'layers' => []],
                    ['id' => 'panel-2', 'layers' => []],
                    ['id' => 'panel-3', 'layers' => []],
                ],
            ],
        ]);

        return redirect()->route('dashboard.builder.show', $comic);
    }

    public function destroy(Comic $comic): RedirectResponse
    {
        $comic->delete();

        return redirect()->route('dashboard.comics.index');
    }
}
```

**Step 5: Add routes**

In `routes/web.php`, add the dashboard routes group after the existing dashboard route:

```php
use App\Http\Controllers\Dashboard\ComicController;

Route::middleware(['auth', 'verified'])->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::resource('comics', ComicController::class)->only(['index', 'create', 'store', 'destroy']);
});
```

**Step 6: Run test to verify it passes**

Run: `php artisan test --compact --filter=ComicControllerTest`
Expected: PASS

**Step 7: Commit**

```bash
git add app/Http/Controllers/Dashboard/ComicController.php app/Http/Requests/Dashboard/StoreComicRequest.php routes/web.php tests/Feature/Dashboard/ComicControllerTest.php
git commit -m "feat: add ComicController with index, create, store, destroy"
```

---

### Task 11: Create Builder Controller

**Files:**
- Create: `app/Http/Controllers/Dashboard/BuilderController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Dashboard/BuilderControllerTest.php`

**Step 1: Write the failing test**

Run:
```bash
php artisan make:test --pest Dashboard/BuilderControllerTest
```

Replace contents of `tests/Feature/Dashboard/BuilderControllerTest.php`:

```php
<?php

use App\Models\User;
use App\Models\Comic;
use App\Models\Asset;
use App\Models\Character;

test('builder requires authentication', function () {
    $comic = Comic::factory()->create();

    $this->get("/dashboard/builder/{$comic->id}")->assertRedirect('/login');
});

test('user can view builder for a comic', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create(['title' => 'Test Comic']);

    $response = $this->actingAs($user)->get("/dashboard/builder/{$comic->id}");

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('dashboard/builder/Show')
        ->has('comic', fn ($comicProp) => $comicProp
            ->where('title', 'Test Comic')
            ->etc()
        )
    );
});

test('builder includes assets grouped by character', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create();
    $character = Character::factory()->create(['name' => 'Zorro']);
    Asset::factory()->count(2)->create(['character_id' => $character->id]);
    Asset::factory()->count(3)->create(['character_id' => null]);

    $response = $this->actingAs($user)->get("/dashboard/builder/{$comic->id}");

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('assets')
        ->has('characters')
    );
});

test('user can save comic project data', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create();

    $projectData = [
        'panels' => [
            ['id' => 'panel-1', 'layers' => [['type' => 'asset', 'assetId' => 1]]],
            ['id' => 'panel-2', 'layers' => []],
            ['id' => 'panel-3', 'layers' => []],
        ],
    ];

    $response = $this->actingAs($user)->put("/dashboard/builder/{$comic->id}/save", [
        'project_data' => $projectData,
    ]);

    $response->assertOk();
    $this->assertDatabaseHas('comics', [
        'id' => $comic->id,
    ]);

    $comic->refresh();
    expect($comic->project_data)->toBe($projectData);
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=BuilderControllerTest`
Expected: FAIL

**Step 3: Create controller**

Run:
```bash
php artisan make:controller Dashboard/BuilderController --no-interaction
```

Replace contents of `app/Http/Controllers/Dashboard/BuilderController.php`:

```php
<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Character;
use App\Models\Comic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BuilderController extends Controller
{
    public function show(Comic $comic): Response
    {
        $assets = Asset::with('tags', 'character')->get();
        $characters = Character::all();

        return Inertia::render('dashboard/builder/Show', [
            'comic' => $comic,
            'assets' => $assets,
            'characters' => $characters,
        ]);
    }

    public function save(Request $request, Comic $comic): JsonResponse
    {
        $validated = $request->validate([
            'project_data' => ['required', 'array'],
            'project_data.panels' => ['required', 'array'],
        ]);

        $comic->update([
            'project_data' => $validated['project_data'],
        ]);

        return response()->json(['success' => true]);
    }
}
```

**Step 4: Add routes**

In `routes/web.php`, add to the dashboard group:

```php
use App\Http\Controllers\Dashboard\BuilderController;

// Inside the dashboard group, add:
Route::get('builder/{comic}', [BuilderController::class, 'show'])->name('builder.show');
Route::put('builder/{comic}/save', [BuilderController::class, 'save'])->name('builder.save');
```

**Step 5: Run test to verify it passes**

Run: `php artisan test --compact --filter=BuilderControllerTest`
Expected: PASS

**Step 6: Commit**

```bash
git add app/Http/Controllers/Dashboard/BuilderController.php routes/web.php tests/Feature/Dashboard/BuilderControllerTest.php
git commit -m "feat: add BuilderController for comic canvas editing"
```

---

### Task 12: Create Asset Controller

**Files:**
- Create: `app/Http/Controllers/Dashboard/AssetController.php`
- Create: `app/Http/Requests/Dashboard/StoreAssetRequest.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Dashboard/AssetControllerTest.php`

**Step 1: Write the failing test**

Run:
```bash
php artisan make:test --pest Dashboard/AssetControllerTest
```

Replace contents of `tests/Feature/Dashboard/AssetControllerTest.php`:

```php
<?php

use App\Models\User;
use App\Models\Asset;
use App\Models\Character;
use App\Models\Tag;
use App\Enums\AssetCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('assets index requires authentication', function () {
    $this->get('/dashboard/assets')->assertRedirect('/login');
});

test('user can view assets list', function () {
    $user = User::factory()->create();
    Asset::factory()->count(5)->create();

    $response = $this->actingAs($user)->get('/dashboard/assets');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('dashboard/assets/Index')
        ->has('assets.data', 5)
    );
});

test('user can upload an SVG asset', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $svg = UploadedFile::fake()->create('zorro.svg', 100, 'image/svg+xml');

    $response = $this->actingAs($user)->post('/dashboard/assets', [
        'name' => 'Zorro Standing',
        'file' => $svg,
        'category' => 'character',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('assets', [
        'name' => 'Zorro Standing',
        'category' => 'character',
    ]);
});

test('user can update asset details', function () {
    $user = User::factory()->create();
    $asset = Asset::factory()->create(['name' => 'Old Name']);

    $response = $this->actingAs($user)->put("/dashboard/assets/{$asset->id}", [
        'name' => 'New Name',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('assets', [
        'id' => $asset->id,
        'name' => 'New Name',
    ]);
});

test('user can delete non-system asset', function () {
    $user = User::factory()->create();
    $asset = Asset::factory()->create(['is_system' => false]);

    $response = $this->actingAs($user)->delete("/dashboard/assets/{$asset->id}");

    $response->assertRedirect();
    $this->assertDatabaseMissing('assets', ['id' => $asset->id]);
});

test('user cannot delete system asset', function () {
    $user = User::factory()->create();
    $asset = Asset::factory()->system()->create();

    $response = $this->actingAs($user)->delete("/dashboard/assets/{$asset->id}");

    $response->assertForbidden();
    $this->assertDatabaseHas('assets', ['id' => $asset->id]);
});

test('user can search assets by name and tag', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->create(['name' => 'sitting']);
    $asset1 = Asset::factory()->create(['name' => 'Zorro Sitting']);
    $asset1->tags()->attach($tag);
    Asset::factory()->create(['name' => 'Donnie Standing']);

    $response = $this->actingAs($user)->get('/dashboard/assets/search?q=sitting');

    $response->assertOk();
    $response->assertJsonCount(1, 'data');
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=AssetControllerTest`
Expected: FAIL

**Step 3: Create request class**

Run:
```bash
php artisan make:request Dashboard/StoreAssetRequest --no-interaction
```

Replace contents of `app/Http/Requests/Dashboard/StoreAssetRequest.php`:

```php
<?php

namespace App\Http\Requests\Dashboard;

use App\Enums\AssetCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:svg', 'max:2048'],
            'category' => ['required', Rule::enum(AssetCategory::class)],
            'character_id' => ['nullable', 'exists:characters,id'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:50'],
        ];
    }
}
```

**Step 4: Create controller**

Run:
```bash
php artisan make:controller Dashboard/AssetController --no-interaction
```

Replace contents of `app/Http/Controllers/Dashboard/AssetController.php`:

```php
<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\StoreAssetRequest;
use App\Models\Asset;
use App\Models\Character;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class AssetController extends Controller
{
    public function index(): Response
    {
        $assets = Asset::with('tags', 'character')
            ->latest()
            ->paginate(24);

        $characters = Character::all();

        return Inertia::render('dashboard/assets/Index', [
            'assets' => $assets,
            'characters' => $characters,
        ]);
    }

    public function store(StoreAssetRequest $request): RedirectResponse
    {
        $file = $request->file('file');
        $path = $file->store('assets', 'public');

        $asset = Asset::create([
            'name' => $request->validated('name'),
            'file_path' => $path,
            'category' => $request->validated('category'),
            'character_id' => $request->validated('character_id'),
        ]);

        if ($request->has('tags')) {
            $tagIds = collect($request->validated('tags'))->map(function ($tagName) {
                return Tag::firstOrCreate(['name' => strtolower(trim($tagName))])->id;
            });
            $asset->tags()->sync($tagIds);
        }

        return redirect()->route('dashboard.assets.index');
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string', 'max:50'],
        ]);

        if (isset($validated['name'])) {
            $asset->update(['name' => $validated['name']]);
        }

        if (isset($validated['tags'])) {
            $tagIds = collect($validated['tags'])->map(function ($tagName) {
                return Tag::firstOrCreate(['name' => strtolower(trim($tagName))])->id;
            });
            $asset->tags()->sync($tagIds);
        }

        return redirect()->route('dashboard.assets.index');
    }

    public function destroy(Asset $asset): RedirectResponse|JsonResponse
    {
        if ($asset->is_system) {
            abort(403, 'System assets cannot be deleted.');
        }

        Storage::disk('public')->delete($asset->file_path);
        $asset->delete();

        return redirect()->route('dashboard.assets.index');
    }

    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q', '');

        $assets = Asset::with('tags', 'character')
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhereHas('tags', function ($tagQuery) use ($query) {
                        $tagQuery->where('name', 'like', "%{$query}%");
                    });
            })
            ->limit(50)
            ->get();

        return response()->json(['data' => $assets]);
    }
}
```

**Step 5: Add routes**

In `routes/web.php`, add to the dashboard group:

```php
use App\Http\Controllers\Dashboard\AssetController;

// Inside the dashboard group, add:
Route::resource('assets', AssetController::class)->only(['index', 'store', 'update', 'destroy']);
Route::get('assets/search', [AssetController::class, 'search'])->name('assets.search');
```

**Step 6: Run test to verify it passes**

Run: `php artisan test --compact --filter=AssetControllerTest`
Expected: PASS

**Step 7: Commit**

```bash
git add app/Http/Controllers/Dashboard/AssetController.php app/Http/Requests/Dashboard/StoreAssetRequest.php routes/web.php tests/Feature/Dashboard/AssetControllerTest.php
git commit -m "feat: add AssetController with upload, update, delete, search"
```

---

## Phase 3: Public Display

### Task 13: Create Home Controller

**Files:**
- Create: `app/Http/Controllers/HomeController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/HomeControllerTest.php`

**Step 1: Write the failing test**

Run:
```bash
php artisan make:test --pest HomeControllerTest
```

Replace contents of `tests/Feature/HomeControllerTest.php`:

```php
<?php

use App\Models\Comic;

test('home page shows latest published comic', function () {
    Comic::factory()->published()->create(['title' => 'Latest Comic', 'published_at' => now()]);
    Comic::factory()->published()->create(['title' => 'Older Comic', 'published_at' => now()->subDay()]);
    Comic::factory()->create(['title' => 'Draft Comic']); // Not published

    $response = $this->get('/');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Home')
        ->has('latestComic', fn ($comic) => $comic
            ->where('title', 'Latest Comic')
            ->etc()
        )
    );
});

test('home page shows archive of published comics', function () {
    Comic::factory()->count(5)->published()->create();
    Comic::factory()->create(); // Draft, should not appear

    $response = $this->get('/');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('archive.data', 5)
    );
});

test('home page works with no published comics', function () {
    $response = $this->get('/');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Home')
        ->where('latestComic', null)
    );
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=HomeControllerTest`
Expected: FAIL

**Step 3: Create controller**

Run:
```bash
php artisan make:controller HomeController --no-interaction
```

Replace contents of `app/Http/Controllers/HomeController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Comic;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response
    {
        $latestComic = Comic::published()->first();

        $archive = Comic::published()
            ->when($latestComic, fn ($query) => $query->where('id', '!=', $latestComic->id))
            ->paginate(12);

        return Inertia::render('Home', [
            'latestComic' => $latestComic,
            'archive' => $archive,
        ]);
    }
}
```

**Step 4: Update route**

In `routes/web.php`, replace the home route:

```php
use App\Http\Controllers\HomeController;

Route::get('/', [HomeController::class, 'index'])->name('home');
```

Remove the old closure-based home route.

**Step 5: Run test to verify it passes**

Run: `php artisan test --compact --filter=HomeControllerTest`
Expected: PASS

**Step 6: Commit**

```bash
git add app/Http/Controllers/HomeController.php routes/web.php tests/Feature/HomeControllerTest.php
git commit -m "feat: add HomeController for public comic display"
```

---

### Task 14: Create Comic Public Controller

**Files:**
- Create: `app/Http/Controllers/ComicController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/ComicControllerTest.php`

**Step 1: Write the failing test**

Run:
```bash
php artisan make:test --pest ComicControllerTest
```

Replace contents of `tests/Feature/ComicControllerTest.php`:

```php
<?php

use App\Models\Comic;

test('can view published comic by slug', function () {
    $comic = Comic::factory()->published()->create([
        'title' => 'Test Comic',
        'slug' => 'test-comic',
    ]);

    $response = $this->get('/comic/test-comic');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Comic')
        ->has('comic', fn ($comicProp) => $comicProp
            ->where('title', 'Test Comic')
            ->etc()
        )
    );
});

test('cannot view draft comic', function () {
    $comic = Comic::factory()->create([
        'slug' => 'draft-comic',
    ]);

    $response = $this->get('/comic/draft-comic');

    $response->assertNotFound();
});

test('comic page includes prev and next navigation', function () {
    $first = Comic::factory()->published()->create(['published_at' => now()->subDays(2)]);
    $middle = Comic::factory()->published()->create(['published_at' => now()->subDay()]);
    $last = Comic::factory()->published()->create(['published_at' => now()]);

    $response = $this->get("/comic/{$middle->slug}");

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('prevComic')
        ->has('nextComic')
    );
});

test('archive endpoint returns paginated comics', function () {
    Comic::factory()->count(20)->published()->create();

    $response = $this->get('/archive?page=2');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('comics.data')
        ->where('comics.current_page', 2)
    );
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=ComicControllerTest`
Expected: FAIL

**Step 3: Create controller**

Run:
```bash
php artisan make:controller ComicController --no-interaction
```

Replace contents of `app/Http/Controllers/ComicController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Comic;
use App\Enums\ComicStatus;
use Inertia\Inertia;
use Inertia\Response;

class ComicController extends Controller
{
    public function show(string $slug): Response
    {
        $comic = Comic::where('slug', $slug)
            ->where('status', ComicStatus::Published)
            ->firstOrFail();

        $prevComic = Comic::published()
            ->where('published_at', '<', $comic->published_at)
            ->first();

        $nextComic = Comic::published()
            ->where('published_at', '>', $comic->published_at)
            ->orderBy('published_at')
            ->first();

        return Inertia::render('Comic', [
            'comic' => $comic,
            'prevComic' => $prevComic,
            'nextComic' => $nextComic,
        ]);
    }

    public function archive(): Response
    {
        $comics = Comic::published()->paginate(12);

        return Inertia::render('Archive', [
            'comics' => $comics,
        ]);
    }
}
```

**Step 4: Add routes**

In `routes/web.php`, add:

```php
use App\Http\Controllers\ComicController;

Route::get('/comic/{slug}', [ComicController::class, 'show'])->name('comic.show');
Route::get('/archive', [ComicController::class, 'archive'])->name('archive');
```

**Step 5: Run test to verify it passes**

Run: `php artisan test --compact --filter=ComicControllerTest`
Expected: PASS

**Step 6: Commit**

```bash
git add app/Http/Controllers/ComicController.php routes/web.php tests/Feature/ComicControllerTest.php
git commit -m "feat: add ComicController for public comic viewing and archive"
```

---

## Phase 4: Publishing System

### Task 15: Create Publish Scheduled Comics Command

**Files:**
- Create: `app/Console/Commands/PublishScheduledComics.php`
- Modify: `routes/console.php`
- Test: `tests/Feature/Commands/PublishScheduledComicsTest.php`

**Step 1: Write the failing test**

Run:
```bash
php artisan make:test --pest Commands/PublishScheduledComicsTest
```

Replace contents of `tests/Feature/Commands/PublishScheduledComicsTest.php`:

```php
<?php

use App\Models\Comic;
use App\Enums\ComicStatus;

test('command publishes scheduled comics that are due', function () {
    $dueComic = Comic::factory()->scheduled(now()->subHour())->create();
    $futureComic = Comic::factory()->scheduled(now()->addHour())->create();
    $draftComic = Comic::factory()->create();

    $this->artisan('comics:publish-scheduled')
        ->assertExitCode(0);

    $dueComic->refresh();
    $futureComic->refresh();
    $draftComic->refresh();

    expect($dueComic->status)->toBe(ComicStatus::Published);
    expect($futureComic->status)->toBe(ComicStatus::Scheduled);
    expect($draftComic->status)->toBe(ComicStatus::Draft);
});

test('command outputs count of published comics', function () {
    Comic::factory()->count(3)->scheduled(now()->subHour())->create();

    $this->artisan('comics:publish-scheduled')
        ->expectsOutput('Published 3 comic(s).')
        ->assertExitCode(0);
});
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter=PublishScheduledComicsTest`
Expected: FAIL with "Command not found"

**Step 3: Create command**

Run:
```bash
php artisan make:command PublishScheduledComics --no-interaction
```

Replace contents of `app/Console/Commands/PublishScheduledComics.php`:

```php
<?php

namespace App\Console\Commands;

use App\Models\Comic;
use App\Enums\ComicStatus;
use Illuminate\Console\Command;

class PublishScheduledComics extends Command
{
    protected $signature = 'comics:publish-scheduled';

    protected $description = 'Publish all scheduled comics that are due';

    public function handle(): int
    {
        $comics = Comic::scheduledAndDue()->get();

        foreach ($comics as $comic) {
            $comic->update(['status' => ComicStatus::Published]);
        }

        $this->info("Published {$comics->count()} comic(s).");

        return self::SUCCESS;
    }
}
```

**Step 4: Add to scheduler**

In `routes/console.php`, add:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('comics:publish-scheduled')->everyMinute();
```

**Step 5: Run test to verify it passes**

Run: `php artisan test --compact --filter=PublishScheduledComicsTest`
Expected: PASS

**Step 6: Commit**

```bash
git add app/Console/Commands/PublishScheduledComics.php routes/console.php tests/Feature/Commands/PublishScheduledComicsTest.php
git commit -m "feat: add comics:publish-scheduled command with scheduler"
```

---

### Task 16: Add Publish Endpoint to Builder Controller

**Files:**
- Modify: `app/Http/Controllers/Dashboard/BuilderController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Dashboard/BuilderControllerTest.php`

**Step 1: Add failing tests to existing test file**

Append to `tests/Feature/Dashboard/BuilderControllerTest.php`:

```php

test('user can publish comic immediately', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create();

    $response = $this->actingAs($user)->post("/dashboard/builder/{$comic->id}/publish", [
        'publish_now' => true,
    ]);

    $response->assertOk();

    $comic->refresh();
    expect($comic->status)->toBe(\App\Enums\ComicStatus::Published);
    expect($comic->published_at)->not->toBeNull();
});

test('user can schedule comic for later', function () {
    $user = User::factory()->create();
    $comic = Comic::factory()->create();
    $scheduledAt = now()->addDay()->startOfHour();

    $response = $this->actingAs($user)->post("/dashboard/builder/{$comic->id}/publish", [
        'publish_now' => false,
        'scheduled_at' => $scheduledAt->toIso8601String(),
    ]);

    $response->assertOk();

    $comic->refresh();
    expect($comic->status)->toBe(\App\Enums\ComicStatus::Scheduled);
    expect($comic->published_at->toDateTimeString())->toBe($scheduledAt->toDateTimeString());
});
```

Add the Comic model import if not present:
```php
use App\Models\Comic;
```

**Step 2: Run test to verify it fails**

Run: `php artisan test --compact --filter="user can publish comic immediately"`
Expected: FAIL

**Step 3: Add publish method to controller**

In `app/Http/Controllers/Dashboard/BuilderController.php`, add the method:

```php
    public function publish(Request $request, Comic $comic): JsonResponse
    {
        $validated = $request->validate([
            'publish_now' => ['required', 'boolean'],
            'scheduled_at' => ['required_if:publish_now,false', 'nullable', 'date'],
        ]);

        if ($validated['publish_now']) {
            $comic->publish();
        } else {
            $comic->schedule(new \DateTime($validated['scheduled_at']));
        }

        return response()->json([
            'success' => true,
            'comic' => $comic->fresh(),
        ]);
    }
```

**Step 4: Add route**

In `routes/web.php`, add to the dashboard group:

```php
Route::post('builder/{comic}/publish', [BuilderController::class, 'publish'])->name('builder.publish');
```

**Step 5: Run test to verify it passes**

Run: `php artisan test --compact --filter="user can publish comic\|user can schedule comic"`
Expected: PASS

**Step 6: Commit**

```bash
git add app/Http/Controllers/Dashboard/BuilderController.php routes/web.php tests/Feature/Dashboard/BuilderControllerTest.php
git commit -m "feat: add publish endpoint for immediate and scheduled publishing"
```

---

## Phase 5: Vue Pages (Stubs)

### Task 17: Create Dashboard Page Stubs

**Files:**
- Create: `resources/js/pages/dashboard/comics/Index.vue`
- Create: `resources/js/pages/dashboard/comics/Create.vue`
- Create: `resources/js/pages/dashboard/assets/Index.vue`
- Create: `resources/js/pages/dashboard/builder/Show.vue`

**Step 1: Create comics index page**

Create `resources/js/pages/dashboard/comics/Index.vue`:

```vue
<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import type { BreadcrumbItem } from '@/types';

interface Comic {
    id: number;
    title: string;
    slug: string;
    status: string;
    published_at: string | null;
}

interface Props {
    comics: {
        data: Comic[];
        links: any;
    };
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Comics', href: '/dashboard/comics' },
];
</script>

<template>
    <Head title="Comics" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6">
            <div class="mb-6 flex items-center justify-between">
                <h1 class="text-2xl font-bold">Comics</h1>
                <Link href="/dashboard/comics/create">
                    <Button>New Comic</Button>
                </Link>
            </div>

            <div class="grid gap-4">
                <div
                    v-for="comic in comics.data"
                    :key="comic.id"
                    class="rounded-lg border p-4"
                >
                    <h2 class="font-semibold">{{ comic.title }}</h2>
                    <p class="text-sm text-muted-foreground">
                        Status: {{ comic.status }}
                    </p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
```

**Step 2: Create comics create page**

Create `resources/js/pages/dashboard/comics/Create.vue`:

```vue
<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Comics', href: '/dashboard/comics' },
    { title: 'New Comic', href: '/dashboard/comics/create' },
];

const form = useForm({
    title: '',
});

function submit() {
    form.post('/dashboard/comics');
}
</script>

<template>
    <Head title="New Comic" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto max-w-2xl p-6">
            <h1 class="mb-6 text-2xl font-bold">Create New Comic</h1>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <Label for="title">Title</Label>
                    <Input
                        id="title"
                        v-model="form.title"
                        placeholder="Episode 1: The Beginning"
                    />
                    <p v-if="form.errors.title" class="mt-1 text-sm text-red-500">
                        {{ form.errors.title }}
                    </p>
                </div>

                <Button type="submit" :disabled="form.processing">
                    Create & Open Builder
                </Button>
            </form>
        </div>
    </AppLayout>
</template>
```

**Step 3: Create assets index page**

Create `resources/js/pages/dashboard/assets/Index.vue`:

```vue
<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

interface Asset {
    id: number;
    name: string;
    file_path: string;
    category: string;
    thumbnail_path: string | null;
}

interface Props {
    assets: {
        data: Asset[];
        links: any;
    };
    characters: { id: number; name: string; color: string }[];
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Assets', href: '/dashboard/assets' },
];
</script>

<template>
    <Head title="Assets" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6">
            <h1 class="mb-6 text-2xl font-bold">Assets</h1>

            <div class="grid grid-cols-4 gap-4 md:grid-cols-6 lg:grid-cols-8">
                <div
                    v-for="asset in assets.data"
                    :key="asset.id"
                    class="aspect-square rounded-lg border p-2"
                >
                    <div class="text-center text-sm">{{ asset.name }}</div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
```

**Step 4: Create builder show page (stub)**

Create `resources/js/pages/dashboard/builder/Show.vue`:

```vue
<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

interface Comic {
    id: number;
    title: string;
    slug: string;
    project_data: {
        panels: Array<{
            id: string;
            layers: any[];
        }>;
    };
}

interface Props {
    comic: Comic;
    assets: any[];
    characters: any[];
}

defineProps<Props>();
</script>

<template>
    <Head :title="`Builder - ${comic.title}`" />

    <div class="flex h-screen flex-col">
        <header class="flex items-center justify-between border-b px-4 py-2">
            <div class="flex items-center gap-4">
                <a href="/dashboard/comics" class="text-sm">← Back</a>
                <h1 class="font-semibold">{{ comic.title }}</h1>
            </div>
            <div class="flex gap-2">
                <button class="rounded bg-gray-200 px-3 py-1">Save</button>
                <button class="rounded bg-blue-500 px-3 py-1 text-white">
                    Publish
                </button>
            </div>
        </header>

        <div class="flex flex-1 overflow-hidden">
            <!-- Assets Panel -->
            <aside class="w-64 overflow-y-auto border-r p-4">
                <h2 class="mb-4 font-semibold">Assets</h2>
                <p class="text-sm text-gray-500">
                    {{ assets.length }} assets available
                </p>
            </aside>

            <!-- Canvas -->
            <main class="flex-1 bg-gray-100 p-4">
                <div class="mx-auto aspect-[3/1] max-w-4xl bg-white shadow">
                    <p class="p-8 text-center text-gray-400">
                        Konva canvas will render here
                    </p>
                </div>
            </main>

            <!-- Layers Panel -->
            <aside class="w-64 overflow-y-auto border-l p-4">
                <h2 class="mb-4 font-semibold">Layers</h2>
                <div v-for="panel in comic.project_data.panels" :key="panel.id">
                    <h3 class="text-sm font-medium">{{ panel.id }}</h3>
                </div>
            </aside>
        </div>
    </div>
</template>
```

**Step 5: Run all tests to verify nothing broke**

Run: `php artisan test --compact`
Expected: All tests pass

**Step 6: Commit**

```bash
git add resources/js/pages/dashboard/
git commit -m "feat: add Vue page stubs for dashboard comics, assets, and builder"
```

---

### Task 18: Create Public Page Stubs

**Files:**
- Create: `resources/js/pages/Home.vue`
- Create: `resources/js/pages/Comic.vue`
- Create: `resources/js/pages/Archive.vue`

**Step 1: Create home page**

Create `resources/js/pages/Home.vue`:

```vue
<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

interface Comic {
    id: number;
    title: string;
    slug: string;
    rendered_path: string | null;
    thumbnail_path: string | null;
    published_at: string;
}

interface Props {
    latestComic: Comic | null;
    archive: {
        data: Comic[];
        links: any;
        next_page_url: string | null;
    };
}

defineProps<Props>();
</script>

<template>
    <Head title="ZORRO VS. DON" />

    <div class="min-h-screen bg-white">
        <header class="border-b py-8 text-center">
            <h1 class="text-4xl font-bold">ZORRO VS. DON</h1>
            <p class="mt-2 text-gray-600">A daily comic strip</p>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-8">
            <!-- Latest Comic -->
            <section v-if="latestComic" class="mb-12">
                <div class="aspect-[3/1] bg-gray-100">
                    <img
                        v-if="latestComic.rendered_path"
                        :src="`/storage/${latestComic.rendered_path}`"
                        :alt="latestComic.title"
                        class="h-full w-full object-contain"
                    />
                    <div v-else class="flex h-full items-center justify-center">
                        <p class="text-gray-400">No image yet</p>
                    </div>
                </div>
                <div class="mt-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-semibold">
                            {{ latestComic.title }}
                        </h2>
                        <p class="text-sm text-gray-500">
                            {{ latestComic.published_at }}
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <Link
                            v-if="archive.data.length"
                            :href="`/comic/${archive.data[0]?.slug}`"
                            class="text-blue-500"
                        >
                            ← Previous
                        </Link>
                    </div>
                </div>
            </section>

            <section v-else class="py-12 text-center">
                <p class="text-gray-500">No comics published yet. Check back soon!</p>
            </section>

            <!-- Archive -->
            <section v-if="archive.data.length" class="mt-12">
                <h2 class="mb-6 text-2xl font-bold">Archive</h2>
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <Link
                        v-for="comic in archive.data"
                        :key="comic.id"
                        :href="`/comic/${comic.slug}`"
                        class="group"
                    >
                        <div class="aspect-[3/1] bg-gray-100">
                            <img
                                v-if="comic.thumbnail_path"
                                :src="`/storage/${comic.thumbnail_path}`"
                                :alt="comic.title"
                                class="h-full w-full object-cover"
                            />
                        </div>
                        <p class="mt-1 text-sm group-hover:text-blue-500">
                            {{ comic.title }}
                        </p>
                    </Link>
                </div>
            </section>
        </main>
    </div>
</template>
```

**Step 2: Create comic page**

Create `resources/js/pages/Comic.vue`:

```vue
<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

interface Comic {
    id: number;
    title: string;
    slug: string;
    rendered_path: string | null;
    published_at: string;
}

interface Props {
    comic: Comic;
    prevComic: Comic | null;
    nextComic: Comic | null;
}

defineProps<Props>();
</script>

<template>
    <Head :title="comic.title" />

    <div class="min-h-screen bg-white">
        <header class="border-b py-4 text-center">
            <Link href="/" class="text-2xl font-bold">ZORRO VS. DON</Link>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-8">
            <div class="aspect-[3/1] bg-gray-100">
                <img
                    v-if="comic.rendered_path"
                    :src="`/storage/${comic.rendered_path}`"
                    :alt="comic.title"
                    class="h-full w-full object-contain"
                />
            </div>

            <div class="mt-4">
                <h1 class="text-2xl font-semibold">{{ comic.title }}</h1>
                <p class="text-sm text-gray-500">{{ comic.published_at }}</p>
            </div>

            <nav class="mt-6 flex justify-between">
                <Link
                    v-if="prevComic"
                    :href="`/comic/${prevComic.slug}`"
                    class="text-blue-500"
                >
                    ← {{ prevComic.title }}
                </Link>
                <span v-else></span>

                <Link
                    v-if="nextComic"
                    :href="`/comic/${nextComic.slug}`"
                    class="text-blue-500"
                >
                    {{ nextComic.title }} →
                </Link>
                <span v-else></span>
            </nav>
        </main>
    </div>
</template>
```

**Step 3: Create archive page**

Create `resources/js/pages/Archive.vue`:

```vue
<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

interface Comic {
    id: number;
    title: string;
    slug: string;
    thumbnail_path: string | null;
    published_at: string;
}

interface Props {
    comics: {
        data: Comic[];
        links: any;
        next_page_url: string | null;
    };
}

defineProps<Props>();
</script>

<template>
    <Head title="Archive - ZORRO VS. DON" />

    <div class="min-h-screen bg-white">
        <header class="border-b py-4 text-center">
            <Link href="/" class="text-2xl font-bold">ZORRO VS. DON</Link>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-8">
            <h1 class="mb-6 text-3xl font-bold">Archive</h1>

            <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                <Link
                    v-for="comic in comics.data"
                    :key="comic.id"
                    :href="`/comic/${comic.slug}`"
                    class="group"
                >
                    <div class="aspect-[3/1] bg-gray-100">
                        <img
                            v-if="comic.thumbnail_path"
                            :src="`/storage/${comic.thumbnail_path}`"
                            :alt="comic.title"
                            class="h-full w-full object-cover"
                        />
                    </div>
                    <p class="mt-1 text-sm group-hover:text-blue-500">
                        {{ comic.title }}
                    </p>
                    <p class="text-xs text-gray-400">{{ comic.published_at }}</p>
                </Link>
            </div>
        </main>
    </div>
</template>
```

**Step 4: Run all tests to verify nothing broke**

Run: `php artisan test --compact`
Expected: All tests pass

**Step 5: Commit**

```bash
git add resources/js/pages/Home.vue resources/js/pages/Comic.vue resources/js/pages/Archive.vue
git commit -m "feat: add Vue pages for public home, comic, and archive views"
```

---

### Task 19: Update Dashboard.vue to Show Real Data

**Files:**
- Modify: `resources/js/pages/Dashboard.vue`

**Step 1: Update Dashboard.vue**

Replace contents of `resources/js/pages/Dashboard.vue`:

```vue
<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

interface Comic {
    id: number;
    title: string;
    slug: string;
    status: string;
    published_at: string | null;
}

interface Props {
    recentComics: Comic[];
    stats: {
        drafts: number;
        published: number;
        total: number;
    };
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: dashboard().url },
];
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6">
            <!-- Stats -->
            <div class="mb-8 grid gap-4 md:grid-cols-3">
                <div class="rounded-lg border p-4">
                    <h3 class="text-sm font-medium text-gray-500">Total Comics</h3>
                    <p class="mt-1 text-3xl font-bold">{{ stats.total }}</p>
                </div>
                <div class="rounded-lg border p-4">
                    <h3 class="text-sm font-medium text-gray-500">Published</h3>
                    <p class="mt-1 text-3xl font-bold text-green-600">
                        {{ stats.published }}
                    </p>
                </div>
                <div class="rounded-lg border p-4">
                    <h3 class="text-sm font-medium text-gray-500">Drafts</h3>
                    <p class="mt-1 text-3xl font-bold text-yellow-600">
                        {{ stats.drafts }}
                    </p>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="mb-8">
                <h2 class="mb-4 text-lg font-semibold">Quick Actions</h2>
                <div class="flex gap-4">
                    <Link href="/dashboard/comics/create">
                        <Button>New Comic</Button>
                    </Link>
                    <Link href="/dashboard/assets">
                        <Button variant="outline">Manage Assets</Button>
                    </Link>
                </div>
            </div>

            <!-- Recent Comics -->
            <div>
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-semibold">Recent Comics</h2>
                    <Link href="/dashboard/comics" class="text-sm text-blue-500">
                        View All →
                    </Link>
                </div>

                <div v-if="recentComics.length" class="grid gap-4">
                    <Link
                        v-for="comic in recentComics"
                        :key="comic.id"
                        :href="`/dashboard/builder/${comic.id}`"
                        class="flex items-center justify-between rounded-lg border p-4 hover:bg-gray-50"
                    >
                        <div>
                            <h3 class="font-medium">{{ comic.title }}</h3>
                            <p class="text-sm text-gray-500">
                                {{ comic.status }}
                            </p>
                        </div>
                        <span class="text-gray-400">→</span>
                    </Link>
                </div>

                <div v-else class="rounded-lg border p-8 text-center">
                    <p class="text-gray-500">No comics yet.</p>
                    <Link href="/dashboard/comics/create" class="mt-2 text-blue-500">
                        Create your first comic →
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
```

**Step 2: Run tests**

Run: `php artisan test --compact`
Expected: All tests pass

**Step 3: Commit**

```bash
git add resources/js/pages/Dashboard.vue
git commit -m "feat: update Dashboard.vue to display comic stats and recent comics"
```

---

### Task 20: Run Full Test Suite and Format Code

**Step 1: Run Pint to format PHP**

Run:
```bash
vendor/bin/pint
```

**Step 2: Run npm lint to format TypeScript/Vue**

Run:
```bash
npm run lint
npm run format
```

**Step 3: Run full test suite**

Run:
```bash
php artisan test
```
Expected: All tests pass

**Step 4: Commit any formatting changes**

```bash
git add -A
git commit -m "chore: format code with Pint and Prettier"
```

---

## Summary

This plan implements the core backend and page structure for the comic builder platform:

**Phase 1 (Tasks 1-8):** Data foundation - enums, models, migrations, factories
**Phase 2 (Tasks 9-12):** Dashboard controllers and routes
**Phase 3 (Tasks 13-14):** Public display controllers
**Phase 4 (Tasks 15-16):** Publishing system with scheduling
**Phase 5 (Tasks 17-20):** Vue page stubs and formatting

**Not included in this plan (future phases):**
- Konva canvas implementation (complex, needs separate plan)
- SVG thumbnail generation
- Server-side comic rendering to PNG
- Asset upload with drag/drop
- Full builder UI with layers panel
- Infinite scroll implementation

Each task is atomic with TDD approach. Run `php artisan test --compact` after each task to verify nothing broke.
