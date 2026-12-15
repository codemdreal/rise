# Rise

RISE - Ultimate Project Manager & CRM (version 4.2 codebase).

## Open source — no purchase code required

Rise is now released as open source under the MIT License (see [LICENSE](LICENSE)).
The original vendor is discontinuing the business and its domain, and this
project is no longer commercially maintained. It is provided as-is, without
warranty or support.

**No purchase code, license activation, or online verification is required —
ever.** In particular:

- The web installer no longer asks for a purchase code and no longer contacts
  any vendor server.
- Settings > Updates no longer phones home. There is no remote update or
  license server to depend on; get new code from this Git repository
  (`git pull`), or place an update `.zip` in the `updates/` directory and
  install it from Settings > Updates.
- The previous domain-lock/verification logic in the JavaScript bundles has
  been removed. The app works on any domain, including `localhost`.

### For existing users and purchasers

Nothing changes for installations that are already running: no database
migration is required, and you do **not** need to re-enter or re-verify
anything. Your existing `item_purchase_code` setting (your original
CodeCanyon code, if you have one) is simply ignored by this codebase.

For backwards compatibility with older plugins/customizations that may still
read the legacy `item_purchase_code` setting, **fresh installations seed it
with the static local value `ilovedigi5`**. That value is not a secret and is
not verified anywhere — it exists only so legacy code that expects a
purchase-code setting to be present keeps working.

> Note: some bundled third-party components (for example CodeIgniter in
> `system/`, and libraries under `app/ThirdParty/` and `assets/`) remain
> under their own licenses. See the `LICENSE` files in those directories.
> The MIT License above covers the Rise application code in this repository.

## Installation

Requirements: PHP 8.2+ with mysqli, pdo_mysql, intl, mbstring, xml, curl,
gd and zip extensions, and a MySQL database. Full details are checked by the
installer wizard itself.

1. Point your web server at this directory (see [DEPLOY.md](DEPLOY.md) for a
   Docker/Dokploy setup).
2. Open `/install/` in your browser and complete the wizard: database
   connection details and the first admin account. There is no purchase-code
   step.
3. Delete the `install/` directory after installation, as the wizard reminds
   you.
4. Log in at `/` with the admin account you created.

Existing installations can upgrade by pulling the latest code from this
repository — no installer run or database change is needed for the
open-source/no-verification changes.
