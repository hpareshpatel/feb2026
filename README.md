# PHP Managed Content to PPT Generator

This project shows how to generate a PowerPoint (`.pptx`) from managed content (JSON) using PHP.

## Setup

```bash
composer install
```

## Generate PPT

```bash
php generate_ppt.php
```

Output file:

- `output/managed-content-demo.pptx`

## Managed content format

Update `data/managed-content.json`:

```json
{
  "title": "Presentation title",
  "subtitle": "Optional subtitle",
  "sections": [
    {
      "heading": "Slide heading",
      "points": ["Bullet 1", "Bullet 2"]
    }
  ]
}
```
