
# Kirby Role Blueprints

Role-based blueprints for Kirby CMS. This plugin lets you control the visibility of blueprint nodes based on the current user role.

![Cover image showing an example of the plugin in use](/.github/assets/role-blueprints-plugin.jpg)

You can show or hide **fields, sections, tabs, and columns** directly in your blueprint files using simple `role` or `roles` rules, without maintaining multiple blueprint variants.

Perfect for multi-role panel setups where each role should see a tailored editing interface.

---

## Features

- Role-based visibility for blueprint nodes
- Supports:
  - fields
  - sections
  - tabs
  - columns
- Simple blueprint syntax
- Allow and deny rules
- Recursive filtering of nested blueprint structures
- No panel hacks or custom hooks required
- Fully server-side filtering

---

## Requirements

- Kirby CMS 4.x or newer

---

## Installation

### Manual

Copy this plugin into:

```
site/plugins/kirby-role-blueprints
```

---

### Composer

```
composer require huskenmedien/kirby-role-blueprints
```

---

## Quickstart

The plugin registers a blueprint loader that reads blueprint YAML files and filters their nodes at runtime depending on the currently authenticated user's role.

Example registration (already included in the plugin):

```php
Kirby::plugin('huskenmedien/kirby-role-blueprints', [
    'blueprints' => [
        'pages/default' => RoleBlueprints::read(__DIR__ . '/blueprints/pages/default.yml'),
    ]
]);
```

---

## Blueprint Syntax

You can add `role` or `roles` keys to any supported blueprint node.

### Allow a single role

```yaml
secretField:
  type: text
  role: admin
```

Visible only for users with the role `admin`.

### Deny a single role

```yaml
secretField:
  type: text
  role: "!editor"
```

Hidden for `editor`, visible for all other roles.

### Allow multiple roles

```yaml
secretField:
  type: text
  roles:
    - admin
    - editor
```

Visible only for listed roles.

### Deny multiple roles

```yaml
secretField:
  type: text
  roles:
    - "!viewer"
    - "!guest"
```

Hidden for the listed roles.

## Rule Priority

Rules are evaluated in this order:

1. Deny rules always win
2. If allow rules exist, the role must be explicitly allowed
3. If no role rules are defined, node is visible as always

---

## Supported Blueprint Areas

Filtering is applied recursively to:

- fields
- sections
- tabs
- columns

All other blueprint keys remain unchanged.

---

## Example Blueprint

```yaml
title: Article

tabs:
  content:
    label: Content
    fields:
      title:
        type: text

      adminNotes:
        type: textarea
        role: admin

  settings:
    label: Settings
    sections:
      seo:
        type: fields
        fields:
          metaDescription:
            type: textarea
            roles:
              - admin
              - editor
```

---

## Behavior Without Logged-in User

If no user is authenticated, role-restricted nodes are removed by default.

---

## Best Practices

- Keep role rules close to the node they affect
- Prefer allow lists over deny lists when possible
- Avoid mixing complex allow and deny rules on the same node
- Test with multiple user roles in the Panel

---

## Contributing

Pull requests and improvements are welcome.
Please keep changes focused and documented.

---

## License

MIT License

Copyright © 2026 Husken Medien GmbH

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.