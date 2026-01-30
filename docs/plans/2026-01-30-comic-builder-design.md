# Comic Strip Builder & Display Platform Design

**Date:** January 30, 2026
**Status:** Approved

## Overview

ZORRO VS. DON is a web application for creating and displaying daily comic strips. It consists of a public-facing comic viewer and an admin dashboard with a visual comic builder.

### Key Decisions
- **Canvas library:** Konva.js + vue-konva (TypeScript support, Vue integration)
- **Panel layout:** 3 equal panels initially, architected for future flexibility
- **Asset storage:** SVG source files, organized by character + tags
- **Publishing:** Rendered PNG/WebP for display, scheduled or immediate
- **Public display:** Latest strip + infinite scroll archive

---

## System Architecture

```
┌─────────────────────────────────────────────────────────┐
│                    Public Site                          │
│  / (homepage) - Latest strip + archive scroll           │
│  Static image serving from storage                      │
└─────────────────────────────────────────────────────────┘
                          │
                    (reads from)
                          │
┌─────────────────────────────────────────────────────────┐
│                     Database                            │
│  - Comics (metadata, publish date, status)              │
│  - Assets (SVG files, tags, categories)                 │
│  - Comic project data (JSON - layers, positions, etc.)  │
└─────────────────────────────────────────────────────────┘
                          │
                   (writes to)
                          │
┌─────────────────────────────────────────────────────────┐
│               Dashboard (Auth Required)                 │
│  /dashboard - Overview, recent comics, quick actions    │
│  /dashboard/comics - List, create, edit, schedule       │
│  /dashboard/assets - Upload, organize, tag              │
│  /dashboard/builder/{id} - Konva canvas editor          │
└─────────────────────────────────────────────────────────┘
```

### Tech Stack Additions
- `vue-konva` for the canvas
- `konva` for canvas rendering
- `@vueuse/core` for drag/drop utilities and composables
- Laravel scheduler for timed publishing
- Node.js + konva + canvas packages for server-side rendering

---

## Data Models

### Comics Table
```
comics
├── id
├── title (string) - internal reference name
├── slug (string, unique) - URL-friendly identifier
├── project_data (json) - full Konva stage serialization
├── status (enum: draft, scheduled, published)
├── published_at (datetime, nullable) - when to go live
├── rendered_path (string, nullable) - path to PNG/WebP
├── created_at / updated_at
```

### Assets Table
```
assets
├── id
├── name (string) - display name
├── file_path (string) - storage path to SVG
├── category (enum: character, background, prop, bubble, effect)
├── character_id (foreign key, nullable) - links to characters table
├── thumbnail_path (string) - pre-rendered preview
├── metadata (json) - dimensions, default scale, anchor points
├── created_at / updated_at
```

### Characters Table
```
characters
├── id
├── name (string) - "Zorro", "Donnie", "Dara"
├── color (string) - accent color for UI organization
├── sort_order (int)
```

### Tags (pivot table for search)
```
asset_tag
├── asset_id
├── tag_id

tags
├── id
├── name (string) - "sitting", "smug", "outdoor"
```

### Project Data JSON Structure
```json
{
  "panels": [
    {
      "id": "panel-1",
      "layers": [
        { "type": "asset", "assetId": 12, "x": 50, "y": 100, "scale": 1, "rotation": 0, "zIndex": 1 },
        { "type": "bubble", "bubbleType": "speech", "x": 200, "y": 50, "tailX": 150, "tailY": 120, "text": [...], "zIndex": 2 }
      ]
    }
  ]
}
```

---

## Asset Management

### Upload Flow
1. Drag SVG files onto upload zone (or click to browse)
2. System validates SVG, extracts dimensions, generates thumbnail PNG
3. Modal prompts for: name, category, character (if applicable), tags
4. Asset saved to storage, record created in database

