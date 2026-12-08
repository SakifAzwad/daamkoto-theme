# Day 8: policy pages (8 Dec 2026)

Mockup approved, built. Started `docs/client-info.md` the same day: every client question and placeholder.

## Template

- **`page-policy.php`** for the four policies (Delivery, Return and exchange, Privacy, Terms), picked by slug in
  functions.php (POLICY PAGES: `dk_policy_pages()` + `template_include`). The pages keep WordPress's default
  template, so the client edits the text in the editor as usual.
- Crumbs, title, **Last updated** (the page's modified date); a side menu of the four policies (dashed seam, amber
  on the current one) and a **Questions? WhatsApp us** box (`dk_contact()`); the text in a 720px column.
  Phone: the menu becomes a row of chips on top, the Questions box goes under the text.
- `assets/policy.css` (`.dk-pol-*`): bare h2/p/lists/tables from the editor styled; numbered steps in amber rings
  (like the thank-you page), amber dashes for bullets, the delivery table as a card with Playfair amber prices.
- **Placeholders:** `<span class="dk-ph">` in the text. Admins (admin bar) see them outlined in amber, shoppers
  see plain text. Find them: `wp post list --post_type=page --s="dk-ph" --fields=ID,post_title`.

## Text (`scripts/day08-policies.php`)

Rewritten for all four, plain HTML (the editor's Classic block), titles in sentence case, slugs unchanged.
Old text and title kept in meta `_dk_policy_backup` / `_dk_policy_backup_title`. No phone numbers or emails
in the text: links to the Contact page.

Fixed on the way: Delivery said ৳130 outside Chittagong (it's ৳150); "Inside Chittagong" → "Chittagong
district"; bKash spoken of as live in Delivery, Terms and Privacy (cash on delivery only until Day 9); Terms
promised SMS confirmation (it's email now); Privacy didn't mention email, repeated "Data sharing" twice;
Privacy and Terms repeated their title as a heading; text ran edge to edge.

Placeholders (16): delivery days, "within 24 hours", "our courier", the rider's call, the 3-day window,
conditions, sale/altered items, who pays exchange delivery, refunds, 48-hour privacy reply, business name.
All in `docs/client-info.md`.

**Day 9 (bKash):** update Delivery ("You pay in cash"), Privacy ("We don't take online payments yet") and Terms
(Payment).

Checked headless (1280px, 390px) with the script's output.
