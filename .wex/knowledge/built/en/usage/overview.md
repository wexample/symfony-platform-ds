`wexample/symfony-platform-ds` holds the screens every application built on symfony-platform has: the administration it is run from, and a contact form for its visitors.

## The administration

```yaml
wexample_symfony_platform_ds:
  administration:
    path: admin
```

gathers at `/{_locale}/admin` (`administration_index`) the pages declaring themselves of it, whatever package they come from:

```php
#[MenuItem(MenuItem::GROUP_ADMIN, 20)]
```

The attribute is symfony-design-system's: a package declares its pages without depending on this one. Their addresses move under the path — `/accounts` to `/admin/accounts` —, with every other page of the same controller, out of the search engines, so that one rule of `access_control` covers them. What a program reaches (`/_…`) stays where it is. Unset, there is no administration, and each page stays at the address its package gave it.

It grants nothing. Each page keeps its own right, and a reader sees the pages they may open: a writer has the articles where an administrator has the accounts too, and someone with none has no administration at all. `administration_url()` is null for them:

```twig
{%- set administration = administration_url() -%}
{%- include '@WexampleSymfonyUserDsBundle/partials/user_menu.html.twig' with { items_admin: administration ? [
    { icon: 'ph:bold/gear-six', label: 'WexampleSymfonyPlatformDsBundle.common.administration::label' | trans, href: administration },
] : [] } -%}
```

### What it is drawn on

A page of the administration extends `@WexampleSymfonyDesignSystemBundle/layouts/admin_or_private.html.twig`, in this package as in any other declaring one. It is the application's `front/layouts/admin` where it ships one, its `front/layouts/private` otherwise. An application whose private pages are already a tool — a dashboard, its menu down the side — has nothing to add; one whose private pages wear its public site's frame writes the other, on the dashboard rather than on its site:

```twig
{%- extends '@WexampleSymfonyDesignSystemBundle/layouts/dashboard/layout.html.twig' -%}

{%- set layout_section_navigation = 'menu' -%}
{%- set layout_usages = { skin: 'basic', fonts: 'system' } -%}

{%- block layout_config -%}
    {{- render_pass.layoutRenderNode.setDefaultView(_self) -}}
    {{ parent() }}
{%- endblock -%}
```

with its `layout.ts` starting the application and its `layout.scss` using the dashboard's. `layout_usages` is the back office's own theme (symfony-design-system, *theme axes*). The site's layouts hold nothing about the administration.

The dashboard draws the administration's navigation as the layout chose to draw a section's (`layout_section_navigation`): tabs under the header, or the side menu, its way back to the site first.

## The contact form

`/{_locale}/contact` (`contact_index`) asks a name, an e-mail address and a message, and mails them to the address the application configures, the visitor as `Reply-To`. The page is public; without an address it is not found.

```yaml
wexample_symfony_platform_ds:
  contact:
    recipient: '%env(default::CONTACT_RECIPIENT)%'
```

Linked with `target: modal` — `button_target(icon, label, path('contact_index'), 'modal')` —, it opens over the page being read and says it is sent in place of the form, in the modal (its processor `answersWithPage()`). The form carries symfony-forms' `ProofOfWorkInputType`, the captcha nobody solves by hand. The mail leaves at once through symfony-mail's `MailSenderService`, without Messenger, its body kept in symfony-mail's journal (`keepBody`): a transport refusing it loses nothing, the visitor is told it is sent, and the administrator reads it among the mails sent (symfony-mail-ds). Its texts are `assets/mails/contact.trans.yml`.

The application still limits how often an address may send it: a `rate_limits` rule of symfony-security on the route.

```yaml
- { name: contact, methods: [POST], routes: '/^contact_index$/', limit: 5, interval: '1 hour' }
```