### Asset Library UI (`/dashboard/assets`)
```
┌─────────────────────────────────────────────────────────┐
│  [Upload Assets]                    [Search: ________]  │
├─────────────────────────────────────────────────────────┤
│  Sidebar          │  Asset Grid                         │
│  ───────────      │  ┌─────┐ ┌─────┐ ┌─────┐ ┌─────┐   │
│  All Assets       │  │     │ │     │ │     │ │     │   │
│  ───────────      │  │ SVG │ │ SVG │ │ SVG │ │ SVG │   │
│  Characters ▼     │  └─────┘ └─────┘ └─────┘ └─────┘   │
│    • Zorro        │  Zorro    Zorro    Zorro   Donnie   │
│    • Donnie       │  sitting  smug     angry   grumpy   │
│    • Dara         │                                     │
│  ───────────      │                                     │
│  Backgrounds      │                                     │
│  Props            │                                     │
│  Bubbles          │                                     │
│  Effects          │                                     │
└─────────────────────────────────────────────────────────┘
```

### Behaviors
- Click sidebar category → filters grid
- Search box → filters by name and tags (debounced)
- Click asset → opens detail panel (edit name, tags, delete, preview)
- Multi-select + bulk tag editing supported
- Drag from grid directly into builder

### Built-in Assets
Seeded on install: speech bubbles (oval, rectangular, cloud, jagged), thought bubbles, action effects (pow, zoom lines), panel borders. Marked as `system` assets that can't be deleted.

---

## Comic Builder

### Layout (`/dashboard/builder/{id}`)
```
┌──────────────────────────────────────────────────────────────────┐
│  ← Back    "Episode 47: Dirty Sheets"    [Save] [Preview] [Pub] │
├────────────┬─────────────────────────────────────────┬───────────┤
│  Assets    │              Canvas                     │  Layers   │
│  Panel     │  ┌─────────────────────────────────┐   │  Panel    │
│  ────────  │  │ ┌───────┐ ┌───────┐ ┌───────┐  │   │  ───────  │
│  Search    │  │ │       │ │       │ │       │  │   │  Panel 1 ▼│
│  [______]  │  │ │ Panel │ │ Panel │ │ Panel │  │   │   • Zorro │
│            │  │ │   1   │ │   2   │ │   3   │  │   │   • Bubble│
│  Zorro ▼   │  │ │       │ │       │ │       │  │   │   • BG    │
│   sitting  │  │ └───────┘ └───────┘ └───────┘  │   │  Panel 2 ▼│
│   smug     │  └─────────────────────────────────┘   │   • Dara  │
│   angry    │                                        │   • Zorro │
│  Donnie ▼  │  [Zoom: 100%] [Fit] [Grid: On]        │   • Donnie│
│  Bubbles ▼ │                                        │           │
│  Props ▼   │                                        │  [+ Layer]│
└────────────┴─────────────────────────────────────────┴───────────┘
```

### Canvas Structure (Konva hierarchy)
```
Stage (full canvas)
└── Layer (workspace)
    ├── Panel 1 (Group with clip mask)
    │   ├── Background
    │   ├── Asset (Zorro)
    │   ├── Asset (furniture)
    │   └── Bubble (speech)
    ├── Panel 2 (Group with clip mask)
    │   └── ...
    ├── Panel 3 (Group with clip mask)
    │   └── ...
    └── Panel Borders (drawn on top)
```

### Panel Clipping
Each panel is a Konva `Group` with a `clipFunc` that constrains all children to the panel rectangle. Assets dragged in are automatically parented to the panel they land on.

### Canvas Interactions
- Scroll to zoom, drag empty space to pan
- Click asset to select (shows transform handles)
- Drag selected asset to move
- Transform handles for scale/rotate
- Double-click bubble to edit text inline

### Toolbar (contextual, appears when asset selected)
```
[↑ Forward] [↓ Back] [⊞ Top] [⊟ Bottom] │ [Crop] [Flip H] [Flip V] │ [Duplicate] [🗑 Delete]
```

