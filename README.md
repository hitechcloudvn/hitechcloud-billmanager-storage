<p align="center"><img src="docs/presentation/images/banner-en.png" alt="HiTechCloud Storage & Backup for BILLmanager: BILLmanager 6 processing module that orders HiTechCloud Storage & Backup for your tariffs"></p>

# HiTechCloud Storage & Backup for BILLmanager

**English** · [Tiếng Việt](README.vi.md)

Processing module `pmhitechcloudstorage` for ISPsystem BILLmanager 6. It lets a hosting provider resell HiTechCloud vStorage, Cloud Object Storage (S3), Enterprise File Storage, HA-NAS and Cloud Backup: customers order and pay in BILLmanager, the module orders the service on the provider's [my.hitechcloud.vn](https://my.hitechcloud.vn) account through the public User API and pays it from credit. The shared code is [hitechcloud-billmanager-core](https://github.com/hitechcloudvn/hitechcloud-billmanager-core), already bundled in the release zip.

**Showcase**: [features, flow, components](docs/presentation/SHOWCASE.md) · **Overview deck**: [PowerPoint](docs/presentation/hitechcloud-billmanager-storage-en.pptx), [PDF](docs/presentation/hitechcloud-billmanager-storage-en.pdf)

<p align="center"><img src="docs/presentation/images/features-en.png" alt="What the processing module does: Order and payment; Tariff mapping; Renewal once per period; Status sync; Explicit suspension; Errors become tasks"></p>

## How it works

<p align="center"><img src="docs/presentation/images/flow-en.png" alt="Order paid → Tariff resolved → Ordered and paid → Storage ready"></p>

## Install

1. Download `hitechcloud-billmanager-storage-vX.Y.Z.zip` from [Releases](https://github.com/hitechcloudvn/hitechcloud-billmanager-storage/releases), check it against `SHA256SUMS`, unzip it on the BILLmanager server and run `sh hitechcloud-billmanager-storage/install.sh` as root. It needs `php-cli` 8.1+ with `pdo_mysql`, `simplexml`, `dom` and `proc_open`; it copies `processing/pmhitechcloudstorage`, `etc/xml/billmgr_mod_pmhitechcloudstorage.xml` and `lib/hitechcloud-billmanager-storage/` into `/usr/local/mgr5` and clears the BILLmanager XML cache.
2. *Products → Product types → Add*: internal name **`hitechcloudstorage`** (recommended; it has no mandatory fields), or use the standard type `storage`, `backupservice`, which may ask for type-specific fields when a service is opened.
3. *Integration → Processing modules → Add → HiTechCloud Storage & Backup*. Fill the settings below; *Check connection* calls `GET /details`.
4. Create your tariffs of that product type with this processing module, then link each tariff to a HiTechCloud product (next section).

## Settings

| Setting | Meaning |
|---|---|
| Environment | *Production* (`api.hitechcloud.vn`) or *OTE sandbox* (`ote.hitechcloud.vn`: reads your real account, every order/payment is simulated). Start with OTE. |
| API token | Personal access token `hbuat_…` from my.hitechcloud.vn (recommended; required with 2FA). Stored encrypted by BILLmanager. |
| Email / Password | Only without a token. Each BILLmanager call is a new process, so a password means one sign-in per call (rate limited). |
| Pay from account credit | Pay HiTechCloud invoices (order, renewal, upgrade) from your balance. Off: pay them on my.hitechcloud.vn and restart the operation. |
| Suspension | What to do when the User API cannot suspend: fail with a task, or change the status in BILLmanager only. |
| Closing a service | Cancel at the end of the paid period (default) or terminate immediately. |
| Hostname domain | Optional: services without a `domain` parameter are ordered as `s<service id>.<this domain>`. |
| Product map | One line per tariff: `<tariff id>=<HiTechCloud product id> [config options JSON]`, e.g. `12=3028 {"3656":{"21223":1}}`. |

## Tariff → product

The module takes the HiTechCloud product of a tariff from the tariff parameters `hitechcloud_product_id` / `hitechcloud_config` (tariff form of the module), else from *Product map*, else from the tariff internal name if it is a number. The order period gives the billing cycle (1, 3, 6, 12, 24, 36, 48 or 60 months). List products, cycles and prices with your markup:

```bash
HITECHCLOUD_TOKEN=hbuat_... /usr/local/mgr5/lib/hitechcloud-billmanager-storage/vendor/bin/hitechcloud-billmanager-catalog storage --markup=1.2 --rounding=1000
```

Config option ids (operating system, location…) come from `GET /order/{product_id}` of the User API.

## Command mapping

| BILLmanager command | HiTechCloud User API | Completion |
|---|---|---|
| `open` | `POST /order/{product}` + `POST /invoice/{id}/credit`; upstream id stored as `hitechcloud_service_id`, a retry never orders twice | `hitechcloudstorage.open` (the open function of the product type) |
| `prolong` | `POST /service/{id}/renew` + credit, once per expiry date | `service.postprolong` |
| `suspend` / `resume` | **not available in the User API**: the module fails and opens a task, unless *Suspension* is set to "BILLmanager only" (then only BILLmanager changes the status; the upstream service keeps running and stays billed) | `service.postsuspend` / `service.postresume` |
| `setparam` | tariff change → `POST /service/{id}/upgrade` (+ credit); refused → `service.changepricelist.rollback`. Add-on changes are not forwarded | `service.postsetparam` |
| `close` | `POST /service/{id}/cancel` (end of period or immediately) | `service.postclose` |
| `sync_item` | `GET /service/{id}` → parameters `hitechcloud_status`, `hitechcloud_next_due` | `service.saveparam` |
| `check_connection` / `tune_connection` | `GET /details` / select lists of the settings form | n/a |

Errors are written to the running operation so BILLmanager retries them; configuration errors (and errors after 10 attempts) switch it to manual and open a task for the module's department.

## Limitations

1. **Not run on a real BILLmanager** (commercial software; the trial needs a dedicated server, none was available). Built from ISPsystem's documentation and PHP example, tested with the protocol simulation and on OTE (below). Test on your BILLmanager with the OTE environment first.
2. Unsupported actions fail with a clear message instead of pretending to succeed; the upstream service is billed to your HiTechCloud account from its creation.
3. Not implemented: tariff import/sync from HiTechCloud, statistics, password change, control panel login.

## Tested

1. CI: the real executable is run like BILLmanager runs it against a simulated BILLmanager (SQLite database with BILLmanager's columns, fake `mgrctl`) and a stateful mock of the User API: order + payment + activation, retry without a second order, tariff/product map/internal name resolution, unpaid invoice then retry, renewal once per period, suspension behaviour of this group, tariff change and rollback, sync, close.
2. OTE: 27/12/2026, product 1589 (vStorage 01), cycle 1 month: `open`, `sync_item`, `prolong`, `close` passed against the real OTE API; `suspend`/`resume` were refused as designed (no suspension in the User API) and opened a manual task.

## License

MIT

## Project documents

[License](LICENSE) · [Security policy](SECURITY.md) · [Contributing](CONTRIBUTING.md) · [Code of conduct](CODE_OF_CONDUCT.md) · [Support](SUPPORT.md) · [Changelog](CHANGELOG.md)
