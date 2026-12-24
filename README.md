# Page Lock, for Craft

Password-protect front-end pages in Craft CMS 5. One password per entry, per section or per URL pattern.

The store listing is in STORE.md.

## Set a password in the control panel

- **One entry.** Add the **Page password** field to the entry type's field layout. Type a password in it and save the entry. The password is stored as a hash and is never shown again. Leave the box empty to keep it, or tick the box to remove it.
- **A section, a URL pattern or a name.** Open **Page Lock** in the control panel menu, choose what it guards, type a password and save. A pattern such as `members/*` guards `members` and every page below it. Remove a row to open the pages again.
- **See what is locked.** Utilities, **Protected pages** lists every entry a visitor needs a password for, and which rule locks it.

Only admins can change passwords here. Drafts and revisions never change a live page's password.

## Set a password from the console


```
php craft urgesta-page-lock/rules/set entry 42 "the password"
php craft urgesta-page-lock/rules/set section news "the password"
php craft urgesta-page-lock/rules/set pattern "members/*" "the password"
php craft urgesta-page-lock/rules/set named team "the password"
php craft urgesta-page-lock/rules/list
php craft urgesta-page-lock/rules/remove 3
```

The most specific rule wins: entry, then section, then the longest pattern. A `named` rule only applies where a template asks for it.

## Twig

Pages that match a rule are locked automatically. To lock a template that no rule matches by entry, section or URL:

```twig
{% pagelock 'team' %}
```

The lock page shows plain messages: "Please type the password.", "That password is not right. Please check it and try again." and, after too many wrong tries, how many minutes to wait. The password box takes keyboard focus, errors are announced to screen readers and tied to the box, and the focus ring is visible.

Your own lock page: set "Lock page template" in the plugin settings, and print the form with `{% hook 'pagelock-form' %}`.

## What is locked, and what is not

- Every page whose entry, section or address matches a rule shows the lock page until the visitor types the password, with or without the `{% pagelock %}` tag.
- GraphQL: guarded entries are left out of every GraphQL answer unless the request carries the rule's unlock cookie. Answers are cached apart for each lock state, so Craft's GraphQL cache never hands a locked visitor an unlocked answer.
- Not locked: other templates that list or show a guarded entry, such as a blog index, search results, an RSS feed or a sitemap. Leave guarded sections out of those templates, or wrap them in `{% pagelock 'name' %}`.
- Static page caches: every guarded page sends `Cache-Control: private, no-store` and `Vary: Cookie`. CDNs and proxies that follow these keep no copy. A static cache plugin that writes pages to disk may need its own rule to skip guarded addresses; check yours.

The **Protected pages** utility lists only the entries the signed-in user may view in Craft's own entry lists, so a locked page of a site or section they cannot open does not show its title or address.

## What a password page is not

A password page keeps casual visitors and search engines out. It is one shared password, not user accounts, and it is not strong security for secrets. Do not rely on it for private files, personal data or anything where a leak would cause harm. Use Craft's user accounts and permissions for that.

## What is kept

Password hashes, and for a few minutes after a wrong try a keyed hash that cannot be turned back into an IP address. No analytics, no outside calls.