### Layer Panel Behaviors
- Drag layers to reorder (updates zIndex)
- Click eye icon to toggle visibility
- Click lock icon to prevent edits
- Right-click → "Move to Panel 2" (relocates asset between panels)
- Layers grouped under collapsible panel headers

### Bubble Properties Panel
```
┌─────────────────────┐
│ Bubble Properties   │
├─────────────────────┤
│ Style: [Speech ▼]   │
│   Speech / Thought  │
│   Shout / Whisper   │
│   Narration box     │
├─────────────────────┤
│ Tail: [Drag handle] │
│ Point at speaker    │
├─────────────────────┤
│ Text                │
│ ┌─────────────────┐ │
│ │ Rich text edit  │ │
│ │ **bold** *ital* │ │
│ └─────────────────┘ │
│ Font: [Comic Sans▼] │
│ Size: [14px ▼]      │
│ Color: [■ Black]    │
└─────────────────────┘
```

### Keyboard Shortcuts
- `Delete` / `Backspace` - remove selected
- `Cmd/Ctrl + D` - duplicate
- `Cmd/Ctrl + G` - group selected assets
- `Cmd/Ctrl + Z/Y` - undo/redo
- `[` / `]` - send backward / bring forward
- `Cmd/Ctrl + S` - save project
- `Space + drag` - pan canvas

### Undo/Redo
Each action pushes to a history stack (max 50 states). Stored as JSON diffs for memory efficiency.

---

## Publishing Pipeline

### Flow
```
┌─────────────┐      ┌─────────────┐      ┌─────────────┐
│   Builder   │ ──── │   Render    │ ──── │   Publish   │
│  Save JSON  │      │  to Image   │      │  Go Live    │
└─────────────┘      └─────────────┘      └─────────────┘
```

### Step 1 - Save
Project data (Konva stage serialization) saved to `comics.project_data` as JSON. Status remains `draft`.

### Step 2 - Render
When you click "Publish" or "Schedule", a queued job:
1. Loads project JSON
2. Uses Konva's `stage.toDataURL()` (server-side via Node + konva + canvas packages)
3. Generates PNG at 1200×400 (3:1 ratio) + WebP variant
4. Stores to `storage/app/public/comics/{slug}.png`
5. Updates `comics.rendered_path`

### Step 3 - Publish
- **Immediate:** Sets `status = published`, `published_at = now()`
- **Scheduled:** Sets `status = scheduled`, `published_at = chosen datetime`

### Scheduler
```php
// routes/console.php
Schedule::command('comics:publish-scheduled')->everyMinute();
```
Finds comics where `status = scheduled` and `published_at <= now()`, flips to `published`.

### Publish Modal UI
```
┌────────────────────────────────────┐
│  Publish Comic                     │
├────────────────────────────────────┤
│  ○ Publish now                     │
│  ● Schedule for:                   │
│    [Jan 31, 2026 ▼] [8:00 AM ▼]   │
├────────────────────────────────────┤
│           [Cancel] [Publish]       │
└────────────────────────────────────┘
```

### Re-editing Published Comics
Allowed - just re-renders and overwrites the image. Publish date unchanged unless explicitly rescheduled.

---

## Public Display

### Homepage (`/`)
```
┌─────────────────────────────────────────────────────────────┐
│                     ZORRO VS. DON                           │
│               A daily comic by [Your Name]                  │
├─────────────────────────────────────────────────────────────┤
│  ┌───────────────────────────────────────────────────────┐  │
│  │                                                       │  │
│  │              [Latest Comic Strip Image]               │  │
│  │                    1200 × 400                         │  │
│  │                                                       │  │
│  └───────────────────────────────────────────────────────┘  │
│  "Episode 47: Dirty Sheets"              January 30, 2026   │
│                                                             │
│  [← Previous]                                   [Next →]    │
├─────────────────────────────────────────────────────────────┤
│                        Archive                              │
│  ┌─────────┐ ┌─────────┐ ┌─────────┐ ┌─────────┐          │
│  │  thumb  │ │  thumb  │ │  thumb  │ │  thumb  │          │
│  └─────────┘ └─────────┘ └─────────┘ └─────────┘          │
│                                                             │
│              (infinite scroll with WhenVisible)             │
└─────────────────────────────────────────────────────────────┘
```

