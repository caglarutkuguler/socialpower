# Changelog

All notable changes to `socialpower`.

## 3.2.0

### Added

- Phones: on touch devices whose browser has its own share menu, the Share button now comes first in the row (setting "Put the device share menu first on phones", on by default). The Web Share API button itself was already part of the module.
- Share report (off by default): counts presses of the share buttons per day, network, page type and product, and shows today / 7 days / 30 days, a 14-day chart, the networks, the page types and the ten most shared products on the configuration page. Nothing about the visitor is stored. For the device share menu a press is counted only when the device reports the share as completed.
- Thank-you voucher for sharers (off by default): a signed-in customer gets one voucher per account when pressing a share button. Per cent and validity are settings; the voucher is tied to the customer, valid for one order, cannot be combined with other vouchers and does not apply to products that are already discounted. The offer under the buttons asks the customer to say in the post that a discount was received for sharing.

### Notes

- Two tables are added (`socialpower_share`, `socialpower_reward`); both are removed on uninstall. Vouchers already given stay valid.
- A share cannot be verified, so the voucher is given for pressing a share button. Keep the per cent small.

## 3.1.2

### Added

- The configuration page links to the free MEG Venture Updates module, which installs updates for this module in one click. The line is hidden once that module is installed.

## 3.1.1

### Fixed

- **"Could not perform action upgrade for module undefined" when upgrading
  from 3.0.x.** The review-request helper was declared as
  `MegVentureReviewNudge`, a class name that every MEG Venture module with the
  same feature also uses for its own copy. Another such module (Login as
  Customer loads its copy at the top of its main file) had already declared
  the name when the 3.1.0 upgrade script loaded this one, so PHP stopped with
  "Cannot declare class" and the module manager could not even name the
  module. The class is now `SocialpowerReviewNudge`; the file name and the
  translations are unchanged.

## 3.1.0

### Added

- A single review-request line on the module's own configuration page. It
  appears at the earliest 21 days after installing, asks once for a short
  review on megventure.com, and disappears forever after a click, a
  "No thanks", or three unanswered views. It makes no outbound request of any
  kind and stores nothing beyond three prefixed configuration values, which
  uninstalling removes.

## 3.0.1

### Fixed

- **Fatal error on newer PrestaShop cores.** `implements WidgetInterface` resolves against the global namespace, but newer cores ship the interface only as `PrestaShop\PrestaShop\Core\Module\WidgetInterface` with no global alias, so the module died with `ClassNotFoundError` on those shops. Whichever name the shop provides is now aliased to the global one before the class declaration.
