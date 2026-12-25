# Social Share Buttons - Grow Traffic with One-Click Sharing — Release notes

_Only customer-relevant changes are listed. Internal refactoring, tests and housekeeping are omitted._

## 3.2.0

### New
- Phones: on touch devices whose browser has its own share menu, the Share button now comes first in the row (setting "Put the device share menu first on phones", on by default). The Web Share API button itself was already part of the module
- Share report (off by default): counts presses of the share buttons per day, network, page type and product, and shows today / 7 days / 30 days, a 14-day chart, the networks, the page types and the ten most shared products on the configuration page. Nothing about the visitor is stored. For the device share menu a press is counted only when the device reports the share as completed
- Thank-you voucher for sharers (off by default): a signed-in customer gets one voucher per account when pressing a share button. Per cent and validity are settings; the voucher is tied to the customer, valid for one order, cannot be combined with other vouchers and does not apply to products that are already discounted. The offer under the buttons asks the customer to say in the post that a discount was received for sharing

## 3.1.2

### New
- The configuration page links to the free MEG Venture Updates module, which installs updates for this module in one click. The line is hidden once that module is installed

## 3.1.0

### New
- A single review-request line on the module's own configuration page. It appears at the earliest 21 days after installing, asks once for a short review on megventure.com, and disappears forever after a click, a "No thanks", or three unanswered views. It makes no outbound request of any kind and stores nothing beyond three prefixed configuration values, which uninstalling removes