### Behaviors
- Latest comic prominently displayed at top
- Prev/Next navigation for sequential reading
- Archive grid with thumbnails (~300×100, generated during render)
- Click thumbnail → replaces hero with that comic (Inertia SPA navigation)
- Infinite scroll using Inertia v2's `WhenVisible`
- URL updates to `/comic/{slug}` when viewing older strips

### SEO & Sharing
- Each comic has its own URL (`/comic/{slug}`)
- Open Graph meta tags with comic image for social sharing
- Alt text pulled from comic title

### Performance
- Images served from public storage with cache headers
- Thumbnails lazy-loaded in archive grid
- Consider CDN for images if traffic grows

---

## API Structure

### Public Routes (`routes/web.php`)
```
GET  /                    → HomeController@index
GET  /comic/{slug}        → ComicController@show
GET  /archive             → ComicController@archive (paginated)
```

### Dashboard Routes (auth middleware)
```
# Dashboard home
GET  /dashboard           → Dashboard\DashboardController@index

# Comics CRUD
GET  /dashboard/comics                → Dashboard\ComicController@index
GET  /dashboard/comics/create         → Dashboard\ComicController@create
POST /dashboard/comics                → Dashboard\ComicController@store
GET  /dashboard/comics/{comic}/edit   → Dashboard\ComicController@edit
DELETE /dashboard/comics/{comic}      → Dashboard\ComicController@destroy

# Builder
GET  /dashboard/builder/{comic}       → Dashboard\BuilderController@show
PUT  /dashboard/builder/{comic}/save  → Dashboard\BuilderController@save
POST /dashboard/builder/{comic}/publish → Dashboard\BuilderController@publish

# Assets
GET  /dashboard/assets                → Dashboard\AssetController@index
POST /dashboard/assets                → Dashboard\AssetController@store
PUT  /dashboard/assets/{asset}        → Dashboard\AssetController@update
DELETE /dashboard/assets/{asset}      → Dashboard\AssetController@destroy
GET  /dashboard/assets/search         → Dashboard\AssetController@search

# Characters
GET  /dashboard/characters            → Dashboard\CharacterController@index
POST /dashboard/characters            → Dashboard\CharacterController@store
PUT  /dashboard/characters/{char}     → Dashboard\CharacterController@update
DELETE /dashboard/characters/{char}   → Dashboard\CharacterController@destroy

# Tags
GET  /dashboard/tags                  → Dashboard\TagController@index
POST /dashboard/tags                  → Dashboard\TagController@store
```

### Controller Organization
```
app/Http/Controllers/
├── HomeController.php
├── ComicController.php
└── Dashboard/
    ├── DashboardController.php
    ├── ComicController.php
    ├── BuilderController.php
    ├── AssetController.php
    ├── CharacterController.php
    └── TagController.php
```

---

## Implementation Notes

### Dependencies to Add
```bash
# Frontend
npm install vue-konva konva @vueuse/core

# Backend (for server-side rendering)
# Node.js script using konva + canvas packages, called via Laravel queue job
```

### Built-in Asset Seeding
Create a seeder that installs default speech bubbles, thought bubbles, and effects from bundled SVG files in `resources/assets/system/`.

### Server-side Rendering Approach
A Node.js script in `/scripts/render-comic.js` that:
1. Receives comic ID as argument
2. Loads project JSON from database
3. Rebuilds Konva stage with node-canvas backend
4. Exports to PNG/WebP
5. Laravel job calls this via `Process::run()`
