# Integration Overview: Quickbase → WordPress Events

This document explains the end-to-end workflow for syncing Quickbase event data to WordPress and displaying it publicly.

---

## Architecture Diagram

```
Quickbase Events Table
        │
        │  (API pull / webhook / scheduled sync)
        ▼
WordPress Post (Custom Post Type: arc_training)
        │
        │  ACF fields store mirrored Quickbase field values
        ▼
Elementor Pro Template
        │
        │  Dynamic Tags reference ACF fields
        │  PHP shortcodes output formatted values
        ▼
Public Website (Event Listing + Single Event pages)
```

---

## Step-by-Step Setup

### 1. Quickbase Configuration

In your Quickbase Events table, ensure the following fields exist (field names can vary):

| Purpose | Suggested Quickbase Field Type |
|---|---|
| Event Title | Text |
| Description | Rich Text or Text |
| Start Date/Time | Date/Time |
| End Date/Time | Date/Time |
| Trainer Names | Text (or multi-select) |
| Registration URL | URL |
| Cost | Numeric / Currency |
| Show on Website | Checkbox |
| Slug (optional) | Formula – Text |

**Formula field example for slug:**
```
Lower(Substitute([Event Title], " ", "-"))
```

---

### 2. WordPress Custom Post Type

Register a custom post type (CPT) for training events. Add the following to your theme `functions.php` or a custom plugin:

```php
add_action( 'init', function () {
    register_post_type( 'arc_training', [
        'label'       => 'Trainings',
        'public'      => true,
        'has_archive' => true,
        'rewrite'     => [ 'slug' => 'trainings' ],
        'supports'    => [ 'title', 'custom-fields' ],
    ] );
} );
```

---

### 3. ACF Field Group

Create an ACF field group assigned to the `arc_training` post type with these fields:

| Field Label | Field Name | Field Type |
|---|---|---|
| Quickbase Event ID | `qb_event_id` | Text |
| Event Title | `event_title` | Text |
| Start Date/Time | `event_start_time` | Date Time Picker |
| End Date/Time | `event_end_time` | Date Time Picker |
| Trainers | `event_trainers` | Text (or Textarea) |
| Cost | `event_cost` | Number |
| Registration URL | `event_registration_url` | URL |
| Description (HTML) | `event_description_html` | Textarea |

---

### 4. Sync Mechanism Options

This repo does **not** enforce a specific sync approach. Common options:

| Approach | Description |
|---|---|
| **Quickbase Webhook → WordPress REST API** | On record save in Quickbase, fire a webhook that calls a custom WP REST endpoint to create/update the CPT post. |
| **Scheduled Pull (WP Cron)** | A WP Cron job periodically queries the Quickbase REST API and upserts posts. |
| **Manual Export + Import** | Export Quickbase data as CSV; use WP-CLI or a plugin to import. Suitable for infrequent updates. |
| **Zapier / Make (Integromat)** | No-code automation that bridges Quickbase record changes to WordPress post creation. |

**Recommended for most organizations:** Quickbase Webhook → WordPress REST endpoint, for near-real-time updates without polling overhead.

---

### 5. PHP Functions and Shortcodes

See `php/quickbase-events-integration.php` for full source. Available shortcodes:

| Shortcode | Output |
|---|---|
| `[arc_training_cost]` | Formatted cost ("Free" or "$XX.XX") |
| `[arc_training_date]` | Formatted start date/time |
| `[arc_training_description]` | Sanitized HTML description from Quickbase |
| `[arc_training_registration_button]` | Registration link button |

---

### 6. Elementor Pro Templates

Two templates are recommended:

#### Events Listing (Archive / Loop Grid)
- Widget: Loop Grid using `arc_training` CPT
- Each card shows: title, start date, cost badge
- Use Dynamic Tags to pull ACF values

#### Single Event Template
- Assign to `arc_training` single post type
- Layout sections: header, date/time, trainer bios, description, registration button
- Mix Dynamic Tags with shortcodes as needed

---

### 7. CSS

Copy `css/quickbase-events.css` into your child theme or paste it into **Elementor → Site Settings → Custom CSS**.

---

## Security Notes

- The `event_description_html` field stores HTML originating from Quickbase. Always sanitize this content during the sync process *before* storing it in WordPress (e.g., with `wp_kses_post()`). The shortcode `[arc_training_description]` applies `wp_kses_post()` at render time as a secondary safeguard.
- Protect any custom REST API endpoints used for sync with authentication (Application Passwords, API key header check, or similar).
- Validate and sanitize all incoming data before writing to the database.
